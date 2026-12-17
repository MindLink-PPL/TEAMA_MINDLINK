<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            Counsellor Feedback &amp; Guidance
        </h1>
    </x-slot>

    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <p class="text-sm text-slate-500">
                Review post-session feedback, recommended next steps, and check-in schedules shared by your counsellor.
            </p>
            <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-teal-700 hover:underline shrink-0">
                &larr; Back to Dashboard
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Shared Feedback</p>
                <p class="mt-2 text-2xl font-bold text-[#0f2a4a]">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Pending Review</p>
                <p class="mt-2 text-2xl font-bold text-amber-600">{{ $stats['unreviewed'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Reviewed</p>
                <p class="mt-2 text-2xl font-bold text-[#1c9c8c]">{{ $stats['reviewed'] }}</p>
            </div>
        </div>

        <div class="flex items-center gap-2 border-b border-slate-200 pb-3">
            <a href="{{ route('student.feedback.index') }}"
               class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ $filter === 'all' ? 'bg-[#0f2a4a] text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                All ({{ $stats['total'] }})
            </a>
            <a href="{{ route('student.feedback.index', ['filter' => 'unreviewed']) }}"
               class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ $filter === 'unreviewed' ? 'bg-amber-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                Unreviewed ({{ $stats['unreviewed'] }})
            </a>
            <a href="{{ route('student.feedback.index', ['filter' => 'reviewed']) }}"
               class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ $filter === 'reviewed' ? 'bg-teal-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                Reviewed ({{ $stats['reviewed'] }})
            </a>
        </div>

        <div class="space-y-4">
            @forelse($feedbacks as $item)
                <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs hover:border-teal-300 transition">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-[#0f2a4a]">
                                    {{ optional($item->counsellingRequest)->concern ?? 'Post-Counselling Guidance' }}
                                </span>
                                @if(optional($item->counsellingRequest)->display_code)
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[11px] font-mono font-semibold">
                                        {{ $item->counsellingRequest->display_code }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500">
                                From <span class="font-semibold text-slate-700">{{ optional($item->counsellor)->name ?? 'MindLink Counsellor' }}</span>
                                &bull; Shared {{ optional($item->shared_at ?? $item->updated_at)->format('d M Y, H:i') }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if($item->is_reviewed)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#e6f5f0] text-[#1c9c8c]">
                                    Reviewed
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700">
                                    New Guidance
                                </span>
                            @endif
                        </div>
                    </div>

                    @if($item->feedback_message)
                        <p class="mt-4 text-sm text-slate-700 leading-relaxed line-clamp-3">
                            {{ $item->feedback_message }}
                        </p>
                    @endif

                    <div class="mt-4 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                            @if($item->next_follow_up_at)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 font-medium">
                                    Suggested check-in: {{ $item->next_follow_up_at->format('d M Y') }}
                                </span>
                            @endif
                            @if($item->recommendations)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 font-medium">
                                    Includes recommended next steps
                                </span>
                            @endif
                        </div>

                        <a href="{{ route('student.feedback.show', $item) }}"
                           class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition shadow-2xs">
                            Read Full Guidance &rarr;
                        </a>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-3">
                    <h3 class="text-base font-bold text-[#0f2a4a]">No feedback shared yet</h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">
                        Once your counsellor completes a session and shares feedback or recommended next steps, it will appear here for you to review.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('counselling.request') }}"
                           class="inline-flex items-center px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                            Request Counselling
                        </a>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>