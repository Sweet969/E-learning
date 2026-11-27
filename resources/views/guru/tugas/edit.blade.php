@extends('layouts.app')

@section('title', 'Edit Tugas Siswa')

@section('page-header')
<x-page-header
    title="Edit Tugas Siswa"
    subtitle="Perbarui instruksi, tenggat waktu, atau lampiran soal untuk {{ $tugas->judul }}."
    :breadcrumbs="[
        ['label' => 'Tugas Siswa', 'url' => route('guru.tugas.index')],
        ['label' => 'Edit Tugas', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form action="{{ route('guru.tugas.update', $tugas) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <x-form-section title="Data Penugasan" icon="bi-pencil-square">
                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label required">Rombel Kelas &amp; Mata Pelajaran</label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Kelas &amp; Mapel --</option>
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
                    <label for="judul" class="form-label required">Judul Tugas</label>
                    <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul', $tugas->judul) }}" required maxlength="200">
                    @error('judul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label required">Petunjuk &amp; Instruksi Tugas</label>
                    <textarea name="deskripsi" id="deskripsi" rows="5" class="form-control @error('deskripsi') is-invalid @enderror" required>{{ old('deskripsi', $tugas->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label required">Tipe Pengumpulan Jawaban</label>
                        <div class="d-flex flex-column gap-2 mt-1">
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="tipe_pengumpulan" id="tipe_file" value="file" {{ old('tipe_pengumpulan', $tugas->tipe_pengumpulan) === 'file' ? 'checked' : '' }}>
                                <span class="form-check-label">Upload File</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="tipe_pengumpulan" id="tipe_teks" value="teks" {{ old('tipe_pengumpulan', $tugas->tipe_pengumpulan) === 'teks' ? 'checked' : '' }}>
                                <span class="form-check-label">Teks / Esai</span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="tipe_pengumpulan" id="tipe_youtube" value="link_youtube" {{ old('tipe_pengumpulan', $tugas->tipe_pengumpulan) === 'link_youtube' ? 'checked' : '' }}>
                                <span class="form-check-label">Link Video YouTube</span>
                            </label>
                        </div>
                        @error('tipe_pengumpulan')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="batas_pengumpulan" class="form-label required">Batas Waktu Pengumpulan</label>
                        <input type="datetime-local" name="batas_pengumpulan" id="batas_pengumpulan" class="form-control @error('batas_pengumpulan') is-invalid @enderror" value="{{ old('batas_pengumpulan', $tugas->batas_pengumpulan->format('Y-m-d\TH:i')) }}" required>
                        @error('batas_pengumpulan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div>
                    <label class="form-label">Berkas Soal Saat Ini</label>
                    @if ($tugas->file_soal)
                        <div class="p-2 border rounded bg-light d-flex align-items-center justify-content-between gap-2 mb-3">
                            <span class="small text-truncate"><i class="bi bi-file-earmark-text me-1"></i> {{ $tugas->file_soal_name }}</span>
                            <a href="{{ route('guru.tugas.download-soal', $tugas) }}" class="btn btn-sm btn-outline-primary flex-shrink-0">
                                <i class="bi bi-download me-1"></i> Unduh File
                            </a>
                        </div>
                    @else
                        <div class="text-secondary small mb-3">Tidak ada berkas soal terlampir.</div>
                    @endif

                    <label for="file_soal" class="form-label">Ganti Berkas Soal (Opsional)</label>
                    <input type="file" name="file_soal" id="file_soal" class="form-control @error('file_soal') is-invalid @enderror" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar,.txt,.jpg,.jpeg,.png">
                    @error('file_soal')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <x-slot:footer>
                    <a href="{{ route('guru.tugas.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-circle me-1"></i> Simpan Perubahan
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
