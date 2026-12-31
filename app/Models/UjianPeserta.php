<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UjianPeserta extends Model
{
    protected $table = 'ujian_peserta';

    protected $fillable = [
        'ujian_id', 'user_id', 'mulai_at', 'batas_at', 'selesai_at',
        'status', 'sisa_detik', 'bebas_jadwal', 'pelanggaran', 'urutan_soal', 'nilai', 'catatan',
        'rincian', 'lulus',
    ];

    protected function casts(): array
    {
        return [
            'mulai_at' => 'datetime',
            'batas_at' => 'datetime',
            'selesai_at' => 'datetime',
            'sisa_detik' => 'integer',
            'bebas_jadwal' => 'boolean',
            'urutan_soal' => 'array',
            'nilai' => 'decimal:2',
            'rincian' => 'array',
            'lulus' => 'boolean',
        ];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(Jawaban::class);
    }

    public function isSelesai(): bool
    {
        return $this->status === 'selesai';
    }

    public function isMenunggu(): bool
    {
        return $this->status === 'menunggu';
    }

    public function isUlangDariAwal(): bool
    {
        return $this->isMenunggu() && empty($this->urutan_soal);
    }

    public function sisaDetik(): int
    {
        if ($this->isMenunggu()) {
            return max(0, (int) ($this->sisa_detik ?? 0));
        }

        return max(0, (int) now()->diffInSeconds($this->batas_at, false));
    }

    public function sisaDetikSaatTerhenti(): int
    {
        if ($this->isMenunggu()) {
            return max(0, (int) ($this->sisa_detik ?? 0));
        }

        if ($this->isSelesai()) {
            if ($this->batas_at && $this->selesai_at) {
                return max(0, (int) $this->selesai_at->diffInSeconds($this->batas_at, false));
            }

            return 0;
        }

        return $this->sisaDetik();
    }
}
