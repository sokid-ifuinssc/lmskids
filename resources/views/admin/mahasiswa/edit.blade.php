@extends('layouts.app')

@section('title', 'Edit Mahasiswa: ' . $mhs->name)
@section('page-title')
    <i class="ri-user-settings-line" style="vertical-align: middle; margin-right: 0.35rem; color: #ea580c;"></i> Edit Data Mahasiswa
@endsection
@section('page-subtitle', $mhs->name . ' (' . $mhs->username . ')')

@section('content')
<div style="max-width: 820px; margin: 0 auto;">
    <div class="card card-accent">
        <div class="card-header">
            <h2>
                <i class="ri-user-line" style="color: #4f46e5;"></i>
                <span>Perbarui Data Mahasiswa</span>
            </h2>
            <a href="{{ route('admin.mahasiswa.index') }}" class="btn btn-sm btn-outline">
                <i class="ri-arrow-left-line"></i> Kembali
            </a>
        </div>
        <div class="card-body" style="padding: 1.75rem;">
            <form action="{{ route('admin.mahasiswa.update', $mhs) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="username" class="form-label">NIM / NIK (Username Login) <span class="req">*</span></label>
                    <input type="text" name="username" id="username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username', $mhs->username) }}" required>
                    @error('username') <div class="invalid">{{ $message }}</div> @enderror
                </div>

                <div class="grid grid-2" style="gap: 1rem;">
                    <div class="form-group">
                        <label for="nik" class="form-label">NIK</label>
                        <input type="text" name="nik" id="nik" class="form-control @error('nik') is-invalid @enderror" value="{{ old('nik', $mhs->nik) }}" placeholder="Opsional">
                        @error('nik') <div class="invalid">{{ $message }}</div> @enderror
                    </div>
                    <div class="form-group">
                        <label for="no_hp" class="form-label">Nomor HP</label>
                        <input type="text" name="no_hp" id="no_hp" class="form-control @error('no_hp') is-invalid @enderror" value="{{ old('no_hp', $mhs->no_hp) }}" placeholder="Opsional">
                        @error('no_hp') <div class="invalid">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Alamat Email</label>
                    <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $mhs->email) }}" placeholder="Opsional">
                    @error('email') <div class="invalid">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="name" class="form-label">Nama Lengkap <span class="req">*</span></label>
                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $mhs->name) }}" required>
                    @error('name') <div class="invalid">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="kelas" class="form-label">Kelas / Kelompok</label>
                    <input type="text" name="kelas" id="kelas" class="form-control @error('kelas') is-invalid @enderror"
                           list="listKelasEdit" value="{{ old('kelas', $mhs->kelas?->nama) }}" placeholder="Kosongkan jika belum dialokasikan">
                    <datalist id="listKelasEdit">
                        @foreach($kelasList as $k)
                            <option value="{{ $k->nama }}">
                        @endforeach
                    </datalist>
                    @error('kelas') <div class="invalid">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="jenis_peserta" class="form-label">Jenis Pengguna</label>
                    <select name="jenis_peserta" id="jenis_peserta" class="form-select">
                        <option value="mahasiswa" {{ old('jenis_peserta', $mhs->jenis_peserta) !== 'umum' ? 'selected' : '' }}>Mahasiswa Kampus (Ujian Kuliah + Latihan Lainnya)</option>
                        <option value="umum" {{ old('jenis_peserta', $mhs->jenis_peserta) === 'umum' ? 'selected' : '' }}>Peserta Latihan (Hanya Program Terpilih)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Program Latihan yang Diakses</label>
                    <input type="hidden" name="kategori_ids_submitted" value="1">
                    @php
                        $selectedKat = array_map('intval', old('kategori_ids', $mhs->kategoriLatihan->pluck('id')->all()));
                    @endphp
                    <div style="display: flex; flex-wrap: wrap; gap: 0.45rem;">
                        @foreach($kategoriLatihanList as $kl)
                            <label class="check" style="padding: 0.35rem 0.65rem; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; font-size: 0.84rem;">
                                <input type="checkbox" name="kategori_ids[]" value="{{ $kl->id }}" {{ in_array((int) $kl->id, $selectedKat, true) ? 'checked' : '' }}>
                                <span>{{ $kl->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Reset Kata Sandi</label>
                    <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="Kosongkan jika tidak ingin mengubah password">
                    <div class="form-hint">Isi jika mahasiswa lupa kata sandi akunnya.</div>
                    @error('password') <div class="invalid">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label class="check">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $mhs->is_active) ? 'checked' : '' }}>
                        <span style="font-weight: 600;">Akun Aktif / Tervalidasi Admin</span>
                    </label>
                </div>

                <div style="margin-top: 2rem; display: flex; gap: 0.75rem;">
                    <button type="submit" class="btn btn-primary btn-lg" style="flex: 1;">
                        <i class="ri-save-line"></i> Simpan Perubahan
                    </button>
                    <a href="{{ route('admin.mahasiswa.index') }}" class="btn btn-outline btn-lg">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
