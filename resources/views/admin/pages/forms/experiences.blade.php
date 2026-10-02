@component('admin.pages.partials.section', ['title' => 'SEO & Page Intro'])
    @include('admin.pages.partials.seo', ['c' => $c])
    <div class="adm-form-grid" style="margin-top:18px;">
        <div class="adm-form-group full"><label>Page Title</label><input name="intro_title" class="adm-form-control" value="{{ old('intro_title', $c['intro']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Subtitle</label><textarea name="intro_subtitle" class="adm-form-control" rows="3">{{ old('intro_subtitle', $c['intro']['subtitle'] ?? '') }}</textarea></div>
    </div>
    <p class="adm-note"><i class="fa-solid fa-circle-info"></i> Individual experience pages are defined in config. Contact developer to add new experience categories.</p>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Why Book With Us'])
    @include('admin.pages.partials.repeater', [
        'name' => 'why_us_items', 'title' => 'Highlight Cards', 'items' => $c['why_us'] ?? [],
        'fields' => [
            'icon' => ['label' => 'Icon', 'placeholder' => 'fa-gem'],
            'title' => ['label' => 'Title'],
            'text' => ['label' => 'Description', 'type' => 'textarea', 'width' => 'full'],
        ],
    ])
@endcomponent
