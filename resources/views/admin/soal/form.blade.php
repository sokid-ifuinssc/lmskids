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
            <a href="{{ route('admin.soal.index', ['mk' => $soal->mata_kuliah_id]) }}" class="btn btn-sm btn-outline">
                <i class="ri-arrow-left-line"></i> Kembali ke Bank Soal
            </a>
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

                <!-- Isi Pertanyaan -->
                <div class="form-group" style="margin-top: 1.25rem;">
                    <label for="pertanyaan" class="form-label">
                        Pertanyaan Soal <span class="req">*</span>
                    </label>
                    <textarea name="pertanyaan"
                              id="pertanyaan"
                              class="form-control @error('pertanyaan') is-invalid @enderror"
                              rows="4"
                              placeholder="Tuliskan teks pertanyaan soal..."
                              required>{{ old('pertanyaan', $soal->pertanyaan) }}</textarea>
                    @error('pertanyaan')
                        <div class="invalid">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Gambar soal -->
                <div class="form-group">
                    <label for="gambar_baru" class="form-label">Gambar Soal (Opsional)</label>
                    @if($soal->gambar)
                        <div style="margin-bottom: 0.5rem;">
                            <img src="{{ asset($soal->gambar) }}" alt="Gambar soal saat ini" style="max-width: 260px; border: 1px solid #e2e8f0; border-radius: 8px;">
                            <label class="check"><input type="checkbox" name="hapus_gambar" value="1"> <span>Hapus gambar</span></label>
                        </div>
                    @endif
                    <input type="file" name="gambar_baru" id="gambar_baru" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <div class="form-hint">JPG, PNG, atau WebP, maksimal 2 MB. Untuk soal figural, letakkan pilihan A-E di dalam gambar.</div>
                    @error('gambar_baru') <div class="invalid">{{ $message }}</div> @enderror
                </div>

                <!-- Container Pilihan Ganda -->
                <div id="pgBox" style="{{ old('tipe', $soal->tipe ?? 'pg') === 'essay' ? 'display: none;' : '' }}">
                    <div style="font-weight: 700; font-size: 0.9rem; color: #1e293b; margin: 1.25rem 0 0.75rem; display: flex; align-items: center; gap: 0.35rem;">
                        <i class="ri-list-check-2" style="color: #2f6f4f;"></i> Pilihan Jawaban & Kunci
                    </div>

                    <div class="grid grid-2" style="gap: 1rem;">
                        <div class="form-group mb-2">
                            <label class="form-label">Pilihan A <span class="req">*</span></label>
                            <input type="text" name="opsi_a" class="form-control @error('opsi_a') is-invalid @enderror"
                                   value="{{ old('opsi_a', $soal->opsi_a) }}" placeholder="Isi pilihan A...">
                            @error('opsi_a') <div class="invalid">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group mb-2">
                            <label class="form-label">Pilihan B <span class="req">*</span></label>
                            <input type="text" name="opsi_b" class="form-control @error('opsi_b') is-invalid @enderror"
                                   value="{{ old('opsi_b', $soal->opsi_b) }}" placeholder="Isi pilihan B...">
                            @error('opsi_b') <div class="invalid">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group mb-2">
                            <label class="form-label">Pilihan C <span class="req">*</span></label>
                            <input type="text" name="opsi_c" class="form-control @error('opsi_c') is-invalid @enderror"
                                   value="{{ old('opsi_c', $soal->opsi_c) }}" placeholder="Isi pilihan C...">
                            @error('opsi_c') <div class="invalid">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group mb-2">
                            <label class="form-label">Pilihan D <span class="req">*</span></label>
                            <input type="text" name="opsi_d" class="form-control @error('opsi_d') is-invalid @enderror"
                                   value="{{ old('opsi_d', $soal->opsi_d) }}" placeholder="Isi pilihan D...">
                            @error('opsi_d') <div class="invalid">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group mb-2 khusus-paket">
                            <label class="form-label">Pilihan E</label>
                            <input type="text" name="opsi_e" class="form-control @error('opsi_e') is-invalid @enderror"
                                   value="{{ old('opsi_e', $soal->opsi_e) }}" placeholder="Isi pilihan E (boleh kosong bila hanya 4 opsi)...">
                            @error('opsi_e') <div class="invalid">{{ $message }}</div> @enderror
                        </div>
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
                            <option value="E" class="khusus-paket" {{ strtoupper((string) old('kunci', $soal->kunci)) === 'E' ? 'selected' : '' }}>Pilihan E</option>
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

                <div class="form-group khusus-paket" style="margin-top: 1rem;">
                    <label for="pembahasan" class="form-label">Pembahasan / Dasar Hukum (Opsional)</label>
                    <textarea name="pembahasan" id="pembahasan" rows="3" class="form-control" placeholder="Ditampilkan kepada peserta setelah jadwal ujian berakhir, jika diizinkan.">{{ old('pembahasan', $soal->pembahasan) }}</textarea>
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
    document.getElementById('mata_kuliah_id').addEventListener('change', () => {
        const skd = document.getElementById('mata_kuliah_id').selectedOptions[0]?.dataset.skd === '1';
        if (skd) document.getElementById('bobot').value = 5;
        aturTampilan(true);
    });
    document.getElementById('subtes').addEventListener('change', function () {
        document.getElementById('per_opsi').checked = this.value === 'TKP';
        aturTampilan();
    });
    aturTampilan(true);
    @if(! $isEdit && ! $errors->any())
        if (document.getElementById('subtes').value === 'TKP') { document.getElementById('per_opsi').checked = true; aturTampilan(); }
    @endif
</script>
@endsection
