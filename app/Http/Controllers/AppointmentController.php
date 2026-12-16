<?php

namespace App\Http\Controllers;

use App\Models\{Appointment, Availability, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AppointmentController extends Controller
{
    public function page()
    {
        return app(CounsellingController::class)->create();
    }

    public function counsellors()
    {
        return User::where('role', 'counsellor')->get(['id', 'name']);
    }

    public function counsellorDashboard()
{
    $appointments = Appointment::with('student:id,name,email')
        ->where('counsellor_id', auth()->id())
        ->orderBy('date')
        ->orderBy('time')
        ->get();

    $availabilities = Availability::where(
        'counsellor_id',
        auth()->id()
    )
        ->orderBy('date')
        ->orderBy('time')
        ->get();

    return view(
        'counsellor.dashboard',
        compact('appointments', 'availabilities')
    );
}
    // Free slots = opened by counsellor minus already booked (PBI #14 reads this)
    public function slots(Request $request)
    {
        $validated = $request->validate([
            'counsellor_id' => 'required|exists:users,id',
            'date' => 'required|date',
        ]);

        \Log::info('SLOTS API CALLED', [
            'counsellor_id' => $validated['counsellor_id'],
            'date' => $validated['date'],
            'user_id' => auth()->id(),
        ]);

        $slots = $this->freeSlots(
            $validated['counsellor_id'],
            $validated['date'],
            $request->input('ignore')
        );

        \Log::info('SLOTS API RESULT', [
            'slots' => $slots->all(),
        ]);

        return response()->json($slots);
    }

    public function mine()
    {
        return Appointment::with('counsellor:id,name')
            ->where('student_id', auth()->id())->where('status', 'confirmed')
            ->orderBy('date')->orderBy('time')->get();
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        return DB::transaction(function () use ($data) {
            abort_unless($this->isSlotFree($data), 409, 'Slot no longer available');
            return Appointment::create($data + ['student_id' => auth()->id(), 'status' => 'confirmed']);
        });
    }

    public function update(Request $request, Appointment $appointment)   // reschedule
    {
        abort_unless($appointment->student_id === auth()->id(), 403);
        $data = $this->validated($request);
        return DB::transaction(function () use ($data, $appointment) {
            abort_unless($this->isSlotFree($data, $appointment->id), 409, 'Slot no longer available');
            $appointment->update($data);
            return $appointment;
        });
    }

    public function destroy(Appointment $appointment)              // cancel
    {
        abort_unless($appointment->student_id === auth()->id(), 403);
        $appointment->update(['status' => 'cancelled']);
        return response()->noContent();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'counsellor_id' => 'required|exists:users,id',
            'date' => 'required|date|after:today',
            'time' => 'required|string|size:5',
            'mode' => 'required|in:In person,Online',
        ]);
    }

    private function isSlotFree(array $slot, ?int $ignoreId = null): bool
    {
        $open = Availability::where('counsellor_id', $slot['counsellor_id'])
            ->where('date', $slot['date'])
            ->where('time', $slot['time'])
            ->exists();

        $booked = Appointment::where('counsellor_id', $slot['counsellor_id'])
            ->where('date', $slot['date'])
            ->where('time', $slot['time'])
            ->where('status', 'confirmed')
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        return $open && ! $booked;
    }

    private function freeSlots($counsellorId, $date, $ignoreId = null)
    {
        $times = Availability::where('counsellor_id', $counsellorId)
            ->where('date', $date)
            ->orderBy('time')
            ->pluck('time');

        return $times
            ->filter(fn ($slotTime) => $this->isSlotFree([
                'counsellor_id' => $counsellorId,
                'date' => $date,
                'time' => $slotTime,
            ], $ignoreId ? (int) $ignoreId : null))
            ->values();
    }

    public function storeAvailability(Request $request)
    {
        $this->ensureVerifiedCounsellor();

        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ]);

        $start = Carbon::createFromFormat('H:i', $validated['start_time']);
        $end = Carbon::createFromFormat('H:i', $validated['end_time']);

        if ($end->lte($start)) {
            return back()->withErrors(['end_time' => 'End time must be later than start time.']);
        }

        if (Carbon::parse($validated['date'] . ' ' . $validated['start_time'])->isPast()) {
            return back()->withErrors(['start_time' => 'Please select a future time.']);
        }

        $created = $this->createHourlySlots($validated['date'], $start, $end);

        return back()->with('success', $created . ' availability slot(s) added successfully!');
    }

    public function destroyAvailability(Availability $availability)
    {
        $this->ensureVerifiedCounsellor();
        abort_unless($availability->counsellor_id === auth()->id(), 403);

        $isBooked = Appointment::where('counsellor_id', auth()->id())
            ->whereDate('date', $availability->date)
            ->where('time', $availability->time)
            ->where('status', 'confirmed')
            ->exists();

        if ($isBooked) {
            return back()->withErrors([
                'availability' => 'This slot already has a confirmed appointment and cannot be removed.'
            ]);
        }

        $availability->delete();

        return back()->with('success', 'Availability slot removed successfully!');
    }

    private function ensureVerifiedCounsellor(): void
    {
        abort_unless(
            auth()->user()->verification_status === 'verified',
            403,
            'Your counsellor account must be verified first.'
        );
    }

    private function createHourlySlots(string $date, Carbon $start, Carbon $end): int
    {
        $created = 0;

        while ($start->lt($end)) {
            $availability = Availability::firstOrCreate([
                'counsellor_id' => auth()->id(),
                'date' => $date,
                'time' => $start->format('H:i'),
            ]);

            if ($availability->wasRecentlyCreated) {
                $created++;
            }

            $start->addHour();
        }

        return $created;
    }

}
