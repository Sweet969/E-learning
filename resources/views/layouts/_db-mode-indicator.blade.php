@php
    $actualDb = null;
    try {
        $actualDb = \Illuminate\Support\Facades\DB::selectOne('SELECT DATABASE() AS db')->db ?? null;
    } catch (\Throwable $e) {
        $actualDb = 'tidak tersedia';
    }
    $isDemoMode = app()->environment('demo');
@endphp
<span class="badge {{ $isDemoMode ? 'bg-warning-lt text-warning-emphasis border border-warning-subtle' : 'bg-azure-lt text-azure-emphasis border border-azure-subtle' }} fw-semibold">
    {{ $isDemoMode ? 'MODE DEMO' : 'MODE UTAMA' }} | DATABASE: {{ $actualDb }}
</span>
