@extends('layouts.app')

@section('title', 'Bank Soal')
@section('page-title')
    <i class="ri-questionnaire-fill" style="vertical-align: middle; margin-right: 0.35rem; color: #10b981;"></i> Kelola Bank Soal
@endsection
@section('page-subtitle', 'Bank Soal Pilihan Ganda & Essay per Mata Kuliah')

@section('content')
    @php $isPaket = $kategori !== 'kuliah'; @endphp
    <!-- Jenis bank soal -->
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1rem;">
        @foreach(\App\Support\JenisTes::semuaLabel() as $kat => $labelKat)
            <a href="{{ route('admin.soal.index', ['kategori' => $kat]) }}" class="btn btn-sm {{ $kategori === $kat ? 'btn-primary' : 'btn-outline' }}">{{ $labelKat }}</a>
        @endforeach
    </div>

    <!-- Quick Mata Kuliah Filter Chips -->
    @if($mkList->count() > 0)
        <div style="display: flex; gap: 0.5rem; overflow-x: auto; padding-bottom: 0.6rem; margin-bottom: 1rem; align-items: center;">
            <span style="font-size: 0.78rem; font-weight: 700; color: #64748b; white-space: nowrap; text-transform: uppercase;">
                <i class="ri-folder-shared-line" style="color: #10b981;"></i> {{ $isPaket ? 'Paket' : 'Mata Kuliah' }}:
            </span>
            <a href="{{ route('admin.soal.index', ['kategori' => $kategori, 'tipe' => request('tipe'), 'q' => request('q')]) }}"
               class="btn btn-xs {{ !request('mk') ? 'btn-primary' : 'btn-outline' }}"
               style="border-radius: 20px; padding: 0.3rem 0.85rem; font-size: 0.78rem; white-space: nowrap;">
                Semua ({{ $mkList->sum('soal_count') }})
            </a>
            @foreach($mkList as $mk)
                <a href="{{ route('admin.soal.index', ['mk' => $mk->id, 'tipe' => request('tipe'), 'q' => request('q')]) }}"
                   class="btn btn-xs {{ request('mk') == $mk->id ? 'btn-primary' : 'btn-outline' }}"
                   style="border-radius: 20px; padding: 0.3rem 0.85rem; font-size: 0.78rem; white-space: nowrap;">
                    {{ $mk->nama }} ({{ $mk->soal_count }})
                </a>
            @endforeach
        </div>
    @endif

    <!-- Action Bar & Filters -->
    <div class="card card-accent" style="margin-bottom: 1.5rem;">
        <div class="card-body" style="padding: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <!-- Filter Form -->
                <form action="{{ route('admin.soal.index') }}" method="GET" class="filters">
                    <input type="hidden" name="kategori" value="{{ $kategori }}">
                    @if($isPaket)
                        <select name="subtes" class="form-select" onchange="this.form.submit()">
                            <option value="">-- Semua Subtes/Topik --</option>
                            @foreach($mkList->when(request('mk'), fn ($l) => $l->where('id', request('mk')))->flatMap->daftarSubtes()->unique() as $n)
                                <option value="{{ $n }}" {{ request('subtes') === $n ? 'selected' : '' }}>{{ $n }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select name="mk" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Semua {{ $isPaket ? 'Paket' : 'Mata Kuliah' }} --</option>
                        @foreach($mkList as $mk)
                            <option value="{{ $mk->id }}" {{ request('mk') == $mk->id ? 'selected' : '' }}>
                                {{ $mk->kode }} - {{ $mk->nama }}
                            </option>
                        @endforeach
                    </select>

                    @if(!$isPaket)
                        <select name="tipe" class="form-select" onchange="this.form.submit()">
                            <option value="">-- Semua Tipe --</option>
                            <option value="pg" {{ request('tipe') === 'pg' ? 'selected' : '' }}>Pilihan Ganda (PG)</option>
                            <option value="essay" {{ request('tipe') === 'essay' ? 'selected' : '' }}>Essay</option>
                        </select>
                    @endif

                    <select name="status_pakai" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Semua Status Pakai --</option>
                        <option value="belum" {{ request('status_pakai') === 'belum' ? 'selected' : '' }}>Belum Dipakai di Ujian</option>
                        <option value="sudah" {{ request('status_pakai') === 'sudah' ? 'selected' : '' }}>Sudah Dipakai di Ujian</option>
                    </select>

                    <div class="search">
                        <i class="ri-search-line"></i>
                        <input type="text" name="q" class="form-control" placeholder="Cari pertanyaan..." value="{{ request('q') }}">
                    </div>

                    <button type="submit" class="btn btn-sm btn-outline">Filter</button>
                    <a href="{{ route('admin.soal.index', ['kategori' => $kategori]) }}" class="btn btn-sm btn-ghost">Reset</a>
                </form>

                <!-- Action Buttons -->
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <a href="{{ route('admin.soal.template', array_filter(['tipe' => $isPaket ? $kategori : (request('tipe') === 'essay' ? 'essay' : 'pg'), 'mk' => $isPaket ? request('mk') : null])) }}" class="btn btn-outline btn-sm" title="Download Template Excel">
                        <i class="ri-file-download-line" style="color: #0284c7;"></i> Template Excel
                    </a>
                    <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('modalImportSoal').showModal()">
                        <i class="ri-file-excel-2-line" style="color: #10b981;"></i> Import Excel
                    </button>
                    <div style="position: relative; display: inline-block;">
                        <a href="{{ route('admin.soal.export', ['tipe' => request('tipe', 'pg'), 'mk' => request('mk'), 'kategori' => $kategori, 'subtes' => request('subtes')]) }}" class="btn btn-outline btn-sm" title="Export Soal Sesuai Filter">
                            <i class="ri-download-2-line"></i> Export Excel
                        </a>
                    </div>
                    <a href="{{ route('admin.soal.create', array_filter(['mk' => request('mk'), 'kategori' => $kategori])) }}" class="btn btn-primary btn-sm">
                        <i class="ri-add-line"></i> Tambah Soal Baru
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Table of Bank Soal -->
    <div class="card card-accent-blue">
        <div class="card-header">
            <h2>
                <i class="ri-folder-open-line" style="color: #2f6f4f;"></i>
                <span>Daftar Soal di Bank (Total: {{ $soal->total() }})</span>
            </h2>

            <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                <button type="button" id="btnHapusTerpilih" class="btn btn-danger btn-sm" style="display: none;" onclick="submitBulkDelete()">
                    <i class="ri-delete-bin-line"></i> Hapus yang Dicentang
                </button>
                @if($soal->total() > 0)
                    <button type="button" class="btn btn-outline btn-sm" style="color: #ef4444; border-color: #fca5a5;" onclick="confirmDeleteAllSoal()">
                        <i class="ri-delete-bin-7-line"></i> Hapus Semua Soal{{ request('mk') || request('tipe') || request('q') || request('subtes') ? ' (Sesuai Filter)' : '' }}
                    </button>
                @endif
            </div>
        </div>

        <form id="formBulkDelete" action="{{ route('admin.soal.bulk-destroy') }}" method="POST">
            @csrf
            @method('DELETE')
            <input type="hidden" name="all" id="soalDeleteAllInput" value="0">
            <input type="hidden" name="mk" value="{{ request('mk') }}">
            <input type="hidden" name="tipe" value="{{ request('tipe') }}">
            <input type="hidden" name="q" value="{{ request('q') }}">
            <input type="hidden" name="kategori" value="{{ $kategori }}">
            <input type="hidden" name="subtes" value="{{ request('subtes') }}">
        </form>

            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th style="width: 35px; text-align: center;">
                                <input type="checkbox" id="checkAll" onclick="toggleSelectAll(this)">
                            </th>
                            <th style="width: 45px;">NO</th>
                            <th style="width: 140px;">MATA KULIAH</th>
                            <th style="width: 90px;">TIPE</th>
                            <th>PERTANYAAN & KUNCI / KATA KUNCI</th>
                            <th style="width: 80px; text-align: center;">BOBOT</th>
                            <th style="width: 100px; text-align: center;">DI UJIAN</th>
                            <th style="width: 90px; text-align: right;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($soal as $idx => $s)
                            <tr>
                                <td style="text-align: center;">
                                    <input type="checkbox" name="ids[]" value="{{ $s->id }}" class="check-item" form="formBulkDelete" onchange="checkSelection()">
                                </td>
                                <td>{{ $soal->firstItem() + $idx }}</td>
                                <td>
                                    <span class="badge" style="background: #e2e8f0; font-weight: 600;">
                                        {{ $s->mataKuliah->kode ?? '-' }}
                                    </span>
                                    <div class="text-xs text-muted" style="margin-top: 2px;">{{ $s->mataKuliah->nama ?? '-' }}</div>
                                    @if($s->subtes)<span class="badge badge-green" style="margin-top: 3px;">{{ $s->subtes }}</span>@endif
                                </td>
                                <td>
                                    <span class="badge {{ $s->isPg() ? 'badge-blue' : 'badge-amber' }}">
                                        {{ $s->tipe_label }}
                                    </span>
                                </td>
                                <td>
                                    @if($s->passage)
                                        <div class="text-xs" style="margin-bottom: 0.3rem; color: #0369a1; font-weight: 600;">
                                            <i class="ri-article-line"></i> Bacaan #{{ $s->passage_id }}: {{ Str::limit($s->passage->cuplikan, 65) }}
                                        </div>
                                    @endif
                                    <div class="soal-html" style="font-weight: 600; color: #1e293b; margin-bottom: 0.35rem;">
                                        {!! \App\Support\HtmlSoal::render($s->pertanyaan) !!}
                                    </div>
                                    @if($s->gambar || $s->video_url)
                                        <div style="display: flex; gap: 0.35rem; flex-wrap: wrap; margin-bottom: 0.35rem;">
                                            @if($s->gambar)<span class="badge badge-green" style="font-size: 0.68rem;"><i class="ri-image-line"></i> Gambar</span>@endif
                                            @if($s->video_url)<span class="badge badge-red" style="font-size: 0.68rem;"><i class="ri-youtube-line"></i> Video</span>@endif
                                        </div>
                                    @endif

                                    @if($s->isPg())
                                        <div style="display: flex; flex-wrap: wrap; gap: 0.45rem; font-size: 0.78rem; align-items: center;">
                                            @foreach($s->opsi() as $opt => $teks)
                                                @php $optImg = $s->gambarOpsiUrl($opt); @endphp
                                                <span style="display: inline-flex; align-items: center; gap: 0.25rem; color: {{ strtoupper((string) $s->kunci) === $opt ? '#166534; font-weight: 700;' : '#64748b;' }}">
                                                    {{ $opt }}:
                                                    @if(trim((string) $teks) !== '')
                                                        {{ Str::limit(\App\Support\HtmlSoal::ringkas($teks, 40), 40) }}
                                                    @endif
                                                    @if($optImg)
                                                        <img src="{{ $optImg }}" alt="Opsi {{ $opt }}" style="height: 26px; width: auto; border-radius: 4px; border: 1px solid #cbd5e1; vertical-align: middle;">
                                                    @endif
                                                    {{ $s->isBerbobot() ? ' (' . $s->bobot_opsi[$opt] . ')' : '' }}
                                                </span>
                                                @if(! $loop->last) &bull; @endif
                                            @endforeach
                                        </div>
                                        <div class="text-xs" style="color: #166534; font-weight: 600; margin-top: 0.25rem;">
                                            {{ $s->isBerbobot() ? 'Nilai per opsi (tanpa kunci)' : 'Kunci Jawaban: [' . strtoupper((string) $s->kunci) . ']' }}
                                        </div>
                                    @else
                                        <div class="text-xs" style="background: #fef3c7; color: #92400e; padding: 0.25rem 0.5rem; border-radius: 6px; display: inline-block;">
                                            Kata Kunci: {{ $s->kata_kunci }}
                                        </div>
                                    @endif
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge" style="background: #f1f5f9; font-weight: 700;">{{ $s->bobot }}</span>
                                </td>
                                <td style="text-align: center;">
                                    @if($s->ujian_count > 0)
                                        <span class="badge badge-amber" title="{{ $s->ujian->pluck('judul')->join(', ') }}">{{ $s->ujian_count }} Ujian</span>
                                        <div class="text-xs text-muted" style="margin-top: 2px; max-width: 120px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $s->ujian->pluck('kode')->join(', ') }}">
                                            {{ $s->ujian->pluck('kode')->join(', ') }}
                                        </div>
                                    @else
                                        <span class="badge badge-green" style="font-size: 0.68rem;">Belum</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <div class="actions">
                                        <a href="{{ route('admin.soal.preview', $s) }}" class="btn-icon" title="Preview &amp; Coba Soal">
                                            <i class="ri-eye-line" style="color: #0284c7;"></i>
                                        </a>
                                        <a href="{{ route('admin.soal.edit', $s) }}" class="btn-icon" title="Edit Soal">
                                            <i class="ri-edit-line" style="color: #ea580c;"></i>
                                        </a>
                                        <form action="{{ route('admin.soal.destroy', $s) }}" method="POST" onsubmit="return confirm('Hapus soal ini dari bank soal?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-icon danger" title="Hapus Soal">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="empty">
                                    <i class="ri-inbox-line" style="font-size: 2.5rem; color: #cbd5e1; display: block; margin-bottom: 0.5rem;"></i>
                                    Belum ada soal pada bank soal. Tambahkan soal baru atau import dari Excel.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @if($soal->hasPages())
            <div class="pager">
                <div class="info">
                    Menampilkan {{ $soal->firstItem() }} - {{ $soal->lastItem() }} dari {{ $soal->total() }} soal
                </div>
                {{ $soal->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Import Data Soal Excel Sesuai Referensi Screenshot media_1791971023280.png -->
    <dialog class="modal modal-lg" id="modalImportSoal">
        <div class="modal-header">
            <h3><i class="ri-file-excel-fill" style="color: #10b981;"></i> Import Soal dari Excel</h3>
            <button type="button" class="btn-icon" onclick="this.closest('dialog').close()">&times;</button>
        </div>
        <form action="{{ route('admin.soal.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body">
                <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1.25rem;">
                    Upload file Excel berisi daftar soal untuk dimasukkan ke dalam Bank Soal secara otomatis.
                </p>

                <div class="grid grid-2" style="gap: 1rem; margin-bottom: 1.25rem;">
                    <div class="form-group mb-0">
                        <label class="form-label">{{ $isPaket ? 'Pilih Paket Tujuan' : 'Pilih Mata Kuliah Tujuan' }} <span class="req">*</span></label>
                        <select name="mata_kuliah_id" id="importMkSelect" class="form-select" onchange="updateTemplateLink()" required>
                            <option value="">-- Pilih --</option>
                            @foreach($mkList as $mk)
                                <option value="{{ $mk->id }}" {{ request('mk') == $mk->id ? 'selected' : '' }}>
                                    {{ $mk->kode }} - {{ $mk->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label class="form-label">Tipe Soal yang Di-import <span class="req">*</span></label>
                        <select name="tipe" id="importTipe" class="form-select" onchange="updateImportFormat(this.value)" required>
                            @if($isPaket)
                                <option value="paket">Pilihan Ganda {{ \App\Support\JenisTes::isSkdCpns($kategori) ? 'Berbobot / Ambang Batas' : 'per Topik' }}</option>
                            @else
                                <option value="pg">Pilihan Ganda (PG)</option>
                                <option value="essay">Essay (Kata Kunci)</option>
                            @endif
                        </select>
                    </div>
                </div>

                <!-- Format File Excel yang Diperlukan (Sesuai Referensi) -->
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 1rem; margin-bottom: 1.25rem;">
                    <div style="font-weight: 600; font-size: 0.82rem; color: #166534; margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.35rem;">
                        <i class="ri-lightbulb-line"></i> Format Kolom Excel yang Diperlukan:
                    </div>
                    @if($isPaket)
                        <div class="code-tags">
                            @foreach(['subtes', 'pertanyaan', 'a', 'b', 'c', 'd', 'e', 'kunci', 'bobot', 'nilai_a ... nilai_e', 'pembahasan'] as $kol)<code>{{ $kol }}</code>@endforeach
                        </div>
                        <div class="text-xs" style="color: #166534; margin-top: 0.5rem;">Jika ada baris yang salah, tidak ada soal yang disimpan dan nomor barisnya ditampilkan.</div>
                    @endif
                    <div id="formatPillsPG" class="code-tags" style="{{ $isPaket ? 'display: none;' : '' }}">
                        <code>pertanyaan</code>
                        <code>gambar (opsional)</code>
                        <code>a</code>
                        <code>gambar_a</code>
                        <code>b</code>
                        <code>gambar_b</code>
                        <code>c</code>
                        <code>gambar_c</code>
                        <code>d</code>
                        <code>gambar_d</code>
                        <code>e</code>
                        <code>gambar_e</code>
                        <code>kunci</code>
                        <code>bobot</code>
                        <code>wacana</code>
                        <code>video_url</code>
                    </div>
                    <div id="formatPillsEssay" class="code-tags" style="display: none;">
                        <code>pertanyaan</code>
                        <code>gambar (opsional)</code>
                        <code>kata_kunci</code>
                        <code>bobot</code>
                        <code>wacana (opsional)</code>
                        <code>video_url (opsional)</code>
                    </div>
                    <div class="text-xs" style="color: #166534; margin-top: 0.5rem;">
                        <i class="ri-image-add-line"></i> <strong>Dukung gambar tersemat di Excel (<code>.xlsx</code>):</strong> sisipkan gambar langsung ke sel <code>pertanyaan</code> / <code>gambar</code> maupun ke kolom <code>a–e</code> / <code>gambar_a–gambar_e</code> (opsi jawaban boleh gambar saja tanpa teks). Maks. 15 MB per file Excel.
                    </div>
                </div>

                <!-- Drag & Drop Upload Zone -->
                <div class="dropzone" id="dropzoneSoal" onclick="document.getElementById('fileSoal').click()">
                    <i class="ri-folder-upload-fill" style="color: #f59e0b; font-size: 3rem;"></i>
                    <div style="font-weight: 700; color: #1e293b; margin-top: 0.5rem; font-size: 1.05rem;">
                        Drag & Drop atau Klik untuk Upload
                    </div>
                    <div class="text-xs text-muted" style="margin-top: 0.25rem;">Format didukung: .xlsx atau .xls (Maks 15MB, mendukung gambar tersemat di .xlsx)</div>
                    <div class="fname" id="fileSoalName"></div>
                    <input type="file" name="file" id="fileSoal" accept=".xlsx,.xls,.csv" required onchange="displayFilename(this, 'fileSoalName')">
                </div>

                <!-- Opsi Cegah Duplikat -->
                <div style="margin-top: 1rem; padding: 0.65rem 0.9rem; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px;">
                    <label class="check text-xs" style="color: #92400e;">
                        <input type="checkbox" name="lewati_duplikat" value="1">
                        <span><strong>Lewati soal duplikat</strong> jika teks pertanyaan sama persis dengan yang sudah ada di kategori ini (Paket 1/2/dst.)</span>
                    </label>
                </div>

                <!-- Download Template Button -->
                <div style="margin-top: 1.25rem; display: flex; gap: 0.75rem; justify-content: center;">
                    <a id="btnDownloadTemplate" href="{{ route('admin.soal.template', array_filter(['tipe' => $isPaket ? $kategori : 'pg', 'mk' => $isPaket ? request('mk') : null])) }}" class="btn btn-outline btn-sm">
                        <i class="ri-download-cloud-2-line"></i> Download Template Excel
                    </a>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="this.closest('dialog').close()">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="ri-upload-2-line"></i> Upload & Proses Import
                </button>
            </div>
        </form>
    </dialog>

    <script>
        function toggleSelectAll(master) {
            const items = document.querySelectorAll('.check-item');
            items.forEach(cb => cb.checked = master.checked);
            checkSelection();
        }

        function checkSelection() {
            const checked = document.querySelectorAll('.check-item:checked');
            const btn = document.getElementById('btnHapusTerpilih');
            if (checked.length > 0) {
                btn.style.display = 'inline-flex';
                btn.innerHTML = `<i class="ri-delete-bin-line"></i> Hapus (${checked.length}) Soal`;
            } else {
                btn.style.display = 'none';
            }
        }

        function submitBulkDelete() {
            const checked = document.querySelectorAll('.check-item:checked');
            if (checked.length === 0) return;
            if (confirm(`Yakin ingin menghapus ${checked.length} soal yang dicentang?`)) {
                document.getElementById('soalDeleteAllInput').value = '0';
                document.getElementById('formBulkDelete').submit();
            }
        }

        function confirmDeleteAllSoal() {
            const filterInfo = "{{ request('mk') || request('tipe') || request('q') || request('subtes') ? 'sesuai filter saat ini' : 'di bank soal ' . \App\Support\JenisTes::label($kategori) }}";
            if (confirm(`PERINGATAN: Yakin ingin menghapus SEMUA soal ${filterInfo}?\n\nTindakan ini tidak dapat dibatalkan.`)) {
                document.getElementById('soalDeleteAllInput').value = '1';
                document.getElementById('formBulkDelete').submit();
            }
        }

        function updateTemplateLink() {
            const btnTpl = document.getElementById('btnDownloadTemplate');
            if (!btnTpl) return;
            @if($isPaket)
                const base = "{{ route('admin.soal.template', $kategori) }}";
                const mk = document.getElementById('importMkSelect')?.value || '';
                btnTpl.href = mk ? `${base}?mk=${encodeURIComponent(mk)}` : base;
            @else
                const tipe = document.getElementById('importTipe')?.value || 'pg';
                btnTpl.href = tipe === 'essay'
                    ? "{{ route('admin.soal.template', 'essay') }}"
                    : "{{ route('admin.soal.template', 'pg') }}";
            @endif
        }

        function updateImportFormat(val) {
            const pgPills = document.getElementById('formatPillsPG');
            const essayPills = document.getElementById('formatPillsEssay');

            if (val === 'essay') {
                if (pgPills) pgPills.style.display = 'none';
                if (essayPills) essayPills.style.display = 'flex';
            } else if (val === 'pg') {
                if (pgPills) pgPills.style.display = 'flex';
                if (essayPills) essayPills.style.display = 'none';
            }
            updateTemplateLink();
        }

        function displayFilename(input, targetId) {
            if (input.files && input.files[0]) {
                document.getElementById(targetId).textContent = '📄 ' + input.files[0].name;
            }
        }

        @if(request()->boolean('import'))
            document.addEventListener('DOMContentLoaded', () => {
                updateTemplateLink();
                document.getElementById('modalImportSoal')?.showModal();
            });
        @endif
    </script>
@endsection
