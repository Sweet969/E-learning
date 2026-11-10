@extends('layouts.app')

@section('title', 'Video Pembelajaran')

@section('content')
<x-breadcrumb :items="[['label' => 'Video Pembelajaran', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Video Pembelajaran</h4>
        <p class="text-muted small mb-0">Kelola materi dalam bentuk video (YouTube atau link eksternal) untuk kelas yang Anda ampu.</p>
    </div>
    <div>
        <a href="{{ route('guru.video.create', ['pengajaran_id' => $selectedPengajaranId]) }}" class="btn btn-primary">
            <i class="bi bi-play-btn me-1"></i> Tambah Video Baru
        </a>
    </div>
</div>

<x-card>
    <form method="GET" action="{{ route('guru.video.index') }}" class="row g-2 mb-3">
        <div class="col-md-5">
            <select name="pengajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Rombel & Mata Pelajaran</option>
                @foreach ($pengajaranList as $p)
                    <option value="{{ $p->id }}" {{ $selectedPengajaranId == $p->id ? 'selected' : '' }}>
                        Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            @if ($selectedPengajaranId)
                <a href="{{ route('guru.video.index') }}" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-x-circle me-1"></i> Reset Filter
                </a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">Urutan</th>
                    <th style="width: 120px;">Preview</th>
                    <th>Judul & Deskripsi</th>
                    <th>Kelas & Mata Pelajaran</th>
                    <th>Tautan Video</th>
                    <th style="width: 140px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($videoList as $v)
                    <tr>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border">{{ $v->urutan }}</span>
                        </td>
                        <td>
                            @if ($v->thumbnail_url)
                                <a href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#previewVideo{{ $v->id }}" class="position-relative d-inline-block rounded overflow-hidden shadow-sm" style="width: 100px; height: 56px;">
                                    <img src="{{ $v->thumbnail_url }}" alt="{{ $v->judul }}" class="w-100 h-100 object-fit-cover">
                                    <div class="position-absolute top-50 start-50 translate-middle bg-dark bg-opacity-75 rounded-circle p-1 text-white d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                        <i class="bi bi-play-fill" style="font-size: 14px;"></i>
                                    </div>
                                </a>
                            @else
                                <div class="bg-secondary bg-opacity-10 rounded d-flex align-items-center justify-content-center text-secondary" style="width: 100px; height: 56px;">
                                    <i class="bi bi-camera-video fs-4"></i>
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $v->judul }}</div>
                            @if ($v->deskripsi)
                                <div class="text-muted small mt-1 text-truncate" style="max-width: 320px;">
                                    {{ Str::limit($v->deskripsi, 90) }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                {{ $v->pengajaran->kelas->nama_lengkap }}
                            </span>
                            <div class="small text-muted mt-1">{{ $v->pengajaran->mataPelajaran->nama }}</div>
                        </td>
                        <td>
                            <a href="{{ $v->url_video }}" target="_blank" rel="noopener noreferrer" class="small text-truncate d-inline-block" style="max-width: 200px;">
                                <i class="bi bi-box-arrow-up-right me-1"></i> Buka Tautan
                            </a>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#previewVideo{{ $v->id }}" title="Putar Video">
                                    <i class="bi bi-play-fill"></i>
                                </button>
                                <a href="{{ route('guru.video.edit', $v) }}" class="btn btn-outline-warning" title="Edit Video">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteVideo{{ $v->id }}" title="Hapus Video">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>

                            <!-- Modal Preview Video -->
                            <div class="modal fade" id="previewVideo{{ $v->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">{{ $v->judul }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-0">
                                            <div class="ratio ratio-16x9">
                                                <iframe src="{{ $v->embed_url }}" title="{{ $v->judul }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                            </div>
                                            @if ($v->deskripsi)
                                                <div class="p-3 text-start">
                                                    <h6 class="fw-semibold mb-1">Deskripsi:</h6>
                                                    <p class="text-muted small mb-0">{{ $v->deskripsi }}</p>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Modal Delete -->
                            <x-modal-confirm
                                id="deleteVideo{{ $v->id }}"
                                title="Hapus Video Pembelajaran"
                                message="Apakah Anda yakin ingin menghapus video '{{ $v->judul }}'?"
                                :action="route('guru.video.destroy', $v)"
                                method="DELETE"
                                confirmText="Ya, Hapus"
                                btnColor="danger"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-play-btn fs-1 d-block mb-2 text-secondary"></i>
                            Belum ada video pembelajaran yang ditambahkan.
                            <div class="mt-2">
                                <a href="{{ route('guru.video.create') }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i> Tambah Video Pertama
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($videoList->hasPages())
        <div class="mt-3">
            {{ $videoList->links() }}
        </div>
    @endif
</x-card>
@endsection
