@extends('layouts.auth')

@section('title', 'Lupa Password')

@section('content')
    <div style="margin-bottom: 1.35rem; text-align: center;">
        <h2 style="font-size: 1.25rem; font-weight: 700; margin: 0 0 0.35rem; color: #1e293b;">Lupa Kata Sandi</h2>
        <p style="font-size: 0.85rem; color: #64748b; margin: 0;">Masukkan email terdaftar untuk menerima tautan reset password</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success" style="margin-bottom: 1.15rem;">
            <i class="ri-checkbox-circle-fill"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-error" style="margin-bottom: 1.15rem;">
            <i class="ri-error-warning-fill"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    <form action="{{ route('password.email') }}" method="POST" autocomplete="off">
        @csrf

        <div class="form-group" style="margin-bottom: 1.35rem;">
            <label for="email" class="form-label">
                Alamat Email Terdaftar <span class="req">*</span>
            </label>
            <div style="position: relative;">
                <input type="email"
                       name="email"
                       id="email"
                       class="form-control @error('email') is-invalid @enderror"
                       value="{{ old('email') }}"
                       placeholder="nama@email.com"
                       required
                       autofocus
                       style="padding-left: 2.4rem;">
                <i class="ri-mail-line" style="position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 1.1rem;"></i>
            </div>
            <div class="form-hint">Untuk akun tanpa email terdaftar, silakan hubungi Admin untuk reset password cepat.</div>
            @error('email')
                <div class="invalid">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" style="box-shadow: 0 4px 14px rgba(95, 18, 35, 0.35);">
            <i class="ri-mail-send-line"></i>
            <span>Kirim Tautan Reset Password</span>
        </button>
    </form>

    <div style="margin-top: 1.25rem; text-align: center; font-size: 0.84rem; color: #64748b;">
        <a href="{{ route('login') }}" style="font-weight: 600; color: #7a1a2e;">&larr; Kembali ke Halaman Login</a>
    </div>
@endsection
