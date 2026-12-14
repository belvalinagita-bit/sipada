<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Inject dokumen DUMMY untuk uji coba / demo. Bisa dijalankan berulang: setiap kali jalan MENAMBAH dokumen baru.
 *
 *   php artisan documents:inject              -> tambah 500 dokumen, tahun acak 2015 s/d tahun ini
 *   php artisan documents:inject 5000         -> tambah 5000 dokumen (sama dengan --total=5000)
 *   php artisan documents:inject --total=100000 --link -> sangat banyak, semua berupa link (tanpa file, paling cepat)
 *   php artisan documents:inject --total=1000 --from=2018 --to=2026 -> hanya tahun 2018-2026 (wajib berdua)
 *   php artisan documents:inject --info       -> lihat jumlah dokumen dummy & asli
 *   php artisan documents:clear               -> hapus SEMUA dokumen dummy beserta filenya (dokumen asli tidak disentuh)
 *
 * Dokumen dummy dikenali dari:
 *   - file : nama file di storage diawali "DUMMY-" (storage/app/private/documents/{tahun}/{slug-seksi}/DUMMY-xxxx.pdf)
 *   - link : alamatnya diawali https://example.com/sipada-dummy/
 * Upload asli dari aplikasi tidak pernah memakai pola itu, jadi documents:clear aman untuk data asli.
 *
 * Isi file: PDF dibuat langsung oleh kode ini (tanpa library), sedangkan dokumen gambar/lainnya memakai SALINAN
 * file di public/images (logo yang memang ikut di git, jadi pasti ada di setiap instalasi). Taruh file lain
 * berekstensi yang boleh diupload (pdf, docx, xlsx, ...) di sana dan otomatis ikut dipakai. File aslinya tidak diubah.
 * Panduan lengkap: docs/CARA PASANG INJECT DUMMY.md
 */
class InjectDocuments extends Command
{
    protected $signature = 'documents:inject
        {jumlah? : Jumlah dokumen dummy (default 500), sama dengan --total}
        {--total= : Jumlah dokumen dummy (default 500), sama dengan menulis angkanya langsung}
        {--from= : Tahun paling awal, wajib bersama --to (tanpa keduanya: tahun acak 2015 s/d tahun ini)}
        {--to= : Tahun paling akhir, wajib bersama --from}
        {--link : Semua dokumen berupa link tanpa file (paling cepat untuk data sangat banyak)}
        {--info : Hanya tampilkan jumlah dokumen dummy dan asli}
        {--force : Lewati pertanyaan konfirmasi}';

    protected $description = 'Tambah dokumen dummy untuk uji coba (bisa berulang). Hapus semua dummy: documents:clear';

    /** Penanda dokumen dummy. Nama file hasil upload asli selalu 40 huruf/angka acak, tidak pernah memakai "-". */
    public const FILE_MARK = 'DUMMY-';
    public const URL_BASE = 'https://example.com/sipada-dummy/';

    private const DISK = 'local';
    private const CHUNK = 500;

    private const PERIODS = ['', '', '', '', 'Triwulan I', 'Triwulan II', 'Triwulan III', 'Triwulan IV',
        'Semester I', 'Semester II', 'Bulan Januari', 'Bulan April', 'Bulan Juli', 'Bulan Oktober', 'Revisi'];

    public function handle(): int
    {
        if ($this->option('info')) {
            $this->showInfo();

            return self::SUCCESS;
        }

        return $this->inject();
    }

    /** Query semua dokumen dummy (dipakai --info dan documents:clear). */
    public static function dummyQuery()
    {
        return Document::query()->where(fn ($q) => $q
            ->where(fn ($f) => $f->where('type', 'file')->where('file_path', 'like', '%/' . self::FILE_MARK . '%'))
            ->orWhere(fn ($u) => $u->where('type', 'url')->where('url', 'like', self::URL_BASE . '%')));
    }

    private function showInfo(): void
    {
        $total = Document::count();
        $dummy = self::dummyQuery()->count();

        $this->table(['Dokumen', 'Jumlah'], [
            ['Dummy', number_format($dummy, 0, ',', '.')],
            ['Asli', number_format($total - $dummy, 0, ',', '.')],
            ['Total', number_format($total, 0, ',', '.')],
        ]);
    }

