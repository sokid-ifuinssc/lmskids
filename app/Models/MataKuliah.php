<?php

namespace App\Models;

use App\Support\JenisTes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataKuliah extends Model
{
    protected $table = 'mata_kuliah';

    protected $fillable = ['kode', 'nama', 'sks', 'semester', 'kategori', 'aturan', 'durasi_bawaan'];

    protected $attributes = ['kategori' => JenisTes::KULIAH];

    protected function casts(): array
    {
        return ['aturan' => 'array'];
    }

    public function scopeKategori(Builder $query, ?string $kategori): Builder
    {
        return $kategori ? $query->where('kategori', $kategori) : $query;
    }

    /** Paket tes = CPNS atau kepemiluan (bukan mata kuliah). */
    public function isPaket(): bool
    {
        return $this->kategori !== JenisTes::KULIAH;
    }

    public function getSebutanAttribute(): string
    {
        return $this->isPaket() ? 'Paket' : 'Mata Kuliah';
    }

    /** @return string[] */
    public function daftarSubtes(): array
    {
        return array_column($this->aturan ?? [], 'nama');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class);
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class);
    }
}
