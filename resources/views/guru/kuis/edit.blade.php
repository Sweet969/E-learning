@extends('layouts.app')

@section('title', 'Edit Kuis Online')

@section('page-header')
<x-page-header
    title="Edit Kuis Online"
    subtitle="Perbarui konfigurasi kuis {{ $kuis->judul }}."
    :breadcrumbs="[
        ['label' => 'Kuis Online', 'url' => route('guru.kuis.index')],
        ['label' => 'Edit Kuis', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form action="{{ route('guru.kuis.update', $kuis) }}" method="POST">
            @csrf
            @method('PUT')
            <x-form-section title="Detail Kuis Online" icon="bi-pencil-square">
                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label required">Rombel Kelas &amp; Mata Pelajaran</label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Kelas &amp; Mapel --</option>
                        @foreach ($pengajaranList as $p)
                            <option value="{{ $p->id }}" {{ old('pengajaran_id', $kuis->pengajaran_id) == $p->id ? 'selected' : '' }}>
                                Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('pengajaran_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="judul" class="form-label required">Judul Kuis</label>
                    <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul', $kuis->judul) }}" required maxlength="200">
                    @error('judul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label">Deskripsi / Petunjuk Pengerjaan</label>
                    <textarea name="deskripsi" id="deskripsi" rows="3" class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $kuis->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="durasi_menit" class="form-label required">Durasi Waktu (Menit)</label>
                        <div class="input-group">
                            <input type="number" name="durasi_menit" id="durasi_menit" class="form-control @error('durasi_menit') is-invalid @enderror" value="{{ old('durasi_menit', $kuis->durasi_menit) }}" min="1" max="360" required>
                            <span class="input-group-text">Menit</span>
                        </div>
                        @error('durasi_menit')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="max_percobaan" class="form-label required">Batas Percobaan Pengerjaan</label>
                        <div class="input-group">
                            <input type="number" name="max_percobaan" id="max_percobaan" class="form-control @error('max_percobaan') is-invalid @enderror" value="{{ old('max_percobaan', $kuis->max_percobaan) }}" min="1" max="10" required>
                            <span class="input-group-text">Kali</span>
                        </div>
                        @error('max_percobaan')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="waktu_mulai" class="form-label required">Waktu Mulai Kuis</label>
                        <input type="datetime-local" name="waktu_mulai" id="waktu_mulai" class="form-control @error('waktu_mulai') is-invalid @enderror" value="{{ old('waktu_mulai', $kuis->waktu_mulai ? $kuis->waktu_mulai->format('Y-m-d\TH:i') : '') }}" required>
                        @error('waktu_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="waktu_selesai" class="form-label required">Waktu Selesai / Ditutup</label>
                        <input type="datetime-local" name="waktu_selesai" id="waktu_selesai" class="form-control @error('waktu_selesai') is-invalid @enderror" value="{{ old('waktu_selesai', $kuis->waktu_selesai ? $kuis->waktu_selesai->format('Y-m-d\TH:i') : '') }}" required>
                        @error('waktu_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <x-slot:footer>
                    <a href="{{ route('guru.kuis.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-circle me-1"></i> Simpan Perubahan
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
