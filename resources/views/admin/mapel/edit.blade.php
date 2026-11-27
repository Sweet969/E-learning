@extends('layouts.app')

@section('title', 'Edit Mata Pelajaran')

@section('page-header')
<x-page-header
    title="Edit Mata Pelajaran"
    subtitle="Perbarui kode, nama, atau deskripsi untuk {{ $mapel->nama }}."
    :breadcrumbs="[
        ['label' => 'Mata Pelajaran', 'url' => route('admin.mapel.index')],
        ['label' => 'Edit ' . $mapel->nama, 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.mapel.update', $mapel) }}">
            @csrf
            @method('PUT')
            <x-form-section title="Data Mata Pelajaran" icon="bi-pencil-square">
                <div class="mb-3">
                    <label for="tahun_ajaran_id" class="form-label required">Tahun Ajaran</label>
                    @if ($mapel->pengajaran()->exists())
                        <select class="form-select bg-light" disabled>
                            @foreach ($tahunAjaranList as $ta)
                                <option value="{{ $ta->id }}" {{ $mapel->tahun_ajaran_id == $ta->id ? 'selected' : '' }}>
                                    {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★ Aktif' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="tahun_ajaran_id" value="{{ $mapel->tahun_ajaran_id }}">
                        <div class="form-hint">
                            <i class="bi bi-info-circle me-1"></i>Tahun ajaran terkunci karena mata pelajaran sudah memiliki penugasan guru ({{ $mapel->pengajaran()->count() }} rombel).
                        </div>
                    @else
                        <select name="tahun_ajaran_id" id="tahun_ajaran_id" class="form-select @error('tahun_ajaran_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Tahun Ajaran --</option>
                            @foreach ($tahunAjaranList as $ta)
                                <option value="{{ $ta->id }}" {{ old('tahun_ajaran_id', $mapel->tahun_ajaran_id) == $ta->id ? 'selected' : '' }}>
                                    {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★ Aktif' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('tahun_ajaran_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    @endif
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="kode" class="form-label required">Kode Mapel</label>
                        <input type="text" name="kode" id="kode" class="form-control text-uppercase @error('kode') is-invalid @enderror" value="{{ old('kode', $mapel->kode) }}" required>
                        @error('kode')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-8">
                        <label for="nama" class="form-label required">Nama Mata Pelajaran</label>
                        <input type="text" name="nama" id="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $mapel->nama) }}" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="deskripsi" class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" id="deskripsi" rows="3" class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $mapel->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <x-slot:footer>
                    <a href="{{ route('admin.mapel.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Perbarui Data
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
