@extends('layouts.app')

@section('title', 'Edit Video Pembelajaran')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Video Pembelajaran', 'url' => route('guru.video.index')],
    ['label' => 'Edit Video', 'url' => '']
]" />

<div class="row justify-content-center">
    <div class="col-lg-8">
        <x-card title="Edit Video Pembelajaran">
            <form action="{{ route('guru.video.update', $video) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label fw-semibold">Rombel Kelas & Mata Pelajaran <span class="text-danger">*</span></label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Kelas & Mapel --</option>
                        @foreach ($pengajaranList as $p)
                            <option value="{{ $p->id }}" {{ old('pengajaran_id', $video->pengajaran_id) == $p->id ? 'selected' : '' }}>
                                Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('pengajaran_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-9">
                        <label for="judul" class="form-label fw-semibold">Judul Video <span class="text-danger">*</span></label>
                        <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul', $video->judul) }}" required maxlength="200">
                        @error('judul')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-3">
                        <label for="urutan" class="form-label fw-semibold">Nomor Urutan</label>
                        <input type="number" name="urutan" id="urutan" class="form-control @error('urutan') is-invalid @enderror" value="{{ old('urutan', $video->urutan) }}" min="0">
                        @error('urutan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="url_video" class="form-label fw-semibold">Tautan / URL Video YouTube <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-youtube text-danger"></i></span>
                        <input type="url" name="url_video" id="url_video" class="form-control @error('url_video') is-invalid @enderror" value="{{ old('url_video', $video->url_video) }}" required>
                    </div>
                    @error('url_video')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                @if ($video->embed_url)
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-muted small">Preview Video Saat Ini:</label>
                        <div class="ratio ratio-16x9 rounded overflow-hidden shadow-sm" style="max-height: 320px;">
                            <iframe src="{{ $video->embed_url }}" title="{{ $video->judul }}" allowfullscreen></iframe>
                        </div>
                    </div>
                @endif

                <div class="mb-4">
                    <label for="deskripsi" class="form-label fw-semibold">Deskripsi / Catatan Tambahan</label>
                    <textarea name="deskripsi" id="deskripsi" rows="4" class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $video->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('guru.video.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
