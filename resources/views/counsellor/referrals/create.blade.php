<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            Create Student Referral
        </h1>
    </x-slot>

    <div class="space-y-6" x-data="{
        professionals: {{ \Illuminate\Support\Js::from($professionals) }},
        selectedId: '{{ old('external_professional_id', '') }}',
        get selectedProf() {
            return this.professionals.find(p => String(p.id) === String(this.selectedId));
        }
    }">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold text-[#0f2a4a]">Referral for {{ $student->name }}</h2>
                <p class="text-sm text-slate-500 mt-0.5">{{ $student->email }} &bull; Assign an external mental health professional.</p>
            </div>
            <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-[#0f2a4a] hover:bg-slate-50">
                &larr; Back to Workspace
            </a>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-2xl bg-[#e6f5f0] border border-[#cdece2] text-[#1c9c8c] text-sm font-semibold">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs">
                <h3 class="text-base font-bold text-[#0f2a4a] mb-4">Referral Form</h3>
                <form method="POST" action="{{ route('counsellor.referrals.store', $student) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="external_professional_id" class="block text-xs font-semibold text-slate-600 mb-1.5">
                            External Mental Health Professional
                        </label>
                        <select
                            id="external_professional_id"
                            name="external_professional_id"
                            x-model="selectedId"
                            class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 text-sm text-slate-800"
                        >
                            <option value="">-- Select a professional --</option>
                            @foreach ($professionals as $prof)
                                <option value="{{ $prof->id }}">{{ $prof->name }} ({{ $prof->specialization }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="selectedProf" x-cloak class="p-4 rounded-xl bg-[#e6f5f0]/70 border border-[#cdece2] text-xs space-y-1">
                        <div class="font-bold text-[#0f2a4a]" x-text="selectedProf?.name"></div>
                        <div class="text-[#1c9c8c] font-semibold" x-text="selectedProf?.specialization"></div>
                        <div class="text-slate-600" x-text="selectedProf?.email + ' • ' + selectedProf?.phone"></div>
                    </div>

                    <div>
                        <label for="reason" class="block text-xs font-semibold text-slate-600 mb-1.5">Referral Reason</label>
                        <textarea
                            id="reason"
                            name="reason"
                            rows="4"
                            required
                            placeholder="Explain why external specialized support is recommended..."
                            class="w-full rounded-xl border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 text-sm"
                        >{{ old('reason') }}</textarea>
                    </div>

                    <button
                        type="submit"
                        dusk="submit-referral-btn"
                        class="px-5 py-2.5 bg-[#1c9c8c] hover:bg-[#157a6e] text-white text-xs font-bold rounded-xl shadow-2xs transition cursor-pointer"
                    >
                        Submit Referral
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs space-y-3">
                <h3 class="text-base font-bold text-[#0f2a4a]">Previous Referrals</h3>
                @forelse ($existingReferrals as $ref)
                    <div class="p-3.5 rounded-xl bg-[#f8fafc] border border-slate-200/80 text-xs space-y-1">
                        <div class="font-bold text-[#0f2a4a]">{{ $ref->professional->name }}</div>
                        <div class="text-[#1c9c8c] font-semibold">{{ $ref->professional->specialization }}</div>
                        <p class="text-slate-600 mt-1">{{ $ref->reason }}</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 italic">No referrals recorded for this student yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
