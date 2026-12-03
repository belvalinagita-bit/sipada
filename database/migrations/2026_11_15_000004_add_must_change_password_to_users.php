<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/*
 * Wajib ganti password: aktif untuk akun yang baru dibuat / direset Superadmin.
 * Akun yang saat ini masih memakai password bawaan seeder (password123) langsung ditandai.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('is_active');
        });

        $defaultIds = DB::table('users')->get(['id', 'password'])
            ->filter(fn ($u) => Hash::check('password123', $u->password))
            ->pluck('id');

        DB::table('users')->whereIn('id', $defaultIds)->update(['must_change_password' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
