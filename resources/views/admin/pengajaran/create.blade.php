@extends('layouts.app')

@section('title', 'Tambah Penugasan Mengajar')

@section('page-header')
<x-page-header
    title="Tambah Penugasan Mengajar Baru"
    subtitle="Hubungkan guru pengampu dengan mata pelajaran dan rombel kelas."
    :breadcrumbs="[
        ['label' => 'Penugasan Guru', 'url' => route('admin.pengajaran.index')],
        ['label' => 'Tambah', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.pengajaran.store') }}">
            @csrf
            <x-form-section title="Data Penugasan Mengajar" icon="bi-person-video3">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="tahun_ajaran_id" class="form-label required">Tahun Ajaran</label>
                        <select name="tahun_ajaran_id" id="tahun_ajaran_id" class="form-select @error('tahun_ajaran_id') is-invalid @enderror" required onchange="window.location.href = '{{ route('admin.pengajaran.create') }}?tahun_ajaran_id=' + this.value">
                            <option value="">-- Pilih Tahun Ajaran --</option>
                            @foreach ($tahunAjaranList as $ta)
                                <option value="{{ $ta->id }}" {{ old('tahun_ajaran_id', $selectedTahunId) == $ta->id ? 'selected' : '' }}>
                                    TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★ Aktif' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-hint">Mengubah tahun ajaran akan memuat daftar kelas dan mata pelajaran terkait.</div>
                        @error('tahun_ajaran_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="kelas_id" class="form-label required">Rombel Kelas</label>
                        <select name="kelas_id" id="kelas_id" class="form-select @error('kelas_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Rombel Kelas --</option>
                            @foreach ($kelasList as $k)
                                <option value="{{ $k->id }}" {{ old('kelas_id') == $k->id ? 'selected' : '' }}>
                                    {{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('kelas_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="mata_pelajaran_id" class="form-label required">Mata Pelajaran</label>
                        <select name="mata_pelajaran_id" id="mata_pelajaran_id" class="form-select @error('mata_pelajaran_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Mata Pelajaran --</option>
                            @foreach ($mapelList as $m)
                                <option value="{{ $m->id }}" {{ old('mata_pelajaran_id') == $m->id ? 'selected' : '' }}>
                                    [{{ $m->kode }}] {{ $m->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('mata_pelajaran_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="guru_id" class="form-label required">Guru Pengampu</label>
                        <select name="guru_id" id="guru_id" class="form-select @error('guru_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Guru Pengampu --</option>
                            @foreach ($guruList as $guru)
                                <option value="{{ $guru->id }}" {{ old('guru_id') == $guru->id ? 'selected' : '' }}>
                                    {{ $guru->name }} (NIP: {{ $guru->nip_nis }})
                                </option>
                            @endforeach
                        </select>
                        @error('guru_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <x-slot:footer>
                    <a href="{{ route('admin.pengajaran.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Penugasan
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
