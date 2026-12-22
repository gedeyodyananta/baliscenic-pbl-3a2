@php
    $isContact = $variant === 'contact';
    $category = $article->localizedCategory();
    $pillCls = 'inline-flex items-center min-h-0 pb-1 border-0 border-b border-current rounded-none bg-transparent text-[12px]/[1.3] font-bold tracking-[0.11em] uppercase';
@endphp
<div class="{{ $isContact ? 'flex flex-wrap items-center gap-[6px_14px] max-[680px]:grid max-[680px]:grid-cols-1 max-[680px]:gap-[6px] text-[#414943] font-sans text-[11px]/[1.5] font-bold tracking-[0.07em] uppercase' : 'flex flex-wrap items-center gap-[9px] min-h-[24px] mb-3' }}{{ $variant === 'detail' ? ' journal-reading__category max-[640px]:items-start' : '' }}">
    @if($highlighted ?? false)
        <span class="{{ $pillCls }} text-bali-deep-forest">{{ __('app.info_important_badge') }}</span>
    @endif
    @if($category !== '')
        <span @unless($isContact) class="{{ $pillCls }} gap-1.5 text-bali-forest" @endunless>{{ $category }}</span>
    @endif
    @if($isContact)
        @include('information.partials.article-date')
    @endif
</div>
