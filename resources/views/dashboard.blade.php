@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="muted">Ringkasan jumlah data per unit kerja — tahun {{ $year }}</p>
    </div>
    <form method="GET" class="year-filter">
        {{-- Rentang diagram tetap terbawa saat ganti tahun --}}
        @foreach ($rangeQuery as $k => $v)
            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endforeach
        <label>Tahun
            <select name="tahun" onchange="this.form.submit()" data-yearpicker>
                @foreach ($years as $y)
                    <option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>
                @endforeach
            </select>
        </label>
    </form>
</div>

<div class="stat-grid">
    @foreach ($units as $u)
        <a href="{{ route('units.show', [$u, $year]) }}" class="stat-card" style="--c: {{ $u->color }}">
            <span class="stat-badge">{{ $u->bidangLabel() }}</span>
            <span class="stat-num">{{ number_format($u->documents_count) }}</span>
            <span class="stat-label">Jumlah data {{ $u->name }}</span>
        </a>
    @endforeach
</div>

@include('partials.doc-panels')
@include('partials.year-trend', ['trend' => $trend, 'urls' => $trendUrls, 'groupNoun' => 'bidang', 'keep' => ['tahun' => $year]])

{{-- Riwayat Aktivitas terbaru (khusus Superadmin): 6 data, selebihnya di halaman Riwayat Aktivitas --}}
@if ($activity)
    <section class="card list-card activity-panel">
        <div class="panel-head">
            <h3>Riwayat Aktivitas</h3>
            <p class="muted">Upload, edit, dan hapus dokumen terbaru.</p>
        </div>
        <table class="table">
            <thead><tr><th style="width:120px">Waktu</th><th style="width:180px">Pengguna</th><th style="width:90px">Aksi</th><th>Keterangan</th></tr></thead>
            <tbody>
                @include('manage.activity._rows', ['logs' => $activity, 'existing' => $activityExisting])
            </tbody>
        </table>
        @if ($activity->isEmpty())
            <p class="empty">Belum ada aktivitas.</p>
        @elseif ($activityMore)
            <div class="panel-foot">
                <a class="btn btn-ghost btn-sm load-more" href="{{ route('manage.activity.index') }}">
                    Lihat lebih banyak @include('partials.icon', ['name' => 'chevron-right'])
                </a>
            </div>
        @endif
    </section>
@endif
@endsection
