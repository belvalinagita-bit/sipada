@extends('layouts.app')
@section('title', 'Ganti Password')

@section('content')
@include('partials.crumbs', ['items' => [['Ganti Password']]])
<div class="page-head"><div><h1>Ganti Password</h1><p class="muted">{{ auth()->user()->name }} ({{ auth()->user()->username }})</p></div></div>

<form method="POST" action="{{ route('account.password.update') }}" class="card form-card narrow">
    @csrf
    @method('PUT')

    @if ($errors->any())
        <div class="alert alert-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="form-grid one">
        <label class="field">
            <span>Password lama</span>
            @include('partials.password-input', ['name' => 'current_password', 'required' => true, 'autocomplete' => 'current-password'])
        </label>
        <label class="field">
            <span>Password baru <small class="muted">(minimal 8 karakter)</small></span>
            @include('partials.password-input', ['name' => 'password', 'required' => true, 'minlength' => 8, 'autocomplete' => 'new-password'])
        </label>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Simpan Password</button>
        <a class="btn btn-ghost" href="{{ route('dashboard') }}">Batal</a>
    </div>
</form>
@endsection
