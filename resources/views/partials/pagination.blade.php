{{-- Tampilan pagination SIPADA (dipasang sebagai default di AppServiceProvider). Tanpa Tailwind. --}}
@if ($paginator->hasPages())
<nav class="pager" role="navigation" aria-label="Navigasi halaman">
    <p class="pager-info">
        Menampilkan <strong>{{ number_format($paginator->firstItem(), 0, ',', '.') }}–{{ number_format($paginator->lastItem(), 0, ',', '.') }}</strong>
        dari <strong>{{ number_format($paginator->total(), 0, ',', '.') }}</strong>
    </p>

    <ul class="pager-list">
        {{-- Sebelumnya --}}
        @if ($paginator->onFirstPage())
            <li><span class="pager-btn disabled" aria-disabled="true" aria-label="Sebelumnya">@include('partials.icon', ['name' => 'chevron-left'])</span></li>
        @else
            <li><a class="pager-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya">@include('partials.icon', ['name' => 'chevron-left'])</a></li>
        @endif

        {{-- Nomor halaman (dengan "…" untuk rentang yang dilompati) --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <li><span class="pager-dots">…</span></li>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <li><span class="pager-btn active" aria-current="page">{{ $page }}</span></li>
                    @else
                        <li><a class="pager-btn" href="{{ $url }}" aria-label="Halaman {{ $page }}">{{ $page }}</a></li>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Berikutnya --}}
        @if ($paginator->hasMorePages())
            <li><a class="pager-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya">@include('partials.icon', ['name' => 'chevron-right'])</a></li>
        @else
            <li><span class="pager-btn disabled" aria-disabled="true" aria-label="Berikutnya">@include('partials.icon', ['name' => 'chevron-right'])</span></li>
        @endif
    </ul>
</nav>
@endif
