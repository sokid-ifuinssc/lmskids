@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('page-title')
    <i class="ri-history-line" style="vertical-align: middle; margin-right: 0.35rem; color: #0284c7;"></i> Log Aktivitas
@endsection
@section('page-subtitle', 'Pantau siapa yang mengakses sistem, dari mana, perangkat, dan IP')

@section('content')
    <!-- Ringkasan Hari Ini -->
    <div class="grid grid-4" style="margin-bottom: 1.25rem;">
        <div class="stat">
            <div class="stat-icon" style="background: #eef5fb; color: #0284c7;"><i class="ri-pulse-line"></i></div>
            <div>
                <div class="stat-value">{{ $stats['hari_ini'] }}</div>
                <div class="stat-label">Akses Hari Ini</div>
            </div>
        </div>
        <div class="stat">
            <div class="stat-icon" style="background: #ecfdf5; color: #059669;"><i class="ri-user-follow-line"></i></div>
            <div>
                <div class="stat-value">{{ $stats['user_unik'] }}</div>
                <div class="stat-label">Pengguna Aktif Hari Ini</div>
            </div>
        </div>
        <div class="stat">
            <div class="stat-icon" style="background: #f5f3ff; color: #7c3aed;"><i class="ri-global-line"></i></div>
            <div>
                <div class="stat-value">{{ $stats['ip_unik'] }}</div>
                <div class="stat-label">IP Unik Hari Ini</div>
            </div>
        </div>
        <div class="stat">
            <div class="stat-icon" style="background: #fef2f2; color: #dc2626;"><i class="ri-shield-keyhole-line"></i></div>
            <div>
                <div class="stat-value">{{ $stats['gagal_login'] }}</div>
                <div class="stat-label">Gagal Login Hari Ini</div>
            </div>
        </div>
    </div>

    <div class="card card-accent">
        <div class="card-header">
            <form action="{{ route('admin.log.index') }}" method="GET" class="filters" style="flex: 1;">
                <select name="role" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Semua Jenis --</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="mahasiswa" {{ request('role') === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                    <option value="umum" {{ request('role') === 'umum' ? 'selected' : '' }}>Peserta Latihan</option>
                    <option value="guest" {{ request('role') === 'guest' ? 'selected' : '' }}>Tamu / Gagal Login</option>
                </select>

                <select name="aktivitas" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Semua Aktivitas --</option>
                    @foreach($aktivitasList as $akt)
                        <option value="{{ $akt }}" {{ request('aktivitas') === $akt ? 'selected' : '' }}>{{ $akt }}</option>
                    @endforeach
                </select>

                <input type="date" name="tanggal" class="form-control" value="{{ request('tanggal') }}" onchange="this.form.submit()">

                <div class="search">
                    <i class="ri-search-line"></i>
                    <input type="text" name="q" class="form-control" placeholder="Cari nama, NIM/No. HP, IP, URL, browser..." value="{{ request('q') }}" style="min-width: 220px;">
                </div>

                <button type="submit" class="btn btn-sm btn-outline">Filter</button>
                <a href="{{ route('admin.log.index') }}" class="btn btn-sm btn-ghost">Reset</a>
            </form>

            <div style="display: flex; gap: 0.45rem; flex-wrap: wrap;">
                <form action="{{ route('admin.log.clear') }}" method="POST" onsubmit="return confirm('Hapus log aktivitas yang lebih lama dari 30 hari?')">
                    @csrf @method('DELETE')
                    <input type="hidden" name="scope" value="old">
                    <button type="submit" class="btn btn-sm btn-outline">
                        <i class="ri-broom-line"></i> Bersihkan &gt;30 Hari
                    </button>
                </form>
                <form action="{{ route('admin.log.clear') }}" method="POST" onsubmit="return confirm('PERINGATAN: Hapus seluruh log aktivitas?')">
                    @csrf @method('DELETE')
                    <input type="hidden" name="scope" value="all">
                    <button type="submit" class="btn btn-sm btn-outline" style="color: #dc2626; border-color: #fecaca;">
                        <i class="ri-delete-bin-line"></i> Hapus Semua
                    </button>
                </form>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 145px;">WAKTU</th>
                        <th style="width: 210px;">PENGGUNA</th>
                        <th style="width: 170px;">AKTIVITAS</th>
                        <th>HALAMAN &amp; ASAL AKSES</th>
                        <th style="width: 185px;">PERANGKAT &amp; BROWSER</th>
                        <th style="width: 135px;">IP ADDRESS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $badgeRole = match($log->role) {
                                'admin' => 'badge-red',
                                'umum' => 'badge-blue',
                                'mahasiswa' => 'badge-green',
                                default => '',
                            };
                            $labelRole = match($log->role) {
                                'admin' => 'Admin',
                                'umum' => 'Peserta Latihan',
                                'mahasiswa' => 'Mahasiswa',
                                default => 'Tamu',
                            };
                            $ikonPerangkat = match($log->perangkat) {
                                'HP' => 'ri-smartphone-line',
                                'Tablet' => 'ri-tablet-line',
                                'Bot / Tool' => 'ri-robot-line',
                                default => 'ri-computer-line',
                            };
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight: 600; font-size: 0.82rem; color: #1e293b;">
                                    {{ $log->created_at->format('d/m/Y') }}
                                </div>
                                <div class="text-xs text-muted mono">
                                    {{ $log->created_at->format('H:i:s') }} WIB
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #1e293b;">
                                    {{ $log->nama ?: ($log->username ?: 'Tamu') }}
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 2px;">
                                    @if($log->username)
                                        <span class="mono text-xs" style="color: #275e43;">{{ $log->username }}</span>
                                    @endif
                                    <span class="badge {{ $badgeRole }}" style="font-size: 0.68rem;">{{ $labelRole }}</span>
                                </div>
                            </td>
                            <td>
                                @if(str_contains($log->aktivitas, 'Gagal'))
                                    <span class="badge badge-red">{{ $log->aktivitas }}</span>
                                @elseif(in_array($log->aktivitas, ['Login', 'Verifikasi Email'], true))
                                    <span class="badge badge-green">{{ $log->aktivitas }}</span>
                                @elseif(str_contains($log->aktivitas, 'Ujian'))
                                    <span class="badge badge-amber">{{ $log->aktivitas }}</span>
                                @elseif(str_contains($log->aktivitas, 'Reset') || str_contains($log->aktivitas, 'Login Sebagai'))
                                    <span class="badge badge-blue">{{ $log->aktivitas }}</span>
                                @else
                                    <span class="badge">{{ $log->aktivitas }}</span>
                                @endif
                                @if($log->method)
                                    <span class="text-xs text-muted mono" style="margin-left: 0.25rem;">{{ $log->method }}</span>
                                @endif
                            </td>
                            <td style="max-width: 340px;">
                                <div class="text-xs mono" style="color: #0f172a; word-break: break-all;">
                                    {{ $log->url ?: '-' }}
                                </div>
                                @if($log->referer)
                                    <div class="text-xs text-muted" style="word-break: break-all; margin-top: 2px;">
                                        <i class="ri-arrow-right-circle-line"></i> Dari: {{ $log->referer }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight: 600; font-size: 0.82rem; color: #1e293b; display: flex; align-items: center; gap: 0.35rem;">
                                    <i class="{{ $ikonPerangkat }}" style="color: #0284c7;"></i>
                                    <span>{{ $log->perangkat ?: '-' }} &bull; {{ $log->platform ?: '-' }}</span>
                                </div>
                                <div class="text-xs text-muted" title="{{ $log->user_agent }}">
                                    Browser: {{ $log->browser ?: '-' }}
                                </div>
                            </td>
                            <td>
                                @if($log->ip_address)
                                    <a href="{{ route('admin.log.index', array_filter(['ip' => $log->ip_address, 'role' => request('role'), 'tanggal' => request('tanggal')])) }}"
                                       class="mono" style="color: #334155; font-weight: 700; font-size: 0.84rem;" title="Filter log dari IP ini">
                                        {{ $log->ip_address }}
                                    </a>
                                @else
                                    <span class="mono" style="color: #94a3b8; font-size: 0.84rem;">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty">
                                <i class="ri-history-line" style="font-size: 2.5rem; color: #cbd5e1; display: block; margin-bottom: 0.5rem;"></i>
                                Belum ada log aktivitas yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="pager">
                <div class="info">
                    Menampilkan {{ $logs->firstItem() }} - {{ $logs->lastItem() }} dari {{ $logs->total() }} log aktivitas
                </div>
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
