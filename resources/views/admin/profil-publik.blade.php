@extends('layouts.app')

@section('title', 'Profil Publik')
@section('page-title', 'Profil Publik')
@section('page-subtitle', 'Tampil di Halaman Depan Tanpa Login')

@section('content')
<div class="card card-accent">
    <div class="card-body">
        <form action="{{ route('admin.profil-publik.update') }}" method="POST" enctype="multipart/form-data">
            @csrf @method('PUT')
            @php $tampil = fn ($b) => old('nama') !== null ? in_array($b, old('tampil', [])) : $profil->tampilkan($b); @endphp

            <div class="grid grid-2" style="gap: 1.25rem;">
                @foreach(['nama' => 'Nama & Gelar', 'jabatan' => 'Jabatan', 'instansi' => 'Instansi', 'email' => 'Email', 'whatsapp' => 'WhatsApp', 'website' => 'Website / Google Scholar'] as $kolom => $label)
                    <div class="form-group mb-0">
                        <label for="{{ $kolom }}" class="form-label">{{ $label }}</label>
                        <input type="{{ ['email' => 'email', 'website' => 'url'][$kolom] ?? 'text' }}" name="{{ $kolom }}" id="{{ $kolom }}" class="form-control" value="{{ old($kolom, $profil->$kolom) }}" {{ $kolom === 'nama' ? 'required' : '' }}>
                    </div>
                @endforeach
            </div>

            <div class="form-group" style="margin-top: 1.25rem;">
                <label for="foto_baru" class="form-label">Foto</label>
                @if($profil->foto)<img src="{{ asset($profil->foto) }}" alt="Foto saat ini" style="width: 96px; height: 96px; object-fit: cover; border-radius: 50%; display: block; margin-bottom: 0.5rem;">@endif
                <input type="file" name="foto_baru" id="foto_baru" class="form-control" accept="image/jpeg,image/png,image/webp">
                <div class="form-hint">JPG, PNG, atau WebP, maksimal 2 MB. Sebaiknya berbentuk persegi.</div>
            </div>

            @foreach(['bio' => ['Tentang', 4, ''], 'keahlian' => ['Bidang Keahlian', 4, 'Satu bidang per baris'], 'pendidikan' => ['Pendidikan', 3, 'Satu riwayat per baris'], 'publikasi' => ['Buku & Publikasi', 5, 'Satu judul per baris']] as $kolom => [$label, $baris, $petunjuk])
                <div class="form-group">
                    <label for="{{ $kolom }}" class="form-label">{{ $label }}</label>
                    <textarea name="{{ $kolom }}" id="{{ $kolom }}" rows="{{ $baris }}" class="form-control" placeholder="{{ $petunjuk }}">{{ old($kolom, $profil->$kolom) }}</textarea>
                </div>
            @endforeach

            <div class="form-group">
                <label class="form-label">Bagian yang Ditampilkan</label>
                <div style="display: flex; gap: 1.25rem; flex-wrap: wrap;">
                    @foreach(\App\Models\ProfilPublik::BAGIAN as $b => $label)
                        <label class="check"><input type="checkbox" name="tampil[]" value="{{ $b }}" {{ $tampil($b) ? 'checked' : '' }}> <span>{{ $label }}</span></label>
                    @endforeach
                </div>
                <div class="form-hint">Bagian yang isinya kosong tidak akan muncul. Kontak dapat dilihat semua orang.</div>
            </div>

            <button type="submit" class="btn btn-primary"><i class="ri-save-line"></i> Simpan Profil Publik</button>
        </form>
    </div>
</div>
@endsection
