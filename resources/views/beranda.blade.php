<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $profil->nama }} - LMS Kids</title>
    <meta name="description" content="Profil {{ $profil->nama }} dan portal ujian online: mata kuliah, simulasi CPNS, dan simulasi seleksi kepemiluan.">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <style>
        body { background: #fff; }
        .lebar { max-width: 1040px; margin: 0 auto; padding: 0 1.25rem; }
        .atas { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding-top: .8rem; padding-bottom: .8rem; }
        .atas img { height: 48px; width: auto; }
        .atas nav { display: flex; gap: .5rem; }
        .profil { background: var(--green-50); border-block: 1px solid var(--gray-200); padding: 3rem 0; }
        .profil .lebar { display: flex; align-items: center; gap: 2.25rem; }
        .foto { width: 168px; height: 168px; flex: none; border-radius: 50%; object-fit: cover; border: 4px solid #fff; box-shadow: var(--shadow); }
        .profil h1 { font-size: 2rem; line-height: 1.2; margin: 0 0 .35rem; color: var(--maroon-800); }
        .profil p { margin: 0; font-size: 1rem; color: var(--gray-700); }
        .profil .bio { margin-top: 1rem; max-width: 65ch; }
        section { padding: 2.25rem 0; }
        section h2 { font-size: 1.3rem; margin: 0 0 1rem; }
        .ujian { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
        .ujian a { display: block; border: 1px solid var(--gray-200); border-radius: 12px; padding: 1.25rem; color: inherit; text-decoration: none; }
        .ujian a:hover, .ujian a:focus-visible { border-color: var(--green-600); background: var(--green-50); }
        .ujian i { font-size: 1.6rem; color: var(--green-700); }
        .ujian h3 { margin: .5rem 0 .25rem; font-size: 1.05rem; }
        .ujian p { margin: 0; color: var(--gray-600); }
        .rincian { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 2rem; border-top: 1px solid var(--gray-200); }
        .rincian ul { margin: 0; padding-left: 1.1rem; line-height: 1.8; }
        footer { border-top: 1px solid var(--gray-200); padding: 1.25rem 0; color: var(--gray-600); font-size: .85rem; }
        @media (max-width: 720px) {
            .profil { padding: 2rem 0; }
            .profil .lebar { flex-direction: column; align-items: flex-start; gap: 1.25rem; }
            .foto { width: 120px; height: 120px; }
            .profil h1 { font-size: 1.6rem; }
            .ujian { grid-template-columns: 1fr; }
            .atas img { height: 38px; }
        }
    </style>
</head>
<body>
    <header class="lebar atas">
        <img src="{{ asset('images/logo.png') }}" alt="LMS Kids by SOKID">
        <nav>
            <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Masuk</a>
            <a href="{{ route('register') }}" class="btn btn-outline btn-sm">Daftar</a>
        </nav>
    </header>

    <div class="profil">
        <div class="lebar">
            @if($profil->foto && $profil->tampilkan('foto'))
                <img class="foto" src="{{ asset($profil->foto) }}" alt="Foto {{ $profil->nama }}">
            @endif
            <div>
                <h1>{{ $profil->nama }}</h1>
                @if($profil->jabatan || $profil->instansi)
                    <p>{{ collect([$profil->jabatan, $profil->instansi])->filter()->join(', ') }}</p>
                @endif
                @if($profil->bio && $profil->tampilkan('bio'))
                    <p class="bio">{!! nl2br(e($profil->bio)) !!}</p>
                @endif
            </div>
        </div>
    </div>

    <main class="lebar">
        <section>
            <h2>Pilih ujian</h2>
            <div class="ujian">
                <a href="{{ route('login') }}"><i class="ri-book-open-line"></i><h3>Mata Kuliah</h3><p>CPMK, UTS, dan UAS untuk mahasiswa.</p></a>
                <a href="{{ route('login') }}"><i class="ri-government-line"></i><h3>Simulasi CPNS</h3><p>Latihan SKD: TWK, TIU, dan TKP.</p></a>
                <a href="{{ route('login') }}"><i class="ri-scales-3-line"></i><h3>Simulasi Kepemiluan</h3><p>KPU, Bawaslu, Panwascam, PPK, dan PPS.</p></a>
            </div>
        </section>

        @php
            $daftar = collect(['keahlian' => 'Bidang keahlian', 'pendidikan' => 'Pendidikan', 'publikasi' => 'Buku dan publikasi'])
                ->filter(fn ($l, $k) => $profil->baris($k) && $profil->tampilkan($k));
            $adaKontak = $profil->tampilkan('kontak') && ($profil->email || $profil->whatsapp || $profil->website);
        @endphp
        @if($daftar->isNotEmpty() || $adaKontak)
            <section class="rincian">
                @foreach($daftar as $kolom => $label)
                    <div>
                        <h2>{{ $label }}</h2>
                        <ul>@foreach($profil->baris($kolom) as $b)<li>{{ $b }}</li>@endforeach</ul>
                    </div>
                @endforeach
                @if($adaKontak)
                    <div>
                        <h2>Kontak</h2>
                        <ul>
                            @if($profil->email)<li><a href="mailto:{{ $profil->email }}">{{ $profil->email }}</a></li>@endif
                            @if($profil->linkWhatsapp())<li><a href="{{ $profil->linkWhatsapp() }}" rel="noopener">WhatsApp {{ $profil->whatsapp }}</a></li>@endif
                            @if($profil->website)<li><a href="{{ $profil->website }}" rel="noopener">{{ $profil->website }}</a></li>@endif
                        </ul>
                    </div>
                @endif
            </section>
        @endif
    </main>

    <footer><div class="lebar">Simulasi CPNS dan kepemiluan di situs ini adalah latihan, bukan tes resmi BKN, KPU, atau Bawaslu.</div></footer>
</body>
</html>
