@if ($paginator->hasPages())
    <nav aria-label="Pagination">
        <ul class="pagination">
            @if ($paginator->onFirstPage())
                <li class="page-item disabled">
                    <span class="page-link">Previous</span>
                </li>
            @else
                <li class="page-item">
                    <a class="page-link" href="{{ $prevUrl }}" rel="prev">Previous</a>
                </li>
            @endif

            @foreach ($window as $page => $url)
                @if ($page === '...')
                    <li class="page-item disabled">
                        <span class="page-link">...</span>
                    </li>
                @elseif ($page == $paginator->currentPage())
                    <li class="page-item active">
                        <span class="page-link">{{ $page }}<span class="sr-only">(current)</span></span>
                    </li>
                @else
                    <li class="page-item">
                        <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                    </li>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link" href="{{ $nextUrl }}" rel="next">Next</a>
                </li>
            @else
                <li class="page-item disabled">
                    <span class="page-link">Next</span>
                </li>
            @endif
        </ul>
    </nav>
@endif
