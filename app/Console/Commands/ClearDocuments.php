<?php

namespace App\Console\Commands;

use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Hapus SEMUA dokumen DUMMY (hasil `documents:inject`) beserta filenya. Dokumen asli tidak disentuh.
 *
 * Dokumen dummy dikenali dari penandanya (lihat InjectDocuments::dummyQuery()):
 *   - file : nama file di storage diawali "DUMMY-"
 *   - link : alamatnya diawali https://example.com/sipada-dummy/
 *
 * Yang dihapus : dokumen dummy di database, file DUMMY-xxxx di storage/app/private/documents,
 *                folder yang jadi kosong, cache rekap.
 * Yang TETAP   : dokumen asli dan filenya, riwayat aktivitas, akun, seksi, jenis klasifikasi dokumen.
 * Ingin menghapus SEMUA dokumen (termasuk yang asli)? Pakai `documents:cleanup`.
 */
class ClearDocuments extends Command
{
    protected $signature = 'documents:clear {--force : Lewati pertanyaan konfirmasi}';

    protected $description = 'Hapus semua dokumen dummy hasil documents:inject beserta filenya (dokumen asli tidak disentuh)';

    private const DISK = 'local';

    public function handle(): int
    {
        $count = InjectDocuments::dummyQuery()->count();
        if (! $count) {
            $this->info('Tidak ada dokumen dummy.');

            return self::SUCCESS;
        }

        $total = Document::count();
        $this->table(['Dokumen', 'Jumlah'], [
            ['Dummy (akan dihapus)', number_format($count, 0, ',', '.')],
            ['Asli (tetap)', number_format($total - $count, 0, ',', '.')],
        ]);

        if (! $this->option('force') && ! $this->confirm("Hapus permanen {$count} dokumen dummy beserta filenya? Dokumen asli tidak dihapus.")) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        $disk = Storage::disk(self::DISK);
        $bar = $this->output->createProgressBar($count);
        $bar->start();

        // chunkById aman dipakai sambil menghapus (lanjut dari id terakhir, bukan dari halaman berikutnya)
        InjectDocuments::dummyQuery()->select(['id', 'file_path'])->chunkById(1000, function ($docs) use ($disk, $bar) {
            $paths = $docs->pluck('file_path')->filter()->values()->all();
            if ($paths) {
                $disk->delete($paths);
            }
            Document::whereIn('id', $docs->pluck('id'))->delete();
            $bar->advance($docs->count());
        });
        Document::flushStatsCache();   // hapus massal tidak memicu event model, jadi rekap di-reset manual

        // Buang folder yang jadi kosong
        foreach (array_reverse($disk->allDirectories('documents')) as $dir) {
            if (empty($disk->files($dir)) && empty($disk->directories($dir))) {
                $disk->deleteDirectory($dir);
            }
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Selesai: {$count} dokumen dummy dihapus. " . number_format($total - $count, 0, ',', '.') . ' dokumen asli tetap ada.');

        return self::SUCCESS;
    }
}
