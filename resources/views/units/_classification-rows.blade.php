{{-- Baris daftar dokumen satu jenis klasifikasi dokumen. Dipakai halaman awal dan potongan infinite scroll. Butuh: $documents, $offset, $unit --}}
@php($canManage = auth()->user()->canManage($unit))
@foreach ($documents as $d)
    <tr>
        @if ($canManage)
            <td class="col-check">
                <input type="checkbox" class="row-check" form="bulkDocs" name="ids[]" value="{{ $d->id }}" data-name="{{ $d->title }}" aria-label="Pilih {{ $d->title }}">
            </td>
        @endif
        <td>{{ $offset + $loop->iteration }}</td>
        {{-- Klik judul = buka detail dokumen --}}
        <td><a class="doc-title fill" href="{{ route('documents.show', $d) }}"><span class="fit-text">{{ $d->title }}</span></a></td>
        <td><span class="pill kind-{{ $d->kind }}">{{ $d->kind_label }}</span></td>
        <td class="num">{{ $d->year }}</td>
        @if ($canManage)
            <td class="num actions">
                <a class="icon-btn btn-warning" href="{{ route('documents.edit', $d) }}" title="Edit dokumen" aria-label="Edit dokumen {{ $d->title }}">
                    @include('partials.icon', ['name' => 'pencil'])
                </a>
                <form method="POST" action="{{ route('documents.destroy', $d) }}"
                      data-confirm="Hapus dokumen"
                      data-confirm-text="Dokumen “{{ $d->title }}” beserta filenya akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan."
                      data-confirm-ok="Hapus">
                    @csrf @method('DELETE')
                    <button class="icon-btn btn-danger" title="Hapus dokumen" aria-label="Hapus dokumen {{ $d->title }}">
                        @include('partials.icon', ['name' => 'trash-2'])
                    </button>
                </form>
            </td>
        @endif
    </tr>
@endforeach
