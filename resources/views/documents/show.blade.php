@extends('layouts.app')
@section('title', $document->title)

@section('content')
@include('partials.crumbs', ['items' => [
    [$document->unit->bidangLabel(), route('units.bidang', [$document->unit->bidang, $document->year])],
    [$document->unit->name . ' ' . $document->year, route('units.show', [$document->unit, $document->year])],
    [$document->classification->name, route('units.classification', [$document->unit, $document->year, $document->classification])],
    [$document->title],
]])

<div class="page-head">
    <div>
        <h1>{{ $document->title }}</h1>
        <p class="muted">
            {{ $document->unit->bidangLabel() }} · {{ $document->unit->name }} · {{ $document->classification->name }} · {{ $document->year }}<br>
            Diupload oleh <strong>{{ $document->user->name ?? 'akun terhapus' }}</strong> pada {{ $document->created_at->format('d/m/Y H:i') }}
            @if ($document->updated_at->gt($document->created_at))
                · terakhir diubah {{ $document->updated_at->format('d/m/Y H:i') }}
            @endif
        </p>
    </div>
</div>

<div class="head-actions">
    @if ($document->is_printable)
        <button type="button" class="btn btn-primary" id="printBtn">@include('partials.icon', ['name' => 'printer']) Print</button>
    @endif

    @if ($document->type === 'file')
        <a class="btn btn-success" href="{{ route('documents.download', $document) }}">@include('partials.icon', ['name' => 'download']) Unduh File</a>
    @endif

    <a class="btn btn-ghost" href="{{ $document->source_url }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'external-link']) Buka di tab baru</a>

    @if (auth()->user()->canManage($document->unit))
        <a class="btn btn-warning" id="editBtn" href="{{ route('documents.edit', $document) }}">@include('partials.icon', ['name' => 'pencil']) Edit</a>
        <form method="POST" action="{{ route('documents.destroy', $document) }}"
              data-confirm="Hapus dokumen"
              data-confirm-text="Dokumen “{{ $document->title }}” beserta filenya akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan."
              data-confirm-ok="Hapus">
            @csrf @method('DELETE')
            <button class="btn btn-danger">@include('partials.icon', ['name' => 'trash-2']) Hapus</button>
        </form>
    @endif
</div>

@unless ($document->is_printable)
    <p class="muted small">
        @if ($document->type === 'url')
            Dokumen berupa link. Untuk mencetak, buka di tab baru lalu cetak dari situs asalnya.
        @else
            File Word, Excel, dan PowerPoint tidak bisa dicetak langsung dari aplikasi. Unduh file terlebih dahulu, lalu cetak dari aplikasinya.
        @endif
    </p>
@endunless

<section class="card viewer">
    @if ($document->is_pdf || $document->type === 'url')
        <iframe id="viewerFrame" src="{{ $document->source_url }}" title="{{ $document->title }}"></iframe>
        @if ($document->type === 'url')
            <p class="muted small">Jika dokumen tidak tampil, situs tujuan mungkin menolak ditampilkan di dalam halaman. Gunakan tombol “Buka di tab baru”.</p>
        @endif
    @elseif ($document->is_image)
        <img src="{{ $document->source_url }}" alt="{{ $document->title }}" class="viewer-img">
    @else
        <div class="empty">
            <p>Pratinjau tidak tersedia untuk file <strong>{{ $document->file_name }}</strong>.</p>
            <a class="btn btn-primary" href="{{ route('documents.download', $document) }}">Unduh file</a>
        </div>
    @endif
</section>
@endsection

@if ($document->is_printable)
@push('scripts')
<script>
    document.getElementById('printBtn').addEventListener('click', () => {
        const src = @json($document->source_url);
        @if ($document->is_pdf)
            // Cetak PDF lewat viewer bawaan browser di dalam iframe
            const frame = document.getElementById('viewerFrame');
            try { frame.contentWindow.focus(); frame.contentWindow.print(); }
            catch (e) { window.open(src, '_blank'); }
        @else
            // Cetak gambar saja (tanpa menu dan tombol halaman)
            const f = document.createElement('iframe');
            f.style.cssText = 'position:fixed;width:0;height:0;border:0;right:0;bottom:0';
            document.body.appendChild(f);
            f.contentDocument.write('<html><head><style>@page{margin:1cm}body{margin:0;text-align:center}img{max-width:100%;max-height:100vh}</style></head><body><img></body></html>');
            f.contentDocument.close();
            const img = f.contentDocument.querySelector('img');
            img.onload = () => { f.contentWindow.focus(); f.contentWindow.print(); setTimeout(() => f.remove(), 1000); };
            img.src = src;
        @endif
    });
</script>
@endpush
@endif
