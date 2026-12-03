<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 20);                        // upload | edit | hapus
            $table->unsignedBigInteger('document_id')->nullable(); // tanpa FK: log tetap ada walau dokumen dihapus
            $table->string('description', 500);
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void { Schema::dropIfExists('activity_logs'); }
};
