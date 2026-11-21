<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — E-Learning MH YASIN</title>

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">
    <!-- Navbar -->
    @include('layouts._navbar')

    <!-- Offcanvas Sidebar for Mobile -->
    <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel">
        <div class="offcanvas-header bg-primary text-white">
            <h5 class="offcanvas-title d-flex align-items-center gap-2" id="sidebarOffcanvasLabel">
                <i class="bi bi-mortarboard-fill text-warning"></i>
                <span class="fw-bold">MH YASIN</span>
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body p-0">
            @if (auth()->user()->isAdmin())
                @include('layouts._sidebar-admin')
            @elseif (auth()->user()->isGuru())
                @include('layouts._sidebar-guru')
            @else
                @include('layouts._sidebar-siswa')
            @endif
        </div>
    </div>

    <!-- Main Container -->
    <div class="container-fluid flex-grow-1">
        <div class="row">
            <!-- Desktop Sidebar -->
            <aside class="col-lg-2 d-none d-lg-block p-0">
                @if (auth()->user()->isAdmin())
                    @include('layouts._sidebar-admin')
                @elseif (auth()->user()->isGuru())
                    @include('layouts._sidebar-guru')
                @else
                    @include('layouts._sidebar-siswa')
                @endif
            </aside>

            <!-- Main Content Area -->
            <main class="col-lg-10 ms-sm-auto px-md-4 py-4">
                <!-- Flash Alerts -->
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('warning'))
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-circle-fill me-2"></i> {{ session('warning') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('info'))
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="bi bi-info-circle-fill me-2"></i> {{ session('info') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon-fill me-2"></i> Terdapat kesalahan pada formulir:</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Page Content -->
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Footer -->
    @include('layouts._footer')

    <!-- Idle Warning Modal (R10) -->
    @include('layouts._idle-modal')

    @stack('scripts')
</body>
</html>
