<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WellbeingCheckInReminderNotification extends Notification
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Weekly Wellbeing Check-in',
            'message' => 'It is time for your weekly wellbeing check-in. Take a moment to reflect on how you are feeling.',
            'url' => '/wellbeing',
            'week_key' => now()->startOfWeek()->toDateString(),
        ];
    }
}
