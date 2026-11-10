@extends('layouts.app')

@section('title', 'Jadwal Mengajar Guru')

@section('content')
<x-breadcrumb :items="[['label' => 'Jadwal Mengajar', 'url' => '']]" />

<!-- Header Banner -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1 d-flex align-items-center gap-2 text-dark">
            <i class="bi bi-calendar-check text-success"></i> Jadwal Mengajar Guru
        </h4>
        <p class="text-muted small mb-0">
            Daftar jadwal penugasan mengajar Anda di lingkungan E-Learning MH YASIN.
            &bull; Guru: <span class="fw-semibold text-dark">{{ $guru->name }}</span> (NIP: {{ $guru->nip_nis }})
        </p>
    </div>
    @if ($tahunAjaranAktif)
        <div class="badge bg-success fs-6 py-2 px-3 shadow-sm">
            <i class="bi bi-calendar-check me-1"></i> TA {{ $tahunAjaranAktif->nama }} ({{ ucfirst($tahunAjaranAktif->semester) }})
        </div>
    @endif
</div>

<!-- Info Cards Row -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-4">
        <div class="card shadow-sm border-0 border-start border-4 border-success h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Total Rombel Penugasan</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $totalKelasDiajar }}</div>
                <div class="small text-muted">Seluruh Kelas yang Diampu</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="card shadow-sm border-0 border-start border-4 border-secondary h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Total Mapel Diampu</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $totalMapelDiajar ?? $pengajaranList->pluck('mata_pelajaran_id')->unique()->count() }}</div>
                <div class="small text-muted">Mata Pelajaran Penugasan</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="card shadow-sm border-0 border-start border-4 border-dark h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">
                    {{ $selectedKelasId ? 'Sesi Kelas Terpilih' : 'Total Sesi Mingguan' }}
                </div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $totalSesiDitampilkan }}</div>
                <div class="small text-muted">
                    @if ($selectedKelasId)
                        Dari {{ $totalSesiKeseluruhan }} total sesi mengajar
                    @else
                        Total Sesi Mengajar Aktif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Rombel Kelas -->
@if ($kelasList->count() > 1)
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('guru.jadwal.index') }}" class="d-flex align-items-center gap-2 flex-wrap">
                <span class="small fw-semibold text-muted text-nowrap"><i class="bi bi-funnel me-1"></i> Filter Kelas:</span>
                <select name="kelas_id" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                    <option value="">Semua Kelas Diajar</option>
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>
                            {{ $k->nama_lengkap }}
                        </option>
                    @endforeach
                </select>
                @if ($selectedKelasId)
                    <a href="{{ route('guru.jadwal.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i> Reset
                    </a>
                @endif
            </form>
        </div>
    </div>
@endif

@if (!$tahunAjaranAktif)
    <!-- Empty State: Tidak ada tahun ajaran aktif -->
    <div class="card shadow-sm border-0 py-5 text-center my-4">
        <div class="card-body">
            <div class="mb-3">
                <i class="bi bi-calendar-x text-muted" style="font-size: 3.5rem;"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Tidak Ada Tahun Ajaran Aktif</h5>
            <p class="text-muted small mx-auto mb-0" style="max-width: 480px;">
                Saat ini belum ada tahun ajaran yang diaktifkan oleh Administrator di sistem E-Learning. Jadwal penugasan mengajar hanya dapat ditampilkan pada periode tahun ajaran aktif.
            </p>
        </div>
    </div>
@elseif ($jadwalMingguan->isEmpty() && $pertemuanMendatang->isEmpty())
    <!-- Empty State: Belum ada jadwal mengajar -->
    <div class="card shadow-sm border-0 py-5 text-center my-4">
        <div class="card-body">
            <div class="mb-3">
                <i class="bi bi-calendar-x text-muted" style="font-size: 3.5rem;"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Belum Ada Jadwal Mengajar</h5>
            <p class="text-muted small mx-auto mb-0" style="max-width: 480px;">
                Saat ini belum ada penugasan jadwal mengajar mingguan untuk Anda pada semester aktif. Silakan menghubungi bagian kurikulum atau Administrator sekolah jika terdapat jadwal yang belum dimasukkan.
            </p>
        </div>
    </div>
