@extends('layouts.auth')

@section('title', 'Masuk ke Sistem')

@section('content')
<div class="text-center mb-3">
    <a href="{{ url('/') }}" class="d-inline-flex flex-column align-items-center text-decoration-none">
        <img src="{{ asset(config('branding.logo')) }}" alt="Logo {{ config('branding.name') }}" class="mhy-logo-seal shadow-sm mb-2" style="width: 68px; height: 68px;">
        <h1 class="h2 fw-bold mb-1" style="color: #122C53;">{{ config('branding.name') }}</h1>
        <div class="text-secondary small">{{ config('branding.subtitle') }}</div>
    </a>
</div>

<div class="card card-md mhy-gold-divider shadow-sm">
    <div class="card-body p-4">
        <h2 class="h3 text-center mb-3">Masuk ke Akun Anda</h2>

        @if (request()->query('expired'))
            <div class="alert alert-warning alert-dismissible" role="alert">
                <div class="d-flex">
                    <div><i class="bi bi-clock-history alert-icon me-2"></i></div>
                    <div class="small">Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan masuk kembali.</div>
                </div>
                <a class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></a>
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success alert-dismissible" role="alert">
                <div class="d-flex">
                    <div><i class="bi bi-check-circle-fill alert-icon me-2"></i></div>
                    <div class="small">{{ session('success') }}</div>
                </div>
                <a class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></a>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible" role="alert">
                <div class="d-flex">
                    <div><i class="bi bi-exclamation-triangle-fill alert-icon me-2"></i></div>
                    <div class="small">{{ session('error') }}</div>
                </div>
                <a class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></a>
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" autocomplete="off">
            @csrf

            <div class="mb-3">
                <label class="form-label" for="nip_nis">NIP / NIS <span class="text-secondary fw-normal small">(Guru / Siswa)</span></label>
                <input
                    type="text"
                    name="nip_nis"
                    id="nip_nis"
                    class="form-control @error('nip_nis') is-invalid @enderror"
                    value="{{ old('nip_nis') }}"
                    placeholder="Masukkan nomor identitas NIP atau NIS"
                    required
                    autofocus
                />
                @error('nip_nis')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Kata Sandi</label>
                <div class="input-group input-group-flat">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Masukkan kata sandi"
                        required
                    />
                    <span class="input-group-text">
                        <a href="#" class="link-secondary" id="togglePassword" title="Tampilkan kata sandi" data-bs-toggle="tooltip">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </a>
                    </span>
                </div>
                @error('password')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-check">
                    <input type="checkbox" class="form-check-input" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }} />
                    <span class="form-check-label">Ingat saya di perangkat ini</span>
                </label>
            </div>

            <div class="form-footer mt-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-box-arrow-in-right me-2"></i> Masuk ke Sistem
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.getElementById('toggleIcon');

        if (toggleBtn && passwordInput && toggleIcon) {
            toggleBtn.addEventListener('click', function (e) {
                e.preventDefault();
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                toggleIcon.classList.toggle('bi-eye', !isPassword);
                toggleIcon.classList.toggle('bi-eye-slash', isPassword);
            });
        }
    });
</script>
@endpush
