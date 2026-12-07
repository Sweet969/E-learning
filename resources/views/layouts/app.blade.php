<!doctype html>
<html lang="id" data-bs-theme="light" data-bs-navbar-position="combined">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Beranda') — {{ config('branding.name') }}</title>

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="antialiased">
    <div class="page">
        @php
            $currentUser = auth()->user();
        @endphp
        <!-- Tabler Vertical Sidebar -->
        <aside class="navbar navbar-vertical navbar-expand-lg mhy-sidebar" data-bs-theme="dark">
            <div class="container-fluid">
                @if ($currentUser->isSiswa())
                    <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar-siswa-offcanvas" aria-controls="sidebar-siswa-offcanvas" aria-label="Buka navigasi">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                @else
                    <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-label="Buka navigasi">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                @endif

                <!-- Brand Logo MH YASIN -->
                <div class="navbar-brand navbar-brand-autodark py-2">
                    <a href="{{ url('/') }}" class="d-flex align-items-center gap-2 text-decoration-none text-white text-wrap" style="max-width: 100%; white-space: normal;">
                        <img src="{{ asset(config('branding.logo')) }}" alt="Logo {{ config('branding.name') }}" class="mhy-logo-seal flex-shrink-0" style="width: 34px; height: 34px;">
                        <div class="lh-sm text-start" style="min-width: 0;">
                            <div class="fw-bold" style="font-size: 13px;">{{ config('branding.name') }}</div>
                            <div class="text-white-50 fw-normal" style="font-size: 9.5px; line-height: 1.25;">{{ config('branding.subtitle') }}</div>
                        </div>
                    </a>
                </div>

                <!-- Mobile Quick Actions (Tampil di < lg) -->
                <div class="navbar-nav flex-row d-lg-none align-items-center gap-1">
                    <x-notifikasi-dropdown />

                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link d-flex lh-1 text-reset p-0 ps-2" data-bs-toggle="dropdown" aria-label="Menu pengguna">
                            <span class="avatar avatar-sm rounded-circle" style="background-image: url('{{ route('profil.avatar') }}')"></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow" data-bs-theme="light">
                            <div class="dropdown-header">
                                <div class="fw-bold text-body">{{ $currentUser->name }}</div>
                                <div class="text-secondary small">{{ strtoupper($currentUser->role) }} &bull; {{ $currentUser->nip_nis }}</div>
                            </div>
                            <a href="{{ route('profil.show') }}" class="dropdown-item">
                                <i class="bi bi-person-circle me-2"></i> Profil Saya
                            </a>
                            <div class="dropdown-divider"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i> Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Menu Navigasi Role -->
                @if ($currentUser->isSiswa())
                    <div class="offcanvas-lg offcanvas-start mhy-sidebar-offcanvas" tabindex="-1" id="sidebar-siswa-offcanvas" aria-labelledby="sidebarSiswaLabel">
                        <div class="offcanvas-header d-lg-none border-bottom border-white border-opacity-10">
                            <div class="d-flex align-items-center gap-2" id="sidebarSiswaLabel">
                                <img src="{{ asset(config('branding.logo')) }}" alt="Logo {{ config('branding.name') }}" class="mhy-logo-seal flex-shrink-0" style="width: 30px; height: 30px;">
                                <span class="fw-bold text-white small">{{ config('branding.name') }}</span>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebar-siswa-offcanvas" aria-label="Tutup menu"></button>
                        </div>
                        <div class="offcanvas-body flex-column p-0">
                            @include('layouts._sidebar-siswa')
                        </div>
                    </div>
                @else
                    <div class="offcanvas-lg offcanvas-start mhy-sidebar-offcanvas" tabindex="-1" id="sidebar-menu" aria-labelledby="sidebarMenuLabel">
                        <div class="offcanvas-header d-lg-none border-bottom border-white border-opacity-10">
                            <div class="d-flex align-items-center gap-2" id="sidebarMenuLabel">
                                <img src="{{ asset(config('branding.logo')) }}" alt="Logo {{ config('branding.name') }}" class="mhy-logo-seal flex-shrink-0" style="width: 30px; height: 30px;">
                                <span class="fw-bold text-white small">{{ config('branding.name') }}</span>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebar-menu" aria-label="Tutup menu"></button>
                        </div>
                        <div class="offcanvas-body flex-column p-0">
                            @if ($currentUser->isAdmin())
                                @include('layouts._sidebar-admin')
                            @elseif ($currentUser->isGuru())
                                @include('layouts._sidebar-guru')
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </aside>

        <!-- Tabler Top Header Navbar (Desktop >= lg) -->
        @include('layouts._navbar')

        <!-- Tabler Page Wrapper -->
        <div class="page-wrapper">
            @hasSection('page-header')
                <div class="page-header d-print-none">
                    <div class="container-xl">
                        @yield('page-header')
                    </div>
                </div>
            @endif

            <!-- Page Body -->
            <div class="page-body">
                <div class="container-xl">
                    <!-- Tabler Flash Alerts -->
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible" role="alert">
                            <div class="d-flex">
                                <div><i class="bi bi-check-circle-fill alert-icon me-2"></i></div>
                                <div>{{ session('success') }}</div>
                            </div>
                            <a class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></a>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible" role="alert">
                            <div class="d-flex">
                                <div><i class="bi bi-exclamation-triangle-fill alert-icon me-2"></i></div>
                                <div>{{ session('error') }}</div>
                            </div>
                            <a class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></a>
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="alert alert-warning alert-dismissible" role="alert">
                            <div class="d-flex">
                                <div><i class="bi bi-exclamation-circle-fill alert-icon me-2"></i></div>
                                <div>{{ session('warning') }}</div>
                            </div>
                            <a class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></a>
                        </div>
                    @endif

                    @if (session('info'))
                        <div class="alert alert-info alert-dismissible" role="alert">
                            <div class="d-flex">
                                <div><i class="bi bi-info-circle-fill alert-icon me-2"></i></div>
                                <div>{{ session('info') }}</div>
                            </div>
                            <a class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></a>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible" role="alert">
                            <div class="d-flex">
                                <div><i class="bi bi-exclamation-octagon-fill alert-icon me-2"></i></div>
                                <div>
                                    <h4 class="alert-title">Terdapat kesalahan pada formulir:</h4>
                                    <ul class="mb-0 ps-3 small">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                            <a class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></a>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>

            <!-- Tabler Footer -->
            @include('layouts._footer')
        </div>
    </div>

    <!-- Idle Session Timeout Modal -->
    @include('layouts._idle-modal')

    @stack('scripts')
</body>
</html>
