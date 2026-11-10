@props([
    'items' => [],
])

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb bg-white p-2 rounded-2 border shadow-sm small mb-0">
        <li class="breadcrumb-item">
            <a href="{{ url('/') }}" class="text-decoration-none">
                <i class="bi bi-house-door-fill"></i>
            </a>
        </li>
        @foreach ($items as $item)
            @if ($loop->last || empty($item['url']))
                <li class="breadcrumb-item active" aria-current="page">{{ $item['label'] }}</li>
            @else
                <li class="breadcrumb-item">
                    <a href="{{ $item['url'] }}" class="text-decoration-none">{{ $item['label'] }}</a>
                </li>
            @endif
        @endforeach
    </ol>
</nav>
