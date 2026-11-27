@php
    $tahunAktifNav = \App\Models\TahunAjaran::where('is_aktif', true)->first();
    $currentUser = auth()->user();
@endphp

<header class="navbar navbar-expand-md d-none d-lg-flex d-print-none sticky-top">
    <div class="container-xl">
        <!-- Academic Year Pill -->
        <div class="d-flex align-items-center gap-2">
            @if ($tahunAktifNav)
                <span class="badge bg-primary-lt text-primary py-2 px-3">
                    <i class="bi bi-calendar-check me-1"></i>
                    Tahun Pelajaran {{ $tahunAktifNav->nama }} — {{ ucfirst($tahunAktifNav->semester) }}
                </span>
            @else
                <span class="badge bg-warning-lt text-warning py-2 px-3">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Tahun Pelajaran Belum Aktif
                </span>
            @endif
        </div>

        <!-- Right Side Actions: Notifications & User Profile -->
        <div class="navbar-nav flex-row order-md-last align-items-center gap-2">
            <x-notifikasi-dropdown />

            <div class="nav-item dropdown">
                <a href="#" class="nav-link d-flex lh-1 text-reset p-0 ps-2" id="userMenuDropdown" data-bs-toggle="dropdown" aria-label="Menu pengguna">
                    <span class="avatar avatar-sm rounded-circle" style="background-image: url('{{ route('profil.avatar') }}')"></span>
                    <div class="d-none d-md-block ps-2 text-start">
                        <div class="fw-semibold text-body">{{ $currentUser->name }}</div>
                        <div class="small text-secondary">{{ ucfirst($currentUser->role) }}</div>
                    </div>
                </a>
                <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow" aria-labelledby="userMenuDropdown">
                    <div class="dropdown-header">
                        <div class="fw-bold text-body">{{ $currentUser->name }}</div>
                        <div class="small text-secondary">{{ strtoupper($currentUser->role) }} &bull; {{ $currentUser->nip_nis }}</div>
                    </div>
                    <a href="{{ route('profil.show') }}" class="dropdown-item">
                        <i class="bi bi-person-circle me-2 text-primary"></i> Profil Saya
                    </a>
                    <div class="dropdown-divider"></div>
                    <form method="POST" action="{{ route('logout') }}" id="navbarLogoutForm">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i> Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
