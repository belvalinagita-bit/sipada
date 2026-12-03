@extends('layouts.app')
@section('title', 'Kelola Akun')

@section('content')
@include('partials.crumbs', ['items' => [['Kelola Akun']]])
<div class="page-head">
    <div><h1>Kelola Akun</h1><p class="muted">Tambah, ubah, reset password, nonaktifkan, atau hapus akun.</p></div>
    <a class="btn btn-primary" href="{{ route('manage.users.create') }}">@include('partials.icon', ['name' => 'plus']) Tambah Akun</a>
</div>

<section class="card list-card">
    <x-list-toolbar prefix="user" :q="$q" placeholder="Cari nama atau username…" :shown="$users->count()"
                    :total="$total" :limit="$limit" :limits="$limits">
        <x-filter-select name="role" label="Role" all="Semua role" :options="\App\Models\User::roleOptions()" :value="$role" />
        <x-filter-select name="status" label="Status" all="Semua status" :options="\App\Http\Controllers\Manage\UserController::STATUSES" :value="$status" />
    </x-list-toolbar>

    @include('partials.bulkbar', [
        'id' => 'bulkUsers', 'action' => route('manage.users.destroyMany'), 'noun' => 'akun',
        'text' => 'Akun berikut akan dihapus secara permanen. Dokumen yang pernah diunggah akun-akun ini tetap tersimpan.',
    ])

    <table class="table">
        <thead><tr>
            <th class="col-check"><input type="checkbox" class="check-all" data-for="bulkUsers" title="Pilih semua yang sedang tampil (kecuali akun Anda sendiri)" aria-label="Pilih semua"></th>
            <th>Nama</th><th style="width:200px">Username</th><th style="width:150px">Role</th><th style="width:220px">Status</th><th class="num" style="width:160px">Aksi</th>
        </tr></thead>
        <tbody id="userRows">
            @include('manage.users._rows')
        </tbody>
    </table>

    <x-list-status prefix="user" :total="$total" :has-more="$hasMore" :filtered="$q !== '' || $role || $status"
                   done="Semua akun sudah ditampilkan" empty="Belum ada akun." no-match="Tidak ada akun yang cocok." />
</section>
@endsection

@include('partials.infinite-scroll')
