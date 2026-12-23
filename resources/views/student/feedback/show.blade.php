<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            Post-Session Guidance Detail
        </h1>
    </x-slot>

    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <p class="text-xs text-slate-500">
                Shared by <span class="font-semibold text-slate-700">{{ optional($followUp->counsellor)->name ?? 'MindLink Counsellor' }}</span> on {{ optional($followUp->shared_at ?? $followUp->updated_at)->format('d M Y, H:i') }}
            </p>
            <a href="{{ route('student.feedback.index') }}" class="text-xs font-semibold text-teal-700 hover:underline shrink-0">
                &larr; Back to Feedback List
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Counselling Session</p>
                    <h2 class="text-lg font-bold text-[#0f2a4a] mt-0.5">
                        {{ optional($followUp->counsellingRequest)->concern ?? 'Supportive Counselling Session' }}
                    </h2>
                </div>
                @if($followUp->is_reviewed)
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#e6f5f0] text-[#1c9c8c]">
                        Reviewed {{ $followUp->student_reviewed_at->format('d M Y') }}
                    </span>
                @else
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700">
                        Pending Review
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-100 text-xs">
                <div>
                    <span class="text-slate-400 block">Counsellor</span>
                    <span class="font-semibold text-slate-800">{{ optional($followUp->counsellor)->name ?? 'MindLink Counsellor' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block">Session Code</span>
                    <span class="font-mono font-semibold text-slate-800">{{ optional($followUp->counsellingRequest)->display_code ?? 'N/A' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block">Session Schedule</span>
                    <span class="font-semibold text-slate-800">
                        @if($followUp->counsellingRequest)
                            {{ $followUp->counsellingRequest->scheduled_date ?? '-' }}
                            @if($followUp->counsellingRequest->scheduled_time)
                                &bull; {{ $followUp->counsellingRequest->scheduled_time }}
                            @endif
                            @if($followUp->counsellingRequest->session_mode)
                                ({{ $followUp->counsellingRequest->session_mode }})
                            @endif
                        @else
                            -
                        @endif
                    </span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-2 border-l-4 border-l-teal-600">
            <h3 class="text-sm font-bold text-[#0f2a4a]">Counsellor Feedback</h3>
            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $followUp->feedback_message ?: 'No written feedback provided yet.' }}</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-2 border-l-4 border-l-[#0f2a4a]">
            <h3 class="text-sm font-bold text-[#0f2a4a]">Recommended Next Steps &amp; Guidance</h3>
            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $followUp->recommendations ?: 'Continue practicing your grounding routine and reach out whenever you need additional support.' }}</p>
        </div>

        @if($followUp->next_follow_up_at)
            <div class="rounded-2xl bg-sky-50 border border-sky-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-xs text-sky-900">
                    <span class="font-bold block">Suggested Follow-Up Check-In</span>
                    <span>Your counsellor recommends checking in around <strong>{{ $followUp->next_follow_up_at->format('d M Y') }}</strong>.</span>
                </div>
                <a href="{{ route('counselling.request') }}" class="px-3.5 py-2 rounded-xl bg-white border border-sky-300 text-sky-800 text-xs font-semibold hover:bg-sky-100 transition text-center">
                    Schedule Check-In
                </a>
            </div>
        @endif

        <p class="text-[11px] text-slate-400">
            Note: Internal session notes and monitoring records remain confidential between you and your counsellor.
        </p>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <a href="{{ route('quiz.index') }}" class="text-xs font-semibold text-slate-600 hover:text-[#0f2a4a]">
                Take Wellbeing Self Check-in &rarr;
            </a>

            @if(! $followUp->is_reviewed)
                <form action="{{ route('student.feedback.review', $followUp) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition shadow-sm cursor-pointer">
                        Mark as Reviewed
                    </button>
                </form>
            @else
                <span class="inline-flex items-center px-4 py-2 rounded-xl bg-[#e6f5f0] text-[#1c9c8c] text-xs font-bold">
                    Marked as Reviewed &bull; {{ $followUp->student_reviewed_at->format('d M Y, H:i') }}
                </span>
            @endif
        </div>
    </div>
</x-app-layout>