@extends('layouts.app')

@section('title', $forum->judul)

@section('page-header')
<x-page-header
    title="{{ $forum->judul }}"
    subtitle="{{ $forum->pengajaran->mataPelajaran->nama }}"
    :breadcrumbs="[
        ['label' => 'Forum Diskusi', 'url' => route('siswa.forum.index')],
        ['label' => 'Topik Diskusi', 'url' => ''],
    ]"
>
    <x-slot:actions>
        @if ($forum->user_id === auth()->id())
            <form action="{{ route('siswa.forum.destroy', $forum) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus topik ini?')" class="d-inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash me-1"></i> Hapus Topik
                </button>
            </form>
        @endif
        <a href="{{ route('siswa.forum.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="avatar avatar-md rounded-circle bg-primary text-white">
                            {{ strtoupper(substr($forum->user->name, 0, 1)) }}
                        </span>
                        <div>
                            <div class="fw-bold text-body">{{ $forum->user->name }}</div>
                            <div class="d-flex align-items-center gap-2 small text-secondary">
                                <span class="badge {{ $forum->user->isGuru() ? 'bg-primary text-white' : 'bg-secondary-lt text-secondary' }}">
                                    {{ ucfirst($forum->user->role) }}
                                </span>
                                <span>&bull; {{ $forum->created_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB</span>
                            </div>
                        </div>
                    </div>
                    <span class="badge bg-primary-lt text-primary">
                        <i class="bi bi-chat-dots me-1"></i>{{ $forum->replies->count() }} Tanggapan
                    </span>
                </div>

                <div class="text-body" style="line-height: 1.65; white-space: pre-line;">
                    {{ $forum->isi }}
                </div>
            </div>
        </div>

        <h3 class="mb-3">Tanggapan &amp; Diskusi ({{ $forum->replies->count() }})</h3>

        @forelse ($forum->replies as $balasan)
            <div class="card mb-2 {{ $balasan->user->isGuru() ? 'border-primary' : '' }}">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar avatar-xs rounded-circle {{ $balasan->user->isGuru() ? 'bg-primary text-white' : 'bg-secondary-lt text-body' }}">
                                {{ strtoupper(substr($balasan->user->name, 0, 1)) }}
                            </span>
                            <span class="fw-semibold text-body">{{ $balasan->user->name }}</span>
                            <span class="badge {{ $balasan->user->isGuru() ? 'bg-primary text-white' : 'bg-secondary-lt text-secondary' }}">
                                {{ ucfirst($balasan->user->role) }}
                            </span>
                            <span class="text-secondary small">{{ $balasan->created_at->locale('id')->diffForHumans() }}</span>
                        </div>

                        @if ($balasan->user_id === auth()->id())
                            <form action="{{ route('siswa.forum.destroy', $balasan) }}" method="POST" onsubmit="return confirm('Hapus komentar Anda?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-ghost-danger p-1" title="Hapus komentar">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="text-body ps-4" style="white-space: pre-line; line-height: 1.55;">
                        {{ $balasan->isi }}
                    </div>
                </div>
            </div>
        @empty
            <div class="card mb-3">
                <x-empty-state icon="bi-chat-dots" title="Belum ada tanggapan pada topik ini." />
            </div>
        @endforelse

        <form action="{{ route('siswa.forum.reply', $forum) }}" method="POST" class="mt-3">
            @csrf
            <x-form-section title="Tulis Tanggapan Anda" icon="bi-reply">
                <textarea name="isi" id="isi" rows="4" class="form-control @error('isi') is-invalid @enderror" placeholder="Tuliskan komentar atau pertanyaan lanjutan Anda..." required></textarea>
                @error('isi')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <x-slot:footer>
                    <span class="text-secondary small">Gunakan bahasa yang santun dalam diskusi kelas.</span>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-send-fill me-1"></i> Kirim Tanggapan
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
