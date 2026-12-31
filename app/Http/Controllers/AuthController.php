<?php

namespace App\Http\Controllers;

use App\Mail\KonfirmasiAktivasiAkun;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->merge([
            'username' => trim((string) $request->input('username')),
        ]);

        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [], ['username' => 'NIM / Email / Username', 'password' => 'Password']);
        if (str_contains($credentials['username'], '@')) {
            $credentials = ['email' => strtolower($credentials['username']), 'password' => $credentials['password']];
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            if (! $user->isAdmin()) {
                if (! $user->isEmailVerified()) {
                    $email = $user->email;
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return back()->withInput($request->only('username'))
                        ->with('warning', 'Email Anda belum dikonfirmasi. Silakan cek kotak masuk/spam email Anda dan klik link konfirmasi aktivasi.')
                        ->with('unverified_email', $email);
                }

                if (! $user->is_active) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return back()->withInput($request->only('username'))
                        ->with('warning', 'Akun Anda sedang menunggu validasi aktivasi dari Admin. Silakan hubungi Admin.');
                }
            }

            $request->session()->regenerate();
            if ($user->passwordMudahDitebak($credentials['password'])) {
                session()->flash('warning', 'Kata sandi Anda mudah ditebak (nomor HP/NIM/bawaan). Segera ganti melalui menu Profil Saya.');
            }

            return redirect()->intended(route('home'));
        }

        return back()->withInput($request->only('username'))
            ->with('error', 'NIM/Email/Username atau password salah.');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'no_hp' => preg_replace('/[\s\-]+/', '', (string) $request->input('no_hp')) ?: null,
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'password' => ['required', 'confirmed', 'string', 'min:8', 'different:no_hp'],
            'no_hp' => ['nullable', 'string', 'regex:/^[0-9]{9,15}$/'],
            'email' => 'required|email:rfc|max:255|unique:users,email',
        ], [
            'password.different' => 'Password tidak boleh sama dengan nomor HP.',
            'no_hp.regex' => 'Nomor HP harus berupa angka 9–15 digit (contoh: 081234567890).',
            'email.unique' => 'Email ini sudah terdaftar.',
        ], [
            'name' => 'Nama lengkap',
            'password' => 'Password',
            'no_hp' => 'Nomor HP',
            'email' => 'Email',
        ]);

        $user = User::create([
            'username' => User::nomorPesertaBaru(),
            'name' => $data['name'],
            'no_hp' => $data['no_hp'] ?? null,
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'mahasiswa',
            'kelas_id' => null,
            'email_verified_at' => null,
            'is_active' => false,
            'activation_token' => Str::random(64),
        ]);

        $mailSent = true;
        try {
            Mail::to($user->email)->send(new KonfirmasiAktivasiAkun($user));
        } catch (\Throwable $e) {
            $mailSent = false;
            Log::error('Gagal mengirim email konfirmasi aktivasi akun', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);
        }

        if ($mailSent) {
            return redirect()->route('login')->with(
                'success',
                "Pendaftaran berhasil! Link konfirmasi aktivasi telah dikirim ke {$user->email}. Silakan konfirmasi email Anda, lalu tunggu validasi akun & alokasi kelas oleh Admin. Login memakai email dan password yang Anda buat. Nomor peserta Anda: {$user->username}."
            );
        }

        return redirect()->route('login')
            ->with('warning', 'Pendaftaran berhasil tersimpan, tetapi pengiriman email konfirmasi gagal. Silakan coba kirim ulang atau hubungi Admin untuk validasi akun.')
            ->with('unverified_email', $user->email);
    }

    public function verifyEmail(string $token)
    {
        $user = User::where('activation_token', $token)->first();
        if (! $user) {
            return redirect()->route('login')
                ->with('error', 'Link konfirmasi email tidak valid atau sudah digunakan.');
        }

        $user->email_verified_at = now();
        $user->activation_token = null;
        $user->save();

        if ($user->is_active) {
            return redirect()->route('login')
                ->with('success', 'Email berhasil dikonfirmasi dan akun Anda sudah aktif. Silakan login.');
        }

        return redirect()->route('login')
            ->with('success', 'Email berhasil dikonfirmasi! Akun Anda kini menunggu validasi aktivasi dan alokasi kelas oleh Admin.');
    }

    public function resendVerification(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email:rfc',
        ], [], ['email' => 'Email']);

        $email = strtolower(trim($data['email']));
        $user = User::where('email', $email)->whereNull('email_verified_at')->first();

        if ($user) {
            if (empty($user->activation_token)) {
                $user->activation_token = Str::random(64);
                $user->save();
            }

            try {
                Mail::to($user->email)->send(new KonfirmasiAktivasiAkun($user));
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim ulang email konfirmasi aktivasi akun', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return back()->with('success', 'Jika email terdaftar dan belum terverifikasi, link konfirmasi aktivasi telah dikirim ulang.');
    }

    public function leaveImpersonate(Request $request)
    {
        $adminId = $request->session()->pull('impersonator_id');
        $admin = $adminId ? User::where('id', $adminId)->where('role', 'admin')->first() : null;
        abort_unless($admin, 403);

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('admin.mahasiswa.index')
            ->with('success', "Kembali masuk sebagai Admin ({$admin->name}).");
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
