@extends('layouts.app')

@section('title', 'Tambah Pengguna Baru')

@section('page-header')
<x-page-header
    title="Tambah Pengguna Baru"
    subtitle="Daftarkan akun administrator, guru pengampu, atau siswa."
    :breadcrumbs="[
        ['label' => 'Data Pengguna', 'url' => route('admin.users.index')],
        ['label' => 'Tambah', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <x-form-section title="Informasi Akun Pengguna" icon="bi-person-plus">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label required">Nama Lengkap</label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Contoh: Ahmad Dahlan, S.Pd." required autofocus>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="nip_nis" class="form-label required">NIP / NIS</label>
                        <input type="text" name="nip_nis" id="nip_nis" class="form-control @error('nip_nis') is-invalid @enderror" value="{{ old('nip_nis') }}" placeholder="Nomor Induk Pengenal Unik" required>
                        @error('nip_nis')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="role" class="form-label required">Peran (Role)</label>
                        <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required>
                            <option value="">-- Pilih Peran --</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Administrator</option>
                            <option value="guru" {{ old('role') === 'guru' ? 'selected' : '' }}>Guru / Tenaga Pengajar</option>
                            <option value="siswa" {{ old('role') === 'siswa' ? 'selected' : '' }}>Siswa / Peserta Didik</option>
                        </select>
                        @error('role')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label required">Password Awal</label>
                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="Minimal 6 karakter" required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                    <label class="form-check-label fw-medium" for="is_active">
                        Akun Aktif (Dapat Login ke Sistem)
                    </label>
                </div>

                <x-slot:footer>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Pengguna
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
