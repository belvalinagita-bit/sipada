@extends('layouts.app')
@php($editing = $user->exists)
@section('title', $editing ? 'Edit Akun' : 'Tambah Akun')

@section('content')
@include('partials.crumbs', ['items' => [
    ['Kelola Akun', route('manage.users.index')],
    [$editing ? 'Edit ' . $user->username : 'Tambah Akun'],
]])
<div class="page-head"><div><h1>{{ $editing ? 'Edit Akun' : 'Tambah Akun' }}</h1></div></div>

<form method="POST" action="{{ $editing ? route('manage.users.update', $user) : route('manage.users.store') }}" class="card form-card">
    @csrf
    @if ($editing) @method('PUT') @endif

    @if ($errors->any())
        <div class="alert alert-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="form-grid">
        <label class="field">
            <span>Nama</span>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" placeholder="Contoh: Admin AJT" required maxlength="100">
        </label>

        <label class="field">
            <span>Username <small class="muted">(huruf kecil, tanpa spasi)</small></span>
            <input type="text" name="username" value="{{ old('username', $user->username) }}" placeholder="Contoh: admin.ajt" required maxlength="50" pattern="[a-z0-9._\-]+">
        </label>

        <label class="field full">
            <span>Role</span>
            <select name="akses" required>
                <option value="">— Pilih role —</option>
                @foreach (\App\Models\User::roleOptions() as $key => $label)
                    <option value="{{ $key }}" @selected(old('akses', $user->roleOption()) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        <label class="field full">
            <span>{{ $editing ? 'Reset password' : 'Password' }} <small class="muted">(minimal 8 karakter{{ $editing ? ', kosongkan jika tidak diubah' : '' }})</small></span>
            @include('partials.password-input', ['name' => 'password', 'minlength' => 8, 'autocomplete' => 'new-password', 'required' => ! $editing])
        </label>
    </div>

    <p class="muted small">
        <strong>Superadmin:</strong> mengelola dokumen semua bidang, akun, jenis klasifikasi dokumen, dan riwayat.
        <strong>Sekretariat / AJT / MRLL / PPJ:</strong> mengelola dokumen di bidang tersebut saja. Semua akun bisa melihat dan mengunduh dokumen semua bidang.
    </p>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-ghost" href="{{ route('manage.users.index') }}">Batal</a>
    </div>
</form>
@endsection
