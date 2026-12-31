@extends('layouts.app')

@section('title', 'Pembahasan: ' . $ujian->judul)
@section('page-title', 'Kunci & Pembahasan')
@section('page-subtitle', $ujian->judul)

@section('content')
<a href="{{ route('mhs.ujian.hasil', $ujian) }}" class="btn btn-outline btn-sm" style="margin-bottom: 1rem;"><i class="ri-arrow-left-line"></i> Kembali ke hasil</a>
@foreach($soalList as $i => $s)
    @php $pilihan = strtoupper((string) $jawaban->get($s->id)?->jawaban); @endphp
    <div class="card" style="margin-bottom: 1rem;">
        <div class="card-body">
            <div style="display: flex; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.5rem;">
                <strong>Soal {{ $i + 1 }}{{ $s->subtes ? ' - ' . $s->subtes : '' }}</strong>
                <span class="badge badge-blue">Skor {{ (float) ($jawaban->get($s->id)?->skor ?? 0) }} / {{ $s->bobot }}</span>
            </div>
            @if($s->passage)
                <div class="passage-box soal-html">{!! \App\Support\HtmlSoal::render($s->passage->content) !!}</div>
            @endif
            <div class="soal-html" style="font-weight: 500; margin-bottom: 0.75rem;">{!! \App\Support\HtmlSoal::render($s->pertanyaan) !!} @include('partials.gambar-soal')</div>
            @foreach($s->opsi() as $o => $teks)
                @php $optImg = $s->gambarOpsiUrl($o); @endphp
                <div style="padding: 0.45rem 0.7rem; border-radius: 8px; margin-bottom: 0.35rem; border: 1px solid {{ $pilihan === $o ? '#93c5fd' : '#e2e8f0' }}; background: {{ $s->kunci === $o ? '#dcfce7' : '#fff' }};">
                    <strong>{{ $o }}.</strong>
                    @if(trim((string) $teks) !== '') <span class="soal-html">{!! \App\Support\HtmlSoal::render($teks) !!}</span> @endif
                    @if($s->isBerbobot()) <span class="badge">Nilai {{ $s->bobot_opsi[$o] }}</span> @elseif($s->kunci === $o) <span class="badge badge-green">Kunci</span> @endif
                    @if($pilihan === $o) <span class="badge badge-blue">Jawaban Anda</span> @endif
                    @if($optImg)
                        <div style="margin-top: 0.35rem;"><img src="{{ $optImg }}" alt="Pilihan {{ $o }}" style="max-width: 100%; max-height: 180px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff;"></div>
                    @endif
                </div>
            @endforeach
            @if($s->pembahasan)
                <div class="soal-html" style="margin-top: 0.75rem; background: #fefce8; border: 1px solid #fef08a; border-radius: 8px; padding: 0.75rem;"><strong>Pembahasan:</strong> {!! \App\Support\HtmlSoal::render($s->pembahasan) !!}</div>
            @endif
        </div>
    </div>
@endforeach
@endsection
