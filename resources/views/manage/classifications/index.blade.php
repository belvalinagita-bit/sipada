@extends('layouts.app')
@section('title', 'Kelola Jenis Klasifikasi Dokumen')

@section('content')
@include('partials.crumbs', ['items' => [['Kelola Jenis Klasifikasi Dokumen']]])
<div class="page-head">
    <div><h1>Kelola Jenis Klasifikasi Dokumen</h1><p class="muted">Daftar jenis klasifikasi dokumen yang bisa dipilih saat upload, per seksi.</p></div>
    <form method="GET" class="year-filter">
        <label>Seksi
            <select name="seksi" onchange="this.form.submit()">
                @foreach ($units as $u)
                    <option value="{{ $u->slug }}" @selected($unit && $unit->is($u))>{{ $u->bidangLabel() }} — {{ $u->name }}</option>
                @endforeach
            </select>
        </label>
    </form>
</div>

@if ($unit)
<section class="card list-card">
    <form method="POST" action="{{ route('manage.classifications.store') }}" class="searchbar">
        @csrf
        <input type="hidden" name="unit_id" value="{{ $unit->id }}">
        <input type="text" name="name" value="{{ old('name') }}" placeholder="Nama jenis klasifikasi dokumen baru untuk {{ $unit->name }}" required maxlength="150">
        <button class="btn btn-primary btn-sm">@include('partials.icon', ['name' => 'plus']) Tambah</button>
    </form>

    <x-list-toolbar prefix="cls" :q="$q" placeholder="Cari jenis klasifikasi dokumen…" :shown="$classifications->count()"
                    :total="$total" :limit="$limit" :limits="$limits" :hidden="['seksi' => $unit->slug]">
        <x-filter-select name="status" label="Status" all="Semua status" :options="\App\Http\Controllers\Manage\ClassificationController::STATUSES" :value="$status" />
    </x-list-toolbar>

    @include('partials.bulkbar', [
        'id' => 'bulkForm', 'action' => route('manage.classifications.destroyMany'), 'noun' => 'jenis klasifikasi dokumen',
        'text' => 'Jenis klasifikasi dokumen berikut akan dihapus dari ' . $unit->name . '. Tindakan ini tidak dapat dibatalkan.',
    ])

    <table class="table">
        <thead><tr>
            <th class="col-check"><input type="checkbox" class="check-all" data-for="bulkForm" title="Pilih semua yang sedang tampil dan bisa dihapus" aria-label="Pilih semua"></th>
            <th style="width:90px">Urutan</th><th>Nama Jenis Klasifikasi Dokumen</th><th class="num" style="width:110px">Dokumen</th><th class="num" style="width:90px">Aktif</th><th class="num" style="width:110px">Aksi</th>
        </tr></thead>
        <tbody id="clsRows">
            @include('manage.classifications._rows')
        </tbody>
    </table>

    <x-list-status prefix="cls" :total="$total" :has-more="$hasMore" :filtered="$q !== '' || $status"
                   done="Semua jenis klasifikasi dokumen sudah ditampilkan"
                   empty="Belum ada jenis klasifikasi dokumen." no-match="Tidak ada jenis klasifikasi dokumen yang cocok." />
</section>
<p class="muted small">
    Jenis klasifikasi dokumen yang <strong>sudah dipakai minimal 1 dokumen tidak bisa dihapus</strong>.
    Jika tidak dipakai lagi, hilangkan centang <strong>Aktif</strong>: jenis yang nonaktif tidak muncul saat upload, tetapi dokumennya tetap bisa dibuka.
</p>
@endif
@endsection

@include('partials.infinite-scroll')
