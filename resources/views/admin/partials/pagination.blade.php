@if ($paginator->hasPages())
    <nav class="mon-pagination" aria-label="Navigasi halaman">
        @if ($paginator->onFirstPage())
            <span class="mon-page-link is-disabled">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="mon-page-link">Sebelumnya</a>
        @endif

        <span class="mon-page-info">
            Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
            &middot; {{ number_format($paginator->total(), 0, ',', '.') }} data
        </span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="mon-page-link">Berikutnya</a>
        @else
            <span class="mon-page-link is-disabled">Berikutnya</span>
        @endif
    </nav>
@endif
