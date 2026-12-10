@if ($paginator->hasPages())
    <p>
        @if (! $paginator->onFirstPage()) <a class="btn" href="{{ $paginator->previousPageUrl() }}">&laquo; Previous</a> @endif
        Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
        @if ($paginator->hasMorePages()) <a class="btn" href="{{ $paginator->nextPageUrl() }}">Next &raquo;</a> @endif
    </p>
@endif
