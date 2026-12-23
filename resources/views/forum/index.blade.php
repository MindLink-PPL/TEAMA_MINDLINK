<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Community Forum
        </h1>
    </x-slot>

    <div class="space-y-6">
        <!-- Intro & Primary Action Buttons -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-[#0f2a4a]">Peer support &amp; shared discussions</h2>
                <p class="text-sm text-slate-500 mt-1">
                    Share experiences, ask questions, and support fellow students in a respectful space.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a
                    href="{{ route('forum.create') }}"
                    dusk="create-forum-btn"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs sm:text-sm font-bold shadow-2xs transition"
                >
                    <img src="{{ asset('images/icons/calendar-plus.png') }}" alt="" class="w-4 h-4 object-contain">
                    <span>Create New Forum</span>
                </a>

                <a
                    href="{{ route('forum.my-posts') }}"
                    dusk="my-forums-btn"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#f59e0b] hover:bg-[#d97706] text-white text-xs sm:text-sm font-bold shadow-2xs transition"
                >
                    <img src="{{ asset('images/icons/layout-list.png') }}" alt="" class="w-4 h-4 object-contain">
                    <span>Your Forum Library</span>
                </a>

                <a
                    href="{{ route('forum.saved') }}"
                    dusk="saved-forums-btn"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0f2a4a] hover:bg-[#1b3d66] text-white text-xs sm:text-sm font-bold shadow-2xs transition"
                >
                    <img src="{{ asset('images/icons/filled_bookmark_white.png') }}" alt="" class="w-4 h-4 object-contain">
                    <span>Saved Forums ({{ count($savedPostIds) }})</span>
                </a>
            </div>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('forum.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
            @if ($selectedCategory)
                <input type="hidden" name="category" value="{{ $selectedCategory }}">
            @endif

            <div class="relative flex-1">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search discussions by title or keyword..."
                    class="w-full rounded-xl border border-slate-300 bg-white pl-4 pr-11 py-3 text-sm text-slate-800 shadow-2xs focus:outline-none focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c]"
                >
                <span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center opacity-50">
                    <img src="{{ asset('images/icons/search.png') }}" alt="" class="w-4 h-4 object-contain">
                </span>
            </div>

            <button
                type="submit"
                class="inline-flex items-center justify-center gap-2 bg-[#1c9c8c] hover:bg-[#157a6e] text-white font-semibold px-6 py-3 rounded-xl text-sm shadow-2xs transition"
            >
                <span>Search</span>
            </button>

            @if ($search !== '' || $selectedCategory)
                <a
                    href="{{ route('forum.index') }}"
                    class="inline-flex items-center justify-center px-4 py-3 rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-sm font-semibold transition"
                >
                    Reset
                </a>
            @endif
        </form>

        <!-- Category Filter Pills (PBI-38) -->
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('forum.index', array_filter(['search' => $search ?: null])) }}"
                class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ empty($selectedCategory) ? 'bg-[#0f2a4a] text-white shadow-2xs' : 'bg-[#e6f5f0] text-[#1c9c8c] hover:bg-[#d0ede3]' }}"
            >
                All Categories
            </a>

            @foreach ($categories as $category)
                @php
                    $isActive = (string) $selectedCategory === (string) $category->id || $selectedCategory === $category->slug;
                @endphp
                <a
                    href="{{ route('forum.index', array_filter(['category' => $category->slug, 'search' => $search ?: null])) }}"
                    class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ $isActive ? 'bg-[#0f2a4a] text-white shadow-2xs' : 'bg-[#e6f5f0] text-[#1c9c8c] hover:bg-[#d0ede3]' }}"
                >
                    {{ $category->name }} ({{ $category->posts_count }})
                </a>
            @endforeach
        </div>

        <!-- Discussion Cards Grid -->
        @if ($posts->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200/90 p-10 text-center space-y-3 shadow-2xs">
                <p class="text-base font-bold text-[#0f2a4a]">No discussions found</p>
                <p class="text-xs sm:text-sm text-slate-500">
                    Try adjusting your category filter or search term, or start a new conversation.
                </p>
                <div class="pt-2 flex items-center justify-center gap-3">
                    <a href="{{ route('forum.index') }}" class="text-xs font-semibold text-[#1c9c8c] hover:underline">
                        Clear filters
                    </a>
                    <span class="text-slate-300">|</span>
                    <a href="{{ route('forum.create') }}" class="text-xs font-semibold text-[#0f2a4a] hover:underline">
                        Create New Forum
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($posts as $post)
                    @php
                        $isSaved = in_array($post->id, $savedPostIds, true);
                        $isOwner = $post->user_id === Auth::id();
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-5 flex flex-col justify-between space-y-4 hover:border-[#1c9c8c]/50 transition">
                        <div class="space-y-3">
                            <!-- Category & Status Badges -->
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#e6f5f0] text-[#1c9c8c]">
                                    {{ $post->category?->name ?? 'General Support' }}
                                </span>

                                @if ($post->isUnderReview())
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#fff3e6] text-[#d97706] border border-[#fde2c8]">
                                        Under Review
                                    </span>
                                @endif
                            </div>

                            <!-- Author & Date -->
                            <div class="text-xs text-slate-500 flex items-center justify-between gap-2">
                                <span class="font-semibold text-slate-700 truncate">
                                    {{ $post->display_author }}
                                    @if ($isOwner)
                                        <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-bold">You</span>
                                    @endif
                                </span>
                                <span class="shrink-0 text-[11px] text-slate-400">
                                    {{ $post->created_at->format('d M Y') }}
                                </span>
                            </div>

                            <!-- Title & Excerpt -->
                            <h3 class="text-base font-bold text-[#0f2a4a] leading-snug line-clamp-2">
                                <a href="{{ route('forum.show', $post) }}" class="hover:text-[#1c9c8c] transition">
                                    {{ $post->title }}
                                </a>
                            </h3>

                            <p class="text-xs text-slate-600 leading-relaxed line-clamp-3">
                                {{ Str::limit($post->content, 135) }}
                            </p>
                        </div>

                        <!-- Card Footer Actions -->
                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <a
                                href="{{ route('forum.show', $post) }}"
                                dusk="view-post-{{ $post->id }}"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold transition shadow-2xs"
                            >
                                <span>Open Discussion</span>
                                <span class="text-[10px] bg-white/20 px-1.5 py-0.5 rounded-full">
                                    {{ $post->comments_count }}
                                </span>
                            </a>

                            <div class="flex items-center gap-1.5">
                                <!-- Save / Bookmark Toggle -->
                                <form method="POST" action="{{ route('forum.toggleSave', $post) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        dusk="save-post-{{ $post->id }}"
                                        title="{{ $isSaved ? 'Remove from Saved Forums' : 'Save Forum' }}"
                                        class="w-9 h-9 rounded-xl flex items-center justify-center transition {{ $isSaved ? 'bg-[#0f2a4a] hover:bg-[#1b3d66]' : 'bg-slate-100 hover:bg-slate-200 border border-slate-200' }}"
                                    >
                                        <img
                                            src="{{ asset($isSaved ? 'images/icons/filled_bookmark_white.png' : 'images/icons/bookmark_hollow_black.png') }}"
                                            alt="{{ $isSaved ? 'Saved' : 'Save' }}"
                                            class="w-4 h-4 object-contain"
                                        >
                                    </button>
                                </form>

                                @if ($isOwner && $post->canBeEditedBy(Auth::user()))
                                    <!-- Edit Own Post Shortcut -->
                                    <a
                                        href="{{ route('forum.edit', $post) }}"
                                        title="Edit Forum"
                                        class="w-9 h-9 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 flex items-center justify-center transition"
                                    >
                                        <img src="{{ asset('images/icons/square-pen_grey.png') }}" alt="Edit" class="w-4 h-4 object-contain">
                                    </a>
                                @elseif (! $isOwner)
                                    <!-- Report Post -->
                                    <a
                                        href="{{ route('forum.report.create', ['post_id' => $post->id]) }}"
                                        dusk="report-post-{{ $post->id }}"
                                        title="Report Discussion"
                                        class="w-9 h-9 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 flex items-center justify-center transition"
                                    >
                                        <img src="{{ asset('images/icons/octagon-exclamation-point_red.png') }}" alt="Report" class="w-4 h-4 object-contain">
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($posts->hasPages())
                <div class="pt-2">
                    {{ $posts->links() }}
                </div>
            @endif
        @endif
    </div>
</x-app-layout>