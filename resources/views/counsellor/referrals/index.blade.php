<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            Referrals
        </h1>
    </x-slot>

    <div class="space-y-6">
        <div>
            <h2 class="text-2xl font-bold text-[#0f2a4a] tracking-tight">Student Referral Management</h2>
            <p class="text-sm text-slate-500 mt-1">Select a student to create or manage external mental health professional referrals.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs">
                <h3 class="text-base font-bold text-[#0f2a4a] mb-4">Students</h3>

                @if ($students->isEmpty())
                    <p class="text-sm text-slate-500">No students found.</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($students as $student)
                            <div class="py-3.5 flex items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="font-semibold text-sm text-[#0f2a4a] truncate">{{ $student->name }}</div>
                                    <div class="text-xs text-slate-500 truncate">{{ $student->email }}</div>
                                </div>
                                <a
                                    href="{{ route('counsellor.referrals.create', $student) }}"
                                    class="shrink-0 px-4 py-2 rounded-xl bg-[#0d9488] hover:bg-[#0f766e] text-white text-xs font-bold transition"
                                >
                                    Refer Student
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs h-fit">
                <h3 class="text-base font-bold text-[#0f2a4a] mb-4">Recent Referrals</h3>
                @if ($referrals->isEmpty())
                    <p class="text-xs text-slate-500">You have not created any referrals yet.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($referrals as $referral)
                            <div class="p-3.5 rounded-xl bg-[#f8fafc] border border-slate-100">
                                <div class="font-bold text-xs text-[#0f2a4a]">{{ $referral->student->name }}</div>
                                <div class="text-xs text-[#1c9c8c] font-semibold mt-0.5">
                                    &rarr; {{ $referral->professional->name }} ({{ $referral->professional->specialization }})
                                </div>
                                <p class="text-xs text-slate-600 mt-1.5">{{ $referral->reason }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
