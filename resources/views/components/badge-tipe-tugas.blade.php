@props([
    'tipe' => 'file',
])

@php
    $normalized = strtolower($tipe);
    $configs = [
        'file'         => ['label' => 'Upload File',   'class' => 'bg-primary text-white', 'icon' => 'bi-file-earmark-arrow-up'],
        'teks'         => ['label' => 'Teks / Esai',   'class' => 'bg-secondary text-white', 'icon' => 'bi-textarea-t'],
        'youtube'      => ['label' => 'Video YouTube', 'class' => 'bg-danger text-white', 'icon' => 'bi-youtube'],
        'link_youtube' => ['label' => 'Video YouTube', 'class' => 'bg-danger text-white', 'icon' => 'bi-youtube'],
    ];

    $cfg = $configs[$normalized] ?? ['label' => ucfirst($tipe), 'class' => 'bg-secondary text-white', 'icon' => 'bi-paperclip'];
@endphp

<span class="badge {{ $cfg['class'] }} d-inline-flex align-items-center gap-1 px-2 py-1">
    <i class="bi {{ $cfg['icon'] }}"></i>
    <span>{{ $cfg['label'] }}</span>
</span>
