@extends('layouts.app')

@section('title', 'Video Pembelajaran')

@section('page-header')
<x-page-header
    title="Video Pembelajaran"
    subtitle="Kelola materi video YouTube untuk kelas yang Anda ampu."
    :breadcrumbs="[['label' => 'Video Pembelajaran', 'url' => '']]"
>
    <x-slot:actions>
        <a href="{{ route('guru.video.create', ['pengajaran_id' => $selectedPengajaranId]) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-play-btn me-1"></i> Tambah Video Baru
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<x-toolbar :action="route('guru.video.index')">
    <div class="col-md-5">
        <label class="form-label small text-secondary mb-1">Kelas &amp; Mata Pelajaran</label>
        <select name="pengajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Rombel &amp; Mata Pelajaran</option>
            @foreach ($pengajaranList as $p)
                <option value="{{ $p->id }}" {{ $selectedPengajaranId == $p->id ? 'selected' : '' }}>
                    Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                </option>
            @endforeach
        </select>
    </div>
    @if ($selectedPengajaranId)
        <div class="col-auto">
            <a href="{{ route('guru.video.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-x-circle me-1"></i> Reset Filter
            </a>
        </div>
    @endif
</x-toolbar>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead>
                <tr>
                    <th style="width: 60px;">Urutan</th>
                    <th style="width: 120px;">Preview</th>
                    <th>Judul &amp; Deskripsi</th>
                    <th>Kelas &amp; Mata Pelajaran</th>
                    <th>Tautan Video</th>
                    <th class="text-end" style="width: 140px;">Aksi</th>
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
                                <a href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#previewVideo{{ $v->id }}" class="position-relative d-inline-block rounded overflow-hidden border" style="width: 100px; height: 56px;">
                                    <img src="{{ $v->thumbnail_url }}" alt="{{ $v->judul }}" class="w-100 h-100 object-fit-cover">
                                    <span class="position-absolute top-50 start-50 translate-middle bg-dark bg-opacity-75 rounded-circle text-white d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                        <i class="bi bi-play-fill"></i>
                                    </span>
                                </a>
                            @else
                                <div class="bg-light border rounded d-flex align-items-center justify-content-center text-secondary" style="width: 100px; height: 56px;">
                                    <i class="bi bi-camera-video fs-4"></i>
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold text-body">{{ $v->judul }}</div>
                            @if ($v->deskripsi)
                                <div class="text-secondary small text-truncate" style="max-width: 300px;">
                                    {{ Str::limit($v->deskripsi, 90) }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-lt text-primary">{{ $v->pengajaran->kelas->nama_lengkap }}</span>
                            <div class="small text-secondary mt-1">{{ $v->pengajaran->mataPelajaran->nama }}</div>
                        </td>
                        <td>
                            @if ($v->source_type === 'file')
                                <span class="badge bg-info-lt text-info">
                                    <i class="bi bi-file-earmark-play me-1"></i> MP4 Lokal
                                </span>
                                @if ($v->original_filename)
                                    <div class="small text-secondary text-truncate mt-1" style="max-width: 180px;">
                                        {{ $v->original_filename }}
                                    </div>
                                @endif
                            @elseif ($v->url_video)
                                <a href="{{ $v->url_video }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Tautan
                                </a>
                            @endif
                        </td>
                        <td>
                            <x-action-buttons>
                                @if ($v->embed_url)
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#previewVideo{{ $v->id }}" title="Putar Video">
                                        <i class="bi bi-play-fill"></i>
                                    </button>
                                @endif
                                <a href="{{ route('guru.video.edit', $v) }}" class="btn btn-sm btn-outline-secondary" title="Edit Video">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteVideo{{ $v->id }}" title="Hapus Video">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </x-action-buttons>

                            <div class="modal fade" id="previewVideo{{ $v->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">{{ $v->judul }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                        </div>
                                        <div class="modal-body p-0">
                                            @if ($v->embed_url)
                                                <div class="ratio ratio-16x9">
                                                    <iframe src="{{ $v->embed_url }}" title="{{ $v->judul }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                                </div>
                                            @endif
                                            @if ($v->deskripsi)
                                                <div class="p-3 text-start">
                                                    <div class="fw-semibold mb-1">Deskripsi:</div>
                                                    <p class="text-secondary small mb-0">{{ $v->deskripsi }}</p>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <x-modal-confirm
                                id="deleteVideo{{ $v->id }}"
                                title="Hapus Video Pembelajaran"
                                message="Apakah Anda yakin ingin menghapus video '{{ $v->judul }}'?"
                                :formAction="route('guru.video.destroy', $v)"
                                formMethod="DELETE"
                                confirmText="Ya, Hapus"
                                confirmClass="btn-danger"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state icon="bi-play-btn" title="Belum ada video pembelajaran yang ditambahkan.">
                                <a href="{{ route('guru.video.create') }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i> Tambah Video Pertama
                                </a>
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($videoList->hasPages())
        <div class="card-footer">
            <x-pagination :paginator="$videoList" />
        </div>
    @endif
</div>
@endsection
