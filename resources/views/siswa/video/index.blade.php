@extends('layouts.app')

@section('title', 'Video Pembelajaran')

@section('page-header')
<x-page-header
    title="Video Pembelajaran"
    subtitle="Tonton dan pelajari video materi yang dibagikan guru untuk kelas Anda."
    :breadcrumbs="[['label' => 'Video Pembelajaran', 'url' => '']]"
>
    @if ($kelas)
        <x-slot:actions>
            <span class="badge bg-primary-lt text-primary py-2 px-3">
                <i class="bi bi-mortarboard me-1"></i> Kelas {{ $kelas->nama_lengkap }} (TA {{ $kelas->tahunAjaran->nama }})
            </span>
        </x-slot:actions>
    @endif
</x-page-header>
@endsection

@section('content')
<div class="siswa-dashboard">
    @if (!$kelas)
        <div class="alert alert-warning">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-4"></i>
                <div><strong>Anda belum ditempatkan pada kelas aktif.</strong></div>
            </div>
        </div>
    @else
        <div class="card mb-3 siswa-stat-card">
            <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="small fw-semibold text-secondary me-1">Mata Pelajaran:</span>
                        <a href="{{ route('siswa.video.index') }}" class="btn btn-sm {{ !$selectedPengajaranId ? 'btn-primary' : 'btn-outline-secondary' }}">
                            Semua ({{ $pengajaranList->count() }})
                        </a>
                        @foreach ($pengajaranList as $p)
                            <a href="{{ route('siswa.video.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm {{ (string) $selectedPengajaranId === (string) $p->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                                {{ $p->mataPelajaran->nama }}
                            </a>
                        @endforeach
                    </div>
                    @if ($selectedPengajaranId)
                        <a href="{{ route('siswa.video.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    @endif
                </div>
            </div>
        </div>

        <div class="row row-cards">
            @forelse ($videoList as $v)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 overflow-hidden">
                        <x-video-player :video="$v" />

                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-start justify-content-between gap-2 mb-2 flex-wrap">
                                <span class="badge bg-primary-lt text-primary">{{ $v->pengajaran->mataPelajaran->nama }}</span>
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    @if ($v->jadwalPertemuan)
                                        <span class="badge bg-secondary-lt text-secondary">Pertemuan {{ $v->jadwalPertemuan->pertemuan_ke }}</span>
                                    @endif
                                    @if ($v->source_type === 'file')
                                        <span class="badge bg-info-lt text-info">MP4</span>
                                    @endif
                                </div>
                            </div>

                            <h3 class="card-title mb-1">{{ $v->judul }}</h3>
                            <div class="text-secondary small mb-2">Guru: {{ $v->pengajaran->guru->name }}</div>

                            @if ($v->deskripsi)
                                <p class="text-secondary small flex-grow-1 mb-3">{{ Str::limit($v->deskripsi, 120) }}</p>
                            @endif

                            <div class="border-top pt-2 mt-auto d-flex justify-content-between align-items-center gap-2">
                                <span class="text-secondary small">
                                    {{ $v->created_at->locale('id')->translatedFormat('d M Y') }}
                                </span>
                                @if ($v->source_type === 'link' && $v->embed_url)
                                    <a href="{{ $v->url_video }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-box-arrow-up-right me-1"></i> Buka Tautan
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card">
                        <x-empty-state
                            icon="bi-film"
                            title="Belum ada video pembelajaran"
                            subtitle="Video pembelajaran untuk mata pelajaran ini belum tersedia atau belum diterbitkan."
                        />
                    </div>
                </div>
            @endforelse
        </div>

        @if ($videoList instanceof \Illuminate\Pagination\LengthAwarePaginator && $videoList->hasPages())
            <div class="mt-3">
                <x-pagination :paginator="$videoList" />
            </div>
        @endif
    @endif
</div>
@endsection
