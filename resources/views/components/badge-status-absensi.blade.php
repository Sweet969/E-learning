@props([
    'status' => 'alpa',
])

@php
    $normalized = strtolower($status);
    $configs = [
        'h'     => ['label' => 'Hadir', 'class' => 'bg-success', 'icon' => 'bi-check-circle'],
        'hadir' => ['label' => 'Hadir', 'class' => 'bg-success', 'icon' => 'bi-check-circle'],
        'i'     => ['label' => 'Izin',  'class' => 'bg-info text-dark', 'icon' => 'bi-info-circle'],
        'izin'  => ['label' => 'Izin',  'class' => 'bg-info text-dark', 'icon' => 'bi-info-circle'],
        's'     => ['label' => 'Sakit', 'class' => 'bg-warning text-dark', 'icon' => 'bi-heart-pulse'],
        'sakit' => ['label' => 'Sakit', 'class' => 'bg-warning text-dark', 'icon' => 'bi-heart-pulse'],
        'a'     => ['label' => 'Alpa',  'class' => 'bg-danger', 'icon' => 'bi-x-circle'],
        'alpa'  => ['label' => 'Alpa',  'class' => 'bg-danger', 'icon' => 'bi-x-circle'],
    ];

    $cfg = $configs[$normalized] ?? ['label' => ucfirst($status), 'class' => 'bg-secondary', 'icon' => 'bi-question-circle'];
@endphp

<span class="badge {{ $cfg['class'] }} d-inline-flex align-items-center gap-1 px-2 py-1">
    <i class="bi {{ $cfg['icon'] }}"></i>
    <span>{{ $cfg['label'] }}</span>
</span>
