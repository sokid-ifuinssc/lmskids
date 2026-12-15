@extends('layouts.auth')

@section('title', 'Registrasi Pengguna Baru')

@section('content')
    <div style="margin-bottom: 1.35rem; text-align: center;">
        <h2 style="font-size: 1.25rem; font-weight: 700; margin: 0 0 0.35rem; color: #1e293b;">Registrasi Pengguna</h2>
        <p style="font-size: 0.85rem; color: #64748b; margin: 0;">Lengkapi data diri untuk membuat akun peserta ujian</p>
    </div>

    <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px; padding: 0.75rem 0.9rem; margin-bottom: 1.15rem; font-size: 0.8rem; color: #0c4a6e; line-height: 1.55;">
        <div><strong>Info Login:</strong> Username menggunakan <strong>NIK</strong> dan Password menggunakan <strong>Nomor HP</strong>.</div>
        <div>Setelah mendaftar, konfirmasi email Anda lalu tunggu validasi aktivasi &amp; alokasi kelas oleh Admin.</div>
    </div>

    <form action="{{ route('register') }}" method="POST" autocomplete="off">
        @csrf

        <div class="form-group">
            <label for="name" class="form-label">
                Nama Lengkap <span class="req">*</span>
            </label>
            <div style="position: relative;">
                <input type="text"
                       name="name"
                       id="name"
                       class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name') }}"
                       placeholder="Masukkan nama lengkap sesuai KTP"
                       required
                       autofocus
                       style="padding-left: 2.4rem;">
                <i class="ri-user-line" style="position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 1.1rem;"></i>
            </div>
            @error('name')
                <div class="invalid">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="nik" class="form-label">
                NIK (Sebagai Username Login) <span class="req">*</span>
            </label>
            <div style="position: relative;">
                <input type="text"
                       name="nik"
                       id="nik"
                       inputmode="numeric"
                       class="form-control @error('nik') is-invalid @enderror"
                       value="{{ old('nik') }}"
                       placeholder="Contoh: 3201012345670001"
                       required
                       style="padding-left: 2.4rem;">
                <i class="ri-id-card-line" style="position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 1.1rem;"></i>
            </div>
            @error('nik')
                <div class="invalid">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="no_hp" class="form-label">
                Nomor HP (Sebagai Password Login) <span class="req">*</span>
            </label>
            <div style="position: relative;">
                <input type="text"
                       name="no_hp"
                       id="no_hp"
                       inputmode="tel"
                       class="form-control @error('no_hp') is-invalid @enderror"
                       value="{{ old('no_hp') }}"
                       placeholder="Contoh: 081234567890"
                       required
                       style="padding-left: 2.4rem;">
                <i class="ri-phone-line" style="position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 1.1rem;"></i>
            </div>
            @error('no_hp')
                <div class="invalid">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group" style="margin-bottom: 1.35rem;">
            <label for="email" class="form-label">
                Alamat Email Aktif <span class="req">*</span>
            </label>
            <div style="position: relative;">
                <input type="email"
                       name="email"
                       id="email"
                       class="form-control @error('email') is-invalid @enderror"
                       value="{{ old('email') }}"
                       placeholder="nama@email.com"
                       required
                       style="padding-left: 2.4rem;">
                <i class="ri-mail-line" style="position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 1.1rem;"></i>
            </div>
            <div class="form-hint">Link konfirmasi aktivasi akun akan dikirim ke email ini.</div>
            @error('email')
                <div class="invalid">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" style="box-shadow: 0 4px 14px rgba(95, 18, 35, 0.35);">
            <i class="ri-user-add-line"></i>
            <span>Daftar Akun</span>
        </button>
    </form>

    <div style="margin-top: 1.25rem; text-align: center; font-size: 0.84rem; color: #64748b;">
        Sudah punya akun?
        <a href="{{ route('login') }}" style="font-weight: 600; color: #7a1a2e;">Masuk di sini</a>
    </div>
@endsection
