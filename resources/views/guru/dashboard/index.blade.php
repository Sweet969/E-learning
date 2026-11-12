@extends('layouts.app')

@section('title', 'Dashboard Guru')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Dashboard Guru</h3>
        <p class="text-muted small mb-0">Selamat datang, <span class="fw-semibold text-dark">{{ $guru->name }}</span> (NIP: {{ $guru->nip_nis }}).</p>
    </div>
    @if ($tahunAjaranAktif)
        <div class="badge bg-primary fs-6 py-2 px-3">
            <i class="bi bi-calendar-check me-1"></i> TA {{ $tahunAjaranAktif->nama }} — Semester {{ ucfirst($tahunAjaranAktif->semester) }}
        </div>
    @endif
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Kelas Diampu</div>
                    <h3 class="fw-bold mb-0 text-primary mt-1">{{ $stats['total_kelas_diajar'] }}</h3>
                    <div class="text-muted small mt-1">Rombongan Belajar</div>
                </div>
                <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                    <i class="bi bi-diagram-3 fs-2"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Materi Dibuat</div>
                    <h3 class="fw-bold mb-0 text-success mt-1">{{ $stats['total_materi'] }}</h3>
                    <div class="text-muted small mt-1">Modul / Dokumen</div>
                </div>
                <div class="rounded-3 bg-success bg-opacity-10 text-success p-3">
                    <i class="bi bi-file-earmark-text fs-2"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Tugas Siswa</div>
                    <h3 class="fw-bold mb-0 text-info mt-1">{{ $stats['total_tugas'] }}</h3>
                    <div class="text-muted small mt-1">Penugasan Aktif</div>
                </div>
                <div class="rounded-3 bg-info bg-opacity-10 text-info p-3">
                    <i class="bi bi-clipboard2-check fs-2"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Kuis Online</div>
                    <h3 class="fw-bold mb-0 text-warning mt-1">{{ $stats['total_kuis'] }}</h3>
                    <div class="text-muted small mt-1">Ujian & Latihan</div>
                </div>
                <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3">
                    <i class="bi bi-patch-question fs-2"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Jadwal Mengajar Hari Ini -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-calendar2-day text-primary"></i>
                    Jadwal Mengajar Hari Ini ({{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }})
                </h6>
                <span class="badge bg-primary-subtle text-primary">{{ $jadwalHariIni->count() }} Jadwal</span>
            </div>
            <div class="card-body p-0">
                @if ($jadwalHariIni->isEmpty())
                    <div class="text-center py-5">
                        <i class="bi bi-calendar-check text-muted fs-1 d-block mb-2"></i>
                        <p class="text-muted mb-0">Tidak ada jadwal mengajar untuk Anda hari ini.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Jam</th>
                                    <th>Kelas</th>
                                    <th>Mata Pelajaran</th>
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
                                        <td class="fw-semibold">{{ $j->pengajaran?->kelas?->jenjang }} {{ $j->pengajaran?->kelas?->tingkat }} - {{ $j->pengajaran?->kelas?->nama }}</td>
                                        <td>{{ $j->pengajaran?->mataPelajaran?->nama }}</td>
                                        <td>
                                            @if ($j->status === 'selesai')
                                                <span class="badge bg-success">Selesai</span>
                                            @elseif ($j->status === 'berlangsung')
                                                <span class="badge bg-warning text-dark">Berlangsung</span>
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

    <!-- Kelas & Mapel yang Diampu -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h6 class="card-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-person-workspace text-primary"></i>
                    Penugasan Mengajar Anda
                </h6>
            </div>
            <div class="card-body p-0">
                @if ($pengajaran->isEmpty())
                    <div class="text-center py-5">
                        <p class="text-muted mb-0">Belum ada penugasan kelas untuk tahun ajaran aktif.</p>
                    </div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($pengajaran as $p)
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <div>
                                    <div class="fw-semibold text-dark">{{ $p->mataPelajaran->nama }}</div>
                                    <div class="small text-muted">
                                        Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }}
                                    </div>
                                </div>
                                <span class="badge bg-light text-primary border">
                                    {{ $p->mataPelajaran->kode }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
