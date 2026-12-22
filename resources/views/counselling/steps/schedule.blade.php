@extends('counselling.steps.layout', ['currentStep' => 3])
@section('title', 'Step 3: Schedule')

@section('step-content')
<form action="{{ route('counselling.request.schedule.store') }}" method="POST" class="space-y-5" x-data="scheduleStep()">
    @csrf
    <input type="hidden" name="appointment_mode" :value="appointmentMode">
    <input type="hidden" name="counsellor_id" :value="selectedCounsellorId">
    <input type="hidden" name="appointment_time" :value="selectedTime">

    <div>
        <h4 class="text-lg font-bold text-slate-900">Choose an available time & format</h4>
        <p class="text-xs text-slate-500 mt-1">Select your preferred counsellor, format, date, and available time slot.</p>
    </div>

    <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider">Session Format *</label>
        <div class="grid grid-cols-2 gap-3">
            <button type="button" @click="appointmentMode = 'In person'"
                    :class="appointmentMode === 'In person' ? 'bg-teal-600 text-white shadow-sm' : 'border border-slate-300 text-slate-700 bg-white hover:bg-slate-50'"
                    class="py-2.5 rounded-xl font-semibold text-sm transition cursor-pointer">
                🏢 In Person
            </button>
            <button type="button" @click="appointmentMode = 'Online Meeting'"
                    :class="appointmentMode === 'Online Meeting' ? 'bg-teal-600 text-white shadow-sm' : 'border border-slate-300 text-slate-700 bg-white hover:bg-slate-50'"
                    class="py-2.5 rounded-xl font-semibold text-sm transition cursor-pointer">
                💻 Online Meeting
            </button>
        </div>
    </div>

    <div class="space-y-1.5">
        <div class="flex justify-between items-center">
            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider">Select Counsellor *</label>
            <span class="text-[11px] text-slate-400">Click again to deselect</span>
        </div>
        <div class="space-y-2 max-h-40 overflow-y-auto pr-1">
            @foreach($counsellors as $c)
                <div @click="toggleCounsellor('{{ $c->counsellor_id }}', '{{ $c->name }}')"
                     :class="selectedCounsellorId == '{{ $c->counsellor_id }}' ? 'border-teal-600 bg-teal-50/50 ring-2 ring-teal-600/20' : 'border-slate-200 bg-slate-50 hover:border-slate-300'"
                     class="border rounded-xl p-3 flex items-center justify-between cursor-pointer transition select-none">
                    <div class="flex items-center space-x-3 text-slate-800 font-medium">
                        <span class="text-teal-600 font-bold text-sm">{{ $c->name }}</span>
                        <span class="text-slate-300">•</span>
                        <span class="text-slate-600 text-xs">{{ $c->specialization }}</span>
                    </div>
                    <div :class="selectedCounsellorId == '{{ $c->counsellor_id }}' ? 'border-teal-600 bg-teal-600' : 'border-slate-300 bg-white'" class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0">
                        <div x-show="selectedCounsellorId == '{{ $c->counsellor_id }}'" class="w-1.5 h-1.5 rounded-full bg-white"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="space-y-1.5">
        <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider">Select Date *</label>
        <input type="date" name="appointment_date" x-model="selectedDate"
               @input="onDateOrCounsellorChange()" @change="onDateOrCounsellorChange()"
               min="{{ date('Y-m-d') }}"
               class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-800 shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-600 focus:border-teal-600">
    </div>

    <div class="space-y-1.5">
        <div class="flex justify-between items-center">
            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider">Select Time Slot *</label>
            <span class="text-[11px] text-slate-400">Greyed slots are already booked</span>
        </div>
        <div class="grid grid-cols-4 gap-2">
            <template x-for="time in ['09:00', '10:00', '13:30', '15:00']" :key="time">
                <button type="button"
                    :disabled="isSlotBooked(time)"
                    @click="toggleTime(time)"
                    :class="isSlotBooked(time)
                        ? 'bg-slate-100 border border-slate-200 text-slate-400 cursor-not-allowed line-through opacity-75'
                        : (selectedTime === time
                            ? 'bg-teal-600 text-white shadow-sm cursor-pointer'
                            : 'border border-teal-600 text-teal-700 bg-white hover:bg-teal-50 cursor-pointer')"
                    class="py-2 rounded-xl font-semibold text-sm transition flex flex-col items-center justify-center">
                    <span x-text="time"></span>
                    <span x-show="isSlotBooked(time)" class="text-[9px] font-bold uppercase tracking-wider text-slate-400 no-underline">Booked</span>
                </button>
            </template>
        </div>
    </div>

    <div class="pt-2 flex justify-between">
        <a href="{{ route('counselling.request.consent') }}" class="border border-slate-300 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-medium hover:bg-slate-50 transition">
            Back
        </a>
        <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white font-medium px-6 py-2.5 rounded-xl transition shadow-sm cursor-pointer">
            Review Request &rarr;
        </button>
    </div>
</form>

@push('scripts')
<script>
    function scheduleStep() {
        return {
            bookedSlots: @json($bookedSlots),
            appointmentMode: @json(old('appointment_mode', $draft['appointment_mode'] ?? 'In person')),
            selectedCounsellorId: '{{ old('counsellor_id', $draft['counsellor_id'] ?? '') }}',
            selectedCounsellorName: @json($draft['counsellor_name'] ?? ''),
            selectedDate: '{{ old('appointment_date', $draft['appointment_date'] ?? date('Y-m-d')) }}',
            selectedTime: '{{ old('appointment_time', $draft['appointment_time'] ?? '') }}',

            isSlotBooked(time) {
                if (!this.selectedCounsellorName || !this.selectedDate) return false;
                return this.bookedSlots.some(slot =>
                    slot.counsellor_name === this.selectedCounsellorName &&
                    slot.appointment_date === this.selectedDate &&
                    slot.appointment_time === time
                );
            },
            onDateOrCounsellorChange() {
                if (this.selectedTime && this.isSlotBooked(this.selectedTime)) {
                    this.selectedTime = '';
                }
            },
            toggleCounsellor(id, name) {
                if (this.selectedCounsellorId == id) {
                    this.selectedCounsellorId = '';
                    this.selectedCounsellorName = '';
                } else {
                    this.selectedCounsellorId = id;
                    this.selectedCounsellorName = name;
                }
                this.onDateOrCounsellorChange();
            },
            toggleTime(time) {
                if (this.isSlotBooked(time)) return;
                this.selectedTime = (this.selectedTime === time) ? '' : time;
            }
        }
    }
</script>
@endpush
@endsection