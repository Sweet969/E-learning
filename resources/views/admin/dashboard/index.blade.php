@extends('layouts.app')

@section('title', 'Dashboard Administrator')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Dashboard Administrator</h3>
        <p class="text-muted small mb-0">Selamat datang kembali, <span class="fw-semibold text-dark">{{ auth()->user()->name }}</span>! Berikut ringkasan akademik sekolah.</p>
    </div>
    @if ($tahunAjaranAktif)
        <div class="badge bg-primary fs-6 py-2 px-3">
            <i class="bi bi-calendar-check me-1"></i> TA {{ $tahunAjaranAktif->nama }} — Semester {{ ucfirst($tahunAjaranAktif->semester) }}
        </div>
    @else
        <div class="alert alert-warning py-1 px-3 mb-0 small">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> Belum ada Tahun Ajaran aktif!
        </div>
    @endif
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Guru</div>
                    <h3 class="fw-bold mb-0 text-primary mt-1">{{ $stats['total_guru'] }}</h3>
                    <div class="text-muted small mt-1">Tenaga Pendidik</div>
                </div>
                <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                    <i class="bi bi-person-badge fs-2"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Siswa</div>
                    <h3 class="fw-bold mb-0 text-success mt-1">{{ $stats['total_siswa'] }}</h3>
                    <div class="text-muted small mt-1">Peserta Didik Aktif</div>
                </div>
                <div class="rounded-3 bg-success bg-opacity-10 text-success p-3">
                    <i class="bi bi-people fs-2"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Rombel Kelas</div>
                    <h3 class="fw-bold mb-0 text-info mt-1">{{ $stats['total_kelas'] }}</h3>
                    <div class="text-muted small mt-1">Kelas Aktif TA Ini</div>
                </div>
                <div class="rounded-3 bg-info bg-opacity-10 text-info p-3">
                    <i class="bi bi-diagram-3 fs-2"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Mata Pelajaran</div>
                    <h3 class="fw-bold mb-0 text-warning mt-1">{{ $stats['total_mapel'] }}</h3>
                    <div class="text-muted small mt-1">Kurikulum Terdaftar</div>
                </div>
                <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3">
                    <i class="bi bi-book fs-2"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Jadwal Pertemuan Hari Ini -->
    <div class="col-lg-8">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-calendar2-day text-primary"></i>
                    Jadwal Pertemuan Hari Ini ({{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }})
                </h6>
                <span class="badge bg-primary-subtle text-primary">{{ $jadwalHariIni->count() }} Jadwal</span>
            </div>
            <div class="card-body p-0">
                @if ($jadwalHariIni->isEmpty())
                    <div class="text-center py-5">
                        <i class="bi bi-calendar-x text-muted fs-1 d-block mb-2"></i>
                        <p class="text-muted mb-0">Tidak ada jadwal pertemuan yang dijadwalkan untuk hari ini.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Jam</th>
                                    <th>Kelas</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Guru Pengampu</th>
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
                                        <td>{{ $j->pengajaran?->guru?->name }}</td>
                                        <td>
                                            @if ($j->status === 'selesai')
                                                <span class="badge bg-success"><i class="bi bi-check2-circle"></i> Selesai</span>
                                            @elseif ($j->status === 'berlangsung')
                                                <span class="badge bg-warning text-dark"><i class="bi bi-arrow-repeat"></i> Berlangsung</span>
                                            @else
                                                <span class="badge bg-secondary"><i class="bi bi-hourglass-split"></i> Akan Datang</span>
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

    <!-- Quick Info & Action -->
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="card-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-info-circle text-primary"></i> Info Tahun Ajaran
                </h6>
            </div>
            <div class="card-body">
                @if ($tahunAjaranAktif)
                    <div class="mb-3">
                        <div class="small text-muted">Tahun Ajaran Aktif</div>
                        <div class="fw-bold fs-5 text-dark">{{ $tahunAjaranAktif->nama }}</div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="small text-muted">Semester</div>
                            <div class="fw-semibold">{{ ucfirst($tahunAjaranAktif->semester) }}</div>
                        </div>
                        <div class="col-6">
                            <div class="small text-muted">Status</div>
                            <div><span class="badge bg-success">Aktif</span></div>
                        </div>
                        <div class="col-6">
                            <div class="small text-muted">Tanggal Mulai</div>
                            <div class="fw-semibold">{{ \Carbon\Carbon::parse($tahunAjaranAktif->tanggal_mulai)->format('d M Y') }}</div>
                        </div>
                        <div class="col-6">
                            <div class="small text-muted">Tanggal Selesai</div>
                            <div class="fw-semibold">{{ \Carbon\Carbon::parse($tahunAjaranAktif->tanggal_selesai)->format('d M Y') }}</div>
                        </div>
                    </div>
                @else
                    <p class="text-muted small">Belum ada tahun ajaran yang diaktifkan.</p>
                @endif
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h6 class="card-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-shield-check text-primary"></i> Keamanan & Akses
                </h6>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-2">
                    Sistem menggunakan autentikasi <strong>NIP / NIS</strong>. Reset password pengguna dikelola terpusat oleh Administrator.
                </p>
                <div class="d-flex align-items-center gap-2 small text-success">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Database MySQL `elearning` Terhubung</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
