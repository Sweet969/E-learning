@extends('layouts.app')

@section('title', 'Forum Diskusi')

@section('content')
<x-breadcrumb :items="[['label' => 'Forum Diskusi', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Forum Diskusi Kelas</h4>
        <p class="text-muted small mb-0">Ruang interaksi, tanya jawab, dan diskusi pembelajaran interaktif antara guru dan siswa.</p>
    </div>
    <div>
        <a href="{{ route('guru.forum.create', ['pengajaran_id' => $selectedPengajaranId]) }}" class="btn btn-primary">
            <i class="bi bi-chat-square-plus me-1"></i> Buat Topik Diskusi
        </a>
    </div>
</div>

<x-card>
    <form method="GET" action="{{ route('guru.forum.index') }}" class="row g-2 mb-3">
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
                <a href="{{ route('guru.forum.index') }}" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-x-circle me-1"></i> Reset Filter
                </a>
            @endif
        </div>
    </form>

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
                                    {{ $t->pengajaran->kelas->nama_lengkap }} &bull; {{ $t->pengajaran->mataPelajaran->nama }}
                                </span>
                                <span class="badge {{ $t->user->isGuru() ? 'bg-primary' : 'bg-secondary' }}" style="font-size: 10px;">
                                    {{ ucfirst($t->user->role) }}
                                </span>
                                <span class="text-muted small">
                                    {{ $t->user->name }} &bull; {{ $t->created_at->diffForHumans() }}
                                </span>
                            </div>

                            <h5 class="mb-1">
                                <a href="{{ route('guru.forum.show', $t) }}" class="text-decoration-none text-dark fw-bold hover-primary">
                                    {{ $t->judul }}
                                </a>
                            </h5>

                            <p class="text-muted small mb-2" style="line-height: 1.5;">
                                {{ Str::limit($t->isi, 160) }}
                            </p>

                            <div class="d-flex align-items-center gap-3">
                                <a href="{{ route('guru.forum.show', $t) }}" class="btn btn-sm btn-outline-primary py-0 px-2 d-inline-flex align-items-center gap-1" style="font-size: 12px;">
                                    <i class="bi bi-chat-dots"></i>
                                    <span>{{ $t->replies_count }} Balasan</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div>
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" data-bs-toggle="modal" data-bs-target="#deleteTopik{{ $t->id }}">
                            <i class="bi bi-trash"></i>
                        </button>

                        <x-modal-confirm
                            id="deleteTopik{{ $t->id }}"
                            title="Hapus Topik Diskusi"
                            message="Apakah Anda yakin ingin menghapus topik '{{ $t->judul }}'? Seluruh komentar balasan juga akan terhapus."
                            :action="route('guru.forum.destroy', $t)"
                            method="DELETE"
                            confirmText="Ya, Hapus"
                            btnColor="danger"
                        />
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-5 text-muted">
                <i class="bi bi-chat-square-text fs-1 d-block mb-2 text-secondary"></i>
                Belum ada topik diskusi yang dibuat.
                <div class="mt-2">
                    <a href="{{ route('guru.forum.create') }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-circle me-1"></i> Mulai Topik Diskusi Pertama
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
@endsection
