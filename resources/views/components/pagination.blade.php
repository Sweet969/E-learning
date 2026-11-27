@props([
    'paginator',
])

@if ($paginator->hasPages())
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="small text-secondary m-0">
            Menampilkan <span class="fw-semibold text-body">{{ $paginator->firstItem() ?? 0 }}</span>
            sampai <span class="fw-semibold text-body">{{ $paginator->lastItem() ?? 0 }}</span>
            dari <span class="fw-semibold text-body">{{ $paginator->total() }}</span> data
        </div>
        <div class="ms-auto">
            {{ $paginator->withQueryString()->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endif
