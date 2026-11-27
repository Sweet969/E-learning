@extends('layouts.app')

@section('title', 'Materi Pembelajaran')

@section('page-header')
<x-page-header
    title="Materi Pembelajaran"
    subtitle="Pelajari dan unduh berkas materi ajar yang dibagikan guru untuk kelas Anda."
    :breadcrumbs="[['label' => 'Materi Pelajaran', 'url' => '']]"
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
            <div>
                <strong>Anda belum ditempatkan pada kelas aktif.</strong>
                <div class="small">Silakan hubungi Administrator sekolah untuk konfirmasi penempatan kelas Anda.</div>
            </div>
        </div>
    </div>
@else
    <div class="card mb-3">
        <div class="card-body py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small fw-semibold text-secondary me-1">Mata Pelajaran:</span>
                    <a href="{{ route('siswa.materi.index') }}" class="btn btn-sm {{ !$selectedPengajaranId ? 'btn-primary' : 'btn-outline-secondary' }}">
                        Semua ({{ $pengajaranList->count() }})
                    </a>
                    @foreach ($pengajaranList as $p)
                        <a href="{{ route('siswa.materi.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm {{ $selectedPengajaranId == $p->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                            {{ $p->mataPelajaran->nama }}
                        </a>
                    @endforeach
                </div>
                @if ($selectedPengajaranId)
                    <a href="{{ route('siswa.materi.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-x me-1"></i> Reset
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="row row-cards">
        @forelse ($materiList as $m)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <span class="badge bg-primary-lt text-primary">{{ $m->pengajaran->mataPelajaran->nama }}</span>
                            @if ($m->urutan > 0)
                                <span class="badge bg-secondary-lt text-secondary">Pertemuan {{ $m->urutan }}</span>
                            @endif
                        </div>

                        <h3 class="card-title mb-1">{{ $m->judul }}</h3>
                        <div class="text-secondary small mb-3">Guru: {{ $m->pengajaran->guru->name }}</div>

                        @if ($m->deskripsi)
                            <p class="text-secondary small flex-grow-1 mb-3">{{ Str::limit($m->deskripsi, 130) }}</p>
                        @else
                            <p class="text-secondary small fst-italic flex-grow-1 mb-3">Tidak ada deskripsi tambahan.</p>
                        @endif

                        <div class="border-top pt-3 mt-auto">
                            @if ($m->file_path)
                                <div class="small text-truncate text-secondary mb-2" title="{{ $m->file_name }}">
                                    <i class="bi {{ $m->file_icon }} me-1"></i>
                                    <strong class="text-body">{{ $m->file_name }}</strong>
                                </div>
                            @endif
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#detailMateri{{ $m->id }}">
                                    Detail
                                </button>
                                @if ($m->file_path)
                                    <a href="{{ route('siswa.materi.download', $m) }}" class="btn btn-primary btn-sm" title="Unduh {{ $m->file_name }}">
                                        <i class="bi bi-download me-1"></i> Unduh Berkas
                                    </a>
                                @else
                                    <span class="badge bg-secondary-lt text-secondary">Hanya Bacaan</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="detailMateri{{ $m->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">{{ $m->judul }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge bg-primary-lt text-primary">{{ $m->pengajaran->mataPelajaran->nama }}</span>
                                <span class="badge bg-secondary-lt text-secondary">Guru: {{ $m->pengajaran->guru->name }}</span>
                                @if ($m->urutan > 0)
                                    <span class="badge bg-secondary-lt text-secondary">Pertemuan {{ $m->urutan }}</span>
                                @endif
                            </div>
                            <div class="p-3 bg-light rounded border small mb-3" style="white-space: pre-line;">
                                {{ $m->deskripsi ?: 'Tidak ada deskripsi tambahan untuk materi ini.' }}
                            </div>
                            @if ($m->file_path)
                                <div class="d-flex align-items-center justify-content-between p-2 border rounded">
                                    <div class="small text-truncate me-2">
                                        <i class="bi {{ $m->file_icon }} me-1"></i> {{ $m->file_name }}
                                    </div>
                                    <a href="{{ route('siswa.materi.download', $m) }}" class="btn btn-sm btn-primary flex-shrink-0">
                                        <i class="bi bi-download me-1"></i> Unduh Berkas
                                    </a>
                                </div>
                            @endif
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card">
                    <x-empty-state
                        icon="bi-journal-x"
                        title="Belum ada materi pembelajaran"
                        subtitle="Materi pembelajaran untuk mata pelajaran ini belum diunggah oleh guru pengampu."
                    />
                </div>
            </div>
        @endforelse
    </div>

    @if ($materiList instanceof \Illuminate\Pagination\LengthAwarePaginator && $materiList->hasPages())
        <div class="mt-3">
            <x-pagination :paginator="$materiList" />
        </div>
    @endif
@endif
@endsection
