@extends('layouts.app')

@section('title', 'Edit Materi Pembelajaran')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Materi Pembelajaran', 'url' => route('guru.materi.index')],
    ['label' => 'Edit Materi', 'url' => '']
]" />

<div class="row justify-content-center">
    <div class="col-lg-8">
        <x-card title="Edit Materi Pembelajaran">
            <form action="{{ route('guru.materi.update', $materi) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label fw-semibold">Rombel Kelas & Mata Pelajaran <span class="text-danger">*</span></label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Kelas & Mapel --</option>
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
                        <label for="judul" class="form-label fw-semibold">Judul Materi <span class="text-danger">*</span></label>
                        <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul', $materi->judul) }}" required maxlength="200">
                        @error('judul')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-3">
                        <label for="urutan" class="form-label fw-semibold">Nomor Urutan</label>
                        <input type="number" name="urutan" id="urutan" class="form-control @error('urutan') is-invalid @enderror" value="{{ old('urutan', $materi->urutan) }}" min="0">
                        @error('urutan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label fw-semibold">Deskripsi / Petunjuk Belajar</label>
                    <textarea name="deskripsi" id="deskripsi" rows="4" class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $materi->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Berkas File Saat Ini</label>
                    @if ($materi->file_path)
                        <div class="p-2 border rounded bg-light d-flex align-items-center justify-content-between mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi {{ $materi->file_icon }} fs-4"></i>
                                <div>
                                    <div class="small fw-semibold text-truncate" style="max-width: 350px;">{{ $materi->file_name }}</div>
                                    <div class="text-muted" style="font-size: 11px;">Format: {{ strtoupper($materi->file_extension) }}</div>
                                </div>
                            </div>
                            <a href="{{ route('guru.materi.download', $materi) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-download me-1"></i> Unduh File
                            </a>
                        </div>
                    @else
                        <div class="text-muted small mb-2">Belum ada file materi terlampir.</div>
                    @endif

                    <label for="file_materi" class="form-label fw-semibold">Ganti Berkas File (Opsional)</label>
                    <input type="file" name="file_materi" id="file_materi" class="form-control @error('file_materi') is-invalid @enderror" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar,.txt,.jpg,.jpeg,.png">
                    <div class="form-text">Biarkan kosong jika tidak ingin mengubah berkas saat ini.</div>
                    @error('file_materi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('guru.materi.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
