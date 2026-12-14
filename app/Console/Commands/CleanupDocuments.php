<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Bersihkan semua data dummy supaya aplikasi siap dipakai dengan data asli.
 * Yang dihapus : semua dokumen dan riwayat aktivitas di database, cache rekap,
 *                folder storage/app/private/documents beserta semua filenya,
 *                dan file pembuat data dummy (DocumentSeeder, Support/SampleFiles, data/documents.json),
 *                supaya `migrate --seed` berikutnya tidak lagi mengisi data dummy.
 * Yang TETAP   : akun pengguna, seksi, jenis klasifikasi dokumen (dan DatabaseSeeder yang membuatnya).
 * Hanya ingin menghapus dokumen dummy hasil `documents:inject` (dokumen asli tetap)? Pakai `documents:clear`.
 */
class CleanupDocuments extends Command
{
    protected $signature = 'documents:cleanup {--force : Lewati pertanyaan konfirmasi}';

    protected $description = 'Hapus semua dokumen, file, riwayat aktivitas, dan seeder data dummy (akun, seksi, jenis klasifikasi dokumen tetap)';

    /** File/folder pembuat data dummy yang ikut dihapus. Bisa diganti saat automated test supaya file asli aman. */
    public static ?array $seedPaths = null;

    public static function seedPaths(): array
    {
        return self::$seedPaths ?? [
            database_path('seeders/DocumentSeeder.php'),
            database_path('seeders/Support'),
            database_path('data/documents.json'),
        ];
    }

    public function handle(): int
    {
        $docs = Document::count();
        $logs = ActivityLog::count();
        $disk = Storage::disk('local');
        $files = count($disk->allFiles('documents'));
        $seedPaths = array_values(array_filter(self::seedPaths(), 'file_exists'));

        $this->table(['Akan dihapus', 'Jumlah'], [
            ['Dokumen (database)', $docs],
            ['Riwayat aktivitas (database)', $logs],
            ['File dokumen + folder storage/app/private/documents', $files],
            ...array_map(fn ($p) => ['Seeder data dummy: ' . $this->relative($p), 1], $seedPaths),
        ]);
        $this->line('Akun pengguna, seksi, dan jenis klasifikasi dokumen TIDAK dihapus.');

        if (! $this->option('force') && ! $this->confirm('Hapus permanen semua di atas?')) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        Document::query()->delete();
        ActivityLog::query()->delete();
        $disk->deleteDirectory('documents');   // folder documents ikut terhapus, bukan hanya isinya
        foreach ($seedPaths as $path) {
            is_dir($path) ? File::deleteDirectory($path) : File::delete($path);
        }
        Document::flushStatsCache();

        $this->info("Selesai: {$docs} dokumen, {$files} file, {$logs} riwayat, dan " . count($seedPaths) . ' file seeder data dummy dihapus.');
        if ($seedPaths) {
            $this->line('Mulai sekarang `php artisan migrate --seed` hanya membuat akun, seksi, dan jenis klasifikasi dokumen.');
        }

        return self::SUCCESS;
    }

    private function relative(string $path): string
    {
        return str_replace('\\', '/', ltrim(str_replace(base_path(), '', $path), '\\/'));
    }
}
