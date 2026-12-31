<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Soal extends Model
{
    protected $table = 'soal';

    protected $fillable = [
        'mata_kuliah_id', 'tipe', 'pertanyaan',
        'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'opsi_gambar',
        'kunci', 'kata_kunci', 'bobot', 'bobot_opsi', 'subtes',
        'pembahasan', 'gambar', 'video_url', 'passage_id',
    ];

    protected function casts(): array
    {
        return [
            'bobot_opsi' => 'array',
            'opsi_gambar' => 'array',
        ];
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function passage(): BelongsTo
    {
        return $this->belongsTo(Passage::class, 'passage_id');
    }

    public function ujian(): BelongsToMany
    {
        return $this->belongsToMany(Ujian::class, 'ujian_soal');
    }

    public function isPg(): bool
    {
        return $this->tipe === 'pg';
    }

    /** Opsi jawaban PG dalam bentuk ['A' => '...', ...] (ikut menyertakan opsi E bila teks atau gambarnya terisi). */
    public function opsi(): array
    {
        $opsi = [
            'A' => $this->opsi_a,
            'B' => $this->opsi_b,
            'C' => $this->opsi_c,
            'D' => $this->opsi_d,
        ];
        if (trim((string) $this->opsi_e) !== '' || $this->gambarOpsi('E')) {
            $opsi['E'] = $this->opsi_e;
        }

        return $opsi;
    }

    /** Path relatif gambar untuk opsi tertentu (A–E), jika ada. */
    public function gambarOpsi(string $opt): ?string
    {
        $path = $this->opsi_gambar[strtoupper($opt)] ?? null;

        return is_string($path) && trim($path) !== '' ? $path : null;
    }

    /** URL lengkap gambar opsi (A–E), jika ada. */
    public function gambarOpsiUrl(string $opt): ?string
    {
        $path = $this->gambarOpsi($opt);

        return $path ? asset($path) : null;
    }

    /** Apakah soal memiliki minimal satu gambar pada pilihan jawaban. */
    public function hasGambarOpsi(): bool
    {
        return collect(['A', 'B', 'C', 'D', 'E'])->contains(fn ($o) => $this->gambarOpsi($o) !== null);
    }

    /** Soal TKP: tiap opsi punya nilai sendiri, tidak ada benar/salah. */
    public function isBerbobot(): bool
    {
        return $this->isPg() && ! empty($this->bobot_opsi);
    }

    /** Daftar kata kunci essay yang sudah dinormalisasi. */
    public function daftarKataKunci(): array
    {
        return collect(preg_split('/[,;\n]+/', (string) $this->kata_kunci))
            ->map(fn ($k) => trim(mb_strtolower($k)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function getTipeLabelAttribute(): string
    {
        return $this->isPg() ? ($this->isBerbobot() ? 'Nilai per Opsi' : 'Pilihan Ganda') : 'Essay';
    }

    /** Ekstrak URL embed YouTube jika video_url berisi link YouTube. */
    public function getYoutubeEmbedUrlAttribute(): ?string
    {
        $url = trim((string) $this->video_url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        return null;
    }
}
