<div class="sidebar p-3">
    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Utama</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('siswa.dashboard') ? 'active' : '' }}" href="{{ route('siswa.dashboard') }}">
                <i class="bi bi-grid-fill"></i> Dashboard
            </a>
        </li>
    </ul>

    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Pembelajaran</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('siswa.jadwal.*') ? 'active' : '' }}" href="{{ Route::has('siswa.jadwal.index') ? route('siswa.jadwal.index') : '#' }}">
                <i class="bi bi-calendar-event"></i> Jadwal Pelajaran
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('siswa.absensi.*') ? 'active' : '' }}" href="{{ Route::has('siswa.absensi.index') ? route('siswa.absensi.index') : '#' }}">
                <i class="bi bi-clock-history"></i> Riwayat Absensi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('siswa.materi.*') ? 'active' : '' }}" href="{{ Route::has('siswa.materi.index') ? route('siswa.materi.index') : '#' }}">
                <i class="bi bi-file-earmark-pdf"></i> Materi Pembelajaran
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('siswa.video.*') ? 'active' : '' }}" href="{{ Route::has('siswa.video.index') ? route('siswa.video.index') : '#' }}">
                <i class="bi bi-play-circle"></i> Video Pembelajaran
            </a>
        </li>
    </ul>

    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Evaluasi & Tugas</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('siswa.tugas.*') ? 'active' : '' }}" href="{{ Route::has('siswa.tugas.index') ? route('siswa.tugas.index') : '#' }}">
                <i class="bi bi-clipboard2-check"></i> Tugas Saya
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('siswa.kuis.*') ? 'active' : '' }}" href="{{ Route::has('siswa.kuis.index') ? route('siswa.kuis.index') : '#' }}">
                <i class="bi bi-patch-question"></i> Kuis Online
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('siswa.nilai.*') ? 'active' : '' }}" href="{{ Route::has('siswa.nilai.index') ? route('siswa.nilai.index') : '#' }}">
                <i class="bi bi-award"></i> Nilai Saya
            </a>
        </li>
    </ul>

    <div class="text-uppercase text-muted fw-bold mb-2 ps-2" style="font-size: 11px; letter-spacing: 0.05em;">Komunikasi</div>
    <ul class="nav flex-column mb-3">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('siswa.forum.*') ? 'active' : '' }}" href="{{ Route::has('siswa.forum.index') ? route('siswa.forum.index') : '#' }}">
                <i class="bi bi-chat-square-dots"></i> Forum Diskusi
            </a>
        </li>
    </ul>
</div>
