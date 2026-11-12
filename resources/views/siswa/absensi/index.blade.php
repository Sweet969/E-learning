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
        <div class="col-md-6 col-lg-5">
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
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if ($selectedMapelId)
                <a href="{{ route('siswa.absensi.index') }}" class="btn btn-outline-secondary btn-sm px-3" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </a>
            @endif
        </div>
    </form>
</x-card>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3 col-xl-2">
        <div class="card shadow-sm border-0 border-start border-4 border-success h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">HADIR</div>
                <h3 class="fw-bold text-success mb-0 mt-1">{{ $stats['hadir'] }}</h3>
                <div class="text-muted small">Pertemuan</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3 col-xl-2">
        <div class="card shadow-sm border-0 border-start border-4 border-info h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">IZIN</div>
                <h3 class="fw-bold text-info mb-0 mt-1">{{ $stats['izin'] }}</h3>
                <div class="text-muted small">Surat Izin</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3 col-xl-2">
        <div class="card shadow-sm border-0 border-start border-4 border-warning h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">SAKIT</div>
                <h3 class="fw-bold text-warning mb-0 mt-1">{{ $stats['sakit'] }}</h3>
                <div class="text-muted small">Keterangan Dokter</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3 col-xl-2">
        <div class="card shadow-sm border-0 border-start border-4 border-danger h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">ALPA</div>
                <h3 class="fw-bold text-danger mb-0 mt-1">{{ $stats['alpa'] }}</h3>
                <div class="text-muted small">Tanpa Keterangan</div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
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
                    <th style="width: 45px;" class="align-middle">No</th>
                    <th style="min-width: 150px;" class="align-middle">Hari, Tanggal</th>
                    <th style="min-width: 90px;" class="align-middle">Pertemuan</th>
                    <th class="d-none d-md-table-cell align-middle" style="min-width: 160px;">Mata Pelajaran</th>
                    <th class="d-none d-md-table-cell align-middle" style="min-width: 140px;">Guru Pengampu</th>
                    <th class="d-md-none align-middle" style="min-width: 160px;">Mata Pelajaran & Guru</th>
                    <th style="min-width: 110px;" class="align-middle">Status Presensi</th>
                    <th style="min-width: 140px;" class="align-middle">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($absensiList as $index => $item)
                    @php
                        $jadwal = $item->jadwalPertemuan;
                    @endphp
                    <tr>
                        <td class="text-muted small">{{ $absensiList->firstItem() + $index }}</td>
                        <td>
                            <div class="fw-semibold text-dark text-nowrap">
                                <i class="bi bi-calendar3 text-muted me-1"></i>{{ \Carbon\Carbon::parse($jadwal?->tanggal)->translatedFormat('l, d M Y') }}
                            </div>
                            <div class="small text-muted text-nowrap mt-1">
                                <i class="bi bi-clock me-1"></i>{{ substr($jadwal?->jam_mulai, 0, 5) }} - {{ substr($jadwal?->jam_selesai, 0, 5) }}
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border px-2 py-1 text-nowrap">Ke-{{ $jadwal?->pertemuan_ke }}</span>
                        </td>
                        {{-- Desktop: Kolom Mata Pelajaran --}}
                        <td class="d-none d-md-table-cell">
                            <div class="d-flex align-items-center gap-1">
                                @if ($jadwal?->pengajaran?->mataPelajaran?->kode)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace">{{ $jadwal?->pengajaran?->mataPelajaran?->kode }}</span>
                                @endif
                                <span class="fw-semibold text-dark">{{ $jadwal?->pengajaran?->mataPelajaran?->nama }}</span>
                            </div>
                        </td>
                        {{-- Desktop: Kolom Guru Pengampu --}}
                        <td class="d-none d-md-table-cell text-nowrap">
                            <div class="d-flex align-items-center gap-1">
                                <i class="bi bi-person text-muted"></i>
                                <span>{{ $jadwal?->pengajaran?->guru?->name ?? '—' }}</span>
                            </div>
                        </td>
                        {{-- Mobile: Kolom Gabungan Mata Pelajaran & Guru --}}
                        <td class="d-md-none">
                            <div class="d-flex align-items-center gap-1 mb-1">
                                @if ($jadwal?->pengajaran?->mataPelajaran?->kode)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace">{{ $jadwal?->pengajaran?->mataPelajaran?->kode }}</span>
                                @endif
                                <span class="fw-semibold text-dark">{{ $jadwal?->pengajaran?->mataPelajaran?->nama }}</span>
                            </div>
                            <div class="small text-muted d-flex align-items-center gap-1">
                                <i class="bi bi-person text-secondary"></i>
                                <span>{{ $jadwal?->pengajaran?->guru?->name ?? '—' }}</span>
                            </div>
                        </td>
                        <td>
                            <x-badge-status-absensi :status="$item->status" />
                        </td>
                        <td>
                            @if ($item->keterangan)
                                <span class="small text-dark">{{ $item->keterangan }}</span>
                            @else
                                <span class="small text-muted">—</span>
                            @endif
                        </td>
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
