<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Admin\Concerns\BuildsPageContent;
use App\Support\Pages;
use Illuminate\Http\Request;

class PageContentController extends Controller
{
    use HandlesUploads;
    use BuildsPageContent;

    public function index()
    {
        $pages = Pages::slugs();
        $descriptions = [
            'home' => 'Hero video, statistics, services, testimonials, gallery & call-to-action',
            'about' => 'Company story, founder profile, mission, vision & commitments',
            'contact' => 'Page intro, office details, FAQs & trust badges',
            'plan' => 'Form intro, sidebar quote, interests & success message',
            'journeys' => 'Listing intro, stats, featured tours & FAQs',
            'experiences' => 'Experiences intro & why-us highlights',
            'destinations' => 'Why visit Sri Lanka section & page intro',
        ];

        return view('admin.pages.index', compact('pages', 'descriptions'));
    }

    public function edit(string $slug)
    {
        if (!array_key_exists($slug, Pages::slugs())) {
            abort(404);
        }

        $content = Pages::get($slug);
        $title = Pages::slugs()[$slug];

        return view('admin.pages.edit', compact('slug', 'content', 'title'));
    }

    public function update(Request $request, string $slug)
    {
        if (!array_key_exists($slug, Pages::slugs())) {
            abort(404);
        }

        $patch = $this->buildPatchForSlug($slug, $request);

        $existing = [];
        try {
            $row = \App\Models\PageContent::query()->where('slug', $slug)->first();
            $existing = is_array($row?->content) ? $row->content : [];
        } catch (\Throwable) {
            //
        }

        Pages::save($slug, array_replace_recursive($existing, $patch));

        return redirect()->route('admin.pages.edit', $slug)->with('success', 'Page content saved successfully.');
    }
}
