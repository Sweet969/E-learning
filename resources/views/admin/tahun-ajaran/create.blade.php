@extends('layouts.app')

@section('title', 'Tambah Tahun Ajaran')

@section('page-header')
<x-page-header
    title="Tambah Tahun Ajaran Baru"
    subtitle="Atur tahun pelajaran dan rentang tanggal semester aktif."
    :breadcrumbs="[
        ['label' => 'Tahun Ajaran', 'url' => route('admin.tahun-ajaran.index')],
        ['label' => 'Tambah', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.tahun-ajaran.store') }}">
            @csrf
            <x-form-section title="Informasi Tahun Ajaran" icon="bi-calendar-plus">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="nama" class="form-label required">Nama Tahun Ajaran</label>
                        <input type="text" name="nama" id="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama') }}" placeholder="Contoh: 2026/2027" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="semester" class="form-label required">Semester</label>
                        <select name="semester" id="semester" class="form-select @error('semester') is-invalid @enderror" required>
                            <option value="">-- Pilih Semester --</option>
                            <option value="ganjil" {{ old('semester') === 'ganjil' ? 'selected' : '' }}>Ganjil</option>
                            <option value="genap" {{ old('semester') === 'genap' ? 'selected' : '' }}>Genap</option>
                        </select>
                        @error('semester')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="tanggal_mulai" class="form-label required">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control @error('tanggal_mulai') is-invalid @enderror" value="{{ old('tanggal_mulai') }}" required>
                        @error('tanggal_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="tanggal_selesai" class="form-label required">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control @error('tanggal_selesai') is-invalid @enderror" value="{{ old('tanggal_selesai') }}" required>
                        @error('tanggal_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_aktif" id="is_aktif" value="1" {{ old('is_aktif') ? 'checked' : '' }}>
                        <label class="form-check-label fw-medium" for="is_aktif">
                            Jadikan sebagai Tahun Ajaran Aktif saat ini
                        </label>
                    </div>
                    <div class="form-hint">
                        Jika dicentang, tahun ajaran aktif sebelumnya otomatis akan dinonaktifkan.
                    </div>
                </div>

                <x-slot:footer>
                    <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Data
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
