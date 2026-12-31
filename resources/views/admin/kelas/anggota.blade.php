@extends('layouts.app')

@section('title', 'Kelola Anggota Kelas: ' . $kelas->nama)
@section('page-title')
    <i class="ri-user-settings-line" style="vertical-align: middle; margin-right: 0.35rem; color: #0284c7;"></i> Anggota Kelas {{ $kelas->nama }}
@endsection
@section('page-subtitle', 'Masukkan pengguna tanpa kelas, pindahkan ke kelas lain, atau keluarkan dari kelas')

@section('content')
    <!-- Header Info Kelas -->
    <div class="card" style="margin-bottom: 1.25rem; border-left: 4px solid #10b981;">
        <div class="card-body" style="padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <h2 style="font-size: 1.2rem; margin: 0; color: #0f172a;">Kelas {{ $kelas->nama }}</h2>
                    <span class="badge badge-blue">{{ $totalAnggotaKelas }} Anggota</span>
                    <span class="badge {{ $totalBelumBerkelas > 0 ? 'badge-amber' : 'badge-green' }}">
                        {{ $totalBelumBerkelas }} Pengguna Belum Punya Kelas
                    </span>
                </div>
                @if($kelas->keterangan)
                    <div class="text-xs text-muted" style="margin-top: 0.2rem;">{{ $kelas->keterangan }}</div>
                @endif
            </div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                @if($kelasLain->isNotEmpty())
                    <select class="form-select" style="min-height: 36px; font-size: 0.84rem;" onchange="if (this.value) window.location.href = this.value;">
                        <option value="">Pindah Halaman ke Kelas Lain...</option>
                        @foreach($kelasLain as $kl)
                            <option value="{{ route('admin.kelas.anggota', $kl) }}">Kelas {{ $kl->nama }} ({{ $kl->mahasiswa_count }} anggota)</option>
                        @endforeach
                    </select>
                @endif
                <a href="{{ route('admin.kelas.index') }}" class="btn btn-outline btn-sm" style="min-height: 36px;">
                    <i class="ri-arrow-left-line"></i> Semua Kelas
                </a>
            </div>
        </div>
    </div>

    <!-- 2 Panel Bersampingan -->
    <div class="grid grid-2" style="align-items: start; gap: 1.25rem;">
        <!-- PANEL KIRI: Anggota di Kelas Ini -->
        <div class="card card-accent-green">
            <div class="card-header" style="flex-direction: column; align-items: stretch; gap: 0.65rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                    <h2>
                        <i class="ri-team-line" style="color: #10b981;"></i>
                        <span>Anggota di Kelas {{ $kelas->nama }} ({{ $anggota->count() }})</span>
                    </h2>
                    @if($anggota->isNotEmpty())
                        <label class="check text-xs" style="font-weight: 600;">
                            <input type="checkbox" id="checkAllAnggota" onclick="toggleCheckGroup('.cb-anggota', this.checked, updateAnggotaBar)">
                            <span>Centang Semua</span>
                        </label>
                    @endif
                </div>

                <!-- Filter Anggota -->
                <form method="GET" action="{{ route('admin.kelas.anggota', $kelas) }}" class="filters">
                    <input type="hidden" name="q_calon" value="{{ request('q_calon') }}">
                    <input type="hidden" name="jenis_calon" value="{{ request('jenis_calon') }}">
                    <input type="hidden" name="program_calon" value="{{ request('program_calon') }}">
                    <select name="jenis_anggota" class="form-select" style="min-height: 34px; font-size: 0.82rem;" onchange="this.form.submit()">
                        <option value="">Semua Jenis</option>
                        <option value="mahasiswa" {{ request('jenis_anggota') === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                        <option value="umum" {{ request('jenis_anggota') === 'umum' ? 'selected' : '' }}>Peserta Latihan</option>
                    </select>
                    <input type="text" name="q_anggota" class="form-control" placeholder="Cari anggota..." value="{{ request('q_anggota') }}" style="min-height: 34px; font-size: 0.82rem; flex: 1; min-width: 140px;">
                    <button type="submit" class="btn btn-outline btn-sm" style="min-height: 34px;">Cari</button>
                </form>

                <!-- Aksi Massal Anggota (Pindah / Keluarkan) -->
                <div id="barAksiAnggota" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.55rem 0.7rem; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                    <span class="text-xs" style="font-weight: 700; color: #334155;">
                        <span id="countAnggotaSel">0</span> dipilih
                    </span>
                    <div style="display: flex; gap: 0.4rem; align-items: center; flex-wrap: wrap;">
                        @if($kelasLain->isNotEmpty())
                            <select id="bulkTujuanKelas" class="form-select" style="min-height: 30px; font-size: 0.78rem; padding: 0.15rem 0.45rem;">
                                <option value="">Pindah ke kelas...</option>
                                @foreach($kelasLain as $kl)
                                    <option value="{{ $kl->id }}">{{ $kl->nama }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-sm btn-primary" style="min-height: 30px; font-size: 0.76rem;" onclick="pindahAnggotaMassal()">
                                <i class="ri-arrow-left-right-line"></i> Pindah
                            </button>
                        @endif
                        <button type="button" class="btn btn-sm btn-danger" style="min-height: 30px; font-size: 0.76rem;" onclick="keluarkanAnggotaMassal()">
                            <i class="ri-user-unfollow-line"></i> Keluarkan
                        </button>
                    </div>
                </div>
            </div>

            <div class="card-body" style="padding: 0.75rem; max-height: 560px; overflow-y: auto;">
                @forelse($anggota as $u)
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.6rem; padding: 0.65rem 0.75rem; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; margin-bottom: 0.5rem;">
                        <label style="display: flex; align-items: flex-start; gap: 0.55rem; flex: 1; min-width: 0; cursor: pointer;">
                            <input type="checkbox" class="cb-anggota" value="{{ $u->id }}" style="margin-top: 3px;" onchange="updateAnggotaBar()">
                            <div style="min-width: 0;">
                                <div style="font-weight: 600; font-size: 0.88rem; color: #0f172a;">{{ $u->name }}</div>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.3rem; align-items: center; margin-top: 2px;">
                                    <span class="mono text-xs" style="color: #275e43; font-weight: 600;">{{ $u->username }}</span>
                                    @if($u->isPesertaUmum())
                                        <span class="badge badge-blue" style="font-size: 0.66rem;">Peserta Latihan</span>
                                    @else
                                        <span class="badge badge-green" style="font-size: 0.66rem;">Mahasiswa</span>
                                    @endif
                                    @if(!$u->is_active)
                                        <span class="badge badge-amber" style="font-size: 0.66rem;">Menunggu</span>
                                    @endif
                                </div>
                            </div>
                        </label>
                        <div class="actions" style="flex-shrink: 0;">
                            @if($kelasLain->isNotEmpty())
                                <button type="button" class="btn-icon" style="color: #0284c7;" title="Pindahkan {{ $u->name }} ke kelas lain"
                                        onclick="bukaModalPindahSatu({{ $u->id }}, @js($u->name))">
                                    <i class="ri-arrow-left-right-line"></i>
                                </button>
                            @endif
                            <button type="button" class="btn-icon danger" title="Keluarkan {{ $u->name }} dari kelas"
                                    onclick="keluarkanSatu({{ $u->id }}, @js($u->name))">
                                <i class="ri-close-circle-line"></i>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="empty" style="padding: 2rem 1rem;">
                        <i class="ri-group-line" style="font-size: 2.2rem; color: #cbd5e1; display: block; margin-bottom: 0.4rem;"></i>
                        Belum ada anggota di kelas ini. Pilih pengguna di panel kanan untuk dimasukkan.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- PANEL KANAN: Tambahkan Pengguna (Hanya yang Belum Punya Kelas) -->
        <div class="card card-accent">
            <div class="card-header" style="flex-direction: column; align-items: stretch; gap: 0.65rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                    <div>
                        <h2>
                            <i class="ri-user-add-line" style="color: #0284c7;"></i>
                            <span>Belum Punya Kelas ({{ $calon->count() }})</span>
                        </h2>
                        <div class="sub">Pengguna yang sudah masuk kelas lain otomatis tidak tampil di sini.</div>
                    </div>
                    @if($calon->isNotEmpty())
                        <label class="check text-xs" style="font-weight: 600;">
                            <input type="checkbox" id="checkAllCalon" onclick="toggleCheckGroup('.cb-calon', this.checked, updateCalonBar)">
                            <span>Centang Semua</span>
                        </label>
                    @endif
                </div>

                <!-- Filter Calon -->
                <form method="GET" action="{{ route('admin.kelas.anggota', $kelas) }}" class="filters">
                    <input type="hidden" name="q_anggota" value="{{ request('q_anggota') }}">
                    <input type="hidden" name="jenis_anggota" value="{{ request('jenis_anggota') }}">
                    <select name="jenis_calon" class="form-select" style="min-height: 34px; font-size: 0.82rem;" onchange="this.form.submit()">
                        <option value="">Semua Jenis</option>
                        <option value="mahasiswa" {{ request('jenis_calon') === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                        <option value="umum" {{ request('jenis_calon') === 'umum' ? 'selected' : '' }}>Peserta Latihan</option>
                    </select>
                    <select name="program_calon" class="form-select" style="min-height: 34px; font-size: 0.82rem;" onchange="this.form.submit()">
                        <option value="">Semua Program</option>
                        @foreach($kategoriLatihanList as $kat)
                            <option value="{{ $kat->slug }}" {{ request('program_calon') === $kat->slug ? 'selected' : '' }}>{{ $kat->nama }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="q_calon" class="form-control" placeholder="Cari nama / NIM / No. HP..." value="{{ request('q_calon') }}" style="min-height: 34px; font-size: 0.82rem; flex: 1; min-width: 140px;">
                    <button type="submit" class="btn btn-outline btn-sm" style="min-height: 34px;">Cari</button>
                </form>
            </div>

            <form action="{{ route('admin.kelas.anggota.store', $kelas) }}" method="POST" id="formTambahAnggota">
                @csrf
                <div class="card-body" style="padding: 0.75rem; max-height: 495px; overflow-y: auto;">
                    @forelse($calon as $u)
                        <label style="display: flex; align-items: flex-start; gap: 0.6rem; padding: 0.65rem 0.75rem; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; margin-bottom: 0.5rem; cursor: pointer;">
                            <input type="checkbox" name="user_ids[]" value="{{ $u->id }}" class="cb-calon" style="margin-top: 3px;" onchange="updateCalonBar()">
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-weight: 600; font-size: 0.88rem; color: #0f172a;">{{ $u->name }}</div>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.3rem; align-items: center; margin-top: 2px;">
                                    <span class="mono text-xs" style="color: #275e43; font-weight: 600;">{{ $u->username }}</span>
                                    @if($u->isPesertaUmum())
                                        <span class="badge badge-blue" style="font-size: 0.66rem;">Peserta Latihan</span>
                                    @else
                                        <span class="badge badge-green" style="font-size: 0.66rem;">Mahasiswa</span>
                                    @endif
                                    @foreach($u->kategoriLatihan as $kl)
                                        <span class="badge" style="font-size: 0.65rem; background: #fef3c7; color: #92400e;">{{ $kl->nama }}</span>
                                    @endforeach
                                    @if(!$u->is_active)
                                        <span class="badge badge-amber" style="font-size: 0.66rem;">Menunggu</span>
                                    @endif
                                </div>
                            </div>
                        </label>
                    @empty
                        <div class="empty" style="padding: 2rem 1rem;">
                            <i class="ri-checkbox-circle-line" style="font-size: 2.2rem; color: #10b981; display: block; margin-bottom: 0.4rem;"></i>
                            Tidak ada pengguna tanpa kelas yang cocok dengan filter ini.
                        </div>
                    @endforelse
                </div>

                @if($calon->isNotEmpty())
                    <div style="border-top: 1px solid #e2e8f0; padding: 0.85rem 1rem; background: #f8fafc; display: flex; flex-direction: column; gap: 0.6rem;">
                        <label class="check text-xs" style="color: #334155;">
                            <input type="checkbox" name="aktifkan_juga" value="1" checked>
                            <span>Sekalian aktifkan akun jika masih berstatus <strong>Menunggu Validasi</strong></span>
                        </label>
                        <button type="submit" id="btnSubmitTambahAnggota" class="btn btn-primary btn-block" disabled>
                            <i class="ri-user-add-line"></i> Masukkan (<span id="countCalonSel">0</span>) Pengguna ke Kelas {{ $kelas->nama }}
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <!-- Form Tersembunyi untuk Pindah & Keluarkan -->
    <form id="formPindahAnggota" action="{{ route('admin.kelas.anggota.pindah', $kelas) }}" method="POST" style="display: none;">
        @csrf
        <input type="hidden" name="tujuan_kelas_id" id="pindahTujuanInput">
        <div id="pindahIdsWrap"></div>
    </form>

    <form id="formKeluarkanAnggota" action="{{ route('admin.kelas.anggota.destroy', $kelas) }}" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
        <div id="keluarIdsWrap"></div>
    </form>

    <!-- Modal Pindah 1 Anggota ke Kelas Lain -->
    <dialog class="modal" id="modalPindahSatu">
        <div class="modal-header">
            <h3><i class="ri-arrow-left-right-line" style="color: #0284c7;"></i> Pindahkan ke Kelas Lain</h3>
            <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <div class="modal-body">
            <p style="font-size: 0.88rem; margin-bottom: 0.85rem;">
                Pindahkan <strong id="pindahSatuNama"></strong> dari kelas <strong>{{ $kelas->nama }}</strong> ke:
            </p>
            <div class="form-group mb-0">
                <label for="pindahSatuTujuan" class="form-label">Kelas Tujuan <span class="req">*</span></label>
                <select id="pindahSatuTujuan" class="form-select">
                    <option value="">-- Pilih Kelas Tujuan --</option>
                    @foreach($kelasLain as $kl)
                        <option value="{{ $kl->id }}">Kelas {{ $kl->nama }} ({{ $kl->mahasiswa_count }} anggota)</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
            <button type="button" class="btn btn-primary" onclick="submitPindahSatu()">
                <i class="ri-arrow-left-right-line"></i> Pindahkan Sekarang
            </button>
        </div>
    </dialog>

    <script>
        let pindahSatuId = null;

        function toggleCheckGroup(selector, checked, cb) {
            document.querySelectorAll(selector).forEach(el => el.checked = checked);
            cb();
        }

        function updateAnggotaBar() {
            const checked = document.querySelectorAll('.cb-anggota:checked');
            const total = document.querySelectorAll('.cb-anggota');
            const master = document.getElementById('checkAllAnggota');
            const bar = document.getElementById('barAksiAnggota');
            const count = document.getElementById('countAnggotaSel');

            if (master && total.length > 0) master.checked = checked.length === total.length;
            if (count) count.textContent = checked.length;
            if (bar) bar.style.display = checked.length > 0 ? 'flex' : 'none';
        }

        function updateCalonBar() {
            const checked = document.querySelectorAll('.cb-calon:checked');
            const total = document.querySelectorAll('.cb-calon');
            const master = document.getElementById('checkAllCalon');
            const btn = document.getElementById('btnSubmitTambahAnggota');
            const count = document.getElementById('countCalonSel');

            if (master && total.length > 0) master.checked = checked.length === total.length;
            if (count) count.textContent = checked.length;
            if (btn) btn.disabled = checked.length === 0;
        }

        function isiHiddenIds(containerId, ids) {
            const box = document.getElementById(containerId);
            box.innerHTML = '';
            ids.forEach(id => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'user_ids[]';
                inp.value = id;
                box.appendChild(inp);
            });
        }

        function pindahAnggotaMassal() {
            const ids = Array.from(document.querySelectorAll('.cb-anggota:checked')).map(el => el.value);
            const tujuan = document.getElementById('bulkTujuanKelas')?.value || '';
            if (ids.length === 0) return;
            if (!tujuan) {
                alert('Pilih kelas tujuan terlebih dahulu.');
                return;
            }
            document.getElementById('pindahTujuanInput').value = tujuan;
            isiHiddenIds('pindahIdsWrap', ids);
            document.getElementById('formPindahAnggota').submit();
        }

        function bukaModalPindahSatu(id, nama) {
            pindahSatuId = id;
            document.getElementById('pindahSatuNama').textContent = nama;
            document.getElementById('pindahSatuTujuan').value = '';
            document.getElementById('modalPindahSatu').showModal();
        }

        function submitPindahSatu() {
            const tujuan = document.getElementById('pindahSatuTujuan').value;
            if (!pindahSatuId || !tujuan) {
                alert('Pilih kelas tujuan terlebih dahulu.');
                return;
            }
            document.getElementById('pindahTujuanInput').value = tujuan;
            isiHiddenIds('pindahIdsWrap', [pindahSatuId]);
            document.getElementById('formPindahAnggota').submit();
        }

        function keluarkanAnggotaMassal() {
            const ids = Array.from(document.querySelectorAll('.cb-anggota:checked')).map(el => el.value);
            if (ids.length === 0) return;
            if (confirm(`Keluarkan ${ids.length} anggota terpilih dari kelas {{ $kelas->nama }}?\n\nMereka tidak dihapus dan akan kembali tersedia di daftar belum punya kelas.`)) {
                isiHiddenIds('keluarIdsWrap', ids);
                document.getElementById('formKeluarkanAnggota').submit();
            }
        }

        function keluarkanSatu(id, nama) {
            if (confirm(`Keluarkan ${nama} dari kelas {{ $kelas->nama }}?\n\nAkun tidak dihapus dan akan kembali muncul di pilihan kelas lain.`)) {
                isiHiddenIds('keluarIdsWrap', [id]);
                document.getElementById('formKeluarkanAnggota').submit();
            }
        }
    </script>
@endsection
