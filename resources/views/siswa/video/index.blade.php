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
@if (!$kelas)
    <div class="alert alert-warning">
        <div class="d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-4"></i>
            <div><strong>Anda belum ditempatkan pada kelas aktif.</strong></div>
        </div>
    </div>
@else
    <div class="card mb-3">
        <div class="card-body py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small fw-semibold text-secondary me-1">Mata Pelajaran:</span>
                    <a href="{{ route('siswa.video.index') }}" class="btn btn-sm {{ !$selectedPengajaranId ? 'btn-primary' : 'btn-outline-secondary' }}">
                        Semua ({{ $pengajaranList->count() }})
                    </a>
                    @foreach ($pengajaranList as $p)
                        <a href="{{ route('siswa.video.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm {{ $selectedPengajaranId == $p->id ? 'btn-primary' : 'btn-outline-secondary' }}">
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
                    <div class="ratio ratio-16x9 bg-dark">
                        <iframe src="{{ $v->embed_url }}" title="{{ $v->judul }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </div>

                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="badge bg-primary-lt text-primary">{{ $v->pengajaran->mataPelajaran->nama }}</span>
                            @if ($v->urutan > 0)
                                <span class="badge bg-secondary-lt text-secondary">Urutan {{ $v->urutan }}</span>
                            @endif
                        </div>

                        <h3 class="card-title mb-1">{{ $v->judul }}</h3>
                        <div class="text-secondary small mb-2">Guru: {{ $v->pengajaran->guru->name }}</div>

                        @if ($v->deskripsi)
                            <p class="text-secondary small flex-grow-1 mb-3">{{ Str::limit($v->deskripsi, 120) }}</p>
                        @endif

                        <div class="border-top pt-2 mt-auto d-flex justify-content-between align-items-center">
                            <span class="text-secondary small">
                                {{ $v->created_at->locale('id')->translatedFormat('d M Y') }}
                            </span>
                            <a href="{{ $v->url_video }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-youtube me-1"></i> Buka YouTube
                            </a>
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
                        subtitle="Video pembelajaran untuk mata pelajaran ini belum ditambahkan oleh guru pengampu."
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
@endsection
