<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AppointmentReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $appointmentId,
        public string $reminderTime,
        public string $appointmentDate,
        public string $appointmentTime,
        public string $mode
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Upcoming Counselling Appointment',
            'appointment_id' => $this->appointmentId,
            'reminder_time' => $this->reminderTime,
            'message' => "Your counselling appointment is scheduled for {$this->appointmentDate} at {$this->appointmentTime} ({$this->mode}).",
            'url' => '/dashboard',
        ];
    }
}
