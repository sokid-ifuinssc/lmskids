<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\KategoriLatihan;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KelasController extends Controller
{
    public function index()
    {
        $kelas = Kelas::withCount([
            'mahasiswa',
            'mahasiswa as kampus_count' => fn ($q) => $q->where('jenis_peserta', '!=', 'umum'),
            'mahasiswa as umum_count' => fn ($q) => $q->where('jenis_peserta', 'umum'),
            'ujian',
        ])->orderBy('nama')->get();

        $totalPengguna = User::mahasiswa()->count();
        $sudahBerkelas = User::mahasiswa()->whereNotNull('kelas_id')->count();
        $belumBerkelas = $totalPengguna - $sudahBerkelas;

        return view('admin.kelas.index', compact('kelas', 'totalPengguna', 'sudahBerkelas', 'belumBerkelas'));
    }

    public function store(Request $request)
    {
        $request->merge(['nama' => strtoupper(trim((string) $request->input('nama')))]);
        $data = $request->validate([
            'nama' => 'required|string|max:50|unique:kelas,nama',
            'keterangan' => 'nullable|string|max:255',
        ], [], ['nama' => 'Nama kelas']);

        $kelas = Kelas::create($data);
        ActivityLog::catat($request, "Buat Kelas ({$kelas->nama})", $request->user());

        return back()->with('success', "Kelas {$kelas->nama} ditambahkan. Klik \"Kelola Anggota\" untuk memasukkan pengguna.");
    }

    public function update(Request $request, Kelas $kelas)
    {
        $request->merge(['nama' => strtoupper(trim((string) $request->input('nama')))]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:50', Rule::unique('kelas', 'nama')->ignore($kelas->id)],
            'keterangan' => 'nullable|string|max:255',
        ], [], ['nama' => 'Nama kelas']);

        $kelas->update($data);

        return back()->with('success', 'Kelas diperbarui.');
    }

    public function destroy(Kelas $kelas)
    {
        if ($kelas->mahasiswa()->exists()) {
            return back()->with('error', 'Kelas masih memiliki anggota. Keluarkan atau pindahkan anggota terlebih dahulu.');
        }
        $kelas->delete();

        return back()->with('success', 'Kelas dihapus.');
    }

    public function bulkDestroy(Request $request)
    {
        if ($request->boolean('all')) {
            $count = Kelas::count();
            User::whereNotNull('kelas_id')->update(['kelas_id' => null]);
            Kelas::query()->delete();

            return back()->with('success', "Semua ($count) kelas berhasil dihapus.");
        }

        $ids = (array) $request->input('ids', []);
        if (empty($ids)) {
            return back()->with('error', 'Tidak ada kelas yang dipilih.');
        }

        User::whereIn('kelas_id', $ids)->update(['kelas_id' => null]);
        $n = Kelas::whereIn('id', $ids)->delete();

        return back()->with('success', "$n kelas berhasil dihapus.");
    }

    /** Halaman 2 panel: Anggota di Kelas Ini + Tambahkan Pengguna (hanya yang belum punya kelas). */
    public function anggota(Request $request, Kelas $kelas)
    {
        $searchAnggota = trim((string) $request->input('q_anggota', ''));
        $jenisAnggota = (string) $request->input('jenis_anggota', '');

        $anggota = User::mahasiswa()
            ->with('kategoriLatihan')
            ->where('kelas_id', $kelas->id)
            ->when($jenisAnggota === 'mahasiswa', fn ($q) => $q->where('jenis_peserta', '!=', 'umum'))
            ->when($jenisAnggota === 'umum', fn ($q) => $q->where('jenis_peserta', 'umum'))
            ->when($searchAnggota !== '', function ($q) use ($searchAnggota) {
                $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$searchAnggota}%")
                    ->orWhere('username', 'like', "%{$searchAnggota}%")
                    ->orWhere('nik', 'like', "%{$searchAnggota}%")
                    ->orWhere('no_hp', 'like', "%{$searchAnggota}%"));
            })
            ->orderBy('jenis_peserta')
            ->orderBy('name')
            ->get();

        $searchCalon = trim((string) $request->input('q_calon', ''));
        $jenisCalon = (string) $request->input('jenis_calon', '');
        $programCalon = (string) $request->input('program_calon', '');

        // Hanya tampilkan pengguna yang BELUM masuk kelas mana pun (kelas_id IS NULL)
        $calon = User::mahasiswa()
            ->with('kategoriLatihan')
            ->whereNull('kelas_id')
            ->when($jenisCalon === 'mahasiswa', fn ($q) => $q->where('jenis_peserta', '!=', 'umum'))
            ->when($jenisCalon === 'umum', fn ($q) => $q->where('jenis_peserta', 'umum'))
            ->when($programCalon !== '', fn ($q) => $q->whereHas('kategoriLatihan', fn ($k) => $k->where('kategori_latihan.slug', $programCalon)))
            ->when($searchCalon !== '', function ($q) use ($searchCalon) {
                $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$searchCalon}%")
                    ->orWhere('username', 'like', "%{$searchCalon}%")
                    ->orWhere('nik', 'like', "%{$searchCalon}%")
                    ->orWhere('no_hp', 'like', "%{$searchCalon}%"));
            })
            ->orderBy('jenis_peserta')
            ->orderBy('name')
            ->get();

        $totalAnggotaKelas = User::mahasiswa()->where('kelas_id', $kelas->id)->count();
        $totalBelumBerkelas = User::mahasiswa()->whereNull('kelas_id')->count();
        $kelasLain = Kelas::where('id', '!=', $kelas->id)->withCount('mahasiswa')->orderBy('nama')->get();
        $kategoriLatihanList = KategoriLatihan::orderBy('urutan')->orderBy('nama')->get();

        return view('admin.kelas.anggota', compact(
            'kelas',
            'anggota',
            'calon',
            'totalAnggotaKelas',
            'totalBelumBerkelas',
            'kelasLain',
            'kategoriLatihanList'
        ));
    }

    /** Masukkan pengguna yang belum punya kelas ke kelas ini. */
    public function storeAnggota(Request $request, Kelas $kelas)
    {
        $data = $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'integer',
            'aktifkan_juga' => 'nullable|boolean',
        ], [
            'user_ids.required' => 'Centang minimal satu pengguna untuk dimasukkan ke kelas.',
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['user_ids'])));
        $aktifkan = $request->boolean('aktifkan_juga');
        $masuk = 0;
        $dilewati = 0;

        DB::transaction(function () use ($ids, $kelas, $aktifkan, &$masuk, &$dilewati) {
            $users = User::mahasiswa()->whereIn('id', $ids)->lockForUpdate()->get();
            $now = now();

            foreach ($users as $u) {
                // Pengaman: jangan timpa pengguna yang sudah masuk ke kelas lain
                if ($u->kelas_id !== null) {
                    $dilewati++;

                    continue;
                }
                $u->kelas_id = $kelas->id;
                if ($aktifkan && ! $u->is_active) {
                    $u->is_active = true;
                    $u->activated_at = $u->activated_at ?? $now;
                    if ($u->email && ! $u->email_verified_at) {
                        $u->email_verified_at = $now;
                    }
                    $u->activation_token = null;
                }
                $u->save();
                $masuk++;
            }
        });

        ActivityLog::catat($request, "Tambah Anggota Kelas {$kelas->nama} ({$masuk} pengguna)", $request->user());

        if ($masuk === 0) {
            return back()->with('warning', 'Tidak ada pengguna yang ditambahkan karena sudah masuk ke kelas lain.');
        }

        $pesan = "{$masuk} pengguna berhasil dimasukkan ke kelas {$kelas->nama}.";
        if ($dilewati > 0) {
            $pesan .= " {$dilewati} dilewati karena sudah terdaftar di kelas lain.";
        }

        return back()->with('success', $pesan);
    }

    /** Pindahkan satu atau banyak anggota dari kelas ini ke kelas tujuan lain (1 klik). */
    public function pindahAnggota(Request $request, Kelas $kelas)
    {
        $data = $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'integer',
            'tujuan_kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')->where(fn ($q) => $q->where('id', '!=', $kelas->id))],
        ], [
            'user_ids.required' => 'Centang minimal satu anggota yang ingin dipindahkan.',
            'tujuan_kelas_id.required' => 'Pilih kelas tujuan terlebih dahulu.',
        ], ['tujuan_kelas_id' => 'Kelas tujuan']);

        $tujuan = Kelas::findOrFail($data['tujuan_kelas_id']);
        $jumlah = User::mahasiswa()
            ->where('kelas_id', $kelas->id)
            ->whereIn('id', $data['user_ids'])
            ->update(['kelas_id' => $tujuan->id]);

        if ($jumlah === 0) {
            return back()->with('warning', 'Tidak ada anggota valid yang dipindahkan.');
        }

        ActivityLog::catat($request, "Pindah Anggota {$kelas->nama} -> {$tujuan->nama} ({$jumlah} pengguna)", $request->user());

        return back()->with('success', "{$jumlah} anggota berhasil dipindahkan dari {$kelas->nama} ke {$tujuan->nama}.");
    }

    /** Keluarkan satu atau banyak anggota dari kelas (kembali ke daftar belum punya kelas). */
    public function destroyAnggota(Request $request, Kelas $kelas)
    {
        $data = $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'integer',
        ], [
            'user_ids.required' => 'Centang minimal satu anggota untuk dikeluarkan dari kelas.',
        ]);

        $jumlah = User::mahasiswa()
            ->where('kelas_id', $kelas->id)
            ->whereIn('id', $data['user_ids'])
            ->update(['kelas_id' => null]);

        if ($jumlah === 0) {
            return back()->with('warning', 'Tidak ada anggota valid yang dikeluarkan.');
        }

        ActivityLog::catat($request, "Keluarkan Anggota Kelas {$kelas->nama} ({$jumlah} pengguna)", $request->user());

        return back()->with('success', "{$jumlah} anggota dikeluarkan dari {$kelas->nama} dan kembali tersedia di pilihan kelas.");
    }
}
