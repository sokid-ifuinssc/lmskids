@extends('layouts.app')

@php
    $isEdit = $soal->exists;
    $title = $isEdit ? 'Edit Soal' : 'Tambah Soal Baru';
@endphp

@section('title', $title)
@section('page-title')
    <i class="ri-question-line" style="vertical-align: middle; margin-right: 0.35rem; color: #10b981;"></i> {{ $title }}
@endsection
@section('page-subtitle', $isEdit ? 'Perbarui Soal Bank' : 'Simpan Soal ke Bank Soal')

@section('content')
<div style="width: 100%;">
    <div class="card card-accent">
        <div class="card-header">
            <h2>
                <i class="ri-edit-2-line" style="color: #4f46e5;"></i>
                <span>{{ $title }}</span>
            </h2>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                @if($isEdit)
                    <a href="{{ route('admin.soal.preview', $soal) }}" class="btn btn-sm btn-soft">
                        <i class="ri-eye-line"></i> Preview Soal
                    </a>
                @endif
                <a href="{{ route('admin.soal.index', ['mk' => $soal->mata_kuliah_id]) }}" class="btn btn-sm btn-outline">
                    <i class="ri-arrow-left-line"></i> Kembali ke Bank Soal
                </a>
            </div>
        </div>
        <div class="card-body" style="padding: 1.75rem;">
            <form action="{{ $isEdit ? route('admin.soal.update', $soal) : route('admin.soal.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if($ujianId ?? null)
                    <input type="hidden" name="ujian_id" value="{{ $ujianId }}">
                @endif
                @if($isEdit)
                    @method('PUT')
                @endif

                <div class="grid grid-2" style="gap: 1.25rem;">
                    <!-- Mata Kuliah -->
                    <div class="form-group mb-0">
                        <label for="mata_kuliah_id" class="form-label">
                            Mata Kuliah / Paket Tes <span class="req">*</span>
                        </label>
                        <select name="mata_kuliah_id" id="mata_kuliah_id" class="form-select @error('mata_kuliah_id') is-invalid @enderror" required>
                            <option value="">-- Pilih --</option>
                            @foreach($mkList->groupBy('kategori') as $kat => $daftar)
                                <optgroup label="{{ \App\Support\JenisTes::label($kat) }}">
                                    @foreach($daftar as $mk)
                                        <option value="{{ $mk->id }}" data-kategori="{{ $kat }}" data-skd="{{ \App\Support\JenisTes::isSkdCpns($kat) ? '1' : '0' }}" data-subtes="{{ json_encode($mk->daftarSubtes()) }}" {{ old('mata_kuliah_id', $soal->mata_kuliah_id) == $mk->id ? 'selected' : '' }}>
                                            {{ $mk->kode }} - {{ $mk->nama }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('mata_kuliah_id')
                            <div class="invalid">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Tipe Soal (PG vs Essay) -->
                    <div class="form-group mb-0">
                        <label class="form-label">Jenis / Tipe Soal <span class="req">*</span></label>
                        <div class="seg" style="width: 100%; display: flex;">
                            <label style="flex: 1; text-align: center;">
                                <input type="radio" name="tipe" value="pg"
                                       {{ old('tipe', $soal->tipe ?? 'pg') === 'pg' ? 'checked' : '' }}
                                       onchange="toggleSoalType(this.value)">
                                <span style="display: block;">Pilihan Ganda</span>
                            </label>
                            <label style="flex: 1; text-align: center;">
                                <input type="radio" name="tipe" value="essay"
                                       {{ old('tipe', $soal->tipe ?? 'pg') === 'essay' ? 'checked' : '' }}
                                       onchange="toggleSoalType(this.value)">
                                <span style="display: block;">Essay (Kata Kunci)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Khusus paket CPNS / kepemiluan -->
                <div class="khusus-paket grid grid-2" style="gap: 1.25rem; margin-top: 1.25rem;">
                    <div class="form-group mb-0">
                        <label for="subtes" class="form-label">Subtes / Topik <span class="req">*</span></label>
                        <select name="subtes" id="subtes" class="form-select" data-awal="{{ old('subtes', $soal->subtes) }}"></select>
                        @error('subtes') <div class="invalid">{{ $message }}</div> @enderror
                    </div>
                    <div class="form-group mb-0">
                        <label class="form-label">Cara Penilaian</label>
                        <label class="check" style="padding-top: 0.5rem;">
                            <input type="checkbox" name="per_opsi" id="per_opsi" value="1" {{ old('per_opsi', $soal->isBerbobot()) ? 'checked' : '' }} onchange="aturTampilan()">
                            <span>Nilai berbeda untuk tiap opsi (mis. soal TKP)</span>
                        </label>
                    </div>
                </div>

                <!-- Bacaan / Wacana Bersama (seperti Hilal Smart) -->
                <div class="form-group" style="margin-top: 1.25rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.9rem 1rem;">
                    <label for="passage_id" class="form-label">
                        <i class="ri-article-line" style="color: #0284c7;"></i> Bacaan / Wacana Bersama (Opsional)
                    </label>
                    <select name="passage_id" id="passage_id" class="form-select" style="margin-bottom: 0.55rem;" onchange="toggleWacanaBaru()">
                        <option value="">-- Tanpa bacaan / tulis bacaan baru di bawah --</option>
                        @foreach($passageList ?? [] as $p)
                            <option value="{{ $p->id }}" data-mk="{{ $p->mata_kuliah_id }}" {{ old('passage_id', $soal->passage_id) == $p->id ? 'selected' : '' }}>
                                [Bacaan #{{ $p->id }}] {{ $p->cuplikan }}
                            </option>
                        @endforeach
                    </select>
                    <div id="boxWacanaBaru">
                        @include('partials.rich-editor', ['target' => 'wacana_baru'])
                        <textarea name="wacana_baru" id="wacana_baru" class="form-control rich-textarea" rows="3" placeholder="Ketik teks bacaan/paragraf baru (mendukung tebal, tabel, Arab/RTL). Otomatis bisa dipakai ulang untuk soal berikutnya...">{{ old('wacana_baru') }}</textarea>
                    </div>
                    @error('wacana_baru') <div class="invalid">{{ $message }}</div> @enderror
                </div>

                <!-- Isi Pertanyaan -->
                <div class="form-group" style="margin-top: 1.25rem;">
                    <label for="pertanyaan" class="form-label">
                        Pertanyaan Soal <span class="req">*</span>
                    </label>
                    @include('partials.rich-editor', ['target' => 'pertanyaan'])
                    <textarea name="pertanyaan"
                              id="pertanyaan"
                              class="form-control rich-textarea @error('pertanyaan') is-invalid @enderror"
                              rows="4"
                              placeholder="Tuliskan teks pertanyaan soal (gunakan tombol di atas untuk tebal, tabel, daftar, rumus sub/sup, atau teks Arab/RTL)..."
                              required>{{ old('pertanyaan', $soal->pertanyaan) }}</textarea>
                    @error('pertanyaan')
                        <div class="invalid">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Media Soal: Gambar & Video YouTube -->
                <div class="grid grid-2" style="gap: 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.9rem 1rem; margin-bottom: 1rem;">
                    <div class="form-group mb-0">
                        <label for="gambar_baru" class="form-label"><i class="ri-image-add-line" style="color: #10b981;"></i> Gambar Soal (Opsional)</label>
                        @if($soal->gambar)
                            <div style="margin-bottom: 0.5rem;">
                                <img src="{{ asset($soal->gambar) }}" alt="Gambar soal saat ini" style="max-width: 240px; max-height: 140px; border: 1px solid #e2e8f0; border-radius: 8px;">
                                <label class="check"><input type="checkbox" name="hapus_gambar" value="1"> <span>Hapus gambar</span></label>
                            </div>
                        @endif
                        <input type="file" name="gambar_baru" id="gambar_baru" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                        <div class="form-hint">JPG, PNG, WebP, atau GIF, maksimal 4 MB.</div>
                        @error('gambar_baru') <div class="invalid">{{ $message }}</div> @enderror
                    </div>
                    <div class="form-group mb-0">
                        <label for="video_url" class="form-label"><i class="ri-youtube-line" style="color: #dc2626;"></i> Link Video YouTube (Opsional)</label>
                        <input type="url" name="video_url" id="video_url" class="form-control @error('video_url') is-invalid @enderror" value="{{ old('video_url', $soal->video_url) }}" placeholder="https://www.youtube.com/watch?v=...">
                        <div class="form-hint">Tempel link YouTube jika soal menyertakan tayangan video.</div>
                        @error('video_url') <div class="invalid">{{ $message }}</div> @enderror
                    </div>
                </div>

                <!-- Container Pilihan Ganda -->
                <div id="pgBox" style="{{ old('tipe', $soal->tipe ?? 'pg') === 'essay' ? 'display: none;' : '' }}">
                    <div style="font-weight: 700; font-size: 0.9rem; color: #1e293b; margin: 1.25rem 0 0.75rem; display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                        <i class="ri-list-check-2" style="color: #2f6f4f;"></i> Pilihan Jawaban &amp; Kunci
                        <span class="text-xs text-muted" style="font-weight: 400;">(Tiap opsi boleh teks, gambar, atau keduanya)</span>
                    </div>

                    <div class="grid grid-2" style="gap: 1rem;">
                        @foreach(['A' => false, 'B' => false, 'C' => false, 'D' => false, 'E' => true] as $huruf => $opsional)
                            @php
                                $field = 'opsi_' . strtolower($huruf);
                                $imgUrl = $soal->gambarOpsiUrl($huruf);
                            @endphp
                            <div class="form-group mb-2" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.7rem 0.85rem;">
                                <label class="form-label">Pilihan {{ $huruf }} @if($opsional) (Opsional) @else <span class="req">*</span> @endif</label>
                                <input type="text" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror"
                                       value="{{ old($field, $soal->{$field}) }}" placeholder="Isi teks pilihan {{ $huruf }} (atau kosongkan jika pakai gambar)...">
                                @error($field) <div class="invalid">{{ $message }}</div> @enderror

                                <div style="margin-top: 0.5rem;">
                                    <label class="text-xs text-muted" style="display: flex; align-items: center; gap: 0.3rem; margin-bottom: 0.25rem; font-weight: 600;">
                                        <i class="ri-image-line" style="color: #10b981;"></i> Gambar Pilihan {{ $huruf }} (Opsional)
                                    </label>
                                    <input type="file" name="opsi_gambar_baru[{{ $huruf }}]" class="form-control" style="font-size: 0.78rem; padding: 0.35rem 0.55rem;" accept="image/jpeg,image/png,image/webp,image/gif">
                                    @error('opsi_gambar_baru.' . $huruf) <div class="invalid">{{ $message }}</div> @enderror
                                    @if($imgUrl)
                                        <div style="margin-top: 0.4rem; display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                                            <img src="{{ $imgUrl }}" alt="Gambar opsi {{ $huruf }}" style="max-height: 76px; max-width: 160px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff;">
                                            <label class="check text-xs" style="color: #b91c1c;">
                                                <input type="checkbox" name="hapus_opsi_gambar[{{ $huruf }}]" value="1">
                                                <span>Hapus gambar {{ $huruf }}</span>
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="form-group" id="kotakNilaiOpsi" style="margin-top: 0.5rem;">
                        <label class="form-label">Nilai Tiap Opsi (1 sampai 5, masing-masing sekali) <span class="req">*</span></label>
                        <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
                            @foreach(['A', 'B', 'C', 'D', 'E'] as $o)
                                <label style="display: flex; align-items: center; gap: 0.35rem; font-weight: 600;">{{ $o }}
                                    <input type="number" name="bobot_opsi[{{ $o }}]" min="1" max="5" class="form-control" style="width: 72px;" value="{{ old('bobot_opsi.' . $o, $soal->bobot_opsi[$o] ?? '') }}">
                                </label>
                            @endforeach
                        </div>
                        @foreach(array_unique(array_merge($errors->get('bobot_opsi'), ...array_values($errors->get('bobot_opsi.*')))) as $pesan)
                            <div class="invalid">{{ $pesan }}</div>
                        @endforeach
                    </div>

                    <div class="form-group" id="kotakKunci" style="margin-top: 0.5rem;">
                        <label for="kunci" class="form-label">
                            Kunci Jawaban yang Benar <span class="req">*</span>
                        </label>
                        <select name="kunci" id="kunci" class="form-select @error('kunci') is-invalid @enderror" style="max-width: 220px;">
                            <option value="">-- Pilih Kunci Benar --</option>
                            <option value="A" {{ strtoupper((string) old('kunci', $soal->kunci)) === 'A' ? 'selected' : '' }}>Pilihan A</option>
                            <option value="B" {{ strtoupper((string) old('kunci', $soal->kunci)) === 'B' ? 'selected' : '' }}>Pilihan B</option>
                            <option value="C" {{ strtoupper((string) old('kunci', $soal->kunci)) === 'C' ? 'selected' : '' }}>Pilihan C</option>
                            <option value="D" {{ strtoupper((string) old('kunci', $soal->kunci)) === 'D' ? 'selected' : '' }}>Pilihan D</option>
                            <option value="E" {{ strtoupper((string) old('kunci', $soal->kunci)) === 'E' ? 'selected' : '' }}>Pilihan E</option>
                        </select>
                        @error('kunci') <div class="invalid">{{ $message }}</div> @enderror
                    </div>
                </div>

                <!-- Container Essay -->
                <div id="essayBox" style="{{ old('tipe', $soal->tipe ?? 'pg') === 'essay' ? '' : 'display: none;' }}">
                    <div style="font-weight: 700; font-size: 0.9rem; color: #1e293b; margin: 1.25rem 0 0.5rem; display: flex; align-items: center; gap: 0.35rem;">
                        <i class="ri-key-fill" style="color: #f59e0b;"></i> Kata Kunci Penilaian Otomatis Essay
                    </div>

                    <div class="form-group">
                        <label for="kata_kunci" class="form-label">
                            Daftar Kata Kunci <span class="req">*</span>
                        </label>
                        <textarea name="kata_kunci"
                                  id="kata_kunci"
                                  class="form-control @error('kata_kunci') is-invalid @enderror"
                                  rows="3"
                                  placeholder="Contoh: internet, privasi, keamanan, enkripsi, autentikasi">{{ old('kata_kunci', $soal->kata_kunci) }}</textarea>
                        <div class="form-hint">
                            Pisahkan setiap kata kunci dengan koma (,). Sistem akan otomatis menghitung persentase kata kunci yang terkandung dalam jawaban mahasiswa untuk menghasilkan poin skor. Dosen juga tetap dapat mengoreksi/menyesuaikan nilai secara manual.
                        </div>
                        @error('kata_kunci') <div class="invalid">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="form-group" style="margin-top: 1rem;">
                    <label for="pembahasan" class="form-label">Pembahasan / Dasar Hukum (Opsional)</label>
                    @include('partials.rich-editor', ['target' => 'pembahasan'])
                    <textarea name="pembahasan" id="pembahasan" rows="3" class="form-control rich-textarea" placeholder="Ditampilkan kepada peserta setelah jadwal ujian berakhir, jika diizinkan.">{{ old('pembahasan', $soal->pembahasan) }}</textarea>
                </div>

                <!-- Bobot Poin -->
                <div class="form-group" id="kotakBobot" style="margin-top: 1rem;">
                    <label for="bobot" class="form-label">
                        Bobot Poin Soal <span class="req">*</span>
                    </label>
                    <input type="number"
                           name="bobot"
                           id="bobot"
                           class="form-control @error('bobot') is-invalid @enderror"
                           value="{{ old('bobot', $soal->bobot ?? 10) }}"
                           min="1"
                           max="100"
                           style="max-width: 160px;"
                           required>
                    <div class="form-hint">Poin maksimal yang diperoleh jika soal dijawab dengan benar sempurna.</div>
                    @error('bobot') <div class="invalid">{{ $message }}</div> @enderror
                </div>

                @if(! $isEdit)
                    <div style="margin-top: 1.25rem;">
                        <label class="check">
                            <input type="checkbox" name="lagi" value="1" {{ old('lagi') ? 'checked' : '' }}>
                            <span>Simpan dan langsung tambah soal berikutnya</span>
                        </label>
                    </div>
                @endif

                <div style="margin-top: 2rem; display: flex; gap: 0.75rem;">
                    <button type="submit" class="btn btn-primary btn-lg" style="flex: 1;">
                        <i class="ri-save-line"></i> {{ $isEdit ? 'Perbarui Soal' : 'Simpan ke Bank Soal' }}
                    </button>
                    <a href="{{ route('admin.soal.index', ['mk' => $soal->mata_kuliah_id]) }}" class="btn btn-outline btn-lg">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function toggleSoalType(val) {
        document.getElementById('pgBox').style.display = (val === 'pg') ? 'block' : 'none';
        document.getElementById('essayBox').style.display = (val === 'essay') ? 'block' : 'none';
    }
</script>
<script>
    // Sesuaikan isian dengan jenis bank soal (mata kuliah, CPNS, atau kepemiluan)
    function aturTampilan(isiUlang = false) {
        const pilih = document.getElementById('mata_kuliah_id').selectedOptions[0];
        const kategori = pilih?.dataset.kategori ?? 'kuliah';
        const paket = kategori !== 'kuliah';
        const subtes = document.getElementById('subtes');
        const perOpsi = document.getElementById('per_opsi');

        if (isiUlang) {
            subtes.innerHTML = '';
            JSON.parse(pilih?.dataset.subtes || '[]').forEach(n => subtes.add(new Option(n, n, false, n === subtes.dataset.awal)));
        }
        document.querySelectorAll('.khusus-paket').forEach(el => el.style.display = paket ? '' : 'none');
        document.querySelector('input[name=tipe][value=essay]').closest('label').style.display = paket ? 'none' : '';
        subtes.disabled = perOpsi.disabled = !paket;
        if (paket) {
            document.querySelector('input[name=tipe][value=pg]').checked = true;
            toggleSoalType('pg');
        }
        const berbobot = paket && perOpsi.checked;
        document.getElementById('kotakNilaiOpsi').style.display = berbobot ? '' : 'none';
        document.getElementById('kotakKunci').style.display = berbobot ? 'none' : '';
        document.getElementById('kotakBobot').style.display = berbobot ? 'none' : '';
    }
    function filterPassages() {
        const mkId = document.getElementById('mata_kuliah_id')?.value || '';
        const sel = document.getElementById('passage_id');
        if (!sel) return;
        Array.from(sel.options).forEach(opt => {
            if (!opt.value) return;
            const match = !mkId || String(opt.dataset.mk) === String(mkId);
            opt.hidden = !match;
            if (!match && opt.selected) sel.value = '';
        });
        toggleWacanaBaru();
    }
    function toggleWacanaBaru() {
        const hasExisting = Boolean(document.getElementById('passage_id')?.value);
        const box = document.getElementById('boxWacanaBaru');
        if (box) box.style.display = hasExisting ? 'none' : '';
    }
    document.getElementById('mata_kuliah_id').addEventListener('change', () => {
        const skd = document.getElementById('mata_kuliah_id').selectedOptions[0]?.dataset.skd === '1';
        if (skd) document.getElementById('bobot').value = 5;
        aturTampilan(true);
        filterPassages();
    });
    document.getElementById('subtes').addEventListener('change', function () {
        document.getElementById('per_opsi').checked = this.value === 'TKP';
        aturTampilan();
    });
    aturTampilan(true);
    filterPassages();
    @if(! $isEdit && ! $errors->any())
        if (document.getElementById('subtes').value === 'TKP') { document.getElementById('per_opsi').checked = true; aturTampilan(); }
    @endif
</script>
@endsection
