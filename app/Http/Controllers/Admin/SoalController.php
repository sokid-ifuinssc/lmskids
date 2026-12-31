<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataKuliah;
use App\Models\Soal;
use App\Models\Ujian;
use App\Services\ExcelService;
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

        $soal = Soal::with('mataKuliah')->withCount('ujian')
            ->whereIn('mata_kuliah_id', $mkList->pluck('id'))
            ->when($request->subtes, fn ($q, $v) => $q->where('subtes', $v))
            ->when($request->mk, fn ($q, $v) => $q->where('mata_kuliah_id', $v))
            ->when($request->tipe, fn ($q, $v) => $q->where('tipe', $v))
            ->when($request->q, fn ($q, $v) => $q->where('pertanyaan', 'like', "%$v%"))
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
                'tipe' => $request->get('tipe', 'pg'), 'mata_kuliah_id' => $mkId, 'subtes' => $request->subtes,
                'bobot' => JenisTes::isSkdCpns(MataKuliah::find($mkId)?->kategori) ? 5 : 1,
            ]),
            'mkList' => MataKuliah::orderBy('nama')->get(),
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
                'tipe' => $request->tipe, 'mk' => $request->mata_kuliah_id, 'subtes' => $soal->subtes, 'ujian' => $ujian?->id,
            ]))
            : ($ujian ? redirect()->route('admin.ujian.soal', $ujian) : redirect()->route('admin.soal.index', ['mk' => $request->mata_kuliah_id]));

        return $redirect->with('success', 'Soal berhasil disimpan ke bank soal.');
    }

    public function edit(Soal $soal)
    {
        return view('admin.soal.form', [
            'soal' => $soal,
            'mkList' => MataKuliah::orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, Soal $soal)
    {
        $soal->update(self::dataSoal($request, $soal));

        return redirect()->route('admin.soal.index', ['mk' => $soal->mata_kuliah_id])->with('success', 'Soal diperbarui.');
    }

    public function destroy(Soal $soal)
    {
        $soal->delete();

        return back()->with('success', 'Soal dihapus.');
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
            $n = $query->delete();

            return back()->with('success', "$n soal berhasil dihapus.");
        }

        $ids = (array) $request->input('ids', []);
        if (empty($ids)) {
            return back()->with('error', 'Tidak ada soal yang dipilih.');
        }

        $n = Soal::whereIn('id', $ids)->delete();

        return back()->with('success', "$n soal berhasil dihapus.");
    }

    public static function rules(): array
    {
        return [
            'mata_kuliah_id' => 'required|exists:mata_kuliah,id',
            'tipe' => 'required|in:pg,essay',
            'pertanyaan' => 'required|string',
            'opsi_a' => 'required_if:tipe,pg|nullable|string',
            'opsi_b' => 'required_if:tipe,pg|nullable|string',
            'opsi_c' => 'required_if:tipe,pg|nullable|string',
            'opsi_d' => 'required_if:tipe,pg|nullable|string',
            'opsi_e' => 'nullable|string|required_if:kunci,E|required_if:per_opsi,1',
            'per_opsi' => 'nullable|boolean',
            'kunci' => [Rule::requiredIf(fn () => request('tipe') === 'pg' && ! request()->boolean('per_opsi')), 'nullable', 'in:A,B,C,D,E'],
            'bobot_opsi' => 'nullable|array|required_if:per_opsi,1',
            'bobot_opsi.*' => 'nullable|required_if:per_opsi,1|integer|between:1,5|distinct',
            'subtes' => 'nullable|string|max:60',
            'pembahasan' => 'nullable|string|max:10000',
            'gambar_baru' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar' => 'nullable|boolean',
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
            'subtes' => 'Subtes/topik', 'gambar_baru' => 'Gambar',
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
            $data = array_merge($data, ['opsi_a' => null, 'opsi_b' => null, 'opsi_c' => null, 'opsi_d' => null, 'opsi_e' => null, 'kunci' => null]);
        } else {
            $data['kata_kunci'] = null;
        }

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
        unset($data['per_opsi'], $data['gambar_baru'], $data['hapus_gambar']);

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
            return $excel->download('template_soal_essay.xlsx', ['pertanyaan', 'kata_kunci', 'bobot'], [
                ['Jelaskan pengertian basis data!', 'kumpulan data, terorganisir, terstruktur, tabel', 5],
                ['Sebutkan fungsi DBMS!', 'mengelola, menyimpan, keamanan, akses data', 5],
            ], 'Soal Essay', ['Kata kunci dipisahkan dengan koma. Nilai essay = bobot x persentase kata kunci yang ditemukan pada jawaban.']);
        }
        if ($tipe === 'pg') {
            return $excel->download('template_soal_pg.xlsx', ['pertanyaan', 'a', 'b', 'c', 'd', 'kunci', 'bobot'], [
                ['Ibukota Indonesia adalah ...', 'Bandung', 'Jakarta', 'Surabaya', 'Medan', 'B', 1],
                ['2 + 2 = ...', '3', '4', '5', '6', 'B', 1],
            ], 'Soal PG', ['Kolom kunci diisi huruf A/B/C/D. Bobot default 1.']);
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
        $soal = Soal::query()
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
            $rows = $soal->map(fn ($s) => [$s->pertanyaan, $s->kata_kunci, $s->bobot])->all();

            return $excel->download("bank_soal_essay{$suffix}.xlsx", ['pertanyaan', 'kata_kunci', 'bobot'], $rows, 'Soal Essay');
        }
        $rows = $soal->map(fn ($s) => [$s->pertanyaan, $s->opsi_a, $s->opsi_b, $s->opsi_c, $s->opsi_d, $s->kunci, $s->bobot])->all();

        return $excel->download("bank_soal_pg{$suffix}.xlsx", ['pertanyaan', 'a', 'b', 'c', 'd', 'kunci', 'bobot'], $rows, 'Soal PG');
    }

    public function import(Request $request, ExcelService $excel)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $request->validate([
            'mata_kuliah_id' => 'required|exists:mata_kuliah,id',
            'tipe' => 'required|in:pg,essay,paket',
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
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
            $rows = $excel->read($request->file('file'), $required);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        $masuk = $lewati = 0;
        $ids = [];
        DB::transaction(function () use ($rows, $tipe, $request, &$masuk, &$lewati, &$ids) {
            foreach ($rows as $r) {
                $bobot = max(1, (int) ($r['bobot'] ?? 1) ?: 1);
                if ($tipe === 'pg') {
                    $kunci = strtoupper(trim($r['kunci'] ?? ''));
                    if (($r['pertanyaan'] ?? '') === '' || ! in_array($kunci, ['A', 'B', 'C', 'D'])
                        || ($r['a'] ?? '') === '' || ($r['b'] ?? '') === '' || ($r['c'] ?? '') === '' || ($r['d'] ?? '') === '') {
                        $lewati++;
                        continue;
                    }
                    $soal = Soal::create([
                        'mata_kuliah_id' => $request->mata_kuliah_id, 'tipe' => 'pg',
                        'pertanyaan' => $r['pertanyaan'], 'opsi_a' => $r['a'], 'opsi_b' => $r['b'],
                        'opsi_c' => $r['c'], 'opsi_d' => $r['d'], 'kunci' => $kunci, 'bobot' => $bobot,
                    ]);
                } else {
                    if (($r['pertanyaan'] ?? '') === '' || ($r['kata_kunci'] ?? '') === '') {
                        $lewati++;
                        continue;
                    }
                    $soal = Soal::create([
                        'mata_kuliah_id' => $request->mata_kuliah_id, 'tipe' => 'essay',
                        'pertanyaan' => $r['pertanyaan'], 'kata_kunci' => $r['kata_kunci'], 'bobot' => $bobot,
                    ]);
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

        return back()->with('success', "Import selesai: $masuk soal masuk ke bank soal" . ($request->ujian_id ? ' & ujian' : '') . ", $lewati baris dilewati.");
    }

    /** Import soal CPNS/kepemiluan. Bila ada baris salah, tidak ada yang disimpan dan barisnya ditampilkan. */
    private function importPaket(Request $request, ExcelService $excel, MataKuliah $paket)
    {
        try {
            $rows = $excel->read($request->file('file'), ['subtes', 'pertanyaan', 'a', 'b', 'c', 'd']);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        $subtes = collect($paket->daftarSubtes())->keyBy(fn ($n) => mb_strtolower($n));
        $huruf = ['a', 'b', 'c', 'd', 'e'];
        $siap = $salah = [];

        foreach ($rows as $i => $r) {
            $g = fn ($k) => trim((string) ($r[$k] ?? ''));
            $masalah = [];
            $namaSubtes = $subtes->get(mb_strtolower($g('subtes')));
            if (! $namaSubtes) {
                $masalah[] = 'subtes "' . $g('subtes') . '" tidak ada di paket ini';
            }
            if ($g('pertanyaan') === '') {
                $masalah[] = 'pertanyaan kosong';
            }
            foreach (['a', 'b', 'c', 'd'] as $h) {
                if ($g($h) === '') {
                    $masalah[] = 'opsi ' . strtoupper($h) . ' kosong';
                }
            }

            $nilai = array_filter(array_combine(['A', 'B', 'C', 'D', 'E'], array_map(fn ($h) => $g('nilai_' . $h), $huruf)), fn ($v) => $v !== '');
            $kunci = strtoupper($g('kunci'));
            if ($nilai) {
                $urut = array_values($nilai);
                sort($urut);
                if ($urut !== ['1', '2', '3', '4', '5'] || $g('e') === '') {
                    $masalah[] = 'nilai opsi harus 1-5, masing-masing sekali, dan opsi E terisi';
                }
            } elseif (! in_array($kunci, ['A', 'B', 'C', 'D', 'E'], true) || ($kunci === 'E' && $g('e') === '')) {
                $masalah[] = 'kunci tidak valid';
            }

            if ($masalah) {
                $salah[] = 'Soal ke-' . ($i + 1) . ': ' . implode('; ', $masalah);
                continue;
            }
            $bawaan = JenisTes::isSkdCpns($paket->kategori) ? 5 : 1;
            $siap[] = [
                'mata_kuliah_id' => $paket->id, 'tipe' => 'pg', 'subtes' => $namaSubtes, 'pertanyaan' => $g('pertanyaan'),
                'opsi_a' => $g('a'), 'opsi_b' => $g('b'), 'opsi_c' => $g('c'), 'opsi_d' => $g('d'), 'opsi_e' => $g('e') ?: null,
                'kunci' => $nilai ? null : $kunci,
                'bobot' => $nilai ? 5 : min(100, max(1, (int) $g('bobot') ?: $bawaan)),
                'bobot_opsi' => $nilai ? array_map('intval', $nilai) : null,
                'pembahasan' => $g('pembahasan') ?: null,
            ];
        }

        if ($salah) {
            $tampil = array_slice($salah, 0, 20);
            if (count($salah) > 20) {
                $tampil[] = 'dan ' . (count($salah) - 20) . ' baris lainnya.';
            }

            return back()->withErrors(array_merge(['Import dibatalkan, belum ada soal yang disimpan. Perbaiki baris berikut:'], $tampil));
        }

        DB::transaction(fn () => array_map(fn ($d) => Soal::create($d), $siap));

        return redirect()->route('admin.soal.index', ['mk' => $paket->id])
            ->with('success', count($siap) . " soal masuk ke bank soal {$paket->nama}.");
    }
}
