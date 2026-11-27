@extends('layouts.app')

@section('title', 'Profil Saya')

@section('page-header')
<x-page-header
    title="Profil Akun Saya"
    subtitle="Kelola informasi data diri, foto profil, dan kata sandi akun Anda."
    :breadcrumbs="[['label' => 'Profil Saya', 'url' => '']]"
>
    <x-slot:actions>
        @if ($user->isAdmin())
            <span class="badge bg-danger-lt text-danger py-2 px-3"><i class="bi bi-shield-check me-1"></i> Administrator</span>
        @elseif ($user->isGuru())
            <span class="badge bg-success-lt text-success py-2 px-3"><i class="bi bi-person-badge me-1"></i> Guru Pengampu</span>
        @else
            <span class="badge bg-primary-lt text-primary py-2 px-3"><i class="bi bi-mortarboard me-1"></i> Siswa</span>
        @endif
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<div class="row row-cards">
    <!-- Kolom Kiri: Identitas & Informasi Akademik -->
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body text-center">
                <span class="avatar avatar-xl rounded-circle mb-3 border" style="background-image: url('{{ route('profil.avatar') }}')"></span>
                <h3 class="mb-1">{{ $user->name }}</h3>
                <div class="text-secondary small mb-2">
                    {{ $user->isSiswa() ? 'NIS' : 'NIP' }}: <strong>{{ $user->nip_nis }}</strong>
                </div>
                <x-status-badge status="aktif" />
            </div>
        </div>

        <div class="card">
            <div class="card-header py-2">
                <h3 class="card-title mb-0">
                    <i class="bi bi-info-circle me-2 text-primary"></i>Informasi Akademik
                </h3>
            </div>
            <div class="card-body small">
                @if ($user->isAdmin())
                    <p class="text-secondary mb-0">
                        Akun ini memiliki kewenangan penuh sebagai <strong>Administrator Sistem</strong> dalam mengelola kurikulum, jadwal, pengguna, dan laporan akademik {{ config('branding.name') }}.
                    </p>
                @elseif ($user->isGuru())
                    <div class="mb-3">
                        <div class="text-secondary">Tugas Wali Kelas:</div>
                        @if ($user->kelasWali)
                            <div class="fw-semibold text-body mt-1">
                                Kelas {{ $user->kelasWali->jenjang }} {{ $user->kelasWali->tingkat }} - {{ $user->kelasWali->nama }}
                            </div>
                        @else
                            <div class="text-secondary fst-italic mt-1">Tidak ditugaskan sebagai wali kelas.</div>
                        @endif
                    </div>
                    <div>
                        <div class="text-secondary mb-2">Mata Pelajaran yang Diampu:</div>
                        @if ($user->pengajaran && $user->pengajaran->isNotEmpty())
                            <div class="list-group list-group-flush border rounded">
                                @foreach ($user->pengajaran as $p)
                                    <div class="list-group-item py-2 d-flex justify-content-between align-items-center">
                                        <span>{{ $p->mataPelajaran?->nama }}</span>
                                        <span class="badge bg-secondary-lt text-secondary">{{ $p->kelas?->nama }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-secondary fst-italic">Belum ada penugasan mengajar aktif.</div>
                        @endif
                    </div>
                @elseif ($user->isSiswa())
                    <div class="mb-3">
                        <div class="text-secondary">Kelas Aktif:</div>
                        @if ($user->kelasAktif)
                            <div class="fw-semibold text-primary mt-1">
                                {{ $user->kelasAktif->jenjang }} {{ $user->kelasAktif->tingkat }} - {{ $user->kelasAktif->nama }}
                            </div>
                        @else
                            <div class="text-secondary fst-italic mt-1">Belum terdaftar di kelas aktif.</div>
                        @endif
                    </div>
                    <div>
                        <div class="text-secondary">Wali Kelas:</div>
                        <div class="fw-semibold text-body mt-1">
                            {{ $user->kelasAktif?->waliKelas?->name ?? 'Belum ditentukan' }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Form Profil & Ganti Kata Sandi -->
    <div class="col-lg-8">
        <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <x-form-section title="Data Profil Pengguna" icon="bi-pencil-square">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="nip_nis" class="form-label">
                            {{ $user->isSiswa() ? 'Nomor Induk Siswa (NIS)' : 'Nomor Induk Pegawai (NIP)' }}
                        </label>
                        <input type="text" id="nip_nis" class="form-control bg-light" value="{{ $user->nip_nis }}" disabled readonly>
                        <div class="form-hint">Nomor identitas sistem tidak dapat diubah secara mandiri.</div>
                    </div>

                    <div class="col-md-6">
                        <label for="role" class="form-label">Peran / Hak Akses</label>
                        <input type="text" id="role" class="form-control bg-light text-capitalize" value="{{ $user->role }}" disabled readonly>
                        <div class="form-hint">Peran akun ditentukan oleh Administrator sekolah.</div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="name" class="form-label required">Nama Lengkap</label>
                    <input type="text"
                           id="name"
                           name="name"
                           class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $user->name) }}"
                           required
                           maxlength="100">
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label for="avatar" class="form-label">Foto Profil Baru (Opsional)</label>
                    <input type="file"
                           id="avatar"
                           name="avatar"
                           class="form-control @error('avatar') is-invalid @enderror"
                           accept="image/jpeg,image/png,image/jpg">
                    <div class="form-hint">Format: JPG, JPEG, atau PNG. Ukuran maksimal 2 MB.</div>
                    @error('avatar')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <x-slot:footer>
                    <span class="text-secondary small">Pastikan nama lengkap sesuai data sekolah.</span>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1"></i> Simpan Perubahan Profil
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>

        <form action="{{ route('profil.password.update') }}" method="POST">
            @csrf
            @method('PUT')
            <x-form-section title="Ganti Kata Sandi" icon="bi-key">
                <div class="mb-3">
                    <label for="current_password" class="form-label required">Password Saat Ini</label>
                    <div class="input-group input-group-flat">
                        <input type="password"
                               id="current_password"
                               name="current_password"
                               class="form-control @error('current_password') is-invalid @enderror"
                               required>
                        <button class="btn btn-outline-secondary toggle-password" type="button" data-target="current_password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    @error('current_password')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="password" class="form-label required">Password Baru</label>
                        <div class="input-group input-group-flat">
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   minlength="6"
                                   required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="form-hint">Minimal 6 karakter dan berbeda dari kata sandi lama.</div>
                        @error('password')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label required">Konfirmasi Password Baru</label>
                        <div class="input-group input-group-flat">
                            <input type="password"
                                   id="password_confirmation"
                                   name="password_confirmation"
                                   class="form-control"
                                   minlength="6"
                                   required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password_confirmation">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <x-slot:footer>
                    <span class="text-secondary small">Gunakan kombinasi huruf dan angka yang kuat.</span>
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-shield-lock me-1"></i> Perbarui Password
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.toggle-password').forEach(function (button) {
            button.addEventListener('click', function () {
                const targetInput = document.getElementById(this.getAttribute('data-target'));
                const icon = this.querySelector('i');
                if (!targetInput || !icon) return;

                const isPassword = targetInput.type === 'password';
                targetInput.type = isPassword ? 'text' : 'password';
                icon.classList.toggle('bi-eye', !isPassword);
                icon.classList.toggle('bi-eye-slash', isPassword);
            });
        });
    });
</script>
@endpush
