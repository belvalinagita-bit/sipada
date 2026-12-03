<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Bidang ATJ berganti nama menjadi AJT.
 * - Kode bidang di tabel units & users: 'atj' -> 'ajt'
 * - Akun bawaan: username admin.atj -> admin.ajt, nama "Admin ATJ" -> "Admin AJT", email ikut diganti.
 *   Password akun tidak berubah. Akun lain yang dibuat sendiri hanya ikut berganti kode bidangnya.
 * Riwayat aktivitas lama tidak diubah (tetap tercatat apa adanya).
 */
return new class extends Migration {
    public function up(): void
    {
        $this->rename('atj', 'ajt', 'ATJ', 'AJT');
    }

    public function down(): void
    {
        $this->rename('ajt', 'atj', 'AJT', 'ATJ');
    }

    private function rename(string $from, string $to, string $fromLabel, string $toLabel): void
    {
        if (! Schema::hasTable('units') || ! Schema::hasTable('users')) {
            return;
        }

        DB::transaction(function () use ($from, $to, $fromLabel, $toLabel) {
            if (Schema::hasColumn('units', 'bidang')) {
                DB::table('units')->where('bidang', $from)->update(['bidang' => $to]);
            }
            if (Schema::hasColumn('users', 'bidang')) {
                DB::table('users')->where('bidang', $from)->update(['bidang' => $to]);
            }

            // Akun bawaan: hanya diganti bila username/email tujuan belum dipakai akun lain
            if (! DB::table('users')->where('username', "admin.{$to}")->exists()) {
                DB::table('users')->where('username', "admin.{$from}")->update(['username' => "admin.{$to}"]);
            }
            if (! DB::table('users')->where('email', "admin.{$to}@sipada.test")->exists()) {
                DB::table('users')->where('email', "admin.{$from}@sipada.test")->update(['email' => "admin.{$to}@sipada.test"]);
            }
            DB::table('users')->where('name', "Admin {$fromLabel}")->update(['name' => "Admin {$toLabel}"]);
        });
    }
};
