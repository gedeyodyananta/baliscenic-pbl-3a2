<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\FormOptions;
use Illuminate\Http\Request;

class FormOptionController extends Controller
{
    public function index()
    {
        $sections = FormOptions::adminSections();
        $sectionData = [];

        foreach (array_keys($sections) as $key) {
            $sectionData[$key] = FormOptions::rowsForAdmin($key);
        }

        return view('admin.form-options.index', compact('sections', 'sectionData'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'sections' => 'required|array',
            'sections.*' => 'array',
        ]);

        FormOptions::saveOverrides($request->input('sections', []));

        return back()->with('success', 'Form choices saved. Public forms will use the updated options.');
    }

    public function reset()
    {
        FormOptions::resetOverrides();

        return back()->with('success', 'Form choices reset to site defaults.');
    }
}
