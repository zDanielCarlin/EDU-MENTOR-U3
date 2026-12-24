@if($pagina->hasPages())
    <nav class="inline-stats" aria-label="{{ $etiqueta }}">
        @if($pagina->previousPageUrl())
            <a class="text-link" href="{{ $pagina->previousPageUrl() }}">← Anterior</a>
        @endif
        <span>Página {{ $pagina->currentPage() }}</span>
        @if($pagina->nextPageUrl())
            <a class="text-link" href="{{ $pagina->nextPageUrl() }}">Siguiente →</a>
        @endif
    </nav>
@endif
