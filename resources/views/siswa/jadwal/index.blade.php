@extends('layouts.app')

@section('title', 'Jadwal Pelajaran Siswa')

@section('page-header')
<x-page-header
    title="Jadwal Pelajaran Siswa"
    subtitle="Jadwal kegiatan belajar mengajar resmi kelas aktif Anda."
    :breadcrumbs="[['label' => 'Jadwal Pelajaran', 'url' => '']]"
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
<div class="mhy-summary-strip px-3 py-2 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
        <div class="d-flex flex-wrap align-items-center">
            <div class="mhy-summary-item pe-3 py-1">
                <span class="text-secondary">Kelas Aktif:</span>
                <strong class="text-body ms-1">{{ $kelas ? $kelas->jenjang . ' ' . $kelas->tingkat . ' - ' . $kelas->nama : 'Belum Ada' }}</strong>
            </div>
            <div class="mhy-summary-item px-md-3 pe-3 py-1">
                <span class="text-secondary">Wali Kelas:</span>
                <strong class="text-body ms-1">{{ $kelas?->waliKelas?->name ?? 'Belum Ditentukan' }}</strong>
            </div>
            <div class="mhy-summary-item px-md-3 pe-3 py-1">
                <span class="text-secondary">Mata Pelajaran:</span>
                <strong class="text-body ms-1">{{ $totalMapel }} Mapel</strong>
            </div>
            <div class="mhy-summary-item px-md-3 py-1">
                <span class="text-secondary">Sesi Mingguan:</span>
                <strong class="text-primary ms-1">{{ $jadwalMingguan->count() }} Sesi</strong>
            </div>
        </div>
    </div>
</div>

@if (!$tahunAjaranAktif)
    <div class="card">
        <x-empty-state
            icon="bi-calendar-x"
            title="Tidak Ada Tahun Ajaran Aktif"
            subtitle="Saat ini belum ada tahun ajaran yang diaktifkan oleh Administrator sekolah."
        />
    </div>
@elseif (!$kelas)
    <div class="card">
        <x-empty-state
            icon="bi-person-x"
            title="Anda Belum Terdaftar di Kelas Aktif"
            subtitle="Silakan hubungi Administrator atau Wali Kelas untuk penempatan rombel Anda."
        />
    </div>
@elseif ($jadwalMingguan->isEmpty() && $pertemuanMendatang->isEmpty())
    <div class="card">
        <x-empty-state
            icon="bi-calendar-x"
            title="Belum Ada Jadwal Pelajaran"
            subtitle="Jadwal pelajaran untuk kelas {{ $kelas->jenjang }} {{ $kelas->tingkat }} - {{ $kelas->nama }} belum diterbitkan."
        />
    </div>
@else
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center py-2">
            <div>
                <h3 class="card-title mb-0">Jadwal Pelajaran Mingguan</h3>
                <div class="text-secondary small">Kelas {{ $kelas->jenjang }} {{ $kelas->tingkat }} - {{ $kelas->nama }}</div>
            </div>
            <span class="badge bg-primary-lt text-primary">{{ $jadwalMingguan->count() }} Sesi Mingguan</span>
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
                        <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                            <span class="fw-bold text-body">{{ $labelHari }}</span>
                            <span class="badge bg-secondary-lt text-secondary">{{ $jadwalHariIni->count() }} Mapel</span>
                        </div>

                        @if ($jadwalHariIni->isEmpty())
                            <div class="text-secondary small py-2">Tidak ada kegiatan KBM</div>
                        @else
                            <div class="d-flex flex-column gap-2">
                                @foreach ($jadwalHariIni as $j)
                                    <div class="p-2 rounded border bg-light">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <span class="fw-semibold text-body small">{{ $j->pengajaran->mataPelajaran->nama ?? '-' }}</span>
                                            <span class="badge bg-white text-dark border text-nowrap">
                                                {{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}
                                            </span>
                                        </div>
                                        <div class="small text-secondary">{{ $j->pengajaran->guru->name ?? 'Guru Pengampu' }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header py-2">
            <h3 class="card-title mb-0">Daftar Lengkap Jadwal Pelajaran</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Hari</th>
                        <th>Waktu</th>
                        <th>Mata Pelajaran</th>
                        <th>Guru Pengampu</th>
                        <th>Kelas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jadwalMingguan as $index => $item)
                        <tr>
                            <td class="text-secondary">{{ $index + 1 }}</td>
                            <td>
                                <span class="badge bg-primary-lt text-primary text-capitalize">{{ $item->hari }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">
                                    {{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }}
                                </span>
                            </td>
                            <td class="fw-semibold text-body">{{ $item->pengajaran->mataPelajaran->nama ?? '-' }}</td>
                            <td class="text-secondary">{{ $item->pengajaran->guru->name ?? '-' }}</td>
                            <td><span class="badge bg-secondary-lt text-secondary">{{ $item->pengajaran->kelas->nama_lengkap ?? '-' }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state icon="bi-calendar" title="Belum ada daftar jadwal mingguan." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($pertemuanMendatang->isNotEmpty())
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h3 class="card-title mb-0">Agenda Pertemuan &amp; Sesi Mendatang</h3>
                <span class="badge bg-secondary-lt text-secondary">10 Pertemuan Terdekat</span>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table table-hover">
                    <thead>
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
                                <td class="text-secondary">{{ $pIndex + 1 }}</td>
                                <td><span class="badge bg-primary-lt text-primary">Ke-{{ $pertemuan->pertemuan_ke }}</span></td>
                                <td class="fw-medium text-body text-nowrap">
                                    {{ \Carbon\Carbon::parse($pertemuan->tanggal)->locale('id')->translatedFormat('l, d M Y') }}
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace">
                                        {{ substr($pertemuan->jam_mulai, 0, 5) }} - {{ substr($pertemuan->jam_selesai, 0, 5) }}
                                    </span>
                                </td>
                                <td>{{ $pertemuan->pengajaran->mataPelajaran->nama ?? '-' }}</td>
                                <td class="text-secondary">{{ $pertemuan->pengajaran->guru->name ?? '-' }}</td>
                                <td class="text-secondary small">{{ $pertemuan->topik ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif
@endsection
