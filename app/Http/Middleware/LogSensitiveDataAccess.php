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
     * Handle an incoming request and record access across application routes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->attributes->get('_audit_logged')) {
            return $next($request);
        }

        $preActor = $request->user();
        $response = $next($request);

        $request->attributes->set('_audit_logged', true);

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
            $context,
            $preActor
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
            // Core & Auth
            'dashboard' => ['view_dashboard', 'Dashboard', 'Accessed role-based portal dashboard.'],
            'login' => [
                $method === 'POST' ? 'user_login' : 'view_login',
                'Authentication',
                $method === 'POST' ? 'Submitted login credentials.' : 'Viewed login page.',
            ],
            'logout' => ['user_logout', 'Authentication', 'Logged out of MindLink.'],
            'register', 'register.submit' => [
                $method === 'POST' ? 'student_register' : 'view_register',
                'Authentication',
                $method === 'POST' ? 'Registered a new student account.' : 'Viewed student registration page.',
            ],
            'counsellor.register', 'counsellor.register.submit' => [
                $method === 'POST' ? 'counsellor_register' : 'view_counsellor_register',
                'CounsellorVerification',
                $method === 'POST' ? 'Submitted counsellor registration application.' : 'Viewed counsellor registration page.',
            ],
            'counsellor.verification' => ['view_verification_status', 'CounsellorVerification', 'Checked counsellor verification status.'],
            'profile.edit' => ['view_profile', 'UserProfile', 'Viewed personal profile settings.'],
            'profile.update' => ['update_profile', 'UserProfile', 'Updated personal profile settings.'],
            'profile.destroy' => ['delete_profile', 'UserProfile', 'Deleted personal account.'],
            'notifications.read' => ['mark_notification_read', 'Notification', 'Marked an in-app notification as read.'],

            // Counsellor Portal & Clinical Records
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
            'counsellor.availability.store' => ['create_availability', 'CounsellorSchedule', 'Added counsellor availability slot.'],
            'counsellor.availability.destroy' => ['delete_availability', 'CounsellorSchedule', 'Removed counsellor availability slot.'],

            // Follow-ups & Feedback (FR-11)
            'counsellor.follow-ups.index' => ['view_follow_ups', 'CounsellingFollowUp', 'Viewed student follow-up monitoring list.'],
            'counsellor.follow-ups.create' => ['view_create_follow_up', 'CounsellingFollowUp', 'Opened follow-up creation form.'],
            'counsellor.follow-ups.store' => ['create_follow_up', 'CounsellingFollowUp', 'Created a student wellbeing follow-up record.'],
            'counsellor.follow-ups.edit' => ['view_edit_follow_up', 'CounsellingFollowUp', 'Opened follow-up edit form.'],
            'counsellor.follow-ups.update' => ['update_follow_up', 'CounsellingFollowUp', 'Updated a student wellbeing follow-up record.'],
            'counsellor.follow-ups.destroy' => ['delete_follow_up', 'CounsellingFollowUp', 'Deleted a student follow-up record.'],
            'counsellor.follow-ups.feedback.edit' => ['view_feedback_form', 'CounsellingFeedback', 'Opened post-counselling feedback form.'],
            'counsellor.follow-ups.feedback.update' => ['submit_counsellor_feedback', 'CounsellingFeedback', 'Saved counsellor feedback and recommendations.'],
            'student.feedback.index' => ['view_student_feedback', 'CounsellingFeedback', 'Viewed post-counselling feedback list.'],
            'student.feedback.show' => ['view_student_feedback_detail', 'CounsellingFeedback', 'Viewed counsellor feedback and recommendations.'],
            'student.feedback.review' => ['mark_feedback_reviewed', 'CounsellingFeedback', 'Marked counsellor feedback as reviewed.'],

            // Referrals & External Professionals (FR-15)
            'counsellor.referrals.index' => ['view_counsellor_referrals', 'Referral', 'Viewed student referral management list.'],
            'counsellor.referrals.create' => ['view_create_referral', 'Referral', 'Opened student referral creation form.'],
            'counsellor.referrals.store' => ['create_referral', 'Referral', 'Created an external professional referral for a student.'],
            'student.referrals.index' => ['view_student_referrals', 'Referral', 'Viewed assigned external support referrals.'],
            'professionals.index' => ['view_external_professionals', 'ExternalProfessional', 'Viewed external mental health professionals directory.'],
            'professionals.store' => ['create_external_professional', 'ExternalProfessional', 'Added an external mental health professional.'],
            'professionals.update' => ['update_external_professional', 'ExternalProfessional', 'Updated an external mental health professional record.'],

            // Counselling Requests & Informed Consent (FR-04 / FR-05)
            'counselling.index', 'counselling.request', 'student.counselling' => [
                'view_counselling_request_form',
                'CounsellingRequest',
                'Viewed counselling request and scheduling page.',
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
            'consent.show' => ['view_informed_consent', 'InformedConsent', 'Viewed personal informed consent record.'],
            'consent.store', 'counselling.request.consent.store' => ['submit_informed_consent', 'InformedConsent', 'Submitted informed consent agreement.'],
            'consent.withdraw' => ['withdraw_informed_consent', 'InformedConsent', 'Withdrew informed consent.'],
            'admin.consents.index' => [
                'view_consent_records',
                'InformedConsent',
                'Viewed student informed consent records.',
            ],
            'admin.consents.update' => ['update_consent_record', 'InformedConsent', 'Updated a student informed consent record.'],
            'admin.consents.revoke' => ['revoke_consent_record', 'InformedConsent', 'Revoked a student informed consent record.'],

            // Community Forum & Moderation (FR-14)
            'forum.index' => ['view_forum', 'CommunityForum', 'Browsed community forum discussions.'],
            'forum.create' => ['view_create_forum_post', 'CommunityForum', 'Opened new forum post form.'],
            'forum.my-posts' => ['view_my_forum_posts', 'CommunityForum', 'Viewed own community forum posts.'],
            'forum.saved' => ['view_saved_forum_posts', 'CommunityForum', 'Viewed bookmarked forum posts.'],
            'forum.report.create' => ['view_forum_report_form', 'ForumReport', 'Opened forum content report form.'],
            'forum.store' => ['create_forum_post', 'CommunityForum', 'Published a new community forum post.'],
            'forum.report' => ['submit_forum_report', 'ForumReport', 'Reported inappropriate forum content.'],
            'forum.show' => ['view_forum_post', 'CommunityForum', 'Viewed a community forum discussion.'],
            'forum.edit' => ['view_edit_forum_post', 'CommunityForum', 'Opened forum post edit form.'],
            'forum.update' => ['update_forum_post', 'CommunityForum', 'Updated a community forum post.'],
            'forum.destroy' => ['delete_forum_post', 'CommunityForum', 'Deleted a community forum post.'],
            'forum.toggleSave' => ['toggle_save_forum_post', 'CommunityForum', 'Bookmarked or unbookmarked a forum post.'],
            'forum.comments.store' => ['create_forum_comment', 'CommunityForum', 'Posted a comment on a forum discussion.'],
            'forum.comments.destroy' => ['delete_forum_comment', 'CommunityForum', 'Deleted a forum comment.'],
            'admin.forum.index' => ['view_forum_moderation', 'ForumModeration', 'Viewed community forum moderation queue.'],
            'admin.forum.reports.show' => ['view_forum_report', 'ForumModeration', 'Inspected a reported forum item.'],
            'admin.forum.posts.moderate' => ['moderate_forum_post', 'ForumModeration', 'Moderated a community forum post.'],
            'admin.forum.comments.moderate' => ['moderate_forum_comment', 'ForumModeration', 'Moderated a community forum comment.'],
            'admin.forum.reports.dismiss' => ['dismiss_forum_report', 'ForumModeration', 'Dismissed a community forum report.'],

            // Literacy & Wellbeing
            'articles.index', 'student.literacy' => ['view_articles', 'LiteracyArticle', 'Browsed mental health literacy articles.'],
            'articles.saved' => ['view_saved_articles', 'LiteracyArticle', 'Viewed saved literacy articles.'],
            'articles.show' => ['read_article', 'LiteracyArticle', 'Read a mental health literacy article.'],
            'articles.toggleSave' => ['toggle_save_article', 'LiteracyArticle', 'Saved or unsaved a literacy article.'],
            'admin.articles.index' => ['view_admin_articles', 'LiteracyArticle', 'Viewed article management list.'],
            'admin.articles.create' => ['view_create_article', 'LiteracyArticle', 'Opened article creation form.'],
            'admin.articles.store' => ['create_article', 'LiteracyArticle', 'Created a mental health literacy article.'],
            'admin.articles.edit' => ['view_edit_article', 'LiteracyArticle', 'Opened article edit form.'],
            'admin.articles.update' => ['update_article', 'LiteracyArticle', 'Updated a mental health literacy article.'],
            'admin.articles.destroy' => ['delete_article', 'LiteracyArticle', 'Deleted a mental health literacy article.'],
            'quiz.index', 'student.wellbeing' => ['view_wellbeing_quizzes', 'WellbeingQuiz', 'Viewed wellbeing self check-in quizzes.'],
            'quiz.history' => ['view_quiz_history', 'WellbeingQuiz', 'Viewed personal wellbeing check-in history.'],
            'quiz.result' => ['view_quiz_result', 'WellbeingQuiz', 'Viewed a wellbeing check-in result.'],
            'quiz.show' => ['start_wellbeing_quiz', 'WellbeingQuiz', 'Opened a wellbeing check-in quiz.'],
            'quiz.store' => ['submit_wellbeing_quiz', 'WellbeingQuiz', 'Submitted a wellbeing self check-in.'],
            'admin.quiz.index' => ['view_admin_quizzes', 'WellbeingQuiz', 'Viewed wellbeing quiz management list.'],
            'admin.quiz.create' => ['view_create_quiz', 'WellbeingQuiz', 'Opened wellbeing quiz creation form.'],
            'admin.quiz.store' => ['create_quiz', 'WellbeingQuiz', 'Created a wellbeing quiz.'],
            'admin.quiz.show' => ['view_admin_quiz', 'WellbeingQuiz', 'Viewed wellbeing quiz details.'],
            'admin.quiz.edit' => ['view_edit_quiz', 'WellbeingQuiz', 'Opened wellbeing quiz edit form.'],
            'admin.quiz.update' => ['update_quiz', 'WellbeingQuiz', 'Updated a wellbeing quiz.'],
            'admin.quiz.destroy' => ['delete_quiz', 'WellbeingQuiz', 'Deleted a wellbeing quiz.'],

            // Admin Dashboard, Users, Verification, Activity, Reports, Audit Logs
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

            default => [
                strtolower($method) . '_' . ($routeName !== '' ? str_replace('.', '_', $routeName) : 'page'),
                $this->inferResourceType($routeName, $path),
                ucfirst(strtolower($method)) . ' ' . ($path === '/' ? '/' : '/' . ltrim($path, '/')),
            ],
        };
    }

    protected function inferResourceType(string $routeName, string $path): string
    {
        if (str_starts_with($routeName, 'forum.') || str_starts_with($path, 'forum')) {
            return 'CommunityForum';
        }
        if (str_starts_with($routeName, 'admin.forum.')) {
            return 'ForumModeration';
        }
        if (str_contains($routeName, 'referral') || str_contains($path, 'referral')) {
            return 'Referral';
        }
        if (str_contains($routeName, 'follow-up') || str_contains($path, 'follow-up')) {
            return 'CounsellingFollowUp';
        }
        if (str_contains($routeName, 'feedback') || str_contains($path, 'feedback')) {
            return 'CounsellingFeedback';
        }
        if (str_contains($routeName, 'professional') || str_contains($path, 'professional')) {
            return 'ExternalProfessional';
        }
        if (str_contains($routeName, 'consent') || str_contains($path, 'consent')) {
            return 'InformedConsent';
        }
        if (str_contains($routeName, 'article') || str_contains($path, 'learn')) {
            return 'LiteracyArticle';
        }
        if (str_contains($routeName, 'quiz') || str_contains($path, 'wellbeing')) {
            return 'WellbeingQuiz';
        }

        return 'ApplicationPage';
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

        $paramPrefixes = [
            'counsellingRequest' => 'REQ-',
            'user' => 'USER-',
            'student' => 'STU-',
            'followUp' => 'FU-',
            'professional' => 'PROF-',
            'post' => 'POST-',
            'comment' => 'CMT-',
            'report' => 'RPT-',
            'article' => 'ART-',
            'informedConsent' => 'CONS-',
            'availability' => 'AVAIL-',
            'appointment' => 'APPT-',
            'notification' => 'NOTIF-',
            'id' => 'REQ-',
        ];

        foreach ($paramPrefixes as $param => $prefix) {
            $value = $route->parameter($param);
            if ($value === null) {
                continue;
            }

            $id = is_object($value) && isset($value->id) ? (string) $value->id : (string) $value;

            return $prefix . $id;
        }

        return null;
    }
}
