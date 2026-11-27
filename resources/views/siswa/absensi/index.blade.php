@extends('layouts.app')

@section('title', 'Riwayat Absensi Siswa')

@section('page-header')
<x-page-header
    title="Riwayat Kehadiran Siswa"
    subtitle="Rekap catatan presensi Anda pada {{ $selectedMapelId ? 'mata pelajaran terpilih' : 'seluruh mata pelajaran' }} semester aktif{{ $kelas ? ' • Kelas ' . $kelas->jenjang . ' ' . $kelas->tingkat . ' - ' . $kelas->nama : '' }}."
    :breadcrumbs="[['label' => 'Riwayat Absensi', 'url' => '']]"
>
    @if ($tahunAjaranAktif)
        <x-slot:actions>
            <span class="badge bg-primary-lt text-primary py-2 px-3">
                <i class="bi bi-calendar-check me-1"></i> TA {{ $tahunAjaranAktif->nama }} ({{ ucfirst($tahunAjaranAktif->semester) }})
            </span>
        </x-slot:actions>
    @endif
</x-page-header>
@endsection

@section('content')
@if (!$tahunAjaranAktif)
    <div class="card">
        <x-empty-state
            icon="bi-calendar-x"
            title="Tidak Ada Tahun Ajaran Aktif"
            subtitle="Riwayat kehadiran hanya dapat ditampilkan pada periode tahun ajaran aktif."
        />
    </div>
@else
    <x-toolbar :action="route('siswa.absensi.index')">
        <div class="col-md-6 col-lg-5">
            <label class="form-label small text-secondary mb-1">Filter Mata Pelajaran</label>
            <select name="mata_pelajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Mata Pelajaran</option>
                @foreach ($mapelList as $mapel)
                    <option value="{{ $mapel->id }}" {{ $selectedMapelId == $mapel->id ? 'selected' : '' }}>
                        {{ $mapel->kode }} - {{ $mapel->nama }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if ($selectedMapelId)
                <a href="{{ route('siswa.absensi.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </a>
            @endif
        </div>
    </x-toolbar>

    <div class="mhy-summary-strip px-3 py-2 mb-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="text-secondary me-1">Ringkasan Kehadiran:</span>
                <span class="badge bg-success-lt text-success">HADIR {{ $stats['hadir'] }}</span>
                <span class="badge bg-info-lt text-info">IZIN {{ $stats['izin'] }}</span>
                <span class="badge bg-warning-lt text-warning">SAKIT {{ $stats['sakit'] }}</span>
                <span class="badge bg-danger-lt text-danger">ALPA {{ $stats['alpa'] }}</span>
            </div>
            <div>
                <span class="text-secondary">Tingkat Kehadiran:</span>
                <strong class="text-primary ms-1">{{ $stats['persenKehadiran'] }}%</strong>
                <span class="text-secondary">({{ $stats['total'] }} pertemuan)</span>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header py-2">
            <h3 class="card-title mb-0">Daftar Riwayat Presensi</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th style="width: 45px;">No</th>
                        <th>Hari, Tanggal</th>
                        <th>Pertemuan</th>
                        <th class="d-none d-md-table-cell">Mata Pelajaran</th>
                        <th class="d-none d-md-table-cell">Guru Pengampu</th>
                        <th class="d-md-none">Mata Pelajaran &amp; Guru</th>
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
                            <td class="text-secondary small">{{ $absensiList->firstItem() + $index }}</td>
                            <td class="text-nowrap">
                                <div class="fw-semibold text-body">
                                    {{ \Carbon\Carbon::parse($jadwal?->tanggal)->locale('id')->translatedFormat('l, d M Y') }}
                                </div>
                                <div class="small text-secondary">
                                    {{ substr($jadwal?->jam_mulai, 0, 5) }} - {{ substr($jadwal?->jam_selesai, 0, 5) }} WIB
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border text-nowrap">Ke-{{ $jadwal?->pertemuan_ke }}</span>
                            </td>
                            <td class="d-none d-md-table-cell">
                                @if ($jadwal?->pengajaran?->mataPelajaran?->kode)
                                    <span class="badge bg-primary-lt text-primary font-monospace me-1">{{ $jadwal?->pengajaran?->mataPelajaran?->kode }}</span>
                                @endif
                                <span class="fw-medium text-body">{{ $jadwal?->pengajaran?->mataPelajaran?->nama }}</span>
                            </td>
                            <td class="d-none d-md-table-cell text-nowrap text-secondary">
                                {{ $jadwal?->pengajaran?->guru?->name ?? '—' }}
                            </td>
                            <td class="d-md-none">
                                <div class="fw-semibold text-body">{{ $jadwal?->pengajaran?->mataPelajaran?->nama }}</div>
                                <div class="small text-secondary">{{ $jadwal?->pengajaran?->guru?->name ?? '—' }}</div>
                            </td>
                            <td>
                                <x-badge-status-absensi :status="$item->status" />
                            </td>
                            <td class="small text-secondary">
                                {{ $item->keterangan ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty-state
                                    icon="bi-clock-history"
                                    :title="$selectedMapelId ? 'Belum ada riwayat absensi yang tercatat untuk mata pelajaran yang dipilih.' : 'Belum ada riwayat absensi yang tercatat untuk Anda.'"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($absensiList->hasPages())
            <div class="card-footer">
                <x-pagination :paginator="$absensiList" />
            </div>
        @endif
    </div>
@endif
@endsection
