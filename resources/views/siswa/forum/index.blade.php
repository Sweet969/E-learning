@extends('layouts.app')

@section('title', 'Forum Diskusi')

@section('content')
<x-breadcrumb :items="[['label' => 'Forum Diskusi', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Forum Diskusi Pembelajaran</h4>
        <p class="text-muted small mb-0">Diskusikan materi dan tanyakan hal-hal yang belum dipahami bersama guru dan teman sekelas Anda.</p>
    </div>
    @if ($kelas)
        <div>
            <a href="{{ route('siswa.forum.create', ['pengajaran_id' => $selectedPengajaranId]) }}" class="btn btn-primary">
                <i class="bi bi-chat-square-plus me-1"></i> Mulai Diskusi / Tanya Guru
            </a>
        </div>
    @endif
</div>

@if (!$kelas)
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
        <div>
            <strong>Anda belum ditempatkan pada kelas aktif!</strong>
        </div>
    </div>
@else
    <!-- Filter Mapel -->
    <x-card class="mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="fw-semibold text-muted small text-uppercase" style="letter-spacing: 0.05em;">
                <i class="bi bi-funnel me-1"></i> Filter Mata Pelajaran
            </div>
            @if ($selectedPengajaranId)
                <a href="{{ route('siswa.forum.index') }}" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 12px;">
                    <i class="bi bi-x me-1"></i> Tampilkan Semua Mapel
                </a>
            @endif
        </div>
        <hr class="my-2">
        <div class="d-flex flex-wrap gap-2 pt-1">
            <a href="{{ route('siswa.forum.index') }}" class="btn btn-sm {{ !$selectedPengajaranId ? 'btn-primary' : 'btn-outline-secondary' }}">
                Semua Mapel
            </a>
            @foreach ($pengajaranList as $p)
                <a href="{{ route('siswa.forum.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm {{ $selectedPengajaranId == $p->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ $p->mataPelajaran->nama }}
                </a>
            @endforeach
        </div>
    </x-card>

    <x-card>
        <div class="list-group list-group-flush">
            @forelse ($topikList as $t)
                <div class="list-group-item py-3 px-0 border-bottom">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div class="d-flex gap-3">
                            <div class="rounded-circle bg-light border text-dark d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 44px; height: 44px;">
                                {{ strtoupper(substr($t->user->name, 0, 1)) }}
                            </div>

                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        {{ $t->pengajaran->mataPelajaran->nama }}
                                    </span>
                                    <span class="badge {{ $t->user->isGuru() ? 'bg-primary' : 'bg-secondary' }}" style="font-size: 10px;">
                                        {{ ucfirst($t->user->role) }}
                                    </span>
                                    <span class="text-muted small">
                                        {{ $t->user->name }} &bull; {{ $t->created_at->diffForHumans() }}
                                    </span>
                                </div>

                                <h5 class="mb-1">
                                    <a href="{{ route('siswa.forum.show', $t) }}" class="text-decoration-none text-dark fw-bold hover-primary">
                                        {{ $t->judul }}
                                    </a>
                                </h5>

                                <p class="text-muted small mb-2" style="line-height: 1.5;">
                                    {{ Str::limit($t->isi, 160) }}
                                </p>

                                <div class="d-flex align-items-center gap-3">
                                    <a href="{{ route('siswa.forum.show', $t) }}" class="btn btn-sm btn-outline-primary py-0 px-2 d-inline-flex align-items-center gap-1" style="font-size: 12px;">
                                        <i class="bi bi-chat-dots"></i>
                                        <span>{{ $t->replies_count }} Balasan</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        @if ($t->user_id === auth()->id())
                            <div>
                                <form action="{{ route('siswa.forum.destroy', $t) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus topik Anda?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus topik">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-chat-square-dots fs-1 d-block mb-2 text-secondary"></i>
                    Belum ada topik diskusi yang dibuat untuk kelas ini.
                    <div class="mt-2">
                        <a href="{{ route('siswa.forum.create') }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-circle me-1"></i> Mulai Diskusi Pertama
                        </a>
                    </div>
                </div>
            @endforelse
        </div>

        @if ($topikList->hasPages())
            <div class="mt-3">
                {{ $topikList->links() }}
            </div>
        @endif
    </x-card>
@endif
@endsection
