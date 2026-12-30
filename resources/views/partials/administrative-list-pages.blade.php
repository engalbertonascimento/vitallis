<nav class="va-pages" aria-label="Páginas de {{ $label }}">
    <span>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} de {{ $paginator->total() }}</span>
    <div>
        @if ($paginator->onFirstPage())
            <span aria-disabled="true">Anterior</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}">Anterior</a>
        @endif
        <span aria-current="page">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}">Próxima</a>
        @else
            <span aria-disabled="true">Próxima</span>
        @endif
    </div>
</nav>
