@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'headerAction' => null,
    'footer' => null,
])

<div {{ $attributes->merge(['class' => 'card shadow-sm border-0']) }}>
    @if ($title || $headerAction)
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
            <div>
                @if ($title)
                    <h6 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                        @if ($icon)
                            <i class="bi {{ $icon }} text-primary"></i>
                        @endif
                        {{ $title }}
                    </h6>
                @endif
                @if ($subtitle)
                    <div class="card-subtitle small text-muted mt-1">{{ $subtitle }}</div>
                @endif
            </div>
            @if ($headerAction)
                <div>
                    {{ $headerAction }}
                </div>
            @endif
        </div>
    @endif

    <div class="card-body">
        {{ $slot }}
    </div>

    @if ($footer)
        <div class="card-footer bg-light py-2">
            {{ $footer }}
        </div>
    @endif
</div>
