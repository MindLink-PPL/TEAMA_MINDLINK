<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            My Referrals
        </h1>
    </x-slot>

    <div class="space-y-6" x-data="{ selected: null }">
        <div>
            <h2 class="text-2xl font-bold text-[#0f2a4a] tracking-tight">External Support Referrals</h2>
            <p class="text-sm text-slate-500 mt-1">View contact information for external professionals assigned to you by your counsellor.</p>
        </div>

        @if ($referrals->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200/90 p-10 text-center shadow-2xs space-y-2">
                <h3 class="text-base font-bold text-[#0f2a4a]">No referrals are available</h3>
                <p class="text-sm text-slate-500">You do not have any external referrals assigned yet. If you need support, reach out to your counsellor.</p>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-4">
                    @foreach ($referrals as $referral)
                        <div
                            dusk="referral-card-{{ $referral->id }}"
                            @click="selected = {{ Js::from($referral) }}"
                            class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs hover:border-[#1c9c8c] transition cursor-pointer"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#e6f5f0] text-[#1c9c8c]">
                                        {{ $referral->professional->specialization }}
                                    </span>
                                    <h3 class="text-lg font-bold text-[#0f2a4a] mt-2">{{ $referral->professional->name }}</h3>
                                    <p class="text-xs text-slate-500 mt-1">Referred by {{ $referral->counsellor->name }} &bull; {{ $referral->created_at->format('d M Y') }}</p>
                                </div>
                                <span class="text-xs font-bold text-[#1c9c8c]">View Contact &rarr;</span>
                            </div>
                            <p class="text-sm text-slate-600 mt-3">{{ $referral->reason }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-2xs h-fit">
                    <h3 class="text-base font-bold text-[#0f2a4a] mb-3">Professional Contact Details</h3>
                    <template x-if="!selected">
                        <p class="text-xs text-slate-500">Select a referral on the left to view the professional's contact information.</p>
                    </template>
                    <template x-if="selected">
                        <div class="space-y-3 text-sm">
                            <div>
                                <div class="text-xs font-semibold text-slate-400 uppercase">Name</div>
                                <div class="font-bold text-[#0f2a4a]" x-text="selected.professional.name"></div>
                            </div>
                            <div>
                                <div class="text-xs font-semibold text-slate-400 uppercase">Email</div>
                                <div class="text-slate-700" x-text="selected.professional.email"></div>
                            </div>
                            <div>
                                <div class="text-xs font-semibold text-slate-400 uppercase">Phone</div>
                                <div class="text-slate-700" x-text="selected.professional.phone"></div>
                            </div>
                            <template x-if="selected.professional.clinic_address">
                                <div>
                                    <div class="text-xs font-semibold text-slate-400 uppercase">Clinic Address</div>
                                    <div class="text-slate-700" x-text="selected.professional.clinic_address"></div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
