<header class="usr-account-page-heading">
    <h1 id="usr-account-page-title">{{ $title }}</h1>
    @if(!empty($description))
        <p>{{ $description }}</p>
    @endif
    @isset($backUrl, $backLabel)
        <a href="{{ $backUrl }}" class="usr-back-link">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            {{ $backLabel }}
        </a>
    @endisset
</header>
