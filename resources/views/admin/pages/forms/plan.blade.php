@component('admin.pages.partials.section', ['title' => 'SEO & Page Intro'])
    @include('admin.pages.partials.seo', ['c' => $c])
    <div class="adm-form-grid" style="margin-top:18px;">
        <div class="adm-form-group"><label>Top Label</label><input name="intro_label" class="adm-form-control" value="{{ old('intro_label', $c['intro']['label'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Hero Image</label><input name="intro_hero_image" class="adm-form-control" value="{{ old('intro_hero_image', $c['intro']['hero_image'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Page Title</label><input name="intro_title" class="adm-form-control" value="{{ old('intro_title', $c['intro']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Subtitle</label><textarea name="intro_subtitle" class="adm-form-control" rows="3">{{ old('intro_subtitle', $c['intro']['subtitle'] ?? '') }}</textarea></div>
    </div>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Sidebar Quote'])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Sidebar Title</label><input name="sidebar_title" class="adm-form-control" value="{{ old('sidebar_title', $c['sidebar']['title'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Sidebar Image</label><input name="sidebar_image" class="adm-form-control" value="{{ old('sidebar_image', $c['sidebar']['image'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Quote</label><textarea name="sidebar_quote" class="adm-form-control" rows="3">{{ old('sidebar_quote', $c['sidebar']['quote'] ?? '') }}</textarea></div>
        <div class="adm-form-group"><label>Quote Author</label><input name="sidebar_quote_author" class="adm-form-control" value="{{ old('sidebar_quote_author', $c['sidebar']['quote_author'] ?? '') }}"></div>
    </div>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Form Options'])
    <div class="adm-form-grid">
        <div class="adm-form-group full"><label>Interest Tags <small class="adm-label-note">One per line — shown as checkboxes</small></label><textarea name="interests" class="adm-form-control" rows="4">{{ old('interests', implode("\n", $c['interests'] ?? [])) }}</textarea></div>
    </div>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'After Submit Message'])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Success Title</label><input name="success_title" class="adm-form-control" value="{{ old('success_title', $c['success']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Success Message</label><textarea name="success_message" class="adm-form-control" rows="3">{{ old('success_message', $c['success']['message'] ?? '') }}</textarea></div>
    </div>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'FAQs', 'open' => false])
    @include('admin.pages.partials.repeater', [
        'name' => 'faqs', 'title' => 'Questions & Answers', 'items' => $c['faqs'] ?? [],
        'fields' => ['question' => ['label' => 'Question', 'width' => 'full'], 'answer' => ['label' => 'Answer', 'type' => 'textarea', 'width' => 'full']],
    ])
@endcomponent
