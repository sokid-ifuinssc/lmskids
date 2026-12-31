<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriLatihan;
use App\Models\MataKuliah;
use App\Support\JenisTes;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Paket tes & kategori latihan (CPNS, Kepemiluan, dan latihan lainnya). */
class PaketController extends Controller
{
    public function index()
    {
        $kategoriList = KategoriLatihan::withCount('paket')
            ->orderBy('urutan')->orderBy('nama')->get();

        $paket = MataKuliah::where('kategori', '!=', JenisTes::KULIAH)
            ->withCount(['soal', 'ujian'])->orderBy('kategori')->orderBy('nama')->get();
        $kodeAda = MataKuliah::pluck('kode')->all();
        $belumAda = collect(JenisTes::paketAwal())->reject(fn ($p) => in_array($p['kode'], $kodeAda, true));

        return view('admin.paket.index', compact('paket', 'belumAda', 'kategoriList'));
    }

    /** Tambah kategori latihan baru (mis. PPPK, TOEFL, Psikotes). */
    public function storeKategori(Request $request)
    {
        $slugInput = trim((string) $request->input('slug'));
        $slug = Str::slug($slugInput !== '' ? $slugInput : (string) $request->input('nama'), '_');
        $slug = substr($slug, 0, 20);
        $request->merge(['slug' => $slug]);

        $data = $request->validate([
            'slug' => ['required', 'string', 'max:20', 'regex:/^[a-z0-9_]+$/', Rule::notIn([JenisTes::KULIAH]), 'unique:kategori_latihan,slug'],
            'nama' => 'required|string|max:120',
            'deskripsi' => 'nullable|string|max:255',
            'ikon' => 'nullable|string|max:60',
            'tipe_penilaian' => ['required', Rule::in(['standar', 'skd_cpns'])],
            'urutan' => 'nullable|integer|min:0|max:999',
        ], [
            'slug.not_in' => 'Kode "kuliah" sudah dipakai oleh sistem.',
            'slug.unique' => 'Kode kategori ini sudah digunakan.',
            'slug.regex' => 'Kode kategori hanya boleh huruf kecil, angka, dan garis bawah.',
        ], ['nama' => 'Nama kategori', 'slug' => 'Kode kategori']);

        KategoriLatihan::create([
            'slug' => $data['slug'],
            'nama' => trim($data['nama']),
            'deskripsi' => ! empty($data['deskripsi']) ? trim($data['deskripsi']) : null,
            'ikon' => ! empty($data['ikon']) ? trim($data['ikon']) : 'ri-book-open-line',
            'tipe_penilaian' => $data['tipe_penilaian'],
            'terbuka_untuk_mahasiswa' => $request->boolean('terbuka_untuk_mahasiswa'),
            'bisa_daftar' => $request->boolean('bisa_daftar'),
            'is_active' => $request->boolean('is_active', true),
            'urutan' => (int) ($data['urutan'] ?? (KategoriLatihan::max('urutan') + 1)),
        ]);

        return back()->with('success', "Kategori latihan \"{$data['nama']}\" berhasil ditambahkan.");
    }

