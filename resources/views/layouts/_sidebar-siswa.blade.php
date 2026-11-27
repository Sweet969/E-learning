<ul class="navbar-nav pt-lg-3 mhy-siswa-nav">
    <li class="nav-section-title">Menu Utama</li>
    <li class="nav-item {{ request()->routeIs('siswa.dashboard') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('siswa.dashboard') }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-house-door"></i></span>
            <span class="nav-link-title">Beranda</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('siswa.mapel.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('siswa.mapel.index') }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-journals"></i></span>
            <span class="nav-link-title">Mapel Saya</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('siswa.jadwal.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('siswa.jadwal.index') }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-calendar-event"></i></span>
            <span class="nav-link-title">Jadwal</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('siswa.tugas.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('siswa.tugas.index') ? route('siswa.tugas.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-clipboard2-check"></i></span>
            <span class="nav-link-title">Tugas</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('siswa.kuis.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('siswa.kuis.index') ? route('siswa.kuis.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-patch-question"></i></span>
            <span class="nav-link-title">Kuis</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('siswa.nilai.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('siswa.nilai.index') ? route('siswa.nilai.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-award"></i></span>
            <span class="nav-link-title">Nilai</span>
        </a>
    </li>

    <li class="nav-section-title">Lainnya</li>
    <li class="nav-item {{ request()->routeIs('siswa.materi.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('siswa.materi.index') ? route('siswa.materi.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-journal-text"></i></span>
            <span class="nav-link-title">Materi</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('siswa.absensi.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('siswa.absensi.index') ? route('siswa.absensi.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-clock-history"></i></span>
            <span class="nav-link-title">Kehadiran</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('siswa.video.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('siswa.video.index') ? route('siswa.video.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-play-circle"></i></span>
            <span class="nav-link-title">Video Belajar</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('siswa.forum.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('siswa.forum.index') ? route('siswa.forum.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-chat-dots"></i></span>
            <span class="nav-link-title">Forum Diskusi</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('notifikasi.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('notifikasi.index') }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-bell"></i></span>
            <span class="nav-link-title">Notifikasi</span>
        </a>
    </li>
</ul>
