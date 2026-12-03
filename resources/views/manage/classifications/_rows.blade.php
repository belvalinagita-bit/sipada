{{-- Baris Kelola Jenis Klasifikasi Dokumen. Dipakai halaman awal dan potongan infinite scroll. Butuh: $classifications, $unit --}}
@foreach ($classifications as $c)
    {{-- Sudah dipakai dokumen = tidak bisa dihapus: checkbox dan tombol hapus tetap tampil tapi disabled + tooltip. --}}
    @php($locked = $c->documents_count > 0 ? 'Tidak bisa dihapus, masih dipakai ' . $c->documents_count . ' dokumen' : null)
    <tr class="{{ $c->is_active ? '' : 'row-off' }}">
        <td class="col-check">
            @if ($locked)
                <span class="tip-wrap" title="{{ $locked }}"><input type="checkbox" disabled aria-label="{{ $c->name }}: {{ $locked }}"></span>
            @else
                <input type="checkbox" class="row-check" form="bulkForm" name="ids[]" value="{{ $c->id }}" data-name="{{ $c->name }}" aria-label="Pilih {{ $c->name }}">
            @endif
        </td>
        <td>
            <input form="c{{ $c->id }}" type="number" name="sort" value="{{ $c->sort }}" min="1" max="999" class="input-sm" required>
        </td>
        <td>
            <input form="c{{ $c->id }}" type="text" name="name" value="{{ $c->name }}" maxlength="150" required>
        </td>
        <td class="num"><span class="pill">{{ $c->documents_count }}</span></td>
        <td class="num">
            <input form="c{{ $c->id }}" type="checkbox" name="is_active" value="1" @checked($c->is_active) title="Centang = muncul saat upload">
        </td>
        <td class="num actions">
            <form id="c{{ $c->id }}" method="POST" action="{{ route('manage.classifications.update', $c) }}">
                @csrf @method('PUT')
                <button class="icon-btn btn-primary" title="Simpan perubahan" aria-label="Simpan perubahan {{ $c->name }}">
                    @include('partials.icon', ['name' => 'save'])
                </button>
            </form>
            @if ($locked)
                <span class="tip-wrap" title="{{ $locked }}">
                    <button type="button" class="icon-btn btn-danger" disabled aria-label="{{ $c->name }}: {{ $locked }}">
                        @include('partials.icon', ['name' => 'trash-2'])
                    </button>
                </span>
            @else
                <form method="POST" action="{{ route('manage.classifications.destroy', $c) }}"
                      data-confirm="Hapus jenis klasifikasi dokumen"
                      data-confirm-text="Jenis klasifikasi dokumen “{{ $c->name }}” akan dihapus dari {{ $unit->name }}. Tindakan ini tidak dapat dibatalkan."
                      data-confirm-ok="Hapus">
                    @csrf @method('DELETE')
                    <button class="icon-btn btn-danger" title="Hapus jenis klasifikasi dokumen" aria-label="Hapus {{ $c->name }}">
                        @include('partials.icon', ['name' => 'trash-2'])
                    </button>
                </form>
            @endif
        </td>
    </tr>
@endforeach
