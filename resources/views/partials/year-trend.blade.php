{{--
    Diagram batang "Dokumen per Tahun" (bertumpuk). Batang bisa diklik untuk pindah ke tahun itu.
    Butuh: $trend (dari Document::yearlyTrend), $urls (tahun => url), $year (tahun yang sedang dipilih),
           $groupNoun ("bidang" / "seksi"), $range ([dari, sampai]), $keep (query lain yang ikut dibawa saat ganti rentang)
    Semua tahun di rentang selalu tampil, termasuk yang kosong.
--}}
@include('partials.chartjs')

<section class="card trend-card">
    <div class="trend-head">
        <div>
            <h3>Dokumen per Tahun</h3>
            <p class="muted small">Ditumpuk per {{ $groupNoun }}. Klik batang untuk melihat tahun tersebut.</p>
        </div>

        <div class="trend-tools">
            {{-- Rentang tahun diagram: default 10 tahun ke belakang dari tahun ini --}}
            <form method="GET" action="{{ url()->current() }}" class="trend-range">
                @foreach ($keep as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
                <span>Dari</span>
                <select name="dari" data-yearpicker onchange="this.form.submit()" aria-label="Tahun awal diagram">
                    @foreach (\App\Models\Document::allYearOptions() as $y)
                        <option value="{{ $y }}" @selected($y === $range[0])>{{ $y }}</option>
                    @endforeach
                </select>
                <span>s/d</span>
                <select name="sampai" data-yearpicker onchange="this.form.submit()" aria-label="Tahun akhir diagram">
                    @foreach (\App\Models\Document::allYearOptions() as $y)
                        <option value="{{ $y }}" @selected($y === $range[1])>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
            <div class="trend-total"><strong>{{ number_format($trend['total'], 0, ',', '.') }}</strong><small>dokumen {{ $range[0] }}–{{ $range[1] }}</small></div>
        </div>
    </div>

    <div class="trend-chart"><canvas id="yearTrend"></canvas></div>
    <ul class="trend-legend">
        @foreach ($trend['series'] as $s)
            <li><span class="dot" style="background: {{ $s['color'] }}"></span>{{ $s['label'] }} <strong>{{ number_format(array_sum($s['data']), 0, ',', '.') }}</strong></li>
        @endforeach
    </ul>
</section>

@push('scripts')
<script>
    (() => {
        const trend = @json($trend), urls = @json($urls), selected = {{ (int) $year }};
        const ctx = document.getElementById('yearTrend');
        const fmt = n => n.toLocaleString('id-ID');
        Chart.defaults.locale = 'id-ID';   // angka sumbu & tooltip: 350.000, bukan 350,000

        // Lapisan teratas (yang berisi) tiap tahun: hanya ujung atas tumpukan yang dibulatkan
        const topOf = trend.years.map((_, i) => trend.series.reduce((top, s, k) => s.data[i] > 0 ? k : top, -1));
        const isTop = c => topOf[c.dataIndex] === c.datasetIndex;

        // Tahun terpilih: latar tipis di belakang kolomnya (warna batang tetap penuh semua)
        const highlight = {
            id: 'selectedYear',
            beforeDatasetsDraw(chart) {
                const i = trend.years.indexOf(selected);
                if (i < 0) return;
                const { ctx: g, chartArea: a, scales: { x } } = chart;
                const w = Math.min(x.getPixelForTick(1) - x.getPixelForTick(0) || a.width, a.width) * 0.86;
                g.save();
                g.fillStyle = 'rgba(59, 47, 214, 0.07)';
                g.beginPath();
                g.roundRect(x.getPixelForTick(i) - w / 2, a.top, w, a.bottom - a.top, 8);
                g.fill();
                g.restore();
            },
        };

        new Chart(ctx, {
            type: 'bar',
            plugins: [highlight],
            data: {
                // Label 2 baris: tahun + jumlah dokumen tahun itu
                labels: trend.years.map((y, i) => [String(y), fmt(trend.totals[i]) + ' dok']),
                datasets: trend.series.map(s => ({
                    label: s.label, data: s.data,
                    backgroundColor: s.color,
                    hoverBackgroundColor: s.color,
                    // Celah putih 2px antar lapisan; ujung atas tumpukan dibulatkan, dasar tetap rata
                    borderColor: '#fff',
                    borderWidth: c => ({ top: isTop(c) ? 0 : 2, right: 0, bottom: 0, left: 0 }),
                    borderRadius: c => isTop(c) ? { topLeft: 5, topRight: 5, bottomLeft: 0, bottomRight: 0 } : 0,
                    borderSkipped: false,
                    maxBarThickness: 44,
                })),
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { stacked: true, grid: { display: false },
                         ticks: { font: ctx => ({ family: 'Plus Jakarta Sans', weight: trend.years[ctx.index] === selected ? '700' : '500' }) } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0, font: { family: 'Plus Jakarta Sans' } }, grid: { color: '#eef1f6' } },
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        // Sembunyikan bidang/seksi yang 0. Jika setahun kosong semua, sisakan 1 baris
                        // (tanpa ini tooltip tidak punya isi, error, lalu "macet" setengah transparan).
                        filter: (item, i, all) => item.raw > 0 || (all.every(x => x.raw === 0) && i === 0),
                        callbacks: {
                            title: items => items.length ? 'Tahun ' + trend.years[items[0].dataIndex] : '',
                            // Tahun kosong: tanpa baris bidang (array kosong = kotak warna tidak digambar)
                            label: item => trend.totals[item.dataIndex] === 0
                                ? []
                                : ' ' + item.dataset.label + ': ' + fmt(item.raw),
                            afterBody: items => items.length && trend.totals[items[0].dataIndex] === 0
                                ? 'Belum ada dokumen — klik untuk membuka'
                                : '',
                            footer: items => items.length && trend.totals[items[0].dataIndex] > 0
                                ? 'Total: ' + fmt(trend.totals[items[0].dataIndex]) + ' dokumen'
                                : '',
                        },
                    },
                },
                // Klik di kolom tahun mana pun (bukan hanya batangnya) untuk pindah ke tahun itu
                onClick: (e, els, chart) => {
                    const i = chart.scales.x.getValueForPixel(e.x);
                    const y = trend.years[i];
                    if (y !== undefined && urls[y]) location.href = urls[y];
                },
                onHover: (e, els, chart) => { e.native.target.style.cursor = 'pointer'; },
            },
        });
    })();
</script>
@endpush
