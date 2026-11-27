@extends('layouts.app')

@section('title', 'Edit Pengguna — ' . $pengguna->name)

@section('page-header')
<x-page-header
    title="Edit Data Pengguna"
    subtitle="Perbarui identitas, peran, atau kata sandi untuk {{ $pengguna->name }}."
    :breadcrumbs="[
        ['label' => 'Data Pengguna', 'url' => route('admin.users.index', ['role' => $pengguna->role])],
        ['label' => 'Edit ' . $pengguna->name, 'url' => ''],
    ]"
/>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.users.update', $pengguna) }}">
            @csrf
            @method('PUT')
            <x-form-section title="Data Pengguna" icon="bi-pencil-square">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label required">Nama Lengkap</label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $pengguna->name) }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="nip_nis" class="form-label required">NIP / NIS</label>
                        <input type="text" name="nip_nis" id="nip_nis" class="form-control @error('nip_nis') is-invalid @enderror" value="{{ old('nip_nis', $pengguna->nip_nis) }}" required>
                        @error('nip_nis')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="role" class="form-label required">Peran (Role)</label>
                        <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required {{ $pengguna->id === auth()->id() ? 'disabled' : '' }}>
                            <option value="admin" {{ old('role', $pengguna->role) === 'admin' ? 'selected' : '' }}>Administrator</option>
                            <option value="guru" {{ old('role', $pengguna->role) === 'guru' ? 'selected' : '' }}>Guru / Tenaga Pengajar</option>
                            <option value="siswa" {{ old('role', $pengguna->role) === 'siswa' ? 'selected' : '' }}>Siswa / Peserta Didik</option>
                        </select>
                        @if ($pengguna->id === auth()->id())
                            <input type="hidden" name="role" value="admin">
                            <div class="form-hint">Role akun Anda sendiri tidak dapat diubah.</div>
                        @endif
                        @error('role')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label">Ganti Password (Opsional)</label>
                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="Biarkan kosong jika tidak diubah">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                            {{ old('is_active', $pengguna->is_active) ? 'checked' : '' }}
                            {{ $pengguna->id === auth()->id() ? 'disabled' : '' }}>
                        <label class="form-check-label fw-medium" for="is_active">
                            Akun Aktif (Dapat Login ke Sistem)
                        </label>
                    </div>
                    @if ($pengguna->id === auth()->id())
                        <input type="hidden" name="is_active" value="1">
                    @endif
                </div>

                <x-slot:footer>
                    <a href="{{ route('admin.users.index', ['role' => $pengguna->role]) }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Perbarui Pengguna
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection
