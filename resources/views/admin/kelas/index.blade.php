@extends('layouts.app')

@section('title', 'Kelola Kelas')
@section('page-title')
    <i class="ri-community-fill" style="vertical-align: middle; margin-right: 0.35rem; color: #10b981;"></i> Kelola Kelas
@endsection
@section('page-subtitle', 'Buat Kelas &amp; Atur Anggota Mahasiswa maupun Peserta Latihan')

@section('content')
<!-- Ringkasan Alokasi Kelas -->
<div class="grid grid-3" style="margin-bottom: 1.25rem;">
    <div class="stat">
        <div class="stat-icon" style="background: #ecfdf5; color: #059669;">
            <i class="ri-community-line"></i>
        </div>
        <div>
            <div class="stat-value">{{ $kelas->count() }}</div>
            <div class="stat-label">Total Kelas</div>
        </div>
    </div>

    <div class="stat">
        <div class="stat-icon" style="background: #eef5fb; color: #0284c7;">
            <i class="ri-user-follow-line"></i>
        </div>
        <div>
            <div class="stat-value">{{ $sudahBerkelas }}</div>
            <div class="stat-label">Pengguna Sudah Punya Kelas</div>
        </div>
    </div>

    <a href="{{ route('admin.mahasiswa.index', ['kelas' => 'none']) }}" class="stat" style="text-decoration: none; color: inherit; border-color: {{ $belumBerkelas > 0 ? '#fcd34d' : '' }};">
        <div class="stat-icon" style="background: {{ $belumBerkelas > 0 ? '#fffbeb' : '#f1f5f9' }}; color: {{ $belumBerkelas > 0 ? '#d97706' : '#64748b' }};">
            <i class="ri-user-unfollow-line"></i>
        </div>
        <div>
            <div class="stat-value">{{ $belumBerkelas }}</div>
            <div class="stat-label">Belum Punya Kelas (Siap Dimasukkan)</div>
        </div>
    </a>
</div>

