@extends('layouts.app')
@section('title', 'Riwayat Aktivitas')

@section('content')
@include('partials.crumbs', ['items' => [['Riwayat Aktivitas']]])
<div class="page-head">
    <div><h1>Riwayat Aktivitas</h1><p class="muted">Siapa yang mengupload, mengedit, atau menghapus dokumen.</p></div>
</div>

<section class="card list-card">
    <x-list-toolbar prefix="log" :q="$q" placeholder="Cari judul, seksi, atau jenis klasifikasi dokumen…" :shown="$logs->count()"
                    :total="$total" :limit="$limit" :limits="$limits">
        <x-filter-select name="aksi" label="Aksi" all="Semua aksi" :options="\App\Models\ActivityLog::ACTIONS" :value="$aksi" />
    </x-list-toolbar>

    <table class="table">
        <thead><tr><th style="width:120px">Waktu</th><th style="width:180px">Pengguna</th><th style="width:90px">Aksi</th><th>Keterangan</th></tr></thead>
        <tbody id="logRows">
            @include('manage.activity._rows')
        </tbody>
    </table>

    <x-list-status prefix="log" :total="$total" :has-more="$hasMore" :filtered="$q !== '' || $aksi"
                   done="Semua riwayat sudah ditampilkan" empty="Belum ada aktivitas." no-match="Tidak ada riwayat yang cocok." />
</section>
@endsection

@include('partials.infinite-scroll')
