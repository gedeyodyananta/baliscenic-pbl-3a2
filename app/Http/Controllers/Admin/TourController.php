<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Tour;
use App\Models\TourDay;
use Illuminate\Http\Request;

class TourController extends Controller
{
    use HandlesUploads;

    public function index()
    {
        $tours = Tour::withCount('days')->orderBy('title')->get();

        return view('admin.tours.index', compact('tours'));
    }

    public function create()
    {
        return view('admin.tours.form', ['tour' => new Tour(), 'days' => collect()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->slugify($data['title'], Tour::class);
        $data['image_path'] = $this->storeUpload($request->file('cover_image'), 'tours') ?? $data['image_path'] ?? null;

        $tour = Tour::create($data);
        $this->syncDays($tour, $request);

        return redirect()->route('admin.tours.index')->with('success', 'Tour created successfully.');
    }

    public function edit(Tour $tour)
    {
        $tour->load('days');

        return view('admin.tours.form', ['tour' => $tour, 'days' => $tour->days]);
    }

    public function update(Request $request, Tour $tour)
    {
        $data = $this->validated($request);
        if ($request->boolean('regenerate_slug')) {
            $data['slug'] = $this->slugify($data['title'], Tour::class, $tour->id);
        }
        if ($path = $this->storeUpload($request->file('cover_image'), 'tours')) {
            $data['image_path'] = $path;
        }

        $tour->update($data);
        $this->syncDays($tour, $request);

        return redirect()->route('admin.tours.index')->with('success', 'Tour updated successfully.');
    }

    public function destroy(Tour $tour)
    {
        $tour->delete();

        return redirect()->route('admin.tours.index')->with('success', 'Tour deleted.');
    }

    public function toggleStatus(Tour $tour)
    {
        $tour->status = $tour->status === 'published' ? 'draft' : 'published';
        $tour->save();

        return back()->with('success', 'Tour status updated to ' . ucfirst($tour->status) . '.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'subtitle' => 'nullable|string|max:255',
            'overview' => 'required|string',
            'duration_days' => 'required|integer|min:1|max:30',
            'duration_nights' => 'nullable|integer|min:0|max:29',
            'price' => 'required|integer|min:0',
            'category' => 'required|string|max:60',
            'travel_style' => 'nullable|string|max:60',
            'difficulty' => 'nullable|string|max:30',
            'rating' => 'nullable|numeric|min:0|max:5',
            'reviews_count' => 'nullable|integer|min:0',
            'status' => 'required|in:draft,published',
            'image_path' => 'nullable|string|max:255',
            'highlights_text' => 'nullable|string',
            'inclusions_text' => 'nullable|string',
            'exclusions_text' => 'nullable|string',
            'gallery_text' => 'nullable|string',
            'video_url' => 'nullable|string|max:255',
            'faqs_text' => 'nullable|string',
        ]);

        $data['highlights'] = $this->linesToArray($data['highlights_text'] ?? '');
        $data['inclusions'] = $this->linesToArray($data['inclusions_text'] ?? '');
        $data['exclusions'] = $this->linesToArray($data['exclusions_text'] ?? '');
        $data['gallery'] = $this->linesToArray($data['gallery_text'] ?? '');
        $data['faqs'] = $this->faqsFromText($data['faqs_text'] ?? '');
        $data['duration_nights'] = $data['duration_nights'] ?? max(0, $data['duration_days'] - 1);
        unset($data['highlights_text'], $data['inclusions_text'], $data['exclusions_text'], $data['gallery_text'], $data['faqs_text']);

        return $data;
    }

    private function syncDays(Tour $tour, Request $request): void
    {
        $days = $request->input('days', []);
        $tour->days()->delete();

        foreach ($days as $day) {
            if (empty($day['title'])) {
                continue;
            }
            TourDay::create([
                'tour_id' => $tour->id,
                'day_number' => (int) ($day['day_number'] ?? 1),
                'title' => $day['title'],
                'description' => $day['description'] ?? '',
                'overnight_location' => $day['overnight_location'] ?? null,
                'travel_time' => $day['travel_time'] ?? null,
            ]);
        }
    }
}
