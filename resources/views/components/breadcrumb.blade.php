@props([
    'items' => [],
])

<nav aria-label="breadcrumbs" class="mb-2">
    <ol class="breadcrumb breadcrumb-arrows">
        <li class="breadcrumb-item">
            <a href="{{ url('/') }}" title="Beranda">
                <i class="bi bi-house-door-fill"></i>
            </a>
        </li>
        @foreach ($items as $item)
            @if ($loop->last || empty($item['url']))
                <li class="breadcrumb-item active" aria-current="page">{{ $item['label'] }}</li>
            @else
                <li class="breadcrumb-item">
                    <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                </li>
            @endif
        @endforeach
    </ol>
</nav>
