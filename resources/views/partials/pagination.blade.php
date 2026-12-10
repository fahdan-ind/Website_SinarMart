@if ($paginator->hasPages())
    <div class="pagination-wrap">
        <div class="muted" style="font-size:11.5px;">
            Menampilkan {{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }}
            dari {{ $paginator->total() }} data
        </div>
        <nav>
            @if ($paginator->onFirstPage())
                <span class="disabled"><span>&laquo;</span></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">&laquo;</a>
            @endif

            @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $halaman => $url)
                @if ($halaman == $paginator->currentPage())
                    <span class="active"><span>{{ $halaman }}</span></span>
                @else
                    <a href="{{ $url }}">{{ $halaman }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">&raquo;</a>
            @else
                <span class="disabled"><span>&raquo;</span></span>
            @endif
        </nav>
    </div>
@endif
