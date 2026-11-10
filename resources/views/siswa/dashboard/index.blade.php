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
    <!-- Jadwal Pelajaran Hari Ini -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-calendar2-day text-primary"></i>
                    Jadwal Pelajaran Hari Ini ({{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }})
                </h6>
                <span class="badge bg-primary-subtle text-primary">{{ $jadwalHariIni->count() }} Mata Pelajaran</span>
            </div>
            <div class="card-body p-0">
                @if ($jadwalHariIni->isEmpty())
                    <div class="text-center py-5">
                        <i class="bi bi-calendar-check text-muted fs-1 d-block mb-2"></i>
                        <p class="text-muted mb-0">Tidak ada jadwal pelajaran untuk kelas Anda hari ini.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Jam</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Guru</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($jadwalHariIni as $j)
                                    <tr>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <i class="bi bi-clock me-1"></i>
                                                {{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}
                                            </span>
                                        </td>
                                        <td class="fw-semibold">{{ $j->pengajaran?->mataPelajaran?->nama }}</td>
                                        <td>{{ $j->pengajaran?->guru?->name }}</td>
                                        <td>
                                            @if ($j->status === 'selesai')
                                                <span class="badge bg-success">Selesai</span>
                                            @elseif ($j->status === 'berlangsung')
                                                <span class="badge bg-warning text-dark">Sedang Berlangsung</span>
                                            @else
                                                <span class="badge bg-secondary">Akan Datang</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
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
                                        <div class="fw-semibold small text-dark">{{ $t->judul }}</div>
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
