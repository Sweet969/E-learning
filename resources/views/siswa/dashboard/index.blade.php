@extends('layouts.app')

@section('title', 'Dashboard Siswa')

@section('page-header')
<div class="row g-2 align-items-center">
    <div class="col-12 col-md">
        <div class="page-pretitle">
            {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }} &bull;
            {{ $kelas ? 'Kelas ' . $kelas->jenjang . ' ' . $kelas->tingkat . ' - ' . $kelas->nama : 'Belum Ada Kelas' }}
        </div>
        <h2 class="page-title">Dashboard Siswa</h2>
        <div class="text-secondary small mt-1">
            Selamat datang, <strong>{{ $siswa->name }}</strong> (NIS: {{ $siswa->nip_nis }}).
            @if ($kelas && $kelas->waliKelas)
                Wali Kelas: <strong>{{ $kelas->waliKelas->name }}</strong>
            @endif
        </div>
    </div>
    <div class="col-12 col-md-auto ms-md-auto d-print-none">
        <div class="btn-list">
            <a href="{{ route('siswa.materi.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-journal-text me-1"></i> Materi
            </a>
            <a href="{{ route('siswa.tugas.index') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-clipboard2-check me-1"></i> Tugas
            </a>
        </div>
    </div>
</div>
@endsection

@section('content')
<!-- Strip Kehadiran Ringkas -->
<div class="mhy-summary-strip px-3 py-2 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="text-secondary me-1">Kehadiran Semester Ini:</span>
            <span class="badge bg-success-lt text-success">HADIR {{ $absensiStats['hadir'] }}</span>
            <span class="badge bg-info-lt text-info">IZIN {{ $absensiStats['izin'] }}</span>
            <span class="badge bg-warning-lt text-warning">SAKIT {{ $absensiStats['sakit'] }}</span>
            <span class="badge bg-danger-lt text-danger">ALPA {{ $absensiStats['alpa'] }}</span>
        </div>
        <a href="{{ route('siswa.absensi.index') }}" class="text-primary text-decoration-none fw-medium">
            Lihat Riwayat <i class="bi bi-chevron-right small"></i>
        </a>
    </div>
</div>

<div class="row row-cards">
    <!-- Jadwal Pelajaran + Materi & Nilai Terbaru -->
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h3 class="card-title mb-0">
                    {{ $jadwalHariIni->isNotEmpty() ? 'Jadwal Pelajaran Hari Ini' : 'Jadwal Pertemuan Kelas' }}
                </h3>
                @php
                    $jadwalItems = isset($jadwalList) && $jadwalList->isNotEmpty() ? $jadwalList : $jadwalHariIni;
                @endphp
                @if ($jadwalItems->isNotEmpty())
                    <span class="badge bg-primary-lt text-primary">{{ $jadwalItems->count() }} Pertemuan</span>
                @endif
            </div>
            @if ($jadwalItems->isEmpty())
                <div class="card-body py-3 text-secondary small">
                    <i class="bi bi-calendar2-check me-2"></i>
                    Belum ada jadwal pertemuan untuk kelas Anda saat ini.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-hover">
                        <thead>
                            <tr>
                                <th>Mata Pelajaran</th>
                                <th>Waktu</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($jadwalItems as $j)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $j->pengajaran?->mataPelajaran?->nama }}</div>
                                        <div class="small text-secondary">{{ $j->pengajaran?->guru?->name }}</div>
                                    </td>
                                    <td>
                                        <div class="small fw-medium">{{ \Carbon\Carbon::parse($j->tanggal)->locale('id')->translatedFormat('d M Y') }}</div>
                                        <div class="small text-secondary">{{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }} WIB</div>
                                    </td>
                                    <td>
                                        @if ($j->status === 'selesai')
                                            <span class="badge bg-success">Selesai</span>
                                        @elseif ($j->status === 'berlangsung')
                                            <span class="badge bg-warning-subtle text-warning">Berlangsung</span>
                                        @else
                                            <span class="badge bg-secondary">Akan Datang</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('siswa.materi.index', ['pengajaran_id' => $j->pengajaran_id]) }}" class="btn btn-sm btn-outline-primary">
                                            Buka Materi
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h3 class="card-title mb-0">Materi & Nilai Terbaru</h3>
                <div class="btn-list">
                    <a href="{{ route('siswa.materi.index') }}" class="btn btn-sm btn-outline-secondary">Materi</a>
                    <a href="{{ route('siswa.nilai.index') }}" class="btn btn-sm btn-outline-primary">Semua Nilai</a>
                </div>
            </div>
            <div class="list-group list-group-flush">
                @foreach ($materiTerbaru as $m)
                    <a href="{{ route('siswa.materi.index', ['pengajaran_id' => $m->pengajaran_id]) }}" class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-medium text-body">{{ $m->judul }}</div>
                            <div class="small text-secondary">{{ $m->pengajaran?->mataPelajaran?->nama }}</div>
                        </div>
                        <span class="badge bg-primary-lt text-primary">Materi</span>
                    </a>
                @endforeach

                @foreach ($nilaiTerbaru as $n)
                    <a href="{{ route('siswa.nilai.index') }}" class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-medium text-body">{{ $n['judul'] }}</div>
                            <div class="small text-secondary">{{ $n['jenis'] }} &bull; {{ $n['mapel'] }}</div>
                        </div>
                        <span class="badge bg-success-lt text-success fw-semibold">Nilai: {{ rtrim(rtrim(number_format((float) $n['nilai'], 2, '.', ''), '0'), '.') }}</span>
                    </a>
                @endforeach

                @if ($materiTerbaru->isEmpty() && $nilaiTerbaru->isEmpty())
                    <div class="list-group-item text-secondary py-3 small">
                        Belum ada materi terbaru atau nilai yang dipublikasikan.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Tugas Belum Dikumpulkan & Kuis Tersedia -->
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h3 class="card-title mb-0">Tugas Belum Dikumpulkan</h3>
                <a href="{{ route('siswa.tugas.index') }}" class="btn btn-sm btn-outline-primary">Semua Tugas</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($tugasBelumDikumpulkan as $t)
                    <a href="{{ route('siswa.tugas.show', $t) }}" class="list-group-item list-group-item-action py-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold text-body">{{ $t->judul }}</div>
                                <div class="small text-secondary">{{ $t->pengajaran?->mataPelajaran?->nama }}</div>
                            </div>
                            <span class="badge bg-warning-lt text-warning">
                                {{ $t->batas_pengumpulan->locale('id')->translatedFormat('d M, H:i') }}
                            </span>
                        </div>
                    </a>
                @empty
                    <div class="list-group-item text-secondary py-3 small">
                        Tidak ada tugas aktif yang belum dikumpulkan.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h3 class="card-title mb-0">Kuis yang Tersedia</h3>
                <a href="{{ route('siswa.kuis.index') }}" class="btn btn-sm btn-outline-primary">Lihat Kuis</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($kuisAktif as $k)
                    <div class="list-group-item py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ $k->judul }}</div>
                            <div class="small text-secondary">{{ $k->pengajaran?->mataPelajaran?->nama }}</div>
                        </div>
                        <a href="{{ route('siswa.kuis.index') }}" class="btn btn-sm btn-primary">Kerjakan</a>
                    </div>
                @empty
                    <div class="list-group-item text-secondary py-3 small">
                        Tidak ada kuis aktif saat ini.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
