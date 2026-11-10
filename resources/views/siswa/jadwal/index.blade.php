@extends('layouts.app')

@section('title', 'Jadwal Pelajaran Siswa')

@section('content')
<x-breadcrumb :items="[['label' => 'Jadwal Pelajaran', 'url' => '']]" />

<!-- Header Banner -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1 d-flex align-items-center gap-2 text-dark">
            <i class="bi bi-calendar-event text-success"></i> Jadwal Pelajaran Siswa
        </h4>
        <p class="text-muted small mb-0">
            Jadwal kegiatan belajar mengajar resmi untuk kelas aktif Anda di E-Learning MH YASIN.
            @if ($kelas)
                &bull; Rombel: <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold">{{ $kelas->jenjang }} {{ $kelas->tingkat }} - {{ $kelas->nama }}</span>
            @endif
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
    <div class="col-sm-6 col-lg-3">
        <div class="card shadow-sm border-0 border-start border-4 border-success h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Kelas Aktif</div>
                <div class="fs-5 fw-bold text-dark mt-1">
                    {{ $kelas ? $kelas->jenjang . ' ' . $kelas->tingkat . ' ' . $kelas->nama : 'Belum Ada' }}
                </div>
                <div class="small text-muted">Tahun Ajaran Aktif</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card shadow-sm border-0 border-start border-4 border-secondary h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Wali Kelas</div>
                <div class="fs-6 fw-bold text-dark mt-1 text-truncate">
                    {{ $kelas?->waliKelas?->name ?? 'Belum Ditentukan' }}
                </div>
                <div class="small text-muted">Pembimbing Rombel</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card shadow-sm border-0 border-start border-4 border-success h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Mata Pelajaran</div>
                <div class="fs-4 fw-bold text-success mt-1">{{ $totalMapel }}</div>
                <div class="small text-muted">Mata Pelajaran Terdaftar</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card shadow-sm border-0 border-start border-4 border-dark h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold text-uppercase" style="font-size: 11px;">Sesi Pembelajaran</div>
                <div class="fs-4 fw-bold text-dark mt-1">{{ $jadwalMingguan->count() }}</div>
                <div class="small text-muted">Sesi Mingguan Terjadwal</div>
            </div>
        </div>
    </div>
</div>

@if (!$tahunAjaranAktif)
    <!-- Empty State: Tidak ada tahun ajaran aktif -->
    <div class="card shadow-sm border-0 py-5 text-center my-4">
        <div class="card-body">
            <div class="mb-3">
                <i class="bi bi-calendar-x text-muted" style="font-size: 3.5rem;"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Tidak Ada Tahun Ajaran Aktif</h5>
            <p class="text-muted small mx-auto mb-0" style="max-width: 480px;">
                Saat ini belum ada tahun ajaran yang diaktifkan oleh Administrator di sistem E-Learning. Jadwal pelajaran hanya dapat ditampilkan pada periode tahun ajaran aktif.
            </p>
        </div>
    </div>
@elseif (!$kelas)
    <!-- Empty State: Siswa belum terdaftar di kelas -->
    <div class="card shadow-sm border-0 py-5 text-center my-4">
        <div class="card-body">
            <div class="mb-3">
                <i class="bi bi-person-x text-muted" style="font-size: 3.5rem;"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Anda Belum Terdaftar di Kelas Aktif</h5>
            <p class="text-muted small mx-auto mb-0" style="max-width: 480px;">
                Saat ini akun Anda belum ditempatkan pada rombel kelas manapun untuk tahun ajaran aktif. Silakan menghubungi Administrator atau Wali Kelas untuk aktivasi pendaftaran rombel Anda.
            </p>
        </div>
    </div>
@elseif ($jadwalMingguan->isEmpty() && $pertemuanMendatang->isEmpty())
    <!-- Empty State: Belum ada jadwal -->
    <div class="card shadow-sm border-0 py-5 text-center my-4">
        <div class="card-body">
            <div class="mb-3">
                <i class="bi bi-calendar-x text-muted" style="font-size: 3.5rem;"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Belum Ada Jadwal Pelajaran</h5>
            <p class="text-muted small mx-auto mb-0" style="max-width: 480px;">
                Jadwal pelajaran untuk kelas <strong>{{ $kelas->jenjang }} {{ $kelas->tingkat }} - {{ $kelas->nama }}</strong> belum disusun oleh Administrator atau kurikulum. Jadwal akan otomatis tampil di sini setelah diterbitkan.
            </p>
        </div>
    </div>
@else
    <!-- Jadwal Pelajaran Mingguan (Pola Rutin) -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h6 class="card-title mb-0 fw-bold d-flex align-items-center gap-2 text-dark">
                    <i class="bi bi-calendar-week text-success"></i>
                    Jadwal Pelajaran Mingguan
                </h6>
                <div class="card-subtitle small text-muted mt-1">
                    Susunan waktu belajar rutin kelas {{ $kelas->jenjang }} {{ $kelas->tingkat }} - {{ $kelas->nama }}
                </div>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                {{ $jadwalMingguan->count() }} Sesi Mingguan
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
                                {{ $jadwalHariIni->count() }} Mapel
                            </span>
                        </div>

                        @if ($jadwalHariIni->isEmpty())
                            <div class="text-center py-4 text-muted small">
                                <i class="bi bi-dash-circle d-block mb-1 text-muted fs-4"></i>
                                Tidak ada kegiatan KBM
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
                                        <div class="d-flex align-items-center gap-2 text-muted small" style="font-size: 12px;">
                                            <i class="bi bi-person text-secondary"></i>
                                            <span>{{ $j->pengajaran->guru->name ?? 'Guru Pengampu' }}</span>
                                        </div>
                                        <div class="text-muted small mt-1" style="font-size: 11px;">
                                            <i class="bi bi-door-closed text-secondary me-1"></i>
                                            Kelas: {{ $j->pengajaran->kelas->nama_lengkap ?? $kelas->nama_lengkap }}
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

    <!-- Tabel Lengkap Jadwal Pelajaran -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="card-title mb-0 fw-bold d-flex align-items-center gap-2 text-dark">
                <i class="bi bi-table text-success"></i>
                Daftar Lengkap Jadwal Pelajaran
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
                        <th>Guru Pengampu</th>
                        <th>Kelas</th>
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
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-person-circle text-secondary"></i>
                                    <span>{{ $item->pengajaran->guru->name ?? '-' }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary border">
                                    {{ $item->pengajaran->kelas->nama_lengkap ?? '-' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted small">
                                Belum ada daftar jadwal mingguan.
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
                <h6 class="card-title mb-0 fw-bold d-flex align-items-center gap-2 text-dark">
                    <i class="bi bi-calendar2-check text-success"></i>
                    Agenda Pertemuan & Sesi Mendatang
                </h6>
                <span class="badge bg-light text-muted border">10 Pertemuan Terdekat</span>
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
                            <th>Guru</th>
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
                                <td>{{ $pertemuan->pengajaran->guru->name ?? '-' }}</td>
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
