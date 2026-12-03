<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan siapa mengunggah, mengedit, atau menghapus dokumen. */
class ActivityLog extends Model
{
    public const ACTIONS = [
        'upload' => 'Upload',
        'edit' => 'Edit',
        'hapus' => 'Hapus',
    ];

    protected $fillable = ['user_id', 'action', 'document_id', 'description'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Id dokumen (dari riwayat ini) yang masih ada, sebagai kunci: supaya keterangannya bisa diklik. */
    public static function existingDocuments($logs)
    {
        return Document::whereIn('id', collect($logs)->pluck('document_id')->filter())->pluck('id')->flip();
    }

    public static function record(string $action, Document $document, ?string $detail = null): void
    {
        static::create(self::attributesFor($action, $document, $detail));
    }

    /**
     * Catat banyak dokumen sekaligus dalam SATU query insert (dipakai hapus banyak).
     * Dokumen sebaiknya sudah di-load bersama unit & classification.
     */
    public static function recordMany(string $action, iterable $documents): void
    {
        $now = now();
        $rows = [];
        foreach ($documents as $document) {
            $rows[] = self::attributesFor($action, $document) + ['created_at' => $now, 'updated_at' => $now];
        }
        if ($rows) {
            static::insert($rows);
        }
    }

    private static function attributesFor(string $action, Document $document, ?string $detail = null): array
    {
        $document->loadMissing(['unit', 'classification']);

        $description = sprintf('"%s" — %s · %s · %d',
            $document->title, $document->unit->name, $document->classification->name, $document->year);

        return [
            'user_id' => auth()->id(),
            'action' => $action,
            'document_id' => $document->id,
            'description' => mb_strimwidth($description . ($detail ? " ({$detail})" : ''), 0, 500, '…'),
        ];
    }
}