<div class="grid grid-3" style="align-items: start;">
    <!-- Left 2 cols: Daftar Kelas -->
    <div class="span-2 card card-accent">
        <div class="card-header" style="flex-wrap: wrap; gap: 0.5rem;">
            <h2>
                <i class="ri-building-4-line" style="color: #4f46e5;"></i>
                <span>Daftar Kelas Terdaftar ({{ $kelas->count() }})</span>
            </h2>

            @if($kelas->count() > 0)
                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    <button type="button" id="btnHapusKelasTerpilih" class="btn btn-danger btn-sm" style="display: none;" onclick="confirmBulkDeleteKelas()">
                        <i class="ri-delete-bin-line"></i> Hapus (<span id="kelasSelectedCount">0</span>) Terpilih
                    </button>
                    <button type="button" class="btn btn-outline btn-sm" style="color: #ef4444; border-color: #fca5a5;" onclick="confirmDeleteAllKelas()">
                        <i class="ri-delete-bin-7-line"></i> Hapus Semua Kelas
                    </button>
                </div>
            @endif
        </div>

        <form id="formBulkDeleteKelas" action="{{ route('admin.kelas.bulk-destroy') }}" method="POST">
            @csrf
            @method('DELETE')
            <input type="hidden" name="all" id="kelasDeleteAllInput" value="0">
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 38px; text-align: center;">
                            <input type="checkbox" id="checkAllKelas" onclick="toggleSelectAllKelas(this)" title="Pilih Semua Kelas">
                        </th>
                        <th style="width: 45px;">NO</th>
                        <th>NAMA KELAS</th>
                        <th>KETERANGAN</th>
                        <th style="width: 190px;">ANGGOTA</th>
                        <th style="width: 90px; text-align: center;">UJIAN</th>
                        <th style="width: 215px; text-align: right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kelas as $idx => $k)
                        <tr>
                            <td style="text-align: center;">
                                <input type="checkbox" name="ids[]" value="{{ $k->id }}" class="check-item-kelas" form="formBulkDeleteKelas" onchange="updateKelasSelection()">
                            </td>
                            <td>{{ $idx + 1 }}</td>
                            <td>
                                <strong style="color: #1e293b; font-size: 0.95rem;">{{ $k->nama }}</strong>
                            </td>
                            <td>
                                <span class="text-xs text-muted">{{ $k->keterangan ?: '-' }}</span>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 0.2rem;">
                                    <a href="{{ route('admin.kelas.anggota', $k) }}" class="badge badge-blue" style="font-weight: 700; width: fit-content;">
                                        <i class="ri-team-line"></i> {{ $k->mahasiswa_count }} Anggota
                                    </a>
                                    @if($k->mahasiswa_count > 0)
                                        <div class="text-xs text-muted">
                                            {{ $k->kampus_count }} Mahasiswa &bull; {{ $k->umum_count }} Latihan
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align: center;">
                                <span class="badge" style="background: #f1f5f9;">{{ $k->ujian_count }}</span>
                            </td>
                            <td style="text-align: right;">
                                <div class="actions">
                                    <a href="{{ route('admin.kelas.anggota', $k) }}" class="btn btn-sm btn-primary" title="Masukkan, pindahkan, atau keluarkan anggota kelas">
                                        <i class="ri-user-settings-line"></i> Kelola Anggota
                                    </a>
                                    <button type="button" class="btn-icon" title="Edit Kelas"
                                            onclick="openEditKelasModal({{ $k->id }}, @js($k->nama), @js($k->keterangan ?? ''))">
                                        <i class="ri-edit-line" style="color: #ea580c;"></i>
                                    </button>
                                    <form action="{{ route('admin.kelas.destroy', $k) }}" method="POST" onsubmit="return confirm('Hapus kelas {{ $k->nama }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-icon danger" title="Hapus Kelas">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">Belum ada kelas. Tambahkan melalui formulir di samping.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right 1 col: Form Tambah Kelas Baru -->
    <div class="card card-accent-green">
        <div class="card-header">
            <h2>
                <i class="ri-add-circle-fill" style="color: #10b981;"></i>
                <span>Tambah Kelas Baru</span>
            </h2>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.kelas.store') }}" method="POST">
                @csrf

                <div class="form-group">
                    <label for="nama" class="form-label">Nama Kelas / Kelompok <span class="req">*</span></label>
                    <input type="text" name="nama" id="nama" class="form-control @error('nama') is-invalid @enderror" placeholder="Contoh: IF-3A, CAT-ASN-1, KPU-2027" required>
                    <div class="form-hint">Bisa dipakai untuk kelas Mahasiswa maupun kelompok Peserta Latihan.</div>
                    @error('nama') <div class="invalid">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label for="keterangan" class="form-label">Keterangan (Opsional)</label>
                    <textarea name="keterangan" id="keterangan" class="form-control" rows="3" placeholder="Contoh: Kelompok Latihan CAT ASN Gelombang 1"></textarea>
                </div>

                <div style="margin-top: 1.5rem;">
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="ri-save-line"></i> Simpan Kelas
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Kelas -->
<dialog class="modal" id="modalEditKelas">
    <div class="modal-header">
        <h3><i class="ri-edit-line" style="color: #ea580c;"></i> Edit Data Kelas</h3>
        <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
    </div>
    <form id="formEditKelas" method="POST">
        @csrf
        @method('PUT')
        <div class="modal-body">
            <div class="form-group">
                <label for="edit_nama" class="form-label">Nama Kelas <span class="req">*</span></label>
                <input type="text" name="nama" id="edit_nama" class="form-control" required>
            </div>
            <div class="form-group mb-0">
                <label for="edit_keterangan" class="form-label">Keterangan</label>
                <textarea name="keterangan" id="edit_keterangan" class="form-control" rows="3"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</dialog>

<script>
    function openEditKelasModal(id, nama, keterangan) {
        const form = document.getElementById('formEditKelas');
        form.action = `/admin/kelas/${id}`;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_keterangan').value = keterangan;
        document.getElementById('modalEditKelas').showModal();
    }

    function toggleSelectAllKelas(master) {
        document.querySelectorAll('.check-item-kelas').forEach(cb => cb.checked = master.checked);
        updateKelasSelection();
    }

    function updateKelasSelection() {
        const checked = document.querySelectorAll('.check-item-kelas:checked');
        const total = document.querySelectorAll('.check-item-kelas');
        const master = document.getElementById('checkAllKelas');
        const btn = document.getElementById('btnHapusKelasTerpilih');
        const countSpan = document.getElementById('kelasSelectedCount');

        if (master && total.length > 0) master.checked = checked.length === total.length;
        if (countSpan) countSpan.textContent = checked.length;
        if (btn) btn.style.display = checked.length > 0 ? 'inline-flex' : 'none';
    }

    function confirmBulkDeleteKelas() {
        const checked = document.querySelectorAll('.check-item-kelas:checked');
        if (checked.length === 0) return;
        if (confirm(`Yakin ingin menghapus ${checked.length} kelas terpilih?\n\nAnggota di kelas ini akan dilepas dari kelas (tidak terhapus).`)) {
            document.getElementById('kelasDeleteAllInput').value = '0';
            document.getElementById('formBulkDeleteKelas').submit();
        }
    }

    function confirmDeleteAllKelas() {
        if (confirm('PERINGATAN: Yakin ingin menghapus SEMUA kelas terdaftar?\n\nSemua anggota akan dilepas dari kelas (tidak terhapus).')) {
            document.getElementById('kelasDeleteAllInput').value = '1';
            document.getElementById('formBulkDeleteKelas').submit();
        }
    }
</script>
@endsection
