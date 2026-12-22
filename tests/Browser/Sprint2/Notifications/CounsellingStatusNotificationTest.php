<?php

namespace Tests\Browser\Sprint2\Notifications;

use App\Models\CounsellingRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CounsellingStatusNotificationTest extends DuskTestCase
{
    protected ?int $createdRequestId = null;

    protected ?string $createdNotificationId = null;

    public function test_student_receives_notification_when_counselling_status_changes(): void
    {
        // Get the seeded student account.
        $student = User::where('email', 'student@gmail.com')
            ->firstOrFail();

        $initialNotificationCount = $student->notifications()->count();

        // Create a dedicated test request.
        $request = CounsellingRequest::create([
            'user_id' => $student->id,
            'concern' => 'Dusk automated notification test.',
            'status' => 'Under Review',
            'counsellor_name' => 'Dusk Test Counsellor',
        ]);

        $this->createdRequestId = $request->id;

        // Change the status. This should trigger the model observer.
        $request->update([
            'status' => 'Approved',
        ]);

        // Confirm that a database notification was generated.
        $student->refresh();

        $this->assertSame(
            $initialNotificationCount + 1,
            $student->notifications()->count(),
            'Changing the counselling request status should create one notification.'
        );

        $notification = $student->notifications()
            ->latest()
            ->first();

        $this->assertNotNull($notification);

        $this->createdNotificationId = (string) $notification->id;

        $title = $notification->data['title'] ?? 'Notification';
        $message = $notification->data['message'] ?? '';

        $this->assertNotEmpty($message);

        // Verify the notification through the actual browser UI.
        $this->browse(function (Browser $browser) use (
            $student,
            $title,
            $message
        ) {
            $browser->loginAs($student)
                ->visit('/dashboard')
                ->click('details > summary')
                ->assertSee('Notifications')
                ->assertSee($title)
                ->assertSee($message)
                ->assertSee('Mark as read');
        });

        // Mark the notification as read through the browser.
        $this->browse(function (Browser $browser) {
            $browser->click('details form button')
                ->assertSee('Notification marked as read.');
        });

        // Verify the database was updated.
        $readAt = DB::table('notifications')
            ->where('id', $this->createdNotificationId)
            ->value('read_at');

        $this->assertNotNull(
            $readAt,
            'The notification should have a read_at timestamp after marking it as read.'
        );
    }

    protected function tearDown(): void
    {
        if ($this->createdNotificationId !== null) {
            DB::table('notifications')
                ->where('id', $this->createdNotificationId)
                ->delete();
        }

        if ($this->createdRequestId !== null) {
            CounsellingRequest::whereKey($this->createdRequestId)
                ->delete();
        }

        parent::tearDown();
    }
}
