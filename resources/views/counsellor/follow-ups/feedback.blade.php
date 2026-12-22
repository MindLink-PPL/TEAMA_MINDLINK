<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            Feedback &amp; Recommendations
        </h1>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <p class="text-xs text-slate-500">
                Write clear, supportive post-session guidance and recommended next steps to share with the student.
            </p>
            <a href="{{ route('counsellor.follow-ups.index') }}" class="text-xs font-semibold text-teal-700 hover:underline shrink-0">
                &larr; Back to Follow-Ups
            </a>
        </div>

        {{-- Context Card (Read-Only) --}}
        @php
            $badgeClass = match($followUp->wellbeing_status) {
                'improving' => 'bg-[#e6f5f0] text-[#1c9c8c]',
                'stable' => 'bg-sky-50 text-sky-700',
                'needs_support' => 'bg-amber-50 text-amber-700',
                'urgent' => 'bg-rose-50 text-rose-700',
                default => 'bg-slate-100 text-slate-600',
            };
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 flex-1 text-xs">
                    <div>
                        <span class="text-slate-400 block">Student</span>
                        <span class="font-bold text-[#0f2a4a]">{{ optional($followUp->student)->name ?? 'Unknown Student' }}</span>
                        <span class="block text-[11px] text-slate-500">{{ optional($followUp->student)->email ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Linked Session</span>
                        @if($followUp->counsellingRequest)
                            <span class="font-mono font-bold text-slate-800">{{ $followUp->counsellingRequest->display_code }}</span>
                            <span class="block text-[11px] text-slate-500">{{ $followUp->counsellingRequest->concern }}</span>
                        @else
                            <span class="font-semibold text-slate-500">General check-in</span>
                        @endif
                    </div>
                    <div>
                        <span class="text-slate-400 block">Follow-Up Wellbeing</span>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">
                                {{ $followUp->wellbeing_label }}
                            </span>
                            <span class="text-[11px] text-slate-500">{{ optional($followUp->follow_up_date)->format('d M Y') }}</span>
                        </div>
                    </div>
                </div>

                <div class="shrink-0">
                    @if($followUp->is_shared)
                        @if($followUp->is_reviewed)
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#e6f5f0] text-[#1c9c8c]">
                                Shared &bull; Reviewed
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-sky-700">
                                Shared &bull; Pending Review
                            </span>
                        @endif
                    @else
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">
                            Private Draft
                        </span>
                    @endif
                </div>
            </div>

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold text-slate-600">Internal Monitoring Reference</span>
                    <span class="px-2 py-0.5 rounded bg-slate-200/80 text-slate-600 text-[10px] font-semibold uppercase tracking-wide">
                        Internal Only &bull; Hidden from Student
                    </span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line">
                    {{ $followUp->follow_up_outcome ?: 'No internal follow-up outcome documented yet.' }}
                </p>
            </div>
        </div>

        @if($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-700 space-y-1">
                <p class="font-bold">Please check the fields below before sharing:</p>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Student-Facing Feedback Form --}}
        <form action="{{ route('counsellor.follow-ups.feedback.update', $followUp) }}" method="POST"
              class="bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs space-y-6">
            @csrf
            @method('PUT')

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-base font-bold text-[#0f2a4a]">Student-Facing Guidance</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Only the content below will appear on the student's <strong>Feedback</strong> page once shared.
                    </p>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-teal-50 text-teal-700 border border-teal-200 text-[10px] font-bold uppercase tracking-wide shrink-0">
                    Visible to Student when Shared
                </span>
            </div>

            <div>
                <label for="feedback_message" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Counsellor Feedback <span class="text-rose-500">*</span> <span class="font-normal text-slate-400">(required to share)</span>
                </label>
                <textarea id="feedback_message"
                          name="feedback_message"
                          rows="5"
                          placeholder="Acknowledge the student's progress, key takeaways from the session, and encouraging observations..."
                          class="w-full rounded-xl border border-slate-300 text-sm text-slate-700 focus:ring-teal-500 focus:border-teal-500">{{ old('feedback_message', $followUp->feedback_message) }}</textarea>
            </div>

            <div>
                <label for="recommendations" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Recommended Next Steps &amp; Guidance <span class="text-rose-500">*</span> <span class="font-normal text-slate-400">(required to share)</span>
                </label>
                <textarea id="recommendations"
                          name="recommendations"
                          rows="5"
                          placeholder="1. Practice a grounding exercise before exams.&#10;2. Break tasks into manageable study blocks.&#10;3. Reach out again if sleep disruption continues..."
                          class="w-full rounded-xl border border-slate-300 text-sm text-slate-700 focus:ring-teal-500 focus:border-teal-500">{{ old('recommendations', $followUp->recommendations) }}</textarea>
                <p class="mt-1.5 text-[11px] text-slate-400">
                    Line breaks and numbered lists are preserved cleanly on the student guidance page.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                <div>
                    <label for="next_follow_up_at" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Suggested Next Check-In Date (Optional)
                    </label>
                    <input type="date"
                           id="next_follow_up_at"
                           name="next_follow_up_at"
                           value="{{ old('next_follow_up_at', optional($followUp->next_follow_up_at)->format('Y-m-d')) }}"
                           class="w-full rounded-xl border border-slate-300 text-sm text-slate-700 focus:ring-teal-500 focus:border-teal-500">
                    <p class="mt-1 text-[11px] text-slate-400">
                        Displayed to the student as a suggested follow-up check-in banner.
                    </p>
                </div>

                @if($followUp->is_shared && $followUp->is_reviewed)
                    <label class="mt-0 sm:mt-6 flex items-start gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200 cursor-pointer">
                        <input type="checkbox"
                               name="request_rereview"
                               value="1"
                               {{ old('request_rereview') ? 'checked' : '' }}
                               class="mt-0.5 rounded border-amber-400 text-teal-600 focus:ring-teal-500">
                        <span class="text-xs text-amber-900">
                            <span class="font-bold block">Reset review status</span>
                            Mark this updated feedback as <em>Pending Review</em> so the student reviews your latest changes.
                        </span>
                    </label>
                @endif
            </div>

            @if($followUp->is_shared && $followUp->shared_at)
                <p class="text-[11px] text-slate-500">
                    Last shared on <strong>{{ $followUp->shared_at->format('d M Y, H:i') }}</strong>
                    @if($followUp->student_reviewed_at)
                        &bull; Reviewed by student on <strong>{{ $followUp->student_reviewed_at->format('d M Y, H:i') }}</strong>
                    @endif
                </p>
            @endif

            {{-- Action Buttons --}}
            <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    @if($followUp->is_shared)
                        <button type="submit"
                                name="action_type"
                                value="unshare"
                                onclick="return confirm('Revert this feedback to a private draft? The student will no longer see it until you share it again.');"
                                class="px-4 py-2.5 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition cursor-pointer">
                            Revert to Draft (Unshare)
                        </button>
                    @else
                        <button type="submit"
                                name="action_type"
                                value="draft"
                                class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer">
                            Save as Private Draft
                        </button>
                    @endif
                </div>

                <div class="flex items-center justify-end gap-2.5">
                    <a href="{{ route('counsellor.follow-ups.index') }}"
                       class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                        Cancel
                    </a>
                    <button type="submit"
                            name="action_type"
                            value="share"
                            class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition shadow-sm cursor-pointer">
                        {{ $followUp->is_shared ? 'Update Shared Feedback' : 'Save & Share with Student' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>