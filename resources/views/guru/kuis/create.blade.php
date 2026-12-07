@extends('layouts.app')

@section('title', 'Buat Kuis Baru')

@section('page-header')
<x-page-header
    title="Buat Kuis Baru"
    subtitle="Atur jadwal, durasi, dan batas percobaan kuis untuk kelas yang Anda ampu."
    :breadcrumbs="[
        ['label' => 'Kuis Online', 'url' => route('guru.kuis.index')],
        ['label' => 'Buat Kuis Baru', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form action="{{ route('guru.kuis.store') }}" method="POST">
            @csrf
            <x-form-section title="Konfigurasi Kuis Baru" icon="bi-patch-question">
                @include('guru.mapel._context-fields', ['contextUid' => 'kuis-create'])
                @include('guru.kuis._ujian-fields')

                <div class="mb-3">
                    <label for="judul" class="form-label required">Judul Kuis</label>
                    <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul') }}" placeholder="Contoh: Kuis Harian 1: Logika Matematika" required maxlength="200">
                    @error('judul')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label">Deskripsi / Petunjuk Pengerjaan</label>
                    <textarea name="deskripsi" id="deskripsi" rows="3" class="form-control @error('deskripsi') is-invalid @enderror" placeholder="Tuliskan petunjuk pengerjaan kuis...">{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="durasi_menit" class="form-label required">Durasi Waktu (Menit)</label>
                        <div class="input-group">
                            <input type="number" name="durasi_menit" id="durasi_menit" class="form-control @error('durasi_menit') is-invalid @enderror" value="{{ old('durasi_menit', 60) }}" min="1" max="360" required>
                            <span class="input-group-text">Menit</span>
                        </div>
                        <div class="form-hint">Batas waktu pengerjaan saat siswa memulai kuis.</div>
                        @error('durasi_menit')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="max_percobaan" class="form-label required">Batas Percobaan Pengerjaan</label>
                        <div class="input-group">
                            <input type="number" name="max_percobaan" id="max_percobaan" class="form-control @error('max_percobaan') is-invalid @enderror" value="{{ old('max_percobaan', $defaultPercobaan ?? 3) }}" min="1" max="{{ $maksPercobaan ?? 10 }}" required>
                            <span class="input-group-text">Kali</span>
                        </div>
                        <div class="form-hint">KKM saat ini {{ number_format($kkm ?? 75, 0) }}. Remedial {{ !empty($allowRetakeBelowKkm) ? 'diizinkan jika nilai terbaik di bawah KKM' : 'dinonaktifkan oleh Administrator' }}. Batas maksimum kebijakan administrator: {{ $maksPercobaan ?? 10 }} kali.</div>
                        @error('max_percobaan')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="waktu_mulai" class="form-label required">Waktu Mulai Kuis</label>
                        <input type="datetime-local" name="waktu_mulai" id="waktu_mulai" class="form-control @error('waktu_mulai') is-invalid @enderror" value="{{ old('waktu_mulai', now()->format('Y-m-d\TH:i')) }}" required>
                        @error('waktu_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="waktu_selesai" class="form-label required">Waktu Selesai / Ditutup</label>
                        <input type="datetime-local" name="waktu_selesai" id="waktu_selesai" class="form-control @error('waktu_selesai') is-invalid @enderror" value="{{ old('waktu_selesai', now()->addDays(2)->format('Y-m-d\TH:i')) }}" required>
                        @error('waktu_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <x-slot:footer>
                    <a href="{{ !empty($dariMapelId) ? route('guru.mapel.show', $dariMapelId) : route('guru.kuis.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-arrow-right-circle me-1"></i> Simpan &amp; Lanjut Buat Soal
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
