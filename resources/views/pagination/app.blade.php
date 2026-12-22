@if ($paginator->hasPages())
<nav class="pager" role="navigation" aria-label="Navigasi halaman">
    <p class="pager-info">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data</p>
    <ul class="pager-list">
        @if ($paginator->onFirstPage())
            <li class="disabled"><span><i class="fa-solid fa-chevron-left"></i></span></li>
        @else
            <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya"><i class="fa-solid fa-chevron-left"></i></a></li>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <li class="disabled"><span>{{ $element }}</span></li>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    <li class="{{ $page == $paginator->currentPage() ? 'active' : '' }}"><a href="{{ $url }}">{{ $page }}</a></li>
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya"><i class="fa-solid fa-chevron-right"></i></a></li>
        @else
            <li class="disabled"><span><i class="fa-solid fa-chevron-right"></i></span></li>
        @endif
    </ul>
</nav>
@endif
