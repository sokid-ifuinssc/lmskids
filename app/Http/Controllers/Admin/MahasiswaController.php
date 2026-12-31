<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AkunDiaktifkanAdmin;
use App\Mail\KonfirmasiAktivasiAkun;
use App\Models\ActivityLog;
use App\Models\KategoriLatihan;
use App\Models\Kelas;
use App\Models\User;
use App\Services\ExcelService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MahasiswaController extends Controller
{
    private function filteredQuery(Request $request): Builder
    {
        return User::mahasiswa()->with(['kelas', 'kategoriLatihan'])
            ->when($request->jenis === 'mahasiswa', fn ($q) => $q->where('jenis_peserta', '!=', 'umum'))
            ->when($request->jenis === 'umum', fn ($q) => $q->where('jenis_peserta', 'umum'))
            ->when($request->filled('program'), fn ($q) => $q->whereHas('kategoriLatihan', fn ($k) => $k->where('kategori_latihan.slug', $request->program)))
            ->when($request->kelas === 'none', fn ($q) => $q->whereNull('kelas_id'))
            ->when($request->filled('kelas') && $request->kelas !== 'none', fn ($q) => $q->where('kelas_id', $request->kelas))
            ->when($request->status === 'pending', fn ($q) => $q->where('is_active', false))
            ->when($request->status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($request->status === 'unverified', fn ($q) => $q->whereNotNull('email')->whereNull('email_verified_at'))
            ->when($request->filled('q'), function ($q) use ($request) {
                $s = $request->q;
                $q->where(fn ($w) => $w
                    ->where('username', 'like', "%$s%")
                    ->orWhere('name', 'like', "%$s%")
                    ->orWhere('nik', 'like', "%$s%")
                    ->orWhere('no_hp', 'like', "%$s%")
                    ->orWhere('email', 'like', "%$s%"));
            });
    }

    private function notifyActivated(User $mahasiswa): void
    {
        if (! $mahasiswa->email) {
            return;
        }
        try {
            Mail::to($mahasiswa->email)->send(new AkunDiaktifkanAdmin($mahasiswa->load(['kelas', 'kategoriLatihan'])));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email aktivasi admin', [
                'user_id' => $mahasiswa->id,
                'email' => $mahasiswa->email,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function index(Request $request)
    {
        $kelasList = Kelas::withCount('mahasiswa')->orderBy('nama')->get();
        $pendingCount = User::mahasiswa()->where('is_active', false)->count();
        $unverifiedEmailCount = User::mahasiswa()->whereNotNull('email')->whereNull('email_verified_at')->count();
        $tanpaKelasCount = User::mahasiswa()->whereNull('kelas_id')->count();
        $mahasiswaKampusCount = User::mahasiswa()->where('jenis_peserta', '!=', 'umum')->count();
        $pesertaUmumCount = User::mahasiswa()->where('jenis_peserta', 'umum')->count();

        $mahasiswa = $this->filteredQuery($request)
            ->orderBy('is_active')
            ->orderByRaw('kelas_id IS NULL DESC')
            ->orderBy('kelas_id')
            ->orderBy('username')
            ->paginate(15)->withQueryString();

        $allMahasiswa = User::mahasiswa()->with('kelas')
            ->orderBy('kelas_id')
            ->orderBy('username')
            ->get(['id', 'username', 'nik', 'name', 'kelas_id', 'is_active']);

        $kategoriLatihanList = KategoriLatihan::withCount('users')->orderBy('urutan')->orderBy('nama')->get();

        return view('admin.mahasiswa.index', compact(
            'mahasiswa',
            'allMahasiswa',
            'kelasList',
            'kategoriLatihanList',
            'pendingCount',
            'unverifiedEmailCount',
            'tanpaKelasCount',
            'mahasiswaKampusCount',
            'pesertaUmumCount'
        ));
    }

    public function impersonate(Request $request, User $mahasiswa)
    {
        abort_if($mahasiswa->isAdmin(), 403, 'Tidak dapat login sebagai akun admin lain.');

        $admin = $request->user();
        ActivityLog::catat($request, 'Login Sebagai (' . $mahasiswa->username . ')', $admin);
        $request->session()->put('impersonator_id', $admin->id);
        Auth::login($mahasiswa);
        $request->session()->regenerate();

        return redirect()->route('mhs.dashboard')
            ->with('success', "Anda sedang masuk sebagai {$mahasiswa->name} ({$mahasiswa->username}). Klik 'Kembali ke Admin' di bagian atas untuk kembali.");
    }

    /** Kirim ulang email konfirmasi aktivasi untuk satu pengguna dari halaman Admin. */
    public function kirimAktivasi(Request $request, User $mahasiswa)
    {
        abort_if($mahasiswa->isAdmin(), 404);

        if (! $mahasiswa->email) {
            return back()->with('error', "Pengguna {$mahasiswa->name} belum memiliki alamat email.");
        }

        if ($mahasiswa->email_verified_at) {
            return back()->with('warning', "Email {$mahasiswa->email} sudah terkonfirmasi sebelumnya.");
        }

        if (empty($mahasiswa->activation_token)) {
            $mahasiswa->activation_token = Str::random(64);
            $mahasiswa->save();
        }

        try {
            $mailer = (string) config('mail.default');
            Mail::to($mahasiswa->email)->send(new KonfirmasiAktivasiAkun($mahasiswa->load('kategoriLatihan')));
            ActivityLog::catat($request, 'Kirim Email Aktivasi (' . $mahasiswa->username . ', mailer: ' . $mailer . ')', $request->user());

            if (in_array($mailer, ['log', 'array'], true)) {
                return back()->with(
                    'warning',
                    "Perhatian: Sistem masih memakai mode email \"{$mailer}\", sehingga email ke {$mahasiswa->email} belum dikirim ke internet (hanya dicatat ke storage/logs/laravel.log). Atur MAIL_MAILER=smtp di .env server lalu jalankan php artisan config:clear."
                );
            }

            return back()->with('success', "Email konfirmasi aktivasi dikirim ke {$mahasiswa->email} melalui mailer \"{$mailer}\". Jika tidak ada di Kotak Masuk, minta peserta cek folder Spam/Promosi.");
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim ulang email aktivasi oleh admin', [
                'user_id' => $mahasiswa->id,
                'email' => $mahasiswa->email,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', "Gagal mengirim email ke {$mahasiswa->email}. Periksa pengaturan SMTP server. Detail: {$e->getMessage()}");
        }
    }

    /** Kirim ulang email konfirmasi aktivasi massal ke semua pengguna yang belum verifikasi email. */
    public function kirimAktivasiMassal(Request $request)
    {
        $targets = User::mahasiswa()
            ->with('kategoriLatihan')
            ->whereNotNull('email')
            ->whereNull('email_verified_at')
            ->when($request->kelas === 'none', fn ($q) => $q->whereNull('kelas_id'))
            ->when($request->filled('kelas') && $request->kelas !== 'none', fn ($q) => $q->where('kelas_id', $request->kelas))
            ->get();

        if ($targets->isEmpty()) {
            return back()->with('warning', 'Tidak ada pengguna yang menunggu konfirmasi email.');
        }

        $terkirim = 0;
        $gagal = 0;

        foreach ($targets as $u) {
            if (empty($u->activation_token)) {
                $u->activation_token = Str::random(64);
                $u->save();
            }

            try {
                Mail::to($u->email)->send(new KonfirmasiAktivasiAkun($u));
                $terkirim++;
            } catch (\Throwable $e) {
                $gagal++;
                Log::error('Gagal kirim massal email aktivasi oleh admin', [
                    'user_id' => $u->id,
                    'email' => $u->email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $mailer = (string) config('mail.default');
        ActivityLog::catat($request, "Kirim Massal Email Aktivasi ({$terkirim} terkirim, {$gagal} gagal, mailer: {$mailer})", $request->user());

        if ($gagal === 0 && in_array($mailer, ['log', 'array'], true)) {
            return back()->with(
                'warning',
                "Perhatian: Sistem masih memakai mode email \"{$mailer}\", sehingga {$terkirim} email belum dikirim ke internet (hanya dicatat ke storage/logs/laravel.log). Atur MAIL_MAILER=smtp di .env server lalu jalankan php artisan config:clear."
            );
        }

        if ($gagal === 0) {
            return back()->with('success', "Berhasil mengirim ulang email konfirmasi aktivasi ke {$terkirim} pengguna.");
        }

        return back()->with(
            $terkirim > 0 ? 'warning' : 'error',
            "Kirim email aktivasi selesai: {$terkirim} terkirim, {$gagal} gagal. Periksa pengaturan SMTP server bila ada yang gagal."
        );
    }

    public function resetPassword(Request $request, User $mahasiswa)
    {
        abort_if($mahasiswa->isAdmin(), 403, 'Gunakan menu Profil Saya untuk mengubah password admin.');

        $data = $request->validate([
            'password_baru' => 'nullable|string|min:6|max:100',
        ], [], ['password_baru' => 'Password sementara baru']);

        $plainPassword = trim((string) ($data['password_baru'] ?? ''));
        if ($plainPassword === '') {
            $plainPassword = Str::password(10, symbols: false);
        }

        $mahasiswa->password = $plainPassword;
        $mahasiswa->save();

        ActivityLog::catat($request, 'Reset Password Cepat (' . $mahasiswa->username . ')', $request->user());

        return back()->with('reset_result', [
            'nama' => $mahasiswa->name,
            'username' => $mahasiswa->username,
            'password' => $plainPassword,
            'no_hp' => $mahasiswa->no_hp,
            'email' => $mahasiswa->email,
        ]);
    }

    public function bulkResetPassword(Request $request, ExcelService $excel)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $data = $request->validate([
            'kelas' => 'nullable|string',
            'mode' => 'required|in:acak,seragam',
            'password_seragam' => 'nullable|required_if:mode,seragam|string|min:6|max:100',
        ], [
            'password_seragam.required_if' => 'Isi password sementara seragam minimal 6 karakter.',
        ], [
            'password_seragam' => 'Password seragam',
        ]);

        $query = User::mahasiswa()->with('kelas');
        if (($data['kelas'] ?? '') === 'none') {
            $query->whereNull('kelas_id');
        } elseif (! empty($data['kelas'])) {
            $query->where('kelas_id', $data['kelas']);
        }

        $targets = $query->orderBy('kelas_id')->orderBy('username')->get();
        if ($targets->isEmpty()) {
            return back()->with('error', 'Tidak ada mahasiswa yang cocok dengan pilihan kelas tersebut.');
        }

        $rows = [];
        $mode = $data['mode'];
        $seragam = (string) ($data['password_seragam'] ?? '');

        DB::transaction(function () use ($targets, $mode, $seragam, &$rows) {
            foreach ($targets as $i => $m) {
                $plain = $mode === 'acak' ? Str::password(10, symbols: false) : $seragam;
                // Cost 4 agar cepat untuk massal; otomatis dire-hash ke cost default saat pengguna login.
                $m->password = password_hash($plain, PASSWORD_BCRYPT, ['cost' => 4]);
                $m->save();

                $rows[] = [
                    $i + 1,
                    $m->username,
                    $m->name,
                    $m->kelas?->nama ?? 'Belum Dialokasikan',
                    $plain,
                ];
            }
        });

        ActivityLog::catat($request, 'Reset Password Massal (' . count($rows) . ' pengguna)', $request->user());

        $filename = 'hasil_reset_password_' . now()->format('Ymd_His') . '.xlsx';

        return $excel->download(
            $filename,
            ['No', 'NIM/NIK', 'Nama', 'Kelas', 'Password Sementara Baru'],
            $rows,
            'Reset Password',
            ['PENTING: Simpan file ini dengan aman dan segera bagikan ke masing-masing peserta. Password hanya ditampilkan sekali ini.']
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:50|unique:users,username',
            'name' => 'required|string|max:255',
            'password' => 'required|string|min:4',
            'kelas' => 'required|string|max:50',
            'nik' => 'nullable|string|max:30|unique:users,nik',
            'no_hp' => 'nullable|string|max:25',
            'email' => 'nullable|email:rfc|max:255|unique:users,email',
        ], [], ['username' => 'NIM', 'name' => 'Nama', 'kelas' => 'Kelas', 'nik' => 'NIK', 'no_hp' => 'No. HP', 'email' => 'Email']);

        User::create([
            'username' => trim($data['username']),
            'nik' => ! empty($data['nik']) ? trim($data['nik']) : null,
            'no_hp' => ! empty($data['no_hp']) ? trim($data['no_hp']) : null,
            'email' => ! empty($data['email']) ? strtolower(trim($data['email'])) : null,
            'email_verified_at' => ! empty($data['email']) ? now() : null,
            'is_active' => true,
            'activated_at' => now(),
            'name' => $data['name'],
            'password' => $data['password'],
            'role' => 'mahasiswa',
            'jenis_peserta' => 'mahasiswa',
            'kelas_id' => Kelas::findOrCreateByName($data['kelas'])->id,
        ]);

        return back()->with('success', 'Mahasiswa berhasil ditambahkan.');
    }

    public function edit(User $mahasiswa)
    {
        abort_if($mahasiswa->isAdmin(), 404);

        return view('admin.mahasiswa.edit', [
            'mhs' => $mahasiswa->load('kategoriLatihan'),
            'kelasList' => Kelas::orderBy('nama')->get(),
            'kategoriLatihanList' => KategoriLatihan::orderBy('urutan')->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, User $mahasiswa)
    {
        abort_if($mahasiswa->isAdmin(), 404);
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($mahasiswa->id)],
            'name' => 'required|string|max:255',
            'nik' => ['nullable', 'string', 'max:30', Rule::unique('users', 'nik')->ignore($mahasiswa->id)],
            'no_hp' => 'nullable|string|max:25',
            'email' => ['nullable', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($mahasiswa->id)],
            'password' => 'nullable|string|min:4',
            'kelas' => 'nullable|string|max:50',
            'jenis_peserta' => 'nullable|in:mahasiswa,umum',
            'kategori_ids' => 'nullable|array',
            'kategori_ids.*' => 'exists:kategori_latihan,id',
            'is_active' => 'nullable|boolean',
        ], [], ['username' => 'NIM / NIK', 'name' => 'Nama', 'kelas' => 'Kelas', 'nik' => 'NIK', 'no_hp' => 'No. HP', 'email' => 'Email']);

        $wasActive = (bool) $mahasiswa->is_active;
        $mahasiswa->username = trim($data['username']);
        $mahasiswa->name = $data['name'];
        $mahasiswa->nik = ! empty($data['nik']) ? trim($data['nik']) : null;
        $mahasiswa->no_hp = ! empty($data['no_hp']) ? trim($data['no_hp']) : null;
        $mahasiswa->email = ! empty($data['email']) ? strtolower(trim($data['email'])) : null;
        if (! empty($data['jenis_peserta'])) {
            $mahasiswa->jenis_peserta = $data['jenis_peserta'];
        }
        $mahasiswa->kelas_id = ! empty(trim((string) ($data['kelas'] ?? '')))
            ? Kelas::findOrCreateByName($data['kelas'])->id
            : null;
        $mahasiswa->is_active = $request->boolean('is_active');
        if ($mahasiswa->is_active && ! $mahasiswa->activated_at) {
            $mahasiswa->activated_at = now();
        }
        if (! empty($data['password'])) {
            $mahasiswa->password = $data['password'];
        }
        $mahasiswa->save();
        if ($request->has('kategori_ids') || $request->has('kategori_ids_submitted')) {
            $mahasiswa->kategoriLatihan()->sync($data['kategori_ids'] ?? []);
        }

        ActivityLog::catat($request, ($mahasiswa->is_active ? 'Validasi Aktif (' : 'Nonaktifkan (') . $mahasiswa->username . ')', $request->user());

        if (! $wasActive && $mahasiswa->is_active) {
            $this->notifyActivated($mahasiswa);
        }

        return redirect()->route('admin.mahasiswa.index')->with('success', 'Data mahasiswa diperbarui.');
    }

    public function aktivasi(Request $request, User $mahasiswa)
    {
        abort_if($mahasiswa->isAdmin(), 404);

        $data = $request->validate([
            'is_active' => 'required|boolean',
            'kelas' => 'nullable|string|max:50',
            'jenis_peserta' => 'nullable|in:mahasiswa,umum',
            'kategori_ids' => 'nullable|array',
            'kategori_ids.*' => 'exists:kategori_latihan,id',
            'force_verify_email' => 'nullable|boolean',
        ], [], ['kelas' => 'Kelas']);

        $wasActive = (bool) $mahasiswa->is_active;
        $mahasiswa->is_active = $request->boolean('is_active');

        if (! empty($data['jenis_peserta'])) {
            $mahasiswa->jenis_peserta = $data['jenis_peserta'];
        }
        if ($mahasiswa->is_active) {
            if (! $mahasiswa->activated_at) {
                $mahasiswa->activated_at = now();
            }
            if ($mahasiswa->email && ! $mahasiswa->email_verified_at) {
                $mahasiswa->email_verified_at = now();
                $mahasiswa->activation_token = null;
            }
        }
        if ($request->boolean('force_verify_email') && ! $mahasiswa->email_verified_at) {
            $mahasiswa->email_verified_at = now();
            $mahasiswa->activation_token = null;
        }
        if (! empty(trim((string) ($data['kelas'] ?? '')))) {
            $mahasiswa->kelas_id = Kelas::findOrCreateByName($data['kelas'])->id;
        }
        $mahasiswa->save();
        if ($request->has('kategori_ids') || $request->has('kategori_ids_submitted')) {
            $mahasiswa->kategoriLatihan()->sync($data['kategori_ids'] ?? []);
        }

        ActivityLog::catat($request, ($mahasiswa->is_active ? 'Validasi Aktif (' : 'Nonaktifkan (') . $mahasiswa->username . ')', $request->user());

        if (! $wasActive && $mahasiswa->is_active) {
            $this->notifyActivated($mahasiswa);
        }

        $msg = $mahasiswa->is_active
            ? "Akun {$mahasiswa->name} berhasil divalidasi & diaktifkan."
            : "Akun {$mahasiswa->name} dinonaktifkan.";

        return back()->with('success', $msg);
    }

    /** Verifikasi & aktifkan banyak akun terpilih sekaligus (dengan alokasi kelas opsional). */
    public function bulkAktivasi(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'kelas' => 'nullable|string|max:50',
            'jenis_peserta' => 'nullable|in:mahasiswa,umum',
            'kategori_ids' => 'nullable|array',
            'kategori_ids.*' => 'exists:kategori_latihan,id',
        ], [
            'ids.required' => 'Pilih minimal satu akun untuk diaktifkan.',
        ], ['kelas' => 'Kelas']);

        $targets = User::mahasiswa()->whereIn('id', $data['ids'])->get();
        if ($targets->isEmpty()) {
            return back()->with('error', 'Tidak ada akun valid yang dipilih.');
        }

        $kelasId = null;
        if (! empty(trim((string) ($data['kelas'] ?? '')))) {
            $kelasId = Kelas::findOrCreateByName($data['kelas'])->id;
        }
        $now = now();
        $syncKategori = $request->boolean('update_kategori');
        $kategoriIds = $data['kategori_ids'] ?? [];
        $baruAktif = 0;

        DB::transaction(function () use ($targets, $kelasId, $data, $now, $syncKategori, $kategoriIds, &$baruAktif) {
            foreach ($targets as $u) {
                $wasActive = (bool) $u->is_active;
                $u->is_active = true;
                if (! $u->activated_at) {
                    $u->activated_at = $now;
                }
                if ($u->email && ! $u->email_verified_at) {
                    $u->email_verified_at = $now;
                }
                $u->activation_token = null;
                if ($kelasId !== null) {
                    $u->kelas_id = $kelasId;
                }
                if (! empty($data['jenis_peserta'])) {
                    $u->jenis_peserta = $data['jenis_peserta'];
                }
                $u->save();

                if ($syncKategori) {
                    $u->kategoriLatihan()->sync($kategoriIds);
                }

                if (! $wasActive) {
                    $baruAktif++;
                }
            }
        });

        $total = $targets->count();
        ActivityLog::catat($request, "Aktivasi Massal ({$total} akun, {$baruAktif} baru aktif)", $request->user());

        return back()->with('success', "{$total} akun berhasil diverifikasi & diaktifkan sekaligus.");
    }

    public function destroy(User $mahasiswa)
    {
        abort_if($mahasiswa->isAdmin(), 404);
        $mahasiswa->delete();

        return back()->with('success', 'Mahasiswa dihapus.');
    }

    public function bulkDestroy(Request $request)
    {
        if ($request->boolean('all')) {
            $n = $this->filteredQuery($request)->delete();

            return back()->with('success', "$n mahasiswa berhasil dihapus.");
        }

        $ids = (array) $request->input('ids', []);
        if (empty($ids)) {
            return back()->with('error', 'Tidak ada mahasiswa yang dipilih.');
        }

        $n = User::mahasiswa()->whereIn('id', $ids)->delete();

        return back()->with('success', "$n mahasiswa berhasil dihapus.");
    }

    public function template(ExcelService $excel)
    {
        return $excel->download('template_mahasiswa.xlsx', ['nim', 'nama', 'password', 'kelas'], [
            ['2530801001', 'Contoh Mahasiswa Satu', '123456', '2A'],
            ['2530801002', 'Contoh Mahasiswa Dua', '123456', '2B'],
        ], 'Mahasiswa');
    }

    public function export(Request $request, ExcelService $excel)
    {
        $rows = $this->filteredQuery($request)
            ->orderBy('kelas_id')->orderBy('username')->get()
            ->values()
            ->map(fn ($m, $i) => [
                $i + 1,
                $m->username,
                $m->name,
                $m->isPesertaUmum() ? 'Peserta Latihan' : 'Mahasiswa',
                $m->no_hp ?? '-',
                $m->email ?? '-',
                $m->kelas?->nama ?? 'Belum Dialokasikan',
                $m->is_active ? 'Aktif' : 'Menunggu Validasi',
            ])
            ->all();

        return $excel->download('data_mahasiswa.xlsx', ['No', 'NIM/NIK', 'Nama', 'Jenis Peserta', 'No HP', 'Email', 'Kelas', 'Status Akun'], $rows, 'Mahasiswa');
    }

    public function import(Request $request, ExcelService $excel)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:5120']);

        try {
            $rows = $excel->read($request->file('file'), ['nim', 'nama', 'kelas']);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        $baru = $update = $lewati = 0;
        $kelasCache = [];

        // Kumpulkan semua NIM untuk pre-fetch user agar tidak query SELECT 1-per-1
        $nims = [];
        foreach ($rows as $r) {
            $nim = trim((string) ($r['nim'] ?? ''));
            if ($nim !== '') {
                $nims[] = $nim;
            }
        }
        $existingUsers = User::whereIn('username', $nims)->get()->keyBy('username');

        DB::transaction(function () use ($rows, $existingUsers, &$kelasCache, &$baru, &$update, &$lewati) {
            foreach ($rows as $r) {
                $nim = trim((string) ($r['nim'] ?? ''));
                $nama = trim((string) ($r['nama'] ?? ''));
                $kelasNama = trim((string) ($r['kelas'] ?? ''));

                if ($nim === '' || $nama === '' || $kelasNama === '') {
                    $lewati++;
                    continue;
                }

                $kelasKey = strtoupper($kelasNama);
                if (! isset($kelasCache[$kelasKey])) {
                    $kelasCache[$kelasKey] = Kelas::findOrCreateByName($kelasNama);
                }
                $kelas = $kelasCache[$kelasKey];

                if (! $kelas) {
                    $lewati++;
                    continue;
                }

                $user = $existingUsers->get($nim);
                if ($user && $user->isAdmin()) {
                    $lewati++;
                    continue;
                }

                // Gunakan bcrypt cost 4 untuk bulk import instan; otomatis dire-hash ke cost 12 saat mahasiswa login
                $rawPassword = ($r['password'] ?? '') !== '' ? (string) $r['password'] : $nim;
                $hashedPassword = password_hash($rawPassword, PASSWORD_BCRYPT, ['cost' => 4]);

                if ($user) {
                    $user->fill(['name' => $nama, 'kelas_id' => $kelas->id]);
                    if (! empty($r['password'])) {
                        $user->password = $hashedPassword;
                    }
                    $user->save();
                    $update++;
                } else {
                    $newUser = User::create([
                        'username' => $nim,
                        'name' => $nama,
                        'password' => $hashedPassword,
                        'role' => 'mahasiswa',
                        'jenis_peserta' => 'mahasiswa',
                        'kelas_id' => $kelas->id,
                        'is_active' => true,
                    ]);
                    $existingUsers->put($nim, $newUser);
                    $baru++;
                }
            }
        });

        return back()->with('success', "Import selesai: $baru baru, $update diperbarui, $lewati dilewati.");
    }
}
