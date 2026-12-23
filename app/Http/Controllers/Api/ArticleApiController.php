<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Http\Request;

class ArticleApiController extends Controller
{
    public function index(Request $request)
    {
        $query = Article::with('category')->where('status', 'published');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        if ($topic = $request->query('topic')) {
            $query->whereHas('category', function ($q) use ($topic) {
                $q->where('category_name', $topic);
            });
        }

        return response()->json([
            'topics' => ArticleCategory::orderBy('category_name')->pluck('category_name'),
            'articles' => $query->latest('published_at')->get()->map(fn ($article) => [
                'id' => $article->id,
                'title' => $article->title,
                'topic' => $article->category?->category_name,
                'content' => $article->content,
                'source' => $article->source,
                'published_at' => $article->published_at,
            ]),
        ]);
    }
}
