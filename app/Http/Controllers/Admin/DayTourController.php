<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DayTour;
use Illuminate\Http\Request;

class DayTourController extends Controller
{
    use HandlesUploads;

    public function index()
    {
        $dayTours = DayTour::orderBy('title')->get();

        return view('admin.day-tours.index', compact('dayTours'));
    }

    public function create()
    {
        return view('admin.day-tours.form', ['dayTour' => new DayTour()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->slugify($data['title'], DayTour::class);
        $data['image_path'] = $this->storeUpload($request->file('cover_image'), 'day-tours') ?? $data['image_path'] ?? null;

        DayTour::create($data);

        return redirect()->route('admin.day-tours.index')->with('success', 'Day tour created successfully.');
    }

    public function edit(DayTour $dayTour)
    {
        return view('admin.day-tours.form', compact('dayTour'));
    }

    public function update(Request $request, DayTour $dayTour)
    {
        $data = $this->validated($request);
        if ($path = $this->storeUpload($request->file('cover_image'), 'day-tours')) {
            $data['image_path'] = $path;
        }

        $dayTour->update($data);

        return redirect()->route('admin.day-tours.index')->with('success', 'Day tour updated successfully.');
    }

    public function destroy(DayTour $dayTour)
    {
        $dayTour->delete();

        return redirect()->route('admin.day-tours.index')->with('success', 'Day tour deleted.');
    }

    public function toggleStatus(DayTour $dayTour)
    {
        $dayTour->status = $dayTour->status === 'published' ? 'draft' : 'published';
        $dayTour->save();

        return back()->with('success', 'Day tour status updated.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'price' => 'required|numeric|min:0',
            'duration' => 'required|string|max:40',
            'duration_hours' => 'nullable|string|max:40',
            'description' => 'required|string',
            'category' => 'required|string|max:60',
            'destination' => 'nullable|string|max:60',
            'availability' => 'nullable|string|max:60',
            'rating' => 'nullable|numeric|min:0|max:5',
            'reviews_count' => 'nullable|integer|min:0',
            'status' => 'required|in:draft,published',
            'image_path' => 'nullable|string|max:255',
            'highlights_text' => 'nullable|string',
            'gallery_text' => 'nullable|string',
            'schedule_text' => 'nullable|string',
            'inclusions_list_text' => 'nullable|string',
            'exclusions_list_text' => 'nullable|string',
            'reviews_text' => 'nullable|string',
        ]);

        $data['highlights'] = $this->linesToArray($data['highlights_text'] ?? '');
        $data['gallery'] = $this->linesToArray($data['gallery_text'] ?? '');
        $data['schedule'] = $this->scheduleFromText($data['schedule_text'] ?? '');
        $data['inclusions_list'] = $this->linesToArray($data['inclusions_list_text'] ?? '');
        $data['exclusions_list'] = $this->linesToArray($data['exclusions_list_text'] ?? '');
        $data['reviews_data'] = $this->reviewsFromText($data['reviews_text'] ?? '');
        unset($data['highlights_text'], $data['gallery_text'], $data['schedule_text'], $data['inclusions_list_text'], $data['exclusions_list_text'], $data['reviews_text']);

        return $data;
    }
}
