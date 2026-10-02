@extends('layouts.admin')
@section('title', $tour->exists ? 'Edit Tour' : 'Add Tour')
@section('page_title', $tour->exists ? 'Edit Tour' : 'Add Tour')

@section('content')
<form action="{{ $tour->exists ? route('admin.tours.update', $tour) : route('admin.tours.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if($tour->exists) @method('PUT') @endif

    <div class="adm-card padded" style="padding:24px;">
        <div class="adm-form-grid">
            <div class="adm-form-group full">
                <label>Tour Name *</label>
                <input type="text" name="title" class="adm-form-control" required value="{{ old('title', $tour->title) }}">
            </div>
            <div class="adm-form-group">
                <label>Duration (Days) *</label>
                <input type="number" name="duration_days" class="adm-form-control" required min="1" value="{{ old('duration_days', $tour->duration_days ?? 8) }}">
            </div>
            <div class="adm-form-group">
                <label>Nights</label>
                <input type="number" name="duration_nights" class="adm-form-control" min="0" value="{{ old('duration_nights', $tour->duration_nights) }}">
            </div>
            <div class="adm-form-group">
                <label>Price (USD) *</label>
                <input type="number" name="price" class="adm-form-control" required min="0" value="{{ old('price', $tour->price) }}">
            </div>
            <div class="adm-form-group">
                <label>Category *</label>
                <input type="text" name="category" class="adm-form-control" required value="{{ old('category', $tour->category) }}">
            </div>
            <div class="adm-form-group">
                <label>Travel Style</label>
                <input type="text" name="travel_style" class="adm-form-control" value="{{ old('travel_style', $tour->travel_style) }}">
            </div>
            <div class="adm-form-group">
                <label>Difficulty</label>
                <select name="difficulty" class="adm-form-control">
                    <option value="">— Select —</option>
                    @foreach(['Easy','Moderate','Challenging'] as $d)
                        <option value="{{ $d }}" @selected(old('difficulty', $tour->difficulty) === $d)>{{ $d }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-form-group">
                <label>Status *</label>
                <select name="status" class="adm-form-control" required>
                    <option value="published" @selected(old('status', $tour->status ?? 'published') === 'published')>Published</option>
                    <option value="draft" @selected(old('status', $tour->status) === 'draft')>Draft</option>
                </select>
            </div>
            <div class="adm-form-group full">
                <label>Subtitle</label>
                <input type="text" name="subtitle" class="adm-form-control" value="{{ old('subtitle', $tour->subtitle) }}">
            </div>
            <div class="adm-form-group full">
                <label>Overview *</label>
                <textarea name="overview" class="adm-form-control" rows="5" required>{{ old('overview', $tour->overview) }}</textarea>
            </div>
            <div class="adm-form-group full">
                <label>Highlights (one per line)</label>
                <textarea name="highlights_text" class="adm-form-control" rows="4">{{ old('highlights_text', implode("\n", $tour->highlights ?? [])) }}</textarea>
            </div>
            <div class="adm-form-group full">
                <label>Inclusions (one per line)</label>
                <textarea name="inclusions_text" class="adm-form-control" rows="4">{{ old('inclusions_text', implode("\n", $tour->inclusions ?? [])) }}</textarea>
            </div>
            <div class="adm-form-group full">
                <label>Exclusions (one per line)</label>
                <textarea name="exclusions_text" class="adm-form-control" rows="3">{{ old('exclusions_text', implode("\n", $tour->exclusions ?? [])) }}</textarea>
            </div>
            <div class="adm-form-group full">
                <label>Gallery Images (one path per line)</label>
                <textarea name="gallery_text" class="adm-form-control" rows="3" placeholder="images/homepage/...">{{ old('gallery_text', implode("\n", $tour->gallery ?? [])) }}</textarea>
            </div>
            <div class="adm-form-group">
                <label>Video URL / Path</label>
                <input type="text" name="video_url" class="adm-form-control" value="{{ old('video_url', $tour->video_url) }}" placeholder="images/homepage/.../video.mp4">
            </div>
            <div class="adm-form-group full">
                <label>FAQs (question on first line, answer below — blank line between each)</label>
                <textarea name="faqs_text" class="adm-form-control" rows="6">@php
echo old('faqs_text', collect($tour->faqs ?? [])->map(fn ($f) => trim(($f['q'] ?? '') . "\n" . ($f['a'] ?? '')))->filter()->implode("\n\n"));
@endphp</textarea>
            </div>
            <div class="adm-form-group">
                <label>Cover Image Upload</label>
                <input type="file" name="cover_image" class="adm-form-control" accept="image/*">
            </div>
            <div class="adm-form-group">
                <label>Or Image Path</label>
                <input type="text" name="image_path" class="adm-form-control" value="{{ old('image_path', $tour->image_path) }}" placeholder="images/homepage/...">
            </div>
        </div>

        <h3 style="margin:28px 0 16px;font-family:'Playfair Display',serif;color:var(--adm-primary);">Itinerary Days</h3>
        <div id="daysContainer">
            @php $daysList = old('days', $days->toArray() ?: [['day_number'=>1,'title'=>'','description'=>'','overnight_location'=>'','travel_time'=>'']]); @endphp
            @foreach($daysList as $i => $day)
                <div class="adm-day-row">
                    <div class="adm-form-grid">
                        <div class="adm-form-group"><label>Day #</label><input type="number" name="days[{{ $i }}][day_number]" class="adm-form-control" value="{{ $day['day_number'] ?? $i+1 }}"></div>
                        <div class="adm-form-group"><label>Title</label><input type="text" name="days[{{ $i }}][title]" class="adm-form-control" value="{{ $day['title'] ?? '' }}"></div>
                        <div class="adm-form-group full"><label>Description</label><textarea name="days[{{ $i }}][description]" class="adm-form-control" rows="2">{{ $day['description'] ?? '' }}</textarea></div>
                        <div class="adm-form-group"><label>Overnight</label><input type="text" name="days[{{ $i }}][overnight_location]" class="adm-form-control" value="{{ $day['overnight_location'] ?? '' }}"></div>
                        <div class="adm-form-group"><label>Travel Time</label><input type="text" name="days[{{ $i }}][travel_time]" class="adm-form-control" value="{{ $day['travel_time'] ?? '' }}"></div>
                    </div>
                </div>
            @endforeach
        </div>
        <button type="button" class="adm-btn adm-btn-outline adm-btn-sm" onclick="addDay()"><i class="fa-solid fa-plus"></i> Add Day</button>

        <div style="margin-top:28px;display:flex;gap:10px;">
            <button type="submit" class="adm-btn adm-btn-primary"><i class="fa-solid fa-save"></i> Save Tour</button>
            <a href="{{ route('admin.tours.index') }}" class="adm-btn adm-btn-outline">Cancel</a>
        </div>
    </div>
</form>
@endsection

@section('scripts')
<script>
let dayIndex = {{ count($daysList) }};
function addDay() {
    const html = `<div class="adm-day-row"><div class="adm-form-grid">
        <div class="adm-form-group"><label>Day #</label><input type="number" name="days[${dayIndex}][day_number]" class="adm-form-control" value="${dayIndex+1}"></div>
        <div class="adm-form-group"><label>Title</label><input type="text" name="days[${dayIndex}][title]" class="adm-form-control"></div>
        <div class="adm-form-group full"><label>Description</label><textarea name="days[${dayIndex}][description]" class="adm-form-control" rows="2"></textarea></div>
        <div class="adm-form-group"><label>Overnight</label><input type="text" name="days[${dayIndex}][overnight_location]" class="adm-form-control"></div>
        <div class="adm-form-group"><label>Travel Time</label><input type="text" name="days[${dayIndex}][travel_time]" class="adm-form-control"></div>
    </div></div>`;
    document.getElementById('daysContainer').insertAdjacentHTML('beforeend', html);
    dayIndex++;
}
</script>
@endsection
