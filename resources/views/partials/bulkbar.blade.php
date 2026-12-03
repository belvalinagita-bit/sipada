{{--
    Bar "hapus terpilih" untuk tabel dengan checkbox. Muncul otomatis saat ada baris yang dicentang.
    Butuh: $id (id form), $action (route DELETE hapus banyak), $noun (mis. "jenis klasifikasi dokumen"), $text (keterangan popup)
    Checkbox baris : <input type="checkbox" class="row-check" form="{{ $id }}" name="ids[]" value="..." data-name="...">
    Pilih semua    : <input type="checkbox" class="check-all" data-for="{{ $id }}">
    Logikanya ada di layouts/app.blade.php (form[data-bulk]).
--}}
<form id="{{ $id }}" method="POST" action="{{ $action }}" class="bulkbar" hidden
      data-bulk="{{ $noun }}" data-confirm="Hapus {{ $noun }}" data-confirm-ok="Hapus" data-confirm-text="{{ $text }}">
    @csrf @method('DELETE')
    <span><strong class="bulk-count">0</strong> {{ $noun }} dipilih</span>
    <button type="button" class="btn btn-ghost btn-sm bulk-clear">Batal</button>
    <button type="submit" class="btn btn-danger btn-sm">@include('partials.icon', ['name' => 'trash-2']) Hapus</button>
</form>
