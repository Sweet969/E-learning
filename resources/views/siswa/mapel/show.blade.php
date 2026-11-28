@extends('layouts.app')

@section('title', ($pengajaran->mataPelajaran?->nama ?? 'Ruang Mapel'))

@section('page-header')
<x-page-header
    title="{{ $pengajaran->mataPelajaran?->nama ?? 'Ruang Mapel' }}"
    subtitle="{{ $pengajaran->guru?->name ?? 'Guru Pengampu' }} • Kelas {{ $kelas->jenjang }} {{ $kelas->tingkat }} - {{ $kelas->nama }}"
    :breadcrumbs="[
        ['label' => 'Mapel Saya', 'url' => route('siswa.mapel.index')],
        ['label' => $pengajaran->mataPelajaran?->nama ?? 'Detail Mapel', 'url' => ''],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('siswa.mapel.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<div class="siswa-dashboard">
    {{-- Ringkasan Mapel --}}
    <div class="card mb-3 siswa-stat-card" style="border-top: 3px solid {{ $accentColor }};">
        <div class="card-body py-2 px-3">
            <div class="row g-2 align-items-center">
                <div class="col-6 col-md-4">
                    <div class="small text-secondary">Pertemuan</div>
                    <div class="fw-semibold text-body">{{ $headerSummary['pertemuan_count'] }} Sesi</div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="small text-secondary">Tugas Menunggu</div>
                    @if ($headerSummary['tugas_menunggu'] > 0)
                        <div class="fw-semibold text-warning">{{ $headerSummary['tugas_menunggu'] }} Tugas</div>
                    @else
                        <div class="fw-semibold text-success">Semua selesai</div>
                    @endif
                </div>
                <div class="col-12 col-md-4">
                    <div class="small text-secondary">Rata-rata Nilai Tugas</div>
                    @if ($headerSummary['rata_nilai_tugas'] !== null)
                        <div class="fw-semibold text-success">
                            {{ rtrim(rtrim(number_format((float) $headerSummary['rata_nilai_tugas'], 1, '.', ''), '0'), '.') }}
                            <span class="small fw-normal text-secondary">({{ $headerSummary['nilai_count'] }} dinilai)</span>
                        </div>
                    @else
                        <div class="small text-secondary">Belum ada nilai dipublikasikan</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Bagian Materi & Tugas Umum (konten lama / jadwal_pertemuan_id NULL, tertutup default) --}}
    @if ($hasUmum)
        @php
            $countUmum = $umum['materi']->count() + $umum['video']->count() + $umum['tugas']->count() + $umum['kuis']->count();
        @endphp
        <div class="card mb-3">
            <div class="card-header p-0">
                <button
                    type="button"
                    class="btn btn-link w-100 text-start text-decoration-none d-flex justify-content-between align-items-center px-3 py-2 siswa-collapse-toggle collapsed"
                    data-bs-toggle="collapse"
                    data-bs-target="#umumCollapse"
                    aria-expanded="false"
                    aria-controls="umumCollapse"
                >
                    <div>
                        <span class="fw-semibold text-body">Materi &amp; Tugas Umum</span>
                        <span class="badge bg-secondary-lt text-secondary ms-1">{{ $countUmum }}</span>
                        <div class="text-secondary small">Materi, video, tugas, dan kuis yang berlaku umum.</div>
                    </div>
                    <i class="bi bi-chevron-down siswa-accordion-chevron text-secondary"></i>
                </button>
            </div>
            <div id="umumCollapse" class="collapse">
                @include('siswa.mapel._konten-list', [
                    'scopeId' => 'umum',
                    'pengajaran' => $pengajaran,
                    'materiList' => $umum['materi'],
                    'videoList' => $umum['video'],
                    'tugasList' => $umum['tugas'],
                    'kuisList' => $umum['kuis'],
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
                subtitle="Pertemuan untuk mata pelajaran ini belum dijadwalkan atau belum dikonfirmasi Administrator."
            />
        @else
            <div class="accordion accordion-flush siswa-pertemuan-accordion" id="accordionPertemuan">
                @foreach ($pertemuanItems as $item)
                    @php
                        $p = $item['jadwal'];
                        $isOpen = $item['is_open'];
                        $abs = $item['absensi'];
                        $collapseId = 'pertemuanCollapse' . $p->id;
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
                                        <div class="siswa-pertemuan-title fw-semibold text-body">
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
                                        @if ($abs)
                                            <x-badge-status-absensi :status="$abs->status" />
                                        @elseif ($p->status === 'selesai')
                                            <span class="badge bg-secondary-lt text-secondary">Belum tercatat</span>
                                        @else
                                            <span class="badge bg-secondary-lt text-secondary">Belum Diabsen</span>
                                        @endif
                                    </div>
                                </div>
                                <i class="bi bi-chevron-down siswa-accordion-chevron ms-2 text-secondary flex-shrink-0"></i>
                            </button>
                        </div>
                        <div
                            id="{{ $collapseId }}"
                            class="accordion-collapse collapse {{ $isOpen ? 'show' : '' }}"
                            data-bs-parent="#accordionPertemuan"
                        >
                            <div class="accordion-body p-0 bg-light bg-opacity-50">
                                @if ($countKonten === 0)
                                    <div class="text-secondary small px-3 py-3">
                                        Belum ada materi, video, tugas, atau kuis pada pertemuan ini.
                                    </div>
                                @else
                                    @include('siswa.mapel._konten-list', [
                                        'scopeId' => 'p-' . $p->id,
                                        'pengajaran' => $pengajaran,
                                        'materiList' => $item['materi'],
                                        'videoList' => $item['video'],
                                        'tugasList' => $item['tugas'],
                                        'kuisList' => $item['kuis'],
                                    ])
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Modal Pemutar Video Tunggal (memuat video hanya saat diklik dan menghentikan saat ditutup) --}}
    <div class="modal fade" id="modalPutarVideoMapel" tabindex="-1" aria-labelledby="modalPutarVideoMapelTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold" id="modalPutarVideoMapelTitle">Video Pembelajaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="mapelVideoPlayerContainer" class="ratio ratio-16x9 bg-dark rounded overflow-hidden"></div>
                    <p id="mapelVideoDesc" class="small text-secondary mt-3 mb-0 d-none" style="white-space: pre-line;"></p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalPutarVideoMapel');
    if (!modalEl) return;

    const titleEl = document.getElementById('modalPutarVideoMapelTitle');
    const containerEl = document.getElementById('mapelVideoPlayerContainer');
    const descEl = document.getElementById('mapelVideoDesc');

    modalEl.addEventListener('show.bs.modal', function (event) {
        const trigger = event.relatedTarget;
        if (!trigger) return;

        const title = trigger.getAttribute('data-video-title') || 'Video Pembelajaran';
        const sourceType = trigger.getAttribute('data-video-source') || 'link';
        const src = trigger.getAttribute('data-video-src') || '';
        const desc = trigger.getAttribute('data-video-desc') || '';

        titleEl.textContent = title;
        containerEl.innerHTML = '';

        if (!src) {
            containerEl.className = 'ratio ratio-16x9 bg-light border rounded d-flex align-items-center justify-content-center text-center p-3';
            containerEl.innerHTML = '<div class="text-secondary small"><i class="bi bi-shield-exclamation fs-3 d-block mb-1 text-warning"></i>Sumber video tidak valid atau belum tersedia.</div>';
        } else if (sourceType === 'file') {
            containerEl.className = 'ratio ratio-16x9 bg-dark rounded overflow-hidden';
            const video = document.createElement('video');
            video.controls = true;
            video.preload = 'metadata';
            video.className = 'w-100 h-100';
            video.setAttribute('controlsList', 'nodownload');
            const source = document.createElement('source');
            source.src = src;
            source.type = 'video/mp4';
            video.appendChild(source);
            containerEl.appendChild(video);
        } else {
            containerEl.className = 'ratio ratio-16x9 bg-dark rounded overflow-hidden';
            const iframe = document.createElement('iframe');
            iframe.src = src;
            iframe.title = title;
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
            iframe.allowFullscreen = true;
            containerEl.appendChild(iframe);
        }

        if (desc.trim() !== '') {
            descEl.textContent = desc;
            descEl.classList.remove('d-none');
        } else {
            descEl.textContent = '';
            descEl.classList.add('d-none');
        }
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        const video = containerEl.querySelector('video');
        if (video) {
            video.pause();
        }
        containerEl.innerHTML = '';
        descEl.textContent = '';
        descEl.classList.add('d-none');
    });
});
</script>
@endpush
