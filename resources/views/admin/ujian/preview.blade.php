@extends('layouts.app')

@section('title', 'Pratinjau Ujian: ' . $ujian->judul)
@section('page-title')
    <i class="ri-eye-line" style="vertical-align: middle; margin-right: 0.35rem; color: #0284c7;"></i> Pratinjau Ujian
@endsection
@section('page-subtitle', $ujian->judul . ' (' . $ujian->kode . ') — Simulasi Tampilan Peserta')

@section('content')
    <!-- Toolbar Pratinjau -->
    <div class="card" style="margin-bottom: 1.25rem; border-left: 4px solid #0284c7;">
        <div class="card-body" style="padding: 0.9rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <span class="badge badge-blue"><i class="ri-play-circle-line"></i> Simulasi Admin (Tidak Disimpan)</span>
                <span class="badge" style="background: #f1f5f9;">{{ $soalList->count() }} Soal &bull; {{ count($halamanList) }} Halaman</span>
                <span class="badge badge-green">Durasi: {{ $ujian->durasi }} menit</span>
            </div>
            <div style="display: flex; gap: 0.45rem; flex-wrap: wrap; align-items: center;">
                <a href="{{ route('admin.ujian.preview', ['ujian' => $ujian, 'mode' => 'interaktif', 'kunci' => $tampilkanKunci ? 1 : 0]) }}"
                   class="btn btn-sm {{ $mode === 'interaktif' ? 'btn-primary' : 'btn-outline' }}">
                    <i class="ri-pages-line"></i> Per Halaman
                </a>
                <a href="{{ route('admin.ujian.preview', ['ujian' => $ujian, 'mode' => 'all', 'kunci' => $tampilkanKunci ? 1 : 0]) }}"
                   class="btn btn-sm {{ $mode === 'all' ? 'btn-primary' : 'btn-outline' }}">
                    <i class="ri-file-list-3-line"></i> Semua Soal
                </a>
                <a href="{{ route('admin.ujian.preview', ['ujian' => $ujian, 'mode' => $mode, 'kunci' => $tampilkanKunci ? 0 : 1]) }}"
                   class="btn btn-sm {{ $tampilkanKunci ? 'btn-green' : 'btn-outline' }}">
                    <i class="ri-key-2-line"></i> {{ $tampilkanKunci ? 'Sembunyikan Kunci' : 'Tampilkan Kunci' }}
                </a>
                <a href="{{ route('admin.ujian.soal', $ujian) }}" class="btn btn-sm btn-outline">
                    <i class="ri-arrow-left-line"></i> Kembali ke Kelola Soal
                </a>
            </div>
        </div>
    </div>

    @if($soalList->isEmpty())
        <div class="card">
            <div class="card-body empty" style="padding: 3rem 1rem;">
                <i class="ri-inbox-line" style="font-size: 2.5rem; color: #cbd5e1; display: block; margin-bottom: 0.5rem;"></i>
                Belum ada soal yang terpasang di ujian ini. Tambahkan soal terlebih dahulu di menu <strong>Kelola Soal Ujian</strong>.
            </div>
        </div>
    @else
        <div style="display: grid; grid-template-columns: {{ $mode === 'interaktif' ? '1fr 290px' : '1fr' }}; gap: 1.25rem; align-items: start;">
            <div>
                @foreach($halamanList as $pIdx => $hal)
                    @php
                        $jmlDiHalaman = count($hal['items']);
                        $noAwal = $hal['items'][0]['nomor'];
                        $noAkhir = $hal['items'][$jmlDiHalaman - 1]['nomor'];
                        $prevPassageId = null;
                    @endphp
                    <div class="pv-page" id="pv-page-{{ $pIdx }}" style="{{ $mode === 'interaktif' && $pIdx > 0 ? 'display: none;' : '' }}">
                        @if($jmlDiHalaman > 1)
                            <div class="alert" style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; margin-bottom: 0.85rem;">
                                <i class="ri-pages-line" style="color: #0284c7;"></i>
                                <div>
                                    <strong>Halaman {{ $pIdx + 1 }} &mdash; Soal No. {{ $noAwal }} s.d. {{ $noAkhir }}</strong>
                                    ({{ $jmlDiHalaman }} soal tampil bersamaan dalam satu halaman)
                                </div>
                            </div>
                        @endif

                        @foreach($hal['items'] as $item)
                            @php
                                $idx = $item['idx'];
                                $s = $item['soal'];
                            @endphp
                            <div class="card card-accent" id="pv-card-{{ $idx }}" style="margin-bottom: 1rem;">
                                <div class="card-body" style="padding: 1.4rem 1.6rem;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.9rem; padding-bottom: 0.65rem; border-bottom: 1px solid #f1f5f9; flex-wrap: wrap; gap: 0.5rem;">
                                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                            <strong style="font-size: 1.05rem; color: #5f1223;">Soal No. {{ $item['nomor'] }}</strong>
                                            <span class="text-xs text-muted">/ {{ $soalList->count() }}</span>
                                            <span class="badge {{ $s->isPg() ? 'badge-blue' : 'badge-amber' }}">{{ $s->subtes ?: $s->tipe_label }}</span>
                                        </div>
                                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                                            <span class="badge" style="background: #f1f5f9;">Bobot {{ $s->bobot }}</span>
                                            <a href="{{ route('admin.soal.edit', $s) }}" class="btn-icon" title="Edit soal ini">
                                                <i class="ri-edit-line" style="color: #ea580c;"></i>
                                            </a>
                                        </div>
                                    </div>

                                    @if($s->passage && (int) $s->passage_id !== $prevPassageId)
                                        <div class="passage-box soal-html">
                                            {!! \App\Support\HtmlSoal::render($s->passage->content) !!}
                                        </div>
                                        @php $prevPassageId = (int) $s->passage_id; @endphp
                                    @endif

                                    <div class="soal-html" style="font-size: 1.02rem; line-height: 1.65; color: #1e293b; margin-bottom: 1.2rem; font-weight: 500;">
                                        {!! \App\Support\HtmlSoal::render($s->pertanyaan) !!}
                                        @include('partials.gambar-soal')
                                    </div>

                                    @if($s->isPg())
                                        <div class="pv-opts" data-soal-idx="{{ $idx }}">
                                            @foreach($s->opsi() as $opt => $text)
                                                @php
                                                    $optImg = $s->gambarOpsiUrl($opt);
                                                    $isKey = !$s->isBerbobot() && strtoupper((string) $s->kunci) === $opt;
                                                @endphp
                                                <label class="pv-opt-item"
                                                       onclick="pilihOpsiUjianPreview(this, {{ $idx }})"
                                                       style="display: flex; align-items: flex-start; gap: 0.7rem; padding: 0.7rem 0.9rem; border: 1px solid {{ $tampilkanKunci && $isKey ? '#22c55e' : '#cbd5e1' }}; background: {{ $tampilkanKunci && $isKey ? '#f0fdf4' : '#fff' }}; border-radius: 10px; margin-bottom: 0.45rem; cursor: pointer;">
                                                    <input type="radio" name="pv_jwb_{{ $s->id }}" value="{{ $opt }}" style="display: none;">
                                                    <span class="pv-circle" style="width: 28px; height: 28px; border-radius: 50%; border: 2px solid #94a3b8; display: grid; place-items: center; font-weight: 700; font-size: 0.8rem; flex-shrink: 0;">{{ $opt }}</span>
                                                    <div class="soal-html" style="flex: 1; font-size: 0.94rem; color: #334155;">
                                                        @if(trim((string) $text) !== '')
                                                            {!! \App\Support\HtmlSoal::render($text) !!}
                                                        @endif
                                                        @if($optImg)
                                                            <div style="margin-top: {{ trim((string) $text) !== '' ? '0.4rem' : '0' }};">
                                                                <img src="{{ $optImg }}" alt="Pilihan {{ $opt }}" style="max-width: 100%; max-height: 200px; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff;">
                                                            </div>
                                                        @endif
                                                        @if($tampilkanKunci)
                                                            <div style="margin-top: 0.3rem;">
                                                                @if($s->isBerbobot())
                                                                    <span class="badge badge-blue">Nilai {{ $s->bobot_opsi[$opt] ?? 0 }}</span>
                                                                @elseif($isKey)
                                                                    <span class="badge badge-green"><i class="ri-check-line"></i> Kunci</span>
                                                                @endif
                                                            </div>
                                                        @endif
                                                    </div>
                                                </label>
                                            @endforeach
                                        </div>
                                    @else
                                        <textarea class="form-control" rows="4" placeholder="Simulasi kotak jawaban essay..." oninput="tandaiTerjawabPreview({{ $idx }}, this.value.trim() !== '')"></textarea>
                                        @if($tampilkanKunci)
                                            <div style="margin-top: 0.65rem; background: #fef3c7; border: 1px solid #fde68a; border-radius: 8px; padding: 0.6rem 0.85rem; font-size: 0.84rem; color: #92400e;">
                                                <strong>Kata Kunci:</strong> {{ $s->kata_kunci ?: '-' }}
                                            </div>
                                        @endif
                                    @endif

                                    @if($tampilkanKunci && $s->pembahasan)
                                        <div class="soal-html" style="margin-top: 0.75rem; background: #fefce8; border: 1px solid #fef08a; border-radius: 8px; padding: 0.75rem 0.95rem; font-size: 0.88rem;">
                                            <strong>Pembahasan:</strong> {!! \App\Support\HtmlSoal::render($s->pembahasan) !!}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        @if($mode === 'interaktif')
                            <div class="card" style="margin-bottom: 1rem;">
                                <div class="card-body" style="padding: 0.8rem 1.2rem; display: flex; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                                    <div>
                                        @if($pIdx > 0)
                                            <button type="button" class="btn btn-outline btn-sm" onclick="pvGoToPage({{ $pIdx - 1 }})">
                                                <i class="ri-arrow-left-line"></i> Halaman Sebelumnya
                                            </button>
                                        @endif
                                    </div>
                                    <div>
                                        @if($pIdx < count($halamanList) - 1)
                                            <button type="button" class="btn btn-primary btn-sm" onclick="pvGoToPage({{ $pIdx + 1 }})">
                                                Halaman Berikutnya <i class="ri-arrow-right-line"></i>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if($mode === 'interaktif')
                <aside class="card card-accent-green" style="position: sticky; top: 84px;">
                    <div class="card-header" style="padding: 0.85rem 1rem;">
                        <h3 style="font-size: 0.95rem; margin: 0;"><i class="ri-grid-fill" style="color: #10b981;"></i> Navigasi Soal</h3>
                        <span class="text-xs text-muted"><strong id="pvAnsCount">0</strong>/{{ $soalList->count() }}</span>
                    </div>
                    <div class="card-body" style="padding: 1rem;">
                        <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 0.4rem;">
                            @foreach($soalList as $idx => $s)
                                <button type="button" id="pv-nav-{{ $idx }}" class="btn btn-sm btn-outline" style="min-height: 36px; padding: 0; font-weight: 700;" onclick="pvGoToQuestion({{ $idx }})">
                                    {{ $idx + 1 }}
                                </button>
                            @endforeach
                        </div>
                        <div class="text-xs text-muted" style="margin-top: 0.85rem;">
                            Klik nomor untuk melompat ke halaman soal terkait. Anda bebas mencoba memilih jawaban.
                        </div>
                    </div>
                </aside>
            @endif
        </div>

        <script>
            const pvTotalPages = {{ count($halamanList) }};
            const pvSoalKeHalaman = @json($soalKeHalaman);
            let pvCurrentPage = 0;

            function pvGoToPage(pageIdx) {
                if (pageIdx < 0 || pageIdx >= pvTotalPages) return;
                const oldEl = document.getElementById(`pv-page-${pvCurrentPage}`);
                if (oldEl) oldEl.style.display = 'none';
                pvCurrentPage = pageIdx;
                const newEl = document.getElementById(`pv-page-${pvCurrentPage}`);
                if (newEl) newEl.style.display = 'block';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            function pvGoToQuestion(idx) {
                const targetPage = pvSoalKeHalaman[idx] ?? 0;
                pvGoToPage(targetPage);
                const card = document.getElementById(`pv-card-${idx}`);
                if (card) setTimeout(() => card.scrollIntoView({ behavior: 'smooth', block: 'start' }), 30);
            }

            function pilihOpsiUjianPreview(labelEl, idx) {
                const container = labelEl.closest('.pv-opts');
                container.querySelectorAll('.pv-opt-item').forEach(el => {
                    const c = el.querySelector('.pv-circle');
                    if (c) { c.style.background = '#fff'; c.style.color = '#334155'; c.style.borderColor = '#94a3b8'; }
                });
                const circle = labelEl.querySelector('.pv-circle');
                if (circle) { circle.style.background = '#0284c7'; circle.style.color = '#fff'; circle.style.borderColor = '#0284c7'; }
                tandaiTerjawabPreview(idx, true);
            }

            const pvAnswered = new Set();
            function tandaiTerjawabPreview(idx, filled) {
                const nav = document.getElementById(`pv-nav-${idx}`);
                if (filled) {
                    pvAnswered.add(idx);
                    if (nav) { nav.style.background = '#10b981'; nav.style.color = '#fff'; nav.style.borderColor = '#10b981'; }
                } else {
                    pvAnswered.delete(idx);
                    if (nav) { nav.style.background = ''; nav.style.color = ''; nav.style.borderColor = ''; }
                }
                const cnt = document.getElementById('pvAnsCount');
                if (cnt) cnt.textContent = pvAnswered.size;
            }
        </script>
    @endif
@endsection
