<?php

namespace App\Http\Controllers;

use App\Models\Forum_Category;
use App\Models\Forum_Comment;
use App\Models\Forum_Post;
use App\Models\Forum_Report;
use App\Rules\NoOffensiveWords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ForumController extends Controller
{
    /**
     * Display the student community forum feed with category filtering and search (PBI-36, PBI-38).
     */
    public function index(Request $request): View
    {
        $selectedCategory = $request->query('category');
        $search = trim((string) $request->query('search', ''));

        $categories = Forum_Category::active()
            ->withCount(['posts' => fn ($query) => $query->visible()])
            ->orderBy('name')
            ->get();

        $posts = Forum_Post::with(['user', 'category'])
            ->withCount(['comments' => fn ($query) => $query->published()])
            ->visible()
            ->byCategory($selectedCategory)
            ->search($search)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('forum.index', compact('posts', 'categories', 'selectedCategory', 'search'));
    }

    /**
     * Show the form for creating a new discussion post (PBI-36).
     */
    public function create(): View
    {
        $categories = Forum_Category::active()
            ->orderBy('name')
            ->get();

        return view('forum.create', compact('categories'));
    }

    /**
     * Validate (including offensive-word screening) and store a new discussion post (PBI-36).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => [
                'required',
                'integer',
                Rule::exists('forum_categories', 'id')->where('is_active', true),
            ],
            'title' => ['required', 'string', 'min:5', 'max:200', new NoOffensiveWords()],
            'content' => ['required', 'string', 'min:10', 'max:5000', new NoOffensiveWords()],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        $post = Forum_Post::create([
            'user_id' => $request->user()->id,
            'category_id' => $validated['category_id'],
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'is_anonymous' => $request->boolean('is_anonymous'),
            'status' => Forum_Post::STATUS_PUBLISHED,
        ]);

        return redirect()
            ->route('forum.show', $post)
            ->with('success', 'Your discussion post has been published to the community forum.');
    }

    /**
     * Display a single discussion thread with its published comments and nested replies (PBI-36).
     */
    public function show(Forum_Post $post): View
    {
        abort_if(
            ! in_array($post->status, [Forum_Post::STATUS_PUBLISHED, Forum_Post::STATUS_FLAGGED], true),
            404,
            'This discussion is no longer available.'
        );

        $post->load([
            'user',
            'category',
            'topLevelComments' => function ($query) {
                $query->published()
                    ->oldest()
                    ->with([
                        'user',
                        'replies' => fn ($replyQuery) => $replyQuery->published()->oldest()->with('user'),
                    ]);
            },
        ]);

        return view('forum.show', compact('post'));
    }

    /**
     * Show the form for editing the student's own discussion post (PBI-36).
     */
    public function edit(Request $request, Forum_Post $post): View
    {
        abort_if($post->user_id !== $request->user()->id, 403, 'You are not authorized to edit this discussion.');
        abort_if(
            ! in_array($post->status, [Forum_Post::STATUS_PUBLISHED, Forum_Post::STATUS_FLAGGED], true),
            403,
            'Moderated discussions cannot be edited.'
        );

        $categories = Forum_Category::active()
            ->orderBy('name')
            ->get();

        return view('forum.edit', compact('post', 'categories'));
    }

    /**
     * Validate and update the student's own discussion post (PBI-36).
     */
    public function update(Request $request, Forum_Post $post): RedirectResponse
    {
        abort_if($post->user_id !== $request->user()->id, 403, 'You are not authorized to update this discussion.');
        abort_if(
            ! in_array($post->status, [Forum_Post::STATUS_PUBLISHED, Forum_Post::STATUS_FLAGGED], true),
            403,
            'Moderated discussions cannot be updated.'
        );

        $validated = $request->validate([
            'category_id' => [
                'required',
                'integer',
                Rule::exists('forum_categories', 'id')->where('is_active', true),
            ],
            'title' => ['required', 'string', 'min:5', 'max:200', new NoOffensiveWords()],
            'content' => ['required', 'string', 'min:10', 'max:5000', new NoOffensiveWords()],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        $post->update([
            'category_id' => $validated['category_id'],
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'is_anonymous' => $request->boolean('is_anonymous'),
        ]);

        return redirect()
            ->route('forum.show', $post)
            ->with('success', 'Your discussion post has been updated.');
    }

    /**
     * Delete the student's own discussion post (PBI-36).
     */
    public function destroy(Request $request, Forum_Post $post): RedirectResponse
    {
        abort_if($post->user_id !== $request->user()->id, 403, 'You are not authorized to delete this discussion.');

        $post->delete();

        return redirect()
            ->route('forum.index')
            ->with('success', 'Your discussion post has been deleted.');
    }

    /**
     * Submit a student report flagging an inappropriate post or comment for admin moderation (PBI-37).
     */
    public function report(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'post_id' => ['nullable', 'integer', 'exists:forum_posts,id', 'required_without:comment_id', 'prohibits:comment_id'],
            'comment_id' => ['nullable', 'integer', 'exists:forum_comments,id', 'required_without:post_id', 'prohibits:post_id'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $reporterId = $request->user()->id;
        $post = ! empty($validated['post_id']) ? Forum_Post::findOrFail($validated['post_id']) : null;
        $comment = ! empty($validated['comment_id']) ? Forum_Comment::findOrFail($validated['comment_id']) : null;

        // Prevent students from reporting their own content
        $targetOwnerId = $post?->user_id ?? $comment?->user_id;
        if ($targetOwnerId === $reporterId) {
            return back()->with('error', 'You cannot report your own post or comment.');
        }

        // Prevent duplicate pending reports by the same student for the same target
        $alreadyReported = Forum_Report::pending()
            ->where('reporter_id', $reporterId)
            ->when($post, fn ($q) => $q->where('post_id', $post->id)->whereNull('comment_id'))
            ->when($comment, fn ($q) => $q->where('comment_id', $comment->id))
            ->exists();

        if ($alreadyReported) {
            return back()->with('error', 'You have already reported this content and it is pending administrator review.');
        }

        DB::transaction(function () use ($reporterId, $post, $comment, $validated) {
            Forum_Report::create([
                'reporter_id' => $reporterId,
                'post_id' => $post?->id,
                'comment_id' => $comment?->id,
                'reason' => trim($validated['reason']),
                'status' => Forum_Report::STATUS_PENDING,
            ]);

            if ($post && $post->status === Forum_Post::STATUS_PUBLISHED) {
                $post->update(['status' => Forum_Post::STATUS_FLAGGED]);
            }
        });

        return back()->with('success', 'Thank you. Your report has been submitted to the administrators for review.');
    }
}