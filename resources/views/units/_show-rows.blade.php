{{-- Baris jenis klasifikasi dokumen di halaman seksi. Dipakai halaman awal dan potongan infinite scroll. Butuh: $classifications, $offset, $unit, $year --}}
@foreach ($classifications as $c)
    <tr>
        <td>{{ $offset + $loop->iteration }}</td>
        <td>
            {{-- Klik nama = buka daftar dokumennya. Area klik/hover selebar nama terpanjang di kolom ini. --}}
            <a class="doc-title fill" href="{{ route('units.classification', [$unit, $year, $c]) }}"><span class="fit-text">{{ $c->name }}@unless ($c->is_active) <span class="pill off">nonaktif</span>@endunless</span></a>
        </td>
        <td class="num"><span class="pill">{{ $c->documents_count }}</span></td>
        <td class="num">{{ $year }}</td>
    </tr>
@endforeach
