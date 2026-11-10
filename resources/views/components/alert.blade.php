@props([
    'type' => 'info',
    'dismissible' => true,
    'icon' => null,
])

@php
    $icons = [
        'success' => 'bi-check-circle-fill',
        'danger'  => 'bi-exclamation-triangle-fill',
        'warning' => 'bi-exclamation-circle-fill',
        'info'    => 'bi-info-circle-fill',
    ];
    $iconClass = $icon ?? ($icons[$type] ?? 'bi-info-circle-fill');
@endphp

<div {{ $attributes->merge(['class' => "alert alert-{$type}" . ($dismissible ? ' alert-dismissible fade show' : '')]) }} role="alert">
    <div class="d-flex align-items-center">
        @if ($iconClass)
            <i class="bi {{ $iconClass }} me-2 fs-5"></i>
        @endif
        <div class="flex-grow-1">
            {{ $slot }}
        </div>
        @if ($dismissible)
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        @endif
    </div>
</div>
