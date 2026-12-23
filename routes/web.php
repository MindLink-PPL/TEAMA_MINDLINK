<?php

use App\Http\Controllers\Admin\AdminActivityController;
use App\Http\Controllers\Admin\AdminArticleController;
use App\Http\Controllers\Admin\AdminAuditLogController;
use App\Http\Controllers\Admin\AdminForumModerationController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\CounsellorVerificationController;
use App\Http\Controllers\Admin\RoleManagementController;
use App\Http\Controllers\AdminQuestionnaireController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CounsellingController;
use App\Http\Controllers\Counsellor\CounsellorPortalController;
use App\Http\Controllers\Counsellor\CounsellorFollowUpController;
use App\Http\Controllers\CounsellorController;
use App\Http\Controllers\ForumCommentController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\InformedConsentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionnaireController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\StudentFeedbackController;
use App\Http\Controllers\Api\ArticleApiController;
use App\Http\Controllers\Counsellor\ReferralController as CounsellorReferralController;
use App\Http\Controllers\Student\ReferralController as StudentReferralController;
use App\Http\Controllers\Admin\ExternalProfessionalController;
use Illuminate\Support\Facades\Route;

// Landing Page
Route::get('/', function () {
    return view('welcome');
});

// Student Wellbeing Self Check-in CRUD Routes (PBI #15, #16, #17)
Route::middleware(['auth', 'role:student'])->prefix('wellbeing')->name('quiz.')->group(function () {
    Route::get('/', [QuestionnaireController::class, 'index'])->name('index');
    Route::get('/history', [QuestionnaireController::class, 'history'])->name('history');
    Route::get('/results/{id}', [QuestionnaireController::class, 'result'])->name('result');
    Route::get('/{id}', [QuestionnaireController::class, 'show'])->name('show');
    Route::post('/{id}/submit', [QuestionnaireController::class, 'store'])->name('store');
});

// Admin Wellbeing Questionnaire CRUD Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin/wellbeing')->name('admin.quiz.')->group(function () {
    Route::get('/', [AdminQuestionnaireController::class, 'index'])->name('index');
    Route::get('/create', [AdminQuestionnaireController::class, 'create'])->name('create');
    Route::post('/', [AdminQuestionnaireController::class, 'store'])->name('store');
    Route::get('/{id}', [AdminQuestionnaireController::class, 'show'])->name('show');
    Route::get('/{id}/edit', [AdminQuestionnaireController::class, 'edit'])->name('edit');
    Route::put('/{id}', [AdminQuestionnaireController::class, 'update'])->name('update');
    Route::delete('/{id}', [AdminQuestionnaireController::class, 'destroy'])->name('destroy');
});

// Mental Health Literacy (Article Reader - PBI #21, #22, #23)
Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/learn', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('/learn/saved', [ArticleController::class, 'saved'])->name('articles.saved');
    Route::get('/learn/{article}', [ArticleController::class, 'show'])->name('articles.show');
    Route::post('/learn/{article}/save', [ArticleController::class, 'toggleSave'])->name('articles.toggleSave');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('articles', AdminArticleController::class)->except(['show']);
});

// Counsellor Registration (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/counsellor/register', [AuthController::class, 'showCounsellorRegister'])
        ->name('counsellor.register');
    Route::post('/counsellor/register', [AuthController::class, 'registerCounsellor'])
        ->name('counsellor.register.submit');
});

// Counselling Request Wizard (Consent + Schedule unified) & Counsellor Review Dashboard
Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/counselling', [CounsellingController::class, 'create'])->name('counselling.index');
    Route::get('/counselling/request', [CounsellingController::class, 'create'])->name('counselling.request');
    Route::post('/counselling/request', [CounsellingController::class, 'store'])->middleware('audit.access')->name('counselling.store');
    Route::delete('/counselling/{counsellingRequest}', [CounsellingController::class, 'cancel'])->middleware('audit.access')->name('counselling.cancel');

    // Informed Consent Management - Student (PBI #6)
    Route::get('/informed-consent', [InformedConsentController::class, 'show'])->name('consent.show');
    Route::post('/informed-consent', [InformedConsentController::class, 'store'])->name('consent.store');
    Route::post('/counselling/request/consent', [InformedConsentController::class, 'store'])->name('counselling.request.consent.store');
    Route::patch('/informed-consent/withdraw', [InformedConsentController::class, 'withdraw'])->name('consent.withdraw');
});

Route::middleware(['auth', 'role:counsellor', 'counsellor.verified'])->group(function () {
    Route::get('/counsellor/dashboard', [CounsellorController::class, 'index'])->middleware('audit.access')->name('counsellor.dashboard');
    Route::patch('/counsellor/requests/{id}/status', [CounsellorController::class, 'updateStatus'])->middleware('audit.access')->name('counsellor.updateStatus');
});

