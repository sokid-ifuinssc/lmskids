@extends('layouts.app')

@section('title', 'Data Pengguna')
@section('page-title')
    <i class="ri-group-fill" style="vertical-align: middle; margin-right: 0.35rem; color: #4f46e5;"></i> Data Pengguna
@endsection
@section('page-subtitle', 'Daftar dosen dan mahasiswa yang terdaftar di sistem')

@section('content')
    <div class="card card-accent">
        <!-- Tab Pembeda Jenis Pengguna & Program Latihan (gaya Hilal Smart) -->
        <div style="padding: 0.7rem 1.25rem 0; border-bottom: 1px solid #e2e8f0; background: #ffffff; display: flex; gap: 0.35rem; flex-wrap: wrap; align-items: flex-end;">
            @php
                $tabStyle = fn ($active) => $active
                    ? 'border-bottom: 3px solid #0284c7; color: #0284c7; font-weight: 700; background: transparent;'
                    : 'border-bottom: 3px solid transparent; color: #475569; font-weight: 500; background: transparent;';
            @endphp
            <a href="{{ route('admin.mahasiswa.index', array_filter(['status' => request('status'), 'kelas' => request('kelas'), 'q' => request('q')])) }}"
               style="display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.65rem 0.9rem; font-size: 0.85rem; text-decoration: none; {{ $tabStyle(!request('jenis') && !request('program')) }}">
                <i class="ri-group-line"></i>
                <span>Semua</span>
                <span class="badge" style="background: {{ !request('jenis') && !request('program') ? '#e0f2fe' : '#f1f5f9' }}; color: {{ !request('jenis') && !request('program') ? '#0369a1' : '#64748b' }}; font-size: 0.7rem;">{{ $mahasiswaKampusCount + $pesertaUmumCount }}</span>
            </a>
            <a href="{{ route('admin.mahasiswa.index', array_filter(['jenis' => 'mahasiswa', 'status' => request('status'), 'kelas' => request('kelas'), 'q' => request('q')])) }}"
               style="display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.65rem 0.9rem; font-size: 0.85rem; text-decoration: none; {{ $tabStyle(request('jenis') === 'mahasiswa') }}">
                <i class="ri-graduation-cap-line"></i>
                <span>Mahasiswa</span>
                <span class="badge" style="background: {{ request('jenis') === 'mahasiswa' ? '#dcfce7' : '#f1f5f9' }}; color: {{ request('jenis') === 'mahasiswa' ? '#15803d' : '#64748b' }}; font-size: 0.7rem;">{{ $mahasiswaKampusCount }}</span>
            </a>
            <a href="{{ route('admin.mahasiswa.index', array_filter(['jenis' => 'umum', 'status' => request('status'), 'kelas' => request('kelas'), 'q' => request('q')])) }}"
               style="display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.65rem 0.9rem; font-size: 0.85rem; text-decoration: none; {{ $tabStyle(request('jenis') === 'umum' && !request('program')) }}">
                <i class="ri-user-star-line"></i>
                <span>Peserta Latihan</span>
                <span class="badge" style="background: {{ request('jenis') === 'umum' && !request('program') ? '#e0f2fe' : '#f1f5f9' }}; color: {{ request('jenis') === 'umum' && !request('program') ? '#0369a1' : '#64748b' }}; font-size: 0.7rem;">{{ $pesertaUmumCount }}</span>
            </a>
            @foreach($kategoriLatihanList as $kl)
                <a href="{{ route('admin.mahasiswa.index', array_filter(['program' => $kl->slug, 'status' => request('status'), 'kelas' => request('kelas'), 'q' => request('q')])) }}"
                   style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.65rem 0.85rem; font-size: 0.82rem; text-decoration: none; {{ $tabStyle(request('program') === $kl->slug) }}">
                    <i class="{{ $kl->ikon }}"></i>
                    <span>{{ $kl->nama }}</span>
                    <span class="badge" style="background: {{ request('program') === $kl->slug ? '#e0f2fe' : '#f1f5f9' }}; color: {{ request('program') === $kl->slug ? '#0369a1' : '#64748b' }}; font-size: 0.7rem;">{{ $kl->users_count }}</span>
                </a>
            @endforeach
        </div>

        <!-- Baris Filter & Tombol Tambah (satu baris rapi) -->
        <div class="card-header" style="border-bottom: 1px solid #f1f5f9; gap: 0.75rem;">
            <form action="{{ route('admin.mahasiswa.index') }}" method="GET" class="filters" style="flex: 1;">
                @if(request('jenis'))
                    <input type="hidden" name="jenis" value="{{ request('jenis') }}">
                @endif
                @if(request('program'))
                    <input type="hidden" name="program" value="{{ request('program') }}">
                @endif
                <div class="search" style="flex: 1; max-width: 300px; min-width: 190px;">
                    <i class="ri-search-line"></i>
                    <input type="text" name="q" class="form-control" placeholder="Cari nama / NIM / NIK / HP..." value="{{ request('q') }}" style="min-height: 38px; font-size: 0.85rem; width: 100%;">
                </div>

                <select name="kelas" class="form-select" onchange="this.form.submit()" style="min-width: 155px; min-height: 38px; font-size: 0.85rem;">
                    <option value="">Semua kelas</option>
                    <option value="none" {{ request('kelas') === 'none' ? 'selected' : '' }}>Belum Ada Kelas ({{ $tanpaKelasCount }})</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}" {{ request('kelas') == $k->id ? 'selected' : '' }}>
                            {{ $k->nama }} ({{ $k->mahasiswa_count }})
                        </option>
                    @endforeach
                </select>

                <select name="status" class="form-select" onchange="this.form.submit()" style="min-width: 155px; min-height: 38px; font-size: 0.85rem;">
                    <option value="">Semua status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu Validasi ({{ $pendingCount }})</option>
                    <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                </select>

                <button type="submit" class="btn btn-outline btn-sm" style="min-height: 38px;">
                    <i class="ri-filter-3-line"></i> Terapkan
                </button>
                @if(request('q') || request('kelas') || request('status'))
                    <a href="{{ route('admin.mahasiswa.index', array_filter(['jenis' => request('jenis'), 'program' => request('program')])) }}" class="btn btn-ghost btn-sm" style="min-height: 38px;" title="Reset Filter">
                        <i class="ri-refresh-line"></i>
                    </a>
                @endif
            </form>

            <button type="button" class="btn btn-primary btn-sm" style="min-height: 38px; padding: 0 1rem;" onclick="document.getElementById('modalTambahMhs').showModal()">
                <i class="ri-user-add-line"></i> Tambah Pengguna
            </button>
        </div>

        <!-- Baris Info & Aksi Massal -->
        <div style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 0.65rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.6rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <span style="font-size: 0.85rem; color: #64748b;">
                    Menampilkan <strong style="color: #0f172a;">{{ $mahasiswa->total() }}</strong> pengguna
                </span>
                @if($mahasiswa->total() > 0)
                    <button type="button" id="btnAktifkanMhsTerpilih" class="btn btn-green btn-sm" style="display: none;" onclick="bukaModalAktivasiMassal()">
                        <i class="ri-shield-check-line"></i> Aktifkan (<span id="mhsActivateCount">0</span>) Terpilih
                    </button>
                    <button type="button" id="btnHapusMhsTerpilih" class="btn btn-danger btn-sm" style="display: none;" onclick="confirmBulkDeleteMhs()">
                        <i class="ri-delete-bin-line"></i> Hapus (<span id="mhsSelectedCount">0</span>) Terpilih
                    </button>
                    <button type="button" class="btn btn-ghost btn-sm" style="color: #ef4444;" onclick="confirmDeleteAllMhs()">
                        <i class="ri-delete-bin-7-line"></i> Hapus Semua{{ request('kelas') || request('status') || request('jenis') || request('program') || request('q') ? ' (Sesuai Filter)' : '' }}
                    </button>
                @endif
            </div>

            <div style="display: flex; gap: 0.45rem; align-items: center; flex-wrap: wrap;">
                <button type="button" class="btn btn-outline btn-sm" style="color: #0369a1; border-color: #bae6fd; background: #f0f9ff;" onclick="document.getElementById('modalLoginSebagai').showModal()" title="Pilih pengguna dan masuk sebagai pengguna tersebut">
                    <i class="ri-user-shared-line"></i> Login Sebagai
                </button>
                <button type="button" class="btn btn-sm" style="background: #f59e0b; color: #1e293b; font-weight: 700; border: 0;" onclick="document.getElementById('modalResetMassal').showModal()" title="Reset password sementara per kelas dan unduh Excel satu kali">
                    <i class="ri-key-2-line"></i> Reset Password Otomatis
                </button>
                <a href="{{ route('admin.mahasiswa.export', ['kelas' => request('kelas'), 'status' => request('status'), 'jenis' => request('jenis'), 'program' => request('program'), 'q' => request('q')]) }}" class="btn btn-outline btn-sm" title="Export Excel">
                    <i class="ri-download-2-line"></i> Ekspor
                </a>
                <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modalImportMhs').showModal()" title="Import Mahasiswa dari File Excel">
                    <i class="ri-upload-2-line" style="color: #10b981;"></i> Impor
                </button>
            </div>
        </div>

        @if(session('reset_result'))
            @php $rr = session('reset_result'); @endphp
            <div id="bannerResetResult" style="background: #f0fdf4; border-bottom: 1px solid #86efac; padding: 0.9rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                <div style="font-size: 0.85rem; color: #14532d; line-height: 1.55;">
                    <div style="font-weight: 700; margin-bottom: 0.15rem;">
                        <i class="ri-key-2-fill" style="color: #16a34a;"></i> Password sementara baru untuk {{ $rr['nama'] }} (ditampilkan sekali saja)
                    </div>
                    <div>
                        Username: <code class="mono" style="background: #fff; padding: 0.1rem 0.45rem; border-radius: 5px; border: 1px solid #bbf7d0; font-weight: 700;">{{ $rr['username'] }}</code>
                        &nbsp;&bull;&nbsp;
                        Password Sementara: <code id="resetResultPwd" class="mono" style="background: #fff; padding: 0.1rem 0.45rem; border-radius: 5px; border: 1px solid #bbf7d0; font-weight: 700;">{{ $rr['password'] }}</code>
                    </div>
                </div>
                <div style="display: flex; gap: 0.45rem; align-items: center;">
                    <button type="button" class="btn btn-sm btn-green" onclick="salinInfoReset(@js($rr['nama']), @js($rr['username']), @js($rr['password']))">
                        <i class="ri-file-copy-line"></i> Salin Info Login
                    </button>
                    <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('bannerResetResult').remove()">Tutup</button>
                </div>
            </div>
        @endif

        @if($pendingCount > 0)
            <div style="background: #fffbeb; border-bottom: 1px solid #fde68a; padding: 0.7rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: #92400e;">
                    <i class="ri-user-received-2-line" style="font-size: 1.1rem; color: #d97706;"></i>
                    <span>Ada <strong>{{ $pendingCount }}</strong> akun menunggu validasi Admin. Centang beberapa akun lalu klik <strong>Aktifkan Terpilih</strong> untuk mengaktifkan sekaligus.</span>
                </div>
                <a href="{{ route('admin.mahasiswa.index', ['status' => 'pending']) }}" class="btn btn-sm" style="background: #f59e0b; color: #fff;">
                    <i class="ri-shield-check-line"></i> Lihat Menunggu Validasi
                </a>
            </div>
        @endif

        <form id="formBulkDeleteMhs" action="{{ route('admin.mahasiswa.bulk-destroy') }}" method="POST">
            @csrf
            @method('DELETE')
            <input type="hidden" name="all" id="mhsDeleteAllInput" value="0">
            <input type="hidden" name="kelas" value="{{ request('kelas') }}">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <input type="hidden" name="jenis" value="{{ request('jenis') }}">
            <input type="hidden" name="program" value="{{ request('program') }}">
            <input type="hidden" name="q" value="{{ request('q') }}">
        </form>

        <!-- Table of Users (gaya Hilal Smart: Avatar Inisial, Akun Login, Peran, Kelas, Kontak, Status, Aksi) -->
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 38px; text-align: center;">
                            <input type="checkbox" id="checkAllMhs" onclick="toggleSelectAllMhs(this)" title="Pilih Semua di Halaman Ini">
                        </th>
                        <th>PENGGUNA</th>
                        <th style="width: 235px;">AKUN LOGIN (USER &amp; PASS)</th>
                        <th style="width: 175px;">PERAN &amp; PROGRAM</th>
                        <th style="width: 130px;">KELAS</th>
                        <th style="width: 205px;">KONTAK</th>
                        <th style="width: 155px;">STATUS</th>
                        <th style="width: 215px; text-align: right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($mahasiswa as $m)
                        @php
                            $words = preg_split('/\s+/', trim($m->name)) ?: ['P'];
                            $initials = strtoupper(mb_substr($words[0] ?? 'P', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
                            $avatarBg = $m->isPesertaUmum() ? '#0284c7' : '#2f6f4f';
                        @endphp
                        <tr>
                            <td style="text-align: center;">
                                <input type="checkbox" name="ids[]" value="{{ $m->id }}" class="check-item-mhs" form="formBulkDeleteMhs" onchange="updateMhsSelection()">
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.7rem;">
                                    <div style="width: 38px; height: 38px; border-radius: 50%; background: {{ $avatarBg }}; color: #fff; font-weight: 700; font-size: 0.78rem; display: grid; place-items: center; flex-shrink: 0;">
                                        {{ $initials }}
                                    </div>
                                    <div style="min-width: 0;">
                                        <div style="font-weight: 700; color: #0f172a; line-height: 1.25;">{{ $m->name }}</div>
                                        <div class="text-xs text-muted mono">{{ $m->username }}</div>
                                        @if($m->nik && $m->nik !== $m->username)
                                            <div class="text-xs text-muted mono">NIK: {{ $m->nik }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 0.81rem; line-height: 1.55;">
                                    <div style="display: flex; align-items: center; gap: 0.35rem;">
                                        <span class="text-muted">User:</span>
                                        <strong class="mono" style="color: #0f172a;">{{ $m->username }}</strong>
                                        <button type="button" class="btn-icon" style="width: 22px; height: 22px; font-size: 0.78rem;" title="Salin Username" onclick="navigator.clipboard.writeText(@js($m->username))">
                                            <i class="ri-file-copy-line"></i>
                                        </button>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.35rem;">
                                        <span class="text-muted">Pass:</span>
                                        <span class="badge" style="font-size: 0.68rem; background: #f1f5f9; color: #475569;" title="Password tersimpan terenkripsi (bcrypt). Gunakan tombol Reset di samping untuk membuat password sementara baru.">
                                            <i class="ri-lock-password-line"></i> Terenkripsi
                                        </span>
                                        <button type="button"
                                                onclick="bukaModalResetPassword('{{ route('admin.mahasiswa.reset-password', $m) }}', @js($m->name), @js($m->username))"
                                                style="background: none; border: 0; color: #0284c7; font-size: 0.75rem; font-weight: 700; cursor: pointer; padding: 0;"
                                                title="Reset &amp; tampilkan password sementara baru satu kali">
                                            Reset
                                        </button>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                                    @if($m->isPesertaUmum())
                                        <span class="badge badge-blue" style="font-size: 0.69rem;"><i class="ri-user-star-line"></i> Peserta Latihan</span>
                                    @else
                                        <span class="badge badge-green" style="font-size: 0.69rem;"><i class="ri-graduation-cap-line"></i> Mahasiswa</span>
                                    @endif
                                    @foreach($m->kategoriLatihan as $kl)
                                        <span class="badge" style="font-size: 0.68rem; background: #fef3c7; color: #92400e;">{{ $kl->nama }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                @if($m->kelas)
                                    <span style="font-weight: 600; color: #334155;">{{ $m->kelas->nama }}</span>
                                @else
                                    <span class="badge badge-amber">Belum Ada</span>
                                @endif
                            </td>
                            <td>
                                <div style="font-size: 0.8rem; color: #334155; line-height: 1.5;">
                                    <div>{{ $m->no_hp ?: '-' }}</div>
                                    <div class="text-xs text-muted" style="word-break: break-all;">{{ $m->email ?: '-' }}</div>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 0.25rem; align-items: flex-start;">
                                    @if($m->is_active)
                                        <span class="badge badge-green"><span class="dot"></span> Aktif</span>
                                    @else
                                        <span class="badge badge-amber"><i class="ri-time-line"></i> Menunggu Validasi</span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align: right;">
                                <div class="actions">
                                    <button type="button"
                                            class="btn-icon"
                                            style="color: {{ $m->is_active ? '#475569' : '#d97706' }};"
                                            onclick="bukaModalAktivasi('{{ route('admin.mahasiswa.aktivasi', $m) }}', '{{ route('admin.mahasiswa.kirim-aktivasi', $m) }}', @js($m->name), @js($m->username), @js($m->email ?? '-'), @js($m->no_hp ?? '-'), @js($m->kelas?->nama ?? ''), {{ $m->is_active ? 'true' : 'false' }}, {{ $m->email ? ($m->email_verified_at ? 'true' : 'false') : 'true' }}, @js($m->jenis_peserta ?? 'mahasiswa'), @js($m->kategoriLatihan->pluck('id')->all()))"
                                            title="Validasi Aktivasi &amp; Alokasi Kelas">
                                        <i class="ri-shield-check-line"></i>
                                    </button>
                                    <button type="button"
                                            class="btn-icon"
                                            style="color: #0284c7;"
                                            onclick="loginSebagai('{{ route('admin.mahasiswa.impersonate', $m) }}', @js($m->name), @js($m->username))"
                                            title="Login Sebagai {{ $m->name }}">
                                        <i class="ri-user-shared-line"></i>
                                    </button>
                                    <a href="{{ route('admin.mahasiswa.edit', $m) }}" class="btn-icon" title="Edit Pengguna">
                                        <i class="ri-edit-line" style="color: #ea580c;"></i>
                                    </a>
                                    <button type="button"
                                            class="btn-icon"
                                            style="color: #b45309;"
                                            onclick="bukaModalResetPassword('{{ route('admin.mahasiswa.reset-password', $m) }}', @js($m->name), @js($m->username))"
                                            title="Reset Password Cepat {{ $m->name }}">
                                        <i class="ri-key-2-line"></i>
                                    </button>
                                    <a href="{{ route('admin.log.index', ['q' => $m->username]) }}" class="btn-icon" title="Lihat Log Aktivitas {{ $m->name }}">
                                        <i class="ri-history-line" style="color: #475569;"></i>
                                    </a>
                                    <form action="{{ route('admin.mahasiswa.destroy', $m) }}" method="POST" onsubmit="return confirm('Hapus pengguna {{ $m->name }} ({{ $m->username }})?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-icon danger" title="Hapus Pengguna">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                                <td colspan="8" class="empty">
                                    <i class="ri-team-line" style="font-size: 2.5rem; color: #cbd5e1; display: block; margin-bottom: 0.5rem;"></i>
                                    Tidak ada data pengguna ditemukan. Silakan tambahkan manual atau import Excel.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        <form id="formImpersonateMhs" method="POST" style="display: none;">
            @csrf
        </form>
        <form id="formKirimAktivasiMhs" method="POST" style="display: none;">
            @csrf
        </form>

        @if($mahasiswa->hasPages())
            <div class="pager">
                <div class="info">
                    Menampilkan {{ $mahasiswa->firstItem() }} - {{ $mahasiswa->lastItem() }} dari {{ $mahasiswa->total() }} pengguna
                </div>
                {{ $mahasiswa->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Reset Password Cepat (1 Pengguna) -->
    <dialog class="modal" id="modalResetPasswordMhs">
        <div class="modal-header">
            <h3><i class="ri-key-2-line" style="color: #b45309;"></i> Reset Password Cepat</h3>
            <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <form id="formResetPasswordMhs" method="POST">
            @csrf
            <div class="modal-body">
                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 0.8rem 1rem; margin-bottom: 1rem; font-size: 0.84rem; color: #92400e;">
                    Password baru hanya ditampilkan <strong>satu kali</strong> setelah Anda simpan, sehingga aman dan bisa langsung disalin untuk peserta.
                </div>
                <div style="font-size: 0.86rem; margin-bottom: 0.85rem;">
                    Pengguna: <strong id="rpNama"></strong> (<span id="rpUsername" class="mono"></span>)
                </div>
                <div class="form-group mb-0">
                    <label for="rpPasswordBaru" class="form-label">Password Sementara Baru (Opsional)</label>
                    <input type="text" name="password_baru" id="rpPasswordBaru" class="form-control mono" minlength="6" maxlength="100" placeholder="Kosongkan untuk generate acak 10 karakter">
                    <div class="form-hint">Sarankan peserta mengganti password setelah login lewat menu Profil Saya.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="ri-key-2-line"></i> Reset &amp; Tampilkan Password</button>
            </div>
        </form>
    </dialog>

    <!-- Modal Reset Password Massal per Kelas -->
    <dialog class="modal" id="modalResetMassal">
        <div class="modal-header">
            <h3><i class="ri-key-2-fill" style="color: #b45309;"></i> Reset Password Massal per Kelas</h3>
            <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <form action="{{ route('admin.mahasiswa.reset-password-massal') }}" method="POST" onsubmit="return confirm('Yakin ingin mereset password semua mahasiswa pada pilihan ini? File Excel berisi password sementara baru akan langsung diunduh.')">
            @csrf
            <div class="modal-body">
                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 0.8rem 1rem; margin-bottom: 1rem; font-size: 0.83rem; color: #92400e; line-height: 1.55;">
                    Akun <strong>Admin tidak akan direset</strong>. Setelah proses selesai, file Excel berisi username dan password sementara baru akan langsung terunduh satu kali.
                </div>

                <div class="form-group">
                    <label for="rmKelas" class="form-label">Target Kelas / Kelompok</label>
                    <select name="kelas" id="rmKelas" class="form-select">
                        <option value="">-- Semua Pengguna (Mahasiswa &amp; Peserta Latihan) --</option>
                        <option value="none">Belum Ada Kelas ({{ $tanpaKelasCount }})</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" {{ request('kelas') == $k->id ? 'selected' : '' }}>
                                Kelas {{ $k->nama }} ({{ $k->mahasiswa_count }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Mode Password Sementara</label>
                    <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                        <label class="check" style="padding: 0.55rem 0.75rem; border: 1px solid #bbf7d0; background: #f0fdf4; border-radius: 8px;">
                            <input type="radio" name="mode" value="acak" checked onchange="toggleModeResetMassal(this.value)">
                            <span><strong>Acak unik tiap peserta</strong> (Disarankan, lebih aman)</span>
                        </label>
                        <label class="check" style="padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; background: #fff; border-radius: 8px;">
                            <input type="radio" name="mode" value="seragam" onchange="toggleModeResetMassal(this.value)">
                            <span><strong>Satu password sementara yang sama</strong></span>
                        </label>
                    </div>
                </div>

                <div class="form-group mb-0" id="rmSeragamWrap" style="display: none;">
                    <label for="rmPasswordSeragam" class="form-label">Password Sementara Seragam <span class="req">*</span></label>
                    <input type="text" name="password_seragam" id="rmPasswordSeragam" class="form-control mono" minlength="6" maxlength="100" placeholder="Minimal 6 karakter, mis. Ujian2027!">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="ri-file-excel-2-line"></i> Reset &amp; Unduh Excel</button>
            </div>
        </form>
    </dialog>

    <!-- Modal Login Sebagai Pengguna -->
    <dialog class="modal modal-lg" id="modalLoginSebagai">
        <div class="modal-header">
            <h3><i class="ri-user-shared-line" style="color: #0284c7;"></i> Login Sebagai Pengguna</h3>
            <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <div class="modal-body">
            <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 0.9rem;">
                Pilih mahasiswa yang terdaftar untuk masuk langsung ke akunnya. Anda dapat kembali ke akun Admin kapan saja lewat tombol <strong>Kembali ke Admin</strong> di bagian atas halaman.
            </p>

            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.85rem;">
                <select id="impFilterKelas" class="form-select" style="width: 190px; min-height: 36px; font-size: 0.84rem;" onchange="filterLoginSebagai()">
                    <option value="">-- Semua Kelas --</option>
                    <option value="none">Belum Ada Kelas</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}">Kelas {{ $k->nama }}</option>
                    @endforeach
                </select>
                <div style="position: relative; flex: 1; min-width: 210px;">
                    <input type="text" id="impSearchInput" class="form-control" placeholder="Cari NIM, NIK, atau nama pengguna..." oninput="filterLoginSebagai()" style="min-height: 36px; padding-left: 2rem; font-size: 0.84rem;">
                    <i class="ri-search-line" style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); color: #94a3b8;"></i>
                </div>
            </div>

            <div id="impUserList" style="max-height: 360px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff;">
                @forelse($allMahasiswa as $u)
                    <div class="imp-user-row"
                         data-kelas-id="{{ $u->kelas_id ?? 'none' }}"
                         data-search="{{ strtolower($u->username . ' ' . ($u->nik ?? '') . ' ' . $u->name . ' ' . ($u->kelas?->nama ?? '')) }}"
                         style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.65rem 0.9rem; border-bottom: 1px solid #f1f5f9;">
                        <div style="min-width: 0; flex: 1;">
                            <div style="font-weight: 600; color: #1e293b; font-size: 0.88rem;">{{ $u->name }}</div>
                            <div class="text-xs text-muted" style="display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; margin-top: 2px;">
                                <span class="mono" style="color: #275e43; font-weight: 600;">{{ $u->username }}</span>
                                @if($u->kelas)
                                    <span class="badge" style="background: #f1f5f9; color: #334155;">{{ $u->kelas->nama }}</span>
                                @else
                                    <span class="badge badge-amber">Belum Dialokasikan</span>
                                @endif
                                @if(!$u->is_active)
                                    <span class="badge badge-red">Belum Aktif</span>
                                @endif
                            </div>
                        </div>
                        <button type="button"
                                class="btn btn-sm btn-primary"
                                onclick="loginSebagai('{{ route('admin.mahasiswa.impersonate', $u) }}', @js($u->name), @js($u->username))">
                            <i class="ri-login-box-line"></i> Login
                        </button>
                    </div>
                @empty
                    <div class="text-xs text-muted" style="text-align: center; padding: 1.5rem;">
                        Belum ada pengguna mahasiswa terdaftar.
                    </div>
                @endforelse
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Tutup</button>
        </div>
    </dialog>

    <!-- Modal Validasi & Aktivasi Banyak Akun Sekaligus -->
    <dialog class="modal" id="modalAktivasiMassal">
        <div class="modal-header">
            <h3><i class="ri-shield-check-line" style="color: #15803d;"></i> Verifikasi &amp; Aktifkan Banyak Akun</h3>
            <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <form id="formAktivasiMassal" action="{{ route('admin.mahasiswa.aktivasi-massal') }}" method="POST">
            @csrf
            <div id="hiddenAktivasiMassalIds"></div>
            <div class="modal-body">
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 0.8rem 1rem; margin-bottom: 1rem; font-size: 0.86rem; color: #14532d;">
                    <strong id="aktMassalCount">0</strong> akun terpilih akan langsung <strong>diverifikasi &amp; diaktifkan</strong> tanpa perlu konfirmasi email.
                </div>

                <div class="form-group">
                    <label for="aktMassalKelas" class="form-label">Alokasikan ke Kelas / Kelompok (Opsional)</label>
                    <input type="text" name="kelas" id="aktMassalKelas" class="form-control" list="listKelasOptions" placeholder="Kosongkan agar kelas masing-masing tidak berubah...">
                    <div class="form-hint">Isi jika ingin sekaligus memasukkan semua akun terpilih ke satu kelas yang sama.</div>
                </div>

                <div class="form-group">
                    <label for="aktMassalJenis" class="form-label">Ubah Jenis Pengguna (Opsional)</label>
                    <select name="jenis_peserta" id="aktMassalJenis" class="form-select">
                        <option value="">-- Biarkan seperti semula --</option>
                        <option value="mahasiswa">Mahasiswa Kampus</option>
                        <option value="umum">Peserta Latihan / Lainnya</option>
                    </select>
                </div>

                <div class="form-group mb-0">
                    <label class="check" style="margin-bottom: 0.45rem;">
                        <input type="checkbox" name="update_kategori" value="1" id="aktMassalUpdateKat" onchange="document.getElementById('aktMassalKatWrap').style.display = this.checked ? 'flex' : 'none'">
                        <span style="font-size: 0.84rem; font-weight: 600;">Sekalian atur program latihan untuk semua akun terpilih</span>
                    </label>
                    <div id="aktMassalKatWrap" style="display: none; flex-wrap: wrap; gap: 0.45rem;">
                        @foreach($kategoriLatihanList as $kl)
                            <label class="check" style="padding: 0.35rem 0.65rem; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; font-size: 0.82rem;">
                                <input type="checkbox" name="kategori_ids[]" value="{{ $kl->id }}">
                                <span>{{ $kl->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-green"><i class="ri-check-double-line"></i> Aktifkan Sekarang</button>
            </div>
        </form>
    </dialog>

    <!-- Modal Validasi Aktivasi & Alokasi Kelas -->
    <dialog class="modal" id="modalAktivasiMhs">
        <div class="modal-header">
            <h3><i class="ri-shield-check-line" style="color: #0284c7;"></i> Validasi Aktivasi &amp; Alokasi Kelas</h3>
            <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <form id="formAktivasiMhs" method="POST">
            @csrf
            @method('PATCH')
            <div class="modal-body">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem; margin-bottom: 1rem; font-size: 0.84rem; line-height: 1.65;">
                    <div><strong>Nama:</strong> <span id="aktNama"></span></div>
                    <div><strong>NIM / NIK:</strong> <span id="aktUsername" class="mono"></span></div>
                    <div><strong>No. HP:</strong> <span id="aktNoHp"></span></div>
                    <div><strong>Email:</strong> <span id="aktEmail"></span> <span id="aktEmailBadge"></span></div>
                </div>

                <div class="form-group">
                    <label for="aktKelas" class="form-label">Alokasikan ke Kelas / Kelompok</label>
                    <input type="text" name="kelas" id="aktKelas" class="form-control" list="listKelasOptions" placeholder="Kosongkan jika belum dialokasikan atau ketik nama kelas...">
                    <div class="form-hint">Ketik nama kelas yang sudah ada atau nama baru untuk otomatis dibuat (mis. CAT-ASN-1, KPU-1).</div>
                </div>

                <div class="form-group">
                    <label for="aktJenisPeserta" class="form-label">Jenis Pengguna</label>
                    <select name="jenis_peserta" id="aktJenisPeserta" class="form-select">
                        <option value="mahasiswa">Mahasiswa Kampus (Ujian Kuliah + Latihan Lainnya)</option>
                        <option value="umum">Peserta Latihan (Hanya Program Dipilih di Bawah)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Program Latihan yang Diakses</label>
                    <input type="hidden" name="kategori_ids_submitted" value="1">
                    <div style="display: flex; flex-wrap: wrap; gap: 0.45rem;">
                        @foreach($kategoriLatihanList as $kl)
                            <label class="check" style="padding: 0.35rem 0.65rem; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; font-size: 0.82rem;">
                                <input type="checkbox" name="kategori_ids[]" value="{{ $kl->id }}" class="akt-kategori-cb">
                                <span>{{ $kl->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="form-group" id="aktForceVerifyWrap" style="display: none;"></div>

                <div class="form-group mb-0">
                    <label class="form-label">Status Akun</label>
                    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                        <label class="check" style="padding: 0.5rem 0.85rem; border: 1px solid #bbf7d0; background: #f0fdf4; border-radius: 8px; flex: 1;">
                            <input type="radio" name="is_active" value="1" id="aktStatusAktif">
                            <span style="font-weight: 600; color: #166534;">Aktifkan Akun</span>
                        </label>
                        <label class="check" style="padding: 0.5rem 0.85rem; border: 1px solid #fecaca; background: #fef2f2; border-radius: 8px; flex: 1;">
                            <input type="radio" name="is_active" value="0" id="aktStatusNonaktif">
                            <span style="font-weight: 600; color: #991b1b;">Nonaktifkan</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="ri-check-line"></i> Simpan Validasi</button>
            </div>
        </form>
    </dialog>

    <!-- Modal Tambah Mahasiswa Manual -->
    <dialog class="modal" id="modalTambahMhs">
        <div class="modal-header">
            <h3><i class="ri-user-add-line" style="color: #4f46e5;"></i> Tambah Mahasiswa</h3>
            <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <form action="{{ route('admin.mahasiswa.store') }}" method="POST">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label for="mhs_username" class="form-label">NIM (Sebagai Username) <span class="req">*</span></label>
                    <input type="text" name="username" id="mhs_username" class="form-control" placeholder="Contoh: 2530801036" required>
                    <div class="form-hint">NIM digunakan oleh mahasiswa untuk masuk ke sistem ujian.</div>
                </div>

                <div class="form-group">
                    <label for="mhs_name" class="form-label">Nama Lengkap Mahasiswa <span class="req">*</span></label>
                    <input type="text" name="name" id="mhs_name" class="form-control" placeholder="Contoh: Ananda Rizqi Kurniawan" required>
                </div>

                <div class="form-group">
                    <label for="mhs_password" class="form-label">Kata Sandi Default <span class="req">*</span></label>
                    <input type="text" name="password" id="mhs_password" class="form-control" value="123456" required>
                </div>

                <div class="form-group mb-0">
                    <label for="mhs_kelas" class="form-label">Kelas / Semester <span class="req">*</span></label>
                    <input type="text" name="kelas" id="mhs_kelas" class="form-control" list="listKelasOptions" placeholder="Contoh: 2B atau Semester PBA-3ABC" required>
                    <datalist id="listKelasOptions">
                        @foreach($kelasList as $k)
                            <option value="{{ $k->nama }}">
                        @endforeach
                    </datalist>
                    <div class="form-hint">Ketikkan nama kelas. Jika belum ada di sistem, kelas akan otomatis dibuat.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Mahasiswa</button>
            </div>
        </form>
    </dialog>

    <!-- Modal Import Mahasiswa Excel (Sesuai Referensi media_1791971023280.png) -->
    <dialog class="modal modal-lg" id="modalImportMhs">
        <div class="modal-header">
            <h3><i class="ri-file-excel-fill" style="color: #10b981;"></i> Import Data Mahasiswa dari Excel</h3>
            <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <form action="{{ route('admin.mahasiswa.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body">
                <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1.25rem;">
                    Upload file Excel berisi daftar mahasiswa. Akun mahasiswa dan kelas akan otomatis dibuat jika belum terdaftar.
                </p>

                <!-- Format File Excel yang Diperlukan (Sesuai Referensi) -->
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 1rem; margin-bottom: 1.25rem;">
                    <div style="font-weight: 600; font-size: 0.82rem; color: #166534; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.35rem;">
                        <i class="ri-lightbulb-line"></i> Format Kolom Excel yang Diperlukan:
                    </div>
                    <div class="code-tags">
                        <code>nim</code>
                        <code>nama</code>
                        <code>password</code>
                        <code>kelas</code>
                    </div>
                </div>

                <!-- Drag & Drop Upload Zone -->
                <div class="dropzone" id="dropzoneMhs" onclick="document.getElementById('fileMhs').click()">
                    <i class="ri-folder-upload-fill" style="color: #f59e0b; font-size: 3rem;"></i>
                    <div style="font-weight: 700; color: #1e293b; margin-top: 0.5rem; font-size: 1.05rem;">
                        Drag & Drop atau Klik untuk Upload
                    </div>
                    <div class="text-xs text-muted" style="margin-top: 0.25rem;">Format didukung: .xlsx atau .xls (Maks 5MB)</div>
                    <div class="fname" id="fileMhsName"></div>
                    <input type="file" name="file" id="fileMhs" accept=".xlsx,.xls,.csv" required onchange="displayFilename(this, 'fileMhsName')">
                </div>

                <!-- Download Template Button -->
                <div style="margin-top: 1.25rem; display: flex; gap: 0.75rem; justify-content: center;">
                    <a href="{{ route('admin.mahasiswa.template') }}" class="btn btn-outline btn-sm">
                        <i class="ri-download-cloud-2-line"></i> Download Template Excel
                    </a>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="ri-upload-2-line"></i> Upload & Import
                </button>
            </div>
        </form>
    </dialog>

    <script>
        function bukaModalResetPassword(url, nama, username) {
            document.getElementById('formResetPasswordMhs').action = url;
            document.getElementById('rpNama').textContent = nama;
            document.getElementById('rpUsername').textContent = username;
            document.getElementById('rpPasswordBaru').value = '';
            document.getElementById('modalResetPasswordMhs').showModal();
        }

        function salinInfoReset(nama, username, password) {
            const teks = `Info Login LMS Kids\nNama: ${nama}\nUsername: ${username}\nPassword Sementara: ${password}\n\nSegera ganti password setelah login melalui menu Profil Saya.`;
            navigator.clipboard.writeText(teks).then(() => {
                alert('Info login berhasil disalin. Silakan paste ke WhatsApp atau pesan peserta.');
            }).catch(() => {
                prompt('Salin info login berikut:', teks);
            });
        }

        function toggleModeResetMassal(mode) {
            const wrap = document.getElementById('rmSeragamWrap');
            const input = document.getElementById('rmPasswordSeragam');
            const show = mode === 'seragam';
            wrap.style.display = show ? 'block' : 'none';
            input.required = show;
        }

        function loginSebagai(url, nama, username) {
            if (confirm(`Login sebagai ${nama} (${username})?\n\nAnda akan masuk ke tampilan mahasiswa dan bisa kembali ke akun Admin kapan saja.`)) {
                const form = document.getElementById('formImpersonateMhs');
                form.action = url;
                form.submit();
            }
        }

        function filterLoginSebagai() {
            const kelasVal = document.getElementById('impFilterKelas').value;
            const q = document.getElementById('impSearchInput').value.toLowerCase().trim();

            document.querySelectorAll('#impUserList .imp-user-row').forEach(row => {
                const matchKelas = !kelasVal || row.getAttribute('data-kelas-id') === kelasVal;
                const matchSearch = !q || row.getAttribute('data-search').includes(q);
                row.style.display = (matchKelas && matchSearch) ? 'flex' : 'none';
            });
        }

        function kirimUlangAktivasi(url, email) {
            if (!url) return;
            if (confirm(`Kirim ulang email konfirmasi aktivasi ke ${email}?`)) {
                const form = document.getElementById('formKirimAktivasiMhs');
                form.action = url;
                form.submit();
            }
        }

        function bukaModalAktivasi(url, resendUrl, nama, username, email, noHp, kelasNama, isActive, emailVerified, jenisPeserta, kategoriIds) {
            document.getElementById('formAktivasiMhs').action = url;
            document.getElementById('aktNama').textContent = nama;
            document.getElementById('aktUsername').textContent = username;
            document.getElementById('aktEmail').textContent = email;
            document.getElementById('aktNoHp').textContent = noHp;
            document.getElementById('aktKelas').value = kelasNama || '';
            document.getElementById('aktJenisPeserta').value = jenisPeserta || 'mahasiswa';
            const ids = Array.isArray(kategoriIds) ? kategoriIds.map(Number) : [];
            document.querySelectorAll('.akt-kategori-cb').forEach(cb => {
                cb.checked = ids.includes(Number(cb.value));
            });

            const badge = document.getElementById('aktEmailBadge');
            if (badge) {
                badge.innerHTML = '';
            }

            document.getElementById('aktStatusAktif').checked = true;

            document.getElementById('modalAktivasiMhs').showModal();
        }

        function bukaModalAktivasiMassal() {
            const checked = Array.from(document.querySelectorAll('.check-item-mhs:checked'));
            if (checked.length === 0) return;
            const box = document.getElementById('hiddenAktivasiMassalIds');
            box.innerHTML = '';
            checked.forEach(cb => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'ids[]';
                inp.value = cb.value;
                box.appendChild(inp);
            });
            document.getElementById('aktMassalCount').textContent = checked.length;
            document.getElementById('aktMassalKelas').value = '';
            document.getElementById('aktMassalJenis').value = '';
            document.getElementById('aktMassalUpdateKat').checked = false;
            document.getElementById('aktMassalKatWrap').style.display = 'none';
            document.getElementById('modalAktivasiMassal').showModal();
        }

        function displayFilename(input, targetId) {
            if (input.files && input.files[0]) {
                document.getElementById(targetId).textContent = '📄 ' + input.files[0].name;
            }
        }

        function toggleSelectAllMhs(master) {
            const items = document.querySelectorAll('.check-item-mhs');
            items.forEach(cb => cb.checked = master.checked);
            updateMhsSelection();
        }

        function updateMhsSelection() {
            const checked = document.querySelectorAll('.check-item-mhs:checked');
            const total = document.querySelectorAll('.check-item-mhs');
            const master = document.getElementById('checkAllMhs');
            const btn = document.getElementById('btnHapusMhsTerpilih');
            const btnAkt = document.getElementById('btnAktifkanMhsTerpilih');
            const countSpan = document.getElementById('mhsSelectedCount');
            const aktCountSpan = document.getElementById('mhsActivateCount');

            if (master && total.length > 0) {
                master.checked = checked.length === total.length;
            }

            if (countSpan) countSpan.textContent = checked.length;
            if (aktCountSpan) aktCountSpan.textContent = checked.length;

            if (btn) {
                btn.style.display = checked.length > 0 ? 'inline-flex' : 'none';
            }
            if (btnAkt) {
                btnAkt.style.display = checked.length > 0 ? 'inline-flex' : 'none';
            }
        }

        function confirmBulkDeleteMhs() {
            const checked = document.querySelectorAll('.check-item-mhs:checked');
            if (checked.length === 0) return;
            if (confirm(`Yakin ingin menghapus ${checked.length} mahasiswa terpilih? Tindakan ini tidak dapat dibatalkan.`)) {
                document.getElementById('mhsDeleteAllInput').value = '0';
                document.getElementById('formBulkDeleteMhs').submit();
            }
        }

        function confirmDeleteAllMhs() {
            const filterInfo = "{{ request('kelas') || request('status') || request('jenis') || request('program') || request('q') ? 'sesuai filter saat ini' : 'seluruhnya di sistem' }}";
            if (confirm(`PERINGATAN: Yakin ingin menghapus SEMUA data pengguna ${filterInfo}?\n\nCatatan: Akun Admin TIDAK akan dihapus.`)) {
                document.getElementById('mhsDeleteAllInput').value = '1';
                document.getElementById('formBulkDeleteMhs').submit();
            }
        }
    </script>
@endsection
