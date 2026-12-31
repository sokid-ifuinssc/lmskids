<?php

namespace App\Console\Commands;

use App\Models\UjianPeserta;
use App\Services\PenilaianService;
use Illuminate\Console\Command;

class TutupUjianKedaluwarsa extends Command
{
    protected $signature = 'ujian:tutup-kedaluwarsa {--jalankan : Benar-benar menutup dan menilai (tanpa ini hanya menampilkan daftar)}';

    protected $description = 'Menutup pengerjaan yang waktunya habis tetapi masih berstatus "berlangsung", dinilai dari jawaban tersimpan';

    public function handle(PenilaianService $penilaian): int
    {
        $daftar = UjianPeserta::with(['user', 'ujian'])->where('status', 'berlangsung')
            ->where('batas_at', '<', now()->subMinute())->orderBy('batas_at')->get();

        if ($daftar->isEmpty()) {
            $this->info('Tidak ada pengerjaan yang perlu ditutup.');

            return self::SUCCESS;
        }

        $this->table(['Peserta', 'Ujian', 'Batas waktu'], $daftar->map(fn ($p) => [
            $p->user->name, $p->ujian->judul, $p->batas_at->format('d/m/Y H:i'),
        ])->all());

        if (! $this->option('jalankan')) {
            $this->warn('Belum ada yang diubah. Tambahkan --jalankan untuk menutup dan menilai daftar di atas.');

            return self::SUCCESS;
        }

        $daftar->each(fn ($p) => $penilaian->selesaikan($p, 'Waktu habis'));
        $this->info($daftar->count() . ' pengerjaan ditutup dan dinilai.');

        return self::SUCCESS;
    }
}
