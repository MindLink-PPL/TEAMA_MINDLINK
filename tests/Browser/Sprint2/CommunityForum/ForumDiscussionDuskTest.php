<?php

namespace Tests\Browser\Sprint2\CommunityForum;

use App\Models\Forum_Category;
use App\Models\Forum_Comment;
use App\Models\Forum_Post;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ForumDiscussionDuskTest extends DuskTestCase
{
    /**
     * PBI #36 — TC.Forum.001 (Positive):
     * Student creates an anonymous discussion post, adds a comment and nested reply, and bookmarks it.
     */
    public function test_tc_forum_001_student_creates_anonymous_post_comments_replies_and_saves_discussion(): void
    {
        $student = User::where('email', 'student@gmail.com')->firstOrFail();
        $category = Forum_Category::where('slug', 'academic-stress')->firstOrFail();

        $uniqueTitle = 'Dusk PBI36 Positive Discussion ' . time();
        $postContent = 'Sharing a calm study routine before finals so everyone can stay balanced and focused.';
        $commentContent = 'Dusk top-level supportive comment confirming PBI-36 commenting works properly.';
        $replyContent = 'Dusk nested reply confirming two-level peer discussion works properly.';

        $createdPost = null;

        try {
            $this->browse(function (Browser $browser) use (
                $student,
                $category,
                $uniqueTitle,
                $postContent,
                $commentContent,
                $replyContent,
                &$createdPost
            ) {
                $browser->loginAs($student)
                    ->visit('/forum')
                    ->assertPathIs('/forum')
                    ->assertSee('Community Forum')
                    ->click('@create-forum-btn')
                    ->assertPathIs('/forum/create')
                    ->assertSee('Community Forum: Creating New Forum')
                    ->select('category_id', (string) $category->id)
                    ->type('title', $uniqueTitle)
                    ->type('content', $postContent)
                    ->check('is_anonymous')
                    ->click('@submit-forum-btn')
                    ->assertSee('Your discussion post has been published to the community forum.')
                    ->assertSee($uniqueTitle)
                    ->assertSee('Anonymous Student');

                $createdPost = Forum_Post::where('title', $uniqueTitle)->latest('id')->firstOrFail();

                // Post a top-level comment
                $browser->type('#commentContentInput', $commentContent)
                    ->click('@submit-comment-btn')
                    ->assertSee('Your comment has been posted.')
                    ->assertSee($commentContent);

                $topComment = Forum_Comment::where('post_id', $createdPost->id)
                    ->whereNull('parent_id')
                    ->latest('id')
                    ->firstOrFail();

                // Post a nested reply (level 2)
                $browser->click("@reply-comment-{$topComment->id}")
                    ->waitForText('Replying to')
                    ->type('#commentContentInput', $replyContent)
                    ->click('@submit-comment-btn')
                    ->assertSee('Your reply has been posted.')
                    ->assertSee($replyContent);

                // Bookmark (Save) the discussion and verify in Saved Forums
                $browser->click('@toggle-save-forum-btn')
                    ->assertSee('Discussion saved to your bookmarks.')
                    ->assertSee('Saved')
                    ->visit('/forum/saved')
                    ->assertPathIs('/forum/saved')
                    ->assertSee($uniqueTitle);
            });

            $this->assertNotNull($createdPost);

            $this->assertDatabaseHas('forum_posts', [
                'id' => $createdPost->id,
                'user_id' => $student->id,
                'category_id' => $category->id,
                'title' => $uniqueTitle,
                'is_anonymous' => 1,
                'status' => Forum_Post::STATUS_PUBLISHED,
            ]);

            $topComment = Forum_Comment::where('post_id', $createdPost->id)
                ->whereNull('parent_id')
                ->firstOrFail();

            $this->assertDatabaseHas('forum_comments', [
                'post_id' => $createdPost->id,
                'parent_id' => $topComment->id,
                'content' => $replyContent,
            ]);

            $this->assertDatabaseHas('forum_saved_posts', [
                'user_id' => $student->id,
                'post_id' => $createdPost->id,
            ]);
        } finally {
            Forum_Post::where('title', $uniqueTitle)->delete();
        }
    }

    /**
     * PBI #36 — TC.Forum.002 (Negative):
     * Student attempts to publish a discussion containing offensive/profane language and is blocked.
     */
    public function test_tc_forum_002_student_cannot_publish_post_with_offensive_language(): void
    {
        $student = User::where('email', 'student@gmail.com')->firstOrFail();
        $category = Forum_Category::where('slug', 'academic-stress')->firstOrFail();

        $offensiveTitle = 'Dusk offensive idiot title ' . time();
        $offensiveContent = 'This assignment schedule is really bodoh and completely frustrating today.';

        try {
            $this->browse(function (Browser $browser) use ($student, $category, $offensiveTitle, $offensiveContent) {
                $browser->loginAs($student)
                    ->visit('/forum/create')
                    ->assertPathIs('/forum/create')
                    ->assertSee('Community Forum: Creating New Forum')
                    ->select('category_id', (string) $category->id)
                    ->type('title', $offensiveTitle)
                    ->type('content', $offensiveContent)
                    ->click('@submit-forum-btn')
                    ->assertPathIs('/forum/create')
                    ->assertSee('Please fix the following before publishing:')
                    ->assertSee('contains offensive or inappropriate language');
            });

            $this->assertDatabaseMissing('forum_posts', [
                'title' => $offensiveTitle,
            ]);
        } finally {
            Forum_Post::where('title', $offensiveTitle)->delete();
        }
    }
}