@extends('layouts.app')

@section('title', 'Riwayat Absensi Siswa')

@section('content')
<x-breadcrumb :items="[['label' => 'Riwayat Absensi', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Riwayat Kehadiran Siswa</h4>
        <p class="text-muted small mb-0">
            Rekap catatan presensi Anda pada {{ $selectedMapelId ? 'mata pelajaran terpilih' : 'seluruh mata pelajaran' }} semester aktif.
            @if ($kelas)
                &bull; Kelas: <strong>{{ $kelas->jenjang }} {{ $kelas->tingkat }} - {{ $kelas->nama }}</strong>
            @endif
        </p>
    </div>
    @if ($tahunAjaranAktif)
        <div class="badge bg-primary fs-6 py-2 px-3">
            <i class="bi bi-calendar-check me-1"></i> TA {{ $tahunAjaranAktif->nama }} ({{ ucfirst($tahunAjaranAktif->semester) }})
        </div>
    @endif
</div>

@if (!$tahunAjaranAktif)
    <!-- Empty State: Tidak ada tahun ajaran aktif -->
    <x-card class="text-center py-5 border-dashed mb-4">
        <div class="py-4">
            <i class="bi bi-calendar-x text-warning display-3 mb-3 d-block"></i>
            <h5 class="fw-bold text-dark mb-2">Tidak Ada Tahun Ajaran Aktif</h5>
            <p class="text-muted col-md-7 mx-auto mb-0">
                Saat ini belum ada tahun ajaran yang diaktifkan oleh Administrator di sistem E-Learning. Riwayat dan statistik kehadiran hanya dapat ditampilkan pada periode tahun ajaran aktif.
            </p>
        </div>
    </x-card>
@else
<!-- Filter Mata Pelajaran -->
<x-card class="mb-4">
    <form method="GET" action="{{ route('siswa.absensi.index') }}" class="row g-2 align-items-end">
        <div class="col-md-6 col-lg-4">
            <label class="form-label small fw-semibold text-muted mb-1">
                <i class="bi bi-book me-1"></i> Filter Mata Pelajaran
            </label>
            <select name="mata_pelajaran_id" class="form-select form-select-sm">
                <option value="">Semua Mata Pelajaran</option>
                @foreach ($mapelList as $mapel)
                    <option value="{{ $mapel->id }}" {{ $selectedMapelId == $mapel->id ? 'selected' : '' }}>
                        {{ $mapel->kode }} - {{ $mapel->nama }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6 col-lg-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if ($selectedMapelId)
                <a href="{{ route('siswa.absensi.index') }}" class="btn btn-outline-secondary btn-sm px-3">
                    <i class="bi bi-x-circle me-1"></i> Reset
                </a>
            @endif
        </div>
    </form>
</x-card>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="card shadow-sm border-0 border-start border-4 border-success h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">HADIR</div>
                <h3 class="fw-bold text-success mb-0 mt-1">{{ $stats['hadir'] }}</h3>
                <div class="text-muted small">Pertemuan</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="card shadow-sm border-0 border-start border-4 border-info h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">IZIN</div>
                <h3 class="fw-bold text-info mb-0 mt-1">{{ $stats['izin'] }}</h3>
                <div class="text-muted small">Surat Izin</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="card shadow-sm border-0 border-start border-4 border-warning h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">SAKIT</div>
                <h3 class="fw-bold text-warning mb-0 mt-1">{{ $stats['sakit'] }}</h3>
                <div class="text-muted small">Keterangan Dokter</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-2">
        <div class="card shadow-sm border-0 border-start border-4 border-danger h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">ALPA</div>
                <h3 class="fw-bold text-danger mb-0 mt-1">{{ $stats['alpa'] }}</h3>
                <div class="text-muted small">Tanpa Keterangan</div>
            </div>
        </div>
    </div>

    <div class="col-sm-12 col-xl-4">
        <div class="card shadow-sm border-0 bg-primary text-white h-100">
            <div class="card-body py-3 d-flex align-items-center justify-content-between">
                <div>
                    <div class="small text-white-50 fw-semibold text-uppercase">Tingkat Kehadiran</div>
                    <h2 class="fw-bold mb-0 mt-1">{{ $stats['persenKehadiran'] }}%</h2>
                    <div class="small text-white-50">Dari {{ $stats['total'] }} Total Pertemuan Tercatat</div>
                </div>
                <div class="fs-1 text-white-50">
                    <i class="bi bi-pie-chart-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<x-card title="Daftar Riwayat Presensi" icon="bi-clock-history">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Hari, Tanggal</th>
                    <th>Pertemuan</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Status Presensi</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($absensiList as $index => $item)
                    @php
                        $jadwal = $item->jadwalPertemuan;
                    @endphp
                    <tr>
                        <td>{{ $absensiList->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($jadwal?->tanggal)->translatedFormat('l, d M Y') }}</div>
                            <div class="small text-muted" style="font-size: 11px;">
                                {{ substr($jadwal?->jam_mulai, 0, 5) }} - {{ substr($jadwal?->jam_selesai, 0, 5) }}
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">Ke-{{ $jadwal?->pertemuan_ke }}</span>
                        </td>
                        <td>
                            <span class="badge bg-light text-primary border me-1">{{ $jadwal?->pengajaran?->mataPelajaran?->kode }}</span>
                            <span class="fw-semibold">{{ $jadwal?->pengajaran?->mataPelajaran?->nama }}</span>
                        </td>
                        <td>{{ $jadwal?->pengajaran?->guru?->name }}</td>
                        <td>
                            <x-badge-status-absensi :status="$item->status" />
                        </td>
                        <td class="small text-muted">{{ $item->keterangan ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-clock-history fs-2 d-block mb-1"></i>
                            @if ($selectedMapelId)
                                Belum ada riwayat absensi yang tercatat untuk mata pelajaran yang dipilih.
                            @else
                                Belum ada riwayat absensi yang tercatat untuk Anda.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$absensiList" />
</x-card>
@endif
@endsection
