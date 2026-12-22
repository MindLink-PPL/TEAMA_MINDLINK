<?php

namespace App\Observers;

use App\Models\CounsellingRequest;
use App\Notifications\CounsellingStatusNotification;

class CounsellingRequestObserver
{
    public function updated(CounsellingRequest $counsellingRequest): void
    {
        // Only notify when the status actually changes.
        if (!$counsellingRequest->wasChanged('status')) {
            return;
        }

        // Find the student who owns this counselling request.
        $student = $counsellingRequest->user;

        if (!$student) {
            return;
        }

        $oldStatus = $counsellingRequest->getOriginal('status');
        $newStatus = $counsellingRequest->status;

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
}
