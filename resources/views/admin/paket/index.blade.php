@extends('layouts.app')

@section('title', 'Paket Tes & Kategori Latihan')
@section('page-title', 'Paket Tes & Kategori Latihan')
@section('page-subtitle', 'Kelola Jenis Latihan (CAT ASN, Kepemiluan, dll.) & Bank Soal')

@section('content')
<!-- Kategori Latihan Dinamis -->
<div class="card card-accent-blue" style="margin-bottom: 1.5rem;">
    <div class="card-header">
        <div>
            <h2><i class="ri-apps-2-line" style="color: #0284c7;"></i> <span>Kategori Latihan ({{ $kategoriList->count() }})</span></h2>
            <div class="sub">Tambahkan kategori latihan baru kapan saja (mis. PPPK, TOEFL, Psikotes).</div>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('modalTambahKategori').showModal()">
            <i class="ri-add-line"></i> Tambah Kategori Latihan
        </button>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>KATEGORI</th>
                    <th>PENILAIAN</th>
                    <th>AKSES</th>
                    <th>PAKET</th>
                    <th>STATUS</th>
                    <th style="text-align: right;">AKSI</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kategoriList as $kat)
                    <tr>
                        <td>
                            <div style="font-weight: 600; color: #1e293b;">
                                <i class="{{ $kat->ikon }}" style="color: #2f6f4f; margin-right: 0.25rem;"></i>
                                {{ $kat->nama }}
                            </div>
                            <div class="text-xs text-muted">
                                <span class="mono">{{ $kat->slug }}</span>
                                @if($kat->deskripsi) &bull; {{ $kat->deskripsi }} @endif
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $kat->isSkdCpns() ? 'badge-blue' : '' }}">
                                {{ $kat->isSkdCpns() ? 'SKD CPNS (Ambang Batas)' : 'Standar (0-100)' }}
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; flex-direction: column; gap: 0.2rem; font-size: 0.76rem;">
                                @if($kat->bisa_daftar)
                                    <span style="color: #15803d;"><i class="ri-checkbox-circle-line"></i> Bisa Daftar Umum</span>
                                @else
                                    <span class="text-muted"><i class="ri-close-circle-line"></i> Tertutup dari Daftar</span>
                                @endif
                                @if($kat->terbuka_untuk_mahasiswa)
                                    <span style="color: #0369a1;"><i class="ri-graduation-cap-line"></i> Tampil di Mahasiswa</span>
                                @else
                                    <span class="text-muted">Khusus Peserta Terdaftar</span>
                                @endif
                            </div>
                        </td>
                        <td><span class="badge">{{ $kat->paket_count }} paket</span></td>
                        <td>
                            @if($kat->is_active)
                                <span class="badge badge-green">Aktif</span>
                            @else
                                <span class="badge badge-red">Nonaktif</span>
                            @endif
                        </td>
                        <td style="text-align: right;">
                            <div class="actions">
                                <button type="button" class="btn-icon" title="Edit Kategori"
                                        onclick="bukaEditKategori('{{ route('admin.kategori.update', $kat) }}', @js($kat->nama), @js($kat->slug), @js($kat->deskripsi ?? ''), @js($kat->ikon), @js($kat->tipe_penilaian), {{ $kat->urutan }}, {{ $kat->bisa_daftar ? 'true' : 'false' }}, {{ $kat->terbuka_untuk_mahasiswa ? 'true' : 'false' }}, {{ $kat->is_active ? 'true' : 'false' }})">
                                    <i class="ri-edit-line" style="color: #ea580c;"></i>
                                </button>
                                <form action="{{ route('admin.kategori.destroy', $kat) }}" method="POST" onsubmit="return confirm('Hapus kategori latihan {{ $kat->nama }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon danger" title="Hapus Kategori"><i class="ri-delete-bin-line"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">Belum ada kategori latihan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($belumAda->isNotEmpty())
    <div class="card card-accent-green" style="margin-bottom: 1.25rem;">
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
                        <td><span class="badge {{ \App\Support\JenisTes::isSkdCpns($p->kategori) ? 'badge-blue' : 'badge-amber' }}">{{ \App\Support\JenisTes::label($p->kategori) }}</span></td>
                        <td>
                            @foreach($p->aturan ?? [] as $a)
                                <div class="text-xs">{{ $a['nama'] }}: {{ $a['jumlah'] }} soal{{ \App\Support\JenisTes::isSkdCpns($p->kategori) && $a['ambang'] !== null ? ', ambang ' . (float) $a['ambang'] : '' }}</div>
                            @endforeach
                        </td>
                        <td>{{ $p->durasi_bawaan }} menit</td>
                        <td><a href="{{ route('admin.soal.index', ['mk' => $p->id]) }}" class="badge badge-blue">{{ $p->soal_count }} soal</a></td>
                        <td style="text-align: right;">
                            <div class="actions">
                                <form action="{{ route('admin.paket.duplikat', $p) }}" method="POST" style="margin: 0;" onsubmit="return confirm('Buat paket baru dengan aturan & durasi sama seperti {{ $p->nama }} (tanpa menyalin soalnya)?')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline" title="Duplikat aturan ke Paket 2/3 baru (bank soal kosong)">
                                        <i class="ri-file-copy-line" style="color: #0284c7;"></i> Duplikat
                                    </button>
                                </form>
                                <a href="{{ route('admin.soal.template', ['tipe' => $p->kategori, 'mk' => $p->id]) }}" class="btn btn-sm btn-outline" title="Download Template Soal Excel">
                                    <i class="ri-file-download-line" style="color: #0284c7;"></i> Template
                                </a>
                                <a href="{{ route('admin.soal.export', ['kategori' => $p->kategori, 'mk' => $p->id]) }}" class="btn btn-sm btn-outline" title="Export Soal ke Excel">
                                    <i class="ri-download-2-line" style="color: #10b981;"></i> Export
                                </a>
                                <a href="{{ route('admin.soal.index', ['mk' => $p->id, 'import' => 1]) }}" class="btn btn-sm btn-soft" title="Import Soal dari Excel">
                                    <i class="ri-upload-2-line"></i> Import
                                </a>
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

