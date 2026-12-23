<?php

namespace Tests\Browser;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi23AdminArticleTest extends DuskTestCase
{
    public function test_tc_mental_health_001_admin_can_draft_and_publish_article(): void
    {
        $admin = User::whereHas('role', fn($q) => $q->where('slug', 'admin'))->firstOrFail();
        $category = ArticleCategory::firstOrCreate(['category_name' => 'Stress']);

        $this->browse(function (Browser $browser) use ($admin, $category) {
            $browser->loginAs($admin)
                ->visit('/admin/articles')
                ->click('@add-article-btn')
                ->type('title', 'Managing Exam Stress')
                ->select('category_id', (string) $category->id)
                ->type('content', 'Practical steps to stay calm during exams.')
                ->click('@save-draft-btn')
                ->assertSee('Article saved as draft.');

            $article = Article::where('title', 'Managing Exam Stress')->firstOrFail();

            $browser->click('@publish-existing-' . $article->id)
                ->assertSee('Article status changed to published.')
                ->assertSee('Published');
        });
    }

    public function test_tc_mental_health_002_validation_when_title_empty(): void
    {
        $admin = User::whereHas('role', fn($q) => $q->where('slug', 'admin'))->firstOrFail();
        $category = ArticleCategory::firstOrCreate(['category_name' => 'Sleep']);

        $this->browse(function (Browser $browser) use ($admin, $category) {
            $browser->loginAs($admin)
                ->visit('/admin/articles')
                ->click('@add-article-btn')
                ->select('category_id', (string) $category->id)
                ->type('content', 'Sleep hygiene basics.')
                ->click('@publish-article-btn')
                ->assertSee('The article title is required.');
        });
    }
}
