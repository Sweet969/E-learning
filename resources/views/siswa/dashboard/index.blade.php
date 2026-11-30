@extends('layouts.app')

@section('title', 'Dashboard Siswa')

@php
    $namaDepan = \Illuminate\Support\Str::of((string) $siswa->name)->trim()->before(' ');
    $jadwalItems = isset($jadwalList) && $jadwalList->isNotEmpty() ? $jadwalList : $jadwalHariIni;
    $nextJadwal = $jadwalItems->first(fn($item) => strtolower((string) $item->status) !== 'selesai');
    $jadwalRingkas = $jadwalItems->take(5);
    $materiRingkas = $materiTerbaru->take(3);
    $nilaiRingkas = $nilaiTerbaru->take(3);
    $tugasRingkas = $tugasBelumDikumpulkan->take(5);
    $kuisRingkas = $kuisAktif->take(5);
@endphp

@section('page-header')
<div class="row g-2 align-items-center">
    <div class="col-12">
        <h2 class="page-title mb-1">Halo, {{ $namaDepan }}</h2>
        <div class="text-secondary small">
            {{ $kelas ? 'Kelas ' . $kelas->jenjang . ' ' . $kelas->tingkat . ' - ' . $kelas->nama : 'Belum Ada Kelas' }}
            @if ($kelas && $kelas->waliKelas)
                &bull; Wali Kelas: {{ $kelas->waliKelas->name }}
            @endif
        </div>
    </div>
</div>
@endsection

