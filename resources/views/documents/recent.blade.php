@extends('layouts.app')
@section('title', 'Data Terbaru')

@section('content')
@include('partials.crumbs', ['items' => [['Data Terbaru']]])
<div class="page-head">
    <div><h1>Data Terbaru</h1><p class="muted">Semua dokumen, urut dari yang terakhir diupload.</p></div>
</div>

<section class="card list-card">
    <x-list-toolbar prefix="recent" :q="$filters['q'] ?? ''" placeholder="Cari judul dokumen…" :shown="$docs->count()"
                    :total="$total" :limit="$limit" :limits="$limits">
        <x-filter-select name="bidang" label="Bidang" all="Semua bidang" :options="\App\Models\Unit::BIDANG" :value="$filters['bidang'] ?? []" />
        <x-filter-select name="tipe" label="Tipe" all="Semua tipe" rows="7"
                         :options="collect(\App\Models\Document::KINDS)->map(fn ($k) => $k[0])->all()" :value="$filters['tipe'] ?? []" />
        <x-filter-select name="tahun" label="Tahun" all="Semua tahun" :options="array_combine($years, $years)" :value="$filters['tahun'] ?? []" />
        <x-filter-select name="user" label="Pengunggah" all="Semua pengunggah" :options="$users->pluck('name', 'id')->all()" :value="$filters['user'] ?? []" />
    </x-list-toolbar>

    <table class="table">
        <thead><tr><th style="width:120px">Diupload</th><th>Dokumen</th><th style="width:80px">Tahun</th><th style="width:180px">Pengunggah</th></tr></thead>
        <tbody id="recentRows">
            @include('documents._recent-rows')
        </tbody>
    </table>

    <x-list-status prefix="recent" :total="$total" :has-more="$hasMore" :filtered="(bool) $filters"
                   done="Semua dokumen sudah ditampilkan" empty="Belum ada dokumen." no-match="Tidak ada dokumen yang cocok." />
</section>
@endsection

@include('partials.infinite-scroll')
