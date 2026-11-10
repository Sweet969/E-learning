@extends('layouts.app')

@section('title', 'Edit Jadwal Pertemuan')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Jadwal Pertemuan', 'url' => route('admin.jadwal.index')],
    ['label' => 'Edit Pertemuan Ke-' . $jadwal->pertemuan_ke, 'url' => ''],
]" />

<div class="row justify-content-center">
    <div class="col-lg-8">
        @if ($hasAbsensi)
            <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
                <i class="bi bi-lock-fill fs-3 me-3 text-warning"></i>
                <div>
                    <div class="fw-bold">Tanggal dan Waktu Terkunci</div>
                    <div class="small">
                        Jadwal pertemuan ini telah memiliki data presensi siswa. Sesuai aturan integritas sistem, tanggal dan jam pertemuan tidak dapat diubah agar tidak merusak validitas data presensi siswa. Anda hanya dapat memperbarui topik bahasan.
                    </div>
                </div>
            </div>
        @endif

        <x-card title="Edit Jadwal Pertemuan" icon="bi-pencil-square">
            <form method="POST" action="{{ route('admin.jadwal.update', $jadwal) }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="pengajaran_id" class="form-label small fw-semibold">Rombel Kelas & Mata Pelajaran <span class="text-danger">*</span></label>
                    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" {{ $hasAbsensi ? 'disabled' : 'required' }}>
                        @foreach ($pengajaranList as $p)
                            <option value="{{ $p->id }}" {{ old('pengajaran_id', $jadwal->pengajaran_id) == $p->id ? 'selected' : '' }}>
                                {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }} (Guru: {{ $p->guru->name }})
                            </option>
                        @endforeach
                    </select>
                    @if ($hasAbsensi)
                        <input type="hidden" name="pengajaran_id" value="{{ $jadwal->pengajaran_id }}">
                    @endif
                    @error('pengajaran_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="pertemuan_ke" class="form-label small fw-semibold">Pertemuan Ke <span class="text-danger">*</span></label>
                        <input type="number" name="pertemuan_ke" id="pertemuan_ke" class="form-control @error('pertemuan_ke') is-invalid @enderror"
                            value="{{ old('pertemuan_ke', $jadwal->pertemuan_ke) }}" min="1" {{ $hasAbsensi ? 'readonly' : 'required' }}>
                        @error('pertemuan_ke')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="tanggal" class="form-label small fw-semibold">Tanggal Pertemuan <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" id="tanggal" class="form-control @error('tanggal') is-invalid @enderror"
                            value="{{ old('tanggal', $jadwal->tanggal->format('Y-m-d')) }}" {{ $hasAbsensi ? 'readonly' : 'required' }}>
                        @error('tanggal')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="jam_mulai" class="form-label small fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
                        <input type="time" name="jam_mulai" id="jam_mulai" class="form-control @error('jam_mulai') is-invalid @enderror"
                            value="{{ old('jam_mulai', substr($jadwal->jam_mulai, 0, 5)) }}" {{ $hasAbsensi ? 'readonly' : 'required' }}>
                        @error('jam_mulai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="jam_selesai" class="form-label small fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
                        <input type="time" name="jam_selesai" id="jam_selesai" class="form-control @error('jam_selesai') is-invalid @enderror"
                            value="{{ old('jam_selesai', substr($jadwal->jam_selesai, 0, 5)) }}" {{ $hasAbsensi ? 'readonly' : 'required' }}>
                        @error('jam_selesai')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label for="topik" class="form-label small fw-semibold">Topik / Bahasan (Opsional)</label>
                    <input type="text" name="topik" id="topik" class="form-control @error('topik') is-invalid @enderror" value="{{ old('topik', $jadwal->topik) }}">
                    @error('topik')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.jadwal.index') }}" class="btn btn-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Perbarui Jadwal
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
