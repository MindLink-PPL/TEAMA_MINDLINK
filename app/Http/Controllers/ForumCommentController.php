<?php

namespace App\Http\Controllers;

use App\Models\Forum_Comment;
use App\Models\Forum_Post;
use App\Rules\NoOffensiveWords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ForumCommentController extends Controller
{
    /**
     * Validate (including offensive-word screening) and store a peer comment or nested reply (PBI-36).
     */
    public function store(Request $request, Forum_Post $post): RedirectResponse
    {
        abort_if(
            ! $post->isPubliclyVisible(),
            403,
            'You cannot reply to a hidden or moderated discussion.'
        );

        $validated = $request->validate([
            'content' => ['required', 'string', 'min:2', 'max:2000', new NoOffensiveWords()],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('forum_comments', 'id')
                    ->where('post_id', $post->id)
                    ->whereIn('status', [Forum_Comment::STATUS_PUBLISHED, Forum_Comment::STATUS_FLAGGED]),
            ],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        // Keep thread hierarchy cleanly at 2 levels (top-level comment + replies)
        $resolvedParentId = null;
        if (! empty($validated['parent_id'])) {
            $parentComment = Forum_Comment::find($validated['parent_id']);
            $resolvedParentId = $parentComment?->parent_id ?? $parentComment?->id;
        }

        Forum_Comment::create([
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'parent_id' => $resolvedParentId,
            'content' => trim($validated['content']),
            'is_anonymous' => $request->boolean('is_anonymous'),
            'status' => Forum_Comment::STATUS_PUBLISHED,
        ]);

        return redirect()
            ->route('forum.show', $post)
            ->with('success', $resolvedParentId ? 'Your reply has been posted.' : 'Your comment has been posted.');
    }

    /**
     * Delete the student's own comment or reply (blocked if already hidden/removed by admin).
     */
    public function destroy(Request $request, Forum_Comment $comment): RedirectResponse
    {
        abort_if($comment->user_id !== $request->user()->id, 403, 'You are not authorized to delete this comment.');
        abort_if(
            in_array($comment->status, [Forum_Comment::STATUS_HIDDEN, Forum_Comment::STATUS_REMOVED], true),
            403,
            'Comments moderated by an administrator cannot be deleted.'
        );

        $postId = $comment->post_id;
        $comment->delete();

        return redirect()
            ->route('forum.show', $postId)
            ->with('success', 'Your comment has been deleted.');
    }
}