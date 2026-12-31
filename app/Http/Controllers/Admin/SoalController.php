<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataKuliah;
use App\Models\Passage;
use App\Models\Soal;
use App\Models\Ujian;
use App\Services\ExcelService;
use App\Support\HtmlSoal;
use App\Support\JenisTes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SoalController extends Controller
{
    public function index(Request $request)
    {
        $kategori = JenisTes::dari($request->kategori, null)
            ?? ($request->mk ? MataKuliah::find($request->mk)?->kategori : null)
            ?? JenisTes::KULIAH;
        $mkList = MataKuliah::kategori($kategori)->withCount('soal')->orderBy('nama')->get();

        $soal = Soal::with(['mataKuliah', 'passage', 'ujian:id,kode,judul'])->withCount('ujian')
            ->whereIn('mata_kuliah_id', $mkList->pluck('id'))
            ->when($request->subtes, fn ($q, $v) => $q->where('subtes', $v))
            ->when($request->mk, fn ($q, $v) => $q->where('mata_kuliah_id', $v))
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->when($request->status_pakai === 'belum', fn ($q) => $q->doesntHave('ujian'))
            ->when($request->status_pakai === 'sudah', fn ($q) => $q->has('ujian'))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('pertanyaan', 'like', "%$v%")
                ->orWhereHas('passage', fn ($p) => $p->where('content', 'like', "%$v%"))))
            ->latest()
            ->paginate(15)->withQueryString();

        return view('admin.soal.index', compact('soal', 'mkList', 'kategori'));
    }

    public function create(Request $request)
    {
        $mkId = $request->mk;
        if (! $mkId && $request->filled('kategori')) {
            $kat = JenisTes::dari($request->kategori, null);
            if ($kat) {
                $mkId = MataKuliah::kategori($kat)->orderBy('id')->value('id');
            }
        }

        return view('admin.soal.form', [
            'soal' => new Soal([
                'tipe' => $request->get('tipe', 'pg'),
                'mata_kuliah_id' => $mkId,
                'subtes' => $request->subtes,
                'passage_id' => $request->passage_id,
                'bobot' => JenisTes::isSkdCpns(MataKuliah::find($mkId)?->kategori) ? 5 : 1,
            ]),
            'mkList' => MataKuliah::orderBy('nama')->get(),
            'passageList' => Passage::latest()->get(),
            'ujianId' => $request->ujian,
        ]);
    }

    public function store(Request $request)
    {
        $soal = Soal::create(self::dataSoal($request));

        // Dibuka dari halaman ujian: langsung pasang ke ujian tersebut
        $ujian = $request->ujian_id ? Ujian::find($request->ujian_id) : null;
        if ($ujian && $ujian->mata_kuliah_id === $soal->mata_kuliah_id) {
            $ujian->soal()->attach($soal->id, ['urutan' => (int) $ujian->soal()->max('ujian_soal.urutan') + 1]);
        }

        $redirect = $request->boolean('lagi')
            ? redirect()->route('admin.soal.create', array_filter([
                'tipe' => $request->tipe, 'mk' => $request->mata_kuliah_id, 'subtes' => $soal->subtes, 'passage_id' => $soal->passage_id, 'ujian' => $ujian?->id,
            ]))
            : ($ujian ? redirect()->route('admin.ujian.soal', $ujian) : redirect()->route('admin.soal.index', ['mk' => $request->mata_kuliah_id]));

        return $redirect->with('success', 'Soal berhasil disimpan ke bank soal.');
    }

    public function preview(Soal $soal)
    {
        $soal->load(['mataKuliah', 'passage']);

        return view('admin.soal.preview', compact('soal'));
    }

    public function edit(Soal $soal)
    {
        return view('admin.soal.form', [
            'soal' => $soal,
            'mkList' => MataKuliah::orderBy('nama')->get(),
            'passageList' => Passage::latest()->get(),
        ]);
    }

    public function update(Request $request, Soal $soal)
    {
        $soal->update(self::dataSoal($request, $soal));

        return redirect()->route('admin.soal.index', ['mk' => $soal->mata_kuliah_id])->with('success', 'Soal diperbarui.');
    }

    public function destroy(Soal $soal)
    {
        self::hapusFileMedia($soal);
        $soal->delete();

        return back()->with('success', 'Soal dihapus.');
    }

    private static function hapusFileMedia(Soal $soal): void
    {
        if ($soal->gambar) {
            File::delete(public_path($soal->gambar));
        }
        foreach ((array) $soal->opsi_gambar as $path) {
            if (is_string($path) && $path !== '') {
                File::delete(public_path($path));
            }
        }
    }

    public function bulkDestroy(Request $request)
    {
        if ($request->boolean('all')) {
            $query = Soal::whereHas('mataKuliah', fn ($q) => $q->where('kategori', JenisTes::dari($request->kategori)));
            if ($request->filled('subtes')) {
                $query->where('subtes', $request->subtes);
            }
            if ($request->filled('mk')) {
                $query->where('mata_kuliah_id', $request->mk);
            }
            if ($request->filled('tipe')) {
                $query->where('tipe', $request->tipe);
            }
            if ($request->filled('q')) {
                $query->where('pertanyaan', 'like', '%' . $request->q . '%');
            }
            $toDelete = $query->get();
            $toDelete->each(fn ($s) => self::hapusFileMedia($s));
            $n = $query->delete();

            return back()->with('success', "$n soal berhasil dihapus.");
        }

        $ids = (array) $request->input('ids', []);
        if (empty($ids)) {
            return back()->with('error', 'Tidak ada soal yang dipilih.');
        }

        $toDelete = Soal::whereIn('id', $ids)->get();
        $toDelete->each(fn ($s) => self::hapusFileMedia($s));
        $n = Soal::whereIn('id', $ids)->delete();

        return back()->with('success', "$n soal berhasil dihapus.");
    }

    public static function rules(): array
    {
        return [
            'mata_kuliah_id' => 'required|exists:mata_kuliah,id',
            'tipe' => 'required|in:pg,essay',
            'pertanyaan' => 'required|string',
            'opsi_a' => 'nullable|string',
            'opsi_b' => 'nullable|string',
            'opsi_c' => 'nullable|string',
            'opsi_d' => 'nullable|string',
            'opsi_e' => 'nullable|string',
            'opsi_gambar_baru' => 'nullable|array',
            'opsi_gambar_baru.*' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
            'hapus_opsi_gambar' => 'nullable|array',
            'hapus_opsi_gambar.*' => 'nullable|boolean',
            'per_opsi' => 'nullable|boolean',
            'kunci' => [Rule::requiredIf(fn () => request('tipe') === 'pg' && ! request()->boolean('per_opsi')), 'nullable', 'in:A,B,C,D,E'],
            'bobot_opsi' => 'nullable|array|required_if:per_opsi,1',
            'bobot_opsi.*' => 'nullable|required_if:per_opsi,1|integer|between:1,5|distinct',
            'subtes' => 'nullable|string|max:60',
            'pembahasan' => 'nullable|string|max:10000',
            'gambar_baru' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
            'hapus_gambar' => 'nullable|boolean',
            'video_url' => 'nullable|url|max:255',
            'passage_id' => 'nullable|exists:passages,id',
            'wacana_baru' => 'nullable|string|max:15000',
            'kata_kunci' => 'required_if:tipe,essay|nullable|string',
            'bobot' => 'required|integer|min:1|max:100',
        ];
    }

    public static function attributes(): array
    {
        return [
            'mata_kuliah_id' => 'Mata kuliah', 'opsi_a' => 'Pilihan A', 'opsi_b' => 'Pilihan B',
            'opsi_c' => 'Pilihan C', 'opsi_d' => 'Pilihan D', 'kunci' => 'Kunci jawaban',
            'kata_kunci' => 'Kata kunci jawaban', 'opsi_e' => 'Pilihan E', 'bobot_opsi.*' => 'Nilai opsi',
            'opsi_gambar_baru.*' => 'Gambar pilihan jawaban',
            'subtes' => 'Subtes/topik', 'gambar_baru' => 'Gambar',
            'video_url' => 'Link video YouTube', 'passage_id' => 'Bacaan / wacana', 'wacana_baru' => 'Bacaan baru',
        ];
    }

    /** Validasi dan rapikan data soal; dipakai bank soal dan halaman ujian. */
    public static function dataSoal(Request $request, ?Soal $lama = null): array
    {
        $paket = MataKuliah::find($request->input('mata_kuliah_id'));
        $isPaket = (bool) $paket?->isPaket();
        $rules = self::rules();
        if ($isPaket) {
            $rules['subtes'] = ['required', Rule::in($paket->daftarSubtes())];
            $rules['tipe'] = 'required|in:pg';
        } else {
            $request->merge(['per_opsi' => null, 'bobot_opsi' => null, 'subtes' => null]);
        }
        $data = $request->validate($rules, [
            'bobot_opsi.*.distinct' => 'Nilai 1 sampai 5 masing-masing hanya boleh dipakai satu kali.',
        ], self::attributes());

        $perOpsi = $request->boolean('per_opsi');
        if ($perOpsi) {
            $nilai = array_map('intval', array_intersect_key($data['bobot_opsi'], array_flip(['A', 'B', 'C', 'D', 'E'])));
            if (count($nilai) !== 5) {
                throw ValidationException::withMessages(['bobot_opsi' => 'Isi nilai untuk kelima opsi A sampai E.']);
            }
            $data['bobot_opsi'] = $nilai;
            $data['bobot'] = 5;
            $data['kunci'] = null;
        } else {
            $data['bobot_opsi'] = null;
        }

        if ($data['tipe'] === 'essay') {
            foreach ((array) ($lama?->opsi_gambar ?? []) as $oldPath) {
                if (is_string($oldPath) && $oldPath !== '') {
                    File::delete(public_path($oldPath));
                }
            }
            $data = array_merge($data, [
                'opsi_a' => null, 'opsi_b' => null, 'opsi_c' => null, 'opsi_d' => null, 'opsi_e' => null,
                'opsi_gambar' => null, 'kunci' => null,
            ]);
        } else {
            $data['kata_kunci'] = null;

            // Proses gambar per pilihan jawaban (A–E)
            $opsiGambar = is_array($lama?->opsi_gambar) ? $lama->opsi_gambar : [];
            $hapusList = (array) $request->input('hapus_opsi_gambar', []);
            $destDir = public_path('uploads/soal/opsi');

            foreach (['A', 'B', 'C', 'D', 'E'] as $opt) {
                $lower = strtolower($opt);
                $uploaded = $request->file("opsi_gambar_baru.{$opt}") ?? $request->file("opsi_gambar_baru.{$lower}");
                $shouldDelete = ! empty($hapusList[$opt]) || ! empty($hapusList[$lower]);

                if ($shouldDelete && ! empty($opsiGambar[$opt])) {
                    File::delete(public_path($opsiGambar[$opt]));
                    unset($opsiGambar[$opt]);
                }
                if ($uploaded && $uploaded->isValid()) {
                    if (! empty($opsiGambar[$opt])) {
                        File::delete(public_path($opsiGambar[$opt]));
                    }
                    if (! File::isDirectory($destDir)) {
                        File::makeDirectory($destDir, 0755, true);
                    }
                    $namaFile = Str::random(24) . '.' . ($uploaded->guessExtension() ?: $uploaded->getClientOriginalExtension());
                    $uploaded->move($destDir, $namaFile);
                    $opsiGambar[$opt] = 'uploads/soal/opsi/' . $namaFile;
                }
            }

            // Validasi: setiap opsi wajib A–D (dan E bila dipilih sebagai kunci / soal berbobot) harus berisi teks ATAU gambar
            $errorsOpsi = [];
            foreach (['A', 'B', 'C', 'D'] as $opt) {
                $field = 'opsi_' . strtolower($opt);
                if (trim((string) ($data[$field] ?? '')) === '' && empty($opsiGambar[$opt])) {
                    $errorsOpsi[$field] = "Pilihan {$opt} wajib diisi teks atau gambar.";
                }
            }
            $perluE = strtoupper((string) ($data['kunci'] ?? '')) === 'E' || $perOpsi;
            if ($perluE && trim((string) ($data['opsi_e'] ?? '')) === '' && empty($opsiGambar['E'])) {
                $errorsOpsi['opsi_e'] = 'Pilihan E wajib diisi teks atau gambar.';
            }
            if (! empty($errorsOpsi)) {
                throw ValidationException::withMessages($errorsOpsi);
            }

            $data['opsi_gambar'] = ! empty($opsiGambar) ? $opsiGambar : null;
        }

        // Sanitasi HTML ringan (bold, italic, tabel, daftar, Arab/RTL) — aman dari XSS
        foreach (['pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'pembahasan'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = HtmlSoal::sanitasi($data[$field]);
            }
        }

        // Proses Bacaan / Wacana Bersama (Passage)
        $mkId = (int) $data['mata_kuliah_id'];
        $wacanaBaru = trim(HtmlSoal::sanitasi((string) ($data['wacana_baru'] ?? '')));
        if ($wacanaBaru !== '') {
            $passage = Passage::firstOrCreate([
                'mata_kuliah_id' => $mkId,
                'content' => $wacanaBaru,
            ]);
            $data['passage_id'] = $passage->id;
        } elseif (! empty($data['passage_id'])) {
            $validPassage = Passage::where('id', $data['passage_id'])->where('mata_kuliah_id', $mkId)->exists();
            if (! $validPassage) {
                $data['passage_id'] = null;
            }
        } else {
            $data['passage_id'] = null;
        }

        $data['video_url'] = trim((string) ($data['video_url'] ?? '')) ?: null;

        if ($request->hasFile('gambar_baru')) {
            $file = $request->file('gambar_baru');
            $nama = Str::random(24) . '.' . $file->guessExtension();
            $file->move(public_path('uploads/soal'), $nama);
            $data['gambar'] = 'uploads/soal/' . $nama;
        } elseif ($request->boolean('hapus_gambar')) {
            $data['gambar'] = null;
        }
        if ($lama?->gambar && array_key_exists('gambar', $data)) {
            File::delete(public_path($lama->gambar));
        }
        unset($data['per_opsi'], $data['gambar_baru'], $data['hapus_gambar'], $data['wacana_baru'], $data['opsi_gambar_baru'], $data['hapus_opsi_gambar']);

        return $data;
    }

    // ---------------- Excel ----------------

    private const KOLOM_PAKET = [
        'subtes', 'pertanyaan', 'a', 'b', 'c', 'd', 'e', 'kunci', 'bobot',
        'nilai_a', 'nilai_b', 'nilai_c', 'nilai_d', 'nilai_e', 'pembahasan',
    ];

    public function template(string $tipe, Request $request, ExcelService $excel)
    {
        if ($tipe === 'essay') {
            return $excel->download('template_soal_essay.xlsx', ['pertanyaan', 'kata_kunci', 'bobot', 'wacana', 'video_url'], [
                ['Jelaskan pengertian basis data!', 'kumpulan data, terorganisir, terstruktur, tabel', 5, '', ''],
                ['Sebutkan fungsi DBMS!', 'mengelola, menyimpan, keamanan, akses data', 5, '', ''],
            ], 'Soal Essay', ['Kata kunci dipisahkan koma. Kolom wacana dan video_url bersifat opsional. Gambar dapat disisipkan langsung ke sel pertanyaan atau kolom gambar.']);
        }
        if ($tipe === 'pg') {
            return $excel->download('template_soal_pg.xlsx', ['pertanyaan', 'gambar', 'a', 'gambar_a', 'b', 'gambar_b', 'c', 'gambar_c', 'd', 'gambar_d', 'e', 'gambar_e', 'kunci', 'bobot', 'wacana', 'video_url'], [
                ['Ibukota Indonesia adalah ...', '', 'Bandung', '', 'Jakarta', '', 'Surabaya', '', 'Medan', '', '', '', 'B', 1, '', ''],
                ['2 + 2 = ...', '', '3', '', '4', '', '5', '', '6', '', '', '', 'B', 1, '', ''],
            ], 'Soal PG', ['Kolom kunci diisi huruf A/B/C/D/E. Sisipkan gambar langsung di kolom pertanyaan/gambar atau di kolom a–e/gambar_a–gambar_e (opsi boleh teks saja, gambar saja, atau keduanya).']);
        }

        // Paket tes: CPNS, Kepemiluan, atau kategori latihan dinamis lainnya
        $paket = $request->filled('mk') ? MataKuliah::find($request->mk) : null;
        if ($paket && ! $paket->isPaket()) {
            $paket = null;
        }
        $slug = $paket?->kategori ?? $tipe;
        $paketContoh = $paket ?? MataKuliah::where('kategori', $slug)->orderBy('id')->first();
        $subtesList = $paketContoh?->daftarSubtes() ?? [];
        $labelKat = JenisTes::label($slug);
        $isSkd = JenisTes::isSkdCpns($slug);
        $fileSuffix = $paket ? '_' . strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '_', $paket->kode)) : '_' . strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '_', $slug));

        if ($slug === 'cpns' && empty($subtesList)) {
            $rows = [
                ['TWK', 'Dasar negara Indonesia adalah ...', 'Pancasila', 'Demokrasi', 'Reformasi', 'Federalisme', 'Monarki', 'A', 5, '', '', '', '', '', 'Pancasila adalah dasar negara.'],
                ['TIU', '2, 4, 8, 16, ...', '20', '24', '30', '32', '36', 'D', 5, '', '', '', '', '', 'Setiap suku dikali 2.'],
                ['TKP', 'Rekan kerja kesulitan menyelesaikan tugas. Sikap saya ...', 'Membiarkan', 'Melaporkan ke atasan', 'Menunggu diminta', 'Menanyakan kesulitannya', 'Membantu setelah tugas saya selesai', '', '', 1, 2, 3, 4, 5, ''],
            ];
            $catatan = ['TWK/TIU: isi kunci. TKP: kosongkan kunci, isi nilai_a sampai nilai_e dengan angka 1-5 (masing-masing sekali).'];
        } elseif ($isSkd) {
            $s1 = $subtesList[0] ?? 'TWK';
            $s2 = $subtesList[1] ?? ($subtesList[0] ?? 'TIU');
            $s3 = $subtesList[2] ?? ($subtesList[0] ?? 'TKP');
            $rows = [
                [$s1, 'Contoh pertanyaan ' . $s1 . ' ...', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'A', 5, '', '', '', '', '', 'Tulis pembahasan di sini.'],
                [$s2, 'Contoh pertanyaan ' . $s2 . ' ...', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'B', 5, '', '', '', '', '', 'Tulis pembahasan di sini.'],
                [$s3, 'Contoh pertanyaan berbobot (1-5) untuk ' . $s3 . ' ...', 'Pilihan 1', 'Pilihan 2', 'Pilihan 3', 'Pilihan 4', 'Pilihan 5', '', '', 1, 2, 3, 4, 5, ''],
            ];
            $catatan = ["Kategori {$labelKat}: isi kolom subtes persis sesuai aturan di menu Paket Tes. Untuk soal berbobot, kosongkan kunci dan isi nilai_a..nilai_e dengan 1-5 unik."];
        } else {
            $namaTopik = $subtesList ?: ($slug === 'kepemiluan' ? ['Pancasila dan UUD 1945'] : ['Topik 1']);
            $rows = [];
            foreach (array_slice($namaTopik, 0, 5) as $idx => $topik) {
                $rows[] = [
                    $topik,
                    "Contoh pertanyaan untuk {$topik} (" . ($idx + 1) . ') ...',
                    'Opsi A',
                    'Opsi B',
                    'Opsi C',
                    'Opsi D',
                    '',
                    'A',
                    1,
                    '', '', '', '', '',
                    'Tulis pembahasan dan dasar hukum/materi di sini.',
                ];
            }
            $catatan = ['Kolom subtes diisi nama topik yang sama persis dengan di menu Paket Tes. Kolom e dan pembahasan boleh kosong.'];
        }

        $sheetTitle = mb_substr('Soal ' . $labelKat, 0, 31);

        return $excel->download("template_soal{$fileSuffix}.xlsx", self::KOLOM_PAKET, $rows, $sheetTitle, $catatan);
    }

    public function export(Request $request, ExcelService $excel)
    {
        $tipe = $request->get('tipe', 'pg') === 'essay' ? 'essay' : 'pg';
        $mk = $request->mk ? MataKuliah::find($request->mk) : null;
        $kategori = $mk?->kategori ?? JenisTes::dari($request->kategori);
        $soal = Soal::with('passage')
            ->when($kategori === JenisTes::KULIAH, fn ($q) => $q->where('tipe', $tipe))
            ->whereHas('mataKuliah', fn ($q) => $q->where('kategori', $kategori))
            ->when($request->mk, fn ($q, $v) => $q->where('mata_kuliah_id', $v))
            ->when($request->subtes, fn ($q, $v) => $q->where('subtes', $v))
            ->orderBy('id')->get();
        $suffix = $mk ? '_' . $mk->kode : '';

        if ($kategori !== JenisTes::KULIAH) {
            $rows = $soal->map(fn ($s) => [
                $s->subtes, $s->pertanyaan, $s->opsi_a, $s->opsi_b, $s->opsi_c, $s->opsi_d, $s->opsi_e, $s->kunci,
                $s->isBerbobot() ? '' : $s->bobot,
                ...array_map(fn ($o) => $s->bobot_opsi[$o] ?? '', ['A', 'B', 'C', 'D', 'E']),
                $s->pembahasan,
            ])->all();

            return $excel->download("bank_soal_{$kategori}{$suffix}.xlsx", self::KOLOM_PAKET, $rows, 'Bank Soal');
        }

        if ($tipe === 'essay') {
            $rows = $soal->map(fn ($s) => [$s->pertanyaan, $s->kata_kunci, $s->bobot, $s->passage?->content ?? '', $s->video_url ?? ''])->all();

            return $excel->download("bank_soal_essay{$suffix}.xlsx", ['pertanyaan', 'kata_kunci', 'bobot', 'wacana', 'video_url'], $rows, 'Soal Essay');
        }
        $rows = $soal->map(fn ($s) => [$s->pertanyaan, $s->opsi_a, $s->opsi_b, $s->opsi_c, $s->opsi_d, $s->opsi_e ?? '', $s->kunci, $s->bobot, $s->passage?->content ?? '', $s->video_url ?? ''])->all();

        return $excel->download("bank_soal_pg{$suffix}.xlsx", ['pertanyaan', 'a', 'b', 'c', 'd', 'e', 'kunci', 'bobot', 'wacana', 'video_url'], $rows, 'Soal PG');
    }

    /** Simpan gambar hasil ekstrak dari sel Excel ke public/uploads/soal(/opsi). */
    private static function simpanGambarExcel(array $rowImages, array &$savedFiles): array
    {
        $gambarSoal = null;
        $opsiGambar = [];

        $simpan = function (array $imgData, string $subdir) use (&$savedFiles): string {
            $dir = public_path($subdir);
            if (! File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $nama = Str::random(24) . '.' . $imgData['ext'];
            $fullPath = $dir . DIRECTORY_SEPARATOR . $nama;
            File::put($fullPath, $imgData['bytes']);
            $savedFiles[] = $fullPath;

            return trim($subdir, '/') . '/' . $nama;
        };

        $soalImgData = $rowImages['gambar'] ?? $rowImages['pertanyaan'] ?? null;
        if (is_array($soalImgData) && ! empty($soalImgData['bytes'])) {
            $gambarSoal = $simpan($soalImgData, 'uploads/soal');
        }

        foreach (['A', 'B', 'C', 'D', 'E'] as $opt) {
            $lower = strtolower($opt);
            $optImgData = $rowImages['gambar_' . $lower] ?? $rowImages[$lower] ?? null;
            if (is_array($optImgData) && ! empty($optImgData['bytes'])) {
                $opsiGambar[$opt] = $simpan($optImgData, 'uploads/soal/opsi');
            }
        }

        return [
            'gambar' => $gambarSoal,
            'opsi_gambar' => $opsiGambar,
        ];
    }

    private static function hapusDaftarFile(array $paths): void
    {
        foreach ($paths as $p) {
            if (is_string($p) && File::exists($p)) {
                File::delete($p);
            }
        }
    }

    public function import(Request $request, ExcelService $excel)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $request->validate([
            'mata_kuliah_id' => 'required|exists:mata_kuliah,id',
            'tipe' => 'required|in:pg,essay,paket',
            'file' => 'required|file|mimes:xlsx,xls,csv|max:15360',
            'ujian_id' => 'nullable|exists:ujian,id',
        ], [], ['mata_kuliah_id' => 'Mata kuliah', 'file' => 'File Excel']);

        $paket = MataKuliah::find($request->mata_kuliah_id);
        if ($paket->isPaket()) {
            return $this->importPaket($request, $excel, $paket);
        }
        if ($request->tipe === 'paket') {
            return back()->with('error', 'Format soal CPNS/Kepemiluan hanya untuk Paket Tes.');
        }

        $tipe = $request->tipe;
        $required = $tipe === 'pg' ? ['pertanyaan', 'a', 'b', 'c', 'd', 'kunci'] : ['pertanyaan', 'kata_kunci'];

        try {
            $rows = $excel->readWithImages($request->file('file'), $required);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        $masuk = $lewati = $duplikat = $jumlahGambar = 0;
        $ids = [];
        $savedFiles = [];
        $lewatiDuplikat = $request->boolean('lewati_duplikat');
        $normTeks = fn (string $t) => mb_strtolower(trim(preg_replace('/\s+/', ' ', strip_tags($t))));
        $existingTexts = [];
        if ($lewatiDuplikat) {
            Soal::whereHas('mataKuliah', fn ($q) => $q->where('kategori', $paket->kategori))
                ->pluck('pertanyaan')
                ->each(function ($t) use (&$existingTexts, $normTeks) {
                    $key = $normTeks((string) $t);
                    if ($key !== '') {
                        $existingTexts[$key] = true;
                    }
                });
        }

        try {
            DB::transaction(function () use ($rows, $tipe, $request, $lewatiDuplikat, $normTeks, &$existingTexts, &$masuk, &$lewati, &$duplikat, &$ids, &$jumlahGambar, &$savedFiles) {
                foreach ($rows as $r) {
                    $rowSaved = [];
                    $imgInfo = self::simpanGambarExcel($r['_images'] ?? [], $rowSaved);
                    $gambarSoal = $imgInfo['gambar'];
                    $opsiGambar = $imgInfo['opsi_gambar'];

                    $teksPertanyaan = trim((string) ($r['pertanyaan'] ?? ''));
                    if ($teksPertanyaan === '' && $gambarSoal === null) {
                        self::hapusDaftarFile($rowSaved);
                        $lewati++;
                        continue;
                    }

                    $normKey = $normTeks($teksPertanyaan);
                    if ($lewatiDuplikat && $normKey !== '' && isset($existingTexts[$normKey])) {
                        self::hapusDaftarFile($rowSaved);
                        $duplikat++;
                        continue;
                    }

                    $bobot = max(1, (int) ($r['bobot'] ?? 1) ?: 1);
                    $wacanaText = trim(HtmlSoal::sanitasi((string) ($r['wacana'] ?? '')));
                    $passageId = null;
                    if ($wacanaText !== '') {
                        $passageId = Passage::firstOrCreate([
                            'mata_kuliah_id' => $request->mata_kuliah_id,
                            'content' => $wacanaText,
                        ])->id;
                    }
                    $videoUrl = trim((string) ($r['video_url'] ?? ''));
                    $videoUrl = ($videoUrl !== '' && filter_var($videoUrl, FILTER_VALIDATE_URL)) ? mb_substr($videoUrl, 0, 255) : null;

                    if ($tipe === 'pg') {
                        $kunci = strtoupper(trim($r['kunci'] ?? ''));
                        $opsiE = trim((string) ($r['e'] ?? ''));
                        $validOpsi = fn (string $opt) => trim((string) ($r[strtolower($opt)] ?? '')) !== '' || ! empty($opsiGambar[$opt]);

                        if (! in_array($kunci, ['A', 'B', 'C', 'D', 'E'], true)
                            || ($kunci === 'E' && ! $validOpsi('E'))
                            || ! $validOpsi('A') || ! $validOpsi('B') || ! $validOpsi('C') || ! $validOpsi('D')) {
                            self::hapusDaftarFile($rowSaved);
                            $lewati++;
                            continue;
                        }
                        $soal = Soal::create([
                            'mata_kuliah_id' => $request->mata_kuliah_id, 'tipe' => 'pg',
                            'pertanyaan' => HtmlSoal::sanitasi($teksPertanyaan),
                            'opsi_a' => HtmlSoal::sanitasi((string) ($r['a'] ?? '')),
                            'opsi_b' => HtmlSoal::sanitasi((string) ($r['b'] ?? '')),
                            'opsi_c' => HtmlSoal::sanitasi((string) ($r['c'] ?? '')),
                            'opsi_d' => HtmlSoal::sanitasi((string) ($r['d'] ?? '')),
                            'opsi_e' => $opsiE !== '' ? HtmlSoal::sanitasi($opsiE) : null,
                            'opsi_gambar' => ! empty($opsiGambar) ? $opsiGambar : null,
                            'gambar' => $gambarSoal,
                            'kunci' => $kunci, 'bobot' => $bobot,
                            'passage_id' => $passageId, 'video_url' => $videoUrl,
                        ]);
                    } else {
                        if (($r['kata_kunci'] ?? '') === '') {
                            self::hapusDaftarFile($rowSaved);
                            $lewati++;
                            continue;
                        }
                        $soal = Soal::create([
                            'mata_kuliah_id' => $request->mata_kuliah_id, 'tipe' => 'essay',
                            'pertanyaan' => HtmlSoal::sanitasi($teksPertanyaan),
                            'gambar' => $gambarSoal,
                            'kata_kunci' => $r['kata_kunci'], 'bobot' => $bobot,
                            'passage_id' => $passageId, 'video_url' => $videoUrl,
                        ]);
                    }

                    $savedFiles = array_merge($savedFiles, $rowSaved);
                    $jumlahGambar += count($rowSaved);
                    if ($normKey !== '') {
                        $existingTexts[$normKey] = true;
                    }
                    $ids[] = $soal->id;
                    $masuk++;
                }

                // Jika import dilakukan dari halaman ujian, langsung pasang ke ujian tersebut
                if ($request->ujian_id && $ids) {
                    $ujian = \App\Models\Ujian::find($request->ujian_id);
                    $start = (int) $ujian->soal()->max('ujian_soal.urutan');
                    $attach = [];
                    foreach ($ids as $i => $id) {
                        $attach[$id] = ['urutan' => $start + $i + 1];
                    }
                    $ujian->soal()->syncWithoutDetaching($attach);
                }
            });
        } catch (\Throwable $e) {
            self::hapusDaftarFile($savedFiles);

            return back()->with('error', 'Gagal mengimpor file: ' . $e->getMessage());
        }

        $infoGambar = $jumlahGambar > 0 ? " ($jumlahGambar gambar tersemat ikut tersimpan)" : '';
        $infoDup = $duplikat > 0 ? ", $duplikat duplikat dilewati" : '';

        return back()->with('success', "Import selesai: $masuk soal masuk ke bank soal" . ($request->ujian_id ? ' & ujian' : '') . "$infoGambar$infoDup, $lewati baris dilewati.");
    }

    /** Import soal CPNS/kepemiluan (mendukung gambar tersemat & deteksi duplikat opsional). Bila ada baris salah, tidak ada yang disimpan dan file gambar dibersihkan. */
    private function importPaket(Request $request, ExcelService $excel, MataKuliah $paket)
    {
        try {
            $rows = $excel->readWithImages($request->file('file'), ['subtes', 'pertanyaan', 'a', 'b', 'c', 'd']);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        $subtes = collect($paket->daftarSubtes())->keyBy(fn ($n) => mb_strtolower($n));
        $huruf = ['a', 'b', 'c', 'd', 'e'];
        $siap = $salah = $savedFiles = [];
        $jumlahGambar = $duplikat = 0;

        $lewatiDuplikat = $request->boolean('lewati_duplikat');
        $normTeks = fn (string $t) => mb_strtolower(trim(preg_replace('/\s+/', ' ', strip_tags($t))));
        $existingTexts = [];
        if ($lewatiDuplikat) {
            Soal::whereHas('mataKuliah', fn ($q) => $q->where('kategori', $paket->kategori))
                ->pluck('pertanyaan')
                ->each(function ($t) use (&$existingTexts, $normTeks) {
                    $key = $normTeks((string) $t);
                    if ($key !== '') {
                        $existingTexts[$key] = true;
                    }
                });
        }

        foreach ($rows as $i => $r) {
            $g = fn ($k) => trim((string) ($r[$k] ?? ''));
            $rowImages = $r['_images'] ?? [];
            $punyaGambarSoal = ! empty($rowImages['gambar']) || ! empty($rowImages['pertanyaan']);
            $punyaGambarOpsi = fn (string $h) => ! empty($rowImages['gambar_' . $h]) || ! empty($rowImages[$h]);

            $normKey = $normTeks($g('pertanyaan'));
            if ($lewatiDuplikat && $normKey !== '' && isset($existingTexts[$normKey])) {
                $duplikat++;
                continue;
            }

            $masalah = [];
            $namaSubtes = $subtes->get(mb_strtolower($g('subtes')));
            if (! $namaSubtes) {
                $masalah[] = 'subtes "' . $g('subtes') . '" tidak ada di paket ini';
            }
            if ($g('pertanyaan') === '' && ! $punyaGambarSoal) {
                $masalah[] = 'pertanyaan kosong';
            }
            foreach (['a', 'b', 'c', 'd'] as $h) {
                if ($g($h) === '' && ! $punyaGambarOpsi($h)) {
                    $masalah[] = 'opsi ' . strtoupper($h) . ' kosong';
                }
            }

            $nilai = array_filter(array_combine(['A', 'B', 'C', 'D', 'E'], array_map(fn ($h) => $g('nilai_' . $h), $huruf)), fn ($v) => $v !== '');
            $kunci = strtoupper($g('kunci'));
            if ($nilai) {
                $urut = array_values($nilai);
                sort($urut);
                if ($urut !== ['1', '2', '3', '4', '5'] || ($g('e') === '' && ! $punyaGambarOpsi('e'))) {
                    $masalah[] = 'nilai opsi harus 1-5, masing-masing sekali, dan opsi E terisi';
                }
            } elseif (! in_array($kunci, ['A', 'B', 'C', 'D', 'E'], true) || ($kunci === 'E' && $g('e') === '' && ! $punyaGambarOpsi('e'))) {
                $masalah[] = 'kunci tidak valid';
            }

            if ($masalah) {
                $salah[] = 'Soal ke-' . ($i + 1) . ': ' . implode('; ', $masalah);
                continue;
            }

            $rowSaved = [];
            $imgInfo = self::simpanGambarExcel($rowImages, $rowSaved);
            $savedFiles = array_merge($savedFiles, $rowSaved);
            $jumlahGambar += count($rowSaved);
            if ($normKey !== '') {
                $existingTexts[$normKey] = true;
            }

            $bawaan = JenisTes::isSkdCpns($paket->kategori) ? 5 : 1;
            $siap[] = [
                'mata_kuliah_id' => $paket->id, 'tipe' => 'pg', 'subtes' => $namaSubtes, 'pertanyaan' => $g('pertanyaan'),
                'opsi_a' => $g('a'), 'opsi_b' => $g('b'), 'opsi_c' => $g('c'), 'opsi_d' => $g('d'), 'opsi_e' => $g('e') ?: null,
                'gambar' => $imgInfo['gambar'],
                'opsi_gambar' => ! empty($imgInfo['opsi_gambar']) ? $imgInfo['opsi_gambar'] : null,
                'kunci' => $nilai ? null : $kunci,
                'bobot' => $nilai ? 5 : min(100, max(1, (int) $g('bobot') ?: $bawaan)),
                'bobot_opsi' => $nilai ? array_map('intval', $nilai) : null,
                'pembahasan' => $g('pembahasan') ?: null,
            ];
        }

        if ($salah) {
            self::hapusDaftarFile($savedFiles);
            $tampil = array_slice($salah, 0, 20);
            if (count($salah) > 20) {
                $tampil[] = 'dan ' . (count($salah) - 20) . ' baris lainnya.';
            }

            return back()->withErrors(array_merge(['Import dibatalkan, belum ada soal yang disimpan. Perbaiki baris berikut:'], $tampil));
        }

        $ujian = $request->ujian_id ? Ujian::find($request->ujian_id) : null;
        try {
            DB::transaction(function () use ($siap, $ujian) {
                $createdIds = [];
                foreach ($siap as $d) {
                    $createdIds[] = Soal::create($d)->id;
                }
                if ($ujian && $createdIds) {
                    $start = (int) $ujian->soal()->max('ujian_soal.urutan');
                    $attach = [];
                    foreach ($createdIds as $i => $id) {
                        $attach[$id] = ['urutan' => $start + $i + 1];
                    }
                    $ujian->soal()->syncWithoutDetaching($attach);
                }
            });
        } catch (\Throwable $e) {
            self::hapusDaftarFile($savedFiles);

            return back()->with('error', 'Gagal menyimpan soal: ' . $e->getMessage());
        }

        $infoGambar = $jumlahGambar > 0 ? " ($jumlahGambar gambar tersemat ikut tersimpan)" : '';
        $infoDup = $duplikat > 0 ? ", $duplikat duplikat dilewati" : '';

        if ($ujian) {
            return redirect()->route('admin.ujian.soal', $ujian)
                ->with('success', count($siap) . " soal masuk ke bank soal {$paket->nama} & langsung terpasang ke ujian{$infoGambar}{$infoDup}.");
        }

        return redirect()->route('admin.soal.index', ['mk' => $paket->id])
            ->with('success', count($siap) . " soal masuk ke bank soal {$paket->nama}{$infoGambar}{$infoDup}.");
    }
}
