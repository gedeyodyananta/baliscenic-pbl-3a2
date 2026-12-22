<header class="usr-account-page-heading">
    <h1 id="usr-account-page-title" class="m-0 text-primary font-serif text-[clamp(28px,3.2vw,40px)]/[1.15] font-semibold [overflow-wrap:anywhere]">{{ $title }}</h1>
    @if(!empty($description))
        <p class="mt-[10px] mb-0 text-[#5A625C] font-sans text-[14px]/[1.7]">{{ $description }}</p>
    @endif
    @isset($backUrl, $backLabel)
        <a href="{{ $backUrl }}" class="inline-flex min-h-[44px] items-center gap-[5px] mt-1 mb-0 text-charcoal-muted font-sans text-[12px]/[1.4] font-semibold no-underline hover:text-primary" data-form-back>
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            {{ $backLabel }}
        </a>
    @endisset
</header>
