@extends('layouts.app')

@section('title', 'Profil Pengguna')

@section('content')
<div class="container-fluid px-0">
    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1 text-gray-800 fw-bold">Profil Akun Saya</h1>
            <p class="text-muted small mb-0">Kelola informasi data diri, foto profil, dan kata sandi akun Anda.</p>
        </div>
        <div>
            @if ($user->isAdmin())
                <span class="badge bg-danger px-3 py-2 fs-6"><i class="bi bi-shield-check me-1"></i> Administrator</span>
            @elseif ($user->isGuru())
                <span class="badge bg-success px-3 py-2 fs-6"><i class="bi bi-person-badge me-1"></i> Guru Pengampu</span>
            @else
                <span class="badge bg-primary px-3 py-2 fs-6"><i class="bi bi-mortarboard me-1"></i> Siswa</span>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <!-- Kolom Kiri: Kartu Identitas & Info Akademik -->
        <div class="col-lg-4">
            <!-- Kartu Ringkasan Akun -->
            <div class="card border-0 shadow-sm rounded-3 mb-4 text-center p-4">
                <div class="position-relative d-inline-block mx-auto mb-3">
                    <img src="{{ route('profil.avatar') }}" 
                         alt="{{ $user->name }}" 
                         class="rounded-circle border border-3 border-light shadow-sm"
                         style="width: 120px; height: 120px; object-fit: cover;">
                </div>
                <h5 class="fw-bold mb-1 text-dark">{{ $user->name }}</h5>
                <p class="text-muted small mb-2">
                    <i class="bi bi-person-vcard me-1"></i> 
                    {{ $user->isSiswa() ? 'NIS' : 'NIP' }}: <span class="fw-semibold">{{ $user->nip_nis }}</span>
                </p>
                <div>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1">
                        <i class="bi bi-check-circle me-1"></i> Akun Aktif
                    </span>
                </div>
            </div>

            <!-- Kartu Kontekstual Akademik -->
            <div class="card border-0 shadow-sm rounded-3 p-3">
                <div class="card-header bg-transparent border-0 px-0 pt-0 pb-2">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-info-circle me-1 text-primary"></i> Informasi Akademik
                    </h6>
                </div>
                <div class="card-body p-0 small">
                    @if ($user->isAdmin())
                        <p class="text-muted mb-0">
                            Akun ini memiliki kewenangan penuh sebagai <strong>Administrator Sistem</strong> dalam mengelola kurikulum, jadwal, pengguna, dan laporan akademik E-Learning.
                        </p>
                    @elseif ($user->isGuru())
                        <div class="mb-3">
                            <span class="text-muted d-block">Tugas Wali Kelas:</span>
                            @if ($user->kelasWali)
                                <span class="fw-semibold text-dark">
                                    <i class="bi bi-award me-1 text-warning"></i> Kelas {{ $user->kelasWali->jenjang }} {{ $user->kelasWali->tingkat }} - {{ $user->kelasWali->nama }}
                                </span>
                            @else
                                <span class="text-muted italic">Tidak ditugaskan sebagai wali kelas.</span>
                            @endif
                        </div>
                        <div>
                            <span class="text-muted d-block mb-1">Mata Pelajaran yang Diampu:</span>
                            @if ($user->pengajaran && $user->pengajaran->isNotEmpty())
                                <ul class="list-group list-group-flush rounded border">
                                    @foreach ($user->pengajaran as $p)
                                        <li class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                            <span>{{ $p->mataPelajaran?->nama }}</span>
                                            <span class="badge bg-light text-secondary border">{{ $p->kelas?->nama }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-muted italic">Belum ada penugasan mengajar aktif.</span>
                            @endif
                        </div>
                    @elseif ($user->isSiswa())
                        <div class="mb-3">
                            <span class="text-muted d-block">Rombongan Belajar (Kelas Aktif):</span>
                            @if ($user->kelasAktif)
                                <span class="fw-semibold text-primary fs-6">
                                    <i class="bi bi-door-open me-1"></i> {{ $user->kelasAktif->jenjang }} {{ $user->kelasAktif->tingkat }} - {{ $user->kelasAktif->nama }}
                                </span>
                            @else
                                <span class="text-muted italic">Belum terdaftar di kelas aktif.</span>
                            @endif
                        </div>
                        <div>
                            <span class="text-muted d-block">Wali Kelas:</span>
                            <span class="fw-semibold text-dark">
                                {{ $user->kelasAktif?->waliKelas?->name ?? 'Belum ditentukan' }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Form Ubah Profil & Form Ganti Password -->
        <div class="col-lg-8">
            <!-- Form 1: Pembaruan Data Profil & Foto -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-pencil-square me-2 text-primary"></i> Data Profil Pengguna
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="row g-3 mb-3">
                            <!-- NIP / NIS (Read-only) -->
                            <div class="col-md-6">
                                <label for="nip_nis" class="form-label small fw-semibold text-secondary">
                                    {{ $user->isSiswa() ? 'Nomor Induk Siswa (NIS)' : 'Nomor Induk Pegawai (NIP)' }}
                                </label>
                                <input type="text" 
                                       id="nip_nis" 
                                       class="form-control bg-light" 
                                       value="{{ $user->nip_nis }}" 
                                       disabled 
                                       readonly>
                                <div class="form-text text-muted small">
                                    <i class="bi bi-lock-fill me-1"></i> Nomor identitas resmi sistem tidak dapat diubah secara mandiri.
                                </div>
                            </div>

                            <!-- Role Pengguna (Read-only) -->
                            <div class="col-md-6">
                                <label for="role" class="form-label small fw-semibold text-secondary">Role / Hak Akses</label>
                                <input type="text" 
                                       id="role" 
                                       class="form-control bg-light text-capitalize" 
                                       value="{{ $user->role }}" 
                                       disabled 
                                       readonly>
                                <div class="form-text text-muted small">
                                    <i class="bi bi-shield-lock-fill me-1"></i> Peran akun ditentukan oleh Administrator sekolah.
                                </div>
                            </div>
                        </div>

                        <!-- Nama Lengkap (Editable) -->
                        <div class="mb-3">
                            <label for="name" class="form-label small fw-semibold text-secondary">
                                Nama Lengkap <span class="text-danger">*</span>
                            </label>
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

                        <!-- Unggah Foto Profil (Optional) -->
                        <div class="mb-4">
                            <label for="avatar" class="form-label small fw-semibold text-secondary">
                                Foto Profil Baru (Opsional)
                            </label>
                            <input type="file" 
                                   id="avatar" 
                                   name="avatar" 
                                   class="form-control @error('avatar') is-invalid @enderror" 
                                   accept="image/jpeg,image/png,image/jpg">
                            <div class="form-text text-muted small">
                                Format berkas: <strong>JPG, JPEG, atau PNG</strong>. Ukuran maksimal: <strong>2 MB</strong>. Foto disimpan secara aman di *private storage*.
                            </div>
                            @error('avatar')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check-lg me-1"></i> Simpan Perubahan Profil
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Form 2: Ganti Password Mandiri -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-transparent border-bottom py-3">
                    <h5 class="card-title mb-0 fw-bold text-dark">
                        <i class="bi bi-key-fill me-2 text-warning"></i> Ganti Password Akun
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('profil.password.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <!-- Password Saat Ini -->
                        <div class="mb-3">
                            <label for="current_password" class="form-label small fw-semibold text-secondary">
                                Password Saat Ini <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="password" 
                                       id="current_password" 
                                       name="current_password" 
                                       class="form-control @error('current_password') is-invalid @enderror" 
                                       required>
                                <button class="btn btn-outline-secondary toggle-password" type="button" data-target="current_password">
                                    <i class="bi bi-eye"></i>
                                </button>
                                @error('current_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text text-muted small">
                                Masukkan kata sandi lama Anda untuk memverifikasi kepemilikan akun.
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <!-- Password Baru -->
                            <div class="col-md-6">
                                <label for="password" class="form-label small fw-semibold text-secondary">
                                    Password Baru <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password" 
                                           id="password" 
                                           name="password" 
                                           class="form-control @error('password') is-invalid @enderror" 
                                           minlength="6" 
                                           required>
                                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="form-text text-muted small">
                                    Minimal 6 karakter dan wajib berbeda dari password saat ini.
                                </div>
                            </div>

                            <!-- Konfirmasi Password Baru -->
                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label small fw-semibold text-secondary">
                                    Konfirmasi Password Baru <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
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
                                <div class="form-text text-muted small">
                                    Ulangi pengetikan password baru Anda secara persis.
                                </div>
                            </div>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-warning px-4 text-dark fw-semibold">
                                <i class="bi bi-shield-lock me-1"></i> Perbarui Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleButtons = document.querySelectorAll('.toggle-password');
        toggleButtons.forEach(button => {
            button.addEventListener('click', function () {
                const targetId = this.getAttribute('data-target');
                const targetInput = document.getElementById(targetId);
                const icon = this.querySelector('i');

                if (targetInput.type === 'password') {
                    targetInput.type = 'text';
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                } else {
                    targetInput.type = 'password';
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            });
        });
    });
</script>
@endpush
