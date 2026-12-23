<?php

namespace Tests\Browser;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi45LearnApiTest extends DuskTestCase
{
    public function test_tc_mental_health_003_student_retrieves_and_filters_articles_via_api(): void
    {
        $student = User::whereHas('role', fn($q) => $q->where('slug', 'student'))->firstOrFail();
        $category = ArticleCategory::firstOrCreate(['category_name' => 'Sleep']);

        Article::firstOrCreate(
            ['title' => 'Better Sleep Habits'],
            [
                'category_id' => $category->id,
                'content' => 'Keep a consistent bedtime.',
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        $this->browse(function (Browser $browser) use ($student) {
            $browser->loginAs($student)
                ->visit('/articles')
                ->waitForText('Better Sleep Habits')
                ->type('@article-search-input', 'Sleep')
                ->click('@article-search-btn')
                ->waitForText('Better Sleep Habits')
                ->select('@article-topic-select', 'Sleep')
                ->waitForText('Better Sleep Habits');
        });
    }

    public function test_tc_mental_health_004_no_matching_articles_message(): void
    {
        $student = User::whereHas('role', fn($q) => $q->where('slug', 'student'))->firstOrFail();

        $this->browse(function (Browser $browser) use ($student) {
            $browser->loginAs($student)
                ->visit('/articles')
                ->type('@article-search-input', 'xyznonexistentkeyword999')
                ->click('@article-search-btn')
                ->waitForText('No articles are available');
        });
    }
}