    private function inject(): int
    {
        $arg = $this->argument('jumlah');
        $opt = $this->option('total');
        if ($arg !== null && $opt !== null && $arg !== $opt) {
            $this->error("Jumlah ditulis dua kali dan berbeda ({$arg} dan --total={$opt}). Pakai salah satu saja.");

            return self::FAILURE;
        }
        $total = $arg ?? $opt ?? '500';
        $jumlah = ctype_digit((string) $total) ? (int) $total : 0;
        if ($jumlah < 1) {
            $this->error('Jumlah harus angka lebih dari 0, mis. php artisan documents:inject 1000 (atau --total=1000)');

            return self::FAILURE;
        }

        // --from & --to harus diisi berdua, atau tidak sama sekali (tahun acak dari ARCHIVE_START s/d tahun ini)
        $from = $this->option('from');
        $to = $this->option('to');
        if (($from === null) !== ($to === null)) {
            $this->error('--from dan --to harus diisi keduanya, mis. php artisan documents:inject --total=500 --from=2018 --to=2026'
                . ' (atau kosongkan keduanya untuk tahun acak ' . Document::ARCHIVE_START . '-' . now()->year . ').');

            return self::FAILURE;
        }
        if ($from === null) {
            [$dari, $sampai] = [Document::ARCHIVE_START, now()->year];
        } else {
            if (! ctype_digit((string) $from) || ! ctype_digit((string) $to)) {
                $this->error('--from dan --to harus berupa tahun, mis. --from=2018 --to=2026');

                return self::FAILURE;
            }
            [$dari, $sampai] = [(int) $from, (int) $to];
            if ($dari > $sampai) {
                $this->error("--from ({$dari}) tidak boleh lebih besar dari --to ({$sampai}).");

                return self::FAILURE;
            }
            if ($dari < 1900 || $sampai > 2100) {
                $this->error('Tahun harus di antara 1900 dan 2100.');

                return self::FAILURE;
            }
        }

        $units = Unit::with(['classifications' => fn ($q) => $q->where('is_active', true)])->get()
            ->filter(fn ($u) => $u->classifications->isNotEmpty())->values();
        if ($units->isEmpty()) {
            $this->error('Belum ada seksi / jenis data aktif. Jalankan dulu: php artisan db:seed');

            return self::FAILURE;
        }

        $superadmin = User::where('role', 'superadmin')->value('id');
        $adminOf = User::where('role', 'admin')->pluck('id', 'bidang');
        $linkOnly = (bool) $this->option('link');
        $samples = $linkOnly ? [] : self::sampleFiles();
        $sampleCache = [];

        $total = Document::count();
        $asli = $total - self::dummyQuery()->count();
        $this->table(['Rencana', ''], [
            ['Tambah dokumen dummy', number_format($jumlah, 0, ',', '.')],
            ['Tahun', "{$dari} - {$sampai}"],
            ['Isi', match (true) {
                $linkOnly => 'semua link (tanpa file)',
                (bool) $samples => '~25% link, ~45% PDF, ~30% salinan file public/images ('
                    . implode(', ', array_map('basename', $samples)) . ')',
                default => '~25% link, ~75% PDF (public/images tidak berisi file yang bisa dipakai)',
            }],
            ['Database', config('database.default') . ' / ' . config('database.connections.' . config('database.default') . '.database')],
            ['Dokumen asli saat ini', number_format($asli, 0, ',', '.')],
        ]);
        if ($asli > 0) {
            $this->warn("Database ini berisi {$asli} dokumen ASLI. Dummy akan tercampur di daftar, "
                . 'tapi nanti bisa dihapus tanpa menyentuh data asli: php artisan documents:clear');
        }
        if (app()->isProduction()) {
            $this->warn('APP_ENV=production: ini server sungguhan.');
        }
        if (! $this->option('force') && ! $this->confirm('Lanjut inject?', true)) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        $disk = Storage::disk(self::DISK);
        $now = now();
        $rows = [];
        $files = 0;
        $bar = $this->output->createProgressBar($jumlah);
        $bar->start();

        for ($n = 0; $n < $jumlah; $n++) {
            $unit = $units[mt_rand(0, $units->count() - 1)];
            $classification = $unit->classifications[mt_rand(0, $unit->classifications->count() - 1)];
            $year = mt_rand($dari, $sampai);
            $title = trim(preg_replace('/\s+/', ' ', $classification->name . ' ' . self::PERIODS[array_rand(self::PERIODS)] . ' ' . $year));
            $createdAt = $this->randomDate($year, $now);

            $row = [
                'unit_id'           => $unit->id,
                'classification_id' => $classification->id,
                'user_id'           => mt_rand(0, 3) ? ($adminOf[$unit->bidang] ?? $superadmin) : $superadmin,
                'title'             => $title,
                'type'              => 'url',
                'file_path'         => null,
                'file_name'         => null,
                'url'               => null,
                'year'              => $year,
                'created_at'        => $createdAt,
                'updated_at'        => $createdAt,
            ];

            $roll = mt_rand(1, 100);
            if ($linkOnly || $roll <= 25) {
                $row['url'] = self::URL_BASE . "{$unit->slug}/{$year}/" . Str::slug($title) . '-' . Str::lower(Str::random(6));
            } else {
                if ($samples && $roll > 70) {
                    // Salinan file dari public/images (file aslinya tidak diubah / dipindah)
                    $sample = $samples[array_rand($samples)];
                    $ext = strtolower(pathinfo($sample, PATHINFO_EXTENSION));
                    $content = $sampleCache[$sample] ??= file_get_contents($sample);
                } else {
                    $ext = 'pdf';
                    $content = $this->pdf($title, [
                        'Seksi       : ' . $unit->name,
                        'Bidang      : ' . (Unit::BIDANG[$unit->bidang] ?? $unit->bidang),
                        'Jenis data  : ' . $classification->name,
                        'Tahun       : ' . $year,
                        'Diunggah    : ' . $createdAt->format('d-m-Y H:i'),
                        '',
                        'DOKUMEN DUMMY - untuk uji coba SIPADA.',
                        'Hapus semua dummy: php artisan documents:clear',
                    ]);
                }
                $path = Document::storageDir($year, $unit) . '/' . self::FILE_MARK . Str::random(32) . ".{$ext}";
                $disk->put($path, $content);
                $row['type'] = 'file';
                $row['file_path'] = $path;
                $row['file_name'] = Str::slug($title) . ".{$ext}";
                $files++;
            }

            $rows[] = $row;
            if (count($rows) >= self::CHUNK) {
                Document::insert($rows);
                $rows = [];
            }
            $bar->advance();
        }
        if ($rows) {
            Document::insert($rows);
        }
        Document::flushStatsCache();   // insert massal tidak memicu event model, jadi cache rekap dibuang manual

        $bar->finish();
        $this->newLine(2);
        $this->info('Selesai: ' . number_format($jumlah, 0, ',', '.') . " dokumen dummy ditambahkan ({$files} file, " . ($jumlah - $files) . ' link).');
        $this->showInfo();

        return self::SUCCESS;
    }

