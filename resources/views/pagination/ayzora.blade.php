@if ($paginator->hasPages())
    <nav class="staff-pagination-nav" aria-label="Staff pagination">
        @if ($paginator->onFirstPage())
            <span class="staff-page-link is-disabled" aria-disabled="true">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="staff-page-link" rel="prev">Previous</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="staff-page-link is-disabled" aria-disabled="true">{{ $element }}</span>
            @elseif (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="staff-page-link is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="staff-page-link">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="staff-page-link" rel="next">Next</a>
        @else
            <span class="staff-page-link is-disabled" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
