@extends('layouts.app')

@section('title', 'Tambah Jadwal Pertemuan Manual')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Jadwal Pertemuan', 'url' => route('admin.jadwal.index')],
    ['label' => 'Tambah Manual', 'url' => ''],
]" />

<div class="row justify-content-center">
    <div class="col-lg-8">
        <x-card title="Tambah Jadwal Pertemuan Manual" icon="bi-calendar-plus">
            <form method="POST" action="{{ route('admin.jadwal.store') }}">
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
                    <div class="col-md-6">
                        <label for="pertemuan_ke" class="form-label small fw-semibold">Pertemuan Ke <span class="text-danger">*</span></label>
                        <input type="number" name="pertemuan_ke" id="pertemuan_ke" class="form-control @error('pertemuan_ke') is-invalid @enderror" value="{{ old('pertemuan_ke', 1) }}" min="1" required>
                        @error('pertemuan_ke')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="tanggal" class="form-label small fw-semibold">Tanggal Pertemuan <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" id="tanggal" class="form-control @error('tanggal') is-invalid @enderror" value="{{ old('tanggal', date('Y-m-d')) }}" required>
                        @error('tanggal')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="jam_mulai" class="form-label small fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
                        <input type="time" name="jam_mulai" id="jam_mulai" class="form-control @error('jam_mulai') is-invalid @enderror" value="{{ old('jam_mulai', '07:30') }}" required>
                        @error('jam_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="jam_selesai" class="form-label small fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
                        <input type="time" name="jam_selesai" id="jam_selesai" class="form-control @error('jam_selesai') is-invalid @enderror" value="{{ old('jam_selesai', '09:00') }}" required>
                        @error('jam_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label for="topik" class="form-label small fw-semibold">Topik / Bahasan (Opsional)</label>
                    <input type="text" name="topik" id="topik" class="form-control @error('topik') is-invalid @enderror" value="{{ old('topik') }}" placeholder="Contoh: Pengenalan Aljabar Linear">
                    @error('topik')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.jadwal.index') }}" class="btn btn-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Jadwal
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
