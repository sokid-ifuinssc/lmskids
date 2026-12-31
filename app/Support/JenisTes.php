<?php

namespace App\Support;

use App\Models\KategoriLatihan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class JenisTes
{
    public const KULIAH = 'kuliah';
    public const CPNS = 'cpns';
    public const KEPEMILUAN = 'kepemiluan';

    public const LABEL = [
        self::KULIAH => 'Mata Kuliah',
        self::CPNS => 'CPNS',
        self::KEPEMILUAN => 'Kepemiluan',
    ];

    private static ?Collection $cache = null;

    public static function resetCache(): void
    {
        self::$cache = null;
    }

    /** @return Collection<int, KategoriLatihan> */
    public static function semuaKategoriLatihan(): Collection
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        try {
            if (! Schema::hasTable('kategori_latihan')) {
                return collect();
            }
            self::$cache = KategoriLatihan::orderBy('urutan')->orderBy('nama')->get();

            return self::$cache;
        } catch (\Throwable) {
            return collect();
        }
    }

    /** @return Collection<int, KategoriLatihan> */
    public static function aktifUntukMahasiswa(): Collection
    {
        return self::semuaKategoriLatihan()
            ->where('is_active', true)
            ->where('terbuka_untuk_mahasiswa', true)
            ->values();
    }

    /** @return Collection<int, KategoriLatihan> */
    public static function aktifUntukDaftar(): Collection
    {
        return self::semuaKategoriLatihan()
            ->where('is_active', true)
            ->where('bisa_daftar', true)
            ->values();
    }

    /** @return array<string, string> */
    public static function semuaLabel(): array
    {
        $labels = [self::KULIAH => self::LABEL[self::KULIAH]];
        $list = self::semuaKategoriLatihan();
        if ($list->isEmpty()) {
            return self::LABEL;
        }
        foreach ($list as $k) {
            $labels[$k->slug] = $k->nama;
        }

        return $labels;
    }

    public static function label(?string $slug): string
    {
        $labels = self::semuaLabel();

        return $labels[(string) $slug] ?? self::LABEL[(string) $slug] ?? strtoupper((string) $slug);
    }

    /** Kategori dari input; nilai yang tidak dikenal kembali ke bawaan. */
    public static function dari(?string $nilai, ?string $bawaan = self::KULIAH): ?string
    {
        $labels = self::semuaLabel();

        return array_key_exists((string) $nilai, $labels) ? $nilai : $bawaan;
    }

    public static function isSkdCpns(?string $slug): bool
    {
        $kat = self::semuaKategoriLatihan()->firstWhere('slug', (string) $slug);
        if ($kat) {
            return $kat->isSkdCpns();
        }

        return $slug === self::CPNS;
    }

    /** Paket awal. Semua angka dapat diubah admin di menu Paket Tes. */
    public static function paketAwal(): array
    {
        $topik = [
            'Pancasila dan UUD 1945', 'Kepemiluan', 'Kepartaian',
            'Kelembagaan Penyelenggara Pemilu', 'Kode Etik Penyelenggara', 'Pengawasan dan Penanganan Pelanggaran',
        ];
        $aturanPemilu = array_map(fn ($t) => ['nama' => $t, 'jumlah' => 10, 'ambang' => null], $topik);

        $paket = [[
            // Kebutuhan umum, Kepmen PANRB Nomor 674 Tahun 2026
            'kode' => 'SKD-CPNS', 'nama' => 'SKD CPNS 2026', 'kategori' => self::CPNS, 'durasi_bawaan' => 100,
            'aturan' => [
                ['nama' => 'TWK', 'jumlah' => 30, 'ambang' => 65],
                ['nama' => 'TIU', 'jumlah' => 35, 'ambang' => 80],
                ['nama' => 'TKP', 'jumlah' => 45, 'ambang' => 166],
            ],
        ]];
        foreach (['KPU' => 'KPU', 'BAWASLU' => 'Bawaslu', 'PANWASCAM' => 'Panwascam', 'PPK' => 'PPK', 'PPS' => 'PPS'] as $kode => $nama) {
            $paket[] = [
                'kode' => 'PEMILU-' . $kode, 'nama' => 'Seleksi ' . $nama, 'kategori' => self::KEPEMILUAN,
                'durasi_bawaan' => 90, 'aturan' => $aturanPemilu,
            ];
        }

        return $paket;
    }
}
