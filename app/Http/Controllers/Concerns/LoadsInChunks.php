<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Controllers\DashboardController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Daftar yang dimuat bertahap saat di-scroll (infinite scroll) + pencarian langsung, seperti "Data Terbaru".
 * Pasangannya di view: partials/infinite-scroll.blade.php.
 * Data diambil per offset ("mulai dari data ke-n"), supaya mengganti limit tidak memuat ulang data yang sudah tampil.
 */
trait LoadsInChunks
{
    /** Jumlah data pada muatan pertama (halaman dibuka): ?limit= jika valid, default 25. */
    protected function firstLimit(Request $request): int
    {
        return in_array((int) $request->limit, DashboardController::LIMITS, true) ? (int) $request->limit : 25;
    }

    /** Ambil limit+1 baris: baris ekstra hanya untuk tahu apakah masih ada data berikutnya. */
    protected function chunk($query, int $offset, int $limit): array
    {
        $rows = (clone $query)->skip($offset)->take($limit + 1)->get();

        return [$rows->take($limit), $rows->count() > $limit];
    }

    /** Jumlah total untuk "Menampilkan X dari Y". */
    protected function chunkTotal($query): int
    {
        return (clone $query)->reorder()->count();
    }

    /**
     * Jawaban ajax infinite scroll: { html, count, has_more, total }.
     * $render(rows, offset) mengembalikan HTML baris-barisnya.
     */
    protected function chunkResponse(Request $request, $query, callable $render): JsonResponse
    {
        $offset = max(0, (int) $request->offset);
        $limit = min(100, max(1, (int) $request->limit));
        [$rows, $hasMore] = $this->chunk($query, $offset, $limit);

        return response()->json([
            'html'     => $render($rows, $offset),
            'count'    => $rows->count(),
            'has_more' => $hasMore,
            // Muatan pertama (pencarian baru): kirim juga jumlah total
            'total'    => $offset === 0 ? $this->chunkTotal($query) : null,
        ]);
    }

    /**
     * Nilai filter yang dipilih (bisa lebih dari satu: ?tipe[]=pdf&tipe[]=word, atau satu: ?tipe=pdf).
     * Hanya nilai yang ada di $allowed yang dipakai; sisanya diabaikan. Hasil: array string (kosong = semua).
     */
    protected function picked(Request $request, string $name, array $allowed): array
    {
        $values = array_filter((array) $request->query($name), 'is_scalar');

        return array_values(array_unique(array_intersect(array_map('strval', $values), array_map('strval', $allowed))));
    }

    /** Pola LIKE aman untuk pencarian (karakter % dan _ dari pengguna dianggap huruf biasa). */
    protected function like(string $q): string
    {
        return '%' . addcslashes($q, '%_\\') . '%';
    }
}
