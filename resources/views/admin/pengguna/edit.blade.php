@extends('layouts.app')

@section('title', 'Edit Pengguna — ' . $pengguna->name)

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Data Pengguna', 'url' => route('admin.users.index', ['role' => $pengguna->role])],
    ['label' => 'Edit ' . $pengguna->name, 'url' => ''],
]" />

<div class="row justify-content-center">
    <div class="col-lg-8">
        <x-card title="Edit Data Pengguna" icon="bi-pencil-square">
            <form method="POST" action="{{ route('admin.users.update', $pengguna) }}">
                @csrf
                @method('PUT')

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $pengguna->name) }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="nip_nis" class="form-label small fw-semibold">NIP / NIS <span class="text-danger">*</span></label>
                        <input type="text" name="nip_nis" id="nip_nis" class="form-control @error('nip_nis') is-invalid @enderror" value="{{ old('nip_nis', $pengguna->nip_nis) }}" required>
                        @error('nip_nis')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="role" class="form-label small fw-semibold">Peran (Role) <span class="text-danger">*</span></label>
                        <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required {{ $pengguna->id === auth()->id() ? 'disabled' : '' }}>
                            <option value="admin" {{ old('role', $pengguna->role) === 'admin' ? 'selected' : '' }}>Administrator</option>
                            <option value="guru" {{ old('role', $pengguna->role) === 'guru' ? 'selected' : '' }}>Guru / Tenaga Pengajar</option>
                            <option value="siswa" {{ old('role', $pengguna->role) === 'siswa' ? 'selected' : '' }}>Siswa / Peserta Didik</option>
                        </select>
                        @if ($pengguna->id === auth()->id())
                            <input type="hidden" name="role" value="admin">
                            <div class="form-text small text-muted">Role akun Anda sendiri tidak dapat diubah.</div>
                        @endif
                        @error('role')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label small fw-semibold">Ganti Password (Opsional)</label>
                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="Biarkan kosong jika tidak diubah">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" 
                            {{ old('is_active', $pengguna->is_active) ? 'checked' : '' }}
                            {{ $pengguna->id === auth()->id() ? 'disabled' : '' }}>
                        <label class="form-check-label small fw-semibold" for="is_active">
                            Akun Aktif (Dapat Login ke Sistem)
                        </label>
                    </div>
                    @if ($pengguna->id === auth()->id())
                        <input type="hidden" name="is_active" value="1">
                    @endif
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.users.index', ['role' => $pengguna->role]) }}" class="btn btn-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Perbarui Pengguna
                    </button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
