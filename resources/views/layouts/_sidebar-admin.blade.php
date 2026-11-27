<ul class="navbar-nav pt-lg-3">
    <li class="nav-section-title">Utama</li>
    <li class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('admin.dashboard') }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-house-door"></i></span>
            <span class="nav-link-title">Beranda</span>
        </a>
    </li>

    <li class="nav-section-title">Administrasi Sekolah</li>
    <li class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('admin.users.index') ? route('admin.users.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-people"></i></span>
            <span class="nav-link-title">Data Pengguna</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('admin.tahun-ajaran.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('admin.tahun-ajaran.index') ? route('admin.tahun-ajaran.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-calendar3"></i></span>
            <span class="nav-link-title">Tahun Pelajaran</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('admin.kelas.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('admin.kelas.index') ? route('admin.kelas.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-diagram-3"></i></span>
            <span class="nav-link-title">Kelas</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('admin.mapel.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('admin.mapel.index') ? route('admin.mapel.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-book"></i></span>
            <span class="nav-link-title">Mata Pelajaran</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('admin.pengajaran.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('admin.pengajaran.index') ? route('admin.pengajaran.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-person-video3"></i></span>
            <span class="nav-link-title">Pengajaran</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('admin.jadwal.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('admin.jadwal.index') ? route('admin.jadwal.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-clock-history"></i></span>
            <span class="nav-link-title">Jadwal</span>
        </a>
    </li>

    <li class="nav-section-title">Monitoring & Laporan</li>
    <li class="nav-item {{ request()->routeIs('admin.laporan.absensi') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('admin.laporan.absensi') ? route('admin.laporan.absensi') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-clipboard-check"></i></span>
            <span class="nav-link-title">Absensi</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('admin.laporan.nilai') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('admin.laporan.nilai') ? route('admin.laporan.nilai') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-file-earmark-bar-graph"></i></span>
            <span class="nav-link-title">Laporan</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('admin.koreksi.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('admin.koreksi.index') }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-pencil-square"></i></span>
            <span class="nav-link-title">Koreksi Nilai</span>
        </a>
    </li>

    <li class="nav-section-title">Sistem</li>
    <li class="nav-item {{ request()->routeIs('admin.pengaturan.absensi*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('admin.pengaturan.absensi') }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-gear"></i></span>
            <span class="nav-link-title">Pengaturan</span>
        </a>
    </li>
</ul>
