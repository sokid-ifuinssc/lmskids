@extends('layouts.app')

@section('title', 'Ucapan Terima Kasih')
@section('page-title')
    <i class="ri-heart-3-fill" style="vertical-align: middle; margin-right: 0.35rem; color: #b91c1c;"></i>
    Ucapan Terima Kasih
@endsection
@section('page-subtitle', 'Rasa Syukur & Permohonan Doa')

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
    <style>
        .syukur-wrap {
            max-width: 860px;
            margin: 0 auto;
        }
        .syukur-hero {
            background: linear-gradient(135deg, #5f1223 0%, #7d1d32 55%, #2f6f4f 100%);
            color: #ffffff;
            border: 0;
            border-radius: 18px;
            overflow: hidden;
            margin-bottom: 1.5rem;
            box-shadow: 0 12px 30px rgba(95, 18, 35, 0.16);
        }
        .syukur-hero-body {
            padding: 2rem 1.75rem;
            text-align: center;
        }
        .syukur-bismillah {
            font-family: 'Amiri', 'Traditional Arabic', 'Scheherazade New', serif;
            font-size: clamp(1.55rem, 4vw, 2.2rem);
            line-height: 1.9;
            direction: rtl;
            color: #fef3c7;
            margin-bottom: 0.5rem;
        }
        .syukur-hero h2 {
            color: #ffffff;
            font-size: clamp(1.25rem, 3vw, 1.55rem);
            margin: 0 0 0.45rem;
            font-weight: 700;
        }
        .syukur-hero p {
            color: #f1f5f9;
            margin: 0 auto;
            max-width: 600px;
            font-size: 0.94rem;
            line-height: 1.7;
        }
        .syukur-prose {
            color: #334155;
            font-size: 0.96rem;
            line-height: 1.85;
        }
        .syukur-prose p {
            margin: 0 0 0.95rem;
        }
        .syukur-prose p:last-child {
            margin-bottom: 0;
        }
        .almarhumah-card {
            background: linear-gradient(180deg, #f0fdf4 0%, #f8fafc 100%);
            border: 1.5px solid #bbf7d0;
            border-radius: 16px;
            padding: 1.35rem 1.5rem;
            margin: 1.25rem 0;
            text-align: center;
        }
        .almarhumah-label {
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #2f6f4f;
            margin-bottom: 0.35rem;
        }
        .almarhumah-nama {
            font-size: clamp(1.2rem, 3vw, 1.5rem);
            font-weight: 700;
            color: #14532d;
            margin: 0 0 0.25rem;
        }
        .almarhumah-arab {
            font-family: 'Amiri', 'Traditional Arabic', 'Scheherazade New', serif;
            font-size: clamp(1.35rem, 3.2vw, 1.75rem);
            line-height: 1.9;
            direction: rtl;
            color: #166534;
            margin-bottom: 0.5rem;
        }
        .almarhumah-desc {
            font-size: 0.9rem;
            color: #475569;
            max-width: 580px;
            margin: 0 auto;
            line-height: 1.7;
        }
        .tawassul-step {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #2f6f4f;
            border-radius: 12px;
            padding: 1.15rem 1.25rem;
            margin-bottom: 1rem;
        }
        .tawassul-step:last-child {
            margin-bottom: 0;
        }
        .tawassul-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.76rem;
            font-weight: 700;
            color: #166534;
            background: #dcfce7;
            padding: 0.22rem 0.65rem;
            border-radius: 999px;
            margin-bottom: 0.6rem;
        }
        .arab-text {
            font-family: 'Amiri', 'Traditional Arabic', 'Scheherazade New', serif;
            font-size: clamp(1.35rem, 3vw, 1.65rem);
            line-height: 2.15;
            direction: rtl;
            text-align: right;
            color: #0f172a;
            margin: 0.35rem 0 0.75rem;
        }
        .arab-fatihah {
            text-align: center;
            line-height: 2.35;
            padding: 0.65rem 0.5rem;
            background: #ffffff;
            border-radius: 10px;
            border: 1px dashed #cbd5e1;
        }
        .latin-text {
            font-size: 0.9rem;
            font-style: italic;
            color: #475569;
            line-height: 1.7;
            margin-bottom: 0.45rem;
        }
        .arti-text {
            font-size: 0.87rem;
            color: #64748b;
            line-height: 1.65;
            margin: 0;
        }
        .closing-box {
            background: #fbf3f5;
            border: 1px solid #f2d5dc;
            border-radius: 14px;
            padding: 1.25rem 1.4rem;
            margin-top: 1.25rem;
            text-align: center;
        }
        .closing-sign {
            margin-top: 0.75rem;
            font-weight: 700;
            color: #5f1223;
            font-size: 0.95rem;
        }
        @media (max-width: 640px) {
            .syukur-hero-body {
                padding: 1.5rem 1.15rem;
            }
            .tawassul-step {
                padding: 1rem;
            }
        }
    </style>
@endpush

@section('content')
    <div class="syukur-wrap">
        <!-- Hero Rasa Syukur -->
        <div class="syukur-hero">
            <div class="syukur-hero-body">
                <div class="syukur-bismillah">بِسْمِ اللّٰهِ الرَّحْمٰنِ الرَّحِيْمِ</div>
                <h2>Ucapan Rasa Syukur &amp; Terima Kasih</h2>
                <p>
                    Segala puji bagi Allah SWT atas segala nikmat dan karunia-Nya.
                    Semoga aplikasi ini menjadi jalan keberkahan dan kemanfaatan bagi kita semua.
                </p>
            </div>
        </div>

        <!-- Rasa Syukur -->
        <div class="card card-accent" style="margin-bottom: 1.5rem;">
            <div class="card-header">
                <h2><i class="ri-sparkling-2-line"></i> Rasa Syukur kepada Allah SWT</h2>
                <p class="sub">Untaian syukur dan doa kebaikan untuk seluruh pengguna</p>
            </div>
            <div class="card-body syukur-prose">
                <p>
                    <em>Alhamdulillahi Rabbil &lsquo;Alamin.</em> Segala puji dan rasa syukur yang sedalam-dalamnya
                    kami panjatkan ke hadirat <strong>Allah SWT</strong> atas segala limpahan nikmat, kesehatan,
                    ilmu, taufik, dan karunia-Nya sehingga aplikasi <strong>LMS Kids</strong> ini dapat terwujud,
                    berjalan, dan terus dikembangkan hingga dapat dimanfaatkan oleh Bapak/Ibu serta Saudara/i sekalian.
                </p>
                <p>
                    Kami juga menghaturkan terima kasih yang tulus kepada seluruh pengguna &mdash; baik mahasiswa,
                    peserta latihan, pendidik, maupun siapa pun yang menggunakan aplikasi ini. Semoga setiap proses
                    belajar, ujian, dan ikhtiar yang dijalani melalui aplikasi ini senantiasa dimudahkan, diberkahi,
                    dan menjadi ilmu yang bermanfaat bagi dunia maupun akhirat.
                </p>
            </div>
        </div>

        <!-- Permohonan Doa & Kirim Al-Fatihah (NU) -->
        <div class="card card-accent-green" style="margin-bottom: 1.5rem;">
            <div class="card-header">
                <h2><i class="ri-book-open-line"></i> Permohonan Keikhlasan Kirim Al-Fatihah</h2>
                <p class="sub">Tawassul &amp; hadiah Al-Fatihah menurut tradisi Nahdlatul Ulama (NU)</p>
            </div>
            <div class="card-body syukur-prose">
                <p>
                    Dengan segala kerendahan hati dan <strong>tanpa ada paksaan sedikit pun</strong>,
                    bagi Bapak/Ibu, Saudara/i, serta pengguna yang beragama Islam &mdash; apabila berkenan dan
                    sedang memiliki kelapangan waktu &mdash; pengembang aplikasi ini memohon keikhlasannya untuk
                    sejenak menghadiahkan bacaan <strong>Surat Al-Fatihah</strong> kepada almarhumah ibunda tercinta kami:
                </p>

                <div class="almarhumah-card">
                    <div class="almarhumah-label">Almarhumah Ibu dari Pengembang Aplikasi</div>
                    <div class="almarhumah-nama">UMINAH Binti RAJI</div>
                    <div class="almarhumah-arab">الْمَرْحُوْمَةُ أُمِيْنَةُ بِنْتُ رَاجِي</div>
                    <div class="almarhumah-desc">
                        Semoga Allah SWT mengampuni segala khilaf beliau, melapangkan serta menerangi alam kuburnya,
                        menerima seluruh amal kebaikannya, dan menjadikan setiap manfaat dari aplikasi ini bernilai
                        ibadah serta amal jariyah yang pahalanya senantiasa mengalir kepada beliau.
                    </div>
                </div>

                <p style="font-size: 0.9rem; color: #475569; margin-bottom: 1rem;">
                    Berikut untaian <em>tawassul</em> dan hadiah Al-Fatihah singkat ala tradisi Nahdlatul Ulama (NU)
                    yang dapat dibaca bersama dengan penuh keikhlasan:
                </p>

                <!-- Langkah 1: Hadhrah Nabi -->
                <div class="tawassul-step">
                    <div class="tawassul-badge"><i class="ri-leaf-line"></i> 1. Tawassul kepada Rasulullah SAW</div>
                    <div class="arab-text">
                        إِلَى حَضْرَةِ النَّبِيِّ الْمُصْطَفَى سَيِّدِنَا مُحَمَّدٍ صَلَّى اللّٰهُ عَلَيْهِ وَسَلَّمَ وَعَلَى آلِهِ وَصَحْبِهِ وَأَزْوَاجِهِ وَذُرِّيَّاتِهِ وَأَهْلِ بَيْتِهِ الْكِرَامِ، شَيْءٌ لِلّٰهِ لَهُمُ الْفَاتِحَةُ ...
                    </div>
                    <div class="latin-text">
                        Ilaa hadhrotin nabiyyil musthofaa sayyidinaa Muhammadin shallallaahu &lsquo;alaihi wa sallama
                        wa &lsquo;alaa aalihii wa shohbihii wa azwaajihii wa dzurriyyaatihii wa ahli baitihil kiraam,
                        syai-un lillaahi lahumul Faatihah&hellip;
                    </div>
                    <p class="arti-text">
                        Artinya: &ldquo;Kepada yang terhormat Nabi pilihan, junjungan kita Nabi Muhammad SAW,
                        beserta keluarga, para sahabat, istri-istri, keturunan, dan ahli bait beliau yang mulia.
                        Semata-mata karena Allah, untuk mereka Al-Fatihah&hellip;&rdquo;
                    </p>
                </div>

                <!-- Langkah 2: Khusus kepada Almarhumah -->
                <div class="tawassul-step">
                    <div class="tawassul-badge"><i class="ri-hand-heart-line"></i> 2. Khusus untuk Almarhumah Ibu UMINAH Binti RAJI</div>
                    <div class="arab-text">
                        ثُمَّ إِلَى رُوْحِ الْمَرْحُوْمَةِ أُمِيْنَة بِنْتِ رَاجِي، اَللّٰهُمَّ اغْفِرْ لَهَا وَارْحَمْهَا وَعَافِهَا وَاعْفُ عَنْهَا، وَاجْعَلِ الْجَنَّةَ مَثْوَاهَا، لَهَا الْفَاتِحَةُ ...
                    </div>
                    <div class="latin-text">
                        Tsumma ilaa ruuhil marhuumah <strong>Uminah binti Raji</strong>,
                        allaahummaghfir lahaa warhamhaa wa &lsquo;aafihaa wa&rsquo;fu &lsquo;anhaa,
                        waj&rsquo;alil jannata matswaahaa, lahal Faatihah&hellip;
                    </div>
                    <p class="arti-text">
                        Artinya: &ldquo;Kemudian terkhusus kepada ruh almarhumah Uminah binti Raji. Ya Allah,
                        ampunilah beliau, rahmatilah beliau, sejahterakanlah beliau, maafkanlah segala kekhilafan
                        beliau, dan jadikanlah surga sebagai tempat kembalinya. Untuk beliau, Al-Fatihah&hellip;&rdquo;
                    </p>
                </div>

                <!-- Langkah 3: Surat Al-Fatihah -->
                <div class="tawassul-step">
                    <div class="tawassul-badge"><i class="ri-book-mark-line"></i> 3. Surat Al-Fatihah</div>
                    <div class="arab-text arab-fatihah">
                        بِسْمِ اللّٰهِ الرَّحْمٰنِ الرَّحِيْمِ ۝١
                        اَلْحَمْدُ لِلّٰهِ رَبِّ الْعَالَمِيْنَ ۝٢
                        الرَّحْمٰنِ الرَّحِيْمِ ۝٣
                        مَالِكِ يَوْمِ الدِّيْنِ ۝٤
                        إِيَّاكَ نَعْبُدُ وَإِيَّاكَ نَسْتَعِيْنُ ۝٥
                        اِهْدِنَا الصِّرَاطَ الْمُسْتَقِيْمَ ۝٦
                        صِرَاطَ الَّذِيْنَ أَنْعَمْتَ عَلَيْهِمْ غَيْرِ الْمَغْضُوْبِ عَلَيْهِمْ وَلَا الضَّالِّيْنَ ۝٧
                    </div>
                    <p class="arti-text" style="text-align: center; margin-top: 0.4rem;">
                        <em>(Aamiin &hellip;)</em>
                    </p>
                </div>

                <!-- Langkah 4: Doa Penutup -->
                <div class="tawassul-step">
                    <div class="tawassul-badge"><i class="ri-sun-line"></i> 4. Doa Penutup</div>
                    <div class="arab-text">
                        اَللّٰهُمَّ تَقَبَّلْ وَأَوْصِلْ ثَوَابَ مَا قَرَأْنَاهُ إِلَى رُوْحِ الْمَرْحُوْمَةِ أُمِيْنَة بِنْتِ رَاجِي، وَاغْفِرْ لَهَا وَارْحَمْهَا وَعَافِهَا وَاعْفُ عَنْهَا، وَاجْعَلْ قَبْرَهَا رَوْضَةً مِنْ رِيَاضِ الْجِنَانِ. آمِيْنَ يَا رَبَّ الْعَالَمِيْنَ.
                    </div>
                    <div class="latin-text">
                        Allaahumma taqobbal wa awshil tsawaaba maa qoro&rsquo;naahu ilaa ruuhil marhuumah
                        Uminah binti Raji, waghfir lahaa warhamhaa wa &lsquo;aafihaa wa&rsquo;fu &lsquo;anhaa,
                        waj&rsquo;al qobrohaa rowdhotan min riyaadhil jinaan. Aamiin yaa Robbal &lsquo;aalamiin.
                    </div>
                    <p class="arti-text">
                        Artinya: &ldquo;Ya Allah, terimalah dan sampaikanlah pahala bacaan yang kami baca ini kepada
                        ruh almarhumah Uminah binti Raji. Ampunilah beliau, rahmatilah beliau, sejahterakanlah beliau,
                        maafkanlah beliau, serta jadikanlah kubur beliau salah satu taman dari taman-taman surga.
                        Amin ya Rabbal &lsquo;Alamin.&rdquo;
                    </p>
                </div>

                <div class="closing-box">
                    <p style="margin: 0; font-size: 0.92rem; color: #334155; line-height: 1.75;">
                        Bagi rekan-rekan dan pengguna dari keyakinan lain, doa serta harapan baiknya juga amat kami
                        hargai dan syukuri. <em>Jazakumullahu khairan katsiran</em> &mdash; terima kasih banyak atas
                        keikhlasan, waktu, dan kebaikan hati Bapak/Ibu serta Saudara/i sekalian. Semoga amal baik kita
                        semua dicatat sebagai ibadah dan keberkahan yang terus mengalir.
                    </p>
                    <div class="closing-sign">
                        Dengan penuh hormat dan rasa syukur,<br>
                        Pengembang Aplikasi LMS Kids
                    </div>
                </div>
            </div>
        </div>

        <div style="text-align: center; margin-bottom: 1rem;">
            <a href="{{ route('mhs.dashboard') }}" class="btn btn-outline">
                <i class="ri-arrow-left-line"></i> Kembali ke Portal Ujian
            </a>
        </div>
    </div>
@endsection
