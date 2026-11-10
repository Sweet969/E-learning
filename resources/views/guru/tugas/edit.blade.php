@extends('layouts.app')

@section('title', 'Edit Tugas Siswa')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Tugas Siswa', 'url' => route('guru.tugas.index')],
    ['label' => 'Edit Tugas', 'url' => '']
]" />

<div class="row justify-content-center">
    <div class="col-lg-8">
        <x-card title="Edit Data Penugasan">
            <form action="{{ route('guru.tugas.update', $tugas) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label fw-semibold">Rombel Kelas & Mata Pelajaran <span class="text-danger">*</span></label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Kelas & Mapel --</option>
                        @foreach ($pengajaranList as $p)
                            <option value="{{ $p->id }}" {{ old('pengajaran_id', $tugas->pengajaran_id) == $p->id ? 'selected' : '' }}>
                                Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('pengajaran_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="judul" class="form-label fw-semibold">Judul Tugas <span class="text-danger">*</span></label>
                    <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul', $tugas->judul) }}" required maxlength="200">
                    @error('judul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label fw-semibold">Petunjuk & Instruksi Tugas <span class="text-danger">*</span></label>
                    <textarea name="deskripsi" id="deskripsi" rows="5" class="form-control @error('deskripsi') is-invalid @enderror" required>{{ old('deskripsi', $tugas->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Tipe Pengumpulan Jawaban <span class="text-danger">*</span></label>
                        <div class="d-flex flex-column gap-2 mt-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipe_pengumpulan" id="tipe_file" value="file" {{ old('tipe_pengumpulan', $tugas->tipe_pengumpulan) === 'file' ? 'checked' : '' }}>
                                <label class="form-check-label d-flex align-items-center gap-1" for="tipe_file">
                                    <i class="bi bi-file-earmark-arrow-up text-primary"></i>
                                    <span>Upload File</span>
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipe_pengumpulan" id="tipe_teks" value="teks" {{ old('tipe_pengumpulan', $tugas->tipe_pengumpulan) === 'teks' ? 'checked' : '' }}>
                                <label class="form-check-label d-flex align-items-center gap-1" for="tipe_teks">
                                    <i class="bi bi-textarea-t text-secondary"></i>
                                    <span>Teks / Esai</span>
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipe_pengumpulan" id="tipe_youtube" value="link_youtube" {{ old('tipe_pengumpulan', $tugas->tipe_pengumpulan) === 'link_youtube' ? 'checked' : '' }}>
                                <label class="form-check-label d-flex align-items-center gap-1" for="tipe_youtube">
                                    <i class="bi bi-youtube text-danger"></i>
                                    <span>Link Video YouTube</span>
                                </label>
                            </div>
                        </div>
                        @error('tipe_pengumpulan')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="batas_pengumpulan" class="form-label fw-semibold">Batas Waktu Pengumpulan (Deadline) <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="batas_pengumpulan" id="batas_pengumpulan" class="form-control @error('batas_pengumpulan') is-invalid @enderror" value="{{ old('batas_pengumpulan', $tugas->batas_pengumpulan->format('Y-m-d\TH:i')) }}" required>
                        @error('batas_pengumpulan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Berkas Soal Saat Ini</label>
                    @if ($tugas->file_soal)
                        <div class="p-2 border rounded bg-light d-flex align-items-center justify-content-between mb-2">
                            <span class="small text-truncate"><i class="bi bi-file-earmark-text me-1"></i> {{ basename($tugas->file_soal) }}</span>
                            <a href="{{ asset('storage/' . $tugas->file_soal) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-download me-1"></i> Unduh File
                            </a>
                        </div>
                    @else
                        <div class="text-muted small mb-2">Tidak ada berkas soal terlampir.</div>
                    @endif

                    <label for="file_soal" class="form-label fw-semibold">Ganti Berkas Soal (Opsional)</label>
                    <input type="file" name="file_soal" id="file_soal" class="form-control @error('file_soal') is-invalid @enderror" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar,.txt,.jpg,.jpeg,.png">
                    @error('file_soal')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('guru.tugas.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
