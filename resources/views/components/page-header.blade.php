@props([
    'title',
    'pretitle' => null,
    'subtitle' => null,
    'breadcrumbs' => [],
])

@if (!empty($breadcrumbs))
    <x-breadcrumb :items="$breadcrumbs" />
@endif

<div class="row g-2 align-items-center mb-3">
    <div class="col-12 col-md">
        @if ($pretitle)
            <div class="page-pretitle">{{ $pretitle }}</div>
        @endif
        <h2 class="page-title">{{ $title }}</h2>
        @if ($subtitle)
            <div class="text-secondary small mt-1">{{ $subtitle }}</div>
        @endif
    </div>
    @isset($actions)
        <div class="col-12 col-md-auto ms-md-auto d-print-none">
            <div class="btn-list">
                {{ $actions }}
            </div>
        </div>
    @endisset
</div>
