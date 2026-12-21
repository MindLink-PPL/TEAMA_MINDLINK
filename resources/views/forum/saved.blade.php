<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
            Community Forum: Saved Forums
        </h1>
    </x-slot>

    <div class="space-y-6">
        <!-- Top Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <a
                href="{{ route('forum.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold shadow-2xs transition w-fit"
            >
                <img src="{{ asset('images/icons/square-arrow-left-exit.png') }}" alt="" class="w-4 h-4 object-contain">
                <span>Back to Forum</span>
            </a>

            <p class="text-xs text-slate-500">
                Showing discussions you bookmarked for quick reference.
            </p>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('forum.saved') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Search your saved discussions..."
                class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-2xs focus:ring-2 focus:ring-[#1c9c8c] focus:border-[#1c9c8c]"
            >
            <button
                type="submit"
                class="px-6 py-2.5 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-sm font-bold shadow-2xs transition"
            >
                Search
            </button>
        </form>

        <!-- Saved Cards Grid -->
        @if ($posts->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200/90 p-10 text-center space-y-3 shadow-2xs">
                <p class="text-base font-bold text-[#0f2a4a]">No saved forums yet</p>
                <p class="text-xs sm:text-sm text-slate-500">
                    Click the bookmark button on any discussion to save it here.
                </p>
                <a href="{{ route('forum.index') }}" class="inline-block mt-2 text-xs font-bold text-[#1c9c8c] hover:underline">
                    Browse Community Forum &rarr;
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($posts as $post)
                    @php
                        $isOwner = $post->user_id === Auth::id();
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-5 flex flex-col justify-between space-y-4">
                        <div class="space-y-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#e6f5f0] text-[#1c9c8c]">
                                {{ $post->category?->name ?? 'General Support' }}
                            </span>

                            <div class="text-xs text-slate-500 flex items-center justify-between">
                                <span class="font-semibold text-slate-700">{{ $post->display_author }}</span>
                                <span class="text-[11px] text-slate-400">{{ $post->created_at->format('d M Y') }}</span>
                            </div>

                            <h3 class="text-base font-bold text-[#0f2a4a] leading-snug">
                                <a href="{{ route('forum.show', $post) }}" class="hover:text-[#1c9c8c] transition">
                                    {{ $post->title }}
                                </a>
                            </h3>

                            <p class="text-xs text-slate-600 leading-relaxed">
                                {{ Str::limit($post->content, 135) }}
                            </p>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <a
                                href="{{ route('forum.show', $post) }}"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold transition shadow-2xs"
                            >
                                <span>Open Discussion</span>
                                <span class="text-[10px] bg-white/20 px-1.5 py-0.5 rounded-full">
                                    {{ $post->comments_count }}
                                </span>
                            </a>

                            <div class="flex items-center gap-1.5">
                                <form method="POST" action="{{ route('forum.toggleSave', $post) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        title="Remove from Saved Forums"
                                        class="w-9 h-9 rounded-xl bg-[#0f2a4a] hover:bg-[#1b3d66] flex items-center justify-center transition"
                                    >
                                        <img src="{{ asset('images/icons/filled_bookmark_white.png') }}" alt="Unsave" class="w-4 h-4 object-contain">
                                    </button>
                                </form>

                                @if (! $isOwner)
                                    <a
                                        href="{{ route('forum.report.create', ['post_id' => $post->id]) }}"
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