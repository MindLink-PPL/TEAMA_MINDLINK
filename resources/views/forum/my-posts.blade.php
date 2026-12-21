<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Community Forum: Your Forum Library
        </h1>
    </x-slot>

    <div class="space-y-6">
        <!-- Header Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('forum.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold shadow-2xs transition"
                >
                    <img src="{{ asset('images/icons/square-arrow-left-exit.png') }}" alt="" class="w-4 h-4 object-contain">
                    <span>Back to Forum</span>
                </a>
                <h2 class="text-lg sm:text-xl font-bold text-[#0f2a4a]">List of Forums You Created</h2>
            </div>

            <a
                href="{{ route('forum.create') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#0f2a4a] hover:bg-[#1b3d66] text-white text-xs font-bold shadow-2xs transition"
            >
                <img src="{{ asset('images/icons/calendar-plus.png') }}" alt="" class="w-4 h-4 object-contain">
                <span>Create New Forum</span>
            </a>
        </div>

        <!-- Search & Status Filter -->
        <div class="space-y-3">
            <form action="{{ route('forum.my-posts') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
                @if ($statusFilter)
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif

                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search your forums by title or content..."
                    class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-2xs focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c]"
                >

                <button
                    type="submit"
                    class="px-6 py-2.5 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-sm font-bold shadow-2xs transition"
                >
                    Search
                </button>
            </form>

            <div class="flex flex-wrap items-center gap-2">
                @php
                    $statusOptions = [
                        '' => 'All Statuses',
                        'published' => 'Published',
                        'flagged' => 'Under Review',
                        'hidden' => 'Hidden',
                        'removed' => 'Removed',
                    ];
                @endphp

                @foreach ($statusOptions as $value => $label)
                    <a
                        href="{{ route('forum.my-posts', array_filter(['status' => $value ?: null, 'search' => $search ?: null])) }}"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ (string) $statusFilter === (string) $value ? 'bg-[#0f2a4a] text-white' : 'bg-[#e6f5f0] text-[#1c9c8c] hover:bg-[#d0ede3]' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Student Forum Table -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#0f2a4a] text-white text-xs uppercase tracking-wider">
                        <tr>
                            <th scope="col" class="py-4 px-5">Forum ID</th>
                            <th scope="col" class="py-4 px-5">Forum Title</th>
                            <th scope="col" class="py-4 px-5">Date Posted</th>
                            <th scope="col" class="py-4 px-5 text-center">Anonymous</th>
                            <th scope="col" class="py-4 px-5">Status</th>
                            <th scope="col" class="py-4 px-5 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($posts as $post)
                            @php
                                $canEdit = $post->canBeEditedBy(Auth::user());
                                $canView = $post->canBeViewedBy(Auth::user());
                                $badgeClasses = match (true) {
                                    $post->isRemoved() => 'bg-rose-100 text-rose-700 border border-rose-200',
                                    $post->isHiddenByAdmin() => 'bg-slate-800 text-white',
                                    $post->isHiddenByOwner() => 'bg-slate-100 text-slate-700 border border-slate-200',
                                    $post->isUnderReview() => 'bg-[#fff3e6] text-[#d97706] border border-[#fde2c8]',
                                    default => 'bg-[#e6f5f0] text-[#1c9c8c] border border-[#cdece2]',
                                };
                            @endphp
                            <tr class="hover:bg-[#f8fafc] transition">
                                <td class="py-4 px-5 font-bold text-[#0f2a4a] whitespace-nowrap">
                                    #{{ $post->id }}
                                </td>
                                <td class="py-4 px-5">
                                    <div class="font-bold text-[#0f2a4a]">{{ $post->title }}</div>
                                    <div class="text-xs text-slate-400 mt-0.5">
                                        {{ $post->category?->name ?? 'General Support' }} &bull; {{ $post->comments_count }} comment(s)
                                    </div>
                                </td>
                                <td class="py-4 px-5 text-xs text-slate-500 whitespace-nowrap">
                                    {{ $post->created_at->format('d M Y') }}
                                </td>
                                <td class="py-4 px-5 text-center whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $post->is_anonymous ? 'bg-[#0f2a4a] text-white' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $post->is_anonymous ? 'YES' : 'NO' }}
                                    </span>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $badgeClasses }}">
                                        {{ $post->status_label }}
                                    </span>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-2">
                                        @if ($canEdit)
                                            <a
                                                href="{{ route('forum.edit', $post) }}"
                                                dusk="library-edit-{{ $post->id }}"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#f59e0b] hover:bg-[#d97706] text-white text-xs font-bold transition"
                                            >
                                                <img src="{{ asset('images/icons/square-pen.png') }}" alt="" class="w-3.5 h-3.5 object-contain">
                                                <span>Edit</span>
                                            </a>
                                        @else
                                            <span
                                                title="Locked by administrator moderation"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-400 border border-slate-200 text-xs font-bold cursor-not-allowed"
                                            >
                                                <img src="{{ asset('images/icons/square-pen_grey.png') }}" alt="" class="w-3.5 h-3.5 object-contain opacity-60">
                                                <span>Locked</span>
                                            </span>
                                        @endif

                                        @if ($canView)
                                            <a
                                                href="{{ route('forum.show', $post) }}"
                                                dusk="library-view-{{ $post->id }}"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold transition"
                                            >
                                                <span>View</span>
                                            </a>
                                        @else
                                            <span
                                                title="Removed by administrator"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 text-slate-400 border border-slate-200 text-xs font-bold cursor-not-allowed"
                                            >
                                                <span>Unavailable</span>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    You have not created any community forum discussions yet.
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
</x-app-layout>