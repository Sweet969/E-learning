@extends('layouts.app')

@section('title', 'Video Pembelajaran')

@section('content')
<x-breadcrumb :items="[['label' => 'Video Pembelajaran', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Video Pembelajaran</h4>
        <p class="text-muted small mb-0">Tonton dan pelajari video materi yang dibagikan oleh bapak/ibu guru untuk kelas Anda.</p>
    </div>
    @if ($kelas)
        <div class="badge bg-primary fs-6 py-2 px-3">
            <i class="bi bi-mortarboard me-1"></i> Kelas {{ $kelas->nama_lengkap }} (TA {{ $kelas->tahunAjaran->nama }})
        </div>
    @endif
</div>

@if (!$kelas)
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
        <div>
            <strong>Anda belum ditempatkan pada kelas aktif!</strong>
            <div class="small">Silakan hubungi Administrator sekolah untuk mengonfirmasi penempatan kelas Anda pada tahun ajaran ini.</div>
        </div>
    </div>
@else
    <!-- Filter Mata Pelajaran -->
    <x-card class="mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="fw-semibold text-muted small text-uppercase" style="letter-spacing: 0.05em;">
                <i class="bi bi-funnel me-1"></i> Filter Mata Pelajaran
            </div>
            @if ($selectedPengajaranId)
                <a href="{{ route('siswa.video.index') }}" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 12px;">
                    <i class="bi bi-x me-1"></i> Tampilkan Semua Mapel
                </a>
            @endif
        </div>
        <hr class="my-2">
        <div class="d-flex flex-wrap gap-2 pt-1">
            <a href="{{ route('siswa.video.index') }}" class="btn btn-sm {{ !$selectedPengajaranId ? 'btn-primary' : 'btn-outline-secondary' }}">
                Semua ({{ $pengajaranList->count() }} Mapel)
            </a>
            @foreach ($pengajaranList as $p)
                <a href="{{ route('siswa.video.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm {{ $selectedPengajaranId == $p->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ $p->mataPelajaran->nama }}
                </a>
            @endforeach
        </div>
    </x-card>

    <!-- Grid Video Pembelajaran -->
    <div class="row g-4">
        @forelse ($videoList as $v)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border shadow-sm overflow-hidden">
                    <!-- Responsive Video Player / Embed -->
                    <div class="ratio ratio-16x9 bg-black">
                        <iframe src="{{ $v->embed_url }}" title="{{ $v->judul }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </div>

                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                {{ $v->pengajaran->mataPelajaran->nama }}
                            </span>
                            @if ($v->urutan > 0)
                                <span class="badge bg-light text-muted border">Urutan {{ $v->urutan }}</span>
                            @endif
                        </div>

                        <h5 class="card-title fw-bold text-dark mb-1">{{ $v->judul }}</h5>

                        <div class="text-muted small mb-2">
                            <i class="bi bi-person me-1"></i> Guru: {{ $v->pengajaran->guru->name }}
                        </div>

                        @if ($v->deskripsi)
                            <p class="card-text text-muted small flex-grow-1" style="white-space: pre-line;">
                                {{ Str::limit($v->deskripsi, 120) }}
                            </p>
                        @endif

                        <div class="border-top pt-2 mt-auto d-flex justify-content-between align-items-center">
                            <span class="text-muted" style="font-size: 11px;">
                                <i class="bi bi-calendar3 me-1"></i> {{ $v->created_at->format('d M Y') }}
                            </span>
                            <a href="{{ $v->url_video }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 12px;">
                                <i class="bi bi-youtube me-1"></i> Buka YouTube
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <x-card class="text-center py-5">
                    <i class="bi bi-film fs-1 d-block mb-2 text-secondary"></i>
                    <h5 class="text-muted">Belum ada video pembelajaran</h5>
                    <p class="text-muted small mb-0">Video pembelajaran untuk mata pelajaran ini belum ditambahkan oleh guru pengampu.</p>
                </x-card>
            </div>
        @endforelse
    </div>

    @if ($videoList instanceof \Illuminate\Pagination\LengthAwarePaginator && $videoList->hasPages())
        <div class="mt-4">
            {{ $videoList->links() }}
        </div>
    @endif
@endif
@endsection
