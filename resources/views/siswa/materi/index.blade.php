@extends('layouts.app')

@section('title', 'Materi Pembelajaran')

@section('content')
<x-breadcrumb :items="[['label' => 'Materi Pembelajaran', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Materi Pembelajaran</h4>
        <p class="text-muted small mb-0">Pelajari dan unduh berkas materi yang disediakan oleh bapak/ibu guru untuk kelas Anda.</p>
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
                <a href="{{ route('siswa.materi.index') }}" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 12px;">
                    <i class="bi bi-x me-1"></i> Tampilkan Semua Mapel
                </a>
            @endif
        </div>
        <hr class="my-2">
        <div class="d-flex flex-wrap gap-2 pt-1">
            <a href="{{ route('siswa.materi.index') }}" class="btn btn-sm {{ !$selectedPengajaranId ? 'btn-primary' : 'btn-outline-secondary' }}">
                Semua ({{ $pengajaranList->count() }} Mapel)
            </a>
            @foreach ($pengajaranList as $p)
                <a href="{{ route('siswa.materi.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm {{ $selectedPengajaranId == $p->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ $p->mataPelajaran->nama }}
                </a>
            @endforeach
        </div>
    </x-card>

    <!-- Grid Materi -->
    <div class="row g-3">
        @forelse ($materiList as $m)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border shadow-sm hover-shadow transition">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                {{ $m->pengajaran->mataPelajaran->nama }}
                            </span>
                            @if ($m->urutan > 0)
                                <span class="badge bg-light text-muted border">Pertemuan / Bab {{ $m->urutan }}</span>
                            @endif
                        </div>

                        <h5 class="card-title fw-bold text-dark mb-1">{{ $m->judul }}</h5>

                        <div class="text-muted small mb-3">
                            <i class="bi bi-person me-1"></i> Guru: {{ $m->pengajaran->guru->name }}
                        </div>

                        @if ($m->deskripsi)
                            <p class="card-text text-muted small flex-grow-1" style="white-space: pre-line;">
                                {{ Str::limit($m->deskripsi, 140) }}
                            </p>
                        @else
                            <p class="card-text text-muted small fst-italic flex-grow-1">Tidak ada deskripsi tambahan.</p>
                        @endif

                        <div class="border-top pt-3 mt-auto">
                            @if ($m->file_path)
                                <div class="small text-truncate text-muted mb-2" title="{{ $m->file_name }}">
                                    <i class="bi bi-paperclip me-1"></i>{{ $m->file_name }}
                                </div>
                            @endif
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-1 text-muted small">
                                    <i class="bi {{ $m->file_icon }} fs-5"></i>
                                    <span class="text-uppercase fw-semibold" style="font-size: 11px;">{{ $m->file_extension ?: 'FILE' }}</span>
                                </div>

                                @if ($m->file_path)
                                    <a href="{{ route('siswa.materi.download', $m) }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1" title="{{ $m->file_name }}">
                                        <i class="bi bi-download"></i> Unduh Berkas
                                    </a>
                                @else
                                    <span class="badge bg-light text-muted">Hanya Bacaan</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <x-card class="text-center py-5">
                    <i class="bi bi-journal-x fs-1 d-block mb-2 text-secondary"></i>
                    <h5 class="text-muted">Belum ada materi pembelajaran</h5>
                    <p class="text-muted small mb-0">Materi pembelajaran untuk mata pelajaran ini belum diunggah oleh guru pengampu.</p>
                </x-card>
            </div>
        @endforelse
    </div>

    @if ($materiList instanceof \Illuminate\Pagination\LengthAwarePaginator && $materiList->hasPages())
        <div class="mt-4">
            {{ $materiList->links() }}
        </div>
    @endif
@endif
@endsection
