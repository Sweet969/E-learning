@props([
    'icon' => 'bi-inbox',
    'title' => 'Belum ada data',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'card-body py-5 text-center']) }}>
    <div class="mhy-empty-icon mb-3" aria-hidden="true">
        <i class="bi {{ $icon }}"></i>
    </div>
    <div class="fw-semibold text-body fs-5">{{ $title }}</div>
    @if ($subtitle)
        <div class="text-secondary small mt-1 mx-auto" style="max-width: 36rem;">{{ $subtitle }}</div>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
