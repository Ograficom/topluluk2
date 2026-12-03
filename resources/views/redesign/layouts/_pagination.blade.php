@if ($paginator->hasPages())
    <nav class="sayfala" aria-label="Sayfalandırma">
        @unless ($paginator->onFirstPage())
            <a class="gri" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-redesign.icon name="chevron-left" />Önceki</a>
        @endunless
        @if ($paginator->hasMorePages())
            <a class="mavi" href="{{ $paginator->nextPageUrl() }}" rel="next">Daha fazla göster<x-redesign.icon name="chevron-down" /></a>
        @endif
    </nav>
@endif
