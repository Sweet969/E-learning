@extends('layouts.app')

@section('title', 'Edit Materi Pembelajaran')

@section('page-header')
<x-page-header
    title="Edit Materi Pembelajaran"
    subtitle="Perbarui informasi atau ganti berkas materi {{ $materi->judul }}."
    :breadcrumbs="[
        ['label' => 'Materi Pembelajaran', 'url' => route('guru.materi.index')],
        ['label' => 'Edit Materi', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form action="{{ route('guru.materi.update', $materi) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <x-form-section title="Data Materi Pembelajaran" icon="bi-pencil-square">
                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label required">Rombel Kelas &amp; Mata Pelajaran</label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Kelas &amp; Mapel --</option>
                        @foreach ($pengajaranList as $p)
                            <option value="{{ $p->id }}" {{ old('pengajaran_id', $materi->pengajaran_id) == $p->id ? 'selected' : '' }}>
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
                        <label for="judul" class="form-label required">Judul Materi</label>
                        <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul', $materi->judul) }}" required maxlength="200">
                        @error('judul')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-3">
                        <label for="urutan" class="form-label">Nomor Urutan</label>
                        <input type="number" name="urutan" id="urutan" class="form-control @error('urutan') is-invalid @enderror" value="{{ old('urutan', $materi->urutan) }}" min="0">
                        @error('urutan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label">Deskripsi / Petunjuk Belajar</label>
                    <textarea name="deskripsi" id="deskripsi" rows="4" class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $materi->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label class="form-label">Berkas File Saat Ini</label>
                    @if ($materi->file_path)
                        <div class="p-2 border rounded bg-light d-flex align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <i class="bi {{ $materi->file_icon }} fs-4"></i>
                                <div class="min-w-0">
                                    <div class="small fw-semibold text-truncate">{{ $materi->file_name }}</div>
                                    <div class="text-secondary small">Format: {{ strtoupper($materi->file_extension) }}</div>
                                </div>
                            </div>
                            <a href="{{ route('guru.materi.download', $materi) }}" class="btn btn-sm btn-outline-primary flex-shrink-0">
                                <i class="bi bi-download me-1"></i> Unduh File
                            </a>
                        </div>
                    @else
                        <div class="text-secondary small mb-3">Belum ada file materi terlampir.</div>
                    @endif

                    <label for="file_materi" class="form-label">Ganti Berkas File (Opsional)</label>
                    <input type="file" name="file_materi" id="file_materi" class="form-control @error('file_materi') is-invalid @enderror" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar,.txt,.jpg,.jpeg,.png">
                    <div class="form-hint">Biarkan kosong jika tidak ingin mengubah berkas saat ini.</div>
                    @error('file_materi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <x-slot:footer>
                    <a href="{{ route('guru.materi.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
