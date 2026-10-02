<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = SiteSetting::query()->orderBy('group')->orderBy('key')->get()->groupBy('group');

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'company_name' => 'nullable|string|max:200',
            'company_tagline' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:120',
            'contact_phone' => 'nullable|string|max:40',
            'contact_whatsapp' => 'nullable|string|max:20',
            'contact_address' => 'nullable|string|max:255',
            'social_facebook' => 'nullable|url|max:255',
            'social_instagram' => 'nullable|url|max:255',
            'social_youtube' => 'nullable|url|max:255',
            'social_tripadvisor' => 'nullable|url|max:255',
            'website_url' => 'nullable|url|max:255',
            'currency' => 'nullable|string|max:10',
            'languages' => 'nullable|string|max:120',
            'seo_title' => 'nullable|string|max:200',
            'seo_description' => 'nullable|string|max:500',
        ]);

        foreach ($data as $key => $value) {
            SiteSetting::set($key, $value ?? '', 'general');
        }

        return back()->with('success', 'Settings saved successfully.');
    }
}
