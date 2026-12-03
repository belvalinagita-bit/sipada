<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('classification_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->enum('type', ['file', 'url'])->default('file');
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->string('url')->nullable();
            $table->unsignedSmallInteger('year');
            $table->timestamps();

            $table->index(['unit_id', 'year', 'classification_id']);
        });
    }

    public function down(): void { Schema::dropIfExists('documents'); }
};
