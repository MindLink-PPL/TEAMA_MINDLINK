<?php

namespace Tests\Browser\Sprint1\CounsellingRequestManagement;

use App\Models\Counsellor;
use App\Models\CounsellingRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounsellingUrgencyFlagTest extends TestCase
{
    use RefreshDatabase;

    protected User $student;
    protected User $counsellor;
    protected Counsellor $counsellorProfile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->student = User::where('email', 'student@gmail.com')->firstOrFail();
        $this->counsellor = User::where('email', 'counsellor@gmail.com')->firstOrFail();
        $this->counsellorProfile = Counsellor::firstOrCreate(
            ['name' => 'Alisa'],
            ['specialization' => 'Student wellbeing']
        );
    }

    public function test_pbi09_critical_concern_is_automatically_flagged_on_submission(): void
    {
        $date = now()->addDays(2)->format('Y-m-d');

        $response = $this->actingAs($this->student)->post(route('counselling.store'), [
            'concern' => 'I feel hopeless and unsafe and I am having thoughts of self-harm.',
            'goals' => 'Need immediate crisis support.',
            'student_urgency' => 'auto',
            'consent_agreed' => '1',
            'counsellor_id' => $this->counsellorProfile->counsellor_id,
            'appointment_date' => $date,
            'appointment_time' => '10:00',
            'appointment_mode' => 'Online Meeting',
        ]);

        $response->assertRedirect(route('counselling.request'));
        $response->assertSessionHas('urgency_flagged', true);
        $response->assertSessionHas('severity_level', 'critical');

        $this->assertDatabaseHas('counselling_requests', [
            'user_id' => $this->student->id,
            'appointment_date' => $date,
            'severity_level' => 'critical',
            'urgency_flag' => 1,
            'priority' => 'High priority',
            'follow_up_due' => 1,
        ]);
    }

    public function test_pbi09_student_selecting_urgent_flags_routine_concern(): void
    {
        $date = now()->addDays(3)->format('Y-m-d');

        $response = $this->actingAs($this->student)->post(route('counselling.store'), [
            'concern' => 'I need to talk to someone about my course workload soon.',
            'goals' => 'Get help planning my week.',
            'student_urgency' => 'urgent',
            'consent_agreed' => '1',
            'counsellor_id' => $this->counsellorProfile->counsellor_id,
            'appointment_date' => $date,
            'appointment_time' => '13:30',
            'appointment_mode' => 'In person',
        ]);

        $response->assertRedirect(route('counselling.request'));
        $response->assertSessionHas('urgency_flagged', true);
        $response->assertSessionHas('severity_level', 'high');

        $created = CounsellingRequest::where('user_id', $this->student->id)
            ->where('appointment_date', $date)
            ->firstOrFail();

        $this->assertTrue($created->urgency_flag);
        $this->assertSame('High priority', $created->priority);
        $this->assertStringContainsString('urgent', strtolower((string) $created->flag_reason));
    }

    public function test_pbi09_standard_concern_remains_unflagged(): void
    {
        $date = now()->addDays(4)->format('Y-m-d');

        $response = $this->actingAs($this->student)->post(route('counselling.store'), [
            'concern' => 'Looking for guidance on balancing club activities and classes.',
            'goals' => 'Better time management.',
            'consent_agreed' => '1',
            'counsellor_id' => $this->counsellorProfile->counsellor_id,
            'appointment_date' => $date,
            'appointment_time' => '15:00',
            'appointment_mode' => 'Online Meeting',
        ]);

        $response->assertRedirect(route('counselling.request'));
        $response->assertSessionHas('urgency_flagged', false);
        $response->assertSessionHas('severity_level', 'normal');

        $this->assertDatabaseHas('counselling_requests', [
            'user_id' => $this->student->id,
            'appointment_date' => $date,
            'severity_level' => 'normal',
            'urgency_flag' => 0,
            'priority' => 'Scheduled',
        ]);
    }

    public function test_pbi10_counsellor_dashboard_and_requests_surface_flagged_concerns_first(): void
    {
        $standard = CounsellingRequest::create([
            'user_id' => $this->student->id,
            'student_id' => $this->student->id,
            'counsellor_name' => 'Alisa',
            'concern' => 'Standard routine planning request.',
            'appointment_date' => now()->addDays(5)->format('Y-m-d'),
            'appointment_time' => '09:00',
            'appointment_mode' => 'In person',
            'status' => 'Under Review',
            'priority' => 'Scheduled',
            'severity_level' => 'normal',
            'urgency_flag' => false,
        ]);

        $urgent = CounsellingRequest::create([
            'user_id' => $this->student->id,
            'student_id' => $this->student->id,
            'counsellor_name' => 'Alisa',
            'concern' => 'Severe panic attack and unbearable distress before exams.',
            'appointment_date' => now()->addDays(5)->format('Y-m-d'),
            'appointment_time' => '10:00',
            'appointment_mode' => 'Online Meeting',
            'status' => 'Under Review',
            'priority' => 'High priority',
            'severity_level' => 'high',
            'urgency_flag' => true,
            'flag_reason' => 'High urgency flag: severe distress indicators detected (panic attack, unbearable).',
        ]);

        $dashboardResponse = $this->actingAs($this->counsellor)->get(route('counsellor.dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('flagged for immediate support');
        $dashboardResponse->assertSeeInOrder([
            $urgent->concern,
            $standard->concern,
        ]);

        $filteredResponse = $this->actingAs($this->counsellor)->get(route('counsellor.requests', [
            'priority' => 'Urgent Flagged',
        ]));
        $filteredResponse->assertOk();
        $filteredResponse->assertSee($urgent->concern);
        $filteredResponse->assertDontSee($standard->concern);
    }

    public function test_pbi10_counsellor_can_update_status_and_severity_level(): void
    {
        $req = CounsellingRequest::create([
            'user_id' => $this->student->id,
            'student_id' => $this->student->id,
            'counsellor_name' => 'Alisa',
            'concern' => 'Having trouble sleeping and feeling overwhelmed.',
            'appointment_date' => now()->addDays(6)->format('Y-m-d'),
            'appointment_time' => '13:30',
            'appointment_mode' => 'Online Meeting',
            'status' => 'Under Review',
            'priority' => 'Scheduled',
            'severity_level' => 'moderate',
            'urgency_flag' => false,
        ]);

        $response = $this->actingAs($this->counsellor)->patch(
            route('counsellor.updateStatus', $req->request_id),
            [
                'status' => 'Approved',
                'counsellor_notes' => 'Escalated for prompt check-in.',
                'severity_level' => 'high',
            ]
        );

        $response->assertRedirect();
        $this->assertDatabaseHas('counselling_requests', [
            'id' => $req->id,
            'status' => 'Approved',
            'severity_level' => 'high',
            'urgency_flag' => 1,
            'priority' => 'High priority',
            'counsellor_notes' => 'Escalated for prompt check-in.',
        ]);
    }
}
