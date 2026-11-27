@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
])

<div {{ $attributes->merge(['class' => 'card mb-3']) }}>
    @if ($title || $subtitle)
        <div class="card-header py-2">
            <div>
                @if ($title)
                    <h3 class="card-title mb-0">
                        @if ($icon)
                            <i class="bi {{ $icon }} me-2 text-primary"></i>
                        @endif
                        {{ $title }}
                    </h3>
                @endif
                @if ($subtitle)
                    <div class="text-secondary small mt-1">{{ $subtitle }}</div>
                @endif
            </div>
        </div>
    @endif
    <div class="card-body">
        {{ $slot }}
    </div>
    @isset($footer)
        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
            {{ $footer }}
        </div>
    @endisset
</div>
