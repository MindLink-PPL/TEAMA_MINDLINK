<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class ImportMentalHealthArticles extends Command
{
    protected $signature = 'articles:import {keyword=mental health}';
    protected $description = 'Import published mental health articles from the MyHealthfinder API v4';

    public function handle(): int
    {
        $keyword = $this->argument('keyword');$response = Http::timeout(10)->get('https://odphp.health.gov/myhealthfinder/api/v4/topicsearch.json', [
            'keyword' => $keyword,
        ]);

        if ($response->failed()) {$this->error('Could not reach the MyHealthfinder API v4.');
            return self::FAILURE;
        }

        $resources =$response->json('Result.Resources.Resource', []);
        $category = ArticleCategory::firstOrCreate(['category_name' => ucfirst($keyword)]);

        foreach ($resources as$item) {
            $title =$item['Title'] ?? null;
            if (!$title) {
                continue;
            }

            $sections = collect($item['Sections']['section'] ?? [])
                ->pluck('Content')
                ->filter()
                ->implode("\n\n");

            Article::firstOrCreate(
                ['title' => $title],
                [
                    'category_id' => $category->id,
                    'content' => strip_tags($sections ?: 'Read the full guide at the source link.'),
                    'source' => $item['AccessibleVersion'] ?? 'MyHealthfinder (HHS)',
                    'status' => 'published',
                    'published_at' => now(),
                ]
            );
        }

        $this->info('Imported ' . count($resources) . ' articles for "' . $keyword . '".');
        return self::SUCCESS;
    }
}
