<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Index (classification_id, year): dipakai halaman seksi (jumlah dokumen per jenis data pada satu tahun)
 * dan daftar dokumen per jenis data + tahun (termasuk pencarian judul di dalamnya).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->index(['classification_id', 'year'], 'documents_classification_year_index');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex('documents_classification_year_index');
        });
    }
};
