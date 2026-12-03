<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/*
 * Menyamakan password SEMUA akun menjadi "password123".
 * PERHATIAN: berjalan sekali di setiap database yang menjalankan `php artisan migrate`,
 * termasuk server client. Password yang sudah diganti pengguna ikut tertimpa.
 * Setelah ini, minta setiap pengguna mengganti password lewat menu Ganti Password.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'password')) {
            return;
        }

        DB::table('users')->update([
            'password' => Hash::make('password123'),
            'remember_token' => null,   // paksa keluar sesi "ingat saya" yang lama
        ]);
    }

    public function down(): void
    {
        // Password lama tidak bisa dikembalikan (hanya tersimpan sebagai hash). Gunakan backup database bila perlu.
    }
};
