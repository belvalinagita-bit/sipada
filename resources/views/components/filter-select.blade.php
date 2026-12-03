{{--
    Filter pilihan ganda (bisa pilih lebih dari satu). Ditampilkan sebagai dropdown oleh skrip listpicker di layouts/app.
    Dipakai di dalam slot <x-list-toolbar>. Terkirim sebagai ?{name}[]=a&{name}[]=b; tidak ada yang dipilih = semua.
    Perubahan diterapkan (form dikirim) saat dropdown ditutup.

    <x-filter-select name="tipe" label="Tipe" all="Semua tipe" :options="['pdf' => 'PDF', ...]" :value="$tipe" />
      value: nilai terpilih (array atau satu nilai)   rows: tinggi daftar maks. (default 5 baris, sisanya di-scroll)
--}}
@props(['name', 'label', 'all', 'options' => [], 'value' => [], 'rows' => null])
@php($picked = array_map('strval', (array) $value))
<select name="{{ $name }}[]" multiple data-listpicker data-label="{{ $label }}" data-all="{{ $all }}"
        @if ($rows) data-rows="{{ $rows }}" @endif onchange="this.form.submit()" aria-label="Filter {{ strtolower($label) }}">
    @foreach ($options as $key => $text)
        <option value="{{ $key }}" @selected(in_array((string) $key, $picked, true))>{{ $text }}</option>
    @endforeach
</select>
