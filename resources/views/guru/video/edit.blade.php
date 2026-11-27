@extends('layouts.app')

@section('title', 'Edit Video Pembelajaran')

@section('page-header')
<x-page-header
    title="Edit Video Pembelajaran"
    subtitle="Perbarui informasi atau tautan video {{ $video->judul }}."
    :breadcrumbs="[
        ['label' => 'Video Pembelajaran', 'url' => route('guru.video.index')],
        ['label' => 'Edit Video', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form action="{{ route('guru.video.update', $video) }}" method="POST">
            @csrf
            @method('PUT')
            <x-form-section title="Data Video Pembelajaran" icon="bi-pencil-square">
                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label required">Rombel Kelas &amp; Mata Pelajaran</label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Kelas &amp; Mapel --</option>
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
                        <label for="judul" class="form-label required">Judul Video</label>
                        <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul', $video->judul) }}" required maxlength="200">
                        @error('judul')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-3">
                        <label for="urutan" class="form-label">Nomor Urutan</label>
                        <input type="number" name="urutan" id="urutan" class="form-control @error('urutan') is-invalid @enderror" value="{{ old('urutan', $video->urutan) }}" min="0">
                        @error('urutan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="url_video" class="form-label required">Tautan / URL Video YouTube</label>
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
                        <label class="form-label text-secondary small">Preview Video Saat Ini:</label>
                        <div class="ratio ratio-16x9 rounded overflow-hidden border" style="max-height: 320px;">
                            <iframe src="{{ $video->embed_url }}" title="{{ $video->judul }}" allowfullscreen></iframe>
                        </div>
                    </div>
                @endif

                <div>
                    <label for="deskripsi" class="form-label">Deskripsi / Catatan Tambahan</label>
                    <textarea name="deskripsi" id="deskripsi" rows="4" class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $video->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <x-slot:footer>
                    <a href="{{ route('guru.video.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
