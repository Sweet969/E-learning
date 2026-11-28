@props([
    'video',
    'streamUrl' => null,
])

@php
    $resolvedStreamUrl = $streamUrl ?? route('siswa.video.stream', $video);
@endphp

@if ($video->source_type === 'file' && $video->file_path)
    <div class="ratio ratio-16x9 bg-dark rounded overflow-hidden">
        <video controls preload="metadata" class="w-100 h-100" controlsList="nodownload">
            <source src="{{ $resolvedStreamUrl }}" type="video/mp4">
            Browser Anda tidak mendukung pemutaran video MP4.
        </video>
    </div>
@elseif ($video->embed_url)
    <div class="ratio ratio-16x9 bg-dark rounded overflow-hidden">
        <iframe
            src="{{ $video->embed_url }}"
            title="{{ $video->judul }}"
            referrerpolicy="strict-origin-when-cross-origin"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
            allowfullscreen
        ></iframe>
    </div>
@else
    <div class="ratio ratio-16x9 bg-light border rounded d-flex align-items-center justify-content-center text-center p-3">
        <div class="text-secondary small">
            <i class="bi bi-shield-exclamation fs-3 d-block mb-1 text-warning"></i>
            Sumber video tidak valid atau belum tersedia.
        </div>
    </div>
@endif
