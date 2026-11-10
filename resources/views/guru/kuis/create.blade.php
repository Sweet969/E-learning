@extends('layouts.app')

@section('title', 'Buat Kuis Baru')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Kuis Online', 'url' => route('guru.kuis.index')],
    ['label' => 'Buat Kuis Baru', 'url' => '']
]" />

<div class="row justify-content-center">
    <div class="col-lg-8">
        <x-card title="Form Buat Kuis Baru">
            <form action="{{ route('guru.kuis.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label fw-semibold">Rombel Kelas & Mata Pelajaran <span class="text-danger">*</span></label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Kelas & Mapel yang Diampu --</option>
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
                    <label for="judul" class="form-label fw-semibold">Judul Kuis <span class="text-danger">*</span></label>
                    <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul') }}" placeholder="Contoh: Kuis Harian 1: Logika Matematika" required maxlength="200">
                    @error('judul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label fw-semibold">Deskripsi / Petunjuk Pengerjaan</label>
                    <textarea name="deskripsi" id="deskripsi" rows="3" class="form-control @error('deskripsi') is-invalid @enderror" placeholder="Tuliskan petunjuk pengerjaan kuis...">{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="durasi_menit" class="form-label fw-semibold">Durasi Waktu (Menit) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" name="durasi_menit" id="durasi_menit" class="form-control @error('durasi_menit') is-invalid @enderror" value="{{ old('durasi_menit', 60) }}" min="1" max="360" required>
                            <span class="input-group-text">Menit</span>
                        </div>
                        <div class="form-text">Batas waktu pengerjaan saat siswa memulai kuis.</div>
                        @error('durasi_menit')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="max_percobaan" class="form-label fw-semibold">Batas Percobaan Pengerjaan <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" name="max_percobaan" id="max_percobaan" class="form-control @error('max_percobaan') is-invalid @enderror" value="{{ old('max_percobaan', 1) }}" min="1" max="10" required>
                            <span class="input-group-text">Kali</span>
                        </div>
                        <div class="form-text">Berapa kali siswa boleh mengulang pengerjaan kuis.</div>
                        @error('max_percobaan')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="waktu_mulai" class="form-label fw-semibold">Waktu Mulai Kuis <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="waktu_mulai" id="waktu_mulai" class="form-control @error('waktu_mulai') is-invalid @enderror" value="{{ old('waktu_mulai', now()->format('Y-m-d\TH:i')) }}" required>
                        @error('waktu_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="waktu_selesai" class="form-label fw-semibold">Waktu Selesai / Ditutup <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="waktu_selesai" id="waktu_selesai" class="form-control @error('waktu_selesai') is-invalid @enderror" value="{{ old('waktu_selesai', now()->addDays(2)->format('Y-m-d\TH:i')) }}" required>
                        @error('waktu_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('guru.kuis.index') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-arrow-right-circle me-1"></i> Simpan & Lanjut Buat Soal
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
