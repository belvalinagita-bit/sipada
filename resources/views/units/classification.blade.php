@extends('layouts.app')
@section('title', $classification->name)

@section('content')
@include('partials.crumbs', ['items' => [
    [$unit->bidangLabel(), route('units.bidang', [$unit->bidang, $year])],
    [$unit->name . ' ' . $year, route('units.show', [$unit, $year])],
    [$classification->name],
]])

<div class="page-head">
    <div>
        <h1>{{ $classification->name }}</h1>
        <p class="muted">{{ $unit->name }} · {{ $year }}</p>
    </div>
    <div class="head-tools">
        @include('partials.year-switch', ['route' => 'units.classification', 'params' => [$unit], 'after' => [$classification]])
        @if (auth()->user()->canManage($unit) && $classification->is_active)
            <a class="btn btn-primary" href="{{ route('documents.create', ['unit' => $unit->slug, 'jenis' => $classification->slug, 'tahun' => $year]) }}">@include('partials.icon', ['name' => 'plus']) Tambah Data</a>
        @endif
    </div>
</div>

<section class="card list-card">
    <x-list-toolbar prefix="doc" :q="$q" placeholder="Cari judul dokumen…" :shown="$documents->count()"
                    :total="$total" :limit="$limit" :limits="$limits">
        <x-filter-select name="tipe" label="Tipe" all="Semua tipe" rows="7"
                         :options="collect(\App\Models\Document::KINDS)->map(fn ($k) => $k[0])->all()" :value="$tipe" />
    </x-list-toolbar>

    @php($canManage = auth()->user()->canManage($unit))
    @if ($canManage)
        @include('partials.bulkbar', [
            'id' => 'bulkDocs', 'action' => route('documents.destroyMany'), 'noun' => 'dokumen',
            'text' => 'Dokumen berikut beserta filenya akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.',
        ])
    @endif

    <table class="table">
        <thead><tr>
            @if ($canManage)
                <th class="col-check"><input type="checkbox" class="check-all" data-for="bulkDocs" title="Pilih semua yang sedang tampil" aria-label="Pilih semua"></th>
            @endif
            <th style="width:60px">No</th><th>Judul</th><th style="width:130px">Tipe</th><th class="num" style="width:150px">Tahun Dokumen</th>
            @if ($canManage)<th class="num" style="width:110px">Aksi</th>@endif
        </tr></thead>
        <tbody id="docRows">
            @include('units._classification-rows', ['offset' => 0])
        </tbody>
    </table>

    <x-list-status prefix="doc" :total="$total" :has-more="$hasMore" :filtered="$q !== '' || $tipe"
                   done="Semua dokumen sudah ditampilkan" empty="Belum ada dokumen." no-match="Tidak ada dokumen yang cocok." />
</section>
@endsection

@include('partials.infinite-scroll')
