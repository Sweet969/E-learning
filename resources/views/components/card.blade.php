@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'headerAction' => null,
    'footer' => null,
])

<div {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title || $headerAction)
        <div class="card-header d-flex align-items-center justify-content-between">
            <div>
                @if ($title)
                    <h3 class="card-title d-flex align-items-center gap-2 mb-0">
                        @if ($icon)
                            <i class="bi {{ $icon }} text-primary"></i>
                        @endif
                        {{ $title }}
                    </h3>
                @endif
                @if ($subtitle)
                    <div class="card-subtitle">{{ $subtitle }}</div>
                @endif
            </div>
            @if ($headerAction)
                <div class="card-actions">
                    {{ $headerAction }}
                </div>
            @endif
        </div>
    @endif

    <div class="card-body">
        {{ $slot }}
    </div>

    @if ($footer)
        <div class="card-footer">
            {{ $footer }}
        </div>
    @endif
</div>
