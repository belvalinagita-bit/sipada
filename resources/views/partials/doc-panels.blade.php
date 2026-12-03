{{--
    Panel "Komposisi Data per Unit" (donut + legend) dan "Data Terbaru".
    Dipakai di Dashboard (semua seksi) dan halaman Bidang (seksi di bidang itu saja).
    Butuh: $units (dengan documents_count), $total, $recent, $year
--}}
<div class="grid-2">
    <section class="card">
        <h3>Komposisi Data per Unit</h3>
        <div class="chart-wrap">
            @if ($total > 0)
                <canvas id="donut"></canvas>
                <div class="chart-center"><strong>{{ number_format($total, 0, ',', '.') }}</strong><small>dokumen</small></div>
            @else
                <p class="empty">Belum ada data pada tahun {{ $year }}.</p>
            @endif
        </div>

        {{-- Legend HTML (bukan bawaan Chart.js) supaya susunannya selalu rapi dan tidak terpotong --}}
        <ul class="chart-legend">
            @foreach ($units as $u)
                <li>
                    <a href="{{ route('units.show', [$u, $year]) }}">
                        <span class="dot" style="background: {{ $u->color }}"></span>
                        <span class="legend-name">{{ $u->name }}</span>
                        <span class="legend-num">{{ number_format($u->documents_count, 0, ',', '.') }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="card">
        <h3>Data Terbaru</h3>
        @if ($recent->isEmpty())
            <p class="empty">Belum ada dokumen.</p>
        @else
            @include('partials.recent-rows')
            {{-- Buka halaman Data Terbaru (semua dokumen, dimuat saat di-scroll seperti Riwayat) --}}
            @if ($recentMore)
                <a class="btn btn-ghost btn-sm load-more" href="{{ route('documents.recent', array_filter(['bidang' => $bidang ?? null])) }}">
                    Lihat lebih banyak @include('partials.icon', ['name' => 'chevron-right'])
                </a>
            @endif
        @endif
    </section>
</div>

@if ($total > 0)
@include('partials.chartjs')
@endif
@push('scripts')
@if ($total > 0)
<script>
    new Chart(document.getElementById('donut'), {
        type: 'doughnut',
        data: {
            labels: @json($units->pluck('name')),
            datasets: [{ data: @json($units->pluck('documents_count')), backgroundColor: @json($units->pluck('color')), borderWidth: 3, borderColor: '#fff', hoverOffset: 8 }]
        },
        options: { cutout: '68%', maintainAspectRatio: true, aspectRatio: 1, plugins: { legend: { display: false } } }
    });
</script>
@endif
@endpush
