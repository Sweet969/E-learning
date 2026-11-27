@extends('layouts.app')

@section('title', 'Edit Tahun Ajaran')

@section('page-header')
<x-page-header
    title="Edit Data Tahun Ajaran"
    subtitle="Perbarui periode atau status aktif untuk Tahun Pelajaran {{ $tahunAjaran->nama }}."
    :breadcrumbs="[
        ['label' => 'Tahun Ajaran', 'url' => route('admin.tahun-ajaran.index')],
        ['label' => 'Edit ' . $tahunAjaran->nama, 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.tahun-ajaran.update', $tahunAjaran) }}">
            @csrf
            @method('PUT')
            <x-form-section title="Data Tahun Ajaran" icon="bi-pencil-square">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="nama" class="form-label required">Nama Tahun Ajaran</label>
                        <input type="text" name="nama" id="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $tahunAjaran->nama) }}" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="semester" class="form-label required">Semester</label>
                        <select name="semester" id="semester" class="form-select @error('semester') is-invalid @enderror" required>
                            <option value="ganjil" {{ old('semester', $tahunAjaran->semester) === 'ganjil' ? 'selected' : '' }}>Ganjil</option>
                            <option value="genap" {{ old('semester', $tahunAjaran->semester) === 'genap' ? 'selected' : '' }}>Genap</option>
                        </select>
                        @error('semester')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="tanggal_mulai" class="form-label required">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control @error('tanggal_mulai') is-invalid @enderror" value="{{ old('tanggal_mulai', $tahunAjaran->tanggal_mulai) }}" required>
                        @error('tanggal_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="tanggal_selesai" class="form-label required">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control @error('tanggal_selesai') is-invalid @enderror" value="{{ old('tanggal_selesai', $tahunAjaran->tanggal_selesai) }}" required>
                        @error('tanggal_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_aktif" id="is_aktif" value="1" {{ old('is_aktif', $tahunAjaran->is_aktif) ? 'checked' : '' }}>
                        <label class="form-check-label fw-medium" for="is_aktif">
                            Tahun Ajaran Aktif
                        </label>
                    </div>
                </div>

                <x-slot:footer>
                    <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Perbarui Data
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
