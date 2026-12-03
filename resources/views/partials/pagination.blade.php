@if ($paginator->hasPages())
    <div class="actions">
        @if (! $paginator->onFirstPage()) <a class="btn alt small" href="{{ $paginator->previousPageUrl() }}">← Anterior</a> @endif
        <span class="muted">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages()) <a class="btn alt small" href="{{ $paginator->nextPageUrl() }}">Siguiente →</a> @endif
    </div>
@endif
