<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Support\JenisTes;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user()->load(['kelas', 'kategoriLatihan']);

        $attempts = UjianPeserta::where('user_id', $user->id)->get()->keyBy('ujian_id');
        $resumableUjianIds = $attempts->whereIn('status', ['menunggu', 'berlangsung'])->keys()->all();

        $allUjian = Ujian::with('mataKuliah')->withCount('soal')
            ->where('is_active', true)
            ->untukMahasiswa($user)
            ->where(function ($q) use ($resumableUjianIds) {
                $q->where('waktu_selesai', '>=', now()->subDays(1));
                if (! empty($resumableUjianIds)) {
                    $q->orWhereIn('id', $resumableUjianIds);
                }
            })
            ->orderBy('waktu_mulai')
            ->get();

        $ruangList = [];
        if ($user->isMahasiswaKampus()) {
            $ruangList[] = [
                'slug' => JenisTes::KULIAH,
                'nama' => 'Ujian Mata Kuliah',
                'deskripsi' => 'Ujian sesuai jadwal kelas ' . ($user->kelas?->nama ?? 'Anda'),
                'ikon' => 'ri-book-open-line',
                'is_latihan' => false,
            ];

            $latihanList = JenisTes::aktifUntukMahasiswa()
                ->concat($user->kategoriLatihan->where('is_active', true))
                ->unique('slug')
                ->sortBy([['urutan', 'asc'], ['nama', 'asc']])
                ->values();

            foreach ($latihanList as $kat) {
                $ruangList[] = [
                    'slug' => $kat->slug,
                    'nama' => $kat->nama,
                    'deskripsi' => $kat->deskripsi ?: 'Latihan & simulasi ' . $kat->nama,
                    'ikon' => $kat->ikon ?: 'ri-file-list-3-line',
                    'is_latihan' => true,
                ];
            }
        } else {
            $assigned = $user->kategoriLatihan
                ->where('is_active', true)
                ->sortBy([['urutan', 'asc'], ['nama', 'asc']])
                ->values();

            foreach ($assigned as $kat) {
                $ruangList[] = [
                    'slug' => $kat->slug,
                    'nama' => $kat->nama,
                    'deskripsi' => $kat->deskripsi ?: 'Latihan & simulasi ' . $kat->nama,
                    'ikon' => $kat->ikon ?: 'ri-file-list-3-line',
                    'is_latihan' => true,
                ];
            }
        }

        $ujianPerRuang = $allUjian->groupBy(fn ($u) => $u->kategori);
        $validSlugs = array_column($ruangList, 'slug');
        $requested = (string) $request->query('ruang', '');
        $ruangAktif = in_array($requested, $validSlugs, true)
            ? $requested
            : ($validSlugs[0] ?? null);

        $ruangAktifInfo = collect($ruangList)->firstWhere('slug', $ruangAktif);
        $ujian = $ruangAktif ? $ujianPerRuang->get($ruangAktif, collect()) : collect();

        $riwayat = UjianPeserta::with('ujian.mataKuliah')
            ->where('user_id', $user->id)->where('status', 'selesai')
            ->latest('selesai_at')->limit(5)->get();

        return view('mahasiswa.dashboard', compact(
            'user',
            'ujian',
            'attempts',
            'riwayat',
            'ruangList',
            'ruangAktif',
            'ruangAktifInfo',
            'ujianPerRuang'
        ));
    }

    public function ucapanTerimaKasih()
    {
        return view('mahasiswa.ucapan-terima-kasih');
    }
}
