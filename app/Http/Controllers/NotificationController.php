<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markAsRead(Request $request, string $notification)
    {
        // Only find notifications belonging to the logged-in user.
        $userNotification = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        if ($userNotification->unread()) {
            $userNotification->markAsRead();
        }

        return back()->with('success', 'Notification marked as read.');
    }
}
