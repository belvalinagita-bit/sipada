{{--
    Toolbar daftar (sama di semua halaman):
      baris 1: pencarian langsung (0,5 detik setelah berhenti mengetik, tanpa tombol Cari) + "Menampilkan X dari Y" + jumlah per muatan
      baris 2: filter (isi slot dengan <x-filter-select>), tombol "Reset filter" muncul otomatis jika ada filter aktif
    Pasangannya: <x-list-status> di bawah tabel + @include('partials.infinite-scroll').

    <x-list-toolbar prefix="user" :q="$q" placeholder="Cari nama…" :shown="$users->count()" :total="$total"
                    :limit="$limit" :limits="$limits" :hidden="['seksi' => 'slug']">
        <x-filter-select ... />
    </x-list-toolbar>
      prefix: awalan id elemen (harus sama dengan <x-list-status>); hidden: input tersembunyi yang ikut terkirim
--}}
@props(['prefix', 'q' => '', 'placeholder', 'shown', 'total', 'limit', 'limits', 'hidden' => []])
<form method="GET" class="filterbar">
    @foreach ($hidden as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach

    <div class="fb-row">
        <label class="fb-search">
            @include('partials.icon', ['name' => 'search'])
            <input type="search" name="q" id="{{ $prefix }}Search" value="{{ $q }}" placeholder="{{ $placeholder }}" autocomplete="off" aria-label="{{ rtrim($placeholder, '…') }}">
        </label>
        <span class="shown-info" id="{{ $prefix }}Info" @if ($total === 0) hidden @endif>Menampilkan <strong id="{{ $prefix }}Shown">{{ $shown }}</strong> dari <strong id="{{ $prefix }}Total">{{ number_format($total, 0, ',', '.') }}</strong></span>
        <label class="limit-pick">Tampilkan
            <select name="limit" id="{{ $prefix }}Limit" class="select-sm" aria-label="Jumlah data yang dimuat setiap kali scroll">
                @foreach ($limits as $l)
                    <option value="{{ $l }}" @selected($l === $limit)>{{ $l }}</option>
                @endforeach
            </select>
        </label>
    </div>

    @if ($slot->isNotEmpty())
        <div class="fb-row fb-filters">
            <span class="fb-label">Filter</span>
            {{ $slot }}
            {{-- Kosongkan semua filter; kata kunci pencarian & jumlah per muatan tetap --}}
            <button type="button" class="fb-reset" data-filter-reset hidden>
                @include('partials.icon', ['name' => 'x']) Reset filter
            </button>
        </div>
    @endif
</form>
