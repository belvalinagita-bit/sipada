{{--
    Penanda infinite scroll di bawah tabel: saat terlihat, data berikutnya dimuat. Pasangan <x-list-toolbar> (prefix sama).
    Tabelnya: <tbody id="{prefix}Rows">

    <x-list-status prefix="user" :total="$total" :has-more="$hasMore" :filtered="..."
                   done="Semua akun sudah ditampilkan" empty="Belum ada akun." no-match="Tidak ada akun yang cocok." />
      filtered: true jika ada pencarian/filter aktif (menentukan teks saat kosong: empty atau no-match)
--}}
@props(['prefix', 'total', 'hasMore', 'filtered' => false, 'done', 'empty', 'noMatch'])
<div class="scroll-status" data-infinite data-more="{{ $hasMore ? 1 : 0 }}" data-rows="#{{ $prefix }}Rows" data-limit="#{{ $prefix }}Limit"
     data-shown="#{{ $prefix }}Shown" data-total="#{{ $prefix }}Total" data-info="#{{ $prefix }}Info" data-hint="#{{ $prefix }}Hint" data-search="#{{ $prefix }}Search"
     data-done="{{ $done }}" data-empty="{{ $noMatch }}">
    <span class="scroll-hint" id="{{ $prefix }}Hint">
        @if ($total === 0)
            {{ $filtered ? $noMatch : $empty }}
        @else
            {{ $hasMore ? 'Scroll untuk memuat lebih banyak' : $done }}
        @endif
    </span>
</div>
