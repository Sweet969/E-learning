@php
    $tahunAktifNav = \App\Models\TahunAjaran::where('is_aktif', true)->first();
    $currentUser = auth()->user();
@endphp

<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top shadow-sm px-3">
    <div class="container-fluid">
        <!-- Sidebar Toggle Button (Mobile & Desktop) -->
        <button class="btn btn-outline-light btn-sm me-2 d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" aria-controls="sidebarOffcanvas">
            <i class="bi bi-list fs-5"></i>
        </button>

        <!-- Brand -->
        <a class="navbar-brand d-flex align-items-center gap-2 mb-0" href="{{ url('/') }}">
            <i class="bi bi-mortarboard-fill fs-4 text-warning"></i>
            <span class="fw-bold tracking-tight">MH YASIN</span>
        </a>

        <!-- Academic Year Badge (Desktop) -->
        @if ($tahunAktifNav)
            <span class="badge bg-light text-primary d-none d-md-inline-flex align-items-center ms-3 px-2 py-1">
                <i class="bi bi-calendar-check me-1"></i> TA {{ $tahunAktifNav->nama }} ({{ ucfirst($tahunAktifNav->semester) }})
            </span>
        @endif

        <div class="ms-auto d-flex align-items-center gap-3">
            <!-- Notification Dropdown -->
            <x-notifikasi-dropdown />

            <!-- User Dropdown -->
            <div class="dropdown">
                <button class="btn btn-outline-light dropdown-toggle d-flex align-items-center gap-2 py-1 px-2 border-0" type="button" id="userMenuDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="rounded-circle bg-white text-primary d-inline-flex align-items-center justify-content-center fw-bold overflow-hidden" style="width: 32px; height: 32px; font-size: 14px;">
                        <img src="{{ route('profil.avatar') }}" alt="{{ $currentUser->name }}" style="width: 32px; height: 32px; object-fit: cover;">
                    </div>
                    <div class="text-start d-none d-sm-block">
                        <div class="small fw-semibold leading-tight text-white">{{ Str::limit($currentUser->name, 18) }}</div>
                        <span class="badge bg-light text-dark py-0" style="font-size: 10px;">
                            {{ strtoupper($currentUser->role) }}
                        </span>
                    </div>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="userMenuDropdown">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-semibold text-dark">{{ $currentUser->name }}</div>
                        <div class="small text-muted">ID: {{ $currentUser->nip_nis }}</div>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('profil.show') }}">
                            <i class="bi bi-person-circle text-primary"></i> Profil Saya
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}" id="navbarLogoutForm">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2 py-2">
                                <i class="bi bi-box-arrow-right"></i> Keluar
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>
