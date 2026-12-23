<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CounsellingStatusNotification extends Notification
{
    use Queueable;

    protected string $requestCode;
    protected string $status;
    protected string $message;

    public function __construct(
        string $requestCode,
        string $status,
        string $message
    ) {
        $this->requestCode = $requestCode;
        $this->status = $status;
        $this->message = $message;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Counselling Request Update',
            'request_code' => $this->requestCode,
            'status' => $this->status,
            'message' => $this->message,
            'url' => '/dashboard',
        ];
    }
}

