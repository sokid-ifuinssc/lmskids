<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jawaban;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Passage;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\User;
use App\Services\ExcelService;
use App\Services\PenilaianService;
use App\Support\JenisTes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UjianController extends Controller
{
    public function index(Request $request)
    {
        $kategori = JenisTes::dari($request->kategori);
        $ujian = Ujian::with(['mataKuliah', 'kelas'])
            ->withCount(['soal', 'peserta', 'pesertaKhusus'])
            ->kategori($kategori)
            ->when($request->mk, fn ($q, $v) => $q->where('mata_kuliah_id', $v))
            ->when($request->jenis, fn ($q, $v) => $q->where('jenis', $v))
            ->latest('waktu_mulai')
            ->paginate(10)->withQueryString();

        return view('admin.ujian.index', [
            'ujian' => $ujian,
            'kategori' => $kategori,
            'mkList' => MataKuliah::kategori($kategori)->orderBy('nama')->get(),
            'kelasList' => Kelas::orderBy('nama')->get(),
            'mahasiswaList' => User::mahasiswa()->with('kelas')->orderBy('kelas_id')->orderBy('username')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $ujian = Ujian::create($data);
        $ujian->kelas()->sync($request->input('kelas_ids', []));
        $ujian->pesertaKhusus()->sync($request->input('user_ids', []));

        return redirect()->route('admin.ujian.soal', $ujian)
            ->with('success', 'Ujian dibuat. Silakan pilih / generate soal dari bank soal.');
    }

    public function edit(Ujian $ujian)
    {
        return view('admin.ujian.edit', [
            'ujian' => $ujian->load(['kelas', 'pesertaKhusus']),
            'mkList' => MataKuliah::kategori($ujian->kategori)->orderBy('nama')->get(),
            'kelasList' => Kelas::orderBy('nama')->get(),
            'mahasiswaList' => User::mahasiswa()->with('kelas')->orderBy('kelas_id')->orderBy('username')->get(),
        ]);
    }

    public function update(Request $request, Ujian $ujian, PenilaianService $penilaian)
    {
        $ujian->update($this->validated($request, $ujian));
        $ujian->kelas()->sync($request->input('kelas_ids', []));
        $ujian->pesertaKhusus()->sync($request->input('user_ids', []));

        // Ambang/nilai minimum mungkin berubah: hitung ulang tes paket yang sudah selesai
        $ujian->refresh();
        if ($ujian->isPaket()) {
            $ujian->peserta()->where('status', 'selesai')->get()
                ->each(fn ($p) => $penilaian->hitungNilai($p));
        }

        return redirect()->route('admin.ujian.index', ['kategori' => $ujian->kategori])->with('success', 'Ujian diperbarui.');
    }

    public function destroy(Ujian $ujian)
    {
        $ujian->delete();

        return back()->with('success', 'Ujian dihapus beserta hasilnya.');
    }

    public function toggle(Ujian $ujian)
    {
        if (! $ujian->is_active) {
            if ($ujian->soal()->count() === 0) {
                return back()->with('error', 'Ujian belum memiliki soal. Tambahkan soal sebelum mengaktifkan.');
            }
            if (! $ujian->hasTargetPeserta()) {
                return back()->with('error', 'Ujian belum memiliki kelas atau mahasiswa peserta tujuan.');
            }
        }
        $ujian->update(['is_active' => ! $ujian->is_active]);

        if ($ujian->is_active && $ujian->isPaket() && ! $ujian->komposisiSesuai()) {
            session()->flash('warning', 'Perhatian: jumlah soal per subtes belum sesuai aturan paket. Periksa di menu Soal.');
        }

        return back()->with('success', 'Ujian ' . ($ujian->is_active ? 'diaktifkan' : 'dinonaktifkan') . '.');
    }

    private function validated(Request $request, ?Ujian $lama = null): array
    {
        $ignoreId = $lama?->id;
        $paket = MataKuliah::find($request->input('mata_kuliah_id'));
        $isPaket = (bool) $paket?->isPaket();
        if ($isPaket) {
            $request->merge(['jenis' => 'SIMULASI', 'cpmk_ke' => null]);
        }

        $terbukaMhs = $isPaket && $request->boolean('terbuka_mahasiswa');

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('ujian', 'kode')->ignore($ignoreId)],
            'judul' => 'required|string|max:255',
            'mata_kuliah_id' => 'required|exists:mata_kuliah,id',
            'jenis' => $isPaket ? 'required|in:SIMULASI' : 'required|in:CPMK,UTS,UAS',
            'cpmk_ke' => 'nullable|required_if:jenis,CPMK|integer|min:1|max:20',
            'durasi' => 'required|integer|min:1|max:600',
            'waktu_mulai' => 'required|date',
            'waktu_selesai' => 'required|date|after:waktu_mulai',
            'max_pelanggaran' => 'required|integer|min:1|max:10',
            'kelas_ids' => ['nullable', 'array', Rule::requiredIf(! $terbukaMhs && empty($request->input('user_ids')))],
            'kelas_ids.*' => 'exists:kelas,id',
            'user_ids' => ['nullable', 'array', Rule::requiredIf(! $terbukaMhs && empty($request->input('kelas_ids')))],
            'user_ids.*' => [Rule::exists('users', 'id')->where('role', 'mahasiswa')],
            'keterangan' => 'nullable|string',
            'nilai_minimum' => 'nullable|numeric|min:0|max:9999',
        ] + PaketController::aturanRules(false), [
            'kelas_ids.required' => 'Pilih minimal satu kelas tujuan atau satu mahasiswa peserta.',
            'user_ids.required' => 'Pilih minimal satu kelas tujuan atau satu mahasiswa peserta.',
        ], [
            'kode' => 'Kode ujian', 'mata_kuliah_id' => 'Mata kuliah', 'cpmk_ke' => 'CPMK ke-',
            'waktu_mulai' => 'Waktu mulai', 'waktu_selesai' => 'Waktu selesai', 'kelas_ids' => 'Kelas tujuan',
            'user_ids' => 'Mahasiswa peserta', 'max_pelanggaran' => 'Batas pelanggaran',
        ]);

        unset($data['kelas_ids'], $data['user_ids']);
        $data['kode'] = strtoupper(trim($data['kode']));
        $data['cpmk_ke'] = $data['jenis'] === 'CPMK' ? $data['cpmk_ke'] : null;
        $data['acak_soal'] = $request->boolean('acak_soal');
        $data['tampilkan_nilai'] = $request->boolean('tampilkan_nilai');
        $data['tampilkan_pembahasan'] = $isPaket && $request->boolean('tampilkan_pembahasan');
        $data['terbuka_mahasiswa'] = $terbukaMhs;
        $data['nilai_minimum'] = $isPaket ? ($data['nilai_minimum'] ?? null) : null;

        // Aturan disalin dari paket saat ujian dibuat, lalu berdiri sendiri
        $gantiPaket = $lama && $lama->mata_kuliah_id !== (int) $data['mata_kuliah_id'];
        if (! $isPaket) {
            $data['aturan'] = null;
        } elseif ($lama && ! $gantiPaket && ! empty($data['aturan'])) {
            $data['aturan'] = PaketController::rapikanAturan($data['aturan']);
        } elseif ($lama && ! $gantiPaket) {
            unset($data['aturan']);
        } else {
            $data['aturan'] = $paket->aturan;
        }

        return $data;
    }

    // ================= Soal ujian =================

    public function preview(Request $request, Ujian $ujian)
    {
        $ujian->load(['mataKuliah', 'kelas', 'soal.passage']);
        $soalList = $ujian->soal->values();
        $mode = $request->get('mode') === 'all' ? 'all' : 'interaktif';
        $tampilkanKunci = $request->boolean('kunci', true);

        $halamanData = Ujian::kelompokkanHalaman($soalList);
        $halamanList = $halamanData['halaman'];
        $soalKeHalaman = $halamanData['soal_ke_halaman'];

        return view('admin.ujian.preview', compact('ujian', 'soalList', 'mode', 'tampilkanKunci', 'halamanList', 'soalKeHalaman'));
    }

    public function soal(Request $request, Ujian $ujian)
    {
        $ujian->load(['mataKuliah', 'kelas', 'soal.mataKuliah', 'soal.passage']);
        $terpasang = $ujian->soal->pluck('id');

        // Daftar semua mata kuliah beserta jumlah soal di bank untuk pengelompokan/filter
        $mkList = MataKuliah::kategori($ujian->kategori)->withCount('soal')->orderBy('nama')->get();

        // Default filter: mata kuliah ujian ini, agar soal dari MK lain tersembunyi secara default.
        // User juga bisa mengganti pilihan jika ingin mengambil dari bank soal MK lain (misal: Cyberculture).
        $selectedMk = $request->get('mk', (string) $ujian->mata_kuliah_id);

        $bankQuery = Soal::with(['mataKuliah', 'passage', 'ujian:id,kode,judul'])
            ->whereNotIn('id', $terpasang)
            ->whereIn('mata_kuliah_id', $selectedMk === 'all' ? $mkList->pluck('id') : [$selectedMk])
            ->when($request->subtes, fn ($q, $v) => $q->where('subtes', $v))
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->when($request->boolean('belum_dipakai'), fn ($q) => $q->whereDoesntHave('ujian', fn ($u) => $u->where('ujian.id', '!=', $ujian->id)))
            ->when($request->q, fn ($q, $v) => $q->where('pertanyaan', 'like', "%$v%"));

        $bank = $bankQuery->latest()->get();

        // Hitung sisa soal untuk modal generate acak (sesuai MK yang dipilih)
        $targetMkId = ($selectedMk !== 'all') ? $selectedMk : $ujian->mata_kuliah_id;
        $sisaPg = Soal::where('mata_kuliah_id', $targetMkId)->where('tipe', 'pg')->whereNotIn('id', $terpasang)->count();
        $sisaEssay = Soal::where('mata_kuliah_id', $targetMkId)->where('tipe', 'essay')->whereNotIn('id', $terpasang)->count();
        $passageList = Passage::where('mata_kuliah_id', $ujian->mata_kuliah_id)->latest()->get();
        $punyaKolomHalaman = Ujian::punyaKolomHalaman();

        return view('admin.ujian.soal', compact('ujian', 'bank', 'mkList', 'selectedMk', 'sisaPg', 'sisaEssay', 'passageList', 'punyaKolomHalaman'));
    }

    private function attach(Ujian $ujian, array $ids): int
    {
        $existing = $ujian->soal()->pluck('soal.id')->all();
        $ids = array_values(array_diff(array_map('intval', $ids), $existing));
        $start = (int) DB::table('ujian_soal')->where('ujian_id', $ujian->id)->max('urutan');
        $attach = [];
        foreach ($ids as $i => $id) {
            $attach[$id] = ['urutan' => $start + $i + 1];
        }
        $ujian->soal()->attach($attach);

        return count($attach);
    }

    public function attachSoal(Request $request, Ujian $ujian)
    {
        $ids = Soal::whereIn('id', (array) $request->input('ids', []))->pluck('id')->all();
        $n = $this->attach($ujian, $ids);

        return back()->with('success', "$n soal dari bank soal berhasil dipasang ke ujian.");
    }

    public function generateSoal(Request $request, Ujian $ujian)
    {
        $data = $request->validate([
            'mata_kuliah_id' => 'nullable|exists:mata_kuliah,id',
            'jumlah_pg' => 'nullable|integer|min:0|max:500',
            'jumlah_essay' => 'nullable|integer|min:0|max:100',
            'komposisi' => 'nullable|array',
            'komposisi.*' => 'nullable|integer|min:0|max:300',
            'kecualikan_terpakai' => 'nullable|boolean',
        ]);
        $kecualikanTerpakai = $request->boolean('kecualikan_terpakai');
        if ($ujian->isPaket()) {
            return $this->generatePerSubtes($ujian, $data, $kecualikanTerpakai);
        }
        $targetMkId = $data['mata_kuliah_id'] ?? $ujian->mata_kuliah_id;
        $terpasang = $ujian->soal()->pluck('soal.id');

        $pick = function ($tipe, $n) use ($targetMkId, $terpasang, $kecualikanTerpakai, $ujian) {
            if ($n <= 0) {
                return [];
            }

            return Soal::where('mata_kuliah_id', $targetMkId)->where('tipe', $tipe)
                ->whereNotIn('id', $terpasang)
                ->when($kecualikanTerpakai, fn ($q) => $q->whereDoesntHave('ujian', fn ($u) => $u->where('ujian.id', '!=', $ujian->id)))
                ->inRandomOrder()->limit($n)->pluck('id')->all();
        };

        $ids = array_merge($pick('pg', (int) ($data['jumlah_pg'] ?? 0)), $pick('essay', (int) ($data['jumlah_essay'] ?? 0)));
        $n = $this->attach($ujian, $ids);

        return back()->with('success', "Generate selesai: $n soal diambil acak dari bank soal.");
    }

    /** Ambil acak dari bank soal sesuai jumlah per subtes/topik. */
    private function generatePerSubtes(Ujian $ujian, array $data, bool $kecualikanTerpakai = false)
    {
        $mkId = $data['mata_kuliah_id'] ?? $ujian->mata_kuliah_id;
        $terpasang = $ujian->soal()->pluck('soal.id');
        $ids = $kurang = [];

        foreach ($ujian->aturan ?? [] as $i => $a) {
            $n = (int) ($data['komposisi'][$i] ?? 0);
            if ($n < 1) {
                continue;
            }
            $ambil = Soal::where('mata_kuliah_id', $mkId)->where('subtes', $a['nama'])
                ->whereNotIn('id', $terpasang)
                ->when($kecualikanTerpakai, fn ($q) => $q->whereDoesntHave('ujian', fn ($u) => $u->where('ujian.id', '!=', $ujian->id)))
                ->inRandomOrder()->limit($n)->pluck('id')->all();
            if (count($ambil) < $n) {
                $kurang[] = $a['nama'] . ' kurang ' . ($n - count($ambil)) . ' soal';
            }
            $ids = array_merge($ids, $ambil);
        }
        $n = $this->attach($ujian, $ids);
        if ($kurang) {
            session()->flash('warning', 'Bank soal belum cukup: ' . implode(', ', $kurang) . '.');
        }

        return back()->with('success', "Generate selesai: $n soal diambil acak dari bank soal.");
    }

    public function storeSoalBaru(Request $request, Ujian $ujian)
    {
        $request->merge(['mata_kuliah_id' => $ujian->mata_kuliah_id]);
        $soal = Soal::create(SoalController::dataSoal($request));
        $this->attach($ujian, [$soal->id]);

        return back()->with('success', 'Soal baru disimpan ke bank soal dan ditambahkan ke ujian.');
    }

    /** Simpan perubahan urutan soal dari drag-and-drop atau tombol Naik/Turun. */
    public function updateUrutanSoal(Request $request, Ujian $ujian)
    {
        $data = $request->validate([
            'order' => 'required|array|min:1',
            'order.*' => 'integer',
        ]);

        DB::transaction(function () use ($ujian, $data) {
            foreach (array_values($data['order']) as $idx => $soalId) {
                DB::table('ujian_soal')
                    ->where('ujian_id', $ujian->id)
                    ->where('soal_id', (int) $soalId)
                    ->update(['urutan' => $idx + 1]);
            }
        });

        return response()->json(['ok' => true, 'message' => 'Urutan soal tersimpan.']);
    }

    /** Gabung atau pisah soal agar tampil dalam 1 halaman yang sama saat ujian (tidak mengubah aturan CAT ASN). */
    public function gabungHalaman(Request $request, Ujian $ujian)
    {
        if (! Ujian::punyaKolomHalaman()) {
            return back()->with('error', 'Fitur Gabung Soal 1 Halaman membutuhkan migrasi database. Jalankan "php artisan migrate --force" di server.');
        }

        $data = $request->validate([
            'aksi' => ['required', Rule::in(['gabung_rentang', 'gabung_pilih', 'pisah_pilih', 'pisah_semua'])],
            'dari' => 'nullable|integer|min:1',
            'sampai' => 'nullable|integer|min:1',
            'soal_ids' => 'nullable|array',
            'soal_ids.*' => 'integer',
        ]);

        $aksi = $data['aksi'];

        if ($aksi === 'pisah_semua') {
            DB::table('ujian_soal')->where('ujian_id', $ujian->id)->update(['halaman' => null]);

            return back()->with('success', 'Semua grup halaman dipisahkan. Tiap soal kini tampil 1 nomor per halaman.');
        }

        if ($aksi === 'pisah_pilih') {
            $ids = array_values(array_unique(array_map('intval', $data['soal_ids'] ?? [])));
            if (empty($ids)) {
                return back()->with('error', 'Pilih minimal 1 soal yang ingin dipisah dari grup halaman.');
            }
            DB::table('ujian_soal')
                ->where('ujian_id', $ujian->id)
                ->whereIn('soal_id', $ids)
                ->update(['halaman' => null]);

            return back()->with('success', count($ids) . ' soal dilepas dari grup halaman.');
        }

        $semuaIds = $ujian->soal()->pluck('soal.id')->map(fn ($id) => (int) $id)->values()->all();
        $nextGrup = ((int) DB::table('ujian_soal')->where('ujian_id', $ujian->id)->max('halaman')) + 1;

        if ($aksi === 'gabung_rentang') {
            $dari = (int) ($data['dari'] ?? 1);
            $sampai = (int) ($data['sampai'] ?? $dari);
            if ($dari > $sampai) {
                [$dari, $sampai] = [$sampai, $dari];
            }

            $awalIdx = max(0, $dari - 1);
            $akhirIdx = min(count($semuaIds) - 1, $sampai - 1);
            $targetIds = $akhirIdx >= $awalIdx
                ? array_slice($semuaIds, $awalIdx, ($akhirIdx - $awalIdx) + 1)
                : [];

            if (count($targetIds) < 2) {
                return back()->with('error', 'Rentang penggabungan minimal harus mencakup 2 nomor soal.');
            }

            DB::table('ujian_soal')
                ->where('ujian_id', $ujian->id)
                ->whereIn('soal_id', $targetIds)
                ->update(['halaman' => $nextGrup]);

            return back()->with('success', "Soal No. {$dari} s.d. {$sampai} (" . count($targetIds) . ' soal) berhasil digabung tampil dalam 1 halaman.');
        }

        // gabung_pilih: rapatkan soal tercentang berdampingan lalu beri grup halaman baru
        $dipilih = array_values(array_unique(array_map('intval', $data['soal_ids'] ?? [])));
        $selectedOrdered = array_values(array_filter($semuaIds, fn ($id) => in_array($id, $dipilih, true)));

        if (count($selectedOrdered) < 2) {
            return back()->with('error', 'Centang minimal 2 soal yang ingin digabung dalam 1 halaman.');
        }

        $firstPos = null;
        foreach ($semuaIds as $pos => $id) {
            if (in_array($id, $selectedOrdered, true)) {
                $firstPos = $pos;
                break;
            }
        }

        $sebelum = [];
        $sesudah = [];
        foreach ($semuaIds as $pos => $id) {
            if (in_array($id, $selectedOrdered, true)) {
                continue;
            }
            if ($pos < $firstPos) {
                $sebelum[] = $id;
            } else {
                $sesudah[] = $id;
            }
        }

        $urutanBaru = array_merge($sebelum, $selectedOrdered, $sesudah);

        DB::transaction(function () use ($ujian, $urutanBaru, $selectedOrdered, $nextGrup) {
            foreach ($urutanBaru as $idx => $sId) {
                DB::table('ujian_soal')
                    ->where('ujian_id', $ujian->id)
                    ->where('soal_id', $sId)
                    ->update(['urutan' => $idx + 1]);
            }

            DB::table('ujian_soal')
                ->where('ujian_id', $ujian->id)
                ->whereIn('soal_id', $selectedOrdered)
                ->update(['halaman' => $nextGrup]);
        });

        return back()->with('success', count($selectedOrdered) . ' soal terpilih berhasil dirapatkan dan digabung dalam 1 halaman.');
    }

    public function detachSoal(Ujian $ujian, Soal $soal)
    {
        $ujian->soal()->detach($soal->id);

        return back()->with('success', 'Soal dilepas dari ujian (tetap ada di bank soal).');
    }

    public function detachAll(Ujian $ujian)
    {
        $ujian->soal()->detach();

        return back()->with('success', 'Semua soal dilepas dari ujian.');
    }

    // ================= Hasil =================

    public function hasil(Request $request, Ujian $ujian)
    {
        $ujian->load(['mataKuliah', 'kelas', 'pesertaKhusus'])->loadCount('soal');
        $kelasFilterList = $ujian->targetKelasList();
        $filterKelasIds = $request->kelas ? [(int) $request->kelas] : null;

        $mahasiswa = $ujian->targetMahasiswaQuery($filterKelasIds)->get();
        $peserta = UjianPeserta::where('ujian_id', $ujian->id)->get()->keyBy('user_id');

        if ($ujian->isPaket()) {
            // Tes paket ditampilkan sebagai peringkat
            $mahasiswa = $mahasiswa->sortByDesc(fn ($m) => (float) ($peserta->get($m->id)?->nilai ?? -1))->values();
        }

        $ringkas = [
            'total' => $mahasiswa->count(),
            'selesai' => $peserta->where('status', 'selesai')->whereIn('user_id', $mahasiswa->pluck('id'))->count(),
            'berlangsung' => $peserta->where('status', 'berlangsung')->whereIn('user_id', $mahasiswa->pluck('id'))->count(),
            'rata' => round((float) $peserta->where('status', 'selesai')->whereIn('user_id', $mahasiswa->pluck('id'))->avg('nilai'), 2),
        ];

        return view('admin.ujian.hasil', compact('ujian', 'mahasiswa', 'peserta', 'ringkas', 'kelasFilterList'));
    }

    public function exportHasil(Ujian $ujian, ExcelService $excel)
    {
        $ujian->load(['mataKuliah', 'kelas', 'pesertaKhusus']);
        $mahasiswa = $ujian->targetMahasiswaQuery()->get();
        $peserta = UjianPeserta::where('ujian_id', $ujian->id)->get()->keyBy('user_id');

        $subtes = $ujian->isPaket() ? array_column($ujian->aturan ?? [], 'nama') : [];
        if ($ujian->isPaket()) {
            $mahasiswa = $mahasiswa->sortByDesc(fn ($m) => (float) ($peserta->get($m->id)?->nilai ?? -1));
        }

        $rows = $mahasiswa->values()->map(function ($m, $i) use ($peserta, $subtes, $ujian) {
            $p = $peserta->get($m->id);

            $skor = array_column($p?->rincian ?? [], 'skor', 'nama');
            $tambahan = $ujian->isPaket()
                ? array_merge(array_map(fn ($s) => $skor[$s] ?? '', $subtes), [$p?->lulus === null ? '' : ($p->lulus ? 'Memenuhi' : 'Tidak memenuhi')])
                : [];

            return array_merge([
                $i + 1, $m->username, $m->name, $m->kelas?->nama,
                $p ? ($p->isSelesai() ? 'Selesai' : ($p->isMenunggu() ? 'Siap Lanjut' : 'Berlangsung')) : 'Belum ikut',
                $p?->nilai ?? '', $p?->pelanggaran ?? '', $p?->selesai_at?->format('d/m/Y H:i') ?? '', $p?->catatan ?? '',
            ], $tambahan);
        })->all();

        return $excel->download(
            'hasil_' . $ujian->kode . '.xlsx',
            array_merge(['No', 'NIM', 'Nama', 'Kelas', 'Status', 'Nilai', 'Pelanggaran', 'Selesai', 'Catatan'], $ujian->isPaket() ? [...$subtes, 'Ambang Batas'] : []),
            $rows,
            'Hasil',
            [$ujian->judul . ' - ' . $ujian->mataKuliah->nama . ' (' . $ujian->label . ')']
        );
    }

    public function detailPeserta(Ujian $ujian, UjianPeserta $peserta, PenilaianService $penilaian)
    {
        abort_unless($peserta->ujian_id === $ujian->id, 404);
        $peserta->load(['user.kelas', 'jawaban']);
        $ujian->load('soal.passage', 'mataKuliah');
        $jawaban = $peserta->jawaban->keyBy('soal_id');
        $urutan = $peserta->urutan_soal ?: $ujian->soal->pluck('id')->all();
        $soalList = $ujian->soal->sortBy(fn ($s) => array_search($s->id, $urutan))->values();

        return view('admin.ujian.peserta', compact('ujian', 'peserta', 'jawaban', 'soalList', 'penilaian'));
    }

    public function updateSkor(Request $request, Ujian $ujian, UjianPeserta $peserta, PenilaianService $penilaian)
    {
        abort_unless($peserta->ujian_id === $ujian->id, 404);
        $skor = (array) $request->input('skor', []);
        $soalMap = $ujian->soal->keyBy('id');

        foreach ($skor as $soalId => $nilai) {
            $soal = $soalMap->get((int) $soalId);
            if (! $soal || $soal->isPg() || $nilai === null || $nilai === '') {
                continue;
            }
            $nilai = max(0, min((float) $nilai, (float) $soal->bobot));
            Jawaban::updateOrCreate(
                ['ujian_peserta_id' => $peserta->id, 'soal_id' => $soal->id],
                ['skor' => $nilai, 'skor_manual' => true]
            );
        }
        $penilaian->hitungNilai($peserta);

        return back()->with('success', 'Skor essay diperbarui. Nilai akhir: ' . $peserta->nilai);
    }

    public function resetPeserta(Ujian $ujian, UjianPeserta $peserta)
    {
        abort_unless($peserta->ujian_id === $ujian->id, 404);
        $peserta->delete();

        return back()->with('success', 'Data ujian peserta direset. Mahasiswa dapat mengulang ujian.');
    }
}
