@extends('layouts.app')
@section('title', 'Edit Dokumen')

@section('content')
@include('partials.crumbs', ['items' => [
    [$document->unit->bidangLabel(), route('units.bidang', [$document->unit->bidang, $document->year])],
    [$document->unit->name . ' ' . $document->year, route('units.show', [$document->unit, $document->year])],
    [$document->classification->name, route('units.classification', [$document->unit, $document->year, $document->classification])],
    [$document->title, route('documents.show', $document)],
    ['Edit'],
]])
<div class="page-head form-width">
    <div><h1>Edit Dokumen</h1><p class="muted">Semua isi dokumen bisa diubah: seksi, jenis klasifikasi dokumen, judul, tipe, tahun, file, atau link.</p></div>
    <a class="btn btn-ghost" href="{{ route('documents.show', $document) }}">@include('partials.icon', ['name' => 'arrow-left']) Kembali</a>
</div>

<form method="POST" action="{{ route('documents.update', $document) }}" enctype="multipart/form-data" class="card form-card">
    @csrf
    @method('PUT')
    @include('documents._form')

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
    </div>
</form>
@endsection
