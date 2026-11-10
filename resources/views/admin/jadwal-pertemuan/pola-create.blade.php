@extends('layouts.app')

@section('title', 'Tambah Pola Jadwal Mingguan')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Jadwal Pertemuan', 'url' => route('admin.jadwal.index')],
    ['label' => 'Pola Mingguan', 'url' => route('admin.jadwal.pola.index')],
    ['label' => 'Tambah', 'url' => ''],
]" />

<div class="row justify-content-center">
    <div class="col-lg-8">
        <x-card title="Konfigurasi Pola Jadwal Mingguan" icon="bi-arrow-repeat">
            <form method="POST" action="{{ route('admin.jadwal.pola.store') }}">
                @csrf

                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label small fw-semibold">Rombel Kelas & Mata Pelajaran <span class="text-danger">*</span></label>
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
                        <label for="hari" class="form-label small fw-semibold">Hari Pembelajaran <span class="text-danger">*</span></label>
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
                        <label for="jam_mulai" class="form-label small fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
                        <input type="time" name="jam_mulai" id="jam_mulai" class="form-control @error('jam_mulai') is-invalid @enderror" value="{{ old('jam_mulai', '07:30') }}" required>
                        @error('jam_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="jam_selesai" class="form-label small fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
                        <input type="time" name="jam_selesai" id="jam_selesai" class="form-control @error('jam_selesai') is-invalid @enderror" value="{{ old('jam_selesai', '09:00') }}" required>
                        @error('jam_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="tanggal_mulai" class="form-label small fw-semibold">Rentang Tanggal Mulai <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control @error('tanggal_mulai') is-invalid @enderror" 
                            value="{{ old('tanggal_mulai', $tahunAjaranAktif?->tanggal_mulai?->format('Y-m-d')) }}" required>
                        @error('tanggal_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="tanggal_selesai" class="form-label small fw-semibold">Rentang Tanggal Selesai <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control @error('tanggal_selesai') is-invalid @enderror" 
                            value="{{ old('tanggal_selesai', $tahunAjaranAktif?->tanggal_selesai?->format('Y-m-d')) }}" required>
                        @error('tanggal_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="auto_generate" id="auto_generate" value="1" {{ old('auto_generate', true) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold" for="auto_generate">
                            Langsung generate jadwal pertemuan otomatis untuk satu semester ini
                        </label>
                    </div>
                    <div class="form-text small text-muted">
                        Sistem akan otomatis menghitung seluruh tanggal yang jatuh pada hari tersebut dalam rentang periode.
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.jadwal.pola.index') }}" class="btn btn-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Pola
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
