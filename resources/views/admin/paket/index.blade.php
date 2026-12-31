@extends('layouts.app')

@section('title', 'Paket Tes')
@section('page-title', 'Paket Tes')
@section('page-subtitle', 'Aturan & Bank Soal CPNS dan Kepemiluan')

@section('content')
@if($belumAda->isNotEmpty())
    <div class="card card-accent-blue" style="margin-bottom: 1.25rem;">
        <div class="card-body" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <strong>Buat paket awal</strong>
                <div class="text-xs text-muted">{{ $belumAda->pluck('nama')->join(', ') }}. Jumlah soal dan durasi kepemiluan hanya contoh, sesuaikan dengan pengumuman resmi.</div>
            </div>
            <form action="{{ route('admin.paket.siapkan') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm"><i class="ri-magic-line"></i> Buat {{ $belumAda->count() }} Paket</button>
            </form>
        </div>
    </div>
@endif

<div class="card card-accent">
    <div class="card-header">
        <h2><i class="ri-folder-settings-line" style="color: #2f6f4f;"></i> <span>Daftar Paket ({{ $paket->count() }})</span></h2>
        <a href="{{ route('admin.paket.create') }}" class="btn btn-primary btn-sm"><i class="ri-add-line"></i> Tambah Paket</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>PAKET</th><th>JENIS</th><th>SUBTES / TOPIK</th><th>DURASI</th><th>BANK SOAL</th><th style="text-align: right;">AKSI</th></tr>
            </thead>
            <tbody>
                @forelse($paket as $p)
                    <tr>
                        <td><strong>{{ $p->nama }}</strong><div class="text-xs text-muted mono">{{ $p->kode }}</div></td>
                        <td><span class="badge {{ $p->kategori === 'cpns' ? 'badge-blue' : 'badge-amber' }}">{{ \App\Support\JenisTes::LABEL[$p->kategori] }}</span></td>
                        <td>
                            @foreach($p->aturan ?? [] as $a)
                                <div class="text-xs">{{ $a['nama'] }}: {{ $a['jumlah'] }} soal{{ $p->kategori === 'cpns' && $a['ambang'] !== null ? ', ambang ' . (float) $a['ambang'] : '' }}</div>
                            @endforeach
                        </td>
                        <td>{{ $p->durasi_bawaan }} menit</td>
                        <td><a href="{{ route('admin.soal.index', ['mk' => $p->id]) }}" class="badge badge-blue">{{ $p->soal_count }} soal</a></td>
                        <td style="text-align: right;">
                            <div class="actions">
                                <a href="{{ route('admin.paket.edit', $p) }}" class="btn-icon" title="Edit paket"><i class="ri-edit-line" style="color: #ea580c;"></i></a>
                                <form action="{{ route('admin.paket.destroy', $p) }}" method="POST" onsubmit="return confirm('Hapus paket ini beserta {{ $p->soal_count }} soal di dalamnya?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon danger" title="Hapus paket"><i class="ri-delete-bin-line"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada paket tes.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
