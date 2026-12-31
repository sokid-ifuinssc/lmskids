@extends('layouts.app')

@section('title', 'Preview Soal #' . $soal->id)
@section('page-title')
    <i class="ri-eye-line" style="vertical-align: middle; margin-right: 0.35rem; color: #0284c7;"></i> Preview Soal (Simulasi Tampilan Peserta)
@endsection
@section('page-subtitle', ($soal->mataKuliah?->nama ?? '-') . ($soal->subtes ? ' — ' . $soal->subtes : ''))

@section('content')
    <div class="card" style="margin-bottom: 1.25rem; border-left: 4px solid #0284c7;">
        <div class="card-body" style="padding: 0.9rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <span class="badge badge-blue"><i class="ri-play-circle-line"></i> Mode Simulasi Admin</span>
                <span class="badge {{ $soal->isPg() ? 'badge-green' : 'badge-amber' }}">{{ $soal->tipe_label }}</span>
                <span class="badge" style="background: #f1f5f9;">Bobot: {{ $soal->bobot }}</span>
                @if($soal->subtes)<span class="badge badge-green">{{ $soal->subtes }}</span>@endif
                @if($soal->passage)<span class="badge badge-blue"><i class="ri-article-line"></i> Wacana #{{ $soal->passage_id }}</span>@endif
                <span class="text-xs text-muted">Jawaban uji coba di halaman ini tidak disimpan ke database.</span>
            </div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <button type="button" id="btnToggleKunci" class="btn btn-sm btn-soft" onclick="toggleKunciPreview()">
                    <i class="ri-key-2-line"></i> <span id="labelToggleKunci">Tampilkan Kunci &amp; Pembahasan</span>
                </button>
                <a href="{{ route('admin.soal.edit', $soal) }}" class="btn btn-sm btn-outline">
                    <i class="ri-edit-line" style="color: #ea580c;"></i> Edit Soal
                </a>
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('admin.soal.index', ['mk' => $soal->mata_kuliah_id]) }}" class="btn btn-sm btn-outline">
                    <i class="ri-arrow-left-line"></i> Kembali
                </a>
            </div>
        </div>
    </div>

    <div style="max-width: 900px; margin: 0 auto;">
        <div class="card card-accent">
            <div class="card-body" style="padding: 1.75rem;">
                <!-- Header Meta seperti tampilan ujian -->
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.15rem; padding-bottom: 0.75rem; border-bottom: 1px solid #f1f5f9; flex-wrap: wrap; gap: 0.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.6rem;">
                        <span style="font-size: 1.1rem; font-weight: 800; color: #5f1223;">Soal Preview</span>
                        <span class="badge {{ $soal->isPg() ? 'badge-blue' : 'badge-amber' }}">
                            {{ $soal->subtes ?: $soal->tipe_label }}
                        </span>
                    </div>
                    <span class="badge" style="background: #f1f5f9; font-weight: 600;">Bobot: {{ $soal->bobot }} Poin</span>
                </div>

                @if($soal->passage)
                    <div class="passage-box soal-html">
                        {!! \App\Support\HtmlSoal::render($soal->passage->content) !!}
                    </div>
                @endif

                <div class="soal-html" style="font-size: 1.05rem; line-height: 1.65; color: #1e293b; margin-bottom: 1.35rem; font-weight: 500;">
                    {!! \App\Support\HtmlSoal::render($soal->pertanyaan) !!}
                    @php $s = $soal; @endphp
                    @include('partials.gambar-soal')
                </div>

                @if($soal->isPg())
                    <div class="options-container" id="previewOptions">
                        @foreach($soal->opsi() as $opt => $text)
                            @php
                                $optImg = $soal->gambarOpsiUrl($opt);
                                $isKey = !$soal->isBerbobot() && strtoupper((string) $soal->kunci) === $opt;
                                $nilaiOpsi = $soal->isBerbobot() ? ($soal->bobot_opsi[$opt] ?? null) : null;
                            @endphp
                            <label class="opt-label"
                                   data-opt="{{ $opt }}"
                                   data-is-key="{{ $isKey ? '1' : '0' }}"
                                   data-nilai="{{ $nilaiOpsi ?? '' }}"
                                   onclick="pilihOpsiPreview(this, '{{ $opt }}')"
                                   style="display: flex; align-items: flex-start; gap: 0.75rem; padding: 0.8rem 1rem; border: 1px solid #cbd5e1; border-radius: 10px; margin-bottom: 0.55rem; cursor: pointer; background: #fff;">
                                <input type="radio" name="simulasi_jawaban" value="{{ $opt }}" style="display: none;">
                                <div class="opt-circle" style="width: 32px; height: 32px; border-radius: 50%; border: 2px solid #94a3b8; display: grid; place-items: center; font-weight: 700; font-size: 0.85rem; flex-shrink: 0; color: #334155;">{{ $opt }}</div>
                                <div class="soal-html" style="flex: 1; font-size: 0.96rem; color: #334155; line-height: 1.45;">
                                    @if(trim((string) $text) !== '')
                                        {!! \App\Support\HtmlSoal::render($text) !!}
                                    @endif
                                    @if($optImg)
                                        <div style="margin-top: {{ trim((string) $text) !== '' ? '0.45rem' : '0' }};">
                                            <img src="{{ $optImg }}" alt="Pilihan {{ $opt }}" style="max-width: 100%; max-height: 220px; height: auto; border-radius: 8px; border: 1px solid #cbd5e1; background: #fff;">
                                        </div>
                                    @endif
                                    <div class="kunci-info" style="display: none; margin-top: 0.35rem;">
                                        @if($soal->isBerbobot())
                                            <span class="badge badge-blue">Nilai opsi: {{ $nilaiOpsi }}</span>
                                        @elseif($isKey)
                                            <span class="badge badge-green"><i class="ri-check-line"></i> Kunci Jawaban Benar</span>
                                        @endif
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <div id="hasilSimulasiPg" style="display: none; margin-top: 1rem; padding: 0.8rem 1rem; border-radius: 10px; font-size: 0.88rem; font-weight: 600;"></div>
                @else
                    <div>
                        <label class="form-label" for="simulasiEssay">Simulasi Jawaban Essay:</label>
                        <textarea id="simulasiEssay" class="form-control" rows="6" placeholder="Coba ketik jawaban essay di sini..."></textarea>
                    </div>
                    <div id="kunciEssayBox" style="display: none; margin-top: 1rem; background: #fef3c7; border: 1px solid #fde68a; border-radius: 10px; padding: 0.85rem 1rem; font-size: 0.88rem; color: #92400e;">
                        <strong><i class="ri-key-2-line"></i> Kata Kunci Penilaian Otomatis:</strong> {{ $soal->kata_kunci ?: '-' }}
                    </div>
                @endif

                @if($soal->pembahasan)
                    <div id="pembahasanBox" class="soal-html" style="display: none; margin-top: 1rem; background: #fefce8; border: 1px solid #fef08a; border-radius: 10px; padding: 0.9rem 1.1rem; font-size: 0.9rem;">
                        <strong><i class="ri-lightbulb-line" style="color: #ca8a04;"></i> Pembahasan:</strong>
                        <div style="margin-top: 0.35rem;">{!! \App\Support\HtmlSoal::render($soal->pembahasan) !!}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        let kunciTampil = false;
        let jawabanDipilih = null;
        const isBerbobot = {{ $soal->isBerbobot() ? 'true' : 'false' }};
        const bobotMax = {{ (float) $soal->bobot }};

        function pilihOpsiPreview(labelEl, opt) {
            jawabanDipilih = opt;
            document.querySelectorAll('#previewOptions .opt-label').forEach(l => {
                l.style.borderColor = '#cbd5e1';
                l.style.background = '#fff';
                const c = l.querySelector('.opt-circle');
                if (c) { c.style.background = '#fff'; c.style.color = '#334155'; c.style.borderColor = '#94a3b8'; }
            });
            labelEl.style.borderColor = '#0284c7';
            labelEl.style.background = '#f0f9ff';
            const circle = labelEl.querySelector('.opt-circle');
            if (circle) { circle.style.background = '#0284c7'; circle.style.color = '#fff'; circle.style.borderColor = '#0284c7'; }
            renderFeedbackSimulasi();
        }

        function renderFeedbackSimulasi() {
            const box = document.getElementById('hasilSimulasiPg');
            if (!box || !kunciTampil || !jawabanDipilih) {
                if (box) box.style.display = 'none';
                return;
            }
            const chosen = document.querySelector(`#previewOptions .opt-label[data-opt="${jawabanDipilih}"]`);
            if (!chosen) return;
            box.style.display = 'block';
            if (isBerbobot) {
                const n = chosen.dataset.nilai || '0';
                box.style.background = '#eff6ff';
                box.style.border = '1px solid #bfdbfe';
                box.style.color = '#1e40af';
                box.innerHTML = `<i class="ri-information-line"></i> Pilihan <strong>${jawabanDipilih}</strong> memperoleh nilai <strong>${n}</strong> dari maksimal ${bobotMax}.`;
            } else if (chosen.dataset.isKey === '1') {
                box.style.background = '#f0fdf4';
                box.style.border = '1px solid #bbf7d0';
                box.style.color = '#166534';
                box.innerHTML = `<i class="ri-checkbox-circle-fill"></i> Benar! Pilihan <strong>${jawabanDipilih}</strong> sesuai kunci jawaban (+${bobotMax} poin).`;
            } else {
                box.style.background = '#fef2f2';
                box.style.border = '1px solid #fecaca';
                box.style.color = '#991b1b';
                box.innerHTML = `<i class="ri-close-circle-fill"></i> Belum tepat. Pilihan <strong>${jawabanDipilih}</strong> bukan kunci jawaban (0 poin).`;
            }
        }

        function toggleKunciPreview() {
            kunciTampil = !kunciTampil;
            const label = document.getElementById('labelToggleKunci');
            if (label) label.textContent = kunciTampil ? 'Sembunyikan Kunci & Pembahasan' : 'Tampilkan Kunci & Pembahasan';

            document.querySelectorAll('.kunci-info').forEach(el => el.style.display = kunciTampil ? 'block' : 'none');
            const essayBox = document.getElementById('kunciEssayBox');
            if (essayBox) essayBox.style.display = kunciTampil ? 'block' : 'none';
            const pembBox = document.getElementById('pembahasanBox');
            if (pembBox) pembBox.style.display = kunciTampil ? 'block' : 'none';

            document.querySelectorAll('#previewOptions .opt-label[data-is-key="1"]').forEach(el => {
                if (kunciTampil) {
                    el.style.borderColor = '#22c55e';
                    el.style.background = '#f0fdf4';
                } else if (el.dataset.opt === jawabanDipilih) {
                    el.style.borderColor = '#0284c7';
                    el.style.background = '#f0f9ff';
                } else {
                    el.style.borderColor = '#cbd5e1';
                    el.style.background = '#fff';
                }
            });

            renderFeedbackSimulasi();
        }
    </script>
@endsection
