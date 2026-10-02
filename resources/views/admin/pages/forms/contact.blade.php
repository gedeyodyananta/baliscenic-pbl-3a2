@component('admin.pages.partials.section', ['title' => 'SEO & Page Intro'])
    @include('admin.pages.partials.seo', ['c' => $c])
    <div class="adm-form-grid" style="margin-top:18px;">
        <div class="adm-form-group"><label>Top Label</label><input name="intro_label" class="adm-form-control" value="{{ old('intro_label', $c['intro']['label'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Hero Image</label><input name="intro_hero_image" class="adm-form-control" value="{{ old('intro_hero_image', $c['intro']['hero_image'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Page Title</label><input name="intro_title" class="adm-form-control" value="{{ old('intro_title', $c['intro']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Subtitle</label><textarea name="intro_subtitle" class="adm-form-control" rows="3">{{ old('intro_subtitle', $c['intro']['subtitle'] ?? '') }}</textarea></div>
    </div>
    <p class="adm-note"><i class="fa-solid fa-circle-info"></i> Phone, email & WhatsApp are managed under <a href="{{ route('admin.settings.index') }}">Settings</a>.</p>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Office & Map', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Office Title</label><input name="office_title" class="adm-form-control" value="{{ old('office_title', $c['office']['title'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Side Image</label><input name="office_side_image" class="adm-form-control" value="{{ old('office_side_image', $c['office']['side_image'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Description</label><textarea name="office_description" class="adm-form-control" rows="3">{{ old('office_description', $c['office']['description'] ?? '') }}</textarea></div>
        <div class="adm-form-group"><label>Hours Title</label><input name="office_hours_title" class="adm-form-control" value="{{ old('office_hours_title', $c['office']['hours_title'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Working Hours</label><input name="office_hours" class="adm-form-control" value="{{ old('office_hours', $c['office']['hours'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Hours Note</label><textarea name="office_hours_note" class="adm-form-control" rows="2">{{ old('office_hours_note', $c['office']['hours_note'] ?? '') }}</textarea></div>
        <div class="adm-form-group full"><label>Google Maps Embed URL</label><input name="office_map_embed" class="adm-form-control" value="{{ old('office_map_embed', $c['office']['map_embed'] ?? '') }}"></div>
    </div>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'WhatsApp Banner', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Title</label><input name="whatsapp_title" class="adm-form-control" value="{{ old('whatsapp_title', $c['whatsapp']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Text</label><textarea name="whatsapp_text" class="adm-form-control" rows="2">{{ old('whatsapp_text', $c['whatsapp']['text'] ?? '') }}</textarea></div>
    </div>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Trust Badges', 'open' => false])
    @include('admin.pages.partials.repeater', [
        'name' => 'trust_items', 'title' => 'Trust Points', 'items' => $c['trust'] ?? [],
        'fields' => ['icon' => ['label' => 'Icon', 'placeholder' => 'fa-clock'], 'text' => ['label' => 'Text', 'width' => 'full']],
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'FAQs', 'open' => false])
    @include('admin.pages.partials.repeater', [
        'name' => 'faqs', 'title' => 'Questions & Answers', 'items' => $c['faqs'] ?? [],
        'fields' => [
            'question' => ['label' => 'Question', 'width' => 'full'],
            'answer' => ['label' => 'Answer', 'type' => 'textarea', 'width' => 'full'],
        ],
    ])
@endcomponent
