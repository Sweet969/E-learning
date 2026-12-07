@props([
    'title',
    'id',
])

<li class="nav-section">
    <button
        class="nav-section-toggle"
        type="button"
        data-bs-toggle="collapse"
        data-bs-target="#{{ $id }}"
        aria-expanded="true"
        aria-controls="{{ $id }}"
    >
        <span>{{ $title }}</span>
        <i class="bi bi-chevron-down nav-section-chevron" aria-hidden="true"></i>
    </button>
    <div class="collapse show" id="{{ $id }}">
        <ul class="navbar-nav">
            {{ $slot }}
        </ul>
    </div>
</li>
