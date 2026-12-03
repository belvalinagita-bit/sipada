{{--
    Breadcrumb. "Dashboard" otomatis di depan; item terakhir = halaman saat ini (tidak diklik).
    Pemakaian: @include('partials.crumbs', ['items' => [['AJT', route(...)], ['Seksi 2026', route(...)], ['Judul']]])
--}}
<nav class="crumbs" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Dashboard</a>
    @foreach ($items as $i => $item)
        <span class="crumb-sep">/</span>
        @if (! $loop->last && ! empty($item[1]))
            <a href="{{ $item[1] }}">{{ $item[0] }}</a>
        @else
            <span aria-current="{{ $loop->last ? 'page' : 'false' }}">{{ $item[0] }}</span>
        @endif
    @endforeach
</nav>
