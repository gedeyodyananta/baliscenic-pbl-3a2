@component('admin.pages.partials.section', ['title' => 'SEO & Hero'])
    @include('admin.pages.partials.seo', ['c' => $c])
    <div class="adm-form-grid" style="margin-top:18px;">
        <div class="adm-form-group"><label>Top Label</label><input name="intro_label" class="adm-form-control" value="{{ old('intro_label', $c['intro']['label'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Hero Image</label><input name="intro_hero_image" class="adm-form-control" value="{{ old('intro_hero_image', $c['intro']['hero_image'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Page Title</label><input name="intro_title" class="adm-form-control" value="{{ old('intro_title', $c['intro']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Subtitle</label><textarea name="intro_subtitle" class="adm-form-control" rows="3">{{ old('intro_subtitle', $c['intro']['subtitle'] ?? '') }}</textarea></div>
        <div class="adm-form-group full"><label>Tagline</label><input name="intro_tagline" class="adm-form-control" value="{{ old('intro_tagline', $c['intro']['tagline'] ?? '') }}"></div>
    </div>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Statistics'])
    @include('admin.pages.partials.repeater', [
        'name' => 'stats', 'title' => 'Stats', 'items' => $c['stats'] ?? [],
        'fields' => ['value' => ['label' => 'Number'], 'label' => ['label' => 'Label']],
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Our Story', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group full"><label>Heading</label><input name="story_heading" class="adm-form-control" value="{{ old('story_heading', $c['story']['heading'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Paragraphs <small class="adm-label-note">One paragraph per line</small></label><textarea name="story_paragraphs" class="adm-form-control" rows="4">{{ old('story_paragraphs', implode("\n", $c['story']['paragraphs'] ?? [])) }}</textarea></div>
        <div class="adm-form-group full"><label>Quote</label><textarea name="story_quote" class="adm-form-control" rows="2">{{ old('story_quote', $c['story']['quote'] ?? '') }}</textarea></div>
        <div class="adm-form-group"><label>Quote Author</label><input name="story_quote_author" class="adm-form-control" value="{{ old('story_quote_author', $c['story']['quote_author'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Established Year</label><input name="story_established" class="adm-form-control" value="{{ old('story_established', $c['story']['established'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Main Image</label><input name="story_image_main" class="adm-form-control" value="{{ old('story_image_main', $c['story']['images']['main'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Accent Image</label><input name="story_image_accent" class="adm-form-control" value="{{ old('story_image_accent', $c['story']['images']['accent'] ?? '') }}"></div>
    </div>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Founder — Anton Nimesh', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Name</label><input name="founder_name" class="adm-form-control" value="{{ old('founder_name', $c['founder']['name'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Role</label><input name="founder_role" class="adm-form-control" value="{{ old('founder_role', $c['founder']['role'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Experience</label><input name="founder_experience" class="adm-form-control" value="{{ old('founder_experience', $c['founder']['experience'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Photo</label><input name="founder_image" class="adm-form-control" value="{{ old('founder_image', $c['founder']['image'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Quote</label><textarea name="founder_quote" class="adm-form-control" rows="2">{{ old('founder_quote', $c['founder']['quote'] ?? '') }}</textarea></div>
        <div class="adm-form-group full"><label>Bio Paragraphs <small class="adm-label-note">One per line</small></label><textarea name="founder_bio" class="adm-form-control" rows="3">{{ old('founder_bio', implode("\n", $c['founder']['bio'] ?? [])) }}</textarea></div>
    </div>
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Mission & Vision', 'open' => false])
    @foreach(['mission' => 'Mission', 'vision' => 'Vision'] as $key => $label)
        <h4 class="adm-subheading">{{ $label }}</h4>
        <div class="adm-form-grid">
            <div class="adm-form-group"><label>Title</label><input name="{{ $key }}_title" class="adm-form-control" value="{{ old($key.'_title', $c[$key]['title'] ?? '') }}"></div>
            <div class="adm-form-group"><label>Subtitle</label><input name="{{ $key }}_subtitle" class="adm-form-control" value="{{ old($key.'_subtitle', $c[$key]['subtitle'] ?? '') }}"></div>
            <div class="adm-form-group full"><label>Text</label><textarea name="{{ $key }}_text" class="adm-form-control" rows="2">{{ old($key.'_text', $c[$key]['text'] ?? '') }}</textarea></div>
            <div class="adm-form-group full"><label>Key Points <small class="adm-label-note">One per line</small></label><textarea name="{{ $key }}_points" class="adm-form-control" rows="3">{{ old($key.'_points', implode("\n", $c[$key]['points'] ?? [])) }}</textarea></div>
        </div>
    @endforeach
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Services', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Title</label><input name="services_title" class="adm-form-control" value="{{ old('services_title', $c['services']['title'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Heading</label><input name="services_heading" class="adm-form-control" value="{{ old('services_heading', $c['services']['heading'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Subtitle</label><textarea name="services_subtitle" class="adm-form-control" rows="2">{{ old('services_subtitle', $c['services']['subtitle'] ?? '') }}</textarea></div>
    </div>
    @include('admin.pages.partials.repeater', [
        'name' => 'service_cards', 'title' => 'Service Cards', 'items' => $c['services']['items'] ?? [],
        'fields' => [
            'icon' => ['label' => 'Icon', 'placeholder' => 'fa-route'],
            'title' => ['label' => 'Title'],
            'desc' => ['label' => 'Description', 'type' => 'textarea', 'width' => 'full'],
            'image' => ['label' => 'Image Path', 'width' => 'full'],
        ],
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Commitments & Why Us', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Commitments Title</label><input name="commitments_title" class="adm-form-control" value="{{ old('commitments_title', $c['commitments']['title'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Commitments Heading</label><input name="commitments_heading" class="adm-form-control" value="{{ old('commitments_heading', $c['commitments']['heading'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Commitments Subtitle</label><textarea name="commitments_subtitle" class="adm-form-control" rows="2">{{ old('commitments_subtitle', $c['commitments']['subtitle'] ?? '') }}</textarea></div>
    </div>
    @include('admin.pages.partials.repeater', [
        'name' => 'commitment_cards', 'title' => 'Commitment Cards', 'items' => $c['commitments']['items'] ?? [],
        'fields' => ['icon' => ['label' => 'Icon'], 'title' => ['label' => 'Title'], 'desc' => ['label' => 'Description', 'type' => 'textarea', 'width' => 'full']],
    ])
    <div class="adm-form-grid" style="margin-top:20px;">
        <div class="adm-form-group"><label>Why Us Title</label><input name="why_us_title" class="adm-form-control" value="{{ old('why_us_title', $c['why_us']['title'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Why Us Heading</label><input name="why_us_heading" class="adm-form-control" value="{{ old('why_us_heading', $c['why_us']['heading'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Why Us Subtitle</label><textarea name="why_us_subtitle" class="adm-form-control" rows="2">{{ old('why_us_subtitle', $c['why_us']['subtitle'] ?? '') }}</textarea></div>
    </div>
    @include('admin.pages.partials.repeater', [
        'name' => 'why_us_cards', 'title' => 'Why Us Cards', 'items' => $c['why_us']['items'] ?? [],
        'fields' => ['icon' => ['label' => 'Icon'], 'title' => ['label' => 'Title'], 'desc' => ['label' => 'Description', 'type' => 'textarea', 'width' => 'full'], 'image' => ['label' => 'Image', 'width' => 'full']],
    ])
@endcomponent

@component('admin.pages.partials.section', ['title' => 'Network & CTA', 'open' => false])
    <div class="adm-form-grid">
        <div class="adm-form-group"><label>Network Title</label><input name="network_title" class="adm-form-control" value="{{ old('network_title', $c['network']['title'] ?? '') }}"></div>
        <div class="adm-form-group"><label>Network Heading</label><input name="network_heading" class="adm-form-control" value="{{ old('network_heading', $c['network']['heading'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>Network Subtitle</label><textarea name="network_subtitle" class="adm-form-control" rows="2">{{ old('network_subtitle', $c['network']['subtitle'] ?? '') }}</textarea></div>
    </div>
    @include('admin.pages.partials.repeater', [
        'name' => 'network_items', 'title' => 'Partner Types', 'items' => $c['network']['items'] ?? [],
        'fields' => ['icon' => ['label' => 'Icon'], 'name' => ['label' => 'Name']],
    ])
    <div class="adm-form-grid" style="margin-top:20px;">
        <div class="adm-form-group"><label>CTA Title</label><input name="cta_title" class="adm-form-control" value="{{ old('cta_title', $c['cta']['title'] ?? '') }}"></div>
        <div class="adm-form-group full"><label>CTA Subtitle</label><textarea name="cta_subtitle" class="adm-form-control" rows="2">{{ old('cta_subtitle', $c['cta']['subtitle'] ?? '') }}</textarea></div>
        <div class="adm-form-group full"><label>CTA Background Image</label><input name="cta_image" class="adm-form-control" value="{{ old('cta_image', $c['cta']['image'] ?? '') }}"></div>
    </div>
    @php $ctaTrust = collect($c['cta']['trust'] ?? [])->map(fn ($t) => ['text' => $t])->all(); @endphp
    @include('admin.pages.partials.repeater', [
        'name' => 'cta_trust', 'title' => 'CTA Trust Points', 'items' => $ctaTrust,
        'fields' => ['text' => ['label' => 'Point', 'width' => 'full']],
    ])
@endcomponent
