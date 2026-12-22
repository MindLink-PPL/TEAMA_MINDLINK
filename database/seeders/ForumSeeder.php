<?php

namespace Database\Seeders;

use App\Models\Forum_Category;
use App\Models\Forum_Comment;
use App\Models\Forum_Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class ForumSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Forum Categories (PBI-38)
        $categoriesData = [
            [
                'name' => 'Academic Stress',
                'slug' => 'academic-stress',
                'description' => 'Discussions on exams, assignments, deadlines, and managing study pressure.',
                'is_active' => true,
            ],
            [
                'name' => 'Anxiety & Coping',
                'slug' => 'anxiety-coping',
                'description' => 'Sharing grounding techniques, coping habits, and peer encouragement for anxiety.',
                'is_active' => true,
            ],
            [
                'name' => 'Sleep & Routine',
                'slug' => 'sleep-routine',
                'description' => 'Tips and experiences around building healthier sleep schedules and daily routines.',
                'is_active' => true,
            ],
            [
                'name' => 'Relationships & Campus Life',
                'slug' => 'relationships-campus-life',
                'description' => 'Navigating friendships, group projects, homesickness, and campus social life.',
                'is_active' => true,
            ],
            [
                'name' => 'General Support',
                'slug' => 'general-support',
                'description' => 'Open peer support space for everyday wellbeing check-ins and motivation.',
                'is_active' => true,
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $data) {
            $categories[$data['slug']] = Forum_Category::updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
        }

        // Reuse existing seeded student accounts so Sprint 1 user counts stay unchanged
        $students = User::where('role', 'student')->orderBy('id')->get();
        if ($students->isEmpty()) {
            return;
        }

        $primaryStudent = $students->first();
        $peerStudent = $students->count() > 1 ? $students->get(1) : $primaryStudent;

        // 2. Seed Forum Post 1 (WITH a comment and a nested reply)
        $postWithDiscussion = Forum_Post::firstOrCreate(
            ['title' => 'How do you stay calm during back-to-back midterm deadlines?'],
            [
                'user_id' => $primaryStudent->id,
                'category_id' => $categories['academic-stress']->id,
                'content' => 'This week I have three lab reports and two exams stacked within four days. Whenever I look at my to-do list, I freeze up and end up procrastinating. How do you break down heavy weeks without burning out?',
                'is_anonymous' => false,
                'status' => Forum_Post::STATUS_PUBLISHED,
            ]
        );

        // Top-level comment on Post 1
        $topLevelComment = Forum_Comment::firstOrCreate(
            [
                'post_id' => $postWithDiscussion->id,
                'parent_id' => null,
                'content' => 'What helped me last semester was picking just two 25-minute focus blocks per subject and hiding the rest of my task list until those were done. Starting small stops that overwhelmed feeling.',
            ],
            [
                'user_id' => $peerStudent->id,
                'is_anonymous' => false,
                'status' => Forum_Comment::STATUS_PUBLISHED,
            ]
        );

        // Nested reply to the top-level comment on Post 1
        Forum_Comment::firstOrCreate(
            [
                'post_id' => $postWithDiscussion->id,
                'parent_id' => $topLevelComment->id,
                'content' => 'That actually makes a lot of sense—looking at the full list all at once is what stresses me out most. Going to try two short focus blocks tonight, thank you!',
            ],
            [
                'user_id' => $primaryStudent->id,
                'is_anonymous' => false,
                'status' => Forum_Comment::STATUS_PUBLISHED,
            ]
        );

        // 3. Seed Forum Post 2 (NO comments yet, posted anonymously)
        Forum_Post::firstOrCreate(
            ['title' => 'Struggling to fix my sleep schedule before morning lectures'],
            [
                'user_id' => $peerStudent->id,
                'category_id' => $categories['sleep-routine']->id,
                'content' => 'I have been staying up past 2 AM finishing group project tasks and then feeling exhausted during 8 AM classes. Has anyone managed to reset their sleep cycle in under a week?',
                'is_anonymous' => true,
                'status' => Forum_Post::STATUS_PUBLISHED,
            ]
        );
    }
}