@section('content')
<div class="siswa-dashboard">
    {{-- 1. Kartu Besar "Selanjutnya" --}}
    <div class="card siswa-hero-card mb-3">
        <div class="card-body p-3 p-md-4">
            @if ($nextJadwal)
                <div class="row align-items-center g-3">
                    <div class="col-12 col-md">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge siswa-hero-badge text-uppercase">Selanjutnya</span>
                            <span class="small siswa-hero-meta">
                                {{ \Carbon\Carbon::parse($nextJadwal->tanggal)->locale('id')->translatedFormat('l, d M Y') }}
                                &bull; {{ substr($nextJadwal->jam_mulai, 0, 5) }} - {{ substr($nextJadwal->jam_selesai, 0, 5) }} WIB
                            </span>
                        </div>
                        <h3 class="h2 mb-1 siswa-hero-title">
                            {{ $nextJadwal->pengajaran?->mataPelajaran?->nama ?? 'Mata Pelajaran' }}
                        </h3>
                        <div class="siswa-hero-meta small">
                            <i class="bi bi-person-badge me-1"></i>
                            {{ $nextJadwal->pengajaran?->guru?->name ?? 'Guru Pengampu' }}
                            @if ($nextJadwal->topik)
                                &bull; {{ $nextJadwal->topik }}
                            @endif
                        </div>
                    </div>
                    <div class="col-12 col-md-auto">
                        <a href="{{ route('siswa.materi.index', ['pengajaran_id' => $nextJadwal->pengajaran_id]) }}" class="btn btn-siswa-gold w-100 w-md-auto px-4">
                            <i class="bi bi-journal-text me-2"></i> Buka Materi
                        </a>
                    </div>
                </div>
            @else
                <div class="row align-items-center g-3">
                    <div class="col-12 col-md">
                        <span class="badge siswa-hero-badge text-uppercase mb-2">Selanjutnya</span>
                        <h3 class="h3 mb-1 siswa-hero-title">Semua agenda terdekat sudah tuntas</h3>
                        <div class="siswa-hero-meta small">
                            Belum ada sesi pelajaran tersisa pada daftar jadwal terdekat saat ini.
                        </div>
                    </div>
                    <div class="col-12 col-md-auto">
                        <a href="{{ route('siswa.jadwal.index') }}" class="btn btn-siswa-gold w-100 w-md-auto px-4">
                            <i class="bi bi-calendar-event me-2"></i> Lihat Jadwal
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- 2. Baris 4 Kotak Angka Kehadiran --}}
    <div class="row row-cards mb-3">
        <div class="col-6 col-md-3">
            <div class="card siswa-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <span class="siswa-stat-icon bg-success-lt text-success">
                        <i class="bi bi-check-circle-fill"></i>
                    </span>
                    <div>
                        <div class="h2 mb-0 fw-bold text-body">{{ $absensiStats['hadir'] }}</div>
                        <div class="text-secondary small fw-semibold">HADIR</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card siswa-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <span class="siswa-stat-icon bg-info-lt text-info">
                        <i class="bi bi-envelope-paper-fill"></i>
                    </span>
                    <div>
                        <div class="h2 mb-0 fw-bold text-body">{{ $absensiStats['izin'] }}</div>
                        <div class="text-secondary small fw-semibold">IZIN</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card siswa-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <span class="siswa-stat-icon bg-warning-lt text-warning">
                        <i class="bi bi-thermometer-half"></i>
                    </span>
                    <div>
                        <div class="h2 mb-0 fw-bold text-body">{{ $absensiStats['sakit'] }}</div>
                        <div class="text-secondary small fw-semibold">SAKIT</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card siswa-stat-card h-100">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <span class="siswa-stat-icon bg-danger-lt text-danger">
                        <i class="bi bi-x-circle-fill"></i>
                    </span>
                    <div>
                        <div class="h2 mb-0 fw-bold text-body">{{ $absensiStats['alpa'] }}</div>
                        <div class="text-secondary small fw-semibold">ALPA</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Dua Kolom Konten --}}
    <div class="row row-cards">
        {{-- Kolom Kiri: Jadwal Pelajaran Hari Ini + Materi & Nilai Terbaru --}}
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <h3 class="card-title mb-0">
                        {{ $jadwalHariIni->isNotEmpty() ? 'Jadwal Pelajaran Hari Ini' : 'Jadwal Pertemuan Kelas' }}
                    </h3>
                    <a href="{{ route('siswa.jadwal.index') }}" class="small fw-semibold text-decoration-none">
                        Lihat semua
                    </a>
                </div>
                @if ($jadwalRingkas->isEmpty())
                    <x-empty-state
                        icon="bi-calendar2-check"
                        title="Tidak ada pertemuan terjadwal"
                        subtitle="Belum ada sesi kelas untuk hari ini. Cek jadwal mingguan untuk persiapan berikutnya."
                    >
                        <a href="{{ route('siswa.jadwal.index') }}" class="btn btn-sm btn-outline-primary">
                            Lihat Jadwal Lengkap
                        </a>
                    </x-empty-state>
                @else
                    {{-- Tampilan Tabel Desktop/Tablet --}}
                    <div class="table-responsive d-none d-sm-block">
                        <table class="table table-vcenter card-table table-hover">
                            <thead>
                                <tr>
                                    <th>Mata Pelajaran</th>
                                    <th>Waktu</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($jadwalRingkas as $j)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-body">{{ $j->pengajaran?->mataPelajaran?->nama }}</div>
                                            <div class="small text-secondary">{{ $j->pengajaran?->guru?->name }}</div>
                                        </td>
                                        <td>
                                            <div class="small fw-medium">{{ \Carbon\Carbon::parse($j->tanggal)->locale('id')->translatedFormat('d M Y') }}</div>
                                            <div class="small text-secondary">{{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }} WIB</div>
                                        </td>
                                        <td>
                                            <x-status-badge :status="$j->status" />
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('siswa.materi.index', ['pengajaran_id' => $j->pengajaran_id]) }}" class="btn btn-sm btn-outline-primary">
                                                Buka
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Tampilan Kartu Mobile --}}
                    <div class="list-group list-group-flush d-sm-none">
                        @foreach ($jadwalRingkas as $j)
                            <a href="{{ route('siswa.materi.index', ['pengajaran_id' => $j->pengajaran_id]) }}" class="list-group-item list-group-item-action siswa-list-item py-3">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div class="fw-semibold text-body">{{ $j->pengajaran?->mataPelajaran?->nama }}</div>
                                    <x-status-badge :status="$j->status" />
                                </div>
                                <div class="small text-secondary">
                                    {{ $j->pengajaran?->guru?->name }} &bull;
                                    {{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }} WIB
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <h3 class="card-title mb-0">Materi &amp; Nilai Terbaru</h3>
                    <a href="{{ route('siswa.nilai.index') }}" class="small fw-semibold text-decoration-none">
                        Lihat semua
                    </a>
                </div>
                @if ($materiRingkas->isEmpty() && $nilaiRingkas->isEmpty())
                    <x-empty-state
                        icon="bi-journal-bookmark"
                        title="Belum ada pembaruan terbaru"
                        subtitle="Materi ajar dan nilai yang dipublikasikan guru akan muncul di sini."
                    >
                        <a href="{{ route('siswa.materi.index') }}" class="btn btn-sm btn-outline-primary">
                            Jelajahi Materi
                        </a>
                    </x-empty-state>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($materiRingkas as $m)
                            <a href="{{ route('siswa.materi.index', ['pengajaran_id' => $m->pengajaran_id]) }}" class="list-group-item list-group-item-action siswa-list-item py-2 d-flex justify-content-between align-items-center gap-2">
                                <div class="min-w-0">
                                    <div class="fw-medium text-body text-truncate">{{ $m->judul }}</div>
                                    <div class="small text-secondary">{{ $m->pengajaran?->mataPelajaran?->nama }}</div>
                                </div>
                                <span class="badge bg-primary-lt text-primary flex-shrink-0">Materi</span>
                            </a>
                        @endforeach

                        @foreach ($nilaiRingkas as $n)
                            <a href="{{ route('siswa.nilai.index') }}" class="list-group-item list-group-item-action siswa-list-item py-2 d-flex justify-content-between align-items-center gap-2">
                                <div class="min-w-0">
                                    <div class="fw-medium text-body text-truncate">{{ $n['judul'] }}</div>
                                    <div class="small text-secondary">{{ $n['jenis'] }} &bull; {{ $n['mapel'] }}</div>
                                </div>
                                <span class="badge bg-success text-white fw-semibold flex-shrink-0">
                                    Nilai: {{ rtrim(rtrim(number_format((float) $n['nilai'], 2, '.', ''), '0'), '.') }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Kolom Kanan: Tugas Belum Dikumpulkan + Kuis yang Tersedia --}}
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <h3 class="card-title mb-0">Tugas Belum Dikumpulkan</h3>
                    <a href="{{ route('siswa.tugas.index') }}" class="small fw-semibold text-decoration-none">
                        Lihat semua
                    </a>
                </div>
                @if ($tugasRingkas->isEmpty())
                    <x-empty-state
                        icon="bi-clipboard2-check"
                        title="Semua tugas aktif sudah selesai"
                        subtitle="Bagus! Tidak ada tugas aktif yang menunggu pengumpulan Anda."
                    >
                        <a href="{{ route('siswa.tugas.index') }}" class="btn btn-sm btn-outline-primary">
                            Cek Daftar Tugas
                        </a>
                    </x-empty-state>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($tugasRingkas as $t)
                            @php
                                $batas = $t->batas_pengumpulan;
                                $nowWib = \Carbon\Carbon::now('Asia/Jakarta');
                                if ($batas->lt($nowWib)) {
                                    $deadlineLabel = 'Terlambat';
                                    $deadlineClass = 'bg-danger text-white';
                                } elseif ($batas->isSameDay($nowWib)) {
                                    $deadlineLabel = 'Hari ini, ' . $batas->format('H:i');
                                    $deadlineClass = 'bg-danger text-white';
                                } elseif ($batas->isSameDay($nowWib->copy()->addDay())) {
                                    $deadlineLabel = 'Besok, ' . $batas->format('H:i');
                                    $deadlineClass = 'bg-warning text-dark';
                                } else {
                                    $deadlineLabel = $batas->locale('id')->translatedFormat('d M, H:i');
                                    $deadlineClass = 'bg-primary-lt text-primary';
                                }
                            @endphp
                            <a href="{{ route('siswa.tugas.show', $t) }}" class="list-group-item list-group-item-action siswa-list-item py-2">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-body text-truncate">{{ $t->judul }}</div>
                                        <div class="small text-secondary">{{ $t->pengajaran?->mataPelajaran?->nama }}</div>
                                    </div>
                                    <span class="badge {{ $deadlineClass }} flex-shrink-0">
                                        {{ $deadlineLabel }}
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center py-2">
                    <h3 class="card-title mb-0">Kuis yang Tersedia</h3>
                    <a href="{{ route('siswa.kuis.index') }}" class="small fw-semibold text-decoration-none">
                        Lihat semua
                    </a>
                </div>
                @if ($kuisRingkas->isEmpty())
                    <x-empty-state
                        icon="bi-patch-check"
                        title="Belum ada kuis aktif"
                        subtitle="Saat ini tidak ada kuis yang sedang berlangsung. Pantau terus pengumuman guru."
                    >
                        <a href="{{ route('siswa.kuis.index') }}" class="btn btn-sm btn-outline-primary">
                            Lihat Riwayat Kuis
                        </a>
                    </x-empty-state>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($kuisRingkas as $k)
                            <div class="list-group-item siswa-list-item py-2 d-flex justify-content-between align-items-center gap-2">
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center gap-1">
                                        @if ($k->isUjianResmi())
                                            <span class="badge bg-primary text-white flex-shrink-0">{{ $k->jenis_label }}</span>
                                        @endif
                                        <div class="fw-semibold text-body text-truncate">{{ $k->judul }}</div>
                                    </div>
                                    <div class="small text-secondary">{{ $k->pengajaran?->mataPelajaran?->nama }}</div>
                                </div>
                                <a href="{{ route('siswa.kuis.index') }}" class="btn btn-sm btn-outline-primary flex-shrink-0">
                                    Kerjakan
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
