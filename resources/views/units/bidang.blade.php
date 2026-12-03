@extends('layouts.app')
@section('title', 'Bidang ' . $label . ' ' . $year)

@section('content')
@include('partials.crumbs', ['items' => [[$label . ' ' . $year]]])

<div class="page-head">
    <div>
        <h1>Bidang {{ $label }}</h1>
        <p class="muted">{{ $units->count() }} seksi · jumlah dokumen tahun {{ $year }}</p>
    </div>
    <div class="head-tools">
        @include('partials.year-switch', ['route' => 'units.bidang', 'params' => [$bidang], 'query' => $rangeQuery])
    </div>
</div>

<div class="stat-grid">
    @foreach ($units as $u)
        <a href="{{ route('units.show', [$u, $year]) }}" class="stat-card" style="--c: {{ $u->color }}">
            <span class="stat-badge">{{ $label }}</span>
            <span class="stat-num">{{ number_format($u->documents_count) }}</span>
            <span class="stat-label">{{ $u->name }}</span>
        </a>
    @endforeach
</div>

@include('partials.doc-panels')
@include('partials.year-trend', ['trend' => $trend, 'urls' => $trendUrls, 'groupNoun' => 'seksi', 'keep' => []])
@endsection
