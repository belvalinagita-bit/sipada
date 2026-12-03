<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * Jenis data (classifications) sekarang milik masing-masing seksi (units),
 * sesuai docs/SATU DATA PERHUBUNGAN.pdf hal. 7–14 (lihat database/data/jenis_data.php).
 * Dokumen lama dipindahkan ke jenis data seksinya yang bernama sama, atau ke "Data Tambahan".
 */
return new class extends Migration {
    /** Nama jenis data lama (global) -> nama jenis data baru. */
    private const ALIAS = [
        'Survei Kepuasan Masyarakat (SKM)' => 'Survei Kepuasan Masyarakat',
        'Kartu Inventaris Barang (KIB)'    => 'Daftar KIB',
        'Sasaran Kinerja Pegawai (SKP)'    => 'SKP',
        'Dokumen Lainnya'                  => 'Data Tambahan',
    ];

    public function up(): void
    {
        Schema::table('classifications', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true)->after('sort');
            $table->dropUnique(['slug']);
            $table->unique(['unit_id', 'slug']);
        });

        $lists = require database_path('data/jenis_data.php');
        $now = now();

        foreach (DB::table('units')->get() as $unit) {
            foreach ($lists[$unit->slug] ?? ['Data Tambahan'] as $i => $name) {
                DB::table('classifications')->insert([
                    'unit_id' => $unit->id, 'name' => $name, 'slug' => Str::slug($name),
                    'sort' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        $old = DB::table('classifications')->whereNull('unit_id')->get()->keyBy('id');

        foreach (DB::table('documents')->whereIn('classification_id', $old->keys())->get() as $doc) {
            $name = $old[$doc->classification_id]->name;
            $name = self::ALIAS[$name] ?? $name;

            $target = DB::table('classifications')->where('unit_id', $doc->unit_id)->where('name', $name)->value('id')
                ?? DB::table('classifications')->where('unit_id', $doc->unit_id)->where('name', 'Data Tambahan')->value('id');

            DB::table('documents')->where('id', $doc->id)->update(['classification_id' => $target]);
        }

        // Semua dokumen sudah dipindah, jenis data global lama aman dihapus.
        DB::table('classifications')->whereNull('unit_id')->delete();
    }

    public function down(): void
    {
        // Perubahan data tidak bisa dikembalikan otomatis; gunakan backup database bila perlu.
    }
};
