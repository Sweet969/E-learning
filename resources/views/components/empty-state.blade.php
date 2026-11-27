@props([
    'icon' => 'bi-inbox',
    'title' => 'Belum ada data',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'card-body py-4 text-center']) }}>
    <div class="text-secondary mb-2">
        <i class="bi {{ $icon }} fs-2"></i>
    </div>
    <div class="fw-semibold text-body">{{ $title }}</div>
    @if ($subtitle)
        <div class="text-secondary small mt-1">{{ $subtitle }}</div>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
