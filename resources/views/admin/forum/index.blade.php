<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Community Forum: Forum Moderation Management
        </h1>
    </x-slot>

    <div
        class="space-y-6"
        x-data="{
            modalOpen: false,
            targetType: 'post',
            targetLabel: '',
            actionUrl: '',
            reason: '',
            openModerateModal(type, label, url) {
                this.targetType = type;
                this.targetLabel = label;
                this.actionUrl = url;
                this.reason = '';
                this.modalOpen = true;
            },
            closeModal() {
                this.modalOpen = false;
            }
        }"
    >
        <!-- Top Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('dashboard') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold shadow-2xs transition"
                >
                    <img src="{{ asset('images/icons/square-arrow-left-exit.png') }}" alt="" class="w-4 h-4 object-contain">
                    <span>Back to Overview</span>
                </a>
                <div>
                    <h2 class="text-lg sm:text-xl font-bold text-[#0f2a4a]">Moderation Queue &amp; Audit Control</h2>
                    <p class="text-xs text-slate-500">Review student reports, manage forum visibility, and audit all moderation actions.</p>
                </div>
            </div>
        </div>

        <!-- Validation Errors -->
        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm shadow-2xs">
                <p class="font-bold mb-1">Moderation action could not be completed:</p>
                <ul class="list-disc pl-5 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Top Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-[#fef4ea] border border-[#fed7aa] shadow-2xs flex items-center justify-between">
                <div>
                    <div class="text-xs font-medium text-[#9a3412]">Pending Reports</div>
                    <div class="text-3xl font-extrabold text-[#ea580c] mt-1">{{ $metrics['pending_reports'] }}</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-[#ea580c] text-white flex items-center justify-center font-bold text-sm shadow-xs">
                    !
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-[#ebf8f3] border border-[#bbf7d0] shadow-2xs flex items-center justify-between">
                <div>
                    <div class="text-xs font-medium text-[#065f46]">Total Discussions</div>
                    <div class="text-3xl font-extrabold text-[#059669] mt-1">{{ $metrics['total_posts'] }}</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-[#0d9488] text-white flex items-center justify-center font-bold text-sm shadow-xs">
                    F
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex items-center justify-between">
                <div>
                    <div class="text-xs font-medium text-slate-500">Hidden / Removed</div>
                    <div class="text-3xl font-extrabold text-slate-900 mt-1">{{ $metrics['moderated_content'] }}</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-slate-800 text-white flex items-center justify-center font-bold text-sm shadow-xs">
                    M
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex items-center justify-between">
                <div>
                    <div class="text-xs font-medium text-slate-500">Logged Actions</div>
                    <div class="text-3xl font-extrabold text-slate-900 mt-1">{{ $metrics['total_actions'] }}</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-sm">
                    L
                </div>
            </div>
        </div>

        <!-- Section Tabs -->
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
            @php
                $tabs = [
                    'reports' => 'Reported Content (' . $metrics['pending_reports'] . ' Pending)',
                    'posts' => 'All Forum Posts',
                    'comments' => 'All Comments',
                    'logs' => 'Moderation Logs',
                ];
            @endphp
            @foreach ($tabs as $tabKey => $tabLabel)
                <a
                    href="{{ route('admin.forum.index', ['tab' => $tabKey]) }}"
                    dusk="admin-forum-tab-{{ $tabKey }}"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $activeTab === $tabKey ? 'bg-[#0f2a4a] text-white shadow-2xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}"
                >
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>

        <!-- ============================================================= -->
        <!-- TAB 1: REPORTED CONTENT (Default Figma View)                  -->
        <!-- ============================================================= -->
        @if ($activeTab === 'reports')
            <div class="space-y-4">
                <!-- Report Status Filters -->
                <div class="flex flex-wrap items-center gap-2">
                    @php
                        $reportStatuses = [
                            '' => 'All Reports',
                            'pending' => 'Pending',
                            'reviewed' => 'Reviewed',
                            'dismissed' => 'Dismissed',
                        ];
                    @endphp
                    @foreach ($reportStatuses as $statusVal => $statusLabel)
                        <a
                            href="{{ route('admin.forum.index', array_filter(['tab' => 'reports', 'report_status' => $statusVal ?: null])) }}"
                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ (string) $reportStatusFilter === (string) $statusVal ? 'bg-[#0f2a4a] text-white' : 'bg-[#e6f5f0] text-[#1c9c8c] hover:bg-[#d0ede3]' }}"
                        >
                            {{ $statusLabel }}
                        </a>
                    @endforeach
                </div>

                <!-- Reports Table -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-[#0f2a4a] text-white text-xs uppercase tracking-wider">
                                <tr>
                                    <th scope="col" class="py-4 px-5">Report ID</th>
                                    <th scope="col" class="py-4 px-5">Content Type</th>
                                    <th scope="col" class="py-4 px-5 text-center">Anonymous</th>
                                    <th scope="col" class="py-4 px-5">Report Date</th>
                                    <th scope="col" class="py-4 px-5">Report Status</th>
                                    <th scope="col" class="py-4 px-5">Content Status</th>
                                    <th scope="col" class="py-4 px-5 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse ($reports as $report)
                                    @php
                                        $reportBadge = match ($report->status) {
                                            'pending' => 'bg-[#fff3e6] text-[#ea580c] border border-[#fed7aa]',
                                            'reviewed' => 'bg-blue-50 text-blue-700 border border-blue-200',
                                            'dismissed' => 'bg-slate-100 text-slate-600 border border-slate-200',
                                            default => 'bg-slate-100 text-slate-600',
                                        };

                                        $targetStatusLabel = $report->target_status_label;
                                        $contentBadge = match ($targetStatusLabel) {
                                            'Removed by Admin' => 'bg-rose-100 text-rose-700 border border-rose-200',
                                            'Hidden by Admin' => 'bg-slate-900 text-white',
                                            'Hidden' => 'bg-slate-200 text-slate-700',
                                            'Under Review by Admin' => 'bg-amber-100 text-amber-800 border border-amber-200',
                                            default => 'bg-[#e6f5f0] text-[#1c9c8c] border border-[#cdece2]',
                                        };
                                    @endphp
                                    <tr class="hover:bg-[#f8fafc] transition">
                                        <td class="py-4 px-5 font-bold text-[#0f2a4a] whitespace-nowrap">
                                            #{{ $report->id }}
                                        </td>
                                        <td class="py-4 px-5">
                                            <span class="font-bold text-[#0f2a4a]">{{ $report->content_type_label }}</span>
                                            <div class="text-xs text-slate-500 mt-0.5 max-w-xs truncate">
                                                @if ($report->comment)
                                                    {{ Str::limit($report->comment->content, 55) }}
                                                @elseif ($report->post)
                                                    {{ Str::limit($report->post->title, 55) }}
                                                @else
                                                    Content unavailable
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-4 px-5 text-center whitespace-nowrap">
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $report->target_is_anonymous ? 'bg-[#0f2a4a] text-white' : 'bg-slate-100 text-slate-600' }}">
                                                {{ $report->target_is_anonymous ? 'YES' : 'NO' }}
                                            </span>
                                        </td>
                                        <td class="py-4 px-5 text-xs text-slate-500 whitespace-nowrap">
                                            {{ $report->created_at->format('d M Y, H:i') }}
                                        </td>
                                        <td class="py-4 px-5 whitespace-nowrap">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $reportBadge }}">
                                                {{ ucfirst($report->status) }}
                                            </span>
                                        </td>
                                        <td class="py-4 px-5 whitespace-nowrap">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $contentBadge }}">
                                                {{ $targetStatusLabel }}
                                            </span>
                                        </td>
                                        <td class="py-4 px-5 text-center whitespace-nowrap">
                                            <a
                                                href="{{ route('admin.forum.reports.show', $report) }}"
                                                dusk="view-report-{{ $report->id }}"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold shadow-2xs transition"
                                            >
                                                <span>View Detail</span>
                                                <img src="{{ asset('images/icons/search.png') }}" alt="" class="w-3.5 h-3.5 object-contain brightness-0 invert">
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="py-12 text-center text-slate-400">
                                            No forum reports found matching this filter.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($reports->hasPages())
                        <div class="p-4 border-t border-slate-100 bg-[#f8fafc]">
                            {{ $reports->links() }}
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- ============================================================= -->
        <!-- TAB 2: ALL FORUM POSTS (Proactive Moderation)                 -->
        <!-- ============================================================= -->
        @if ($activeTab === 'posts')
            <div class="space-y-4">
                <form method="GET" action="{{ route('admin.forum.index') }}" class="flex flex-col md:flex-row gap-3">
                    <input type="hidden" name="tab" value="posts">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search discussions by title or content..."
                        class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c]"
                    >
                    <select
                        name="category"
                        class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c]"
                    >
                        <option value="">All Categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" {{ $categoryFilter === $category->slug ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    <select
                        name="status"
                        class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c]"
                    >
                        <option value="">All Statuses</option>
                        <option value="published" {{ $statusFilter === 'published' ? 'selected' : '' }}>Published</option>
                        <option value="flagged" {{ $statusFilter === 'flagged' ? 'selected' : '' }}>Under Review</option>
                        <option value="hidden" {{ $statusFilter === 'hidden' ? 'selected' : '' }}>Hidden</option>
                        <option value="removed" {{ $statusFilter === 'removed' ? 'selected' : '' }}>Removed</option>
                    </select>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-sm font-bold transition">
                        Filter
                    </button>
                </form>

                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-[#0f2a4a] text-white text-xs uppercase tracking-wider">
                                <tr>
                                    <th scope="col" class="py-4 px-5">ID</th>
                                    <th scope="col" class="py-4 px-5">Discussion</th>
                                    <th scope="col" class="py-4 px-5">Author (Admin View)</th>
                                    <th scope="col" class="py-4 px-5">Status</th>
                                    <th scope="col" class="py-4 px-5 text-center">Pending Reports</th>
                                    <th scope="col" class="py-4 px-5 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse ($posts as $post)
                                    @php
                                        $badgeClasses = match (true) {
                                            $post->isRemoved() => 'bg-rose-100 text-rose-700 border border-rose-200',
                                            $post->isHiddenByAdmin() => 'bg-slate-900 text-white',
                                            $post->isHiddenByOwner() => 'bg-slate-200 text-slate-700',
                                            $post->isUnderReview() => 'bg-amber-100 text-amber-800 border border-amber-200',
                                            default => 'bg-[#e6f5f0] text-[#1c9c8c] border border-[#cdece2]',
                                        };
                                    @endphp
                                    <tr class="hover:bg-[#f8fafc] transition">
                                        <td class="py-4 px-5 font-bold text-[#0f2a4a]">#{{ $post->id }}</td>
                                        <td class="py-4 px-5">
                                            <div class="font-bold text-[#0f2a4a]">{{ $post->title }}</div>
                                            <div class="text-xs text-slate-500 mt-0.5">
                                                {{ $post->category?->name ?? 'General' }} &bull; {{ $post->comments_count }} comment(s) &bull; {{ $post->created_at->format('d M Y') }}
                                            </div>
                                        </td>
                                        <td class="py-4 px-5 text-xs">
                                            <div class="font-bold text-slate-800">{{ $post->user?->name ?? 'Unknown' }}</div>
                                            <div class="text-slate-400">{{ $post->user?->email }}</div>
                                            @if ($post->is_anonymous)
                                                <span class="inline-block mt-1 px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold">
                                                    Posted Anonymously
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-5 whitespace-nowrap">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $badgeClasses }}">
                                                {{ $post->status_label }}
                                            </span>
                                        </td>
                                        <td class="py-4 px-5 text-center font-bold {{ $post->pending_reports_count > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                            {{ $post->pending_reports_count }}
                                        </td>
                                        <td class="py-4 px-5 text-center whitespace-nowrap">
                                            <button
                                                type="button"
                                                dusk="moderate-post-btn-{{ $post->id }}"
                                                @click="openModerateModal('post', @js('Post #' . $post->id . ': ' . $post->title), @js(route('admin.forum.posts.moderate', $post)))"
                                                class="px-3.5 py-2 rounded-xl bg-[#0f2a4a] hover:bg-[#1b3d66] text-white text-xs font-bold transition"
                                            >
                                                Moderate
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-12 text-center text-slate-400">
                                            No discussions found matching your filters.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($posts->hasPages())
                        <div class="p-4 border-t border-slate-100 bg-[#f8fafc]">
                            {{ $posts->links() }}
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- ============================================================= -->
        <!-- TAB 3: ALL COMMENTS (Proactive Moderation)                    -->
        <!-- ============================================================= -->
        @if ($activeTab === 'comments')
            <div class="space-y-4">
                <form method="GET" action="{{ route('admin.forum.index') }}" class="flex flex-col md:flex-row gap-3">
                    <input type="hidden" name="tab" value="comments">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search comments by text..."
                        class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c]"
                    >
                    <select
                        name="status"
                        class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c]"
                    >
                        <option value="">All Statuses</option>
                        <option value="published" {{ $statusFilter === 'published' ? 'selected' : '' }}>Published</option>
                        <option value="flagged" {{ $statusFilter === 'flagged' ? 'selected' : '' }}>Under Review</option>
                        <option value="hidden" {{ $statusFilter === 'hidden' ? 'selected' : '' }}>Hidden</option>
                        <option value="removed" {{ $statusFilter === 'removed' ? 'selected' : '' }}>Removed</option>
                    </select>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-sm font-bold transition">
                        Filter
                    </button>
                </form>

                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-[#0f2a4a] text-white text-xs uppercase tracking-wider">
                                <tr>
                                    <th scope="col" class="py-4 px-5">ID</th>
                                    <th scope="col" class="py-4 px-5">Comment Content</th>
                                    <th scope="col" class="py-4 px-5">Author (Admin View)</th>
                                    <th scope="col" class="py-4 px-5">Status</th>
                                    <th scope="col" class="py-4 px-5 text-center">Pending Reports</th>
                                    <th scope="col" class="py-4 px-5 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse ($comments as $comment)
                                    @php
                                        $commentBadge = match ($comment->status) {
                                            'removed' => 'bg-rose-100 text-rose-700 border border-rose-200',
                                            'hidden' => 'bg-slate-900 text-white',
                                            'flagged' => 'bg-amber-100 text-amber-800 border border-amber-200',
                                            default => 'bg-[#e6f5f0] text-[#1c9c8c] border border-[#cdece2]',
                                        };
                                    @endphp
                                    <tr class="hover:bg-[#f8fafc] transition">
                                        <td class="py-4 px-5 font-bold text-[#0f2a4a]">#{{ $comment->id }}</td>
                                        <td class="py-4 px-5">
                                            <div class="text-xs sm:text-sm text-slate-800">{{ Str::limit($comment->content, 110) }}</div>
                                            <div class="text-[11px] text-slate-400 mt-1">
                                                On forum: <strong>{{ $comment->post?->title ?? 'Deleted Forum' }}</strong> &bull; {{ $comment->created_at->format('d M Y, H:i') }}
                                            </div>
                                        </td>
                                        <td class="py-4 px-5 text-xs">
                                            <div class="font-bold text-slate-800">{{ $comment->user?->name ?? 'Unknown' }}</div>
                                            <div class="text-slate-400">{{ $comment->user?->email }}</div>
                                            @if ($comment->is_anonymous)
                                                <span class="inline-block mt-1 px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold">
                                                    Posted Anonymously
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-5 whitespace-nowrap">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $commentBadge }}">
                                                {{ $comment->status_label }}
                                            </span>
                                        </td>
                                        <td class="py-4 px-5 text-center font-bold {{ $comment->pending_reports_count > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                            {{ $comment->pending_reports_count }}
                                        </td>
                                        <td class="py-4 px-5 text-center whitespace-nowrap">
                                            <button
                                                type="button"
                                                dusk="moderate-comment-btn-{{ $comment->id }}"
                                                @click="openModerateModal('comment', @js('Comment #' . $comment->id), @js(route('admin.forum.comments.moderate', $comment)))"
                                                class="px-3.5 py-2 rounded-xl bg-[#0f2a4a] hover:bg-[#1b3d66] text-white text-xs font-bold transition"
                                            >
                                                Moderate
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-12 text-center text-slate-400">
                                            No comments found matching your filters.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($comments->hasPages())
                        <div class="p-4 border-t border-slate-100 bg-[#f8fafc]">
                            {{ $comments->links() }}
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- ============================================================= -->
        <!-- TAB 4: MODERATION AUDIT LOGS (PBI-37)                         -->
        <!-- ============================================================= -->
        @if ($activeTab === 'logs')
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#0f2a4a] text-white text-xs uppercase tracking-wider">
                            <tr>
                                <th scope="col" class="py-4 px-5">Log ID</th>
                                <th scope="col" class="py-4 px-5">Date &amp; Time</th>
                                <th scope="col" class="py-4 px-5">Administrator</th>
                                <th scope="col" class="py-4 px-5">Target</th>
                                <th scope="col" class="py-4 px-5">Action</th>
                                <th scope="col" class="py-4 px-5">Reason</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse ($moderationLogs as $log)
                                @php
                                    $actionBadge = match ($log->action) {
                                        'flagged' => 'bg-amber-100 text-amber-800 border border-amber-200',
                                        'removed' => 'bg-rose-100 text-rose-700 border border-rose-200',
                                        'hidden' => 'bg-slate-900 text-white',
                                        'restored' => 'bg-[#e6f5f0] text-[#1c9c8c] border border-[#cdece2]',
                                        'dismissed_report' => 'bg-slate-100 text-slate-700 border border-slate-200',
                                        default => 'bg-slate-100 text-slate-700',
                                    };
                                @endphp
                                <tr class="hover:bg-[#f8fafc] transition">
                                    <td class="py-4 px-5 font-bold text-[#0f2a4a]">#{{ $log->id }}</td>
                                    <td class="py-4 px-5 text-xs text-slate-500 whitespace-nowrap">
                                        {{ $log->created_at->format('d M Y, H:i') }}
                                    </td>
                                    <td class="py-4 px-5 text-xs font-bold text-[#0f2a4a]">
                                        {{ $log->admin?->name ?? 'Admin' }}
                                    </td>
                                    <td class="py-4 px-5 text-xs">
                                        @if ($log->comment_id)
                                            <span class="font-bold text-[#0f2a4a]">Comment #{{ $log->comment_id }}</span>
                                            <div class="text-slate-400 truncate max-w-xs">{{ Str::limit($log->comment?->content, 50) }}</div>
                                        @elseif ($log->post_id)
                                            <span class="font-bold text-[#0f2a4a]">Forum #{{ $log->post_id }}</span>
                                            <div class="text-slate-400 truncate max-w-xs">{{ Str::limit($log->post?->title, 50) }}</div>
                                        @else
                                            <span class="text-slate-400">N/A</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $actionBadge }}">
                                            {{ ucwords(str_replace('_', ' ', $log->action)) }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-5 text-xs text-slate-600 max-w-sm">
                                        {{ $log->reason }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-slate-400">
                                        No moderation actions have been recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($moderationLogs->hasPages())
                    <div class="p-4 border-t border-slate-100 bg-[#f8fafc]">
                        {{ $moderationLogs->links() }}
                    </div>
                @endif
            </div>
        @endif

        <!-- Proactive Moderation Modal (Used on All Posts & All Comments Tabs) -->
        <div
            x-show="modalOpen"
            x-transition.opacity
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
        >
            <div @click.away="closeModal()" class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full p-6 space-y-5 shadow-2xl">
                <div class="flex items-start justify-between border-b border-slate-100 pb-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#1c9c8c]">Admin Moderation Action</span>
                        <h3 class="text-base font-bold text-[#0f2a4a] mt-0.5" x-text="targetLabel"></h3>
                    </div>
                    <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
                </div>

                <form method="POST" :action="actionUrl" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="modalModerationReason" class="block text-xs font-bold text-[#0f2a4a] mb-1.5">
                            Moderation Reason (Logged to Audit Trail) <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="modalModerationReason"
                            name="reason"
                            x-model="reason"
                            rows="4"
                            required
                            minlength="5"
                            maxlength="1000"
                            placeholder="Explain the moderation decision (minimum 5 characters)..."
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c]"
                        ></textarea>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2">
                        <button
                            type="submit"
                            name="action"
                            value="flagged"
                            class="px-3 py-2.5 rounded-xl bg-[#f59e0b] hover:bg-[#d97706] text-white text-xs font-bold transition"
                        >
                            In Review
                        </button>
                        <button
                            type="submit"
                            name="action"
                            value="removed"
                            class="px-3 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition"
                        >
                            Remove
                        </button>
                        <button
                            type="submit"
                            name="action"
                            value="hidden"
                            class="px-3 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition"
                        >
                            Hide
                        </button>
                        <button
                            type="submit"
                            name="action"
                            value="restored"
                            class="px-3 py-2.5 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold transition"
                        >
                            Restore
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>