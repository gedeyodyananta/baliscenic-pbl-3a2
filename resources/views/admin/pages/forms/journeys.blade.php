@component('admin.pages.partials.section', ['title' => 'SEO & Page Intro'])
    @include('admin.pages.partials.seo', ['c' => $c])
    <div class="adm-form-grid" style="margin-top:18px;">
        <div class="adm-form-group full"><label>Page Title</label><input name="intro_title" class="adm-form-control" value="{{ old('intro_title', $c['intro']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Subtitle</label><textarea name="intro_subtitle" class="adm-form-control" rows="3">{{ old('intro_subtitle', $c['intro']['subtitle'] ?? '') }}</textarea></div>
        <div class="adm-form-group full"><label>Hero Image</label><input name="intro_hero_image" class="adm-form-control" value="{{ old('intro_hero_image', $c['intro']['hero_image'] ?? '') }}"></div>
    </div>
    <p class="adm-note"><i class="fa-solid fa-circle-info"></i> Individual tour cards come from <a href="{{ route('admin.tours.index') }}">Multi-Day Tours</a> admin.</p>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Statistics'])
    @include('admin.pages.partials.repeater', [
        'name' => 'stats', 'title' => 'Stats Bar', 'items' => $c['stats'] ?? [],
        'fields' => ['value' => ['label' => 'Number'], 'label' => ['label' => 'Label']],
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Featured Tours', 'open' => false])
    <div class="adm-form-group full">
        <label>Featured Tour Slugs <small class="adm-label-note">One slug per line — must match tour slug in admin</small></label>
        <textarea name="featured_slugs" class="adm-form-control" rows="3">{{ old('featured_slugs', implode("\n", $c['featured_slugs'] ?? [])) }}</textarea>
    </div>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Why Book With Us', 'open' => false])
    @include('admin.pages.partials.repeater', [
        'name' => 'why_us_items', 'title' => 'Highlight Cards', 'items' => $c['why_us'] ?? [],
        'fields' => [
            'icon' => ['label' => 'Icon', 'placeholder' => 'fa-gem'],
            'title' => ['label' => 'Title'],
            'text' => ['label' => 'Description', 'type' => 'textarea', 'width' => 'full'],
        ],
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'FAQs', 'open' => false])
    @include('admin.pages.partials.repeater', [
        'name' => 'faqs', 'title' => 'Questions & Answers', 'items' => $c['faqs'] ?? [],
        'fields' => ['question' => ['label' => 'Question', 'width' => 'full'], 'answer' => ['label' => 'Answer', 'type' => 'textarea', 'width' => 'full']],
    ])
@endcomponent
