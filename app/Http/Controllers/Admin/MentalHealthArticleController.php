<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MentalHealthArticleController extends Controller
{
    public function index()
    {
        $articles = Article::with('category')->latest()->get();
        $categories = ArticleCategory::orderBy('category_name')->get();

        return view('admin.articles.index', compact('articles', 'categories'));
    }

    public function store(Request $request)
    {
        $action = $request->input('action', 'draft');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:article_categories,id'],
            'content' => ['required', 'string'],
            'source' => ['nullable', 'string', 'max:255'],
        ], [
            'title.required' => 'The article title is required.',
        ]);

        $status = $action === 'publish' ? 'published' : 'draft';

        Article::create([
            'title' => $validated['title'],
            'category_id' => $validated['category_id'],
            'content' => $validated['content'],
            'source' => $validated['source'] ?? null,
            'status' => $status,
            'author_id' => Auth::id(),
            'published_at' => $status === 'published' ? now() : null,
        ]);

        return redirect()->route('admin.articles.index')
            ->with('success', $status === 'published' ? 'Article published successfully.' : 'Article saved as draft.');
    }

    public function publish(Article $article)
    {
        $article->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        return redirect()->route('admin.articles.index')
            ->with('success', 'Article status changed to published.');
    }
}
