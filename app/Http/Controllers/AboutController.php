<?php

namespace App\Http\Controllers;

use App\Support\Pages;

class AboutController extends Controller
{
    public function index()
    {
        $page = Pages::get('about');

        return view('about', [
            'intro' => $page['intro'] ?? [],
            'stats' => $page['stats'] ?? [],
            'story' => $page['story'] ?? [],
            'services' => $page['services'] ?? [],
            'founder' => $page['founder'] ?? [],
            'mission' => $page['mission'] ?? [],
            'vision' => $page['vision'] ?? [],
            'commitments' => $page['commitments'] ?? [],
            'whyUs' => $page['why_us'] ?? [],
            'network' => $page['network'] ?? [],
            'cta' => $page['cta'] ?? [],
        ]);
    }
}
