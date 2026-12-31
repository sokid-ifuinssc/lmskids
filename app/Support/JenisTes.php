<?php

namespace App\Support;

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

    /** Kategori dari input; nilai yang tidak dikenal kembali ke bawaan. */
    public static function dari(?string $nilai, ?string $bawaan = self::KULIAH): ?string
    {
        return array_key_exists((string) $nilai, self::LABEL) ? $nilai : $bawaan;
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