@else
    <!-- Jadwal Mengajar Mingguan (Pola Rutin) -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h6 class="card-title mb-0 fw-bold d-flex align-items-center gap-2 text-dark">
                    <i class="bi bi-calendar-week text-success"></i>
                    Jadwal Mengajar Mingguan
                </h6>
                <div class="card-subtitle small text-muted mt-1">
                    Susunan jadwal mengajar rutin Anda per hari
                </div>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                {{ $jadwalMingguan->count() }} Sesi Mengajar
            </span>
        </div>
        <div class="card-body p-0">
            @php
                $daftarHari = [
                    'senin'  => 'Senin',
                    'selasa' => 'Selasa',
                    'rabu'   => 'Rabu',
                    'kamis'  => 'Kamis',
                    'jumat'  => 'Jumat',
                    'sabtu'  => 'Sabtu',
                ];
            @endphp

            <div class="row g-0">
                @foreach ($daftarHari as $keyHari => $labelHari)
                    @php
                        $jadwalHariIni = $jadwalPerHari->get($keyHari, collect());
                    @endphp
                    <div class="col-md-6 col-xl-4 p-3 border-bottom border-end">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <span class="fw-bold text-dark fs-6 d-flex align-items-center gap-2">
                                <span class="badge bg-success rounded-pill px-2 py-1" style="font-size: 11px;">{{ substr($labelHari, 0, 3) }}</span>
                                {{ $labelHari }}
                            </span>
                            <span class="badge bg-light text-muted border" style="font-size: 11px;">
                                {{ $jadwalHariIni->count() }} Kelas
                            </span>
                        </div>

                        @if ($jadwalHariIni->isEmpty())
                            <div class="text-center py-4 text-muted small">
                                <i class="bi bi-dash-circle d-block mb-1 text-muted fs-4"></i>
                                Tidak ada jadwal mengajar
                            </div>
                        @else
                            <div class="d-flex flex-column gap-2">
                                @foreach ($jadwalHariIni as $j)
                                    <div class="p-2 rounded-2 border bg-light bg-opacity-50">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <span class="fw-bold text-dark small">
                                                {{ $j->pengajaran->mataPelajaran->nama ?? '-' }}
                                            </span>
                                            <span class="badge bg-white text-dark border px-2 py-1 text-nowrap" style="font-size: 11px;">
                                                <i class="bi bi-clock me-1 text-success"></i>
                                                {{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 text-muted small" style="font-size: 12px;">
                                            <i class="bi bi-door-open text-success"></i>
                                            <span class="fw-semibold text-dark">{{ $j->pengajaran->kelas->nama_lengkap ?? '-' }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Tabel Lengkap Jadwal Mengajar -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="card-title mb-0 fw-bold d-flex align-items-center gap-2 text-dark">
                <i class="bi bi-table text-success"></i>
                Daftar Lengkap Jadwal Penugasan Mengajar
            </h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Hari</th>
                        <th>Waktu (Jam)</th>
                        <th>Mata Pelajaran</th>
                        <th>Kelas yang Diajar</th>
                        <th>Tahun Ajaran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jadwalMingguan as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold px-2 py-1 text-capitalize">
                                    {{ $item->hari }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border px-2 py-1">
                                    <i class="bi bi-clock me-1 text-success"></i>
                                    {{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $item->pengajaran->mataPelajaran->nama ?? '-' }}</span>
                            </td>
                            <td>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                    {{ $item->pengajaran->kelas->nama_lengkap ?? '-' }}
                                </span>
                            </td>
                            <td>
                                <span class="text-muted small">
                                    {{ $item->pengajaran->tahunAjaran->nama ?? '-' }} ({{ ucfirst($item->pengajaran->tahunAjaran->semester ?? '') }})
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted small">
                                Belum ada daftar jadwal mengajar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($pertemuanMendatang->isNotEmpty())
        <!-- Agenda Pertemuan Terjadwal Mendatang -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title mb-0 fw-bold d-flex align-items-center gap-2 text-dark">
                        <i class="bi bi-calendar2-check text-success"></i>
                        Agenda Pertemuan Mengajar Mendatang
                    </h6>
                    <div class="card-subtitle small text-muted mt-1">
                        Pertemuan yang telah dijadwalkan oleh Administrator untuk sesi KBM & Absensi
                    </div>
                </div>
                <a href="{{ route('guru.absensi.index') }}" class="btn btn-outline-success btn-sm">
                    <i class="bi bi-card-checklist me-1"></i> Kelola Absensi
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Pertemuan</th>
                            <th>Hari, Tanggal</th>
                            <th>Waktu</th>
                            <th>Mata Pelajaran</th>
                            <th>Kelas</th>
                            <th>Topik</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pertemuanMendatang as $pIndex => $pertemuan)
                            <tr>
                                <td>{{ $pIndex + 1 }}</td>
                                <td>
                                    <span class="badge bg-success px-2 py-1">Ke-{{ $pertemuan->pertemuan_ke }}</span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">
                                        {{ \Carbon\Carbon::parse($pertemuan->tanggal)->translatedFormat('l, d M Y') }}
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <i class="bi bi-clock me-1 text-success"></i>
                                        {{ substr($pertemuan->jam_mulai, 0, 5) }} - {{ substr($pertemuan->jam_selesai, 0, 5) }}
                                    </span>
                                </td>
                                <td>{{ $pertemuan->pengajaran->mataPelajaran->nama ?? '-' }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        {{ $pertemuan->pengajaran->kelas->nama_lengkap ?? '-' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="text-muted small">{{ $pertemuan->topik ?: '-' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif
@endsection
