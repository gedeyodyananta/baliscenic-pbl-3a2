<?php

namespace App\Http\Controllers;

use App\Models\Article;

class InformationController extends Controller
{
    public function index()
    {
        $importantArticles = Article::published()
            ->where('is_important', true)
            ->latest('published_at')
            ->get();
        $articles = Article::published()
            ->where('is_important', false)
            ->latest('published_at')
            ->paginate(12);

        return view('information.index', compact('importantArticles', 'articles'));
    }

    public function show(string $slug)
    {
        $article = Article::published()->where('slug', $slug)->firstOrFail();

        return view('information.show', compact('article'));
    }
}
