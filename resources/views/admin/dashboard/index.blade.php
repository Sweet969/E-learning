@extends('layouts.app')

@section('title', 'Dashboard Administrator')

@section('page-header')
<div class="row g-2 align-items-center">
    <div class="col-12 col-md">
        <div class="page-pretitle">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</div>
        <h2 class="page-title">Dashboard Administrator</h2>
        <div class="text-secondary small mt-1">
            Selamat datang, <strong>{{ auth()->user()->name }}</strong>. Ringkasan operasional harian {{ config('branding.name') }}.
        </div>
    </div>
    <div class="col-12 col-md-auto ms-md-auto d-print-none">
        <div class="btn-list">
            <a href="{{ route('admin.jadwal.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-calendar3 me-1"></i> Jadwal
            </a>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
            </a>
        </div>
    </div>
</div>
@endsection

@section('content')
<!-- Strip Ringkasan Sekolah -->
<div class="mhy-summary-strip px-3 py-2 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
        <div class="d-flex flex-wrap align-items-center">
            <div class="mhy-summary-item pe-3 py-1">
                <span class="text-secondary">Total Guru:</span>
                <strong class="text-body ms-1">{{ $stats['total_guru'] }}</strong>
            </div>
            <div class="mhy-summary-item px-md-3 pe-3 py-1">
                <span class="text-secondary">Total Siswa:</span>
                <strong class="text-body ms-1">{{ $stats['total_siswa'] }}</strong>
            </div>
            <div class="mhy-summary-item px-md-3 pe-3 py-1">
                <span class="text-secondary">Kelas:</span>
                <strong class="text-body ms-1">{{ $stats['total_kelas'] }}</strong>
            </div>
            <div class="mhy-summary-item px-md-3 py-1">
                <span class="text-secondary">Mata Pelajaran:</span>
                <strong class="text-body ms-1">{{ $stats['total_mapel'] }}</strong>
            </div>
        </div>
        <div class="text-secondary">
            Tahun Pelajaran Aktif:
            @if ($tahunAjaranAktif)
                <strong class="text-primary">{{ $tahunAjaranAktif->nama }} ({{ ucfirst($tahunAjaranAktif->semester) }})</strong>
            @else
                <strong class="text-warning">Belum Aktif</strong>
            @endif
        </div>
    </div>
</div>

<div class="row row-cards">
    <!-- Jadwal Pelajaran Hari Ini -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <div>
                    <h3 class="card-title mb-0">Jadwal Pertemuan Hari Ini</h3>
                    <div class="text-secondary small">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</div>
                </div>
                <span class="badge bg-primary-lt text-primary">{{ $jadwalHariIni->count() }} Jadwal</span>
            </div>
            @if ($jadwalHariIni->isEmpty())
                <div class="card-body py-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="text-secondary">
                        <i class="bi bi-calendar2-minus me-2"></i>
                        Tidak ada jadwal pelajaran hari ini.
                    </div>
                    <a href="{{ route('admin.jadwal.index') }}" class="btn btn-sm btn-outline-primary">Buka Daftar Jadwal</a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-hover">
                        <thead>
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
                                    <td class="text-nowrap">
                                        <span class="badge bg-light text-dark border">
                                            {{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}
                                        </span>
                                    </td>
                                    <td class="fw-semibold">
                                        {{ $j->pengajaran?->kelas?->jenjang }} {{ $j->pengajaran?->kelas?->tingkat }} - {{ $j->pengajaran?->kelas?->nama }}
                                    </td>
                                    <td class="text-primary fw-medium">
                                        {{ $j->pengajaran?->mataPelajaran?->nama ?? '-' }}
                                    </td>
                                    <td class="text-secondary">
                                        {{ $j->pengajaran?->guru?->name ?? '-' }}
                                    </td>
                                    <td>
                                        @if ($j->status === 'selesai')
                                            <span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i>Selesai</span>
                                        @elseif ($j->status === 'berlangsung')
                                            <span class="badge bg-warning text-dark"><i class="bi bi-arrow-repeat me-1"></i>Berlangsung</span>
                                        @else
                                            <span class="badge bg-secondary"><i class="bi bi-hourglass-split me-1"></i>Akan Datang</span>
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

    <!-- Tautan Administrasi Sekolah & Tahun Pelajaran -->
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header py-2">
                <h3 class="card-title mb-0">Administrasi Sekolah</h3>
            </div>
            <div class="list-group list-group-flush">
                <a href="{{ route('admin.users.index') }}" class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-people me-2 text-primary"></i> Data Pengguna (Guru & Siswa)</span>
                    <i class="bi bi-chevron-right text-secondary small"></i>
                </a>
                <a href="{{ route('admin.kelas.index') }}" class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-diagram-3 me-2 text-primary"></i> Kelas & Anggota Rombel</span>
                    <i class="bi bi-chevron-right text-secondary small"></i>
                </a>
                <a href="{{ route('admin.mapel.index') }}" class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-book me-2 text-primary"></i> Mata Pelajaran</span>
                    <i class="bi bi-chevron-right text-secondary small"></i>
                </a>
                <a href="{{ route('admin.pengajaran.index') }}" class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-person-video3 me-2 text-primary"></i> Pengajaran & Guru Pengampu</span>
                    <i class="bi bi-chevron-right text-secondary small"></i>
                </a>
                <a href="{{ route('admin.jadwal.index') }}" class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-calendar3 me-2 text-primary"></i> Jadwal Pertemuan</span>
                    <i class="bi bi-chevron-right text-secondary small"></i>
                </a>
                <a href="{{ route('admin.laporan.nilai') }}" class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-file-earmark-bar-graph me-2 text-primary"></i> Laporan Nilai & Absensi</span>
                    <i class="bi bi-chevron-right text-secondary small"></i>
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h3 class="card-title mb-0">Tahun Pelajaran</h3>
                <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-sm btn-outline-primary">Kelola</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($tahunAjaranList as $ta)
                    <div class="list-group-item py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $ta->nama }}</div>
                            <div class="small text-secondary">Semester {{ ucfirst($ta->semester) }}</div>
                        </div>
                        @if ($ta->is_aktif)
                            <span class="badge bg-success-lt text-success">Aktif</span>
                        @else
                            <span class="badge bg-secondary-lt text-secondary">Arsip</span>
                        @endif
                    </div>
                @empty
                    <div class="list-group-item text-secondary py-3 small">Belum ada data tahun pelajaran.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