<!-- Modal Tambah Kategori Latihan -->
<dialog class="modal" id="modalTambahKategori">
    <div class="modal-header">
        <h3><i class="ri-add-circle-line" style="color: #0284c7;"></i> Tambah Kategori Latihan</h3>
        <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
    </div>
    <form action="{{ route('admin.kategori.store') }}" method="POST">
        @csrf
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Nama Kategori <span class="req">*</span></label>
                <input type="text" name="nama" class="form-control" placeholder="Contoh: Latihan CAT PPPK" required>
            </div>
            <div class="grid grid-2" style="gap: 0.75rem;">
                <div class="form-group">
                    <label class="form-label">Kode Singkat (Opsional)</label>
                    <input type="text" name="slug" class="form-control mono" maxlength="20" placeholder="Otomatis dari nama">
                </div>
                <div class="form-group">
                    <label class="form-label">Urutan Tampil</label>
                    <input type="number" name="urutan" class="form-control" value="{{ $kategoriList->count() + 1 }}" min="0" max="999">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Deskripsi Singkat</label>
                <input type="text" name="deskripsi" class="form-control" placeholder="Contoh: Simulasi seleksi kompetensi PPPK">
            </div>
            <div class="grid grid-2" style="gap: 0.75rem;">
                <div class="form-group">
                    <label class="form-label">Tipe Penilaian</label>
                    <select name="tipe_penilaian" class="form-select">
                        <option value="standar">Standar (Skala 0–100)</option>
                        <option value="skd_cpns">SKD CPNS (Ambang per Subtes)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Ikon (RemixIcon)</label>
                    <input type="text" name="ikon" class="form-control mono" value="ri-book-open-line">
                </div>
            </div>
            <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                <label class="check"><input type="checkbox" name="bisa_daftar" value="1" checked> <span>Muncul sebagai pilihan di halaman Registrasi</span></label>
                <label class="check"><input type="checkbox" name="terbuka_untuk_mahasiswa" value="1" checked> <span>Muncul di bagian "Latihan Lainnya" untuk Mahasiswa</span></label>
                <label class="check"><input type="checkbox" name="is_active" value="1" checked> <span>Aktif</span></label>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Kategori</button>
        </div>
    </form>
</dialog>

<!-- Modal Edit Kategori Latihan -->
<dialog class="modal" id="modalEditKategori">
    <div class="modal-header">
        <h3><i class="ri-edit-line" style="color: #ea580c;"></i> Edit Kategori Latihan</h3>
        <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
    </div>
    <form id="formEditKategori" method="POST">
        @csrf @method('PUT')
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Kode Kategori</label>
                <input type="text" id="editKatSlug" class="form-control mono" disabled>
            </div>
            <div class="form-group">
                <label class="form-label">Nama Kategori <span class="req">*</span></label>
                <input type="text" name="nama" id="editKatNama" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Deskripsi Singkat</label>
                <input type="text" name="deskripsi" id="editKatDeskripsi" class="form-control">
            </div>
            <div class="grid grid-3" style="gap: 0.75rem;">
                <div class="form-group">
                    <label class="form-label">Tipe Penilaian</label>
                    <select name="tipe_penilaian" id="editKatTipe" class="form-select">
                        <option value="standar">Standar (0–100)</option>
                        <option value="skd_cpns">SKD CPNS</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Ikon</label>
                    <input type="text" name="ikon" id="editKatIkon" class="form-control mono">
                </div>
                <div class="form-group">
                    <label class="form-label">Urutan</label>
                    <input type="number" name="urutan" id="editKatUrutan" class="form-control" min="0" max="999">
                </div>
            </div>
            <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                <label class="check"><input type="checkbox" name="bisa_daftar" id="editKatDaftar" value="1"> <span>Muncul di halaman Registrasi</span></label>
                <label class="check"><input type="checkbox" name="terbuka_untuk_mahasiswa" id="editKatMhs" value="1"> <span>Muncul di "Latihan Lainnya" Mahasiswa</span></label>
                <label class="check"><input type="checkbox" name="is_active" id="editKatAktif" value="1"> <span>Aktif</span></label>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<script>
    function bukaEditKategori(url, nama, slug, deskripsi, ikon, tipe, urutan, bisaDaftar, terbukaMhs, isActive) {
        document.getElementById('formEditKategori').action = url;
        document.getElementById('editKatSlug').value = slug;
        document.getElementById('editKatNama').value = nama;
        document.getElementById('editKatDeskripsi').value = deskripsi;
        document.getElementById('editKatIkon').value = ikon;
        document.getElementById('editKatTipe').value = tipe;
        document.getElementById('editKatUrutan').value = urutan;
        document.getElementById('editKatDaftar').checked = bisaDaftar;
        document.getElementById('editKatMhs').checked = terbukaMhs;
        document.getElementById('editKatAktif').checked = isActive;
        document.getElementById('modalEditKategori').showModal();
    }
</script>
@endsection
