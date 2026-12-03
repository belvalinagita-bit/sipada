<?php

namespace Database\Seeders;

use App\Models\Classification;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 4 bidang, masing-masing 2 seksi (Satu Data Perhubungan hal. 6)
        $units = [
            ['sekretariat', 'Sub Umum & Kepegawaian', '#2563eb'],
            ['sekretariat', 'Sub Perencanaan & Keuangan', '#f59e0b'],
            ['ajt', 'Seksi Angkutan & Terminal', '#10b981'],
            ['ajt', 'Seksi Pengujian Kendaraan Bermotor', '#ef4444'],
            ['mrll', 'Seksi Lalu Lintas', '#0f172a'],
            ['mrll', 'Seksi Perparkiran', '#a855f7'],
            ['ppj', 'Seksi Prasarana Jalan', '#06b6d4'],
            ['ppj', 'Seksi Perlengkapan Jalan', '#f97316'],
        ];
        foreach ($units as $i => [$bidang, $name, $color]) {
            Unit::updateOrCreate(['slug' => Str::slug($name)], compact('bidang', 'name', 'color') + ['sort' => $i + 1]);
        }

        // Jenis data per seksi (Satu Data Perhubungan hal. 7–14)
        $lists = require database_path('data/jenis_data.php');
        foreach (Unit::all() as $unit) {
            foreach ($lists[$unit->slug] ?? ['Data Tambahan'] as $i => $name) {
                Classification::firstOrCreate(
                    ['unit_id' => $unit->id, 'slug' => Str::slug($name)],
                    ['name' => $name, 'sort' => $i + 1, 'is_active' => true],
                );
            }
        }

        // Akun awal -- password123 (bisa diganti lewat menu Ganti Password)
        // Superadmin: semua bidang + menu Kelola. Admin: hanya bidangnya sendiri.
        $users = [
            ['Superadmin', 'dishub', 'superadmin', null],
            ['Admin Sekretariat', 'admin.sekretariat', 'admin', 'sekretariat'],
            ['Admin AJT', 'admin.ajt', 'admin', 'ajt'],
            ['Admin MRLL', 'admin.mrll', 'admin', 'mrll'],
            ['Admin PPJ', 'admin.ppj', 'admin', 'ppj'],
        ];
        foreach ($users as [$name, $username, $role, $bidang]) {
            User::firstOrCreate(['username' => $username], [
                'name' => $name,
                'email' => $username . '@sipada.test',
                'password' => 'password123',
                'role' => $role,
                'bidang' => $bidang,
                'is_active' => true,
            ]);
        }

        // Contoh dokumen arsip beserta filenya (tidak dipakai saat automated test, karena test butuh database kosong).
        // DocumentSeeder dihapus oleh `documents:cleanup`; cek filenya (bukan class_exists) karena autoloader
        // ter-optimasi masih mencatat class yang filenya sudah tidak ada.
        if (! app()->runningUnitTests() && is_file(__DIR__ . '/DocumentSeeder.php')) {
            $this->call(DocumentSeeder::class);
        }
    }
}
