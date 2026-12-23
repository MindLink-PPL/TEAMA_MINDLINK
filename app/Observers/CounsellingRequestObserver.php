<?php

namespace App\Observers;

use App\Models\Appointment;
use App\Models\CounsellingRequest;
use App\Models\User;
use App\Notifications\CounsellingStatusNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class CounsellingRequestObserver
{
    public function updated(CounsellingRequest $counsellingRequest): void
    {
        // Only run when the status actually changes.
        if (! $counsellingRequest->wasChanged('status')) {
            return;
        }

        $oldStatus = $counsellingRequest->getOriginal('status');
        $newStatus = $counsellingRequest->status;

        $this->syncAppointment($counsellingRequest, (string) $newStatus);

        // Find the student who owns this counselling request.
        $student = $counsellingRequest->user;

        if (! $student) {
            return;
        }

        $requestCode = $counsellingRequest->student_code
            ?: $counsellingRequest->display_code;

        $message = "Your counselling request status has changed from {$oldStatus} to {$newStatus}.";

        $student->notify(
            new CounsellingStatusNotification(
                $requestCode,
                $newStatus,
                $message
            )
        );
    }

    /**
     * Keep the appointments table in sync when a counselling request is approved, completed, or declined/cancelled.
     */
    protected function syncAppointment(CounsellingRequest $counsellingRequest, string $newStatus): void
    {
        $appointmentStatus = match (strtolower(trim($newStatus))) {
            'approved', 'confirmed' => 'confirmed',
            'completed', 'completed & notified' => 'completed',
            'declined', 'cancelled' => 'cancelled',
            default => null,
        };

        if ($appointmentStatus === null) {
            return;
        }

        $studentId = $counsellingRequest->student_id ?? $counsellingRequest->user_id;
        if (! $studentId) {
            return;
        }

        $counsellorId = $counsellingRequest->counsellor_id;
        if (! $counsellorId && ! empty($counsellingRequest->counsellor_name)) {
            $baseName = trim(explode('•', (string) $counsellingRequest->counsellor_name)[0]);
            $counsellorId = User::where('role', 'counsellor')
                ->where('name', 'like', $baseName . '%')
                ->value('id');
        }
        $counsellorId = $counsellorId ?? Auth::id();
        if (! $counsellorId) {
            return;
        }

        $rawDate = $counsellingRequest->appointment_date ?: $counsellingRequest->scheduled_date;
        if (! $rawDate) {
            return;
        }

        try {
            $date = Carbon::parse($rawDate)->format('Y-m-d');
        } catch (\Throwable) {
            return;
        }

        $rawTime = trim((string) ($counsellingRequest->appointment_time ?: $counsellingRequest->scheduled_time ?: '09:00'));
        $time = substr($rawTime, 0, 5);
        $mode = $counsellingRequest->appointment_mode ?: $counsellingRequest->session_mode ?: 'In person';

        if ($appointmentStatus === 'confirmed') {
            Appointment::updateOrCreate(
                [
                    'student_id' => $studentId,
                    'counsellor_id' => $counsellorId,
                    'date' => $date,
                    'time' => $time,
                ],
                [
                    'mode' => $mode,
                    'status' => 'confirmed',
                ]
            );

            return;
        }

        Appointment::where('student_id', $studentId)
            ->where('counsellor_id', $counsellorId)
            ->whereDate('date', $date)
            ->where('time', $time)
            ->update(['status' => $appointmentStatus]);
    }
}
