<?php

namespace App\Services;

use App\Models\Jawaban;
use App\Models\Soal;
use App\Models\UjianPeserta;
use Illuminate\Support\Facades\DB;

class PenilaianService
{
    /**
     * Koreksi satu jawaban (otomatis) dan kembalikan atribut hasil.
     * PG: benar = bobot penuh, salah = 0.
     * Essay: skor = bobot x persentase kata kunci yang ditemukan.
     */
    public function koreksi(Soal $soal, ?string $jawaban): array
    {
        $jawaban = trim((string) $jawaban);

        if ($soal->isPg()) {
            if ($soal->isBerbobot()) {
                return [
                    'is_benar' => null,
                    'persen_kunci' => null,
                    'skor' => (int) ($soal->bobot_opsi[strtoupper($jawaban)] ?? 0),
                ];
            }

            $benar = $jawaban !== '' && strtoupper($jawaban) === strtoupper((string) $soal->kunci);

            return [
                'is_benar' => $benar,
                'persen_kunci' => null,
                'skor' => $benar ? $soal->bobot : 0,
            ];
        }

        $persen = $this->persenKataKunci($soal, $jawaban);

        return [
            'is_benar' => null,
            'persen_kunci' => $persen,
            'skor' => round($soal->bobot * $persen / 100, 2),
        ];
    }

    /** Persentase kata kunci yang muncul dalam jawaban essay. */
    public function persenKataKunci(Soal $soal, string $jawaban): float
    {
        $kunci = $soal->daftarKataKunci();
        if (empty($kunci) || $jawaban === '') {
            return 0;
        }
        $teks = $this->normalisasi($jawaban);
        $cocok = collect($kunci)->filter(fn ($k) => str_contains($teks, $this->normalisasi($k)))->count();

        return round($cocok / count($kunci) * 100, 2);
    }

    /** Kata kunci yang ditemukan (untuk ditampilkan ke dosen). */
    public function kataKunciCocok(Soal $soal, ?string $jawaban): array
    {
        $teks = $this->normalisasi((string) $jawaban);

        return collect($soal->daftarKataKunci())
            ->mapWithKeys(fn ($k) => [$k => $teks !== '' && str_contains($teks, $this->normalisasi($k))])
            ->all();
    }

    private function normalisasi(string $s): string
    {
        $s = mb_strtolower($s);
        $s = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $s);

        return ' ' . trim(preg_replace('/\s+/', ' ', $s)) . ' ';
    }

    /**
     * Selesaikan ujian: koreksi seluruh soal (termasuk yang tidak dijawab)
     * lalu hitung nilai akhir skala 0-100.
     */
    public function selesaikan(UjianPeserta $peserta, ?string $catatan = null): UjianPeserta
    {
        return DB::transaction(function () use ($peserta, $catatan) {
            $peserta->refresh();
            if ($peserta->isSelesai()) {
                return $peserta;
            }

            $soalList = $peserta->ujian->soal;
            $jawabanMap = $peserta->jawaban()->get()->keyBy('soal_id');

            foreach ($soalList as $soal) {
                $jwb = $jawabanMap->get($soal->id);
                $hasil = $this->koreksi($soal, $jwb?->jawaban);
                Jawaban::updateOrCreate(
                    ['ujian_peserta_id' => $peserta->id, 'soal_id' => $soal->id],
                    $hasil + ['jawaban' => $jwb?->jawaban]
                );
            }

            $peserta->status = 'selesai';
            $peserta->selesai_at = now()->min($peserta->batas_at->copy()->addMinute());
            if ($catatan) {
                $peserta->catatan = $catatan;
            }
            $peserta->save();

            return $this->hitungNilai($peserta);
        });
    }

    /** Hitung ulang nilai akhir dari skor jawaban. */
    public function hitungNilai(UjianPeserta $peserta): UjianPeserta
    {
        if ($peserta->ujian->isPaket()) {
            return $this->hitungNilaiPaket($peserta);
        }

        $soalList = $peserta->ujian->soal;
        $totalBobot = $soalList->sum('bobot');
        $totalSkor = $peserta->jawaban()->whereIn('soal_id', $soalList->pluck('id'))->sum('skor');

        $peserta->nilai = $totalBobot > 0 ? round($totalSkor / $totalBobot * 100, 2) : 0;
        $peserta->save();

        return $peserta;
    }

    /**
     * Tes paket. CPNS: nilai = jumlah skor, tiap subtes dibandingkan dengan ambangnya.
     * Kepemiluan: nilai skala 0-100 dengan rincian per topik.
     */
    private function hitungNilaiPaket(UjianPeserta $peserta): UjianPeserta
    {
        $ujian = $peserta->ujian;
        $jawaban = $peserta->jawaban()->get()->keyBy('soal_id');
        $perSubtes = $ujian->soal->groupBy(fn ($s) => $s->subtes ?: 'Lainnya');
        $ambang = array_column($ujian->aturan ?? [], 'ambang', 'nama');

        // Subtes pada aturan yang belum punya soal tetap muncul dengan skor 0
        $nama = collect(array_keys($ambang))->merge($perSubtes->keys())->unique()->values();

        $rincian = $nama->map(function ($n) use ($perSubtes, $jawaban, $ambang, $ujian) {
            $soal = $perSubtes->get($n, collect());
            $skor = (float) $soal->sum(fn ($s) => (float) ($jawaban->get($s->id)?->skor ?? 0));
            $batas = $ujian->isCpns() ? ($ambang[$n] ?? null) : null;

            return [
                'nama' => $n,
                'jumlah' => $soal->count(),
                'terjawab' => $soal->filter(fn ($s) => trim((string) $jawaban->get($s->id)?->jawaban) !== '')->count(),
                'skor' => round($skor, 2),
                'maks' => (float) $soal->sum('bobot'),
                'ambang' => $batas,
                'memenuhi' => $batas === null ? null : $skor >= (float) $batas,
            ];
        });

        $total = $rincian->sum('skor');
        $maks = $rincian->sum('maks');
        $nilai = $ujian->isCpns() ? round($total, 2) : ($maks > 0 ? round($total / $maks * 100, 2) : 0);

        $syarat = $rincian->pluck('memenuhi')->reject(fn ($v) => $v === null);
        if ($ujian->nilai_minimum !== null) {
            $syarat->push($nilai >= $ujian->nilai_minimum);
        }

        $peserta->nilai = $nilai;
        $peserta->rincian = $rincian->all();
        $peserta->lulus = $syarat->isEmpty() ? null : $syarat->every(fn ($v) => $v);
        $peserta->save();

        return $peserta;
    }
}
