{{-- Baris-baris "Data Terbaru". Butuh: $recent --}}
@foreach ($recent as $d)
    <a href="{{ route('documents.show', $d) }}" class="recent">
        <span class="dot" style="background: {{ $d->unit->color }}"></span>
        <span class="recent-main">
            <strong>{{ $d->title }}</strong>
            <small>{{ $d->unit->name }} · {{ $d->classification->name }} · {{ $d->year }} · oleh {{ $d->user->name ?? 'akun terhapus' }}</small>
        </span>
        <small class="muted nowrap">{{ $d->created_at->diffForHumans() }}</small>
    </a>
@endforeach
