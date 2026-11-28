@extends('layouts.app')

@section('title', ($pengajaran->mataPelajaran?->nama ?? 'Ruang Mapel'))

@section('page-header')
<x-page-header
    title="{{ $pengajaran->mataPelajaran?->nama ?? 'Ruang Mapel' }}"
    subtitle="Kelas {{ $pengajaran->kelas?->nama_lengkap ?? '-' }} • {{ $headerSummary['total_siswa'] }} Siswa"
    :breadcrumbs="[
        ['label' => 'Kelas & Mapel Saya', 'url' => route('guru.mapel.index')],
        ['label' => $pengajaran->mataPelajaran?->nama ?? 'Detail Mapel', 'url' => ''],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('guru.mapel.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<div class="guru-mapel">
    {{-- Ringkasan Mapel Guru --}}
    <div class="card mb-3 guru-stat-card" style="border-top: 3px solid {{ $accentColor }};">
        <div class="card-body py-2 px-3">
            <div class="row g-2 align-items-center">
                <div class="col-6 col-md-3">
                    <div class="small text-secondary">Jumlah Siswa</div>
                    <div class="fw-semibold text-body">{{ $headerSummary['total_siswa'] }} Siswa</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="small text-secondary">Pertemuan</div>
                    <div class="fw-semibold text-body">{{ $headerSummary['pertemuan_count'] }} Sesi</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="small text-secondary">Tugas Perlu Dinilai</div>
                    @if ($headerSummary['tugas_perlu_dinilai'] > 0)
                        <div class="fw-semibold text-warning">{{ $headerSummary['tugas_perlu_dinilai'] }} Pengumpulan</div>
                    @else
                        <div class="fw-semibold text-success">Semua dinilai</div>
                    @endif
                </div>
                <div class="col-6 col-md-3">
                    <div class="small text-secondary">Kuis Aktif</div>
                    <div class="fw-semibold text-body">{{ $headerSummary['kuis_aktif'] }} Kuis</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Bagian Materi & Tugas Umum (tertutup default) --}}
    @if ($hasUmum)
        @php
            $countUmum = $umum['materi']->count() + $umum['video']->count() + $umum['tugas']->count() + $umum['kuis']->count();
        @endphp
        <div class="card mb-3">
            <div class="card-header p-0">
                <button
                    type="button"
                    class="btn btn-link w-100 text-start text-decoration-none d-flex justify-content-between align-items-center px-3 py-2 collapsed"
                    data-bs-toggle="collapse"
                    data-bs-target="#umumGuruCollapse"
                    aria-expanded="false"
                    aria-controls="umumGuruCollapse"
                >
                    <div>
                        <span class="fw-semibold text-body">Materi &amp; Tugas Umum</span>
                        <span class="badge bg-secondary-lt text-secondary ms-1">{{ $countUmum }}</span>
                        <div class="text-secondary small">Konten pengajaran yang belum dikaitkan ke pertemuan tertentu.</div>
                    </div>
                    <i class="bi bi-chevron-down guru-accordion-chevron text-secondary"></i>
                </button>
            </div>
            <div id="umumGuruCollapse" class="collapse">
                @include('guru.mapel._konten-list', [
                    'pengajaran' => $pengajaran,
                    'totalSiswa' => $totalSiswa,
                    'materiList' => $umum['materi'],
                    'videoList'  => $umum['video'],
                    'tugasList'  => $umum['tugas'],
                    'kuisList'   => $umum['kuis'],
                ])
            </div>
        </div>
    @endif

    {{-- Daftar Pertemuan --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center py-2">
            <h3 class="card-title mb-0">Daftar Pertemuan</h3>
            <span class="badge bg-primary-lt text-primary">{{ $pertemuanItems->count() }} Pertemuan</span>
        </div>

        @if ($pertemuanItems->isEmpty())
            <x-empty-state
                icon="bi-calendar2-check"
                title="Belum ada pertemuan terkonfirmasi"
                subtitle="Pertemuan untuk kelas ini belum dijadwalkan atau belum dikonfirmasi Administrator."
            />
        @else
            <div class="accordion accordion-flush guru-pertemuan-accordion" id="accordionGuruPertemuan">
                @foreach ($pertemuanItems as $item)
                    @php
                        $p = $item['jadwal'];
                        $isOpen = $item['is_open'];
                        $abs = $item['absensi_summary'];
                        $collapseId = 'guruPertemuanCollapse' . $p->id;
                        $countKonten = $item['materi']->count() + $item['video']->count() + $item['tugas']->count() + $item['kuis']->count();
                        $topikTrim = trim((string) $p->topik);
                        $hasDistinctTopik = $topikTrim !== ''
                            && strcasecmp($topikTrim, 'Pertemuan ' . $p->pertemuan_ke) !== 0
                            && strcasecmp($topikTrim, 'Pertemuan Ke-' . $p->pertemuan_ke) !== 0;
                    @endphp
                    <div class="accordion-item">
                        <div class="accordion-header">
                            <button
                                class="accordion-button {{ $isOpen ? '' : 'collapsed' }} py-2 px-3"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#{{ $collapseId }}"
                                aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                                aria-controls="{{ $collapseId }}"
                            >
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 w-100 pe-2">
                                    <div class="min-w-0">
                                        <div class="guru-pertemuan-title fw-semibold text-body">
                                            Pertemuan {{ $p->pertemuan_ke }}
                                            @if ($hasDistinctTopik)
                                                <span class="fw-normal text-secondary">&mdash; {{ $topikTrim }}</span>
                                            @endif
                                        </div>
                                        <div class="small text-secondary mt-1">
                                            {{ \Carbon\Carbon::parse($p->tanggal)->locale('id')->translatedFormat('l, d M Y') }}
                                            &bull; {{ substr($p->jam_mulai, 0, 5) }} - {{ substr($p->jam_selesai, 0, 5) }} WIB
                                            @if ($countKonten > 0)
                                                &bull; {{ $countKonten }} Konten
                                            @endif
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <x-status-badge :status="$p->status" />
                                        @if ($abs && (int) $abs->total > 0)
                                            <span class="badge bg-success-lt text-success">
                                                Hadir {{ (int) $abs->hadir }}/{{ $totalSiswa }}
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-lt text-secondary">Belum diabsen</span>
                                        @endif
                                    </div>
                                </div>
                                <i class="bi bi-chevron-down guru-accordion-chevron ms-2 text-secondary flex-shrink-0"></i>
                            </button>
                        </div>
                        <div
                            id="{{ $collapseId }}"
                            class="accordion-collapse collapse {{ $isOpen ? 'show' : '' }}"
                            data-bs-parent="#accordionGuruPertemuan"
                        >
                            <div class="accordion-body p-0 bg-light bg-opacity-50">
                                {{-- Baris Ringkasan Absensi & Tautan Isi Absensi --}}
                                <div class="px-3 py-2 border-bottom bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div class="small text-secondary">
                                        <span class="fw-semibold text-body me-1">Absensi:</span>
                                        @if ($abs && (int) $abs->total > 0)
                                            Hadir <strong>{{ (int) $abs->hadir }}</strong>
                                            &bull; Izin/Sakit <strong>{{ (int) $abs->izin_sakit }}</strong>
                                            &bull; Alpha <strong>{{ (int) $abs->alpha }}</strong>
                                        @else
                                            Belum ada catatan absensi pada pertemuan ini.
                                        @endif
                                    </div>
                                    <a href="{{ route('guru.absensi.isi', $p) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-card-checklist me-1"></i> Isi Absensi
                                    </a>
                                </div>

                                @if ($countKonten === 0)
                                    <div class="text-secondary small px-3 py-3">
                                        Belum ada materi, video, tugas, atau kuis pada pertemuan ini.
                                    </div>
                                @else
                                    @include('guru.mapel._konten-list', [
                                        'pengajaran' => $pengajaran,
                                        'totalSiswa' => $totalSiswa,
                                        'materiList' => $item['materi'],
                                        'videoList'  => $item['video'],
                                        'tugasList'  => $item['tugas'],
                                        'kuisList'   => $item['kuis'],
                                    ])
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
