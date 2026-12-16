<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Forum_Category;
use App\Models\Forum_Comment;
use App\Models\Forum_Moderation_Log;
use App\Models\Forum_Post;
use App\Models\Forum_Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminForumModerationController extends Controller
{
    /**
     * Display the administrator forum moderation dashboard, pending reports, content lists, and audit log (PBI-37).
     */
    public function index(Request $request): View
    {
        $activeTab = $request->query('tab', 'reports');
        if (! in_array($activeTab, ['reports', 'posts', 'comments', 'logs'], true)) {
            $activeTab = 'reports';
        }

        $statusFilter = $request->query('status');
        $categoryFilter = $request->query('category');
        $search = trim((string) $request->query('search', ''));

        // Summary metrics for the top dashboard cards
        $metrics = [
            'total_posts' => Forum_Post::count(),
            'pending_reports' => Forum_Report::pending()->count(),
            'moderated_content' => Forum_Post::whereIn('status', [Forum_Post::STATUS_HIDDEN, Forum_Post::STATUS_REMOVED])->count()
                + Forum_Comment::whereIn('status', [Forum_Comment::STATUS_HIDDEN, Forum_Comment::STATUS_REMOVED])->count(),
            'total_actions' => Forum_Moderation_Log::count(),
        ];

        $categories = Forum_Category::orderBy('name')->get();

        $pendingReports = Forum_Report::with([
            'reporter',
            'post.user',
            'post.category',
            'comment.user',
            'comment.post',
        ])
            ->pending()
            ->latest()
            ->paginate(10, ['*'], 'reports_page')
            ->withQueryString();

        $posts = Forum_Post::with(['user', 'category'])
            ->withCount([
                'comments',
                'reports as pending_reports_count' => fn ($q) => $q->pending(),
            ])
            ->when(
                in_array($statusFilter, [
                    Forum_Post::STATUS_PUBLISHED,
                    Forum_Post::STATUS_FLAGGED,
                    Forum_Post::STATUS_HIDDEN,
                    Forum_Post::STATUS_REMOVED,
                ], true),
                fn ($q) => $q->where('status', $statusFilter)
            )
            ->byCategory($categoryFilter)
            ->search($search)
            ->latest()
            ->paginate(10, ['*'], 'posts_page')
            ->withQueryString();

        $comments = Forum_Comment::with(['user', 'post'])
            ->withCount([
                'reports as pending_reports_count' => fn ($q) => $q->pending(),
            ])
            ->when(
                in_array($statusFilter, [
                    Forum_Comment::STATUS_PUBLISHED,
                    Forum_Comment::STATUS_HIDDEN,
                    Forum_Comment::STATUS_REMOVED,
                ], true),
                fn ($q) => $q->where('status', $statusFilter)
            )
            ->when($search !== '', fn ($q) => $q->where('content', 'like', "%{$search}%"))
            ->latest()
            ->paginate(10, ['*'], 'comments_page')
            ->withQueryString();

        $moderationLogs = Forum_Moderation_Log::with(['admin', 'post', 'comment'])
            ->latest()
            ->paginate(15, ['*'], 'logs_page')
            ->withQueryString();

        return view('admin.forum.index', compact(
            'activeTab',
            'statusFilter',
            'categoryFilter',
            'search',
            'metrics',
            'categories',
            'pendingReports',
            'posts',
            'comments',
            'moderationLogs'
        ));
    }

    /**
     * Hide, remove, or restore a discussion post and record the moderation audit log (PBI-37).
     */
    public function moderatePost(Request $request, Forum_Post $post): RedirectResponse
    {
        $validated = $request->validate([
            'action' => [
                'required',
                Rule::in([
                    Forum_Moderation_Log::ACTION_HIDDEN,
                    Forum_Moderation_Log::ACTION_REMOVED,
                    Forum_Moderation_Log::ACTION_RESTORED,
                ]),
            ],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $statusMap = [
            Forum_Moderation_Log::ACTION_HIDDEN => Forum_Post::STATUS_HIDDEN,
            Forum_Moderation_Log::ACTION_REMOVED => Forum_Post::STATUS_REMOVED,
            Forum_Moderation_Log::ACTION_RESTORED => Forum_Post::STATUS_PUBLISHED,
        ];

        $newStatus = $statusMap[$validated['action']];

        DB::transaction(function () use ($request, $post, $validated, $newStatus) {
            $post->update(['status' => $newStatus]);

            // Resolve any pending reports attached to this post
            Forum_Report::pending()
                ->where('post_id', $post->id)
                ->whereNull('comment_id')
                ->update(['status' => Forum_Report::STATUS_REVIEWED]);

            Forum_Moderation_Log::create([
                'admin_id' => $request->user()->id,
                'post_id' => $post->id,
                'comment_id' => null,
                'action' => $validated['action'],
                'reason' => trim($validated['reason']),
            ]);
        });

        return back()->with('success', "Post \"{$post->title}\" has been {$validated['action']} and logged.");
    }

    /**
     * Hide, remove, or restore a comment/reply and record the moderation audit log (PBI-37).
     */
    public function moderateComment(Request $request, Forum_Comment $comment): RedirectResponse
    {
        $validated = $request->validate([
            'action' => [
                'required',
                Rule::in([
                    Forum_Moderation_Log::ACTION_HIDDEN,
                    Forum_Moderation_Log::ACTION_REMOVED,
                    Forum_Moderation_Log::ACTION_RESTORED,
                ]),
            ],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $statusMap = [
            Forum_Moderation_Log::ACTION_HIDDEN => Forum_Comment::STATUS_HIDDEN,
            Forum_Moderation_Log::ACTION_REMOVED => Forum_Comment::STATUS_REMOVED,
            Forum_Moderation_Log::ACTION_RESTORED => Forum_Comment::STATUS_PUBLISHED,
        ];

        $newStatus = $statusMap[$validated['action']];

        DB::transaction(function () use ($request, $comment, $validated, $newStatus) {
            $comment->update(['status' => $newStatus]);

            // Resolve any pending reports attached to this comment
            Forum_Report::pending()
                ->where('comment_id', $comment->id)
                ->update(['status' => Forum_Report::STATUS_REVIEWED]);

            Forum_Moderation_Log::create([
                'admin_id' => $request->user()->id,
                'post_id' => $comment->post_id,
                'comment_id' => $comment->id,
                'action' => $validated['action'],
                'reason' => trim($validated['reason']),
            ]);
        });

        return back()->with('success', "Comment #{$comment->id} has been {$validated['action']} and logged.");
    }

    /**
     * Dismiss a pending student report (leaving the content published) and log the decision (PBI-37).
     */
    public function dismissReport(Request $request, Forum_Report $report): RedirectResponse
    {
        if ($report->status !== Forum_Report::STATUS_PENDING) {
            return back()->with('error', 'This report has already been processed.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $report, $validated) {
            $report->update(['status' => Forum_Report::STATUS_DISMISSED]);

            // If this was the last pending report on a flagged post, restore its status to published
            if ($report->post_id && ! $report->comment_id) {
                $post = Forum_Post::find($report->post_id);
                $remainingPending = Forum_Report::pending()
                    ->where('post_id', $report->post_id)
                    ->whereNull('comment_id')
                    ->exists();

                if ($post && $post->status === Forum_Post::STATUS_FLAGGED && ! $remainingPending) {
                    $post->update(['status' => Forum_Post::STATUS_PUBLISHED]);
                }
            }

            Forum_Moderation_Log::create([
                'admin_id' => $request->user()->id,
                'post_id' => $report->post_id,
                'comment_id' => $report->comment_id,
                'action' => Forum_Moderation_Log::ACTION_DISMISSED_REPORT,
                'reason' => trim($validated['reason']),
            ]);
        });

        return back()->with('success', "Report #{$report->id} has been dismissed and logged.");
    }
}