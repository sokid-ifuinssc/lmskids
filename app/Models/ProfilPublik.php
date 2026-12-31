<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfilPublik extends Model
{
    protected $table = 'profil_publik';

    public const BAGIAN = [
        'foto' => 'Foto', 'bio' => 'Tentang', 'keahlian' => 'Bidang keahlian',
        'pendidikan' => 'Pendidikan', 'publikasi' => 'Buku & publikasi', 'kontak' => 'Kontak',
    ];

    protected $fillable = [
        'nama', 'jabatan', 'instansi', 'foto', 'bio', 'keahlian', 'pendidikan',
        'publikasi', 'email', 'whatsapp', 'website', 'tampil',
    ];

    protected function casts(): array
    {
        return ['tampil' => 'array'];
    }

    public static function aktif(): self
    {
        return static::first() ?? new static([
            'nama' => 'Sokid, M.Kom.',
            'jabatan' => 'Dosen Informatika',
            'instansi' => 'UIN Siber Syekh Nurjati Cirebon',
        ]);
    }

    public function tampilkan(string $bagian): bool
    {
        return $this->tampil === null || in_array($bagian, $this->tampil, true);
    }

    /** Satu butir per baris. */
    public function baris(string $kolom): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->{$kolom}))));
    }

    public function linkWhatsapp(): ?string
    {
        $no = preg_replace('/\D+/', '', (string) $this->whatsapp);

        return $no === '' ? null : 'https://wa.me/' . preg_replace('/^0/', '62', $no);
    }
}
