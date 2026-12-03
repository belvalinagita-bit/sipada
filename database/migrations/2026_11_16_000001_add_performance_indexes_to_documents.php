<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Index untuk data besar (uji 3 juta dokumen):
 * - year             : cari tahun dokumen tertua (MIN) untuk daftar tahun di menu, rentang tahun
 * - (year, unit_id)  : rekap per tahun per bidang/seksi untuk diagram "Dokumen per Tahun"
 * - created_at       : "Data Terbaru" (6 upload terakhir) di Dashboard dan halaman bidang
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->index(['year', 'unit_id'], 'documents_year_unit_index');
            $table->index('created_at', 'documents_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex('documents_year_unit_index');
            $table->dropIndex('documents_created_at_index');
        });
    }
};
