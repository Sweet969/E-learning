@extends('layouts.app')

@section('title', 'Dashboard Guru')

@section('page-header')
<div class="row g-2 align-items-center">
    <div class="col-12 col-md">
        <div class="page-pretitle">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</div>
        <h2 class="page-title">Dashboard Guru</h2>
        <div class="text-secondary small mt-1">
            Selamat datang, <strong>{{ $guru->name }}</strong> (NIP: {{ $guru->nip_nis }}).
        </div>
    </div>
    <div class="col-12 col-md-auto ms-md-auto d-print-none">
        <div class="btn-list">
            <a href="{{ route('guru.absensi.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-card-checklist me-1"></i> Absensi
            </a>
            <a href="{{ route('guru.materi.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-cloud-arrow-up me-1"></i> Unggah Materi
            </a>
            <a href="{{ route('guru.tugas.create') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Buat Tugas
            </a>
        </div>
    </div>
</div>
@endsection

@section('content')
<!-- Strip Ringkasan Mengajar -->
<div class="mhy-summary-strip px-3 py-2 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
        <div class="d-flex flex-wrap align-items-center">
            <div class="mhy-summary-item pe-3 py-1">
                <span class="text-secondary">Kelas Diampu:</span>
                <strong class="text-body ms-1">{{ $stats['total_kelas_diajar'] }}</strong>
            </div>
            <div class="mhy-summary-item px-md-3 pe-3 py-1">
                <span class="text-secondary">Mata Pelajaran:</span>
                <strong class="text-body ms-1">{{ $stats['total_mapel_diajar'] }}</strong>
            </div>
            <div class="mhy-summary-item px-md-3 pe-3 py-1">
                <span class="text-secondary">Materi:</span>
                <strong class="text-body ms-1">{{ $stats['total_materi'] }}</strong>
            </div>
            <div class="mhy-summary-item px-md-3 pe-3 py-1">
                <span class="text-secondary">Tugas:</span>
                <strong class="text-body ms-1">{{ $stats['total_tugas'] }}</strong>
            </div>
            <div class="mhy-summary-item px-md-3 py-1">
                <span class="text-secondary">Kuis:</span>
                <strong class="text-body ms-1">{{ $stats['total_kuis'] }}</strong>
            </div>
        </div>
        <div class="text-secondary">
            @if ($tahunAjaranAktif)
                Semester {{ ucfirst($tahunAjaranAktif->semester) }} &bull; {{ $tahunAjaranAktif->nama }}
            @endif
        </div>
    </div>
</div>

<div class="row row-cards">
    <!-- Jadwal Mengajar & Tugas Menunggu Penilaian -->
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h3 class="card-title mb-0">
                    {{ $jadwalHariIni->isNotEmpty() ? 'Jadwal Mengajar Hari Ini' : 'Jadwal Mengajar Terdekat' }}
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
                    Belum ada jadwal mengajar yang terkonfirmasi.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-hover">
                        <thead>
                            <tr>
                                <th>Mata Pelajaran & Kelas</th>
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
                                        <div class="small text-secondary">{{ $j->pengajaran?->kelas?->nama_lengkap }}</div>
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
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('guru.absensi.isi', $j) }}" class="btn btn-sm btn-primary">Isi Absensi</a>
                                        <a href="{{ route('guru.materi.index', ['pengajaran_id' => $j->pengajaran_id]) }}" class="btn btn-sm btn-outline-secondary">Materi</a>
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
                <h3 class="card-title mb-0">Tugas Menunggu Penilaian</h3>
                <a href="{{ route('guru.tugas.index') }}" class="btn btn-sm btn-outline-primary">Semua Tugas</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($tugasMenungguPenilaian as $t)
                    <a href="{{ route('guru.tugas.penilaian', $t) }}" class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold text-body">{{ $t->judul }}</div>
                            <div class="small text-secondary">
                                {{ $t->pengajaran?->mataPelajaran?->nama }} &bull; {{ $t->pengajaran?->kelas?->nama_lengkap }}
                            </div>
                        </div>
                        <span class="badge bg-warning-lt text-warning">{{ $t->belum_dinilai_count }} belum dinilai</span>
                    </a>
                @empty
                    <div class="list-group-item text-secondary py-3 small">
                        Tidak ada pengumpulan tugas yang menunggu penilaian.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Kelas & Mapel Diampu + Materi & Kuis -->
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h3 class="card-title mb-0">Kelas & Mata Pelajaran Diampu</h3>
                <span class="badge bg-secondary-lt text-secondary">{{ $pengajaran->count() }}</span>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($pengajaran as $p)
                    <div class="list-group-item py-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold">{{ $p->mataPelajaran->nama }}</div>
                                <div class="small text-secondary">
                                    {{ $p->kelas->nama_lengkap }} &bull; {{ $p->jadwal_pertemuan_count ?? 0 }} Pertemuan
                                </div>
                            </div>
                            <div class="btn-list">
                                <a href="{{ route('guru.materi.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm btn-outline-secondary">Materi</a>
                                <a href="{{ route('guru.tugas.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm btn-outline-secondary">Tugas</a>
                                <a href="{{ route('guru.nilai.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm btn-outline-primary">Nilai</a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="list-group-item text-secondary py-3 small">
                        Belum ada penugasan kelas pada semester ini.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h3 class="card-title mb-0">Materi & Kuis Terbaru</h3>
                <div class="btn-list">
                    <a href="{{ route('guru.materi.index') }}" class="btn btn-sm btn-outline-secondary">Materi</a>
                    <a href="{{ route('guru.kuis.index') }}" class="btn btn-sm btn-outline-secondary">Kuis</a>
                </div>
            </div>
            <div class="list-group list-group-flush">
                @foreach ($materiTerbaru as $m)
                    <a href="{{ route('guru.materi.index', ['pengajaran_id' => $m->pengajaran_id]) }}" class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-medium text-body">{{ $m->judul }}</div>
                            <div class="small text-secondary">{{ $m->pengajaran?->mataPelajaran?->nama }} &bull; {{ $m->pengajaran?->kelas?->nama_lengkap }}</div>
                        </div>
                        <span class="badge bg-primary-lt text-primary">Materi</span>
                    </a>
                @endforeach

                @foreach ($kuisAktif as $k)
                    <a href="{{ route('guru.kuis.index', ['pengajaran_id' => $k->pengajaran_id]) }}" class="list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-medium text-body">{{ $k->judul }}</div>
                            <div class="small text-secondary">
                                {{ $k->pengajaran?->mataPelajaran?->nama }} &bull; s/d {{ $k->waktu_selesai->locale('id')->translatedFormat('d M, H:i') }}
                            </div>
                        </div>
                        <span class="badge bg-success-lt text-success">Kuis</span>
                    </a>
                @endforeach

                @if ($materiTerbaru->isEmpty() && $kuisAktif->isEmpty())
                    <div class="list-group-item text-secondary py-3 small">
                        Belum ada materi terbaru atau kuis aktif.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
