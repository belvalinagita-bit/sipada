@extends('layouts.app')
@section('title', $unit->name . ' ' . $year)

@section('content')
@include('partials.crumbs', ['items' => [
    [$unit->bidangLabel(), route('units.bidang', [$unit->bidang, $year])],
    [$unit->name . ' ' . $year],
]])

<div class="page-head">
    <div>
        <h1>{{ $unit->bidangLabel() }} — {{ $unit->name }}</h1>
        <p class="muted">Arsip dokumen tahun {{ $year }}</p>
    </div>
    <div class="head-tools">
        @include('partials.year-switch', ['route' => 'units.show', 'params' => [$unit]])
        @if (auth()->user()->canManage($unit))
            <a class="btn btn-primary" href="{{ route('documents.create', ['unit' => $unit->slug, 'tahun' => $year]) }}">@include('partials.icon', ['name' => 'plus']) Tambah Data</a>
        @endif
    </div>
</div>

<section class="card list-card">
    <x-list-toolbar prefix="cls" :q="$q" placeholder="Cari jenis klasifikasi dokumen…" :shown="$classifications->count()"
                    :total="$total" :limit="$limit" :limits="$limits" />

    <table class="table">
        <thead><tr><th style="width:60px">No</th><th>Jenis Klasifikasi Dokumen</th><th class="num" style="width:170px">Jumlah Dokumen</th><th class="num" style="width:110px">Tahun</th></tr></thead>
        <tbody id="clsRows">
            @include('units._show-rows', ['offset' => 0])
        </tbody>
    </table>

    <x-list-status prefix="cls" :total="$total" :has-more="$hasMore" :filtered="$q !== ''"
                   done="Semua jenis klasifikasi dokumen sudah ditampilkan"
                   empty="Belum ada jenis klasifikasi dokumen untuk seksi ini."
                   no-match="Tidak ada jenis klasifikasi dokumen yang cocok." />
</section>
@endsection

@include('partials.infinite-scroll')
