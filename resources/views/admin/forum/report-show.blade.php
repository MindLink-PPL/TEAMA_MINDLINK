<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Community Forum: Forum Moderation Management
        </h1>
    </x-slot>

    @php
        $isCommentReport = $targetComment !== null;
        $targetAuthor = $isCommentReport ? $targetComment->user : $targetPost?->user;
        $targetIsAnonymous = $isCommentReport ? $targetComment->is_anonymous : ($targetPost?->is_anonymous ?? false);
        $targetContent = $isCommentReport ? $targetComment->content : ($targetPost?->content ?? '');
        $targetStatusLabel = $isCommentReport ? $targetComment->status_label : ($targetPost?->status_label ?? 'Unknown');

        $moderateRoute = $isCommentReport
            ? route('admin.forum.comments.moderate', $targetComment)
            : ($targetPost ? route('admin.forum.posts.moderate', $targetPost) : null);

        $reportBadge = match ($report->status) {
            'pending' => 'bg-[#fff3e6] text-[#ea580c] border border-[#fed7aa]',
            'reviewed' => 'bg-blue-50 text-blue-700 border border-blue-200',
            'dismissed' => 'bg-slate-100 text-slate-600 border border-slate-200',
            default => 'bg-slate-100 text-slate-600',
        };

        $contentBadge = match ($targetStatusLabel) {
            'Removed by Admin' => 'bg-rose-100 text-rose-700 border border-rose-200',
            'Hidden by Admin' => 'bg-slate-900 text-white',
            'Hidden' => 'bg-slate-200 text-slate-700',
            'Under Review by Admin' => 'bg-amber-100 text-amber-800 border border-amber-200',
            default => 'bg-[#e6f5f0] text-[#1c9c8c] border border-[#cdece2]',
        };
    @endphp

    <div class="max-w-4xl mx-auto space-y-6" x-data="{ showContent: true }">
        <!-- Back Button -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('admin.forum.index', ['tab' => 'reports']) }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold shadow-2xs transition"
            >
                <img src="{{ asset('images/icons/square-arrow-left-exit.png') }}" alt="" class="w-4 h-4 object-contain">
                <span>Back to Moderation Queue</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $reportBadge }}">
                    Report: {{ ucfirst($report->status) }}
                </span>
                <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $contentBadge }}">
                    Content: {{ $targetStatusLabel }}
                </span>
            </div>
        </div>

        <!-- Validation Errors -->
        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-2xs">
                <p class="font-bold mb-1">Please fix the following before applying moderation:</p>
                <ul class="list-disc pl-5 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Report Detail Card -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-6 sm:p-8 space-y-5">
            <!-- Header Row -->
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-[#0f2a4a]">
                        {{ $isCommentReport ? 'Reported Inappropriate Comment / Reply' : 'Reported Inappropriate Forum' }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Report #{{ $report->id }} &bull; Submitted {{ $report->created_at->format('d M Y, H:i') }}
                    </p>
                </div>
                <span class="text-xs font-semibold text-slate-500">
                    Category: <strong class="text-[#0f2a4a]">{{ $targetPost?->category?->name ?? 'General Support' }}</strong>
                </span>
            </div>

            <!-- Reporter & Target Metadata -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs sm:text-sm bg-[#f8fafc] border border-slate-200/80 rounded-xl p-4">
                <div class="space-y-1.5">
                    <div>
                        <span class="text-slate-500 font-semibold">Reported by:</span>
                        <span class="font-bold text-[#0f2a4a]">{{ $report->reporter?->name ?? 'Unknown Student' }}</span>
                    </div>
                    <div class="text-xs text-slate-500">
                        {{ $report->reporter?->email ?? '-' }}
                    </div>
                    <div class="pt-1">
                        @if ($isCommentReport)
                            <span class="text-slate-500 font-semibold">Comment ID:</span>
                            <span class="font-bold text-[#0f2a4a]">#{{ $targetComment->id }}</span>
                        @elseif ($targetPost)
                            <span class="text-slate-500 font-semibold">Forum ID:</span>
                            <span class="font-bold text-[#0f2a4a]">#{{ $targetPost->id }}</span>
                        @endif
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div>
                        <span class="text-slate-500 font-semibold">
                            {{ $isCommentReport ? 'User Associated with Comment:' : 'User Associated with Forum:' }}
                        </span>
                        <span class="font-bold text-[#0f2a4a]">{{ $targetAuthor?->name ?? 'Unknown Student' }}</span>
                    </div>
                    <div class="text-xs text-slate-500">
                        User Email: <span class="font-medium text-slate-700">{{ $targetAuthor?->email ?? '-' }}</span>
                    </div>
                    @if ($targetIsAnonymous)
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#0f2a4a] text-white text-[10px] font-bold">
                            Anonymous to Students (Real identity shown to Admin only)
                        </span>
                    @endif
                </div>
            </div>

            @if ($targetPost)
                <div class="text-xs sm:text-sm">
                    <span class="font-bold text-[#0f2a4a]">Forum Title:</span>
                    <span class="text-slate-700">{{ $targetPost->title }}</span>
                </div>
            @endif

            <!-- Collapsible Flagged Content Box -->
            <div class="space-y-2">
                <button
                    type="button"
                    @click="showContent = !showContent"
                    class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-[#0f2a4a] hover:text-[#1c9c8c] transition"
                >
                    <span>{{ $isCommentReport ? 'Flagged Comment Content' : 'Flagged Forum Content' }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-[11px] font-semibold text-slate-600" x-text="showContent ? 'Hide' : 'Show'"></span>
                </button>

                <div
                    x-show="showContent"
                    class="p-4 rounded-xl bg-slate-100 border border-slate-200 text-xs sm:text-sm text-slate-800 whitespace-pre-line leading-relaxed"
                >
                    {{ $targetContent }}
                </div>
            </div>

            <!-- Student Reporter Explanation -->
            <div class="space-y-1.5">
                <h3 class="text-xs sm:text-sm font-bold text-[#0f2a4a]">Reporter Explanation</h3>
                <div class="p-4 rounded-xl bg-white border border-slate-200 text-xs sm:text-sm text-slate-700 whitespace-pre-line leading-relaxed">
                    {{ $report->reason }}
                </div>
            </div>

            <!-- Admin Moderation Form & 4 Colored Action Buttons -->
            @if ($moderateRoute)
                <form method="POST" action="{{ $moderateRoute }}" class="pt-4 border-t border-slate-100 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="adminModerationReason" class="block text-sm font-bold text-[#0f2a4a] mb-1.5">
                            Admin Moderation Note / Reason <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="adminModerationReason"
                            name="reason"
                            rows="3"
                            required
                            minlength="5"
                            maxlength="1000"
                            placeholder="Record the reason for your moderation decision (required for audit log, minimum 5 characters)..."
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-xs sm:text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c]"
                        >{{ old('reason') }}</textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5">
                        <!-- Yellow: Mark as Under Review -->
                        <button
                            type="submit"
                            name="action"
                            value="flagged"
                            dusk="admin-action-flag"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#f59e0b] hover:bg-[#d97706] text-white text-xs font-bold shadow-2xs transition"
                        >
                            <img src="{{ asset('images/icons/rotate-cw-fading-clock.png') }}" alt="" class="w-4 h-4 object-contain">
                            <span>Mark In Review</span>
                        </button>

                        <!-- Red: Remove (Marked "Removed by Admin" in student library) -->
                        <button
                            type="submit"
                            name="action"
                            value="removed"
                            dusk="admin-action-remove"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-2xs transition"
                        >
                            <img src="{{ asset('images/icons/trash_white.png') }}" alt="" class="w-4 h-4 object-contain">
                            <span>Remove</span>
                        </button>

                        <!-- Black: Hide (Admin-only unhide) -->
                        <button
                            type="submit"
                            name="action"
                            value="hidden"
                            dusk="admin-action-hide"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-2xs transition"
                        >
                            <img src="{{ asset('images/icons/octagon-exclamation-point.png') }}" alt="" class="w-4 h-4 object-contain">
                            <span>Hide</span>
                        </button>

                        <!-- Green: Restore (Back to published & off report queue; re-reportable later) -->
                        <button
                            type="submit"
                            name="action"
                            value="restored"
                            dusk="admin-action-restore"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold shadow-2xs transition"
                        >
                            <span>Restore</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>

        <!-- Moderation History for This Content -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-6 space-y-4">
            <h3 class="text-base font-bold text-[#0f2a4a]">Moderation History for This Content</h3>

            @if ($historyLogs->isEmpty())
                <p class="text-xs text-slate-400 italic">No prior moderation actions have been taken on this item.</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($historyLogs as $log)
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs">
                            <div class="space-y-0.5">
                                <span class="font-bold text-[#0f2a4a]">
                                    {{ ucwords(str_replace('_', ' ', $log->action)) }}
                                </span>
                                <span class="text-slate-400">by {{ $log->admin?->name ?? 'Admin' }}</span>
                                <p class="text-slate-600">{{ $log->reason }}</p>
                            </div>
                            <span class="text-[11px] text-slate-400 shrink-0">
                                {{ $log->created_at->format('d M Y, H:i') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>