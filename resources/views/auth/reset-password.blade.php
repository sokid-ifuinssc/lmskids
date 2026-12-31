@extends('layouts.auth')

@section('title', 'Reset Password Baru')

@section('content')
    <div style="margin-bottom: 1.35rem; text-align: center;">
        <h2 style="font-size: 1.25rem; font-weight: 700; margin: 0 0 0.35rem; color: #1e293b;">Buat Kata Sandi Baru</h2>
        <p style="font-size: 0.85rem; color: #64748b; margin: 0;">Masukkan kata sandi baru untuk akun Anda</p>
    </div>

    @if(session('error'))
        <div class="alert alert-error" style="margin-bottom: 1.15rem;">
            <i class="ri-error-warning-fill"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    <form action="{{ route('password.update') }}" method="POST" autocomplete="off">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="form-group">
            <label for="email" class="form-label">Alamat Email <span class="req">*</span></label>
            <input type="email"
                   name="email"
                   id="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email', $email) }}"
                   required>
            @error('email')
                <div class="invalid">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password" class="form-label">Kata Sandi Baru <span class="req">*</span></label>
            <input type="password"
                   name="password"
                   id="password"
                   class="form-control @error('password') is-invalid @enderror"
                   placeholder="Minimal 6 karakter"
                   minlength="6"
                   required
                   autofocus>
            @error('password')
                <div class="invalid">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group" style="margin-bottom: 1.35rem;">
            <label for="password_confirmation" class="form-label">Ulangi Kata Sandi Baru <span class="req">*</span></label>
            <input type="password"
                   name="password_confirmation"
                   id="password_confirmation"
                   class="form-control"
                   placeholder="Ketik ulang kata sandi baru"
                   minlength="6"
                   required>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" style="box-shadow: 0 4px 14px rgba(95, 18, 35, 0.35);">
            <i class="ri-lock-password-line"></i>
            <span>Simpan Kata Sandi Baru</span>
        </button>
    </form>

    <div style="margin-top: 1.25rem; text-align: center; font-size: 0.84rem; color: #64748b;">
        <a href="{{ route('login') }}" style="font-weight: 600; color: #7a1a2e;">&larr; Kembali ke Halaman Login</a>
    </div>
@endsection
