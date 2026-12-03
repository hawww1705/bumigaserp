@if($paginator->hasPages())
<div class="pagination-bar">
    <div class="xs-text">
        Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
    </div>
    <div class="pagination-links" role="navigation" aria-label="Paginasi">
        @if($paginator->onFirstPage())
            <span class="page-btn is-disabled">Sebelumnya</span>
        @else
            <a class="page-btn" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
        @endif

        @for($page = 1; $page <= $paginator->lastPage(); $page++)
            @if($page === $paginator->currentPage())
                <span class="page-btn is-active" aria-current="page">{{ $page }}</span>
            @else
                <a class="page-btn" href="{{ $paginator->url($page) }}">{{ $page }}</a>
            @endif
        @endfor

        @if($paginator->hasMorePages())
            <a class="page-btn" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
        @else
            <span class="page-btn is-disabled">Berikutnya</span>
        @endif
    </div>
</div>
@endif
