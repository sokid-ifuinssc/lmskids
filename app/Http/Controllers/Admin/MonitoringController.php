<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MonitoringController extends Controller
{
    public function index(Request $request)
    {
        // 1. Ambil semua ujian yang ada, prioritaskan yang aktif dan terbaru
        $ujianList = Ujian::with(['mataKuliah', 'kelas'])
            ->withCount('pesertaKhusus')
            ->orderByDesc('is_active')
            ->orderByDesc('waktu_mulai')
            ->get();

        // 2. Tentukan ujian yang dipilih
        $ujianId = $request->ujian_id ? (int) $request->ujian_id : $ujianList->first()?->id;
        $selectedUjian = $ujianId ? $ujianList->firstWhere('id', $ujianId) : null;

        $kelasList = collect();
        $selectedKelas = null;
        $hasTarget = false;
        $mahasiswa = collect();
        $pesertaMap = collect();
        $stats = [
            'total' => 0,
            'selesai' => 0,
            'sedang' => 0,
            'menunggu' => 0,
            'belum' => 0,
            'persen_selesai' => 0,
            'persen_sedang' => 0,
            'persen_menunggu' => 0,
            'persen_belum' => 0,
            'persen_partisipasi' => 0,
            'rata_nilai' => 0,
        ];
        $listBelum = collect();
        $listSedang = collect();
        $listMenunggu = collect();
        $listSelesai = collect();

        if ($selectedUjian) {
            $selectedUjian->loadCount(['soal', 'pesertaKhusus']);
            $hasTarget = $selectedUjian->hasTargetPeserta();
            $kelasList = $selectedUjian->targetKelasList();

            // Tentukan kelas yang dipilih (untuk ujian susulan tanpa kelas, tampilkan semua peserta langsung)
            if ($request->kelas_id === 'all') {
                $selectedKelas = null;
            } elseif ($request->filled('kelas_id')) {
                $selectedKelas = $kelasList->firstWhere('id', (int) $request->kelas_id);
            } elseif ($selectedUjian->kelas->isNotEmpty()) {
                $selectedKelas = $kelasList->first();
            } else {
                $selectedKelas = null;
            }

            if ($hasTarget) {
                $filterKelasIds = $selectedKelas ? [$selectedKelas->id] : null;
                $allStudentsInTarget = $selectedUjian->targetMahasiswaQuery($filterKelasIds)->get();

                // Ambil data attempt peserta
                $pesertaMap = UjianPeserta::where('ujian_id', $selectedUjian->id)
                    ->whereIn('user_id', $allStudentsInTarget->pluck('id'))
                    ->get()
                    ->keyBy('user_id');

                $total = $allStudentsInTarget->count();
                $selesaiCount = $pesertaMap->where('status', 'selesai')->count();
                $sedangCount = $pesertaMap->where('status', 'berlangsung')->count();
                $menungguCount = $pesertaMap->where('status', 'menunggu')->count();
                $belumCount = max(0, $total - ($selesaiCount + $sedangCount + $menungguCount));

                $selesaiPeserta = $pesertaMap->where('status', 'selesai');
                $avgNilai = $selesaiPeserta->count() > 0 ? round((float) $selesaiPeserta->avg('nilai'), 2) : 0;

                $stats = [
                    'total' => $total,
                    'selesai' => $selesaiCount,
                    'sedang' => $sedangCount,
                    'menunggu' => $menungguCount,
                    'belum' => $belumCount,
                    'persen_selesai' => $total > 0 ? round(($selesaiCount / $total) * 100, 1) : 0,
                    'persen_sedang' => $total > 0 ? round(($sedangCount / $total) * 100, 1) : 0,
                    'persen_menunggu' => $total > 0 ? round(($menungguCount / $total) * 100, 1) : 0,
                    'persen_belum' => $total > 0 ? round(($belumCount / $total) * 100, 1) : 0,
                    'persen_partisipasi' => $total > 0 ? round((($selesaiCount + $sedangCount + $menungguCount) / $total) * 100, 1) : 0,
                    'rata_nilai' => $avgNilai,
                ];

                // Kelompokkan mahasiswa berdasarkan status pengerjaan
                foreach ($allStudentsInTarget as $m) {
                    $attempt = $pesertaMap->get($m->id);
                    if ($attempt && $attempt->status === 'selesai') {
                        $listSelesai->push(['user' => $m, 'attempt' => $attempt]);
                    } elseif ($attempt && $attempt->status === 'berlangsung') {
                        $listSedang->push(['user' => $m, 'attempt' => $attempt]);
                    } elseif ($attempt && $attempt->status === 'menunggu') {
                        $listMenunggu->push(['user' => $m, 'attempt' => $attempt]);
                    } else {
                        $listBelum->push(['user' => $m, 'attempt' => null]);
                    }
                }

                // Filter pencarian nama/NIM jika ada
                if ($request->filled('q')) {
                    $search = strtolower($request->q);
                    $mahasiswa = $allStudentsInTarget->filter(function ($m) use ($search) {
                        return str_contains(strtolower($m->username), $search) || str_contains(strtolower($m->name), $search);
                    });
                } else {
                    $mahasiswa = $allStudentsInTarget;
                }
            }
        }

        return view('admin.monitoring.index', compact(
            'ujianList',
            'selectedUjian',
            'kelasList',
            'selectedKelas',
            'hasTarget',
            'mahasiswa',
            'pesertaMap',
            'stats',
            'listBelum',
            'listSedang',
            'listMenunggu',
            'listSelesai'
        ));
    }

    /**
     * Reset atau kelola sesi peserta ujian:
     * - lanjut: bekukan sisa waktu saat terhenti (+ opsional tambahan menit), pertahankan jawaban.
     * - ulang: hapus jawaban & mulai dari awal dengan durasi penuh (+ opsional tambahan menit), timer beku.
     * - tambah_waktu: tambah batas_at langsung untuk peserta yang sedang berlangsung.
     */
    public function lanjutkan(Request $request, Ujian $ujian, UjianPeserta $peserta)
    {
        abort_unless($peserta->ujian_id === $ujian->id, 404);

        $data = $request->validate([
            'mode' => 'required|in:lanjut,ulang,tambah_waktu',
            'tambahan_menit' => 'nullable|integer|min:0|max:300',
        ]);

        $mode = $data['mode'];
        $tambahanMenit = (int) ($data['tambahan_menit'] ?? 0);

        $appendCatatan = function (?string $existing, string $entry): string {
            $combined = trim(($existing ? $existing . ' | ' : '') . $entry);

            return mb_strlen($combined) > 250 ? mb_substr($combined, -250) : $combined;
        };

        if ($mode === 'lanjut') {
            $sisaAsli = $peserta->sisaDetikSaatTerhenti();
            $totalDetik = $sisaAsli + ($tambahanMenit * 60);

            if ($totalDetik < 60) {
                return back()->with('error', 'Sisa waktu saat terhenti sudah habis (kurang dari 1 menit). Silakan isi Tambahan Waktu minimal 1 menit agar mahasiswa dapat melanjutkan.');
            }

            $sisaMnt = intdiv($sisaAsli, 60);
            $log = 'Reset lanjut ' . now()->format('d/m H:i') . " (sisa {$sisaMnt}m" . ($tambahanMenit > 0 ? " +{$tambahanMenit}m" : '') . ')';

            $peserta->update([
                'status' => 'menunggu',
                'sisa_detik' => $totalDetik,
                'bebas_jadwal' => true,
                'selesai_at' => null,
                'nilai' => null,
                'pelanggaran' => 0,
                'catatan' => $appendCatatan($peserta->catatan, $log),
            ]);

            $totalMnt = intdiv($totalDetik, 60);
            $totalDtk = $totalDetik % 60;

            return back()->with('success', "Sesi mahasiswa direset untuk dilanjutkan (jawaban tetap tersimpan). Timer dibekukan pada {$totalMnt} mnt {$totalDtk} dtk dan baru berjalan saat mahasiswa login & klik mulai.");
        }

        if ($mode === 'ulang') {
            $totalDetik = ($ujian->durasi * 60) + ($tambahanMenit * 60);
            $log = 'Reset ulang ' . now()->format('d/m H:i') . " ({$ujian->durasi}m" . ($tambahanMenit > 0 ? " +{$tambahanMenit}m" : '') . ')';

            DB::transaction(function () use ($peserta, $totalDetik, $appendCatatan, $log) {
                $peserta->jawaban()->delete();
                $peserta->update([
                    'status' => 'menunggu',
                    'sisa_detik' => $totalDetik,
                    'bebas_jadwal' => true,
                    'urutan_soal' => null,
                    'selesai_at' => null,
                    'nilai' => null,
                    'pelanggaran' => 0,
                    'catatan' => $appendCatatan($peserta->catatan, $log),
                ]);
            });

            $totalMnt = intdiv($totalDetik, 60);

            return back()->with('success', "Sesi mahasiswa direset dari awal (jawaban lama dihapus). Total waktu {$totalMnt} menit baru berjalan saat mahasiswa login & klik mulai.");
        }

        // mode === 'tambah_waktu'
        if ($peserta->status !== 'berlangsung') {
            return back()->with('error', 'Tambah waktu langsung hanya berlaku untuk peserta yang sedang mengerjakan.');
        }
        if ($tambahanMenit < 1) {
            return back()->with('error', 'Isi tambahan waktu minimal 1 menit.');
        }

        $base = now()->gt($peserta->batas_at) ? now() : $peserta->batas_at->copy();
        $log = 'Tambah waktu ' . now()->format('d/m H:i') . " (+{$tambahanMenit}m)";

        $peserta->update([
            'batas_at' => $base->addMinutes($tambahanMenit),
            'pelanggaran' => 0,
            'bebas_jadwal' => true,
            'catatan' => $appendCatatan($peserta->catatan, $log),
        ]);

        return back()->with('success', "Waktu ujian mahasiswa ditambah {$tambahanMenit} menit dan pelanggaran direset.");
    }
}
