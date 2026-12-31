<?php

namespace App\Models;

use App\Support\JenisTes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriLatihan extends Model
{
    protected $table = 'kategori_latihan';

    protected $fillable = [
        'slug', 'nama', 'deskripsi', 'ikon', 'tipe_penilaian',
        'terbuka_untuk_mahasiswa', 'bisa_daftar', 'is_active', 'urutan',
    ];

    protected function casts(): array
    {
        return [
            'terbuka_untuk_mahasiswa' => 'boolean',
            'bisa_daftar' => 'boolean',
            'is_active' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => JenisTes::resetCache());
        static::deleted(fn () => JenisTes::resetCache());
    }

    public function isSkdCpns(): bool
    {
        return $this->tipe_penilaian === 'skd_cpns';
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_kategori_latihan');
    }

    public function paket(): HasMany
    {
        return $this->hasMany(MataKuliah::class, 'kategori', 'slug');
    }
}
