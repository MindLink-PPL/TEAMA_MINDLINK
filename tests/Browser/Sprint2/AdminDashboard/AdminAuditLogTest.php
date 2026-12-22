<?php

namespace Tests\Browser\Sprint2\AdminDashboard;

use App\Models\CounsellingRequest;
use App\Models\DataAccessAuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuditLogTest extends TestCase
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

    public function test_pbi32_only_administrators_can_view_and_export_audit_logs(): void
    {
        $this->get(route('admin.audit-logs.index'))->assertRedirect('/login');
        $this->actingAs($this->student)->get(route('admin.audit-logs.index'))->assertStatus(403);
        $this->actingAs($this->counsellor)->get(route('admin.audit-logs.index'))->assertStatus(403);
        $this->actingAs($this->student)->get(route('admin.audit-logs.csv'))->assertStatus(403);

        $this->actingAs($this->admin)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('Data-Access Audit Logs')
            ->assertSee('Sensitive data access monitoring');
    }

    public function test_pbi32_unauthorized_attempts_to_sensitive_routes_are_logged_as_denied(): void
    {
        $this->actingAs($this->student)
            ->get(route('admin.users.index'))
            ->assertStatus(403);

        $this->assertDatabaseHas('data_access_audit_logs', [
            'actor_id' => $this->student->id,
            'actor_role' => 'student',
            'action' => 'view_user_directory',
            'resource_type' => 'UserDirectory',
            'outcome' => 'denied',
        ]);
    }

    public function test_pbi32_counsellor_access_to_records_and_notes_is_logged_without_clinical_content(): void
    {
        $req = CounsellingRequest::create([
            'user_id' => $this->student->id,
            'student_id' => $this->student->id,
            'student_code' => 'ST-AUD01',
            'counsellor_name' => 'Alisa',
            'concern' => 'SECRET_CONCERN_SHOULD_NOT_BE_IN_AUDIT_LOG',
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
            'appointment_time' => '10:00',
            'appointment_mode' => 'Online Meeting',
            'status' => 'Under Review',
        ]);

        $this->actingAs($this->counsellor)
            ->get(route('counsellor.records'))
            ->assertOk();

        $this->actingAs($this->counsellor)
            ->post(route('counsellor.notes.store'), [
                'counselling_request_id' => $req->id,
                'session_note' => 'CONFIDENTIAL_CLINICAL_NOTE_NEVER_LOGGED',
                'action_type' => 'draft',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('data_access_audit_logs', [
            'actor_id' => $this->counsellor->id,
            'actor_role' => 'counsellor',
            'action' => 'view_student_records',
            'resource_type' => 'StudentRecords',
            'outcome' => 'allowed',
        ]);

        $noteLog = DataAccessAuditLog::where('action', 'save_session_note')->latest('id')->first();
        $this->assertNotNull($noteLog);
        $this->assertSame('allowed', $noteLog->outcome);
        $this->assertStringNotContainsString('CONFIDENTIAL_CLINICAL_NOTE_NEVER_LOGGED', (string) $noteLog->context_summary);
        $this->assertStringNotContainsString('SECRET_CONCERN_SHOULD_NOT_BE_IN_AUDIT_LOG', (string) $noteLog->context_summary);
    }

    public function test_pbi32_admin_can_filter_audit_logs_and_export_csv(): void
    {
        DataAccessAuditLog::create([
            'actor_id' => $this->counsellor->id,
            'actor_role' => 'counsellor',
            'actor_label' => 'Counsellor • Alisa',
            'action' => 'view_student_records',
            'resource_type' => 'StudentRecords',
            'resource_ref' => 'REQ-10',
            'outcome' => 'allowed',
            'http_method' => 'GET',
            'route_name' => 'counsellor.records',
            'ip_address' => '127.0.0.1',
            'context_summary' => 'Accessed authorised student records.',
            'accessed_at' => now(),
        ]);

        DataAccessAuditLog::create([
            'actor_id' => $this->student->id,
            'actor_role' => 'student',
            'actor_label' => 'Student • Test',
            'action' => 'view_audit_logs',
            'resource_type' => 'AuditLog',
            'outcome' => 'denied',
            'http_method' => 'GET',
            'route_name' => 'admin.audit-logs.index',
            'ip_address' => '127.0.0.1',
            'context_summary' => '=MALICIOUS_FORMULA',
            'accessed_at' => now(),
        ]);

        $filtered = $this->actingAs($this->admin)->get(route('admin.audit-logs.index', [
            'outcome' => 'denied',
            'actor_role' => 'student',
        ]));

        $filtered->assertOk();
        $filtered->assertSee('view_audit_logs');
        $filtered->assertDontSee('view_student_records');

        $csvResponse = $this->actingAs($this->admin)->get(route('admin.audit-logs.csv', [
            'outcome' => 'denied',
        ]));
        $csvResponse->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $csvResponse->headers->get('Content-Type'));

        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('view_audit_logs', $csv);
        $this->assertStringContainsString("'=MALICIOUS_FORMULA", $csv);
    }
}
