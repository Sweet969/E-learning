@extends('layouts.app')

@section('title', 'Edit Rombel Kelas')

@section('page-header')
<x-page-header
    title="Edit Data Rombel Kelas"
    subtitle="Perbarui tingkat, nama rombel, atau wali kelas."
    :breadcrumbs="[
        ['label' => 'Rombel Kelas', 'url' => route('admin.kelas.index')],
        ['label' => 'Edit ' . $kelas->jenjang . ' ' . $kelas->tingkat . ' - ' . $kelas->nama, 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.kelas.update', $kelas) }}">
            @csrf
            @method('PUT')
            <x-form-section title="Data Rombel Kelas" icon="bi-pencil-square">
                <div class="mb-3">
                    <label for="tahun_ajaran_id" class="form-label required">Tahun Ajaran</label>
                    <select name="tahun_ajaran_id" id="tahun_ajaran_id" class="form-select @error('tahun_ajaran_id') is-invalid @enderror" required>
                        @foreach ($tahunAjaranList as $ta)
                            <option value="{{ $ta->id }}" {{ old('tahun_ajaran_id', $kelas->tahun_ajaran_id) == $ta->id ? 'selected' : '' }}>
                                TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★ Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('tahun_ajaran_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="jenjang" class="form-label required">Jenjang</label>
                        <input type="text" name="jenjang" id="jenjang" class="form-control @error('jenjang') is-invalid @enderror" value="{{ old('jenjang', $kelas->jenjang) }}" required>
                        @error('jenjang')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="tingkat" class="form-label required">Tingkat</label>
                        <input type="text" name="tingkat" id="tingkat" class="form-control @error('tingkat') is-invalid @enderror" value="{{ old('tingkat', $kelas->tingkat) }}" required>
                        @error('tingkat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="nama" class="form-label required">Nama Rombel</label>
                        <input type="text" name="nama" id="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $kelas->nama) }}" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="wali_kelas_id" class="form-label">Wali Kelas</label>
                    <select name="wali_kelas_id" id="wali_kelas_id" class="form-select @error('wali_kelas_id') is-invalid @enderror">
                        <option value="">-- Belum Ditentukan --</option>
                        @foreach ($guruList as $guru)
                            <option value="{{ $guru->id }}" {{ old('wali_kelas_id', $kelas->wali_kelas_id) == $guru->id ? 'selected' : '' }}>
                                {{ $guru->name }} (NIP: {{ $guru->nip_nis }})
                            </option>
                        @endforeach
                    </select>
                    @error('wali_kelas_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-hint">
                        Satu guru hanya dapat menjadi wali kelas untuk satu rombel pada tahun ajaran yang sama.
                    </div>
                </div>

                <x-slot:footer>
                    <a href="{{ route('admin.kelas.index', ['tahun_ajaran_id' => $kelas->tahun_ajaran_id]) }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Perbarui Rombel
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
