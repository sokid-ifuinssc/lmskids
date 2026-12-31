@if($s->gambar)
    <div style="margin-top: 0.75rem;">
        <img src="{{ asset($s->gambar) }}" alt="Gambar soal" style="max-width: 100%; max-height: 360px; height: auto; border-radius: 8px; border: 1px solid #e2e8f0;">
    </div>
@endif
@if($s->youtube_embed_url)
    <div style="margin-top: 0.75rem; max-width: 560px; aspect-ratio: 16/9; border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0;">
        <iframe src="{{ $s->youtube_embed_url }}" title="Video soal" style="width: 100%; height: 100%; border: 0;" allowfullscreen loading="lazy"></iframe>
    </div>
@elseif($s->video_url)
    <div style="margin-top: 0.6rem; font-size: 0.85rem;">
        <a href="{{ $s->video_url }}" target="_blank" rel="noopener" style="color: #dc2626; font-weight: 600;">
            <i class="ri-youtube-line"></i> Buka Video Soal
        </a>
    </div>
@endif
