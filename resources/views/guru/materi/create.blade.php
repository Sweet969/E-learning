@extends('layouts.app')

@section('title', 'Unggah Materi Pembelajaran')

@section('page-header')
<x-page-header
    title="Unggah Materi Pembelajaran"
    subtitle="Bagikan modul, bahan bacaan, atau presentasi ke kelas yang Anda ampu."
    :breadcrumbs="[
        ['label' => 'Materi Pembelajaran', 'url' => route('guru.materi.index')],
        ['label' => 'Unggah Baru', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form action="{{ route('guru.materi.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <x-form-section title="Form Unggah Materi Pembelajaran" icon="bi-cloud-arrow-up">
                @include('guru.mapel._context-fields', ['contextUid' => 'materi-create'])

                <div class="row g-3 mb-3">
                    <div class="col-md-9">
                        <label for="judul" class="form-label required">Judul Materi</label>
                        <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul') }}" placeholder="Contoh: Bab 1: Pengenalan Aljabar Linear" required maxlength="200">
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
                    <label for="deskripsi" class="form-label">Deskripsi / Petunjuk Belajar</label>
                    <textarea name="deskripsi" id="deskripsi" rows="4" class="form-control @error('deskripsi') is-invalid @enderror" placeholder="Tuliskan petunjuk pembelajaran atau rangkuman pokok bahasan materi ini...">{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="file_materi" class="form-label required">Berkas File Materi</label>
                    <input type="file" name="file_materi" id="file_materi" class="form-control @error('file_materi') is-invalid @enderror" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar,.txt,.jpg,.jpeg,.png" required>
                    <div class="form-hint">Format didukung: PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, ZIP, RAR, Gambar (Maks. 20 MB).</div>
                    @error('file_materi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-check form-switch">
                    <input type="hidden" name="is_published" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_published" name="is_published" value="1" {{ old('is_published', '1') == '1' ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_published">Terbitkan materi untuk siswa</label>
                </div>

                <x-slot:footer>
                    <a href="{{ !empty($dariMapelId) ? route('guru.mapel.show', $dariMapelId) : route('guru.materi.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-cloud-arrow-up me-1"></i> Simpan &amp; Unggah Materi
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
