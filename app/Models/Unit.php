<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    /** 4 bidang sesuai Satu Data Perhubungan hal. 6 (PKB berada di bawah AJT). */
    public const BIDANG = [
        'sekretariat' => 'Sekretariat',
        'ajt' => 'AJT',
        'mrll' => 'MRLL',
        'ppj' => 'PPJ',
    ];

    /**
     * Warna bidang di diagram & badge role (urutan tetap, sudah dicek aman untuk buta warna):
     * indigo (warna tema), biru, amber, hijau laut.
     */
    public const BIDANG_COLORS = [
        'sekretariat' => '#3b2fd6',
        'ajt' => '#2f8fe8',
        'mrll' => '#e99a00',
        'ppj' => '#1aa88f',
    ];

    protected $fillable = ['bidang', 'name', 'slug', 'color', 'sort'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /** Jenis klasifikasi dokumen milik seksi ini. */
    public function classifications(): HasMany
    {
        return $this->hasMany(Classification::class)->orderBy('sort')->orderBy('name');
    }

    public function bidangLabel(): string
    {
        return self::BIDANG[$this->bidang] ?? strtoupper($this->bidang);
    }
}
