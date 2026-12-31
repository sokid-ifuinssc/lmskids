@extends('layouts.app')

@section('title', $paket->exists ? 'Edit Paket Tes' : 'Tambah Paket Tes')
@section('page-title', $paket->exists ? 'Edit Paket Tes' : 'Tambah Paket Tes')
@section('page-subtitle', 'Paket CPNS & Kepemiluan')

@section('content')
<div class="card card-accent">
    <div class="card-body">
        <form action="{{ $paket->exists ? route('admin.paket.update', $paket) : route('admin.paket.store') }}" method="POST">
            @csrf
            @if($paket->exists) @method('PUT') @endif
            <div class="grid grid-2" style="gap: 1.25rem;">
                <div class="form-group mb-0">
                    <label for="kategori" class="form-label">Jenis Tes <span class="req">*</span></label>
                    <select name="kategori" id="kategori" class="form-select" onchange="aturAmbang(this.value === 'cpns')">
                        <option value="cpns" {{ old('kategori', $paket->kategori) === 'cpns' ? 'selected' : '' }}>CPNS (jumlah skor, ambang per subtes)</option>
                        <option value="kepemiluan" {{ old('kategori', $paket->kategori) === 'kepemiluan' ? 'selected' : '' }}>Kepemiluan (skala 0-100)</option>
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label for="durasi_bawaan" class="form-label">Durasi Bawaan (Menit) <span class="req">*</span></label>
                    <input type="number" name="durasi_bawaan" id="durasi_bawaan" class="form-control" min="1" max="600" required value="{{ old('durasi_bawaan', $paket->durasi_bawaan) }}">
                </div>
                <div class="form-group mb-0">
                    <label for="kode" class="form-label">Kode <span class="req">*</span></label>
                    <input type="text" name="kode" id="kode" class="form-control" maxlength="30" required value="{{ old('kode', $paket->kode) }}" placeholder="Contoh: PEMILU-KPPS">
                </div>
                <div class="form-group mb-0">
                    <label for="nama" class="form-label">Nama Paket <span class="req">*</span></label>
                    <input type="text" name="nama" id="nama" class="form-control" required value="{{ old('nama', $paket->nama) }}" placeholder="Contoh: Seleksi KPPS">
                </div>
            </div>
            <div class="form-group" style="margin-top: 1.25rem;">
                <label class="form-label">Subtes / Topik <span class="req">*</span></label>
                @include('admin.paket._aturan', ['aturan' => old('aturan', $paket->aturan ?? []), 'pakaiAmbang' => old('kategori', $paket->kategori) === 'cpns'])
            </div>
            <div style="display: flex; gap: 0.75rem;">
                <button type="submit" class="btn btn-primary"><i class="ri-save-line"></i> Simpan Paket</button>
                <a href="{{ route('admin.paket.index') }}" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
