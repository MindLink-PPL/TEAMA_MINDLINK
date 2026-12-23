@extends('counselling.steps.layout', ['currentStep' => 2])
@section('title', 'Step 2: Informed Consent')

@section('step-content')
<form action="{{ route('counselling.request.consent.store') }}" method="POST" class="space-y-4">
    @csrf
    <div>
        <h4 class="text-lg font-bold text-slate-900">Step 2: Informed Consent Agreement</h4>
        <p class="text-xs text-slate-500 mt-1">Please read the terms regarding privacy boundaries, confidentiality, and data protection.</p>
    </div>

    <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs text-slate-700 space-y-3 max-h-64 overflow-y-auto leading-relaxed border-l-4 border-l-teal-600">
        <h5 class="font-bold text-slate-900 text-sm">MindLink Telkom University Support Platform</h5>

        <p class="font-semibold text-slate-800">1. Nature and Scope of Services</p>
        <p>The counselling services provided through MindLink offer short-term emotional, academic, and peer supportive counselling. MindLink is designed for educational and supportive purposes and is <strong>not an emergency hotline or clinical psychiatric service</strong>.</p>

        <p class="font-semibold text-slate-800">2. Confidentiality & Role Boundaries</p>
        <p>All information, session disclosures, and personal notes shared during counselling are strictly confidential between you and your assigned counsellor. University administrators can only view anonymized operational data and service metrics; they cannot view session notes or specific problem descriptions.</p>

        <p class="font-semibold text-slate-800">3. Exceptions to Confidentiality</p>
        <p>Confidentiality may be broken only under strict legal and safety conditions: (a) explicit risk or threat of severe physical harm to yourself or others, (b) reported abuse involving minors or vulnerable individuals, or (c) a formal order by a court of law.</p>

        <p class="font-semibold text-slate-800">4. Data Protection & Privacy Compliance</p>
        <p>Your personal data and counselling records are protected in compliance with <strong>Indonesia Law No. 27 of 2022 on Personal Data Protection (PDP Law)</strong>. Data is encrypted and accessible only to authorized counsellors for record-keeping and follow-up care.</p>
    </div>

    <label class="flex items-start space-x-3 cursor-pointer pt-2">
        <input type="checkbox" name="consent_agreed" value="1" {{ !empty($draft['consent_agreed']) ? 'checked' : '' }}
               class="mt-0.5 w-4 h-4 text-teal-600 rounded border-slate-300 focus:ring-teal-500">
        <span class="text-xs font-medium text-slate-800">I have carefully read, understood, and accept the Informed Consent Agreement and Privacy Boundaries. *</span>
    </label>

    <div class="pt-3 flex justify-between">
        <a href="{{ route('counselling.request.concern') }}" class="border border-slate-300 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-medium hover:bg-slate-50 transition">
            Back
        </a>
        <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white font-medium px-6 py-2.5 rounded-xl transition shadow-sm cursor-pointer">
            Continue to Schedule &rarr;
        </button>
    </div>
</form>
@endsection