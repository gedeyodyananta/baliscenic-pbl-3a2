<details class="adm-section" {{ ($open ?? true) ? 'open' : '' }}>
    <summary class="adm-section-title"><i class="fa-solid fa-chevron-down"></i> {{ $title }}</summary>
    <div class="adm-section-body">
        {{ $slot }}
    </div>
</details>