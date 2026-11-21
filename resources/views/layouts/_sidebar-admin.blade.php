<div class="sidebar p-3">
    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Utama</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                <i class="bi bi-grid-fill"></i> Dashboard
            </a>
        </li>
    </ul>

    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Manajemen Akademik</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.tahun-ajaran.*') ? 'active' : '' }}" href="{{ Route::has('admin.tahun-ajaran.index') ? route('admin.tahun-ajaran.index') : '#' }}">
                <i class="bi bi-calendar3"></i> Tahun Ajaran
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.kelas.*') ? 'active' : '' }}" href="{{ Route::has('admin.kelas.index') ? route('admin.kelas.index') : '#' }}">
                <i class="bi bi-diagram-3"></i> Kelas
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.mapel.*') ? 'active' : '' }}" href="{{ Route::has('admin.mapel.index') ? route('admin.mapel.index') : '#' }}">
                <i class="bi bi-book-half"></i> Mata Pelajaran
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.pengajaran.*') ? 'active' : '' }}" href="{{ Route::has('admin.pengajaran.index') ? route('admin.pengajaran.index') : '#' }}">
                <i class="bi bi-person-workspace"></i> Penugasan Guru
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.jadwal.*') ? 'active' : '' }}" href="{{ Route::has('admin.jadwal.index') ? route('admin.jadwal.index') : '#' }}">
                <i class="bi bi-clock-history"></i> Jadwal Pertemuan
            </a>
        </li>
    </ul>

    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Manajemen Pengguna</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ Route::has('admin.users.index') ? route('admin.users.index') : '#' }}">
                <i class="bi bi-people-fill"></i> Data Pengguna
            </a>
        </li>
    </ul>

    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Laporan & Rekap</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.laporan.absensi') ? 'active' : '' }}" href="{{ Route::has('admin.laporan.absensi') ? route('admin.laporan.absensi') : '#' }}">
                <i class="bi bi-file-earmark-check"></i> Laporan Absensi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.laporan.nilai') ? 'active' : '' }}" href="{{ Route::has('admin.laporan.nilai') ? route('admin.laporan.nilai') : '#' }}">
                <i class="bi bi-file-earmark-text"></i> Laporan Nilai
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.koreksi.*') ? 'active' : '' }}" href="{{ route('admin.koreksi.index') }}">
                <i class="bi bi-pencil-square"></i> Koreksi Nilai
            </a>
        </li>
    </ul>

    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Pengaturan Sistem</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.pengaturan.absensi*') ? 'active' : '' }}" href="{{ route('admin.pengaturan.absensi') }}">
                <i class="bi bi-gear-fill"></i> Batas Waktu Absensi
            </a>
        </li>
    </ul>
</div>
