@extends('layouts.app')

@section('title', 'Tambah Pola Jadwal Mingguan')

@section('page-header')
<x-page-header
    title="Tambah Pola Jadwal Mingguan"
    subtitle="Konfigurasikan pola jam belajar mingguan untuk pembuatan jadwal otomatis."
    :breadcrumbs="[
        ['label' => 'Jadwal Pertemuan', 'url' => route('admin.jadwal.index')],
        ['label' => 'Pola Mingguan', 'url' => route('admin.jadwal.pola.index')],
        ['label' => 'Tambah', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.jadwal.pola.store') }}">
            @csrf
            <x-form-section title="Konfigurasi Pola Jadwal" icon="bi-arrow-repeat">
                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label required">Rombel Kelas &amp; Mata Pelajaran</label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Penugasan Mengajar --</option>
                        @foreach ($pengajaranList as $p)
                            <option value="{{ $p->id }}" {{ old('pengajaran_id') == $p->id ? 'selected' : '' }}>
                                {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }} (Guru: {{ $p->guru->name }})
                            </option>
                        @endforeach
                    </select>
                    @error('pengajaran_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="hari" class="form-label required">Hari Pembelajaran</label>
                        <select name="hari" id="hari" class="form-select @error('hari') is-invalid @enderror" required>
                            <option value="">-- Pilih Hari --</option>
                            <option value="senin" {{ old('hari') === 'senin' ? 'selected' : '' }}>Senin</option>
                            <option value="selasa" {{ old('hari') === 'selasa' ? 'selected' : '' }}>Selasa</option>
                            <option value="rabu" {{ old('hari') === 'rabu' ? 'selected' : '' }}>Rabu</option>
                            <option value="kamis" {{ old('hari') === 'kamis' ? 'selected' : '' }}>Kamis</option>
                            <option value="jumat" {{ old('hari') === 'jumat' ? 'selected' : '' }}>Jumat</option>
                            <option value="sabtu" {{ old('hari') === 'sabtu' ? 'selected' : '' }}>Sabtu</option>
                        </select>
                        @error('hari')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="jam_mulai" class="form-label required">Jam Mulai</label>
                        <input type="time" name="jam_mulai" id="jam_mulai" class="form-control @error('jam_mulai') is-invalid @enderror" value="{{ old('jam_mulai', '07:30') }}" required>
                        @error('jam_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="jam_selesai" class="form-label required">Jam Selesai</label>
                        <input type="time" name="jam_selesai" id="jam_selesai" class="form-control @error('jam_selesai') is-invalid @enderror" value="{{ old('jam_selesai', '09:00') }}" required>
                        @error('jam_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="tanggal_mulai" class="form-label required">Rentang Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control @error('tanggal_mulai') is-invalid @enderror"
                            value="{{ old('tanggal_mulai', $tahunAjaranAktif?->tanggal_mulai?->format('Y-m-d')) }}" required>
                        @error('tanggal_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="tanggal_selesai" class="form-label required">Rentang Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control @error('tanggal_selesai') is-invalid @enderror"
                            value="{{ old('tanggal_selesai', $tahunAjaranAktif?->tanggal_selesai?->format('Y-m-d')) }}" required>
                        @error('tanggal_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="auto_generate" id="auto_generate" value="1" {{ old('auto_generate', true) ? 'checked' : '' }}>
                        <label class="form-check-label fw-medium" for="auto_generate">
                            Langsung generate jadwal pertemuan otomatis untuk satu semester ini
                        </label>
                    </div>
                    <div class="form-hint">
                        Sistem otomatis menghitung seluruh tanggal yang jatuh pada hari tersebut dalam rentang periode.
                    </div>
                </div>

                <x-slot:footer>
                    <a href="{{ route('admin.jadwal.pola.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Pola
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
