<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * - Role baru: 'superadmin' (semua bidang) dan 'admin' (per bidang).
 *   Nilai lama ikut dikonversi: admin tanpa bidang -> superadmin, operator -> admin.
 * - Kolom is_active untuk menonaktifkan akun.
 * - Seksi Pengujian Kendaraan Bermotor (PKB) masuk ke bidang ATJ; akun bidang PKB dinonaktifkan.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('bidang');
        });

        DB::table('users')->where('role', 'admin')->whereNull('bidang')->update(['role' => 'superadmin']);
        DB::table('users')->where('role', 'operator')->update(['role' => 'admin']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('admin')->change();
        });

        DB::table('units')->where('bidang', 'pkb')->update(['bidang' => 'atj']);
        DB::table('users')->where('bidang', 'pkb')->update(['is_active' => false]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
        // Konversi data (role & bidang PKB) tidak dikembalikan otomatis; gunakan backup database bila perlu.
    }
};
