{{-- Baris halaman "Data Terbaru". Dipakai halaman awal dan potongan infinite scroll. Butuh: $docs --}}
@foreach ($docs as $d)
    <tr>
        <td class="nowrap">{{ $d->created_at->format('d/m/Y') }}<br><small class="muted">{{ $d->created_at->format('H:i') }}</small></td>
        <td>
            <a class="link fill" href="{{ route('documents.show', $d) }}"><span class="fit-text">{{ $d->title }}</span></a>
            <small class="muted"><span class="dot" style="background: {{ $d->unit->color }}"></span> {{ $d->unit->name }} · {{ $d->classification->name }} · {{ $d->kind_label }}</small>
        </td>
        <td class="nowrap">{{ $d->year }}</td>
        <td>{{ $d->user->name ?? 'akun terhapus' }}</td>
    </tr>
@endforeach
