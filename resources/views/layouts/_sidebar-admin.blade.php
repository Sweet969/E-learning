<ul class="navbar-nav pt-lg-3">
    <x-sidebar-section title="Utama" id="sidebar-admin-utama">
        <li class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.dashboard') }}">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-house-door"></i></span>
                <span class="nav-link-title">Beranda</span>
            </a>
        </li>
    </x-sidebar-section>

    <x-sidebar-section title="Administrasi Sekolah" id="sidebar-admin-administrasi">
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
        <li class="nav-item {{ request()->routeIs('admin.mapel.*', 'admin.pengajaran.*', 'admin.jadwal.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ Route::has('admin.mapel.index') ? route('admin.mapel.index') : '#' }}">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-calendar2-week"></i></span>
                <span class="nav-link-title">Jadwal &amp; Mapel</span>
            </a>
        </li>
    </x-sidebar-section>

    <x-sidebar-section title="Monitoring & Laporan" id="sidebar-admin-monitoring">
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
    </x-sidebar-section>

    <x-sidebar-section title="Sistem" id="sidebar-admin-sistem">
        <li class="nav-item {{ request()->routeIs('admin.pengaturan.absensi*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.pengaturan.absensi') }}">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-gear"></i></span>
                <span class="nav-link-title">Pengaturan Absensi</span>
            </a>
        </li>
        <li class="nav-item {{ request()->routeIs('admin.pengaturan.penilaian*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('admin.pengaturan.penilaian') }}">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-award"></i></span>
                <span class="nav-link-title">Penilaian &amp; Kuis</span>
            </a>
        </li>
    </x-sidebar-section>
</ul>
