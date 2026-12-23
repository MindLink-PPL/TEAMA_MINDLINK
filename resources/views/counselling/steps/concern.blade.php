@extends('counselling.steps.layout', ['currentStep' => 1])
@section('title', 'Step 1: Concern')

@section('step-content')
<form action="{{ route('counselling.request.concern.store') }}" method="POST" class="space-y-4"
      x-data="{
          concern: @json(old('concern', $draft['concern'] ?? '')),
          goals: @json(old('goals', $draft['goals'] ?? ''))
      }">
    @csrf
    <div>
        <h4 class="text-lg font-bold text-slate-900">Step 1: Describe your concern</h4>
        <p class="text-xs text-slate-500 mt-1">Please provide details regarding your concern (10–1000 characters) and optional goals.</p>
    </div>

    <div>
        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-2">Concern Description *</label>
        <textarea name="concern" rows="3" maxlength="1000" x-model="concern" required
                  class="w-full rounded-xl border border-slate-300 p-3 text-sm focus:ring-2 focus:ring-teal-600 text-slate-800"
                  placeholder="Describe what you are currently going through..."></textarea>
        <div class="flex justify-between items-center mt-1 text-[11px]">
            <span :class="concern.trim().length >= 10 ? 'text-teal-600 font-medium' : 'text-slate-400'">
                <span x-text="concern.trim().length"></span> / 10 min characters
            </span>
            <span class="text-slate-400">
                <span x-text="concern.length"></span> / 1000 max
            </span>
        </div>
    </div>

    <div>
        <div class="flex justify-between items-center mb-2">
            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider">Counselling Goals (Optional)</label>
            <span class="text-[11px] text-slate-400"><span x-text="goals.length"></span> / 500 max</span>
        </div>
        <textarea name="goals" rows="2" maxlength="500" x-model="goals"
                  class="w-full rounded-xl border border-slate-300 p-3 text-sm focus:ring-2 focus:ring-teal-600 text-slate-800"
                  placeholder="What do you hope to achieve from this session? (Optional)"></textarea>
    </div>

    <div class="pt-2 flex justify-end">
        <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white font-medium px-6 py-2.5 rounded-xl transition shadow-sm cursor-pointer">
            Continue to Consent &rarr;
        </button>
    </div>
</form>
@endsection