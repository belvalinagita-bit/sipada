<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Hapus data dokumen di DATABASE saja; file dokumen di storage tetap ada.
 * Berguna untuk mengisi ulang database dari database/data/documents.json (`php artisan db:seed --class=DocumentSeeder`)
 * tanpa kehilangan filenya. Untuk menghapus data sekaligus filenya, pakai `documents:cleanup`.
 *
 * Yang dihapus : semua dokumen dan riwayat aktivitas di database, cache rekap.
 * Yang TETAP   : file dokumen di storage/app/private/documents, akun, seksi, jenis klasifikasi dokumen.
 */
class ClearDocuments extends Command
{
    protected $signature = 'documents:clear {--force : Lewati pertanyaan konfirmasi}';

    protected $description = 'Hapus semua dokumen dan riwayat aktivitas di database saja (file dokumen tetap ada)';

    public function handle(): int
    {
        $docs = Document::count();
        $logs = ActivityLog::count();
        $files = count(Storage::disk('local')->allFiles('documents'));

        $this->table(['Akan dihapus dari database', 'Jumlah'], [
            ['Dokumen', $docs],
            ['Riwayat aktivitas', $logs],
        ]);
        $this->line("File dokumen ({$files} file di storage/app/private/documents), akun, seksi, dan jenis klasifikasi dokumen TIDAK dihapus.");

        if (! $this->option('force') && ! $this->confirm('Hapus semua data dokumen di database?')) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        Document::query()->delete();
        ActivityLog::query()->delete();
        Document::flushStatsCache();

        $this->info("Selesai: {$docs} dokumen dan {$logs} riwayat dihapus dari database. {$files} file tetap ada.");
        $this->line('Isi ulang data contoh: php artisan db:seed --class=DocumentSeeder');

        return self::SUCCESS;
    }
}