// Informed Consent Management - Admin (PBI #7)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/consents', [InformedConsentController::class, 'index'])->middleware('audit.access')->name('admin.consents.index');
    Route::patch('/admin/consents/{informedConsent}', [InformedConsentController::class, 'update'])->middleware('audit.access')->name('admin.consents.update');
    Route::patch('/admin/consents/{informedConsent}/revoke', [InformedConsentController::class, 'revoke'])->middleware('audit.access')->name('admin.consents.revoke');
});

// Role-Based Portal Dashboard (PG-01 Student, PG-05 Counsellor, PG-06 Admin)
Route::get('/dashboard', [CounsellorPortalController::class, 'dashboard'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Administrator Role Management & Counsellor Verification Routes (Protected by role:admin)
Route::middleware(['auth', 'audit.access', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [RoleManagementController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/role', [RoleManagementController::class, 'updateRole'])->name('users.update-role');

    Route::get('/dashboard', [CounsellorVerificationController::class, 'index'])->name('dashboard');
    Route::get('/activity', [AdminActivityController::class, 'index'])->name('activity.index');
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/pdf', [AdminReportController::class, 'exportPdf'])->name('reports.pdf');
    Route::get('/reports/export/csv', [AdminReportController::class, 'exportCsv'])->name('reports.csv');
    Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/audit-logs/export/csv', [AdminAuditLogController::class, 'exportCsv'])->name('audit-logs.csv');
    Route::get('/counsellors', [CounsellorVerificationController::class, 'index'])->name('counsellors.index');
    Route::get('/counsellors/{user}/certificate', [CounsellorVerificationController::class, 'certificate'])->name('counsellors.certificate');
    Route::post('/counsellors/{user}/approve', [CounsellorVerificationController::class, 'approve'])->name('counsellors.approve');
    Route::post('/counsellors/{user}/reject', [CounsellorVerificationController::class, 'reject'])->name('counsellors.reject');
});

// Counsellor Verification Status (Auth)
Route::get('/counsellor/verification', [AuthController::class, 'counsellorVerificationStatus'])
    ->middleware(['auth', 'role:counsellor'])
    ->name('counsellor.verification');

// Counsellor Portal Routes (Protected by role:counsellor & verified status)
Route::middleware(['auth', 'audit.access', 'role:counsellor', 'counsellor.verified'])->prefix('counsellor')->name('counsellor.')->group(function () {
    Route::get('/workspace', [CounsellorPortalController::class, 'workspace'])->name('workspace');
    Route::get('/requests', [CounsellorPortalController::class, 'requests'])->name('requests');
    Route::patch('/requests/{counsellingRequest}', [CounsellorPortalController::class, 'updateRequest'])->name('requests.update');
    Route::post('/notes', [CounsellorPortalController::class, 'storeSessionNote'])->name('notes.store');
    Route::get('/schedule', [CounsellorPortalController::class, 'schedule'])->name('schedule');
    Route::get('/records', [CounsellorPortalController::class, 'records'])->name('records');
    // Counsellor Follow-Up & Wellbeing Monitoring (FR-11 / PBI #28)
    Route::get('/follow-ups', [CounsellorFollowUpController::class, 'index'])->name('follow-ups.index');
    Route::get('/follow-ups/create', [CounsellorFollowUpController::class, 'create'])->name('follow-ups.create');
    Route::post('/follow-ups', [CounsellorFollowUpController::class, 'store'])->name('follow-ups.store');
    Route::get('/follow-ups/{followUp}/edit', [CounsellorFollowUpController::class, 'edit'])->name('follow-ups.edit');
    Route::put('/follow-ups/{followUp}', [CounsellorFollowUpController::class, 'update'])->name('follow-ups.update');
    Route::delete('/follow-ups/{followUp}', [CounsellorFollowUpController::class, 'destroy'])->name('follow-ups.destroy');
    // Counsellor Feedback & Recommendations (FR-11 / PBI #29)
    Route::get('/follow-ups/{followUp}/feedback', [CounsellorFollowUpController::class, 'editFeedback'])->name('follow-ups.feedback.edit');
    Route::put('/follow-ups/{followUp}/feedback', [CounsellorFollowUpController::class, 'updateFeedback'])->name('follow-ups.feedback.update');
    Route::post('/availability', [AppointmentController::class, 'storeAvailability'])->name('availability.store');
    Route::delete('/availability/{availability}', [AppointmentController::class, 'destroyAvailability'])->name('availability.destroy');
    // Counsellor Referral Creation (FR-15 / PBI #39)
    Route::get('/referrals', [CounsellorReferralController::class, 'index'])->name('referrals.index');
    Route::get('/students/{student}/referrals', [CounsellorReferralController::class, 'create'])->name('referrals.create');
    Route::post('/students/{student}/referrals', [CounsellorReferralController::class, 'store'])->name('referrals.store');
});

// Student Role-Protected Routes (Protected by role:student)
Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/appointments', [AppointmentController::class, 'page'])->name('appointments');
    Route::get('/literacy', [ArticleController::class, 'index'])->name('literacy');
    Route::get('/wellbeing', [QuestionnaireController::class, 'index'])->name('wellbeing');
    Route::get('/counselling', [CounsellingController::class, 'create'])->name('counselling');
    // Student Post-Counselling Feedback & Guidance (FR-11 / PBI #27)
    Route::get('/feedback', [StudentFeedbackController::class, 'index'])->name('feedback.index');
    Route::get('/feedback/{followUp}', [StudentFeedbackController::class, 'show'])->name('feedback.show');
    Route::patch('/feedback/{followUp}/review', [StudentFeedbackController::class, 'markReviewed'])->name('feedback.review');
    // Student Referral View (FR-15 / PBI #40)
    Route::get('/referrals', [StudentReferralController::class, 'index'])->name('referrals.index');
});

// Student Appointment Scheduling APIs
Route::middleware(['auth', 'role:student'])
    ->prefix('api')
    ->group(function () {
        Route::get('/counsellors', [AppointmentController::class, 'counsellors']);
        Route::get('/slots', [AppointmentController::class, 'slots']);
        Route::get('/appointments', [AppointmentController::class, 'mine']);
        Route::post('/appointments', [AppointmentController::class, 'store']);
        Route::put('/appointments/{appointment}', [AppointmentController::class, 'update']);
        Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy']);
    });

// Mental Health Articles API (PBI #45)
Route::prefix('api')->group(function () {
    Route::get('/articles', [ArticleApiController::class, 'index'])->name('api.articles.index');
});

// User Profile Routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// In-app Notifications
Route::middleware('auth')->group(function () {
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');
});

// =========================================================================
// SPRINT 2 — FR-14: Community Forum (Student-only: PBI-36, PBI-38, Report)
// =========================================================================
Route::middleware(['auth', 'role:student'])->prefix('forum')->name('forum.')->group(function () {
    Route::get('/', [ForumController::class, 'index'])->name('index');
    Route::get('/create', [ForumController::class, 'create'])->name('create');
    Route::get('/my-posts', [ForumController::class, 'myPosts'])->name('my-posts');
    Route::get('/saved', [ForumController::class, 'saved'])->name('saved');
    Route::get('/report', [ForumController::class, 'showReportForm'])->name('report.create');

    Route::post('/', [ForumController::class, 'store'])->name('store');
    Route::post('/reports', [ForumController::class, 'report'])->name('report');

    Route::get('/{post}', [ForumController::class, 'show'])->name('show');
    Route::get('/{post}/edit', [ForumController::class, 'edit'])->name('edit');
    Route::put('/{post}', [ForumController::class, 'update'])->name('update');
    Route::delete('/{post}', [ForumController::class, 'destroy'])->name('destroy');
    Route::post('/{post}/save', [ForumController::class, 'toggleSave'])->name('toggleSave');

    Route::post('/{post}/comments', [ForumCommentController::class, 'store'])->name('comments.store');
    Route::delete('/comments/{comment}', [ForumCommentController::class, 'destroy'])->name('comments.destroy');
});

// =========================================================================
// SPRINT 2 — FR-14: Community Forum Moderation (Admin-only: PBI-37)
// =========================================================================
Route::middleware(['auth', 'role:admin'])->prefix('admin/forum')->name('admin.forum.')->group(function () {
    Route::get('/', [AdminForumModerationController::class, 'index'])->name('index');
    Route::get('/reports/{report}', [AdminForumModerationController::class, 'showReport'])->name('reports.show');
    Route::patch('/posts/{post}/moderate', [AdminForumModerationController::class, 'moderatePost'])->name('posts.moderate');
    Route::patch('/comments/{comment}/moderate', [AdminForumModerationController::class, 'moderateComment'])->name('comments.moderate');
    Route::patch('/reports/{report}/dismiss', [AdminForumModerationController::class, 'dismissReport'])->name('reports.dismiss');
});

// External Professional Directory (FR-15 / PBI #41)
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/professionals', [ExternalProfessionalController::class, 'index'])->name('professionals.index');
    Route::post('/professionals', [ExternalProfessionalController::class, 'store'])->name('professionals.store');
    Route::put('/professionals/{professional}', [ExternalProfessionalController::class, 'update'])->name('professionals.update');
});

require __DIR__.'/auth.php';
