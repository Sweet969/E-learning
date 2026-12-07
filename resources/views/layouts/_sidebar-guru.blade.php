<ul class="navbar-nav pt-lg-3">
    <x-sidebar-section title="Utama" id="sidebar-guru-utama">
        <li class="nav-item {{ request()->routeIs('guru.dashboard') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('guru.dashboard') }}">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-house-door"></i></span>
                <span class="nav-link-title">Beranda</span>
            </a>
        </li>
    </x-sidebar-section>

    @php
        $raporKelas = app(\App\Services\RaporService::class)->kelasWaliAktif(auth()->user());
    @endphp

    <x-sidebar-section title="Kegiatan Pembelajaran" id="sidebar-guru-kegiatan">
        <li class="nav-item {{ request()->routeIs('guru.jadwal.*', 'guru.mapel.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('guru.jadwal.index') }}">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-calendar-event"></i></span>
                <span class="nav-link-title">Jadwal &amp; Mapel Saya</span>
            </a>
        </li>
        <li class="nav-item {{ request()->routeIs('guru.absensi.index', 'guru.absensi.isi') ? 'active' : '' }}">
            <a class="nav-link" href="{{ Route::has('guru.absensi.index') ? route('guru.absensi.index') : '#' }}">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-card-checklist"></i></span>
                <span class="nav-link-title">Absensi</span>
            </a>
        </li>
        <li class="nav-item {{ request()->routeIs('guru.kuis.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('guru.kuis.index') }}">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-patch-question"></i></span>
                <span class="nav-link-title">Kuis Online</span>
            </a>
        </li>
        <li class="nav-item {{ request()->routeIs('guru.nilai.*') ? 'active' : '' }}">
            <a class="nav-link" href="{{ Route::has('guru.nilai.index') ? route('guru.nilai.index') : '#' }}">
                <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-award"></i></span>
                <span class="nav-link-title">Penilaian</span>
            </a>
        </li>
        @if ($raporKelas)
            <li class="nav-item {{ request()->routeIs('guru.rapor.*') ? 'active' : '' }}">
                <a class="nav-link" href="{{ route('guru.rapor.index') }}">
                    <span class="nav-link-icon d-md-none d-lg-inline-block"><i class="bi bi-journal-bookmark"></i></span>
                    <span class="nav-link-title">E-Rapor Wali Kelas</span>
                </a>
            </li>
        @endif
    </x-sidebar-section>

    <x-sidebar-section title="Interaksi & Info" id="sidebar-guru-interaksi">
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
    </x-sidebar-section>
</ul>
