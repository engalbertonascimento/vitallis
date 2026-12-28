<div class="op-review-footer">
    <span>{{ $page->firstItem()??0 }}–{{ $page->lastItem()??0 }} de {{ $page->total() }} registros</span>
    <nav class="op-page-links" aria-label="Paginação de aprovações">
        @if($page->onFirstPage())
            <span class="op-action" aria-disabled="true">Anterior</span>
        @else
            <a class="op-action" href="{{ $page->previousPageUrl() }}" rel="prev">Anterior</a>
        @endif
        <span>Página {{ $page->currentPage() }} de {{ $page->lastPage() }}</span>
        @if($page->hasMorePages())
            <a class="op-action" href="{{ $page->nextPageUrl() }}" rel="next">Próxima</a>
        @else
            <span class="op-action" aria-disabled="true">Próxima</span>
        @endif
    </nav>
</div>
