@php
    $iconField = ['icon' => ['label' => 'Icon', 'placeholder' => 'fa-paw', 'help' => 'Font Awesome icon class']];
    $imgField = ['img' => ['label' => 'Image Path', 'width' => 'full', 'placeholder' => 'images/homepage/...', 'help' => 'Path inside public folder']];
    $imageField = ['image' => ['label' => 'Image Path', 'width' => 'full', 'placeholder' => 'images/homepage/...']];
@endphp

@component('admin.pages.partials.section', ['title' => 'SEO & Search'])
    @include('admin.pages.partials.seo', ['c' => $c])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Hero Video Section'])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Top Label</label><input name="intro_label" class="adm-form-control" value="{{ old('intro_label', $c['hero']['label'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Hero Video</label><input name="hero_video" class="adm-form-control" value="{{ old('hero_video', $c['hero']['video'] ?? '') }}" placeholder="images/homepage/video.mp4"></div>
        <div class="adm-form-group"><label>Headline — Line 1</label><input name="hero_title_line1" class="adm-form-control" value="{{ old('hero_title_line1', $c['hero']['title_line1'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Headline — Line 2 (italic)</label><input name="hero_title_line2" class="adm-form-control" value="{{ old('hero_title_line2', $c['hero']['title_line2'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Headline — Gold Word</label><input name="hero_title_gold" class="adm-form-control" value="{{ old('hero_title_gold', $c['hero']['title_gold'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Hero Description</label><textarea name="intro_subtitle" class="adm-form-control" rows="3">{{ old('intro_subtitle', $c['hero']['subtitle'] ?? '') }}</textarea></div>
    </div>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Hero Statistics'])
    @include('admin.pages.partials.repeater', [
        'name' => 'stats',
        'title' => 'Statistics',
        'hint' => 'Numbers shown over the hero video.',
        'items' => $c['stats'] ?? [],
        'fields' => [
            'value' => ['label' => 'Number', 'placeholder' => '16+'],
            'label' => ['label' => 'Label', 'placeholder' => 'Years Experience'],
        ],
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'About Teaser Section', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Section Label</label><input name="about_label" class="adm-form-control" value="{{ old('about_label', $c['about']['label'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Section Title</label><input name="about_title" class="adm-form-control" value="{{ old('about_title', $c['about']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Lead Paragraph</label><textarea name="about_lead" class="adm-form-control" rows="2">{{ old('about_lead', $c['about']['lead'] ?? '') }}</textarea></div>
        <div class="adm-form-group full"><label>Body Text</label><textarea name="about_text" class="adm-form-control" rows="2">{{ old('about_text', $c['about']['text'] ?? '') }}</textarea></div>
        <div class="adm-form-group full"><label>Story Highlight</label><textarea name="about_story" class="adm-form-control" rows="2">{{ old('about_story', $c['about']['story'] ?? '') }}</textarea></div>
        <div class="adm-form-group"><label>Badge Number</label><input name="about_badge_num" class="adm-form-control" value="{{ old('about_badge_num', $c['about']['badge_num'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Badge Text</label><input name="about_badge_txt" class="adm-form-control" value="{{ old('about_badge_txt', $c['about']['badge_txt'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Award Line</label><input name="about_award_txt" class="adm-form-control" value="{{ old('about_award_txt', $c['about']['award_txt'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Award Subtext</label><input name="about_award_sub" class="adm-form-control" value="{{ old('about_award_sub', $c['about']['award_sub'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Main Image</label><input name="about_image_main" class="adm-form-control" value="{{ old('about_image_main', $c['about']['image_main'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Accent Image</label><input name="about_image_accent" class="adm-form-control" value="{{ old('about_image_accent', $c['about']['image_accent'] ?? '') }}"></div>
    </div>
    @include('admin.pages.partials.repeater', [
        'name' => 'pillars',
        'title' => 'Pillar Tags',
        'items' => $c['about']['pillars'] ?? [],
        'fields' => array_merge($iconField, ['label' => ['label' => 'Label', 'placeholder' => 'Expert Guides']]),
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Services Grid', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Label</label><input name="services_label" class="adm-form-control" value="{{ old('services_label', $c['services']['label'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Title</label><input name="services_title" class="adm-form-control" value="{{ old('services_title', $c['services']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Subtitle</label><textarea name="services_subtitle" class="adm-form-control" rows="2">{{ old('services_subtitle', $c['services']['subtitle'] ?? '') }}</textarea></div>
    </div>
    @include('admin.pages.partials.repeater', [
        'name' => 'services',
        'title' => 'Service Cards',
        'items' => $c['services']['items'] ?? [],
        'fields' => array_merge($iconField, [
            'title' => ['label' => 'Title'],
            'desc' => ['label' => 'Description', 'type' => 'textarea', 'width' => 'full'],
        ], $imgField),
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Commitment Section', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Label</label><input name="commitment_label" class="adm-form-control" value="{{ old('commitment_label', $c['commitment']['label'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Title</label><input name="commitment_title" class="adm-form-control" value="{{ old('commitment_title', $c['commitment']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Subtitle</label><textarea name="commitment_subtitle" class="adm-form-control" rows="2">{{ old('commitment_subtitle', $c['commitments']['subtitle'] ?? $c['commitment']['subtitle'] ?? '') }}</textarea></div>
    </div>
    @include('admin.pages.partials.repeater', [
        'name' => 'commitments',
        'title' => 'Commitment Cards',
        'items' => $c['commitment']['items'] ?? [],
        'fields' => array_merge($iconField, [
            'title' => ['label' => 'Title'],
            'desc' => ['label' => 'Description', 'type' => 'textarea', 'width' => 'full'],
        ]),
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Why Bali SCENIC Section', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Label</label><input name="why_label" class="adm-form-control" value="{{ old('why_label', $c['why']['label'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Title</label><input name="why_title" class="adm-form-control" value="{{ old('why_title', $c['why']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Subtitle</label><textarea name="why_subtitle" class="adm-form-control" rows="2">{{ old('why_subtitle', $c['why']['subtitle'] ?? '') }}</textarea></div>
    </div>
    @include('admin.pages.partials.repeater', [
        'name' => 'why_items',
        'title' => 'Why Us Cards',
        'items' => $c['why']['items'] ?? [],
        'fields' => array_merge($iconField, [
            'title' => ['label' => 'Title'],
            'desc' => ['label' => 'Description', 'type' => 'textarea', 'width' => 'full'],
        ], $imgField),
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Section Headings (Tours & Destinations)', 'open' => false])
    <p class="adm-hint" style="margin-bottom:16px;">Tour and day tour cards load automatically from the Tours admin. Edit headings only here.</p>
    <div class="adm-form-grid">
        @foreach(['featured_tours' => 'Featured Journeys', 'day_tours' => 'Day Tours', 'destinations' => 'Popular Destinations', 'experiences' => 'Luxury Experiences'] as $key => $label)
            <div class="adm-form-group"><label>{{ $label }} — Label</label><input name="{{ $key }}_label" class="adm-form-control" value="{{ old($key.'_label', $c[$key]['label'] ?? '') }}"></div>
            <div class="adm-form-group"><label>{{ $label }} — Title</label><input name="{{ $key }}_title" class="adm-form-control" value="{{ old($key.'_title', $c[$key]['title'] ?? '') }}"></div>
            <div class="adm-form-group full"><label>{{ $label }} — Subtitle</label><textarea name="{{ $key }}_subtitle" class="adm-form-control" rows="2">{{ old($key.'_subtitle', $c[$key]['subtitle'] ?? '') }}</textarea></div>
        @endforeach
    </div>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Destination Cards', 'open' => false])
    @include('admin.pages.partials.repeater', [
        'name' => 'destination_cards',
        'title' => 'Destination Tiles',
        'items' => $c['destinations']['items'] ?? [],
        'fields' => [
            'url' => ['label' => 'Link', 'placeholder' => '/day-tours/sigiriya-day-tour'],
            'title' => ['label' => 'Title'],
            'subtitle' => ['label' => 'Subtitle'],
            'img' => ['label' => 'Image Path', 'width' => 'full'],
            'large' => ['label' => 'Large Tile?', 'type' => 'select', 'options' => ['0' => 'Normal', '1' => 'Large (featured)']],
        ],
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Experience Cards', 'open' => false])
    @include('admin.pages.partials.repeater', [
        'name' => 'experience_cards',
        'title' => 'Experience Tiles',
        'items' => $c['experiences']['items'] ?? [],
        'fields' => array_merge($iconField, [
            'label' => ['label' => 'Label'],
            'link' => ['label' => 'Link', 'placeholder' => '/experiences#wildlife'],
        ], $imgField),
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Testimonials', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Label</label><input name="testimonials_label" class="adm-form-control" value="{{ old('testimonials_label', $c['testimonials']['label'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Title</label><input name="testimonials_title" class="adm-form-control" value="{{ old('testimonials_title', $c['testimonials']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Background Image</label><input name="testimonials_bg" class="adm-form-control" value="{{ old('testimonials_bg', $c['testimonials']['background'] ?? '') }}"></div>
    </div>
    @include('admin.pages.partials.repeater', [
        'name' => 'testimonials',
        'title' => 'Guest Reviews',
        'items' => $c['testimonials']['items'] ?? [],
        'fields' => [
            'name' => ['label' => 'Guest Name'],
            'country' => ['label' => 'Country'],
            'rating' => ['label' => 'Rating', 'placeholder' => '5'],
            'text' => ['label' => 'Review', 'type' => 'textarea', 'width' => 'full'],
        ],
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Photo Gallery', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Label</label><input name="gallery_label" class="adm-form-control" value="{{ old('gallery_label', $c['gallery']['label'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Title</label><input name="gallery_title" class="adm-form-control" value="{{ old('gallery_title', $c['gallery']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Subtitle</label><textarea name="gallery_subtitle" class="adm-form-control" rows="2">{{ old('gallery_subtitle', $c['gallery']['subtitle'] ?? '') }}</textarea></div>
    </div>
    @include('admin.pages.partials.repeater', [
        'name' => 'gallery',
        'title' => 'Gallery Images',
        'items' => $c['gallery']['items'] ?? [],
        'fields' => [
            'img' => ['label' => 'Image Path', 'width' => 'full'],
            'caption' => ['label' => 'Caption'],
        ],
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Final Call-to-Action', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Label</label><input name="cta_label" class="adm-form-control" value="{{ old('cta_label', $c['cta']['label'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Title</label><input name="cta_title" class="adm-form-control" value="{{ old('cta_title', $c['cta']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Subtitle</label><textarea name="cta_subtitle" class="adm-form-control" rows="2">{{ old('cta_subtitle', $c['cta']['subtitle'] ?? '') }}</textarea></div>
        <div class="adm-form-group full"><label>Background Image</label><input name="cta_image" class="adm-form-control" value="{{ old('cta_image', $c['cta']['image'] ?? '') }}"></div>
    </div>
    @php
        $trustItems = collect($c['cta']['trust'] ?? [])->map(fn ($t) => ['text' => $t])->all();
    @endphp
    @include('admin.pages.partials.repeater', [
        'name' => 'cta_trust',
        'title' => 'Trust Points',
        'items' => $trustItems,
        'fields' => ['text' => ['label' => 'Trust Point', 'width' => 'full', 'placeholder' => 'No booking fee']],
    ])
@endcomponent
