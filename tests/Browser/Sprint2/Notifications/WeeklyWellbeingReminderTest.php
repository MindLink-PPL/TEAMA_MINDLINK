<?php

namespace Tests\Browser\Sprint2\Notifications;

use App\Models\User;
use App\Notifications\WellbeingCheckInReminderNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class WeeklyWellbeingReminderTest extends DuskTestCase
{
    protected ?int $createdUserId = null;

    public function test_student_receives_weekly_wellbeing_reminder(): void
    {
        // Create a separate student to avoid existing notifications.
        $student = User::create([
            'name' => 'Dusk Wellbeing Test Student',
            'email' => 'dusk-wellbeing-' . uniqid() . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $this->createdUserId = $student->id;

        // Send the weekly reminder.
        Artisan::call('app:send-weekly-wellbeing-reminders', [
            '--test-user' => $student->id,
        ]);

        $notifications = $student->notifications()
            ->where('type', WellbeingCheckInReminderNotification::class)
            ->get();

        $this->assertCount(
            1,
            $notifications,
            'The student should receive one weekly wellbeing reminder.'
        );

        $notification = $notifications->first();

        $this->assertSame(
            'Weekly Wellbeing Check-in',
            $notification->data['title']
        );

        $this->assertNotEmpty($notification->data['message']);

        // Run the command again to check duplicate prevention.
        Artisan::call('app:send-weekly-wellbeing-reminders', [
            '--test-user' => $student->id,
        ]);

        $this->assertSame(
            1,
            $student->notifications()
                ->where('type', WellbeingCheckInReminderNotification::class)
                ->count(),
            'The student should not receive duplicate weekly reminders.'
        );

        // Check that the notification appears on the student dashboard.
        $title = $notification->data['title'];
        $message = $notification->data['message'];

        $this->browse(function (Browser $browser) use ($student, $title, $message) {
            $browser->loginAs($student)
                ->visit('/dashboard')
                ->assertPresent('details')
                ->click('details > summary')
                ->assertSee('Notifications')
                ->assertSee($title)
                ->assertSee($message);
        });
    }

    protected function tearDown(): void
    {
        if ($this->createdUserId !== null) {
            DB::table('notifications')
                ->where('notifiable_id', $this->createdUserId)
                ->where('notifiable_type', User::class)
                ->where('type', WellbeingCheckInReminderNotification::class)
                ->delete();

            User::whereKey($this->createdUserId)->delete();
        }

        parent::tearDown();
    }
}