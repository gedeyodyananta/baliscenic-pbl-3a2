<?php

namespace App\Http\Controllers;

use App\Models\Article;

class InformationController extends Controller
{
    public function index()
    {
        $articles = Article::published()->latest('published_at')->paginate(12);

        return view('information.index', compact('articles'));
    }

    public function show(string $slug)
    {
        $article = Article::published()->where('slug', $slug)->firstOrFail();

        return view('information.show', compact('article'));
    }
}
