@extends('layouts.app')

@section('title', 'Forum Diskusi')

@section('page-header')
<x-page-header
    title="Forum Diskusi Pembelajaran"
    subtitle="Diskusikan materi dan tanyakan hal yang belum dipahami bersama guru dan teman sekelas."
    :breadcrumbs="[['label' => 'Forum Diskusi', 'url' => '']]"
>
    @if ($kelas)
        <x-slot:actions>
            <a href="{{ route('siswa.forum.create', ['pengajaran_id' => $selectedPengajaranId]) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-chat-square-plus me-1"></i> Mulai Diskusi / Tanya Guru
            </a>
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
                    <a href="{{ route('siswa.forum.index') }}" class="btn btn-sm {{ !$selectedPengajaranId ? 'btn-primary' : 'btn-outline-secondary' }}">
                        Semua Mapel
                    </a>
                    @foreach ($pengajaranList as $p)
                        <a href="{{ route('siswa.forum.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm {{ $selectedPengajaranId == $p->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                            {{ $p->mataPelajaran->nama }}
                        </a>
                    @endforeach
                </div>
                @if ($selectedPengajaranId)
                    <a href="{{ route('siswa.forum.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        @if ($topikList->isEmpty())
            <x-empty-state icon="bi-chat-square-dots" title="Belum ada topik diskusi yang dibuat untuk kelas ini.">
                <a href="{{ route('siswa.forum.create') }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-circle me-1"></i> Mulai Diskusi Pertama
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
                                        <span class="badge bg-primary-lt text-primary">{{ $t->pengajaran->mataPelajaran->nama }}</span>
                                        <span class="badge {{ $t->user->isGuru() ? 'bg-primary text-white' : 'bg-secondary-lt text-secondary' }}">
                                            {{ ucfirst($t->user->role) }}
                                        </span>
                                        <span class="text-secondary small">
                                            {{ $t->user->name }} &bull; {{ $t->created_at->locale('id')->diffForHumans() }}
                                        </span>
                                    </div>

                                    <h4 class="mb-1">
                                        <a href="{{ route('siswa.forum.show', $t) }}" class="text-decoration-none text-body fw-semibold">
                                            {{ $t->judul }}
                                        </a>
                                    </h4>

                                    <p class="text-secondary small mb-2">{{ Str::limit($t->isi, 160) }}</p>

                                    <a href="{{ route('siswa.forum.show', $t) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-chat-dots me-1"></i>{{ $t->replies_count }} Balasan
                                    </a>
                                </div>
                            </div>

                            @if ($t->user_id === auth()->id())
                                <form action="{{ route('siswa.forum.destroy', $t) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus topik Anda?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus topik">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @endif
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
@endif
@endsection
