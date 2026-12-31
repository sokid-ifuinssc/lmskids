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
            <div style="font-weight: 500; margin-bottom: 0.75rem;">{!! nl2br(e($s->pertanyaan)) !!} @include('partials.gambar-soal')</div>
            @foreach($s->opsi() as $o => $teks)
                <div style="padding: 0.45rem 0.7rem; border-radius: 8px; margin-bottom: 0.3rem; border: 1px solid {{ $pilihan === $o ? '#93c5fd' : '#e2e8f0' }}; background: {{ $s->kunci === $o ? '#dcfce7' : '#fff' }};">
                    <strong>{{ $o }}.</strong> {{ $teks }}
                    @if($s->isBerbobot()) <span class="badge">Nilai {{ $s->bobot_opsi[$o] }}</span> @elseif($s->kunci === $o) <span class="badge badge-green">Kunci</span> @endif
                    @if($pilihan === $o) <span class="badge badge-blue">Jawaban Anda</span> @endif
                </div>
            @endforeach
            @if($s->pembahasan)
                <div style="margin-top: 0.75rem; background: #fefce8; border: 1px solid #fef08a; border-radius: 8px; padding: 0.75rem;"><strong>Pembahasan:</strong> {!! nl2br(e($s->pembahasan)) !!}</div>
            @endif
        </div>
    </div>
@endforeach
@endsection
