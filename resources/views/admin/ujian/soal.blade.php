@extends('layouts.app')

@section('title', 'Kelola Soal: ' . $ujian->judul)
@section('page-title')
    <i class="ri-list-check" style="vertical-align: middle; margin-right: 0.35rem; color: #2f6f4f;"></i> Kelola Soal Ujian
@endsection
@section('page-subtitle', $ujian->judul . ' (' . $ujian->kode . ')')

@section('content')
    <!-- Exam Header Info Bar -->
    <div class="card" style="margin-bottom: 1.25rem; background: #ffffff; border-left: 4px solid #10b981;">
        <div class="card-body" style="padding: 1rem 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <h2 style="font-size: 1.15rem; margin: 0; color: #0f172a;">{{ $ujian->judul }}</h2>
                    <span class="badge badge-blue">{{ $ujian->label }}</span>
                    @if($ujian->is_active)
                        <span class="badge badge-green"><span class="dot"></span> Aktif</span>
                    @else
                        <span class="badge badge-red"><span class="dot"></span> Non-Aktif</span>
                    @endif
                </div>
                <div class="text-xs text-muted" style="margin-top: 0.25rem;">
                    {{ $ujian->mataKuliah->sebutan }}: <strong>{{ $ujian->mataKuliah->nama }}</strong> &bull;
                    Durasi: <strong>{{ $ujian->durasi }} Menit</strong> &bull;
                    Total Soal Terpasang: <strong style="color: #2f6f4f;">{{ $ujian->soal->count() }} Soal</strong>
                </div>
            </div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <a href="{{ route('admin.ujian.preview', $ujian) }}" class="btn btn-soft btn-sm">
                    <i class="ri-eye-line"></i> Pratinjau Ujian
                </a>
                <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modalImportSoalUjian').showModal()" title="Import Excel langsung ke bank soal &amp; pasang ke ujian ini">
                    <i class="ri-file-excel-2-line" style="color: #10b981;"></i> Import Excel
                </button>
                <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modalGenerate').showModal()">
                    <i class="ri-magic-line" style="color: #8b5cf6;"></i> Generate Acak dari Bank
                </button>
                @if($ujian->isPaket())
                    <a href="{{ route('admin.soal.create', ['mk' => $ujian->mata_kuliah_id, 'ujian' => $ujian->id]) }}" class="btn btn-primary btn-sm">
                        <i class="ri-add-line"></i> Input Soal Baru
                    </a>
                @else
                <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('modalInputBaru').showModal()">
                    <i class="ri-add-line"></i> Input Soal Baru
                </button>
                @endif
                <a href="{{ route('admin.ujian.index', ['kategori' => $ujian->kategori]) }}" class="btn btn-outline btn-sm">
                    <i class="ri-arrow-left-line"></i> Selesai / Kembali
                </a>
            </div>
        </div>
    </div>

    @if($ujian->isPaket())
        <div class="card" style="margin-bottom: 1.25rem;">
            <div class="card-body" style="padding: 0.9rem 1.25rem; display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
                <strong style="font-size: 0.85rem;">Komposisi soal:</strong>
                @foreach($ujian->komposisi() as $k)
                    <span class="badge {{ $k['terpasang'] === (int) $k['jumlah'] ? 'badge-green' : 'badge-amber' }}">{{ $k['nama'] }}: {{ $k['terpasang'] }} / {{ $k['jumlah'] }}</span>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-2" style="align-items: start;">
        <!-- Left Column: Soal yang Sudah Terpasang -->
        <div class="card card-accent">
            <div class="card-header" style="flex-direction: column; align-items: stretch; gap: 0.65rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                    <h2>
                        <i class="ri-checkbox-multiple-line" style="color: #10b981;"></i>
                        <span>Soal Terpasang ({{ $ujian->soal->count() }})</span>
                    </h2>
                    @if($ujian->soal->count() > 0)
                        <form action="{{ route('admin.ujian.soal.detach-all', $ujian) }}" method="POST" onsubmit="return confirm('Kosongkan semua soal dari ujian ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-ghost text-red" style="font-size: 0.76rem;">
                                <i class="ri-delete-bin-line"></i> Kosongkan
                            </button>
                        </form>
                    @endif
                </div>

                @if($ujian->soal->count() > 0)
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.6rem 0.75rem; display: flex; flex-direction: column; gap: 0.45rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.35rem; font-size: 0.76rem;">
                            <span class="text-muted"><i class="ri-draggable" style="color: #0284c7;"></i> Tarik soal atau klik <strong>&uarr;/&darr;</strong> untuk mengatur urutan.</span>
                            <span id="statusUrutanSoal" style="font-weight: 600;"></span>
                        </div>
                        @if(($punyaKolomHalaman ?? false) && $ujian->soal->count() >= 2)
                            @php
                                $adaGrupHalaman = $ujian->soal->contains(fn ($s) => ! empty($s->pivot?->halaman));
                            @endphp
                            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.4rem; padding-top: 0.45rem; border-top: 1px dashed #cbd5e1;">
                                <form action="{{ route('admin.ujian.soal.gabung-halaman', $ujian) }}" method="POST" style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="aksi" value="gabung_rentang">
                                    <span style="font-size: 0.75rem; font-weight: 700; color: #334155;">Gabung 1 Halaman:</span>
                                    <span class="text-xs text-muted">No.</span>
                                    <input type="number" name="dari" class="form-control" value="1" min="1" max="{{ $ujian->soal->count() }}" style="width: 56px; min-height: 28px; padding: 0.15rem 0.35rem; font-size: 0.78rem;" required>
                                    <span class="text-xs text-muted">s.d.</span>
                                    <input type="number" name="sampai" class="form-control" value="{{ min(5, $ujian->soal->count()) }}" min="1" max="{{ $ujian->soal->count() }}" style="width: 56px; min-height: 28px; padding: 0.15rem 0.35rem; font-size: 0.78rem;" required>
                                    <button type="submit" class="btn btn-soft btn-sm" style="min-height: 28px; padding: 0.15rem 0.55rem; font-size: 0.75rem;">
                                        <i class="ri-pages-line"></i> Gabung
                                    </button>
                                </form>

                                <form id="formGabungTercentang" action="{{ route('admin.ujian.soal.gabung-halaman', $ujian) }}" method="POST" style="display: flex; align-items: center; gap: 0.3rem; flex-wrap: wrap;">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="aksi" id="aksiGabungInput" value="gabung_pilih">
                                    <div id="hiddenGabungIds"></div>
                                    <button type="button" class="btn btn-outline btn-sm" style="min-height: 28px; padding: 0.15rem 0.5rem; font-size: 0.74rem;" onclick="kirimAksiGabungTercentang('gabung_pilih')">
                                        Gabung Tercentang
                                    </button>
                                    <button type="button" class="btn btn-ghost btn-sm" style="min-height: 28px; padding: 0.15rem 0.5rem; font-size: 0.74rem;" onclick="kirimAksiGabungTercentang('pisah_pilih')">
                                        Pisah
                                    </button>
                                    @if($adaGrupHalaman)
                                        <button type="button" class="btn btn-ghost btn-sm text-red" style="min-height: 28px; padding: 0.15rem 0.5rem; font-size: 0.74rem;" onclick="kirimAksiGabungSemuaPisah()">
                                            Pisah Semua
                                        </button>
                                    @endif
                                </form>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="card-body" id="daftarSoalTerpasang" data-urutan-url="{{ route('admin.ujian.soal.urutan', $ujian) }}" style="padding: 1rem;">
                @forelse($ujian->soal as $idx => $s)
                    <div class="soal-item-drag" draggable="true" data-soal-id="{{ $s->id }}" style="padding: 0.9rem; border-radius: 10px; background: #f8fafc; border: 1px solid #e2e8f0; margin-bottom: 0.75rem;">
                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.5rem;">
                            <div style="display: flex; gap: 0.5rem; flex: 1; min-width: 0;">
                                <span class="drag-handle" title="Tarik ke atas atau ke bawah"><i class="ri-draggable"></i></span>
                                @if(($punyaKolomHalaman ?? false) && $ujian->soal->count() >= 2)
                                    <input type="checkbox" class="gabung-check" value="{{ $s->id }}" style="margin-top: 4px; flex-shrink: 0;" title="Pilih untuk gabung/pisah 1 halaman">
                                @endif
                                <span class="q-num-label" style="font-weight: 700; color: #475569; font-size: 0.9rem; flex-shrink: 0;">#{{ $idx + 1 }}</span>
                                <div style="flex: 1; min-width: 0;">
                                    @if($s->passage)
                                        <div class="text-xs" style="color: #0369a1; font-weight: 600; margin-bottom: 0.25rem;">
                                            <i class="ri-article-line"></i> Bacaan #{{ $s->passage_id }}: {{ Str::limit($s->passage->cuplikan, 70) }}
                                        </div>
                                    @endif
                                    <div class="soal-html" style="font-size: 0.88rem; font-weight: 600; color: #1e293b; margin-bottom: 0.35rem;">
                                        {!! \App\Support\HtmlSoal::render($s->pertanyaan) !!}
                                        @include('partials.gambar-soal')
                                    </div>

                                    @if($s->isPg())
                                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.35rem; font-size: 0.8rem; margin: 0.5rem 0;">
                                            @foreach($s->opsi() as $opt => $txt)
                                                @php $optImg = $s->gambarOpsiUrl($opt); @endphp
                                                <div style="padding: 0.3rem 0.5rem; border-radius: 6px; {{ strtoupper((string) $s->kunci) === $opt ? 'background: #dcfce7; color: #166534; font-weight: 600;' : 'background: #fff; color: #475569;' }}">
                                                    <strong>{{ $opt }}.</strong>
                                                    @if(trim((string) $txt) !== '') {!! \App\Support\HtmlSoal::render($txt) !!} @endif
                                                    {{ $s->isBerbobot() ? ' (nilai ' . $s->bobot_opsi[$opt] . ')' : '' }}
                                                    @if($optImg)
                                                        <div style="margin-top: 0.25rem;"><img src="{{ $optImg }}" alt="Opsi {{ $opt }}" style="max-height: 68px; max-width: 100%; border-radius: 5px; border: 1px solid #cbd5e1; background: #fff;"></div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div style="font-size: 0.78rem; background: #fef3c7; color: #92400e; padding: 0.35rem 0.6rem; border-radius: 6px; margin: 0.4rem 0;">
                                            <strong>Kata Kunci:</strong> {{ $s->kata_kunci }}
                                        </div>
                                    @endif

                                    <div style="display: flex; gap: 0.35rem; align-items: center; margin-top: 0.35rem; flex-wrap: wrap;">
                                        <span class="badge {{ $s->isPg() ? 'badge-blue' : 'badge-amber' }}">
                                            {{ $s->tipe_label }}
                                        </span>
                                        <span class="badge" style="background: #e2e8f0;">Bobot: {{ $s->bobot }}</span>
                                        @if($s->subtes)<span class="badge badge-green">{{ $s->subtes }}</span>@endif
                                        @if(($punyaKolomHalaman ?? false) && ! empty($s->pivot?->halaman))
                                            <span class="badge badge-blue"><i class="ri-pages-line"></i> Gabung Halaman #{{ $s->pivot->halaman }}</span>
                                        @endif
                                        @if($s->video_url)<span class="badge badge-red"><i class="ri-youtube-line"></i> Video</span>@endif
                                    </div>
                                </div>
                            </div>

                            <div class="actions" style="flex-shrink: 0;">
                                <button type="button" class="btn-icon btn-naik" onclick="geserSoal(this, -1)" title="Geser ke atas"><i class="ri-arrow-up-s-line"></i></button>
                                <button type="button" class="btn-icon btn-turun" onclick="geserSoal(this, 1)" title="Geser ke bawah"><i class="ri-arrow-down-s-line"></i></button>
                                <a href="{{ route('admin.soal.preview', $s) }}" class="btn-icon" title="Preview &amp; Coba Soal"><i class="ri-eye-line" style="color: #0284c7;"></i></a>
                                <a href="{{ route('admin.soal.edit', $s) }}" class="btn-icon" title="Edit Soal"><i class="ri-edit-line" style="color: #ea580c;"></i></a>
                                <form action="{{ route('admin.ujian.soal.detach', [$ujian, $s]) }}" method="POST" onsubmit="return confirm('Lepas soal ini dari ujian?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-icon danger" title="Lepas Soal">
                                        <i class="ri-close-line"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="empty" style="padding: 2.5rem 1rem; text-align: center;">
                        <i class="ri-file-warning-line" style="font-size: 2.5rem; color: #cbd5e1; display: block; margin-bottom: 0.5rem;"></i>
                        <p style="margin: 0; color: #64748b;">Belum ada soal yang dipasang di ujian ini.</p>
                        <p class="text-xs text-muted" style="margin-top: 0.25rem;">
                            Gunakan tombol <strong>Generate Acak</strong> atau <strong>Pilih dari Bank Soal</strong> di sebelah kanan.
                        </p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Right Column: Pilih dari Bank Soal -->
        <div class="card card-accent-blue">
            <div class="card-header" style="flex-wrap: wrap; gap: 0.5rem; justify-content: space-between; align-items: center;">
                <div>
                    <h2 style="font-size: 1.05rem; margin: 0; color: #1e293b; display: flex; align-items: center; gap: 0.35rem;">
                        <i class="ri-archive-line" style="color: #2f6f4f;"></i>
                        <span>Pilih dari Bank Soal ({{ $bank->count() }} Tersedia)</span>
                    </h2>
                    @php
                        $activeMkObj = $mkList->firstWhere('id', $selectedMk);
                    @endphp
                    <div class="text-xs text-muted" style="margin-top: 3px;">
                        @if($selectedMk === 'all')
                            Menampilkan soal dari: <strong>Semua Mata Kuliah</strong>
                        @else
                            Menampilkan soal khusus MK: <strong style="color: #2f6f4f;">{{ $activeMkObj->nama ?? $ujian->mataKuliah->nama }}</strong>
                        @endif
                    </div>
                </div>

                @if($bank->count() > 0)
                    <button type="button" class="btn btn-outline btn-sm" id="btnToggleSelectAllBank" onclick="toggleSelectAllBank()" style="font-size: 0.78rem; padding: 0.25rem 0.6rem;">
                        <i class="ri-checkbox-multiple-line"></i> <span id="labelToggleSelectAll">Centang Semua</span>
                    </button>
                @endif
            </div>

            <div class="card-body" style="padding: 1rem;">
                <!-- Filter Pengelompokan Mata Kuliah & Pencarian -->
                <form action="{{ route('admin.ujian.soal', $ujian) }}" method="GET" style="margin-bottom: 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem;">
                    <!-- Dropdown Filter Pengelompokan MK -->
                    <div class="form-group" style="margin-bottom: 0.6rem;">
                        <label class="form-label" style="font-size: 0.76rem; font-weight: 700; color: #334155; text-transform: uppercase; display: flex; align-items: center; justify-content: space-between;">
                            <span><i class="ri-filter-3-line" style="color: #2f6f4f;"></i> Kelompokkan Bank Soal per Mata Kuliah:</span>
                            <span class="badge" style="background: #e2e8f0; font-size: 0.68rem; font-weight: 600;">{{ $bank->count() }} siap dipasang</span>
                        </label>
                        <select name="mk" class="form-select" style="min-height: 36px; font-size: 0.85rem; font-weight: 600; background-color: #fff; border-color: #cbd5e1;" onchange="this.form.submit()">
                            <optgroup label="Mata Kuliah Ujian Ini">
                                @php
                                    $ujianMk = $mkList->firstWhere('id', $ujian->mata_kuliah_id);
                                @endphp
                                <option value="{{ $ujian->mata_kuliah_id }}" {{ (string)$selectedMk === (string)$ujian->mata_kuliah_id ? 'selected' : '' }}>
                                    ★ {{ $ujian->mataKuliah->nama }} ({{ $ujian->mataKuliah->kode }}) &mdash; {{ $ujianMk?->soal_count ?? 0 }} Soal di Bank
                                </option>
                            </optgroup>

                            @if($mkList->where('id', '!=', $ujian->mata_kuliah_id)->count() > 0)
                                <optgroup label="Mata Kuliah Lainnya (Pilih jika ingin mengambil dari MK lain)">
                                    @foreach($mkList->where('id', '!=', $ujian->mata_kuliah_id) as $mk)
                                        <option value="{{ $mk->id }}" {{ (string)$selectedMk === (string)$mk->id ? 'selected' : '' }}>
                                            {{ $mk->nama }} ({{ $mk->kode }}) &mdash; {{ $mk->soal_count }} Soal di Bank
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif

                            <optgroup label="Semua">
                                <option value="all" {{ $selectedMk === 'all' ? 'selected' : '' }}>
                                    -- Tampilkan Semua Bank Soal (Semua Mata Kuliah) --
                                </option>
                            </optgroup>
                        </select>
                    </div>

                    <!-- Filter Pencarian & Tipe -->
                    <div style="display: flex; gap: 0.4rem; flex-wrap: wrap; align-items: center;">
                        <input type="text" name="q" class="form-control" placeholder="Cari pertanyaan di bank soal..." value="{{ request('q') }}" style="min-height: 34px; font-size: 0.82rem; background: #fff; flex: 1; min-width: 150px;">
                        @if(!$ujian->isPaket())
                            <select name="tipe" class="form-select" style="min-height: 34px; font-size: 0.82rem; width: 110px; background: #fff;" onchange="this.form.submit()">
                                <option value="">Semua Tipe</option>
                                <option value="pg" {{ request('tipe') === 'pg' ? 'selected' : '' }}>PG</option>
                                <option value="essay" {{ request('tipe') === 'essay' ? 'selected' : '' }}>Essay</option>
                            </select>
                        @endif
                        <label class="check text-xs" style="background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.35rem 0.6rem; min-height: 34px;">
                            <input type="checkbox" name="belum_dipakai" value="1" {{ request()->boolean('belum_dipakai') ? 'checked' : '' }} onchange="this.form.submit()">
                            <span>Belum dipakai di ujian lain</span>
                        </label>
                        <button type="submit" class="btn btn-sm btn-outline" style="padding: 0 0.75rem;">
                            <i class="ri-search-line"></i> Cari
                        </button>
                        @if(request('q') || request('tipe') || request()->boolean('belum_dipakai') || (request()->has('mk') && request('mk') != $ujian->mata_kuliah_id))
                            <a href="{{ route('admin.ujian.soal', $ujian) }}" class="btn btn-sm btn-ghost" title="Reset ke Mata Kuliah Ujian Ini">
                                <i class="ri-refresh-line"></i>
                            </a>
                        @endif
                    </div>
                </form>

                <form action="{{ route('admin.ujian.soal.attach', $ujian) }}" method="POST" id="formAttachSoal">
                    @csrf

                    <div style="max-height: 520px; overflow-y: auto; padding-right: 0.35rem;">
                        @forelse($bank as $b)
                            <div style="padding: 0.75rem; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 0.6rem; background: #fff; transition: background 0.15s ease;">
                                <label class="check" style="align-items: flex-start; width: 100%; cursor: pointer;">
                                    <input type="checkbox" name="ids[]" value="{{ $b->id }}" class="bank-check-item" style="margin-top: 3px;" onchange="updateAttachCount()">
                                    <div style="flex: 1; min-width: 0;">
                                        <div style="font-size: 0.84rem; color: #1e293b; margin-bottom: 0.35rem; line-height: 1.45;">
                                            {{ \App\Support\HtmlSoal::ringkas($b->pertanyaan, 120) }}
                                        </div>
                                        <div style="display: flex; gap: 0.35rem; align-items: center; flex-wrap: wrap;">
                                            <span class="badge" style="background: #e8f3ec; color: #275e43; border: 1px solid #cfe6d8; font-size: 0.68rem; font-weight: 600;">
                                                <i class="ri-book-mark-line"></i> {{ $b->mataKuliah->nama ?? '-' }}
                                            </span>
                                            <span class="badge {{ $b->isPg() ? 'badge-blue' : 'badge-amber' }}" style="font-size: 0.68rem;">
                                                {{ $b->tipe_label }}
                                            </span>
                                            @if($b->subtes)<span class="badge badge-green" style="font-size: 0.68rem;">{{ $b->subtes }}</span>@endif
                                            @if($b->passage_id)<span class="badge badge-blue" style="font-size: 0.66rem;"><i class="ri-article-line"></i> Wacana #{{ $b->passage_id }}</span>@endif
                                            @if($b->gambar || $b->hasGambarOpsi())<span class="badge badge-green" style="font-size: 0.66rem;"><i class="ri-image-line"></i> Gambar</span>@endif
                                            @if($b->video_url)<span class="badge badge-red" style="font-size: 0.66rem;"><i class="ri-youtube-line"></i> Video</span>@endif
                                            @php
                                                $dipakaiLain = $b->ujian->where('id', '!=', $ujian->id);
                                            @endphp
                                            @if($dipakaiLain->isNotEmpty())
                                                <span class="badge badge-amber" style="font-size: 0.66rem;" title="Sudah dipakai di: {{ $dipakaiLain->pluck('judul')->join(', ') }}">
                                                    <i class="ri-links-line"></i> Dipakai: {{ $dipakaiLain->pluck('kode')->join(', ') }}
                                                </span>
                                            @endif
                                            <span class="text-xs text-muted">Bobot: {{ $b->bobot }}</span>
                                            <a href="{{ route('admin.soal.preview', $b) }}" class="text-xs" style="color: #0284c7; font-weight: 600; margin-left: auto;" onclick="event.stopPropagation();" title="Preview Soal">
                                                <i class="ri-eye-line"></i> Preview
                                            </a>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        @empty
                            <div class="empty" style="padding: 2.5rem 1rem; text-align: center;">
                                <i class="ri-inbox-archive-line" style="font-size: 2.5rem; color: #cbd5e1; display: block; margin-bottom: 0.5rem;"></i>
                                <p style="color: #64748b; margin: 0; font-weight: 500;">
                                    Tidak ada soal yang belum terpasang untuk mata kuliah ini di bank soal.
                                </p>
                                <p class="text-xs text-muted" style="margin-top: 0.25rem;">
                                    Ganti filter mata kuliah di atas jika ingin mengambil bank soal dari mata kuliah lain.
                                </p>
                            </div>
                        @endforelse
                    </div>

                    @if($bank->count() > 0)
                        <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid #e2e8f0;">
                            <button type="submit" class="btn btn-primary btn-block" id="btnSubmitAttach" disabled>
                                <i class="ri-add-line"></i> Pasang Soal yang Dicentang (<span id="countSelectedBank">0</span>)
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Import Soal Excel Langsung ke Ujian Ini -->
    <dialog class="modal modal-lg" id="modalImportSoalUjian">
        <div class="modal-header">
            <h3><i class="ri-file-excel-fill" style="color: #10b981;"></i> Import Excel Langsung ke Ujian Ini</h3>
            <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <form action="{{ route('admin.soal.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="mata_kuliah_id" value="{{ $ujian->mata_kuliah_id }}">
            <input type="hidden" name="ujian_id" value="{{ $ujian->id }}">
            <div class="modal-body">
                <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px; padding: 0.75rem 0.95rem; margin-bottom: 1rem; font-size: 0.84rem; color: #0c4a6e;">
                    Soal akan masuk ke bank soal <strong>{{ $ujian->mataKuliah->nama }} ({{ $ujian->mataKuliah->kode }})</strong> dan <strong>langsung terpasang ke ujian "{{ $ujian->judul }}"</strong>. Mendukung gambar tersemat di file <code>.xlsx</code>.
                </div>

                @if($ujian->isPaket())
                    <input type="hidden" name="tipe" value="paket">
                @else
                    <div class="form-group">
                        <label class="form-label">Tipe Soal <span class="req">*</span></label>
                        <select name="tipe" class="form-select">
                            <option value="pg">Pilihan Ganda (PG)</option>
                            <option value="essay">Essay (Kata Kunci)</option>
                        </select>
                    </div>
                @endif

                <div class="form-group">
                    <label class="form-label">File Excel (.xlsx / .xls / .csv, maks 15MB) <span class="req">*</span></label>
                    <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                    <div class="form-hint">
                        Download template:
                        @if($ujian->isPaket())
                            <a href="{{ route('admin.soal.template', ['tipe' => $ujian->kategori, 'mk' => $ujian->mata_kuliah_id]) }}">Template {{ \App\Support\JenisTes::label($ujian->kategori) }} ({{ $ujian->mataKuliah->kode }})</a>
                        @else
                            <a href="{{ route('admin.soal.template', 'pg') }}">Template PG</a> &bull;
                            <a href="{{ route('admin.soal.template', 'essay') }}">Template Essay</a>
                        @endif
                    </div>
                </div>

                <div style="padding: 0.65rem 0.85rem; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px;">
                    <label class="check text-xs" style="color: #92400e;">
                        <input type="checkbox" name="lewati_duplikat" value="1">
                        <span><strong>Lewati soal duplikat</strong> jika teks pertanyaan sama persis dengan yang sudah ada di kategori ini</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="ri-upload-2-line"></i> Upload &amp; Pasang ke Ujian</button>
            </div>
        </form>
    </dialog>

    <!-- Modal Generate Acak dari Bank Soal -->
    <dialog class="modal" id="modalGenerate">
        <div class="modal-header">
            <h3><i class="ri-magic-line" style="color: #8b5cf6;"></i> Generate Acak dari Bank Soal</h3>
            <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <form action="{{ route('admin.ujian.soal.generate', $ujian) }}" method="POST">
            @csrf
            <div class="modal-body">
                <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1.25rem;">
                    Sistem akan mengambil sejumlah soal secara acak dari Bank Soal mata kuliah yang dipilih dan memasangkannya ke ujian ini.
                </p>

                <!-- Pilihan Sumber Bank Soal Mata Kuliah -->
                <div class="form-group">
                    <label class="form-label">
                        Sumber Bank Soal Mata Kuliah <span class="req">*</span>
                    </label>
                    <select name="mata_kuliah_id" class="form-select" required>
                        @foreach($mkList as $mk)
                            <option value="{{ $mk->id }}" {{ (string)$selectedMk === (string)$mk->id ? 'selected' : ($mk->id === $ujian->mata_kuliah_id ? 'selected' : '') }}>
                                {{ $mk->nama }} ({{ $mk->kode }}) &mdash; {{ $mk->soal_count }} Soal di Bank
                                @if($mk->id === $ujian->mata_kuliah_id) [Mata Kuliah Ujian Ini] @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($ujian->isPaket())
                    @foreach($ujian->komposisi() as $i => $k)
                        <div class="form-group">
                            <label class="form-label" for="komposisi{{ $i }}">{{ $k['nama'] }}
                                <span class="badge" style="margin-left: 0.35rem;">Terpasang {{ $k['terpasang'] }} dari {{ $k['jumlah'] }}</span>
                            </label>
                            <input type="number" name="komposisi[{{ $i }}]" id="komposisi{{ $i }}" class="form-control" min="0" max="300" value="{{ max(0, $k['jumlah'] - $k['terpasang']) }}">
                        </div>
                    @endforeach
                @else
                <div class="form-group">
                    <label class="form-label">
                        Jumlah Soal Pilihan Ganda (PG)
                        <span class="badge badge-blue" style="margin-left: 0.35rem;">Tersedia di bank: {{ $sisaPg }}</span>
                    </label>
                    <input type="number" name="jumlah_pg" class="form-control" value="{{ min(10, $sisaPg) }}" min="0" max="{{ $sisaPg }}">
                </div>

                <div class="form-group">
                    <label class="form-label">
                        Jumlah Soal Essay
                        <span class="badge badge-amber" style="margin-left: 0.35rem;">Tersedia di bank: {{ $sisaEssay }}</span>
                    </label>
                    <input type="number" name="jumlah_essay" class="form-control" value="{{ min(2, $sisaEssay) }}" min="0" max="{{ $sisaEssay }}">
                </div>
                @endif

                <div class="form-group mb-0" style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.65rem 0.85rem;">
                    <label class="check text-xs" style="color: #166534;">
                        <input type="checkbox" name="kecualikan_terpakai" value="1" checked>
                        <span><strong>Kecualikan soal yang sudah dipakai di ujian lain</strong> (agar Paket 1, Paket 2, dst. tidak bentrok)</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="ri-magic-line"></i> Generate Sekarang
                </button>
            </div>
        </form>
    </dialog>

    <!-- Modal Input Soal Baru Langsung -->
    <dialog class="modal modal-lg" id="modalInputBaru">
        <div class="modal-header">
            <h3><i class="ri-add-circle-line" style="color: #10b981;"></i> Input Soal Baru untuk Ujian Ini</h3>
            <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <form action="{{ route('admin.ujian.soal.baru', $ujian) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body">
                <div style="font-size: 0.82rem; color: #64748b; margin-bottom: 1rem;">
                    Soal yang diinput di sini akan otomatis disimpan ke Bank Soal <strong>{{ $ujian->mataKuliah->nama }}</strong> dan langsung dikaitkan ke ujian ini.
                </div>

                <div class="form-group">
                    <label class="form-label">Tipe Soal <span class="req">*</span></label>
                    <div class="seg">
                        <label>
                            <input type="radio" name="tipe" value="pg" checked onchange="toggleTipeSoal(this.value)">
                            <span>Pilihan Ganda</span>
                        </label>
                        <label>
                            <input type="radio" name="tipe" value="essay" onchange="toggleTipeSoal(this.value)">
                            <span>Essay (Kata Kunci)</span>
                        </label>
                    </div>
                </div>

                <div class="form-group" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.7rem 0.85rem;">
                    <label class="form-label" for="modal_passage_id"><i class="ri-article-line" style="color: #0284c7;"></i> Bacaan / Wacana Bersama (Opsional)</label>
                    <select name="passage_id" id="modal_passage_id" class="form-select" style="margin-bottom: 0.45rem;" onchange="document.getElementById('modal_wacana_baru').style.display = this.value ? 'none' : ''">
                        <option value="">-- Tanpa bacaan / ketik bacaan baru --</option>
                        @foreach($passageList ?? [] as $p)
                            <option value="{{ $p->id }}">[Bacaan #{{ $p->id }}] {{ $p->cuplikan }}</option>
                        @endforeach
                    </select>
                    <textarea name="wacana_baru" id="modal_wacana_baru" class="form-control" rows="2" placeholder="Teks bacaan baru (otomatis dapat dipakai ulang)..."></textarea>
                </div>

                <div class="form-group">
                    <label for="pertanyaan" class="form-label">Isi Pertanyaan <span class="req">*</span></label>
                    @include('partials.rich-editor', ['target' => 'pertanyaan'])
                    <textarea name="pertanyaan" id="pertanyaan" class="form-control rich-textarea" rows="3" placeholder="Tuliskan pertanyaan soal..." required></textarea>
                </div>

                <div class="grid grid-2" style="gap: 0.75rem; margin-bottom: 0.75rem;">
                    <div class="form-group mb-0">
                        <label class="form-label">Gambar Soal (Opsional)</label>
                        <input type="file" name="gambar_baru" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Link Video YouTube (Opsional)</label>
                        <input type="url" name="video_url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
                    </div>
                </div>

                <!-- Opsi PG -->
                <div id="pgContainer">
                    <div class="grid grid-2" style="gap: 0.75rem;">
                        @foreach(['A', 'B', 'C', 'D', 'E'] as $huruf)
                            <div class="form-group mb-2" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.55rem 0.7rem;">
                                <label class="form-label">Pilihan {{ $huruf }}{{ $huruf === 'E' ? ' (Opsional)' : '' }}</label>
                                <input type="text" name="opsi_{{ strtolower($huruf) }}" class="form-control" placeholder="Teks pilihan {{ $huruf }} (atau kosongkan jika pakai gambar)">
                                <input type="file" name="opsi_gambar_baru[{{ $huruf }}]" class="form-control" style="margin-top: 0.35rem; font-size: 0.76rem; padding: 0.3rem 0.5rem;" accept="image/jpeg,image/png,image/webp,image/gif" title="Upload gambar pilihan {{ $huruf }}">
                            </div>
                        @endforeach
                        <div class="form-group mb-2">
                            <label class="form-label">Kunci Jawaban Benar <span class="req">*</span></label>
                            <select name="kunci" class="form-select">
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="C">C</option>
                                <option value="D">D</option>
                                <option value="E">E</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Opsi Essay -->
                <div id="essayContainer" style="display: none;">
                    <div class="form-group">
                        <label for="kata_kunci" class="form-label">
                            Kata Kunci Jawaban <span class="req">*</span>
                        </label>
                        <textarea name="kata_kunci" id="kata_kunci" class="form-control" rows="2" placeholder="Contoh: enkripsi, password, autentikasi, privasi (pisahkan dengan koma)"></textarea>
                        <div class="form-hint">
                            Sistem akan otomatis menghitung kecocokan kata kunci jawaban mahasiswa dan memberikan skor persentase.
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="bobot" class="form-label">Bobot Poin Soal <span class="req">*</span></label>
                    <input type="number" name="bobot" id="bobot" class="form-control" value="10" min="1" max="100" style="max-width: 160px;" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan & Pasang ke Ujian</button>
            </div>
        </form>
    </dialog>

    <script>
        function toggleTipeSoal(tipe) {
            document.getElementById('pgContainer').style.display = (tipe === 'pg') ? 'block' : 'none';
            document.getElementById('essayContainer').style.display = (tipe === 'essay') ? 'block' : 'none';
        }

        let isAllBankSelected = false;
        function toggleSelectAllBank() {
            const checkboxes = document.querySelectorAll('.bank-check-item');
            isAllBankSelected = !isAllBankSelected;
            checkboxes.forEach(cb => {
                cb.checked = isAllBankSelected;
            });
            const label = document.getElementById('labelToggleSelectAll');
            if (label) {
                label.textContent = isAllBankSelected ? 'Batal Centang' : 'Centang Semua';
            }
            updateAttachCount();
        }

        function updateAttachCount() {
            const checkboxes = document.querySelectorAll('.bank-check-item:checked');
            const count = checkboxes.length;
            const counter = document.getElementById('countSelectedBank');
            const submitBtn = document.getElementById('btnSubmitAttach');
            if (counter) counter.textContent = count;
            if (submitBtn) {
                submitBtn.disabled = (count === 0);
            }
        }

        // Jalankan saat pertama kali dibuka untuk sync tombol submit
        document.addEventListener('DOMContentLoaded', () => {
            updateAttachCount();
            perbaruiNomorVisualSoal();
        });

        function perbaruiNomorVisualSoal() {
            const list = document.getElementById('daftarSoalTerpasang');
            if (!list) return;
            const items = list.querySelectorAll('.soal-item-drag');
            items.forEach((el, idx) => {
                const num = el.querySelector('.q-num-label');
                if (num) num.textContent = '#' + (idx + 1);
                const btnUp = el.querySelector('.btn-naik');
                const btnDown = el.querySelector('.btn-turun');
                if (btnUp) btnUp.disabled = idx === 0;
                if (btnDown) btnDown.disabled = idx === items.length - 1;
            });
        }

        async function simpanUrutanSoalOtomatis() {
            const list = document.getElementById('daftarSoalTerpasang');
            const statusEl = document.getElementById('statusUrutanSoal');
            if (!list) return;
            const url = list.dataset.urutanUrl;
            const order = Array.from(list.querySelectorAll('.soal-item-drag')).map(el => Number(el.dataset.soalId));
            if (!url || !order.length) return;

            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            if (statusEl) {
                statusEl.style.color = '#0284c7';
                statusEl.textContent = 'Menyimpan urutan...';
            }
            try {
                const res = await fetch(url, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ order }),
                });
                const d = await res.json().catch(() => ({}));
                if (res.ok && d.ok) {
                    if (statusEl) {
                        statusEl.style.color = '#15803d';
                        statusEl.innerHTML = '<i class="ri-checkbox-circle-line"></i> Urutan tersimpan';
                    }
                } else if (statusEl) {
                    statusEl.style.color = '#dc2626';
                    statusEl.textContent = d.message || 'Gagal menyimpan urutan.';
                }
            } catch (e) {
                if (statusEl) {
                    statusEl.style.color = '#dc2626';
                    statusEl.textContent = 'Gagal terhubung ke server.';
                }
            }
        }

        function geserSoal(btn, arah) {
            const item = btn.closest('.soal-item-drag');
            const list = document.getElementById('daftarSoalTerpasang');
            if (!item || !list) return;
            if (arah < 0 && item.previousElementSibling?.classList.contains('soal-item-drag')) {
                list.insertBefore(item, item.previousElementSibling);
            } else if (arah > 0 && item.nextElementSibling?.classList.contains('soal-item-drag')) {
                list.insertBefore(item.nextElementSibling, item);
            } else {
                return;
            }
            perbaruiNomorVisualSoal();
            simpanUrutanSoalOtomatis();
        }

        (function inisialisasiDragSoal() {
            const list = document.getElementById('daftarSoalTerpasang');
            if (!list) return;
            let dragged = null;
            list.addEventListener('dragstart', e => {
                const item = e.target.closest('.soal-item-drag');
                if (!item) return;
                dragged = item;
                item.classList.add('dragging');
                if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move';
            });
            list.addEventListener('dragover', e => {
                e.preventDefault();
                const target = e.target.closest('.soal-item-drag');
                list.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
                if (!target || target === dragged) return;
                target.classList.add('drag-over');
            });
            list.addEventListener('drop', e => {
                e.preventDefault();
                const target = e.target.closest('.soal-item-drag');
                list.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
                if (!dragged || !target || target === dragged) return;
                const rect = target.getBoundingClientRect();
                if ((e.clientY - rect.top) > (rect.height / 2)) {
                    target.after(dragged);
                } else {
                    list.insertBefore(dragged, target);
                }
                perbaruiNomorVisualSoal();
                simpanUrutanSoalOtomatis();
            });
            list.addEventListener('dragend', () => {
                if (dragged) dragged.classList.remove('dragging');
                list.querySelectorAll('.drag-over').forEach(el => el.classList.remove('drag-over'));
                dragged = null;
            });
        })();

        function kirimAksiGabungTercentang(aksi) {
            const checked = Array.from(document.querySelectorAll('.gabung-check:checked')).map(c => c.value);
            if (aksi === 'gabung_pilih' && checked.length < 2) {
                alert('Centang minimal 2 soal yang ingin digabung dalam 1 halaman.');
                return;
            }
            if (aksi === 'pisah_pilih' && checked.length < 1) {
                alert('Centang minimal 1 soal yang ingin dipisah dari grup halaman.');
                return;
            }
            const box = document.getElementById('hiddenGabungIds');
            box.innerHTML = '';
            checked.forEach(id => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'soal_ids[]';
                inp.value = id;
                box.appendChild(inp);
            });
            document.getElementById('aksiGabungInput').value = aksi;
            document.getElementById('formGabungTercentang').submit();
        }

        function kirimAksiGabungSemuaPisah() {
            if (!confirm('Pisahkan semua grup halaman agar tiap soal tampil terpisah?')) return;
            document.getElementById('hiddenGabungIds').innerHTML = '';
            document.getElementById('aksiGabungInput').value = 'pisah_semua';
            document.getElementById('formGabungTercentang').submit();
        }
    </script>
@endsection
