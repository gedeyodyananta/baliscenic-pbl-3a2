<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;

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

    public function show(Request $request, string $slug)
    {
        $article = Article::published()->where('slug', $slug)->firstOrFail();
        $backUrl = $request->query('from') === 'contact'
            ? route('contact') . '#contact-explore-title'
            : route('information.index');
        $journal = HtmlSanitizer::journal($article->localizedContent());

        return view('information.show', compact('article', 'backUrl', 'journal'));
    }
}
