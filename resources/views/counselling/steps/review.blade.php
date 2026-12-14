@extends('counselling.steps.layout', ['currentStep' => 4])
@section('title', 'Step 4: Final Review')

@section('step-content')
<div x-data="{ showModal: false }" class="space-y-4">
    <div>
        <h4 class="text-lg font-bold text-slate-900">Step 4: Final Review</h4>
        <p class="text-xs text-slate-500 mt-1">Review your details before submitting your request.</p>
    </div>

    <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-2.5 text-sm text-slate-700">
        <div>
            <span class="font-bold text-xs uppercase text-slate-400 block">Concern:</span>
            <p class="mt-0.5 text-slate-900 font-medium break-all">{{ $draft['concern'] }}</p>
        </div>
        @if(!empty($draft['goals']))
            <div>
                <span class="font-bold text-xs uppercase text-slate-400 block">Counselling Goals:</span>
                <p class="mt-0.5 text-slate-900 font-medium break-all">{{ $draft['goals'] }}</p>
            </div>
        @endif
        <div>
            <span class="font-bold text-xs uppercase text-slate-400 block">Chosen Counsellor:</span>
            <p class="mt-0.5 text-teal-700 font-bold">{{ $draft['counsellor_name'] }}</p>
        </div>
        <div>
            <span class="font-bold text-xs uppercase text-slate-400 block">Format & Schedule:</span>
            <p class="mt-0.5 text-slate-900 font-medium">{{ $draft['appointment_mode'] }} — {{ $draft['formatted_date'] }}, {{ $draft['appointment_time'] }}</p>
        </div>
        <div>
            <span class="font-bold text-xs uppercase text-slate-400 block">Consent Status:</span>
            <p class="mt-0.5 text-teal-700 font-bold">Accepted ✓</p>
        </div>
    </div>

    <div class="pt-4 flex justify-between">
        <a href="{{ route('counselling.request.schedule') }}" class="border border-slate-300 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-medium hover:bg-slate-50 transition">
            Back
        </a>
        <button type="button" @click="showModal = true" class="bg-teal-600 hover:bg-teal-700 text-white font-medium px-6 py-2.5 rounded-xl transition shadow-sm cursor-pointer flex items-center space-x-2">
            <span>Confirm & Submit Request</span>
        </button>
    </div>

    <form id="finalSubmitForm" action="{{ route('counselling.request.submit') }}" method="POST" class="hidden">
        @csrf
    </form>

    <div x-show="showModal"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         style="display: none;">

        <div @click.away="showModal = false" class="bg-white rounded-3xl border border-slate-200 max-w-md w-full p-6 space-y-5 shadow-2xl relative text-center">
            <div class="w-16 h-16 rounded-full bg-teal-50 border border-teal-100 text-teal-600 flex items-center justify-center mx-auto text-2xl shadow-sm">
                💬
            </div>

            <div class="space-y-2">
                <h3 class="text-xl font-bold text-slate-900">Request Submitted for Review</h3>
                <p class="text-xs text-slate-500 leading-relaxed px-2">
                    Your counselling request will be sent to <span class="font-bold text-teal-700">{{ $draft['counsellor_name'] }}</span>.
                    Our team will review your details shortly. We’ll notify you via your student portal and email once your schedule is confirmed!
                </p>
            </div>

            <div class="bg-slate-50 border border-slate-200/70 rounded-2xl p-4 text-xs text-left space-y-1.5 text-slate-700">
                <p><strong>Counsellor:</strong> {{ $draft['counsellor_name'] }}</p>
                <p><strong>Scheduled:</strong> {{ $draft['formatted_date'] }} at {{ $draft['appointment_time'] }}</p>
                <p><strong>Format:</strong> {{ $draft['appointment_mode'] }}</p>
                <p><strong>Status:</strong> <span class="text-amber-600 font-semibold">Under Review</span></p>
            </div>

            <div class="pt-2 flex flex-col space-y-2">
                <button type="button" onclick="document.getElementById('finalSubmitForm').submit()" class="w-full bg-teal-600 hover:bg-teal-700 text-white font-semibold py-3 rounded-xl shadow-md transition cursor-pointer">
                    Understand & Proceed
                </button>
                <button type="button" @click="showModal = false" class="w-full border border-slate-200 text-slate-600 hover:bg-slate-50 font-medium py-2.5 rounded-xl transition text-xs">
                    Back to Review
                </button>
            </div>
        </div>
    </div>
</div>
@endsection