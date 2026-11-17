@extends('layouts.app')

@section('title', 'Dashboard Siswa')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Dashboard Siswa</h3>
        <p class="text-muted small mb-0">
            Selamat datang, <span class="fw-semibold text-dark">{{ $siswa->name }}</span> (NIS: {{ $siswa->nip_nis }}).
            @if ($kelas)
                Terdaftar di kelas <span class="badge bg-primary">{{ $kelas->jenjang }} {{ $kelas->tingkat }} - {{ $kelas->nama }}</span>
                @if ($kelas->waliKelas)
                    &bull; Wali Kelas: <span class="fw-semibold text-secondary">{{ $kelas->waliKelas->name }}</span>
                @endif
            @endif
        </p>
    </div>
    @if ($tahunAjaranAktif)
        <div class="badge bg-primary fs-6 py-2 px-3">
            <i class="bi bi-calendar-check me-1"></i> TA {{ $tahunAjaranAktif->nama }} — Semester {{ ucfirst($tahunAjaranAktif->semester) }}
        </div>
    @endif
</div>

<!-- Attendance Stats Summary -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 border-start border-4 border-success">
            <div class="card-body">
                <div class="small text-muted fw-semibold">HADIR</div>
                <div class="fs-3 fw-bold text-success mt-1">{{ $absensiStats['hadir'] }}</div>
                <div class="small text-muted">Pertemuan Hadir</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 border-start border-4 border-info">
            <div class="card-body">
                <div class="small text-muted fw-semibold">IZIN</div>
                <div class="fs-3 fw-bold text-info mt-1">{{ $absensiStats['izin'] }}</div>
                <div class="small text-muted">Surat Izin</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 border-start border-4 border-warning">
            <div class="card-body">
                <div class="small text-muted fw-semibold">SAKIT</div>
                <div class="fs-3 fw-bold text-warning mt-1">{{ $absensiStats['sakit'] }}</div>
                <div class="small text-muted">Keterangan Sakit</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 border-start border-4 border-danger">
            <div class="card-body">
                <div class="small text-muted fw-semibold">ALPA</div>
                <div class="fs-3 fw-bold text-danger mt-1">{{ $absensiStats['alpa'] }}</div>
                <div class="small text-muted">Tanpa Keterangan</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Jadwal Pelajaran Siswa (R4 - Card Layout) -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-calendar-week text-primary"></i>
                    Jadwal Pertemuan Kelas
                </h6>
                @php
                    $jadwalItems = isset($jadwalList) && $jadwalList->isNotEmpty() ? $jadwalList : $jadwalHariIni;
                @endphp
                @if ($jadwalItems->isNotEmpty())
                    <span class="badge bg-primary-subtle text-primary">{{ $jadwalItems->count() }} Pertemuan</span>
                @endif
            </div>
            <div class="card-body p-3">
                @if ($jadwalItems->isEmpty())
                    <div class="text-center py-5">
                        <i class="bi bi-calendar-check text-muted fs-1 d-block mb-2"></i>
                        <p class="text-muted mb-0">Tidak ada jadwal pertemuan untuk kelas Anda saat ini.</p>
                    </div>
                @else
                    <div class="row g-3">
                        @foreach ($jadwalItems as $j)
                            <div class="col-12">
                                <div class="card border rounded-3 p-3 shadow-none bg-light bg-opacity-50">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                        <div>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                <i class="bi bi-book me-1"></i> {{ $j->pengajaran?->mataPelajaran?->nama }}
                                            </span>
                                            @if ($j->pengajaran?->mataPelajaran?->kode)
                                                <span class="badge bg-light text-secondary border">
                                                    {{ $j->pengajaran?->mataPelajaran?->kode }}
                                                </span>
                                            @endif
                                            @if ($j->pertemuan_ke)
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                                    Pertemuan ke-{{ $j->pertemuan_ke }}
                                                </span>
                                            @endif
                                        </div>
                                        <div>
                                            @if ($j->status === 'selesai')
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                    <i class="bi bi-check-circle me-1"></i>Selesai
                                                </span>
                                            @elseif ($j->status === 'berlangsung')
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                                    <i class="bi bi-play-circle me-1"></i>Berlangsung
                                                </span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                                    <i class="bi bi-clock me-1"></i>Akan Datang
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <h6 class="fw-bold text-dark mb-2">
                                        <i class="bi bi-person-badge text-primary me-1"></i>
                                        Guru: {{ $j->pengajaran?->guru?->name }}
                                    </h6>

                                    <div class="d-flex flex-wrap align-items-center gap-3 text-muted small pt-2 border-top">
                                        <div class="d-flex align-items-center gap-1">
                                            <i class="bi bi-calendar-event text-primary"></i>
                                            <span class="fw-medium text-dark">{{ \Carbon\Carbon::parse($j->tanggal)->translatedFormat('l, d F Y') }}</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <i class="bi bi-clock text-primary"></i>
                                            <span class="fw-medium text-dark">{{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }} WIB</span>
                                        </div>
                                        @if ($j->topik)
                                            <div class="d-flex align-items-center gap-1 text-truncate" title="{{ $j->topik }}">
                                                <i class="bi bi-chat-left-text text-secondary"></i>
                                                <span class="text-secondary">{{ Str::limit($j->topik, 35) }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Tugas & Kuis Mendatang -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="card-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-clipboard2-check text-primary"></i> Tugas Mendatang
                </h6>
            </div>
            <div class="card-body p-0">
                @if ($tugasMendatang->isEmpty())
                    <div class="text-center py-4">
                        <p class="text-muted small mb-0">Tidak ada tugas dengan tenggat waktu dekat.</p>
                    </div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($tugasMendatang as $t)
                            <li class="list-group-item py-2 px-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div>
                                            <a href="{{ route('siswa.tugas.show', $t) }}" class="fw-semibold small text-dark text-decoration-none link-primary">
                                                {{ $t->judul }}
                                            </a>
                                        </div>
                                        <div class="text-muted" style="font-size: 11px;">{{ $t->pengajaran?->mataPelajaran?->nama }}</div>
                                    </div>
                                    <span class="badge bg-warning text-dark small" style="font-size: 10px;">
                                        Batas: {{ \Carbon\Carbon::parse($t->batas_pengumpulan)->format('d M H:i') }}
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="card-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-patch-question text-primary"></i> Kuis Sedang Berlangsung
                </h6>
            </div>
            <div class="card-body p-0">
                @if ($kuisAktif->isEmpty())
                    <div class="text-center py-4">
                        <p class="text-muted small mb-0">Tidak ada kuis aktif saat ini.</p>
                    </div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($kuisAktif as $k)
                            <li class="list-group-item py-2 px-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="fw-semibold small text-dark">{{ $k->judul }}</div>
                                        <div class="text-muted" style="font-size: 11px;">{{ $k->pengajaran?->mataPelajaran?->nama }} &bull; {{ $k->durasi_menit }} Menit</div>
                                    </div>
                                    <span class="badge bg-success small" style="font-size: 10px;">Buka</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
