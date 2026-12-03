<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class Document extends Model
{
    /** Ukuran maksimal file upload (MB). Dicek di browser sebelum dikirim, dan dicek lagi di server. */
    public const MAX_UPLOAD_MB = 10;

    /** Ekstensi file yang boleh diupload. */
    public const UPLOAD_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];

    /** Tahun paling awal yang bisa dipilih di form upload dan dropdown tahun halaman (untuk mengarsipkan dokumen lama). */
    public const ARCHIVE_START = 2015;

    protected $fillable = ['unit_id', 'classification_id', 'user_id', 'title', 'type', 'file_path', 'file_name', 'url', 'year'];

    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function classification(): BelongsTo { return $this->belongsTo(Classification::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    /** Kunci versi cache rekap dokumen; dinaikkan oleh flushStatsCache() supaya SEMUA cache rekap lama tidak terpakai. */
    public const CACHE_VERSION_KEY = 'documents.cache_version';

    /** Tahun tertua yang sudah dihitung (disimpan selama proses berjalan, direset saat ada perubahan dokumen). */
    private static ?int $oldestYearMemo = null;

    /**
     * Saat dokumen ditambah/diubah/dihapus, cukup buang rekap TAHUN yang terdampak
     * (tahun dokumen itu, dan tahun lamanya jika tahunnya diganti). Tahun lain tetap memakai cache,
     * jadi dengan jutaan data, upload satu dokumen tidak membuat seluruh diagram dihitung ulang.
     */
    protected static function booted(): void
    {
        $forget = function (Document $doc) {
            self::$oldestYearMemo = null;
            foreach (array_unique(array_filter([(int) $doc->year, (int) $doc->getOriginal('year')])) as $year) {
                Cache::forget(self::unitCountsKey($year));
            }
            Cache::forget(self::unitYearsKey());
        };
        static::saved($forget);
        static::deleted($forget);
    }

    /** Hapus semua cache rekap dokumen (mis. setelah tabel diubah langsung lewat SQL). */
    public static function flushStatsCache(): void
    {
        self::$oldestYearMemo = null;
        Cache::forever(self::CACHE_VERSION_KEY, (int) Cache::get(self::CACHE_VERSION_KEY, 0) + 1);
    }

    private static function unitCountsKey(int $year): string
    {
        return 'documents.unit_counts.v' . (int) Cache::get(self::CACHE_VERSION_KEY, 0) . ".{$year}";
    }

    /**
     * Jumlah dokumen per seksi pada satu tahun: [unit_id => jumlah].
     * Dipakai kartu jumlah di Dashboard & halaman Bidang serta diagram per tahun.
     * Cukup membaca index (year, unit_id) dan hasilnya di-cache per tahun.
     *
     * @return array<int, int>
     */
    public static function unitCountsForYear(int $year): array
    {
        return Cache::remember(self::unitCountsKey($year), now()->addWeek(), fn () => static::query()
            ->where('year', $year)
            ->selectRaw('unit_id, count(*) as n')
            ->groupBy('unit_id')
            ->pluck('n', 'unit_id')
            ->map(fn ($n) => (int) $n)
            ->all());
    }

    /**
     * Tahun dokumen tertua. Dihitung sekali saja (dipakai menu, dropdown, form, diagram dalam satu halaman),
     * dan cepat karena kolom year ber-index. Direset otomatis saat dokumen ditambah/diubah/dihapus.
     */
    public static function oldestYear(): int
    {
        return self::$oldestYearMemo ??= (int) static::query()->min('year');
    }

    private static function unitYearsKey(): string
    {
        return 'documents.unit_years.v' . (int) Cache::get(self::CACHE_VERSION_KEY, 0);
    }

    /**
     * Tahun yang punya dokumen, per seksi: [unit_id => [tahun terbaru, ..., terlama]].
     * Dipakai submenu tahun di menu atas. DISTINCT (year, unit_id) cukup melompati index (year, unit_id),
     * jadi tetap cepat walau datanya jutaan; hasilnya di-cache dan dibuang saat ada upload/edit/hapus.
     *
     * @return array<int, int[]>
     */
    public static function unitYears(): array
    {
        return Cache::remember(self::unitYearsKey(), now()->addWeek(), function () {
            $map = [];
            foreach (static::query()->select('year', 'unit_id')->distinct()->orderByDesc('year')->toBase()->get() as $r) {
                $map[(int) $r->unit_id][] = (int) $r->year;
            }

            return $map;
        });
    }

    /**
     * Pilihan tahun untuk pemilih tahun di halaman: tahun yang punya data + tahun yang sedang dibuka
     * (supaya tahun kosong yang dibuka dari diagram/URL tetap tampil terpilih), terbaru di atas.
     *
     * @param  int[]  $years
     * @return int[]
     */
    public static function pickerYears(array $years, int $selected): array
    {
        $years[] = $selected;
        $years = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    /** Tahun yang punya dokumen di seksi-seksi tertentu (gabungan), terbaru di atas. */
    public static function yearsForUnits(iterable $unitIds): array
    {
        $map = self::unitYears();
        $years = [];
        foreach ($unitIds as $id) {
            array_push($years, ...($map[$id] ?? []));
        }
        $years = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    /**
     * Tahun untuk DASHBOARD: hanya tahun yang punya dokumen, terbaru di atas.
     * Jika belum ada dokumen sama sekali, tahun ini saja.
     */
    public static function yearOptions(): array
    {
        return self::yearsForUnits(array_keys(self::unitYears())) ?: [now()->year];
    }

    /** Berapa tahun ke depan yang bisa dipilih (mis. 4 = sampai 2030 jika sekarang 2026). */
    public const FUTURE_YEARS = 4;

    /**
     * Tahun untuk FORM upload/edit, pilihan "Dari – s/d" diagram, dan DROPDOWN tahun di halaman bidang/seksi:
     * dari 2015 (atau tahun dokumen tertua jika lebih awal) sampai FUTURE_YEARS tahun ke depan.
     * Dipakai supaya dokumen arsip lama tetap bisa diinput, dan tahun kosong tetap bisa dibuka.
     */
    public static function allYearOptions(): array
    {
        $end = now()->year + self::FUTURE_YEARS;
        $oldest = self::oldestYear();
        $start = $oldest ? min($oldest, self::ARCHIVE_START) : self::ARCHIVE_START;

        // Dibulatkan ke kelipatan 12 supaya pemilih tahun (grid 12 per halaman) selalu penuh,
        // mis. 2027–2016 lalu 2015–2004.
        $count = (int) ceil(($end - $start + 1) / 12) * 12;

        return range($end, $end - $count + 1);
    }

    /** Jumlah tahun default di diagram, berakhir di tahun ini (mis. 10 tahun = 2017–2026). */
    public const TREND_YEARS = 10;

    /**
     * Rentang tahun diagram dari parameter ?dari=&sampai= (boleh kosong).
     * Default: 10 tahun yang berakhir di tahun ini (mis. 2017–2026). Tahun depan tetap bisa dipilih manual. Nilai di luar pilihan tahun dipangkas; jika terbalik ditukar.
     *
     * @return array{0: int, 1: int}
     */
    public static function trendRange($from = null, $to = null): array
    {
        $options = self::allYearOptions();
        $min = min($options);
        $max = max($options);
        $clamp = fn ($y) => max($min, min((int) $y, $max));

        $to = $to ? $clamp($to) : $clamp(now()->year);
        $from = $from ? $clamp($from) : $clamp($to - (self::TREND_YEARS - 1));

        return $from <= $to ? [$from, $to] : [$to, $from];
    }

    /**
     * Data diagram "Dokumen per Tahun" untuk rentang $from–$to. Semua tahun di rentang tampil, termasuk yang kosong.
     * - Tanpa $bidang : ditumpuk per bidang (Dashboard).
     * - Dengan $bidang: ditumpuk per seksi di bidang itu (halaman Bidang).
     *
     * @return array{years: int[], series: array<int, array{label: string, color: string, data: int[]}>, totals: int[], total: int}
     */
    public static function yearlyTrend(?string $bidang = null, ?int $from = null, ?int $to = null): array
    {
        [$from, $to] = self::trendRange($from, $to);
        $units = Unit::orderBy('sort')->get();
        $years = range($from, $to);

        // Rekap per (tahun, seksi) diambil dari cache per tahun (lihat unitCountsForYear),
        // lalu digabung per bidang (Dashboard) atau per seksi (halaman Bidang).
        $bidangOf = $units->pluck('bidang', 'id');
        $sum = [];
        foreach ($years as $year) {
            foreach (self::unitCountsForYear($year) as $unitId => $n) {
                if ($bidang && ($bidangOf[$unitId] ?? null) !== $bidang) {
                    continue;
                }
                $grp = $bidang ? $unitId : ($bidangOf[$unitId] ?? null);
                if ($grp !== null) {
                    $sum[$grp][$year] = ($sum[$grp][$year] ?? 0) + $n;
                }
            }
        }

        $count = fn ($grp, $year) => (int) ($sum[$grp][$year] ?? 0);

        $groups = $bidang
            ? $units->where('bidang', $bidang)->map(fn ($u) => ['key' => $u->id, 'label' => $u->name, 'color' => $u->color])
            : collect(Unit::BIDANG)->map(fn ($label, $key) => ['key' => $key, 'label' => $label, 'color' => Unit::BIDANG_COLORS[$key] ?? '#94a3b8'])->values();

        $series = $groups->map(fn ($g) => [
            'label' => $g['label'],
            'color' => $g['color'],
            'data'  => array_map(fn ($y) => $count($g['key'], $y), $years),
        ])->values()->all();

        $totals = array_map(fn ($i) => array_sum(array_column(array_column($series, 'data'), $i)), array_keys($years));

        return ['years' => $years, 'series' => $series, 'totals' => $totals, 'total' => array_sum($totals)];
    }

    /** Jumlah dokumen di panel "Data Terbaru" (Dashboard & halaman Bidang). */
    public const RECENT_PANEL = 6;

    /** Tipe dokumen untuk filter: kunci => [label, ekstensi file] (link = dokumen berupa URL). */
    public const KINDS = [
        'pdf'    => ['PDF', ['pdf']],
        'word'   => ['Word', ['doc', 'docx']],
        'excel'  => ['Excel', ['xls', 'xlsx']],
        'ppt'    => ['PowerPoint', ['ppt', 'pptx']],
        'image'  => ['Image', ['jpg', 'jpeg', 'png']],
        'link'   => ['Link', []],
    ];

    /**
     * Kunci tipe dokumen ini (pdf, word, excel, ppt, image, link).
     * Upload hanya menerima UPLOAD_EXTENSIONS, yang semuanya tercakup di KINDS, jadi selalu salah satunya.
     */
    public function getKindAttribute(): ?string
    {
        if ($this->type === 'url') {
            return 'link';
        }
        $ext = strtolower(pathinfo($this->file_path ?? '', PATHINFO_EXTENSION));
        foreach (self::KINDS as $key => [, $exts]) {
            if (in_array($ext, $exts, true)) {
                return $key;
            }
        }

        return null;
    }

    /** Label tipe dokumen ini (PDF, Word, Excel, PowerPoint, Image, Link). */
    public function getKindLabelAttribute(): string
    {
        return self::KINDS[$this->kind][0] ?? 'File';
    }

    /** Hanya dokumen bertipe tertentu: satu atau beberapa kunci KINDS (kunci tidak dikenal diabaikan). */
    public function scopeOfKind($query, string|array|null $kinds)
    {
        $kinds = array_values(array_intersect((array) $kinds, array_keys(self::KINDS)));
        if (! $kinds) {
            return $query;
        }

        return $query->where(function ($q) use ($kinds) {
            foreach ($kinds as $kind) {
                if ($kind === 'link') {
                    $q->orWhere('type', 'url');
                    continue;
                }
                $q->orWhere(fn ($f) => $f->where('type', 'file')->where(function ($e) use ($kind) {
                    foreach (self::KINDS[$kind][1] as $ext) {
                        $e->orWhere('file_path', 'like', "%.{$ext}");
                    }
                }));
            }
        });
    }

    /**
     * Daftar dokumen urut upload terbaru (panel & halaman "Data Terbaru").
     * Filter (semua opsional, masing-masing satu nilai atau array beberapa nilai):
     * bidang, tipe (kunci KINDS), tahun, user (id pengunggah); q (cari judul).
     */
    public static function recentQuery(array $f = [])
    {
        return static::with(['unit', 'classification', 'user'])
            ->when($f['bidang'] ?? null, fn ($q, $b) => $q->whereIn('unit_id', Unit::whereIn('bidang', (array) $b)->select('id')))
            ->when($f['tahun'] ?? null, fn ($q, $y) => $q->whereIn('year', (array) $y))
            ->when($f['user'] ?? null, fn ($q, $u) => $q->whereIn('user_id', (array) $u))
            ->when($f['q'] ?? null, fn ($q, $s) => $q->where('title', 'like', '%' . addcslashes($s, '%_\\') . '%'))
            ->ofKind($f['tipe'] ?? null)
            ->latest()->latest('id');   // id sebagai penentu urutan jika waktu upload sama
    }

    /**
     * Potongan "Data Terbaru" mulai dari data ke-(offset+1).
     * Mengambil 1 baris ekstra hanya untuk tahu apakah masih ada data berikutnya.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: bool}
     */
    public static function recentSlice(array $filters = [], int $offset = 0, int $limit = self::RECENT_PANEL): array
    {
        $rows = self::recentQuery($filters)->skip($offset)->take($limit + 1)->get();

        return [$rows->take($limit), $rows->count() > $limit];
    }

    /**
     * Jumlah dokumen untuk filter "Data Terbaru". Jika filternya hanya bidang dan/atau tahun,
     * diambil dari rekap per tahun yang di-cache (cepat walau jutaan data); selain itu dihitung langsung.
     */
    public static function recentCount(array $f = []): int
    {
        if (empty($f['tipe']) && empty($f['user']) && empty($f['q'])) {
            return self::totalCount($f['bidang'] ?? null, $f['tahun'] ?? null);
        }

        return self::recentQuery($f)->reorder()->count();
    }

    /**
     * Total dokumen (opsional bidang dan/atau tahun, satu atau beberapa) dari rekap per tahun yang di-cache,
     * jadi tidak perlu menghitung ulang jutaan baris setiap halaman dibuka.
     */
    public static function totalCount(string|array|null $bidang = null, int|array|null $year = null): int
    {
        $unitIds = Unit::when($bidang, fn ($q) => $q->whereIn('bidang', (array) $bidang))->pluck('id')->flip();
        $years = $year ? (array) $year : self::yearsForUnits($unitIds->keys());
        $total = 0;
        foreach ($years as $year) {
            foreach (self::unitCountsForYear($year) as $unitId => $n) {
                $total += isset($unitIds[$unitId]) ? $n : 0;
            }
        }

        return $total;
    }

    /**
     * Folder penyimpanan file: documents/{tahun}/{slug-seksi}.
     * Bidang dan jenis data sengaja tidak dijadikan folder karena bisa berubah (PKB pindah bidang, jenis data bisa diganti nama).
     */
    public static function storageDir(int $year, Unit $unit): string
    {
        return "documents/{$year}/{$unit->slug}";
    }

    /** Lokasi file yang seharusnya, sesuai tahun dan seksi dokumen saat ini. */
    public function expectedFilePath(): ?string
    {
        return $this->file_path
            ? self::storageDir((int) $this->year, $this->unit) . '/' . basename($this->file_path)
            : null;
    }

    public function getSourceUrlAttribute(): ?string
    {
        // File lewat route yang wajib login, bukan URL publik /storage/...
        return $this->type === 'url' ? $this->url : ($this->file_path ? route('documents.file', $this) : null);
    }

    public function getIsPdfAttribute(): bool
    {
        return $this->type === 'file' && str_ends_with(strtolower($this->file_path ?? ''), '.pdf');
    }

    public function getIsImageAttribute(): bool
    {
        return $this->type === 'file' && (bool) preg_match('/\.(jpe?g|png)$/i', $this->file_path ?? '');
    }

    /** Hanya PDF dan gambar yang bisa dicetak langsung dari aplikasi. */
    public function getIsPrintableAttribute(): bool
    {
        return $this->is_pdf || $this->is_image;
    }
}
