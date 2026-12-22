<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            Update Follow-Up Record
        </h1>
    </x-slot>

    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <p class="text-xs text-slate-500">
                Record #{{ $followUp->id }} &bull; Last updated {{ optional($followUp->updated_at)->format('d M Y, H:i') }}
            </p>
            <a href="{{ route('counsellor.follow-ups.index') }}" class="text-xs font-semibold text-teal-700 hover:underline shrink-0">
                &larr; Back to Follow-Ups
            </a>
        </div>

        {{-- Student & Session Summary --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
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
                <span class="text-slate-400 block">Student Feedback Status</span>
                @if($followUp->is_shared)
                    <span class="inline-flex mt-1 items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#e6f5f0] text-[#1c9c8c]">
                        {{ $followUp->is_reviewed ? 'Shared • Reviewed' : 'Shared • Pending Review' }}
                    </span>
                @else
                    <span class="inline-flex mt-1 items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-500">
                        Not Shared Yet
                    </span>
                @endif
            </div>
        </div>

        @if($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-700 space-y-1">
                <p class="font-bold">Please fix the following errors:</p>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('counsellor.follow-ups.update', $followUp) }}" method="POST"
              class="bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="wellbeing_status" class="block text-xs font-bold text-slate-700 mb-1.5">Wellbeing Status <span class="text-rose-500">*</span></label>
                    <select id="wellbeing_status" name="wellbeing_status" required
                            class="w-full rounded-xl border border-slate-300 text-sm text-slate-700 focus:ring-teal-500 focus:border-teal-500">
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" {{ old('wellbeing_status', $followUp->wellbeing_status) === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="follow_up_date" class="block text-xs font-bold text-slate-700 mb-1.5">Follow-Up Date <span class="text-rose-500">*</span></label>
                    <input type="date" id="follow_up_date" name="follow_up_date" required
                           value="{{ old('follow_up_date', optional($followUp->follow_up_date)->format('Y-m-d')) }}"
                           class="w-full rounded-xl border border-slate-300 text-sm text-slate-700 focus:ring-teal-500 focus:border-teal-500">
                </div>

                <div>
                    <label for="next_follow_up_at" class="block text-xs font-bold text-slate-700 mb-1.5">Next Check-In (Optional)</label>
                    <input type="date" id="next_follow_up_at" name="next_follow_up_at"
                           value="{{ old('next_follow_up_at', optional($followUp->next_follow_up_at)->format('Y-m-d')) }}"
                           class="w-full rounded-xl border border-slate-300 text-sm text-slate-700 focus:ring-teal-500 focus:border-teal-500">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="follow_up_outcome" class="block text-xs font-bold text-slate-700">
                        Wellbeing Follow-Up Outcome <span class="text-rose-500">*</span>
                    </label>
                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-semibold uppercase tracking-wide">
                        Internal Only &bull; Confidential
                    </span>
                </div>
                <textarea id="follow_up_outcome" name="follow_up_outcome" rows="5" required
                          class="w-full rounded-xl border border-slate-300 text-sm text-slate-700 focus:ring-teal-500 focus:border-teal-500">{{ old('follow_up_outcome', $followUp->follow_up_outcome) }}</textarea>
            </div>

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-500">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <span>Updating wellbeing monitoring here will not overwrite any feedback or recommendations already shared with the student.</span>
                    <a href="{{ route('counsellor.follow-ups.feedback.edit', $followUp) }}"
                       class="text-xs font-bold text-teal-700 hover:underline shrink-0">
                        Manage Feedback &amp; Recommendations &rarr;
                    </a>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('counsellor.follow-ups.index') }}"
                   class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Cancel
                </a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition shadow-sm cursor-pointer">
                    Update Follow-Up Record
                </button>
            </div>
        </form>
    </div>
</x-app-layout>