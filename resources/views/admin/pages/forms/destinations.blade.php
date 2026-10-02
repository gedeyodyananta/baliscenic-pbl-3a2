@component('admin.pages.partials.section', ['title' => 'SEO & Page Intro'])
    @include('admin.pages.partials.seo', ['c' => $c])
    <div class="adm-form-grid" style="margin-top:18px;">
        <div class="adm-form-group"><label>Top Label</label><input name="intro_label" class="adm-form-control" value="{{ old('intro_label', $c['intro']['label'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Page Title</label><input name="intro_title" class="adm-form-control" value="{{ old('intro_title', $c['intro']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Subtitle</label><textarea name="intro_subtitle" class="adm-form-control" rows="3">{{ old('intro_subtitle', $c['intro']['subtitle'] ?? '') }}</textarea></div>
    </div>
    <p class="adm-note"><i class="fa-solid fa-circle-info"></i> Individual destination pages are managed under <a href="{{ route('admin.destinations.index') }}">Destinations</a>.</p>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Why Visit Sri Lanka'])
    @include('admin.pages.partials.repeater', [
        'name' => 'why_visit', 'title' => 'Why Visit Cards', 'items' => $c['why_visit'] ?? [],
        'fields' => [
            'icon' => ['label' => 'Icon', 'placeholder' => 'fa-landmark'],
            'title' => ['label' => 'Title'],
            'text' => ['label' => 'Description', 'type' => 'textarea', 'width' => 'full'],
        ],
    ])
@endcomponent
