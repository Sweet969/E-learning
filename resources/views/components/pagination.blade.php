@props([
    'paginator',
])

@if ($paginator->hasPages())
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3">
        <div class="small text-muted">
            Menampilkan <span class="fw-semibold">{{ $paginator->firstItem() ?? 0 }}</span> sampai <span class="fw-semibold">{{ $paginator->lastItem() ?? 0 }}</span> dari <span class="fw-semibold">{{ $paginator->total() }}</span> data
        </div>
        <div>
            {{ $paginator->withQueryString()->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endif
