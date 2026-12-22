<?php

namespace Tests\Browser\Sprint2\CommunityForum;

use App\Models\Forum_Category;
use App\Models\Forum_Post;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ForumCategoryFilterDuskTest extends DuskTestCase
{
    /**
     * PBI #38 — TC.Forum.005 (Positive):
     * Student filters community forum discussions by category pill and searches by keyword.
     */
    public function test_tc_forum_005_student_filters_discussions_by_category_and_keyword(): void
    {
        $student = User::where('email', 'student@gmail.com')->firstOrFail();
        $academicCategory = Forum_Category::where('slug', 'academic-stress')->firstOrFail();
        $sleepCategory = Forum_Category::where('slug', 'sleep-routine')->firstOrFail();

        $stamp = (string) time();
        $academicTitle = "Dusk PBI38 Academic Study Guide {$stamp}";
        $sleepTitle = "Dusk PBI38 Sleep Cycle Reset {$stamp}";

        $academicPost = Forum_Post::create([
            'user_id' => $student->id,
            'category_id' => $academicCategory->id,
            'title' => $academicTitle,
            'content' => 'Structured study guide for managing exam stress and weekly deadlines.',
            'is_anonymous' => false,
            'status' => Forum_Post::STATUS_PUBLISHED,
            'hidden_by_admin' => false,
        ]);

        $sleepPost = Forum_Post::create([
            'user_id' => $student->id,
            'category_id' => $sleepCategory->id,
            'title' => $sleepTitle,
            'content' => 'Tips to reset sleep habits before early morning campus lectures.',
            'is_anonymous' => false,
            'status' => Forum_Post::STATUS_PUBLISHED,
            'hidden_by_admin' => false,
        ]);

        try {
            $this->browse(function (Browser $browser) use ($student, $academicTitle, $sleepTitle, $stamp) {
                $browser->loginAs($student)
                    ->visit('/forum')
                    ->assertPathIs('/forum')
                    ->assertSee('All Categories')
                    ->assertSee('Academic Stress')
                    ->assertSee('Sleep & Routine')
                    ->assertSee($academicTitle)
                    ->assertSee($sleepTitle)
                    ->clickLink('Academic Stress')
                    ->assertSee($academicTitle)
                    ->assertDontSee($sleepTitle)
                    ->type('input[name="search"]', "Study Guide {$stamp}")
                    ->press('Search')
                    ->assertSee($academicTitle)
                    ->assertDontSee($sleepTitle);
            });
        } finally {
            $academicPost->delete();
            $sleepPost->delete();
        }
    }

    /**
     * PBI #38 — TC.Forum.006 (Negative):
     * Student searches with an unmatched keyword or visits an invalid category slug and sees a clean empty state.
     */
    public function test_tc_forum_006_unmatched_search_and_invalid_category_display_empty_state(): void
    {
        $student = User::where('email', 'student@gmail.com')->firstOrFail();

        $this->browse(function (Browser $browser) use ($student) {
            $browser->loginAs($student)
                ->visit('/forum')
                ->assertPathIs('/forum')
                ->type('input[name="search"]', 'xyznonexistentforumtopic999')
                ->press('Search')
                ->assertSee('No discussions found')
                ->assertSee('Try adjusting your category filter or search term')
                ->assertSee('Clear filters')
                ->clickLink('Clear filters')
                ->assertSee('How do you stay calm during back-to-back midterm deadlines?')
                ->visit('/forum?category=non-existent-category-slug')
                ->assertSee('No discussions found');
        });
    }
}