<ul class="navbar-nav pt-lg-3">
    <li class="nav-section-title">Utama</li>
    <li class="nav-item {{ request()->routeIs('guru.dashboard') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('guru.dashboard') }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-house-door"></i></span>
            <span class="nav-link-title">Beranda</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('guru.mapel.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('guru.mapel.index') }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-journals"></i></span>
            <span class="nav-link-title">Kelas &amp; Mapel Saya</span>
        </a>
    </li>

    <li class="nav-section-title">Kegiatan Pembelajaran</li>
    <li class="nav-item {{ request()->routeIs('guru.jadwal.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ route('guru.jadwal.index') }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-calendar-event"></i></span>
            <span class="nav-link-title">Jadwal Mengajar</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('guru.absensi.index', 'guru.absensi.isi') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('guru.absensi.index') ? route('guru.absensi.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-card-checklist"></i></span>
            <span class="nav-link-title">Absensi</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('guru.absensi.rekap') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('guru.absensi.rekap') ? route('guru.absensi.rekap') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-file-earmark-spreadsheet"></i></span>
            <span class="nav-link-title">Rekap Absensi</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('guru.nilai.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('guru.nilai.index') ? route('guru.nilai.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-award"></i></span>
            <span class="nav-link-title">Penilaian</span>
        </a>
    </li>

    <li class="nav-section-title">Interaksi & Info</li>
    <li class="nav-item {{ request()->routeIs('guru.video.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('guru.video.index') ? route('guru.video.index') : '#' }}">
            <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-play-circle"></i></span>
            <span class="nav-link-title">Video Belajar</span>
        </a>
    </li>
    <li class="nav-item {{ request()->routeIs('guru.forum.*') ? 'active' : '' }}">
        <a class="nav-link" href="{{ Route::has('guru.forum.index') ? route('guru.forum.index') : '#' }}">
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
