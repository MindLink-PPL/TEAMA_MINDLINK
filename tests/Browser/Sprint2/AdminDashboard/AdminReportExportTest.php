<?php

namespace Tests\Browser\Sprint2\AdminDashboard;

use App\Models\CounsellingRequest;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportExportTest extends TestCase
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

    public function test_pbi31_only_administrators_can_access_report_builder_and_exports(): void
    {
        foreach (['admin.reports.index', 'admin.reports.pdf', 'admin.reports.csv'] as $routeName) {
            $this->app['auth']->forgetGuards();
            $this->get(route($routeName))->assertRedirect('/login');
            $this->actingAs($this->student)->get(route($routeName))->assertStatus(403);
            $this->actingAs($this->counsellor)->get(route($routeName))->assertStatus(403);
        }

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Platform activity report builder');
    }

    public function test_pbi31_admin_can_preview_different_report_topics(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['topic' => 'counselling_activity', 'period' => '30d', 'sub_org' => 'Telkom BK Unit']))
            ->assertOk()
            ->assertSee('Counselling Request Rates & Outcomes')
            ->assertSee('Telkom BK Unit');

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['topic' => 'user_activity']))
            ->assertOk()
            ->assertSee('User Activity & Role Engagement');

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['topic' => 'wellbeing_literacy']))
            ->assertOk()
            ->assertSee('Wellbeing Check-ins & Literacy Engagement');
    }

    public function test_pbi31_pdf_export_returns_valid_pdf_document(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reports.pdf', [
            'topic' => 'all',
            'period' => 'all',
            'sub_org' => 'Telkom Student Affairs',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment; filename="mindlink-report-all-', (string) $response->headers->get('Content-Disposition'));

        $binary = $response->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $binary);
        $this->assertStringContainsString('xref', $binary);
        $this->assertStringEndsWith('%%EOF', trim($binary));
        $this->assertStringContainsString('MindLink Platform Activity Report', $binary);
        $this->assertStringContainsString('Telkom Student Affairs', $binary);
    }

    public function test_pbi31_csv_export_returns_sanitized_report_data(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reports.csv', [
            'topic' => 'counselling_activity',
            'sub_org' => '=CMD("calc")',
        ]));

        $response->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('MindLink Platform Activity Report', $csv);
        $this->assertStringContainsString("'=CMD", $csv);
        $this->assertStringContainsString('KEY HIGHLIGHTS', $csv);
    }

    public function test_pbi31_exports_never_include_student_pii_or_confidential_notes(): void
    {
        $studentRole = Role::where('slug', 'user')->firstOrFail();
        $privateStudent = User::create([
            'name' => 'SecretReportStudent',
            'email' => 'secretreportstudent@telkomuniversity.ac.id',
            'password' => 'password',
            'role_id' => $studentRole->id,
        ]);

        CounsellingRequest::create([
            'user_id' => $privateStudent->id,
            'student_id' => $privateStudent->id,
            'student_code' => 'ST-RPT99',
            'counsellor_name' => 'Alisa',
            'concern' => 'REPORT_PRIVATE_CONCERN_TEXT',
            'session_note' => 'REPORT_PRIVATE_SESSION_NOTE',
            'counsellor_notes' => 'REPORT_PRIVATE_COUNSELLOR_NOTE',
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
            'appointment_time' => '10:00',
            'appointment_mode' => 'Online Meeting',
            'status' => 'Completed',
            'priority' => 'Completed',
        ]);

        $pdfContent = $this->actingAs($this->admin)->get(route('admin.reports.pdf', ['topic' => 'all']))->getContent();
        $csvContent = $this->actingAs($this->admin)->get(route('admin.reports.csv', ['topic' => 'all']))->streamedContent();

        foreach ([
            'SecretReportStudent',
            'secretreportstudent@telkomuniversity.ac.id',
            'ST-RPT99',
            'REPORT_PRIVATE_CONCERN_TEXT',
            'REPORT_PRIVATE_SESSION_NOTE',
            'REPORT_PRIVATE_COUNSELLOR_NOTE',
        ] as $secret) {
            $this->assertStringNotContainsString($secret, $pdfContent);
            $this->assertStringNotContainsString($secret, $csvContent);
        }
    }
}
