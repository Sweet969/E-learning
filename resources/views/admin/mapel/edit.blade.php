@extends('layouts.app')

@section('title', 'Edit Mata Pelajaran')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Mata Pelajaran', 'url' => route('admin.mapel.index')],
    ['label' => 'Edit ' . $mapel->nama, 'url' => ''],
]" />

<div class="row justify-content-center">
    <div class="col-lg-8">
        <x-card title="Edit Mata Pelajaran" icon="bi-pencil-square">
            <form method="POST" action="{{ route('admin.mapel.update', $mapel) }}">
                @csrf
                @method('PUT')

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="kode" class="form-label small fw-semibold">Kode Mapel <span class="text-danger">*</span></label>
                        <input type="text" name="kode" id="kode" class="form-control text-uppercase @error('kode') is-invalid @enderror" value="{{ old('kode', $mapel->kode) }}" required>
                        @error('kode')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-8">
                        <label for="nama" class="form-label small fw-semibold">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $mapel->nama) }}" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <label for="deskripsi" class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="deskripsi" id="deskripsi" rows="3" class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $mapel->deskripsi) }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.mapel.index') }}" class="btn btn-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Perbarui Data
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
