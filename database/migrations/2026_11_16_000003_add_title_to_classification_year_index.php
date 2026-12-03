<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Ganti index (classification_id, year) menjadi (classification_id, year, title):
 * daftar dokumen per jenis data + tahun yang diurutkan berdasarkan judul bisa langsung dibaca terurut dari index
 * (tanpa mengurutkan ribuan baris), dan pencarian judul cukup memeriksa index.
 * Index baru dibuat dulu, baru index lama dilepas, karena foreign key classification_id butuh salah satunya.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->index(['classification_id', 'year', 'title'], 'documents_classification_year_title_index');
        });
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex('documents_classification_year_index');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->index(['classification_id', 'year'], 'documents_classification_year_index');
        });
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex('documents_classification_year_title_index');
        });
    }
};
