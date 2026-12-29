@if ($paginator->hasPages())
<nav class="pager" role="navigation" aria-label="Pagination">
    @if ($paginator->onFirstPage())
        <span class="off">{{ __('Précédent') }}</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('Précédent') }}</a>
    @endif

    @foreach ($elements as $element)
        @if (is_string($element))
            <span class="off">{{ $element }}</span>
        @endif
        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())
                    <span class="on" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach
        @endif
    @endforeach

    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Suivant') }}</a>
    @else
        <span class="off">{{ __('Suivant') }}</span>
    @endif
</nav>
@endif
