<?php

namespace Tests\Browser\Sprint2\AdminDashboard;

use App\Models\CounsellingRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AnonymizedActivitySummaryService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAnonymizedActivityTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $counsellor;
    protected User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@gmail.com')->firstOrFail();
        $this->counsellor = User::where('email', 'counsellor@mindlink.com')->firstOrFail();
        $this->student = User::where('email', 'student@gmail.com')->firstOrFail();
    }

    public function test_pbi30_only_administrators_can_access_anonymized_activity_summary(): void
    {
        $this->get(route('admin.activity.index'))->assertRedirect('/login');
        $this->actingAs($this->student)->get(route('admin.activity.index'))->assertStatus(403);
        $this->actingAs($this->counsellor)->get(route('admin.activity.index'))->assertStatus(403);

        $this->actingAs($this->admin)
            ->get(route('admin.activity.index'))
            ->assertOk()
            ->assertSee('Anonymized Counselling Activity')
            ->assertSee('Privacy Boundary Enforced');
    }

    public function test_pbi30_summary_hides_student_identities_and_confidential_notes(): void
    {
        $studentRole = Role::where('slug', 'user')->firstOrFail();
        $privateStudent = User::create([
            'name' => 'PrivacyGuardStudentName',
            'email' => 'privacyguard999@telkomuniversity.ac.id',
            'password' => 'password',
            'role_id' => $studentRole->id,
        ]);

        CounsellingRequest::create([
            'user_id' => $privateStudent->id,
            'student_id' => $privateStudent->id,
            'student_code' => 'ST-PRIV999',
            'counsellor_name' => 'Alisa',
            'concern' => 'UNIQUE_CONFIDENTIAL_CONCERN_TEXT',
            'goals' => 'UNIQUE_SECRET_GOALS',
            'notes' => 'UNIQUE_RAW_NOTES_TEXT',
            'session_note' => 'UNIQUE_SESSION_NOTE_PRIVATE',
            'counsellor_notes' => 'UNIQUE_COUNSELLOR_REFERRAL_NOTE',
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
            'appointment_time' => '10:00',
            'appointment_mode' => 'Online Meeting',
            'status' => 'Completed',
            'priority' => 'High priority',
            'severity_level' => 'high',
            'urgency_flag' => true,
            'flag_reason' => 'UNIQUE_FLAG_REASON_SENSITIVE',
        ]);

        $activityResponse = $this->actingAs($this->admin)->get(route('admin.activity.index'));
        $activityResponse->assertOk();
        $activityResponse->assertSee('CASE-');

        $sensitiveStrings = [
            'PrivacyGuardStudentName',
            'privacyguard999@telkomuniversity.ac.id',
            'ST-PRIV999',
            'UNIQUE_CONFIDENTIAL_CONCERN_TEXT',
            'UNIQUE_SECRET_GOALS',
            'UNIQUE_RAW_NOTES_TEXT',
            'UNIQUE_SESSION_NOTE_PRIVATE',
            'UNIQUE_COUNSELLOR_REFERRAL_NOTE',
            'UNIQUE_FLAG_REASON_SENSITIVE',
        ];

        foreach ($sensitiveStrings as $secret) {
            $activityResponse->assertDontSee($secret);
        }

        $dashboardResponse = $this->actingAs($this->admin)->get(route('dashboard'));
        $dashboardResponse->assertOk();
        foreach ($sensitiveStrings as $secret) {
            $dashboardResponse->assertDontSee($secret);
        }
    }

    public function test_pbi30_service_computes_accurate_first_time_follow_up_completion_and_cancellation_rates(): void
    {
        CounsellingRequest::query()->delete();

        // Student A: 1st request (Completed, In person) + 2nd request (Follow-up, Cancelled, Online)
        CounsellingRequest::create([
            'user_id' => $this->student->id,
            'student_id' => $this->student->id,
            'counsellor_name' => 'Alisa',
            'concern' => 'First request completed',
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'appointment_time' => '09:00',
            'appointment_mode' => 'In person',
            'status' => 'Completed',
            'priority' => 'Completed',
            'severity_level' => 'normal',
            'urgency_flag' => false,
        ]);

        CounsellingRequest::create([
            'user_id' => $this->student->id,
            'student_id' => $this->student->id,
            'counsellor_name' => 'Alisa',
            'concern' => 'Second request cancelled',
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
            'appointment_time' => '10:00',
            'appointment_mode' => 'Online Meeting',
            'status' => 'Cancelled',
            'priority' => 'Follow-up',
            'severity_level' => 'high',
            'urgency_flag' => true,
        ]);

        $service = app(AnonymizedActivitySummaryService::class);
        $summary = $service->summarize(['period' => 'all']);

        $this->assertSame(2, $summary['kpis']['total_requests']);
        $this->assertSame(1, $summary['kpis']['first_time_count']);
        $this->assertSame(1, $summary['kpis']['follow_up_count']);
        $this->assertSame(50.0, $summary['kpis']['completion_rate']);
        $this->assertSame(50.0, $summary['kpis']['cancellation_rate']);
        $this->assertSame(1, $summary['kpis']['urgent_flagged_count']);

        $onlineOnly = $service->summarize(['mode' => 'Online']);
        $this->assertSame(1, $onlineOnly['kpis']['total_requests']);
        $this->assertSame(1, $onlineOnly['kpis']['cancelled_count']);
    }

    public function test_pbi30_admin_activity_filters_by_mode_and_request_type(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.activity.index', [
            'period' => 'all',
            'mode' => 'Online',
            'request_type' => 'follow_up',
        ]));

        $response->assertOk();
        $response->assertSee('Service usage');
    }
}
