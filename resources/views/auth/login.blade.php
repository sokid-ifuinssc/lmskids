@extends('layouts.auth')

@section('title', 'Masuk ke Sistem Ujian')

@section('content')
    <div style="margin-bottom: 1.5rem; text-align: center;">
        <h2 style="font-size: 1.25rem; font-weight: 700; margin: 0 0 0.35rem; color: #1e293b;">Selamat Datang</h2>
        <p style="font-size: 0.85rem; color: #64748b; margin: 0;">Masukkan NIM, email, atau username dan kata sandi</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success" style="margin-bottom: 1.15rem;">
            <i class="ri-checkbox-circle-fill"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warn" style="margin-bottom: 1.15rem;">
            <i class="ri-alert-fill"></i>
            <div>{{ session('warning') }}</div>
        </div>
    @endif

    @if(session('unverified_email'))
        <form action="{{ route('email.resend') }}" method="POST" style="margin-bottom: 1.15rem; text-align: center;">
            @csrf
            <input type="hidden" name="email" value="{{ session('unverified_email') }}">
            <button type="submit" class="btn btn-outline btn-sm btn-block">
                <i class="ri-mail-send-line"></i> Kirim Ulang Email Konfirmasi ({{ session('unverified_email') }})
            </button>
        </form>
    @endif

    @if(session('error'))
        <div class="alert alert-error" style="margin-bottom: 1.25rem;">
            <i class="ri-error-warning-fill"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    <form action="{{ route('login') }}" method="POST" autocomplete="off">
        @csrf

        <div class="form-group">
            <label for="username" class="form-label">
                NIM / NIK / Email <span class="req">*</span>
            </label>
            <div style="position: relative;">
                <input type="text"
                       name="username"
                       id="username"
                       class="form-control @error('username') is-invalid @enderror"
                       value="{{ old('username') }}"
                       placeholder="NIM, NIK, atau email"
                       required
                       autofocus
                       style="padding-left: 2.4rem;">
                <i class="ri-user-line" style="position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 1.1rem;"></i>
            </div>
            @error('username')
                <div class="invalid">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password" class="form-label">
                Kata Sandi <span class="req">*</span>
            </label>
            <div style="position: relative;">
                <input type="password"
                       name="password"
                       id="password"
                       class="form-control @error('password') is-invalid @enderror"
                       placeholder="Password atau Nomor HP"
                       required
                       style="padding-left: 2.4rem; padding-right: 2.5rem;">
                <i class="ri-lock-password-line" style="position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 1.1rem;"></i>
                <button type="button"
                        onclick="togglePassword()"
                        style="position: absolute; right: 0.6rem; top: 50%; transform: translateY(-50%); border: 0; background: transparent; color: #94a3b8; cursor: pointer; padding: 0.2rem;"
                        title="Tampilkan / Sembunyikan Password">
                    <i id="toggleIcon" class="ri-eye-line"></i>
                </button>
            </div>
            @error('password')
                <div class="invalid">{{ $message }}</div>
            @enderror
        </div>

        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; gap: 0.5rem; flex-wrap: wrap;">
            <label class="check">
                <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                <span style="font-size: 0.82rem; color: #475569;">Ingat Saya</span>
            </label>
            <a href="{{ route('password.request') }}" style="font-size: 0.82rem; font-weight: 600; color: #0284c7;">
                Lupa Password?
            </a>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" style="box-shadow: 0 4px 14px rgba(95, 18, 35, 0.35);">
            <i class="ri-login-box-line"></i>
            <span>Masuk ke Akun</span>
        </button>
    </form>

    <div style="margin-top: 1.25rem; text-align: center; font-size: 0.84rem; color: #64748b;">
        Belum punya akun latihan?
        <a href="{{ route('register') }}" style="font-weight: 600; color: #7a1a2e;">Daftar Peserta Latihan</a>
    </div>

    <script>
        function togglePassword() {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.className = 'ri-eye-off-line';
            } else {
                pwd.type = 'password';
                icon.className = 'ri-eye-line';
            }
        }
    </script>
@endsection
