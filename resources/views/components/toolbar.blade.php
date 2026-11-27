@props([
    'action' => url()->current(),
    'method' => 'GET',
])

<div {{ $attributes->merge(['class' => 'card mb-3']) }}>
    <div class="card-body py-2 px-3">
        <form method="{{ strtoupper($method) }}" action="{{ $action }}" class="row g-2 align-items-end">
            {{ $slot }}
        </form>
    </div>
</div>