    /** Waktu upload acak di dalam tahun dokumen, tidak melewati waktu sekarang. */
    private function randomDate(int $year, Carbon $now): Carbon
    {
        $start = Carbon::create($year, 1, 1)->getTimestamp();
        $end = min(Carbon::create($year, 12, 31, 23, 59, 59)->getTimestamp(), $now->getTimestamp());

        return $start > $end ? $now->copy() : Carbon::createFromTimestamp(mt_rand($start, $end), config('app.timezone'));
    }

    /** PDF satu halaman yang valid (bisa dibuka, dipratinjau & dicetak), tanpa library tambahan. */
    private function pdf(string $title, array $lines): string
    {
        $esc = fn (string $s) => strtr(Str::ascii($s), ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);

        $text = "BT /F1 16 Tf 50 780 Td ({$esc($title)}) Tj ET\nBT /F1 11 Tf 16 TL 50 740 Td\n";
        foreach ($lines as $line) {
            $text .= "({$esc($line)}) Tj T*\n";
        }
        $text .= "ET\n";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>',
            '<< /Length ' . strlen($text) . " >>\nstream\n{$text}endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n{$body}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf . 'trailer << /Size ' . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    /**
     * File contoh dari public/images yang ekstensinya boleh diupload (saat ini logo dishub.png & pemkab.png).
     * Maksimal sebesar batas upload, supaya sama seperti upload asli.
     *
     * @return string[]
     */
    public static function sampleFiles(): array
    {
        return array_values(array_filter(glob(public_path('images') . DIRECTORY_SEPARATOR . '*') ?: [], fn ($f) => is_file($f)
            && in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), Document::UPLOAD_EXTENSIONS, true)
            && filesize($f) <= Document::MAX_UPLOAD_MB * 1024 * 1024));
    }
}
