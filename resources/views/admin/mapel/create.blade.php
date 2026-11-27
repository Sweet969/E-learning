@extends('layouts.app')

@section('title', 'Tambah Mata Pelajaran')

@section('page-header')
<x-page-header
    title="Tambah Mata Pelajaran Baru"
    subtitle="Tambahkan mata pelajaran pada tahun pelajaran tertentu."
    :breadcrumbs="[
        ['label' => 'Mata Pelajaran', 'url' => route('admin.mapel.index')],
        ['label' => 'Tambah', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.mapel.store') }}">
            @csrf
            <x-form-section title="Informasi Mata Pelajaran" icon="bi-book">
                <div class="mb-3">
                    <label for="tahun_ajaran_id" class="form-label required">Tahun Ajaran</label>
                    <select name="tahun_ajaran_id" id="tahun_ajaran_id" class="form-select @error('tahun_ajaran_id') is-invalid @enderror" required autofocus>
                        <option value="">-- Pilih Tahun Ajaran --</option>
                        @foreach ($tahunAjaranList as $ta)
                            <option value="{{ $ta->id }}" {{ old('tahun_ajaran_id', $selectedTahunId) == $ta->id ? 'selected' : '' }}>
                                {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★ Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('tahun_ajaran_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="kode" class="form-label required">Kode Mapel</label>
                        <input type="text" name="kode" id="kode" class="form-control text-uppercase @error('kode') is-invalid @enderror" value="{{ old('kode') }}" placeholder="Contoh: MAT, IPA" required>
                        @error('kode')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-8">
                        <label for="nama" class="form-label required">Nama Mata Pelajaran</label>
                        <input type="text" name="nama" id="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama') }}" placeholder="Contoh: Matematika" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="deskripsi" class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" id="deskripsi" rows="3" class="form-control @error('deskripsi') is-invalid @enderror" placeholder="Keterangan singkat mata pelajaran...">{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <x-slot:footer>
                    <a href="{{ route('admin.mapel.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Data
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
