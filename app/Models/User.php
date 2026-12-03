<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    /**
     * Pilihan role yang TAMPIL di aplikasi: Superadmin, atau nama bidangnya (Sekretariat / AJT / MRLL / PPJ).
     * Di database tetap: role = 'superadmin' | 'admin', bidang = 'sekretariat' | 'ajt' | 'mrll' | 'ppj'.
     * Kunci = nilai pilihan di form ("superadmin" atau kode bidang).
     */
    public static function roleOptions(): array
    {
        return ['superadmin' => 'Superadmin'] + Unit::BIDANG;
    }

    protected $fillable = ['name', 'username', 'email', 'password', 'role', 'bidang', 'is_active'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    /** Superadmin boleh semua bidang; Admin hanya seksi di bidangnya sendiri. */
    public function canManage(Unit $unit): bool
    {
        return $this->isSuperadmin() || ($this->role === 'admin' && $this->bidang === $unit->bidang);
    }

    /** Label role yang tampil: "Superadmin" atau nama bidang saja ("AJT"). */
    public function roleLabel(): string
    {
        if ($this->isSuperadmin()) {
            return 'Superadmin';
        }

        // Bidang lama yang sudah dihapus (misalnya PKB yang kini masuk AJT)
        return Unit::BIDANG[$this->bidang] ?? strtoupper((string) $this->bidang) . ' (bidang sudah tidak ada)';
    }

    /** Nilai pilihan role di form: "superadmin" atau kode bidang. */
    public function roleOption(): ?string
    {
        return $this->isSuperadmin() ? 'superadmin' : $this->bidang;
    }
}
