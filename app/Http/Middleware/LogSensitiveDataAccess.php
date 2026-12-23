<?php

namespace App\Http\Middleware;

use App\Services\DataAccessAuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogSensitiveDataAccess
{
    public function __construct(
        protected DataAccessAuditService $auditService
    ) {
    }

    /**
     * Handle an incoming request and record access to sensitive resources.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $routeName = (string) ($request->route()?->getName() ?? '');
        [$action, $resourceType, $context] = $this->describeRoute($routeName, $request->path(), $request->method());

        $outcome = $response->getStatusCode() >= 400 ? 'denied' : 'allowed';
        if ($outcome === 'denied' && $response->getStatusCode() === 403) {
            $context = 'Blocked unauthorized access attempt to ' . $resourceType . '.';
        }

        $resourceRef = $this->extractResourceReference($request);

        $this->auditService->log(
            $request,
            $action,
            $resourceType,
            $resourceRef,
            $outcome,
            $context
        );

        return $response;
    }

    /**
     * Map route names/paths to safe operational audit descriptors.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    protected function describeRoute(string $routeName, string $path, string $method): array
    {
        return match ($routeName) {
            'counsellor.workspace', 'counsellor.dashboard' => [
                'view_counsellor_workspace',
                'CounsellorWorkspace',
                'Accessed counsellor triage queue and workspace.',
            ],
            'counsellor.requests' => [
                'view_counselling_requests',
                'CounsellingRequest',
                'Viewed student counselling request queue.',
            ],
            'counsellor.requests.update', 'counsellor.updateStatus' => [
                'update_counselling_request',
                'CounsellingRequest',
                'Updated counselling request status or priority.',
            ],
            'counsellor.notes.store' => [
                'save_session_note',
                'SessionNote',
                'Saved or completed a confidential session note.',
            ],
            'counsellor.records' => [
                'view_student_records',
                'StudentRecords',
                'Accessed authorised student information and session history.',
            ],
            'counsellor.schedule' => [
                'view_counsellor_schedule',
                'CounsellorSchedule',
                'Viewed scheduled counselling appointments.',
            ],
            'admin.users.index' => [
                'view_user_directory',
                'UserDirectory',
                'Viewed user accounts and role permissions.',
            ],
            'admin.users.update-role' => [
                'update_user_role',
                'UserRole',
                'Modified a user role assignment.',
            ],
            'admin.consents.index' => [
                'view_consent_records',
                'InformedConsent',
                'Viewed student informed consent records.',
            ],
            'admin.dashboard', 'admin.counsellors.index' => [
                'view_counsellor_applications',
                'CounsellorVerification',
                'Viewed counsellor verification applications.',
            ],
            'admin.counsellors.certificate' => [
                'download_counsellor_certificate',
                'CounsellorCertificate',
                'Downloaded counsellor verification certificate.',
            ],
            'admin.counsellors.approve' => [
                'approve_counsellor',
                'CounsellorVerification',
                'Approved a counsellor verification application.',
            ],
            'admin.counsellors.reject' => [
                'reject_counsellor',
                'CounsellorVerification',
                'Rejected a counsellor verification application.',
            ],
            'admin.activity.index' => [
                'view_anonymized_activity',
                'AnonymizedActivity',
                'Viewed anonymized counselling activity summary.',
            ],
            'admin.reports.index' => [
                'preview_platform_report',
                'PlatformReport',
                'Previewed anonymized platform activity report.',
            ],
            'admin.reports.pdf' => [
                'export_report_pdf',
                'PlatformReport',
                'Exported anonymized platform report as PDF.',
            ],
            'admin.reports.csv' => [
                'export_report_csv',
                'PlatformReport',
                'Exported anonymized platform report as CSV.',
            ],
            'admin.audit-logs.index' => [
                'view_audit_logs',
                'AuditLog',
                'Reviewed data-access audit logs.',
            ],
            'admin.audit-logs.csv' => [
                'export_audit_logs_csv',
                'AuditLog',
                'Exported data-access audit logs as CSV.',
            ],
            'counselling.store' => [
                'submit_counselling_request',
                'CounsellingRequest',
                'Submitted a student counselling request.',
            ],
            'counselling.cancel' => [
                'cancel_counselling_request',
                'CounsellingRequest',
                'Cancelled a pending counselling request.',
            ],
            default => [
                strtolower($method) . '_sensitive_resource',
                'SensitiveResource',
                'Accessed ' . $path,
            ],
        };
    }

    /**
     * Extract a non-PII resource reference from route parameters if present.
     */
    protected function extractResourceReference(Request $request): ?string
    {
        $route = $request->route();
        if (! $route) {
            return null;
        }

        foreach (['counsellingRequest', 'user', 'id'] as $param) {
            $value = $route->parameter($param);
            if ($value === null) {
                continue;
            }

            $id = is_object($value) && isset($value->id) ? (string) $value->id : (string) $value;
            $prefix = match ($param) {
                'user' => 'USER-',
                default => 'REQ-',
            };

            return $prefix . $id;
        }

        return null;
    }
}
