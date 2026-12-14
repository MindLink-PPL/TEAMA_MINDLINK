<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="text-xl sm:text-2xl font-bold text-[#0f2a4a] tracking-tight">
                Informed Consent &amp; Data Privacy
            </h1>
            <a href="{{ route('counselling.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">
                &larr; Back to Counselling
            </a>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto space-y-6">
        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800 font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Current Consent Status</p>
                @if($consent && $consent->status === 'active')
                    <div class="mt-1 flex items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#e6f5f0] text-[#1c9c8c]">Active &amp; Agreed</span>
                        <span class="text-xs text-slate-500">Version {{ $consent->policy_version }} &bull; Agreed {{ optional($consent->agreed_at)->format('d M Y, H:i') }}</span>
                    </div>
                @elseif($consent && $consent->status === 'withdrawn')
                    <div class="mt-1 flex items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700">Withdrawn</span>
                        <span class="text-xs text-slate-500">Withdrawn on {{ optional($consent->withdrawn_at)->format('d M Y, H:i') }}</span>
                    </div>
                @elseif($consent && $consent->status === 'revoked')
                    <div class="mt-1 flex items-center gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-600">Revoked by Admin</span>
                        <span class="text-xs text-slate-500">Revoked on {{ optional($consent->revoked_at)->format('d M Y, H:i') }}</span>
                    </div>
                @else
                    <div class="mt-1">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600">Not Submitted</span>
                    </div>
                @endif
            </div>

            @if($consent && $consent->status === 'active')
                <form action="{{ route('consent.withdraw') }}" method="POST" onsubmit="return confirm('Are you sure you want to withdraw your informed consent? You will need to accept it again before requesting new counselling sessions.');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="px-4 py-2 rounded-xl border border-rose-300 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-semibold transition cursor-pointer">
                        Withdraw Consent
                    </button>
                </form>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-4">
            <div>
                <h2 class="text-lg font-bold text-[#0f2a4a]">Informed Consent Agreement ({{ \App\Models\InformedConsent::CURRENT_VERSION }})</h2>
                <p class="text-xs text-slate-500 mt-1">Review the privacy boundaries and confidentiality terms governing your data on MindLink.</p>
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs text-slate-700 space-y-3 leading-relaxed border-l-4 border-l-teal-600">
                <p class="font-semibold text-slate-800">1. Nature and Scope of Services</p>
                <p>MindLink provides short-term emotional, academic, and peer supportive counselling for Telkom University students and is not an emergency hotline or clinical psychiatric service.</p>

                <p class="font-semibold text-slate-800">2. Confidentiality &amp; Role Boundaries</p>
                <p>Session disclosures and personal notes remain strictly confidential between you and your assigned counsellor. University administrators can only view anonymized service metrics.</p>

                <p class="font-semibold text-slate-800">3. Exceptions to Confidentiality</p>
                <p>Confidentiality may be broken only under strict legal and safety conditions: (a) explicit risk or threat of severe physical harm to yourself or others, (b) reported abuse involving minors or vulnerable individuals, or (c) a formal order by a court of law.</p>

                <p class="font-semibold text-slate-800">4. Data Protection &amp; Right to Withdraw (UU PDP No. 27/2022)</p>
                <p>Your personal data is protected under Indonesia Law No. 27 of 2022 on Personal Data Protection. You retain full control to review or withdraw this consent before or after requesting counselling.</p>
            </div>

            <form action="{{ route('consent.store') }}" method="POST" class="space-y-4 pt-2">
                @csrf
                <label class="flex items-start space-x-3 cursor-pointer">
                    <input type="checkbox" name="is_agreed" value="1" {{ ($consent && $consent->is_agreed) ? 'checked' : '' }}
                           class="mt-0.5 w-4 h-4 text-teal-600 rounded border-slate-300 focus:ring-teal-500">
                    <span class="text-xs font-medium text-slate-800">
                        I have carefully read, understood, and accept the Informed Consent Agreement and Privacy Boundaries.
                    </span>
                </label>

                <div class="flex justify-end">
                    <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white font-semibold px-6 py-2.5 rounded-xl text-sm transition shadow-sm cursor-pointer">
                        {{ ($consent && $consent->is_agreed) ? 'Re-confirm Consent' : 'Submit Informed Consent' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>