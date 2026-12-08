@if($paginator->hasPages())
<div class="adm-pagination-wrap">
    @if($paginator->onFirstPage())
        <span class="adm-page-btn adm-page-btn--disabled">&laquo; Sebelumnya</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" class="adm-page-btn">&laquo; Sebelumnya</a>
    @endif

    @foreach($paginator->getUrlRange(max(1, $paginator->currentPage()-2), min($paginator->lastPage(), $paginator->currentPage()+2)) as $page => $url)
        @if($page == $paginator->currentPage())
            <span class="adm-page-btn adm-page-btn--active">{{ $page }}</span>
        @else
            <a href="{{ $url }}" class="adm-page-btn">{{ $page }}</a>
        @endif
    @endforeach

    @if($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" class="adm-page-btn">Berikutnya &raquo;</a>
    @else
        <span class="adm-page-btn adm-page-btn--disabled">Berikutnya &raquo;</span>
    @endif

    <span class="adm-page-info">
        {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
    </span>
</div>
@endif
