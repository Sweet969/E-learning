@extends('layouts.app')

@section('title', 'Tambah Video Pembelajaran')

@section('page-header')
<x-page-header
    title="Tambah Video Pembelajaran"
    subtitle="Bagikan video YouTube pendukung materi untuk siswa."
    :breadcrumbs="[
        ['label' => 'Video Pembelajaran', 'url' => route('guru.video.index')],
        ['label' => 'Tambah Video', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form action="{{ route('guru.video.store') }}" method="POST">
            @csrf
            <x-form-section title="Detail Video Pembelajaran" icon="bi-play-btn">
                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label required">Rombel Kelas &amp; Mata Pelajaran</label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Kelas &amp; Mapel yang Diampu --</option>
                        @foreach ($pengajaranList as $p)
                            <option value="{{ $p->id }}" {{ old('pengajaran_id', $selectedPengajaranId) == $p->id ? 'selected' : '' }}>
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
                        <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul') }}" placeholder="Contoh: Video Penjelasan Konsep Gravitasi Newton" required maxlength="200">
                        @error('judul')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-3">
                        <label for="urutan" class="form-label">Nomor Urutan</label>
                        <input type="number" name="urutan" id="urutan" class="form-control @error('urutan') is-invalid @enderror" value="{{ old('urutan', 1) }}" min="0">
                        @error('urutan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="url_video" class="form-label required">Tautan / URL Video YouTube</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-youtube text-danger"></i></span>
                        <input type="url" name="url_video" id="url_video" class="form-control @error('url_video') is-invalid @enderror" value="{{ old('url_video') }}" placeholder="https://www.youtube.com/watch?v=..." required>
                    </div>
                    <div class="form-hint">Mendukung format watch?v=..., tautan pendek youtu.be/..., atau YouTube Shorts.</div>
                    @error('url_video')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label for="deskripsi" class="form-label">Deskripsi / Catatan Tambahan</label>
                    <textarea name="deskripsi" id="deskripsi" rows="4" class="form-control @error('deskripsi') is-invalid @enderror" placeholder="Tuliskan catatan penting atau instruksi menonton video...">{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <x-slot:footer>
                    <a href="{{ route('guru.video.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-play-btn me-1"></i> Simpan Video Pembelajaran
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
