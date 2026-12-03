@extends('layouts.app')
@section('title', 'Tambah Data')

@section('content')
@include('partials.crumbs', ['items' => [['Tambah Data']]])
@php
    // Kembali ke halaman sebelumnya (mis. halaman seksi), kecuali jika sebelumnya halaman ini sendiri (setelah gagal validasi)
    $back = url()->previous();
    $back = ($back && ! str_starts_with($back, route('documents.create'))) ? $back : route('dashboard');
@endphp
<div class="page-head form-width">
    <div><h1>Tambah Data</h1><p class="muted">Unggah dokumen baru atau simpan tautan dokumen.</p></div>
    <a class="btn btn-ghost" href="{{ $back }}">@include('partials.icon', ['name' => 'arrow-left']) Kembali</a>
</div>

<form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="card form-card">
    @csrf
    @include('documents._form')

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Submit</button>
    </div>
</form>
@endsection
