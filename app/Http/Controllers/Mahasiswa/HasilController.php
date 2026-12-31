<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\MataKuliah;
use App\Models\UjianPeserta;
use App\Services\LeggerService;
use App\Support\JenisTes;

class HasilController extends Controller
{
    public function index(LeggerService $legger)
    {
        $user = auth()->user()->load('kelas');

        if ($user->isMahasiswaKampus()) {
            // Mata kuliah yang memiliki ujian untuk kelas atau peserta khusus mahasiswa
            $mkList = MataKuliah::kategori(JenisTes::KULIAH)->whereHas('ujian', fn ($q) => $q->untukMahasiswa($user))
                ->orderBy('nama')->get();

            $rekap = $mkList->map(function ($mk) use ($legger, $user) {
                $data = $legger->build($mk->id, $user->kelas_id, $user->id);

                return [
                    'mk' => $mk,
                    'ujian' => $data['ujian'],
                    'nilai' => $data['rows']->first()['nilai'] ?? [],
                ];
            });
        } else {
            $rekap = collect();
        }

        $riwayat = UjianPeserta::with('ujian.mataKuliah')
            ->where('user_id', $user->id)->where('status', 'selesai')
            ->latest('selesai_at')->get();

        return view('mahasiswa.hasil', compact('user', 'rekap', 'riwayat'));
    }
}