    public function updateKategori(Request $request, KategoriLatihan $kategori)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:120',
            'deskripsi' => 'nullable|string|max:255',
            'ikon' => 'nullable|string|max:60',
            'tipe_penilaian' => ['required', Rule::in(['standar', 'skd_cpns'])],
            'urutan' => 'nullable|integer|min:0|max:999',
        ], [], ['nama' => 'Nama kategori']);

        $kategori->update([
            'nama' => trim($data['nama']),
            'deskripsi' => ! empty($data['deskripsi']) ? trim($data['deskripsi']) : null,
            'ikon' => ! empty($data['ikon']) ? trim($data['ikon']) : 'ri-book-open-line',
            'tipe_penilaian' => $data['tipe_penilaian'],
            'terbuka_untuk_mahasiswa' => $request->boolean('terbuka_untuk_mahasiswa'),
            'bisa_daftar' => $request->boolean('bisa_daftar'),
            'is_active' => $request->boolean('is_active'),
            'urutan' => (int) ($data['urutan'] ?? $kategori->urutan),
        ]);

        return back()->with('success', "Kategori latihan \"{$kategori->nama}\" diperbarui.");
    }

    public function destroyKategori(KategoriLatihan $kategori)
    {
        if ($kategori->paket()->exists()) {
            return back()->with('error', 'Kategori masih memiliki paket soal. Hapus paketnya terlebih dahulu.');
        }
        $nama = $kategori->nama;
        $kategori->delete();

        return back()->with('success', "Kategori latihan \"{$nama}\" dihapus.");
    }

    /** Membuat paket bawaan yang belum ada; paket yang sudah ada tidak diubah. */
    public function siapkan()
    {
        $n = 0;
        foreach (JenisTes::paketAwal() as $p) {
            $n += MataKuliah::firstOrCreate(['kode' => $p['kode']], $p + ['sks' => 1])->wasRecentlyCreated ? 1 : 0;
        }

        return back()->with('success', "$n paket awal dibuat.");
    }

    public function create(Request $request)
    {
        $kategoriList = KategoriLatihan::orderBy('urutan')->orderBy('nama')->get();
        $defaultKat = $request->kategori && $kategoriList->contains('slug', $request->kategori)
            ? $request->kategori
            : ($kategoriList->first()?->slug ?? JenisTes::CPNS);

        return view('admin.paket.form', [
            'paket' => new MataKuliah([
                'kategori' => $defaultKat,
                'durasi_bawaan' => 90,
            ]),
            'kategoriList' => $kategoriList,
        ]);
    }

    public function store(Request $request)
    {
        MataKuliah::create($this->validated($request) + ['sks' => 1]);

        return redirect()->route('admin.paket.index')->with('success', 'Paket tes ditambahkan.');
    }

    public function edit(MataKuliah $paket)
    {
        abort_unless($paket->isPaket(), 404);

        return view('admin.paket.form', [
            'paket' => $paket,
            'kategoriList' => KategoriLatihan::orderBy('urutan')->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, MataKuliah $paket)
    {
        abort_unless($paket->isPaket(), 404);
        $lama = $paket->daftarSubtes();
        $data = $this->validated($request, $paket);
        $paket->update($data);

        $hilang = $paket->soal()->whereIn('subtes', array_diff($lama, $paket->daftarSubtes()))->count();
        if ($hilang > 0) {
            session()->flash('warning', "$hilang soal masih memakai nama subtes/topik lama. Sesuaikan melalui menu Kelola Soal.");
        }

        return redirect()->route('admin.paket.index')
            ->with('success', 'Paket diperbarui. Aturan baru berlaku untuk ujian yang dibuat setelah ini.');
    }

    public function destroy(MataKuliah $paket)
    {
        abort_unless($paket->isPaket(), 404);
        if ($paket->ujian()->exists()) {
            return back()->with('error', 'Paket sudah dipakai pada ujian dan tidak dapat dihapus.');
        }
        $paket->delete();

        return back()->with('success', 'Paket beserta bank soalnya dihapus.');
    }

    /** Duplikat struktur paket (kategori, aturan subtes, durasi) tanpa menyalin soalnya agar Paket 2/3 siap di-import terpisah. */
    public function duplikat(MataKuliah $paket)
    {
        abort_unless($paket->isPaket(), 404);

        $baseKode = preg_replace('/-P\d+$/i', '', $paket->kode);
        $baseNama = preg_replace('/\s*\(Paket\s*\d+\)|\s*-\s*Paket\s*\d+|\s*Paket\s*\d+$/i', '', trim($paket->nama));
        $nomor = 2;
        do {
            $kodeBaru = mb_substr(strtoupper($baseKode) . '-P' . $nomor, 0, 30);
            $nomor++;
        } while (MataKuliah::where('kode', $kodeBaru)->exists());

        $suffixAngka = $nomor - 1;
        $baru = MataKuliah::create([
            'kode' => $kodeBaru,
            'nama' => trim($baseNama) . " Paket {$suffixAngka}",
            'sks' => $paket->sks,
            'kategori' => $paket->kategori,
            'aturan' => $paket->aturan,
            'durasi_bawaan' => $paket->durasi_bawaan,
        ]);

        return redirect()->route('admin.paket.index')
            ->with('success', "Paket baru \"{$baru->nama}\" ({$baru->kode}) berhasil dibuat dengan aturan yang sama tanpa menyalin soal. Silakan import soal baru khusus paket ini.");
    }

    private function validated(Request $request, ?MataKuliah $paket = null): array
    {
        $validSlugs = KategoriLatihan::pluck('slug')->all();
        if (empty($validSlugs)) {
            $validSlugs = [JenisTes::CPNS, JenisTes::KEPEMILUAN];
        }

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('mata_kuliah', 'kode')->ignore($paket?->id)],
            'nama' => 'required|string|max:255',
            'kategori' => ['required', Rule::in($validSlugs)],
            'durasi_bawaan' => 'required|integer|min:1|max:600',
        ] + self::aturanRules(true), [], ['aturan' => 'Subtes/topik', 'durasi_bawaan' => 'Durasi']);

        if ($paket && $paket->ujian()->exists()) {
            $data['kategori'] = $paket->kategori; // jenis penilaian tidak boleh berubah setelah dipakai
        }
        $data['kode'] = strtoupper(trim($data['kode']));
        $data['aturan'] = self::rapikanAturan($data['aturan']);

        return $data;
    }

    public static function aturanRules(bool $wajib): array
    {
        return [
            'aturan' => $wajib ? 'required|array|min:1|max:20' : 'nullable|array|max:20',
            'aturan.*.nama' => 'required|string|max:60|distinct:ignore_case',
            'aturan.*.jumlah' => 'required|integer|min:0|max:300',
            'aturan.*.ambang' => 'nullable|numeric|min:0|max:9999',
        ];
    }

    public static function rapikanAturan(array $aturan): array
    {
        return array_values(array_map(fn ($a) => [
            'nama' => trim($a['nama']),
            'jumlah' => (int) $a['jumlah'],
            'ambang' => ($a['ambang'] ?? '') === '' ? null : (float) $a['ambang'],
        ], $aturan));
    }
}
