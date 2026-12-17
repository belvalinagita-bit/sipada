<?php

namespace App\Console\Commands;

use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Memindahkan file dokumen ke struktur documents/{tahun}/{slug-seksi}/.
 * File yang tidak tercatat di database dipindah ke documents/orphan/ (tidak dihapus).
 *
 * Coba dulu tanpa mengubah apa pun:  php artisan documents:organize --dry-run
 */
class OrganizeDocuments extends Command
{
    protected $signature = 'documents:organize {--dry-run : Hanya tampilkan rencana, tanpa memindahkan file}';

    protected $description = 'Pindahkan file dokumen ke folder tahun/seksi yang benar dan pisahkan file yatim';

    private const ORPHAN_DIR = 'documents/orphan';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $dry = (bool) $this->option('dry-run');
        $rows = [];

        // 1. Dokumen yang filenya belum di folder yang benar
        foreach (Document::with('unit')->where('type', 'file')->whereNotNull('file_path')->get() as $doc) {
            $target = $doc->expectedFilePath();
            if ($doc->file_path === $target) {
                continue;
            }
            if (! $disk->exists($doc->file_path)) {
                $rows[] = ["#{$doc->id}", $doc->file_path, '-', 'FILE HILANG, dilewati'];
                continue;
            }
            if ($disk->exists($target)) {
                $rows[] = ["#{$doc->id}", $doc->file_path, $target, 'TUJUAN SUDAH ADA, dilewati'];
                continue;
            }

            $from = $doc->file_path;
            if (! $dry) {
                $disk->move($from, $target);
                $doc->timestamps = false;              // pindah folder bukan perubahan isi dokumen
                $doc->forceFill(['file_path' => $target])->save();
            }
            $rows[] = ["#{$doc->id}", $from, $target, $dry ? 'akan dipindah' : 'dipindah'];
        }

        // 2. File yang tidak dipakai dokumen mana pun -> orphan/
        //    (dibaca setelah langkah 1, jadi lokasi baru sudah tercatat; saat dry-run lokasi lama masih tercatat)
        $used = Document::whereNotNull('file_path')->pluck('file_path')->flip();

        foreach ($disk->allFiles('documents') as $path) {
            if (isset($used[$path]) || str_starts_with($path, self::ORPHAN_DIR . '/')) {
                continue;
            }
            $target = self::ORPHAN_DIR . '/' . basename($path);
            if (! $dry) {
                $disk->move($path, $target);
            }
            $rows[] = ['-', $path, $target, $dry ? 'yatim, akan dipindah' : 'yatim, dipindah'];
        }

        // 3. Hapus folder kosong
        if (! $dry) {
            foreach (array_reverse($disk->allDirectories('documents')) as $dir) {
                if (empty($disk->files($dir)) && empty($disk->directories($dir))) {
                    $disk->deleteDirectory($dir);
                }
            }
        }

        if (empty($rows)) {
            $this->info('Semua file sudah rapi.');
            return self::SUCCESS;
        }

        $this->table(['Dokumen', 'Lokasi lama', 'Lokasi baru', 'Status'], $rows);
        $this->info($dry ? 'Dry-run: belum ada file yang dipindah.' : 'Selesai.');

        return self::SUCCESS;
    }
}
