<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            Log Student Wellbeing Follow-Up
        </h1>
    </x-slot>

    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <p class="text-xs text-slate-500">
                Document post-session wellbeing status and monitoring outcomes. Internal notes stay hidden from students.
            </p>
            <a href="{{ route('counsellor.follow-ups.index') }}" class="text-xs font-semibold text-teal-700 hover:underline shrink-0">
                &larr; Back to Follow-Ups
            </a>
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

        <form action="{{ route('counsellor.follow-ups.store') }}" method="POST"
              class="bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="student_id" class="block text-xs font-bold text-slate-700 mb-1.5">Student <span class="text-rose-500">*</span></label>
                    <select id="student_id" name="student_id" required
                            class="w-full rounded-xl border border-slate-300 text-sm text-slate-700 focus:ring-teal-500 focus:border-teal-500">
                        <option value="">-- Select student --</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}"
                                    {{ (string) old('student_id', $selectedStudentId) === (string) $student->id ? 'selected' : '' }}>
                                {{ $student->name }} ({{ $student->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="counselling_request_id" class="block text-xs font-bold text-slate-700 mb-1.5">Linked Session (Optional)</label>
                    <select id="counselling_request_id" name="counselling_request_id"
                            class="w-full rounded-xl border border-slate-300 text-sm text-slate-700 focus:ring-teal-500 focus:border-teal-500">
                        <option value="">-- General follow-up / no linked session --</option>
                        @foreach($requests as $req)
                            <option value="{{ $req->id }}"
                                    data-student-id="{{ $req->user_id }}"
                                    {{ (string) old('counselling_request_id', $selectedRequestId) === (string) $req->id ? 'selected' : '' }}>
                                {{ $req->display_code }} &bull; {{ \Illuminate\Support\Str::limit($req->concern, 26) }} ({{ optional($req->user)->name ?? 'Student' }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="wellbeing_status" class="block text-xs font-bold text-slate-700 mb-1.5">Wellbeing Status <span class="text-rose-500">*</span></label>
                    <select id="wellbeing_status" name="wellbeing_status" required
                            class="w-full rounded-xl border border-slate-300 text-sm text-slate-700 focus:ring-teal-500 focus:border-teal-500">
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" {{ old('wellbeing_status', 'stable') === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="follow_up_date" class="block text-xs font-bold text-slate-700 mb-1.5">Follow-Up Date <span class="text-rose-500">*</span></label>
                    <input type="date" id="follow_up_date" name="follow_up_date" required
                           value="{{ old('follow_up_date', now()->toDateString()) }}"
                           class="w-full rounded-xl border border-slate-300 text-sm text-slate-700 focus:ring-teal-500 focus:border-teal-500">
                </div>

                <div>
                    <label for="next_follow_up_at" class="block text-xs font-bold text-slate-700 mb-1.5">Next Check-In (Optional)</label>
                    <input type="date" id="next_follow_up_at" name="next_follow_up_at"
                           value="{{ old('next_follow_up_at') }}"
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
                          placeholder="Document the student's current wellbeing progress, sleep/stress changes, coping response, and ongoing support needs..."
                          class="w-full rounded-xl border border-slate-300 text-sm text-slate-700 focus:ring-teal-500 focus:border-teal-500">{{ old('follow_up_outcome') }}</textarea>
                <p class="mt-1.5 text-[11px] text-slate-400">
                    This outcome is strictly internal for counsellor monitoring and will never appear on the student feedback page.
                </p>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('counsellor.follow-ups.index') }}"
                   class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Cancel
                </a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold transition shadow-sm cursor-pointer">
                    Save Follow-Up Record
                </button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const studentSelect = document.getElementById('student_id');
            const requestSelect = document.getElementById('counselling_request_id');
            if (!studentSelect || !requestSelect) return;

            const allOptions = Array.from(requestSelect.options).slice(1);

            function filterSessions() {
                const studentId = studentSelect.value;
                allOptions.forEach(opt => {
                    const match = !studentId || opt.dataset.studentId === studentId;
                    opt.hidden = !match;
                    opt.disabled = !match;
                    if (!match && opt.selected) {
                        requestSelect.value = '';
                    }
                });
            }

            studentSelect.addEventListener('change', filterSessions);
            requestSelect.addEventListener('change', () => {
                const selected = requestSelect.options[requestSelect.selectedIndex];
                if (selected && selected.dataset.studentId && !studentSelect.value) {
                    studentSelect.value = selected.dataset.studentId;
                    filterSessions();
                }
            });

            filterSessions();
        });
    </script>
</x-app-layout>