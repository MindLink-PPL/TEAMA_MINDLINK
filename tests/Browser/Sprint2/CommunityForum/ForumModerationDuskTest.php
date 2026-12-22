<?php

namespace Tests\Browser\Sprint2\CommunityForum;

use App\Models\Forum_Category;
use App\Models\Forum_Moderation_Log;
use App\Models\Forum_Post;
use App\Models\Forum_Report;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ForumModerationDuskTest extends DuskTestCase
{
    /**
     * PBI #37 — TC.Forum.003 (Positive):
     * Student reports another student's anonymous post, Admin hides it with a documented reason,
     * audit log records the action, and the author sees "Hidden by Admin" (Locked) in Your Forum Library.
     */
    public function test_tc_forum_003_student_reports_post_and_admin_hides_it_with_audit_log(): void
    {
        $reporter = User::where('email', 'student@gmail.com')->firstOrFail();
        $author = User::where('email', 'student@mindlink.com')->firstOrFail();
        $admin = User::where('email', 'admin@gmail.com')->firstOrFail();
        $category = Forum_Category::where('slug', 'general-support')->firstOrFail();

        $post = Forum_Post::create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => 'Dusk PBI37 Reported Discussion ' . time(),
            'content' => 'Temporary discussion created to verify reporting and admin hide moderation workflow.',
            'is_anonymous' => true,
            'status' => Forum_Post::STATUS_PUBLISHED,
            'hidden_by_admin' => false,
        ]);

        $reportReason = 'This discussion violates MindLink community guidelines and requires administrator moderation.';
        $adminReason = 'Hidden by admin during Dusk verification due to policy violation.';
        $createdReport = null;

        try {
            $this->browse(function (Browser $browser) use (
                $reporter,
                $author,
                $admin,
                $post,
                $reportReason,
                $adminReason,
                &$createdReport
            ) {
                // 1. Reporter opens the anonymous discussion and submits a report
                $browser->loginAs($reporter)
                    ->visit("/forum/{$post->id}")
                    ->assertPathIs("/forum/{$post->id}")
                    ->assertSee($post->title)
                    ->assertSee('Anonymous Student')
                    ->click('@report-this-forum-btn')
                    ->assertPathIs('/forum/report')
                    ->assertSee('Reporting an Inappropriate Forum')
                    ->assertSee('Anonymous Student')
                    ->type('#reason', $reportReason)
                    ->click('@submit-report-btn')
                    ->assertPathIs("/forum/{$post->id}")
                    ->assertSee('Thank you. Your report has been submitted to the administrators for review.');

                $createdReport = Forum_Report::where('post_id', $post->id)
                    ->where('reporter_id', $reporter->id)
                    ->latest('id')
                    ->firstOrFail();

                // 2. Admin inspects report detail (sees real author identity) and clicks Hide with a reason
                $browser->loginAs($admin)
                    ->visit('/admin/forum')
                    ->assertPathIs('/admin/forum')
                    ->assertSee('Community Forum: Forum Moderation Management')
                    ->assertSee("#{$createdReport->id}")
                    ->click("@view-report-{$createdReport->id}")
                    ->assertPathIs("/admin/forum/reports/{$createdReport->id}")
                    ->assertSee('Reported Inappropriate Forum')
                    ->assertSee($author->name)
                    ->type('#adminModerationReason', $adminReason)
                    ->click('@admin-action-hide')
                    ->assertSee('hidden by admin and logged.')
                    ->assertSee('Hidden by Admin')
                    ->visit('/admin/forum?tab=logs')
                    ->assertSee($adminReason);

                // 3. Author checks Your Forum Library and sees Hidden by Admin + Locked
                $browser->loginAs($author)
                    ->visit('/forum/my-posts')
                    ->assertPathIs('/forum/my-posts')
                    ->assertSee($post->title)
                    ->assertSee('Hidden by Admin')
                    ->assertSee('Locked');
            });

            $this->assertNotNull($createdReport);

            $this->assertDatabaseHas('forum_posts', [
                'id' => $post->id,
                'status' => Forum_Post::STATUS_HIDDEN,
                'hidden_by_admin' => 1,
            ]);

            $this->assertDatabaseHas('forum_reports', [
                'id' => $createdReport->id,
                'status' => Forum_Report::STATUS_REVIEWED,
            ]);

            $this->assertDatabaseHas('forum_moderation_logs', [
                'admin_id' => $admin->id,
                'post_id' => $post->id,
                'action' => Forum_Moderation_Log::ACTION_HIDDEN,
                'reason' => $adminReason,
            ]);
        } finally {
            $post->delete();
        }
    }

    /**
     * PBI #37 — TC.Forum.004 (Negative):
     * Non-admin student is forbidden (403) from accessing /admin/forum, and Admin cannot submit
     * a moderation action with a blank/whitespace-only reason.
     */
    public function test_tc_forum_004_student_is_forbidden_and_admin_moderation_rejects_blank_reason(): void
    {
        $student = User::where('email', 'student@gmail.com')->firstOrFail();
        $author = User::where('email', 'student@mindlink.com')->firstOrFail();
        $admin = User::where('email', 'admin@gmail.com')->firstOrFail();
        $category = Forum_Category::where('slug', 'general-support')->firstOrFail();

        $post = Forum_Post::create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => 'Dusk PBI37 Negative Moderation Check ' . time(),
            'content' => 'Temporary discussion used to verify RBAC protection and mandatory moderation reasons.',
            'is_anonymous' => false,
            'status' => Forum_Post::STATUS_PUBLISHED,
            'hidden_by_admin' => false,
        ]);

        $report = Forum_Report::create([
            'reporter_id' => $student->id,
            'post_id' => $post->id,
            'comment_id' => null,
            'reason' => 'Dusk negative check report waiting for valid administrator moderation reason.',
            'status' => Forum_Report::STATUS_PENDING,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($student, $admin, $report) {
                // 1. Non-admin Student is blocked with 403 Forbidden
                $browser->loginAs($student)
                    ->visit('/admin/forum')
                    ->assertSee('403');

                // 2. Admin submits whitespace-only reason (passes HTML5 minlength=5, caught by Laravel validation)
                $browser->loginAs($admin)
                    ->visit("/admin/forum/reports/{$report->id}")
                    ->assertPathIs("/admin/forum/reports/{$report->id}")
                    ->assertSee('Reported Inappropriate Forum')
                    ->type('#adminModerationReason', '     ')
                    ->click('@admin-action-hide')
                    ->assertPathIs("/admin/forum/reports/{$report->id}")
                    ->assertSee('Please fix the following before applying moderation:')
                    ->assertSee('The reason field is required.');
            });

            $this->assertDatabaseHas('forum_posts', [
                'id' => $post->id,
                'status' => Forum_Post::STATUS_PUBLISHED,
                'hidden_by_admin' => 0,
            ]);

            $this->assertDatabaseHas('forum_reports', [
                'id' => $report->id,
                'status' => Forum_Report::STATUS_PENDING,
            ]);

            $this->assertSame(0, Forum_Moderation_Log::where('post_id', $post->id)->count());
        } finally {
            $post->delete();
        }
    }
}