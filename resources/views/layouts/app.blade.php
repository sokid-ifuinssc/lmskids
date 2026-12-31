<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LMS Kids') — LMS Kids</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('styles')
</head>
<body>
    <div class="app">
        <!-- Sidebar Navigation -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <img class="brand-img" src="{{ asset('images/logo.png') }}" alt="LMS Kids by SOKID">
                <div class="brand-sub">{{ auth()->user()->isAdmin() ? 'Dashboard Dosen' : 'Portal Peserta' }}</div>
            </div>

            <!-- User Profile Card -->
            <div class="sidebar-user">
                <div class="avatar">
                    <i class="ri-user-smile-line"></i>
                </div>
                <div style="min-width: 0;">
                    <div class="name">{{ auth()->user()->name }}</div>
                    <div class="meta">{{ auth()->user()->isAdmin() ? 'NIP: ' : 'NIM/No. Peserta: ' }}{{ auth()->user()->username }}</div>
                    @if(auth()->user()->isMahasiswa() && auth()->user()->kelas)
                        <div class="meta" style="color: #6ee7b7; font-weight: 500;">Kelas: {{ auth()->user()->kelas->nama }}</div>
                    @endif
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="nav">
                @if(auth()->user()->isAdmin())
                    <div class="nav-label">Menu Dosen</div>
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <i class="ri-dashboard-line"></i>
                        <span>Dashboard</span>
                    </a>
                    @php
                        $ujianAktif = request()->route('ujian');
                        $katAktif = $ujianAktif instanceof \App\Models\Ujian
                            ? $ujianAktif->kategori
                            : \App\Support\JenisTes::dari(request('kategori'));
                    @endphp
                    <a href="{{ route('admin.ujian.index') }}" class="{{ request()->routeIs('admin.ujian.*') && $katAktif === 'kuliah' ? 'active' : '' }}">
                        <i class="ri-file-list-3-line"></i>
                        <span>Ujian Mata Kuliah</span>
                    </a>
                    @foreach(\App\Support\JenisTes::semuaKategoriLatihan()->where('is_active', true) as $katMenu)
                        <a href="{{ route('admin.ujian.index', ['kategori' => $katMenu->slug]) }}" class="{{ request()->routeIs('admin.ujian.*') && $katAktif === $katMenu->slug ? 'active' : '' }}">
                            <i class="{{ $katMenu->ikon }}"></i>
                            <span>{{ $katMenu->nama }}</span>
                        </a>
                    @endforeach
                    <a href="{{ route('admin.monitoring.index') }}" class="{{ request()->routeIs('admin.monitoring.*') ? 'active' : '' }}">
                        <i class="ri-radar-line"></i>
                        <span>Monitoring Ujian</span>
                    </a>
                    <a href="{{ route('admin.soal.index') }}" class="{{ request()->routeIs('admin.soal.*') ? 'active' : '' }}">
                        <i class="ri-questionnaire-line"></i>
                        <span>Kelola Soal</span>
                    </a>
                    @php
                        $pendingUsersCount = \App\Models\User::mahasiswa()->where('is_active', false)->count();
                        $tanpaKelasNavCount = \App\Models\User::mahasiswa()->whereNull('kelas_id')->count();
                    @endphp
                    <a href="{{ route('admin.mahasiswa.index') }}" class="{{ request()->routeIs('admin.mahasiswa.*') ? 'active' : '' }}">
                        <i class="ri-group-line"></i>
                        <span style="flex: 1;">Data Pengguna</span>
                        @if($pendingUsersCount > 0)
                            <span class="badge badge-amber" style="font-size: 0.7rem;">{{ $pendingUsersCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.kelas.index') }}" class="{{ request()->routeIs('admin.kelas.*') ? 'active' : '' }}">
                        <i class="ri-community-line"></i>
                        <span style="flex: 1;">Kelola Kelas</span>
                        @if($tanpaKelasNavCount > 0)
                            <span class="badge badge-blue" style="font-size: 0.7rem;" title="{{ $tanpaKelasNavCount }} pengguna belum punya kelas">{{ $tanpaKelasNavCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.matakuliah.index') }}" class="{{ request()->routeIs('admin.matakuliah.*') ? 'active' : '' }}">
                        <i class="ri-book-read-line"></i>
                        <span>Mata Kuliah</span>
                    </a>
                    <a href="{{ route('admin.paket.index') }}" class="{{ request()->routeIs('admin.paket.*') ? 'active' : '' }}">
                        <i class="ri-folder-settings-line"></i>
                        <span>Paket Tes</span>
                    </a>
                    <a href="{{ route('admin.rekap') }}" class="{{ request()->routeIs('admin.rekap*') ? 'active' : '' }}">
                        <i class="ri-bar-chart-box-line"></i>
                        <span>Laporan Nilai</span>
                    </a>
                    <a href="{{ route('admin.log.index') }}" class="{{ request()->routeIs('admin.log.*') ? 'active' : '' }}">
                        <i class="ri-history-line"></i>
                        <span>Log Aktivitas</span>
                    </a>
                    <a href="{{ route('profil') }}" class="{{ request()->routeIs('profil') ? 'active' : '' }}">
                        <i class="ri-user-settings-line"></i>
                        <span>Profil Saya</span>
                    </a>
                @else
                    @php
                        $navUser = auth()->user();
                        $navIsUmum = $navUser->isPesertaUmum();
                        $navRuangAktif = request('ruang');
                        $navLatihan = $navIsUmum
                            ? $navUser->kategoriLatihan()->where('is_active', true)->orderBy('urutan')->orderBy('nama')->get()
                            : \App\Support\JenisTes::aktifUntukMahasiswa();
                    @endphp
                    <div class="nav-label">{{ $navIsUmum ? 'Menu Peserta Latihan' : 'Menu Mahasiswa' }}</div>
                    @if(!$navIsUmum)
                        <a href="{{ route('mhs.dashboard', ['ruang' => 'kuliah']) }}" class="{{ request()->routeIs('mhs.dashboard') && ($navRuangAktif === 'kuliah' || !$navRuangAktif) ? 'active' : '' }}">
                            <i class="ri-book-open-line"></i>
                            <span>Ujian Mata Kuliah</span>
                        </a>
                        @if($navLatihan->isNotEmpty())
                            <div class="nav-label">Latihan Lainnya</div>
                            @foreach($navLatihan as $katMhs)
                                <a href="{{ route('mhs.dashboard', ['ruang' => $katMhs->slug]) }}" class="{{ request()->routeIs('mhs.dashboard') && $navRuangAktif === $katMhs->slug ? 'active' : '' }}">
                                    <i class="{{ $katMhs->ikon }}"></i>
                                    <span>{{ $katMhs->nama }}</span>
                                </a>
                            @endforeach
                        @endif
                    @else
                        @foreach($navLatihan as $idx => $katUmum)
                            <a href="{{ route('mhs.dashboard', ['ruang' => $katUmum->slug]) }}" class="{{ request()->routeIs('mhs.dashboard') && ($navRuangAktif === $katUmum->slug || (!$navRuangAktif && $idx === 0)) ? 'active' : '' }}">
                                <i class="{{ $katUmum->ikon }}"></i>
                                <span>{{ $katUmum->nama }}</span>
                            </a>
                        @endforeach
                    @endif
                    <a href="{{ route('mhs.hasil') }}" class="{{ request()->routeIs('mhs.hasil') ? 'active' : '' }}">
                        <i class="ri-award-line"></i>
                        <span>Nilai & Riwayat</span>
                    </a>
                    <a href="{{ route('profil') }}" class="{{ request()->routeIs('profil') ? 'active' : '' }}">
                        <i class="ri-user-settings-line"></i>
                        <span>Profil Saya</span>
                    </a>
                    <a href="{{ route('mhs.ucapan-terima-kasih') }}" class="{{ request()->routeIs('mhs.ucapan-terima-kasih') ? 'active' : '' }}">
                        <i class="ri-heart-3-line"></i>
                        <span>Ucapan Terima Kasih</span>
                    </a>
                @endif
            </nav>

            <!-- Logout Button -->
            <div class="sidebar-footer">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit">
                        <i class="ri-logout-box-r-line"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Backdrop for Mobile -->
        <div class="backdrop" id="backdrop" onclick="toggleSidebar()"></div>

        <!-- Main Content Area -->
        <div class="main">
            @if(session('impersonator_id'))
                <div class="no-print" style="background: linear-gradient(90deg, #0c4a6e, #0369a1); color: #ffffff; padding: 0.55rem 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; font-size: 0.84rem; z-index: 60;">
                    <div style="display: flex; align-items: center; gap: 0.45rem;">
                        <i class="ri-user-shared-fill" style="font-size: 1.05rem; color: #7dd3fc;"></i>
                        <span>Mode Admin: Sedang login sebagai <strong>{{ auth()->user()->name }}</strong> (<span class="mono">{{ auth()->user()->username }}</span>)</span>
                    </div>
                    <form action="{{ route('impersonate.leave') }}" method="POST" style="margin: 0;">
                        @csrf
                        <button type="submit" class="btn btn-sm" style="background: #ffffff; color: #0c4a6e; font-weight: 700; min-height: 30px; padding: 0.25rem 0.75rem;">
                            <i class="ri-arrow-go-back-line"></i> Kembali ke Admin
                        </button>
                    </form>
                </div>
            @endif

            <!-- Topbar with Title & Live Clock -->
            <header class="topbar">
                <button class="menu-toggle" id="menuToggle" onclick="toggleSidebar()" aria-label="Toggle Menu">
                    <i class="ri-menu-2-line"></i>
                </button>

                <div class="topbar-title">
                    <h1>@yield('page-title', 'Dashboard')</h1>
                    <div class="crumb">
                        <span>Dashboard {{ auth()->user()->isAdmin() ? 'Dosen' : 'Mahasiswa' }}</span>
                        @hasSection('page-subtitle')
                            <span> &rsaquo; </span>
                            <span>@yield('page-subtitle')</span>
                        @endif
                    </div>
                </div>

                <div class="clock" id="liveClock">--.--.--</div>
            </header>

            <!-- Page Body -->
            <main class="content">
                <!-- Flash Alerts -->
                @if(session('success'))
                    <div class="alert alert-success">
                        <i class="ri-checkbox-circle-fill"></i>
                        <div>{{ session('success') }}</div>
                        <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-error">
                        <i class="ri-error-warning-fill"></i>
                        <div>{{ session('error') }}</div>
                        <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
                    </div>
                @endif

                @if(session('warning'))
                    <div class="alert alert-warn">
                        <i class="ri-alert-fill"></i>
                        <div>{{ session('warning') }}</div>
                        <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-error">
                        <i class="ri-error-warning-fill"></i>
                        <div>
                            <strong>Terdapat beberapa kesalahan:</strong>
                            <ul>
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Live Clock Script & Mobile Toggle -->
    <script>
        function updateClock() {
            const now = new Date();
            const h = String(now.getHours()).padStart(2, '0');
            const m = String(now.getMinutes()).padStart(2, '0');
            const s = String(now.getSeconds()).padStart(2, '0');
            const clockEl = document.getElementById('liveClock');
            if (clockEl) clockEl.textContent = `${h}.${m}.${s}`;
        }
        setInterval(updateClock, 1000);
        updateClock();

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('backdrop');
            if (sidebar) sidebar.classList.toggle('open');
            if (backdrop) backdrop.classList.toggle('show');
        }
    </script>
    @stack('scripts')
</body>
</html>
