@extends('layouts.auth')

@section('title', 'Registrasi Peserta Latihan')

@section('content')
    <div style="margin-bottom: 1.35rem; text-align: center;">
        <h2 style="font-size: 1.25rem; font-weight: 700; margin: 0 0 0.35rem; color: #1e293b;">Registrasi Peserta Latihan</h2>
        <p style="font-size: 0.85rem; color: #64748b; margin: 0;">Khusus peserta latihan CAT ASN, CAT Kepemiluan, dan lainnya</p>
    </div>

    <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px; padding: 0.75rem 0.9rem; margin-bottom: 1.15rem; font-size: 0.8rem; color: #0c4a6e; line-height: 1.55;">
        <div><strong>Info Login:</strong> Username menggunakan <strong>NIK</strong> dan Password menggunakan <strong>Nomor HP</strong>.</div>
        <div>Mahasiswa kampus <strong>tidak perlu mendaftar</strong> karena akun sudah dibuat oleh Admin.</div>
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

        <div class="form-group">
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
            <div class="form-hint">Digunakan untuk informasi akun &amp; lupa password. Akun langsung menunggu validasi Admin tanpa perlu verifikasi email.</div>
            @error('email')
                <div class="invalid">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group" style="margin-bottom: 1.35rem;">
            <label class="form-label">
                Pilih Program Latihan <span class="req">*</span>
            </label>
            @php
                $selectedKategori = array_map('intval', (array) old('kategori_ids', []));
            @endphp
            <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                @forelse($kategoriList as $kat)
                    <label style="display: flex; align-items: flex-start; gap: 0.6rem; padding: 0.65rem 0.8rem; border: 1px solid #cbd5e1; border-radius: 10px; cursor: pointer; background: #f8fafc;">
                        <input type="checkbox"
                               name="kategori_ids[]"
                               value="{{ $kat->id }}"
                               style="margin-top: 0.2rem; width: 17px; height: 17px; accent-color: #2f6f4f;"
                               {{ in_array((int) $kat->id, $selectedKategori, true) ? 'checked' : '' }}>
                        <div>
                            <div style="font-weight: 600; font-size: 0.86rem; color: #1e293b;">
                                <i class="{{ $kat->ikon }}" style="color: #2f6f4f;"></i> {{ $kat->nama }}
                            </div>
                            @if($kat->deskripsi)
                                <div class="text-xs text-muted">{{ $kat->deskripsi }}</div>
                            @endif
                        </div>
                    </label>
                @empty
                    <div class="alert alert-warn mb-0">
                        <i class="ri-alert-fill"></i>
                        <div>Belum ada program latihan yang dibuka untuk pendaftaran. Silakan hubungi Admin.</div>
                    </div>
                @endforelse
            </div>
            @error('kategori_ids')
                <div class="invalid">{{ $message }}</div>
            @enderror
            @error('kategori_ids.*')
                <div class="invalid">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" style="box-shadow: 0 4px 14px rgba(95, 18, 35, 0.35);">
            <i class="ri-user-add-line"></i>
            <span>Daftar Akun Latihan</span>
        </button>
    </form>

    <div style="margin-top: 1.25rem; text-align: center; font-size: 0.84rem; color: #64748b;">
        Sudah punya akun?
        <a href="{{ route('login') }}" style="font-weight: 600; color: #7a1a2e;">Masuk di sini</a>
    </div>
@endsection
