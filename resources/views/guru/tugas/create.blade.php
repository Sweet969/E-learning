@extends('layouts.app')

@section('title', 'Buat Tugas Baru')

@section('page-header')
<x-page-header
    title="Buat Tugas Baru"
    subtitle="Susun penugasan baru dengan tipe jawaban file, teks, atau video YouTube."
    :breadcrumbs="[
        ['label' => 'Tugas Siswa', 'url' => route('guru.tugas.index')],
        ['label' => 'Buat Tugas Baru', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form action="{{ route('guru.tugas.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <x-form-section title="Detail Penugasan" icon="bi-clipboard2-plus">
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

                <div class="mb-3">
                    <label for="judul" class="form-label required">Judul Tugas</label>
                    <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul') }}" placeholder="Contoh: Latihan Soal Persamaan Kuadrat & Fungsi" required maxlength="200">
                    @error('judul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label required">Petunjuk &amp; Instruksi Tugas</label>
                    <textarea name="deskripsi" id="deskripsi" rows="5" class="form-control @error('deskripsi') is-invalid @enderror" placeholder="Tuliskan petunjuk pengerjaan tugas secara rinci..." required>{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label required">Tipe Pengumpulan Jawaban</label>
                        <div class="d-flex flex-column gap-2 mt-1">
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="tipe_pengumpulan" id="tipe_file" value="file" {{ old('tipe_pengumpulan', 'file') === 'file' ? 'checked' : '' }}>
                                <span class="form-check-label">
                                    <i class="bi bi-file-earmark-arrow-up text-primary me-1"></i>
                                    <strong>Upload File</strong> (PDF, DOCX, Foto)
                                </span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="tipe_pengumpulan" id="tipe_teks" value="teks" {{ old('tipe_pengumpulan') === 'teks' ? 'checked' : '' }}>
                                <span class="form-check-label">
                                    <i class="bi bi-textarea-t text-secondary me-1"></i>
                                    <strong>Teks / Esai</strong> (Langsung di web)
                                </span>
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="tipe_pengumpulan" id="tipe_youtube" value="link_youtube" {{ old('tipe_pengumpulan') === 'link_youtube' ? 'checked' : '' }}>
                                <span class="form-check-label">
                                    <i class="bi bi-youtube text-danger me-1"></i>
                                    <strong>Link Video YouTube</strong>
                                </span>
                            </label>
                        </div>
                        @error('tipe_pengumpulan')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="batas_pengumpulan" class="form-label required">Batas Waktu Pengumpulan</label>
                        <input type="datetime-local" name="batas_pengumpulan" id="batas_pengumpulan" class="form-control @error('batas_pengumpulan') is-invalid @enderror" value="{{ old('batas_pengumpulan', now()->addDays(7)->format('Y-m-d\TH:i')) }}" required>
                        <div class="form-hint">Siswa tidak dapat mengumpulkan setelah batas waktu ini.</div>
                        @error('batas_pengumpulan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="file_soal" class="form-label">Lampiran Berkas Soal (Opsional)</label>
                    <input type="file" name="file_soal" id="file_soal" class="form-control @error('file_soal') is-invalid @enderror" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar,.txt,.jpg,.jpeg,.png">
                    <div class="form-hint">Unggah lembar soal atau file pendukung tugas jika ada (Maks. 20 MB).</div>
                    @error('file_soal')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <x-slot:footer>
                    <a href="{{ route('guru.tugas.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-circle me-1"></i> Simpan &amp; Terbitkan Tugas
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
