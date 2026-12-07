@props([
    'lines' => 3,
])

<div {{ $attributes->merge(['class' => 'card-body']) }} role="status" aria-label="Memuat data" aria-busy="true">
    @for ($i = 0; $i < $lines; $i++)
        <div class="mhy-skeleton mb-3" style="height: {{ $i === 0 ? '1.25rem' : '0.875rem' }}; width: {{ max(40, 100 - $i * 15) }}%;"></div>
    @endfor
</div>
