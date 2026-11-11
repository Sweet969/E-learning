<div class="sidebar p-3">
    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Utama</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('guru.dashboard') ? 'active' : '' }}" href="{{ route('guru.dashboard') }}">
                <i class="bi bi-grid-fill"></i> Dashboard
            </a>
        </li>
    </ul>

    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Pembelajaran</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('guru.jadwal.*') ? 'active' : '' }}" href="{{ route('guru.jadwal.index') }}">
                <i class="bi bi-calendar-event"></i> Jadwal Mengajar
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('guru.absensi.index', 'guru.absensi.isi') ? 'active' : '' }}" href="{{ Route::has('guru.absensi.index') ? route('guru.absensi.index') : '#' }}">
                <i class="bi bi-card-checklist"></i> Absensi Siswa
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('guru.absensi.rekap') ? 'active' : '' }}" href="{{ Route::has('guru.absensi.rekap') ? route('guru.absensi.rekap') : '#' }}">
                <i class="bi bi-file-earmark-spreadsheet"></i> Rekap Absensi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('guru.materi.*') ? 'active' : '' }}" href="{{ Route::has('guru.materi.index') ? route('guru.materi.index') : '#' }}">
                <i class="bi bi-file-earmark-pdf"></i> Materi Pembelajaran
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('guru.video.*') ? 'active' : '' }}" href="{{ Route::has('guru.video.index') ? route('guru.video.index') : '#' }}">
                <i class="bi bi-play-circle"></i> Video Pembelajaran
            </a>
        </li>
    </ul>

    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Evaluasi & Nilai</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('guru.tugas.*') ? 'active' : '' }}" href="{{ Route::has('guru.tugas.index') ? route('guru.tugas.index') : '#' }}">
                <i class="bi bi-clipboard2-check"></i> Tugas Siswa
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('guru.kuis.*') ? 'active' : '' }}" href="{{ Route::has('guru.kuis.index') ? route('guru.kuis.index') : '#' }}">
                <i class="bi bi-patch-question"></i> Kuis Online
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('guru.nilai.*') ? 'active' : '' }}" href="{{ Route::has('guru.nilai.index') ? route('guru.nilai.index') : '#' }}">
                <i class="bi bi-bar-chart-line"></i> Rekap Nilai
            </a>
        </li>
    </ul>

    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Komunikasi</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('guru.forum.*') ? 'active' : '' }}" href="{{ Route::has('guru.forum.index') ? route('guru.forum.index') : '#' }}">
                <i class="bi bi-chat-square-dots"></i> Forum Diskusi
            </a>
        </li>
    </ul>
</div>
