@php
    $queryParams = array_filter([
        'pengajaran_id'       => $pengajaran->id,
        'jadwal_pertemuan_id' => $pertemuanId ?? null,
        'dari_mapel'          => $pengajaran->id,
    ], fn($v) => $v !== null);
@endphp

<div class="dropdown">
    <button class="btn btn-sm btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-plus-lg me-1"></i> Tambah
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        <li>
            <a class="dropdown-item" href="{{ route('guru.materi.create', $queryParams) }}">
                <i class="bi bi-journal-text text-primary me-2"></i> Materi
            </a>
        </li>
        <li>
            <a class="dropdown-item" href="{{ route('guru.video.create', $queryParams) }}">
                <i class="bi bi-play-circle text-info me-2"></i> Video
            </a>
        </li>
        <li>
            <a class="dropdown-item" href="{{ route('guru.tugas.create', $queryParams) }}">
                <i class="bi bi-clipboard2-check text-warning me-2"></i> Tugas
            </a>
        </li>
        <li>
            <a class="dropdown-item" href="{{ route('guru.kuis.create', $queryParams) }}">
                <i class="bi bi-patch-question text-success me-2"></i> Kuis
            </a>
        </li>
    </ul>
</div>
