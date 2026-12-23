<?php

namespace Tests\Browser\Sprint2\Notifications;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentReminderNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AppointmentReminderTest extends DuskTestCase
{
    protected ?int $createdAppointmentId = null;

    public function test_student_and_counsellor_receive_24_hour_reminder(): void
    {
        $this->testAppointmentReminder('24h');
    }

    public function test_student_and_counsellor_receive_1_hour_reminder(): void
    {
        $this->testAppointmentReminder('1h');
    }

    protected function testAppointmentReminder(string $reminderTime): void
    {
        // Get the seeded student and counsellor accounts.
        $student = User::where('email', 'student@gmail.com')
            ->firstOrFail();

        $counsellor = User::where('email', 'counsellor@gmail.com')
            ->firstOrFail();

        // Create a dedicated appointment for this test.
        $appointment = Appointment::create([
            'student_id' => $student->id,
            'counsellor_id' => $counsellor->id,
            'date' => now()->addDay()->toDateString(),
            'time' => '10:00',
            'mode' => 'Online',
            'status' => 'confirmed',
        ]);

        $this->createdAppointmentId = $appointment->id;

        // Execute the appointment reminder command.
        Artisan::call('app:send-appointment-reminders', [
            '--test-appointment' => $appointment->id,
            '--test-reminder' => $reminderTime,
        ]);

        // Retrieve the notifications generated for each user.
        $studentNotifications = $student->notifications()
            ->where('type', AppointmentReminderNotification::class)
            ->get()
            ->filter(fn ($notification) =>
                ($notification->data['appointment_id'] ?? null) == $appointment->id
                && ($notification->data['reminder_time'] ?? null) === $reminderTime
            );

        $counsellorNotifications = $counsellor->notifications()
            ->where('type', AppointmentReminderNotification::class)
            ->get()
            ->filter(fn ($notification) =>
                ($notification->data['appointment_id'] ?? null) == $appointment->id
                && ($notification->data['reminder_time'] ?? null) === $reminderTime
            );

        // Confirm that both users received exactly one notification.
        $this->assertCount(
            1,
            $studentNotifications,
            'The student should receive exactly one appointment reminder.'
        );

        $this->assertCount(
            1,
            $counsellorNotifications,
            'The counsellor should receive exactly one appointment reminder.'
        );

        $notification = $studentNotifications->first();

        $title = $notification->data['title'];
        $message = $notification->data['message'];

        // Run the command again to check duplicate prevention.
        Artisan::call('app:send-appointment-reminders', [
            '--test-appointment' => $appointment->id,
            '--test-reminder' => $reminderTime,
        ]);

        $this->assertCount(
            1,
            $student->notifications()
                ->where('type', AppointmentReminderNotification::class)
                ->get()
                ->filter(fn ($n) =>
                    ($n->data['appointment_id'] ?? null) == $appointment->id
                    && ($n->data['reminder_time'] ?? null) === $reminderTime
                ),
            'Duplicate student reminders should be prevented.'
        );

        $this->assertCount(
            1,
            $counsellor->notifications()
                ->where('type', AppointmentReminderNotification::class)
                ->get()
                ->filter(fn ($n) =>
                    ($n->data['appointment_id'] ?? null) == $appointment->id
                    && ($n->data['reminder_time'] ?? null) === $reminderTime
                ),
            'Duplicate counsellor reminders should be prevented.'
        );

        // Verify the notification through the student's browser UI.
$this->browse(function (Browser $browser) use ($student, $title, $message) {
    $browser->loginAs($student)
        ->visit('/dashboard')
        ->pause(1000)
        ->assertPathIs('/dashboard')
        ->assertSee('Student Dashboard')
        ->assertPresent('details')
        ->click('details > summary')
        ->assertSee('Notifications')
        ->assertSee($title)
        ->assertSee($message);
});

        // Verify the notification through the counsellor's browser UI.
$this->browse(function (Browser $browser) use ($counsellor, $title, $message) {
    $browser->loginAs($counsellor)
        ->visit('/counsellor/dashboard')
        ->pause(1000)
        ->assertPathIs('/counsellor/dashboard')
        ->assertPresent('details')
        ->click('details > summary')
        ->assertSee('Notifications')
        ->assertSee($title)
        ->assertSee($message);
});
    }

    protected function tearDown(): void
    {
        if ($this->createdAppointmentId !== null) {
            DB::table('notifications')
                ->whereRaw(
                    "JSON_UNQUOTE(JSON_EXTRACT(data, '$.appointment_id')) = ?",
                    [(string) $this->createdAppointmentId]
                )
                ->delete();

            Appointment::whereKey($this->createdAppointmentId)->delete();
        }

        parent::tearDown();
    }
}
