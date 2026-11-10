@extends('layouts.app')

@section('title', $forum->judul)

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Forum Diskusi', 'url' => route('siswa.forum.index')],
    ['label' => 'Topik Diskusi', 'url' => '']
]" />

<div class="row justify-content-center">
    <div class="col-lg-9">
        <!-- Topik Utama -->
        <div class="card mb-4 border shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-5" style="width: 48px; height: 48px;">
                            {{ strtoupper(substr($forum->user->name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="fw-bold text-dark fs-6">{{ $forum->user->name }}</div>
                            <div class="d-flex align-items-center gap-2 small text-muted">
                                <span class="badge {{ $forum->user->isGuru() ? 'bg-primary' : 'bg-secondary' }}" style="font-size: 10px;">
                                    {{ ucfirst($forum->user->role) }}
                                </span>
                                <span>&bull; {{ $forum->created_at->format('d M Y, H:i') }} WIB</span>
                            </div>
                        </div>
                    </div>

                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                        {{ $forum->pengajaran->mataPelajaran->nama }}
                    </span>
                </div>

                <h4 class="fw-bold text-dark mb-3">{{ $forum->judul }}</h4>

                <div class="text-secondary mb-4" style="line-height: 1.7; white-space: pre-line; font-size: 15px;">
                    {{ $forum->isi }}
                </div>

                <div class="d-flex justify-content-between align-items-center border-top pt-3">
                    <span class="text-muted small">
                        <i class="bi bi-chat-dots me-1"></i> {{ $forum->replies->count() }} Tanggapan
                    </span>

                    @if ($forum->user_id === auth()->id())
                        <form action="{{ route('siswa.forum.destroy', $forum) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus topik ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-trash me-1"></i> Hapus Topik
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- Thread Balasan Komentar -->
        <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
            <i class="bi bi-chat-left-text text-primary"></i>
            <span>Tanggapan & Diskusi ({{ $forum->replies->count() }})</span>
        </h5>

        @forelse ($forum->replies as $balasan)
            <div class="card mb-3 border shadow-sm {{ $balasan->user->isGuru() ? 'border-primary-subtle' : '' }}">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle {{ $balasan->user->isGuru() ? 'bg-primary text-white' : 'bg-light text-dark border' }} d-flex align-items-center justify-content-center fw-bold small" style="width: 32px; height: 32px;">
                                {{ strtoupper(substr($balasan->user->name, 0, 1)) }}
                            </div>
                            <div>
                                <span class="fw-semibold text-dark">{{ $balasan->user->name }}</span>
                                <span class="badge {{ $balasan->user->isGuru() ? 'bg-primary' : 'bg-secondary' }} ms-1" style="font-size: 9px;">
                                    {{ ucfirst($balasan->user->role) }}
                                </span>
                                <span class="text-muted small ms-2" style="font-size: 11px;">{{ $balasan->created_at->diffForHumans() }}</span>
                            </div>
                        </div>

                        @if ($balasan->user_id === auth()->id())
                            <form action="{{ route('siswa.forum.destroy', $balasan) }}" method="POST" onsubmit="return confirm('Hapus komentar Anda?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus komentar">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="text-secondary ps-4 ms-2" style="white-space: pre-line; line-height: 1.5;">
                        {{ $balasan->isi }}
                    </div>
                </div>
            </div>
        @empty
            <div class="card border p-4 text-center text-muted mb-4 bg-light">
                <i class="bi bi-chat-dots fs-3 d-block mb-1 text-secondary"></i>
                Belum ada tanggapan pada topik ini.
            </div>
        @endforelse

        <!-- Form Tulis Balasan -->
        <div class="card border shadow-sm mt-4">
            <div class="card-header bg-white fw-bold">
                <i class="bi bi-reply me-1"></i> Tulis Tanggapan Anda
            </div>
            <div class="card-body p-3">
                <form action="{{ route('siswa.forum.reply', $forum) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <textarea name="isi" id="isi" rows="4" class="form-control @error('isi') is-invalid @enderror" placeholder="Tuliskan komentar atau pertanyaan lanjutan Anda..." required></textarea>
                        @error('isi')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send-fill me-1"></i> Kirim Tanggapan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
