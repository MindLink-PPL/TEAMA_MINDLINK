<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Community Forum: Discussion{{ $post->user_id === Auth::id() ? ' (Your Forum)' : '' }}
        </h1>
    </x-slot>

    @php
        $isOwner = $post->user_id === Auth::id();
    @endphp

    <div
        class="max-w-5xl mx-auto space-y-6"
        x-data="{
            replyingToId: {{ old('parent_id') ? (int) old('parent_id') : 'null' }},
            replyingToAuthor: '{{ old('parent_id') ? 'selected comment' : '' }}',
            startReply(commentId, authorName) {
                this.replyingToId = commentId;
                this.replyingToAuthor = authorName;
                this.$nextTick(() => {
                    const el = document.getElementById('commentContentInput');
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        el.focus();
                    }
                });
            },
            cancelReply() {
                this.replyingToId = null;
                this.replyingToAuthor = '';
            }
        }"
    >
        <!-- Top Action Row -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('forum.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold shadow-2xs transition"
            >
                <img src="{{ asset('images/icons/square-arrow-left-exit.png') }}" alt="" class="w-4 h-4 object-contain">
                <span>Back to Forum</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                @if ($isOwner && $post->canBeEditedBy(Auth::user()))
                    <a
                        href="{{ route('forum.edit', $post) }}"
                        dusk="edit-this-forum-btn"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#f59e0b] hover:bg-[#d97706] text-white text-xs font-bold shadow-2xs transition"
                    >
                        <img src="{{ asset('images/icons/square-pen.png') }}" alt="" class="w-4 h-4 object-contain">
                        <span>Edit Forum</span>
                    </a>
                @endif

                @if (! $isOwner && $post->isPubliclyVisible())
                    <a
                        href="{{ route('forum.report.create', ['post_id' => $post->id]) }}"
                        dusk="report-this-forum-btn"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-2xs transition"
                    >
                        <img src="{{ asset('images/icons/octagon-exclamation-point.png') }}" alt="" class="w-4 h-4 object-contain">
                        <span>Report Forum</span>
                    </a>
                @endif

                @if ($post->isPubliclyVisible())
                    <form method="POST" action="{{ route('forum.toggleSave', $post) }}">
                        @csrf
                        <button
                            type="submit"
                            dusk="toggle-save-forum-btn"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0f2a4a] hover:bg-[#1b3d66] text-white text-xs font-bold shadow-2xs transition"
                        >
                            <img
                                src="{{ asset($isSaved ? 'images/icons/filled_bookmark_white.png' : 'images/icons/bookmark_hollow_white.png') }}"
                                alt=""
                                class="w-4 h-4 object-contain"
                            >
                            <span>{{ $isSaved ? 'Saved' : 'Save Forum' }}</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Moderation / Visibility Banners -->
        @if ($post->isHiddenByAdmin())
            <div class="p-4 rounded-2xl bg-slate-900 text-white text-xs sm:text-sm flex items-center justify-between gap-3">
                <div>
                    <strong>Hidden by Admin:</strong> This discussion has been hidden from the public forum by an administrator. Only an administrator can restore it.
                </div>
            </div>
        @elseif ($post->isHiddenByOwner())
            <div class="p-4 rounded-2xl bg-slate-100 border border-slate-300 text-slate-700 text-xs sm:text-sm flex flex-wrap items-center justify-between gap-3">
                <div>
                    <strong>Hidden by You:</strong> This discussion is currently hidden from the public catalog. You can unhide it anytime from Edit Forum.
                </div>
                <a href="{{ route('forum.edit', $post) }}" class="text-xs font-bold text-[#1c9c8c] hover:underline">
                    Manage Visibility &rarr;
                </a>
            </div>
        @elseif ($post->isUnderReview())
            <div class="p-4 rounded-2xl bg-[#fff3e6] border border-[#fde2c8] text-[#9a3412] text-xs sm:text-sm">
                <strong>Under Review by Admin:</strong> This discussion has been flagged and is currently being reviewed by MindLink administrators.
            </div>
        @endif

        <!-- Main Post Content Card -->
        <article class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-6 sm:p-8 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#e6f5f0] text-[#1c9c8c]">
                        {{ $post->category?->name ?? 'General Support' }}
                    </span>
                    <span class="text-xs text-slate-500">
                        Posted by <strong class="text-[#0f2a4a]">{{ $post->display_author }}</strong>
                    </span>
                </div>
                <span class="text-xs text-slate-400">
                    {{ $post->created_at->format('d M Y, H:i') }}
                </span>
            </div>

            <h2 class="text-xl sm:text-2xl font-extrabold text-[#0f2a4a] tracking-tight">
                {{ $post->title }}
            </h2>

            <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line pt-2 border-t border-slate-100">
                {{ $post->content }}
            </div>
        </article>

        <!-- Comments & Nested Replies Section -->
        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-6 sm:p-7 space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-[#0f2a4a]">
                    Peer Comments &amp; Replies
                </h3>
                <span class="text-xs font-semibold text-slate-500">
                    {{ $post->topLevelComments->count() }} top-level thread(s)
                </span>
            </div>

            @if ($errors->any())
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Comment List -->
            <div class="space-y-4">
                @forelse ($post->topLevelComments as $comment)
                    @php
                        $isCommentOwner = $comment->user_id === Auth::id();
                    @endphp
                    <div class="p-4 rounded-2xl border border-slate-200/80 bg-[#f8fafc] space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 text-xs">
                                <span class="font-bold text-[#0f2a4a]">{{ $comment->display_author }}</span>
                                @if ($isCommentOwner)
                                    <span class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-bold">You</span>
                                @endif
                                @if ($comment->status === \App\Models\Forum_Comment::STATUS_FLAGGED)
                                    <span class="px-2 py-0.5 rounded-full bg-[#fff3e6] text-[#d97706] text-[10px] font-bold">
                                        Under Review
                                    </span>
                                @endif
                            </div>
                            <span class="text-[11px] text-slate-400">
                                {{ $comment->created_at->format('d M Y, H:i') }}
                            </span>
                        </div>

                        <p class="text-sm text-slate-700 whitespace-pre-line leading-relaxed">
                            {{ $comment->content }}
                        </p>

                        <!-- Comment Actions -->
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            @if ($post->isPubliclyVisible())
                                <button
                                    type="button"
                                    dusk="reply-comment-{{ $comment->id }}"
                                    @click="startReply({{ $comment->id }}, @js($comment->display_author))"
                                    class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0f2a4a] hover:text-[#1c9c8c] transition"
                                >
                                    <img src="{{ asset('images/icons/reply-all.png') }}" alt="" class="w-4 h-4 object-contain">
                                    <span>Reply</span>
                                </button>
                            @endif

                            @if (! $isCommentOwner && $post->isPubliclyVisible())
                                <a
                                    href="{{ route('forum.report.create', ['comment_id' => $comment->id]) }}"
                                    dusk="report-comment-{{ $comment->id }}"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-rose-600 hover:text-rose-700 transition"
                                >
                                    <img src="{{ asset('images/icons/octagon-exclamation-point_red.png') }}" alt="" class="w-4 h-4 object-contain">
                                    <span>Report</span>
                                </a>
                            @endif

                            @if ($isCommentOwner)
                                <form
                                    method="POST"
                                    action="{{ route('forum.comments.destroy', $comment) }}"
                                    onsubmit="return confirm('Delete this comment?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        dusk="delete-comment-{{ $comment->id }}"
                                        class="inline-flex items-center gap-1 text-xs font-bold text-slate-500 hover:text-rose-600 transition"
                                    >
                                        <img src="{{ asset('images/icons/trash_grey.png') }}" alt="" class="w-3.5 h-3.5 object-contain">
                                        <span>Delete</span>
                                    </button>
                                </form>
                            @endif
                        </div>

                        <!-- Nested Replies (Level 2) -->
                        @if ($comment->replies->isNotEmpty())
                            <div class="mt-3 pl-4 sm:pl-6 border-l-2 border-[#1c9c8c]/40 space-y-2.5">
                                @foreach ($comment->replies as $reply)
                                    @php
                                        $isReplyOwner = $reply->user_id === Auth::id();
                                    @endphp
                                    <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 space-y-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold text-[#0f2a4a]">{{ $reply->display_author }}</span>
                                                @if ($isReplyOwner)
                                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold">You</span>
                                                @endif
                                                @if ($reply->status === \App\Models\Forum_Comment::STATUS_FLAGGED)
                                                    <span class="px-2 py-0.5 rounded-full bg-[#fff3e6] text-[#d97706] text-[10px] font-bold">
                                                        Under Review
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="text-[11px] text-slate-400">
                                                {{ $reply->created_at->format('d M Y, H:i') }}
                                            </span>
                                        </div>

                                        <p class="text-xs sm:text-sm text-slate-700 whitespace-pre-line leading-relaxed">
                                            {{ $reply->content }}
                                        </p>

                                        <div class="flex flex-wrap items-center gap-3">
                                            @if (! $isReplyOwner && $post->isPubliclyVisible())
                                                <a
                                                    href="{{ route('forum.report.create', ['comment_id' => $reply->id]) }}"
                                                    dusk="report-comment-{{ $reply->id }}"
                                                    class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 hover:text-rose-700 transition"
                                                >
                                                    <img src="{{ asset('images/icons/octagon-exclamation-point_red.png') }}" alt="" class="w-3.5 h-3.5 object-contain">
                                                    <span>Report</span>
                                                </a>
                                            @endif

                                            @if ($isReplyOwner)
                                                <form
                                                    method="POST"
                                                    action="{{ route('forum.comments.destroy', $reply) }}"
                                                    onsubmit="return confirm('Delete this reply?');"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        dusk="delete-comment-{{ $reply->id }}"
                                                        class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-500 hover:text-rose-600 transition"
                                                    >
                                                        <img src="{{ asset('images/icons/trash_grey.png') }}" alt="" class="w-3.5 h-3.5 object-contain">
                                                        <span>Delete</span>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="py-8 text-center text-xs sm:text-sm text-slate-400">
                        No comments yet. Be the first to share a supportive response!
                    </div>
                @endforelse
            </div>

            <!-- Comment / Reply Composer -->
            @if ($post->isPubliclyVisible())
                <form
                    method="POST"
                    action="{{ route('forum.comments.store', $post) }}"
                    class="pt-4 border-t border-slate-100 space-y-3"
                >
                    @csrf
                    <input type="hidden" name="parent_id" :value="replyingToId ?? ''">

                    <!-- Active Reply Indicator -->
                    <div
                        x-show="replyingToId !== null"
                        style="display: none;"
                        class="flex items-center justify-between px-3.5 py-2 rounded-xl bg-[#0f2a4a] text-white text-xs"
                    >
                        <span>
                            Replying to <strong x-text="replyingToAuthor"></strong>
                        </span>
                        <button
                            type="button"
                            @click="cancelReply()"
                            class="text-xs font-bold text-rose-300 hover:text-white transition"
                        >
                            Cancel Reply &times;
                        </button>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
                        <div class="flex-1">
                            <label for="commentContentInput" class="sr-only">Write a comment or reply</label>
                            <textarea
                                id="commentContentInput"
                                name="content"
                                rows="3"
                                required
                                minlength="2"
                                maxlength="2000"
                                placeholder="Write a supportive comment or reply..."
                                class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c]"
                            >{{ old('content') }}</textarea>
                        </div>

                        <button
                            type="submit"
                            dusk="submit-comment-btn"
                            class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-sm font-bold shadow-2xs transition shrink-0"
                        >
                            <span x-text="replyingToId ? 'Send Reply' : 'Post Comment'">Post Comment</span>
                            <img src="{{ asset('images/icons/send-horizontal.png') }}" alt="" class="w-4 h-4 object-contain">
                        </button>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                        <input
                            type="checkbox"
                            name="is_anonymous"
                            value="1"
                            {{ old('is_anonymous') ? 'checked' : '' }}
                            class="rounded border-slate-300 text-[#1c9c8c] focus:ring-[#1c9c8c]"
                        >
                        <span>Post this comment anonymously</span>
                    </label>
                </form>
            @else
                <div class="pt-4 border-t border-slate-100 text-xs text-slate-500 italic">
                    New comments are disabled while this discussion is hidden.
                </div>
            @endif
        </section>
    </div>
</x-app-layout>