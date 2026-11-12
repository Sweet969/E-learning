@props([
    'status'  => 'alpa',
    'variant' => 'solid',
    'label'   => null,
    'icon'    => null,
])

@php
    $normalized = strtolower((string) $status);
    $variant = in_array($variant, ['solid', 'subtle']) ? $variant : 'solid';

    $classes = [
        'solid' => [
            'hadir'   => 'bg-success text-white',
            'izin'    => 'bg-info text-dark',
            'sakit'   => 'bg-warning text-dark',
            'alpa'    => 'bg-danger text-white',
            'default' => 'bg-secondary text-white',
        ],
        'subtle' => [
            'hadir'   => 'bg-success-subtle text-success border border-success-subtle',
            'izin'    => 'bg-info-subtle text-info border border-info-subtle',
            'sakit'   => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'alpa'    => 'bg-danger-subtle text-danger border border-danger-subtle',
            'default' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        ],
    ];

    $configs = [
        'h'     => ['label' => 'Hadir', 'key' => 'hadir', 'icon' => 'bi-check-circle'],
        'hadir' => ['label' => 'Hadir', 'key' => 'hadir', 'icon' => 'bi-check-circle'],
        'i'     => ['label' => 'Izin',  'key' => 'izin',  'icon' => 'bi-info-circle'],
        'izin'  => ['label' => 'Izin',  'key' => 'izin',  'icon' => 'bi-info-circle'],
        's'     => ['label' => 'Sakit', 'key' => 'sakit', 'icon' => 'bi-heart-pulse'],
        'sakit' => ['label' => 'Sakit', 'key' => 'sakit', 'icon' => 'bi-heart-pulse'],
        'a'     => ['label' => 'Alpa',  'key' => 'alpa',  'icon' => 'bi-x-circle'],
        'alpa'  => ['label' => 'Alpa',  'key' => 'alpa',  'icon' => 'bi-x-circle'],
    ];

    $meta = $configs[$normalized] ?? [
        'label' => ucfirst($status ?: 'Alpa'),
        'key'   => 'default',
        'icon'  => 'bi-question-circle',
    ];

    $badgeClass = $classes[$variant][$meta['key']] ?? $classes[$variant]['default'];
    $displayLabel = $label !== null ? $label : $meta['label'];
    $showIcon = $icon !== false && $icon !== 'none';
    $iconClass = (is_string($icon) && $icon !== '') ? $icon : $meta['icon'];
@endphp

<span {{ $attributes->merge(['class' => "badge {$badgeClass} d-inline-flex align-items-center gap-1 px-2 py-1"]) }}>
    @if ($showIcon && $iconClass)
        <i class="bi {{ $iconClass }}"></i>
    @endif
    <span>{{ (isset($slot) && $slot->isNotEmpty()) ? $slot : $displayLabel }}</span>
</span>
