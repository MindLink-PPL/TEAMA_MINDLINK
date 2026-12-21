<?php

namespace App\Http\Controllers;

use App\Models\Forum_Category;
use App\Models\Forum_Comment;
use App\Models\Forum_Post;
use App\Models\Forum_Report;
use App\Rules\NoOffensiveWords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ForumController extends Controller
{
    /**
     * Display the student community forum catalog with category filtering, search, and bookmark state (PBI-36, PBI-38).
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
            ->withCount(['comments' => fn ($query) => $query->visible()])
            ->visible()
            ->byCategory($selectedCategory)
            ->search($search)
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $savedPostIds = $request->user()
            ->savedForumPosts()
            ->pluck('forum_posts.id')
            ->toArray();

        return view('forum.index', compact('posts', 'categories', 'selectedCategory', 'search', 'savedPostIds'));
    }

    /**
     * Display "Your Forum Library" listing only the authenticated student's own posts and moderation statuses.
     */
    public function myPosts(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $statusFilter = $request->query('status');

        $posts = Forum_Post::with('category')
            ->withCount(['comments' => fn ($query) => $query->visible()])
            ->where('user_id', $request->user()->id)
            ->when(
                in_array($statusFilter, [
                    Forum_Post::STATUS_PUBLISHED,
                    Forum_Post::STATUS_FLAGGED,
                    Forum_Post::STATUS_HIDDEN,
                    Forum_Post::STATUS_REMOVED,
                ], true),
                fn ($query) => $query->where('status', $statusFilter)
            )
            ->search($search)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('forum.my-posts', compact('posts', 'search', 'statusFilter'));
    }

    /**
     * Display the student's bookmarked/saved community forum discussions.
     */
    public function saved(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $posts = $request->user()
            ->savedForumPosts()
            ->with(['user', 'category'])
            ->withCount(['comments' => fn ($query) => $query->visible()])
            ->visible()
            ->search($search)
            ->orderByPivot('saved_at', 'desc')
            ->paginate(9)
            ->withQueryString();

        $savedPostIds = $request->user()
            ->savedForumPosts()
            ->pluck('forum_posts.id')
            ->toArray();

        return view('forum.saved', compact('posts', 'search', 'savedPostIds'));
    }

    /**
     * Toggle saving/bookmarking a community forum discussion for the authenticated student.
     */
    public function toggleSave(Request $request, Forum_Post $post): RedirectResponse
    {
        $user = $request->user();
        $alreadySaved = $user->savedForumPosts()->where('post_id', $post->id)->exists();

        if ($alreadySaved) {
            $user->savedForumPosts()->detach($post->id);

            return back()->with('success', 'Discussion removed from your saved forums.');
        }

        abort_if(! $post->isPubliclyVisible(), 404, 'This discussion is no longer available.');

        $user->savedForumPosts()->attach($post->id, ['saved_at' => now()]);

        return back()->with('success', 'Discussion saved to your bookmarks.');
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
            'hidden_by_admin' => false,
        ]);

        return redirect()
            ->route('forum.show', $post)
            ->with('success', 'Your discussion post has been published to the community forum.');
    }

    /**
     * Display a single discussion thread with its visible comments and nested replies (PBI-36).
     */
    public function show(Request $request, Forum_Post $post): View
    {
        abort_if(
            ! $post->canBeViewedBy($request->user()),
            404,
            'This discussion is no longer available.'
        );

        $post->load([
            'user',
            'category',
            'topLevelComments' => function ($query) {
                $query->visible()
                    ->oldest()
                    ->with([
                        'user',
                        'replies' => fn ($replyQuery) => $replyQuery->visible()->oldest()->with('user'),
                    ]);
            },
        ]);

        $isSaved = $request->user()
            ->savedForumPosts()
            ->where('post_id', $post->id)
            ->exists();

        return view('forum.show', compact('post', 'isSaved'));
    }

    /**
     * Show the form for editing the student's own discussion post (PBI-36).
     */
    public function edit(Request $request, Forum_Post $post): View
    {
        abort_if($post->user_id !== $request->user()->id, 403, 'You are not authorized to edit this discussion.');
        abort_if(
            ! $post->canBeEditedBy($request->user()),
            403,
            'Discussions hidden or removed by an administrator cannot be edited.'
        );

        $categories = Forum_Category::active()
            ->orderBy('name')
            ->get();

        return view('forum.edit', compact('post', 'categories'));
    }

    /**
     * Validate and update the student's own discussion post, including owner-controlled visibility (PBI-36).
     */
    public function update(Request $request, Forum_Post $post): RedirectResponse
    {
        abort_if($post->user_id !== $request->user()->id, 403, 'You are not authorized to update this discussion.');
        abort_if(
            ! $post->canBeEditedBy($request->user()),
            403,
            'Discussions hidden or removed by an administrator cannot be updated.'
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
            'visibility' => ['nullable', Rule::in(['published', 'hidden'])],
        ]);

        $nextStatus = $post->status;
        $requestedVisibility = $validated['visibility'] ?? null;

        if ($requestedVisibility === 'hidden') {
            $nextStatus = Forum_Post::STATUS_HIDDEN;
        } elseif ($requestedVisibility === 'published' && $post->isHiddenByOwner()) {
            $nextStatus = Forum_Post::STATUS_PUBLISHED;
        }

        $post->update([
            'category_id' => $validated['category_id'],
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'is_anonymous' => $request->boolean('is_anonymous'),
            'status' => $nextStatus,
            'hidden_by_admin' => false,
        ]);

        return redirect()
            ->route('forum.show', $post)
            ->with('success', 'Your discussion post has been updated.');
    }

    /**
     * Delete the student's own discussion post (blocked if already hidden/removed by admin to preserve audit logs).
     */
    public function destroy(Request $request, Forum_Post $post): RedirectResponse
    {
        abort_if($post->user_id !== $request->user()->id, 403, 'You are not authorized to delete this discussion.');
        abort_if(
            $post->isHiddenByAdmin() || $post->isRemoved(),
            403,
            'Discussions moderated by an administrator cannot be deleted.'
        );

        $post->delete();

        return redirect()
            ->route('forum.my-posts')
            ->with('success', 'Your discussion post has been deleted.');
    }

    /**
     * Display the dedicated "Reporting a Content" page for a post or comment/reply (PBI-37).
     */
    public function showReportForm(Request $request): View|RedirectResponse
    {
        $postId = $request->query('post_id');
        $commentId = $request->query('comment_id');

        if ((empty($postId) && empty($commentId)) || (! empty($postId) && ! empty($commentId))) {
            return redirect()
                ->route('forum.index')
                ->with('error', 'Please select a valid discussion or comment to report.');
        }

        $post = $postId ? Forum_Post::with(['user', 'category'])->findOrFail($postId) : null;
        $comment = $commentId ? Forum_Comment::with(['user', 'post.category'])->findOrFail($commentId) : null;
        $parentPost = $post ?? $comment?->post;

        if (($post && ! $post->isPubliclyVisible()) || ($comment && ! $comment->isPubliclyVisible())) {
            return redirect()
                ->route('forum.index')
                ->with('error', 'This content is no longer available to report.');
        }

        $reporterId = $request->user()->id;
        $targetOwnerId = $post?->user_id ?? $comment?->user_id;

        if ($targetOwnerId === $reporterId) {
            return redirect()
                ->route('forum.show', $parentPost)
                ->with('error', 'You cannot report your own post or comment.');
        }

        $alreadyReported = $this->hasPendingReport($reporterId, $post, $comment);

        if ($alreadyReported) {
            return redirect()
                ->route('forum.show', $parentPost)
                ->with('error', 'You have already reported this content and it is pending administrator review.');
        }

        return view('forum.report', compact('post', 'comment', 'parentPost'));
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
        $redirectPostId = $post?->id ?? $comment?->post_id;

        if (($post && ! $post->isPubliclyVisible()) || ($comment && ! $comment->isPubliclyVisible())) {
            return redirect()
                ->route('forum.index')
                ->with('error', 'This content is no longer available to report.');
        }

        // Prevent students from reporting their own content
        $targetOwnerId = $post?->user_id ?? $comment?->user_id;
        if ($targetOwnerId === $reporterId) {
            return redirect()
                ->route('forum.show', $redirectPostId)
                ->with('error', 'You cannot report your own post or comment.');
        }

        // Prevent duplicate pending reports by the same student for the same target
        if ($this->hasPendingReport($reporterId, $post, $comment)) {
            return redirect()
                ->route('forum.show', $redirectPostId)
                ->with('error', 'You have already reported this content and it is pending administrator review.');
        }

        Forum_Report::create([
            'reporter_id' => $reporterId,
            'post_id' => $post?->id,
            'comment_id' => $comment?->id,
            'reason' => trim($validated['reason']),
            'status' => Forum_Report::STATUS_PENDING,
        ]);

        return redirect()
            ->route('forum.show', $redirectPostId)
            ->with('success', 'Thank you. Your report has been submitted to the administrators for review.');
    }

    /**
     * Check whether the given student already has a pending report for the same post or comment.
     */
    private function hasPendingReport(int $reporterId, ?Forum_Post $post, ?Forum_Comment $comment): bool
    {
        return Forum_Report::pending()
            ->where('reporter_id', $reporterId)
            ->when($post, fn ($q) => $q->where('post_id', $post->id)->whereNull('comment_id'))
            ->when($comment, fn ($q) => $q->where('comment_id', $comment->id))
            ->exists();
    }
}