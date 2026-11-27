@extends('layouts.app')

@section('title', 'Forum Diskusi')

@section('page-header')
<x-page-header
    title="Forum Diskusi Kelas"
    subtitle="Ruang tanya jawab dan diskusi pembelajaran antara guru dan siswa."
    :breadcrumbs="[['label' => 'Forum Diskusi', 'url' => '']]"
>
    <x-slot:actions>
        <a href="{{ route('guru.forum.create', ['pengajaran_id' => $selectedPengajaranId]) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-chat-square-plus me-1"></i> Buat Topik Diskusi
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<x-toolbar :action="route('guru.forum.index')">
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
            <a href="{{ route('guru.forum.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-x-circle me-1"></i> Reset Filter
            </a>
        </div>
    @endif
</x-toolbar>

<div class="card">
    @if ($topikList->isEmpty())
        <x-empty-state icon="bi-chat-square-text" title="Belum ada topik diskusi yang dibuat.">
            <a href="{{ route('guru.forum.create') }}" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-circle me-1"></i> Mulai Topik Diskusi Pertama
            </a>
        </x-empty-state>
    @else
        <div class="list-group list-group-flush">
            @foreach ($topikList as $t)
                <div class="list-group-item py-3">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div class="d-flex gap-3 min-w-0">
                            <span class="avatar rounded-circle bg-primary-lt text-primary flex-shrink-0">
                                {{ strtoupper(substr($t->user->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <span class="badge bg-primary-lt text-primary">
                                        {{ $t->pengajaran->kelas->nama_lengkap }} &bull; {{ $t->pengajaran->mataPelajaran->nama }}
                                    </span>
                                    <span class="badge {{ $t->user->isGuru() ? 'bg-primary text-white' : 'bg-secondary-lt text-secondary' }}">
                                        {{ ucfirst($t->user->role) }}
                                    </span>
                                    <span class="text-secondary small">
                                        {{ $t->user->name }} &bull; {{ $t->created_at->locale('id')->diffForHumans() }}
                                    </span>
                                </div>

                                <h4 class="mb-1">
                                    <a href="{{ route('guru.forum.show', $t) }}" class="text-decoration-none text-body fw-semibold">
                                        {{ $t->judul }}
                                    </a>
                                </h4>

                                <p class="text-secondary small mb-2">{{ Str::limit($t->isi, 160) }}</p>

                                <a href="{{ route('guru.forum.show', $t) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-chat-dots me-1"></i>{{ $t->replies_count }} Balasan
                                </a>
                            </div>
                        </div>

                        <button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0" data-bs-toggle="modal" data-bs-target="#deleteTopik{{ $t->id }}" title="Hapus Topik">
                            <i class="bi bi-trash"></i>
                        </button>

                        <x-modal-confirm
                            id="deleteTopik{{ $t->id }}"
                            title="Hapus Topik Diskusi"
                            message="Apakah Anda yakin ingin menghapus topik '{{ $t->judul }}'? Seluruh komentar balasan juga akan terhapus."
                            :formAction="route('guru.forum.destroy', $t)"
                            formMethod="DELETE"
                            confirmText="Ya, Hapus"
                            confirmClass="btn-danger"
                        />
                    </div>
                </div>
            @endforeach
        </div>

        @if ($topikList->hasPages())
            <div class="card-footer">
                <x-pagination :paginator="$topikList" />
            </div>
        @endif
    @endif
</div>
@endsection
