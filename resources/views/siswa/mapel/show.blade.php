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
    {{-- Bagian Materi & Tugas Umum (konten lama / jadwal_pertemuan_id NULL) --}}
    @if ($hasUmum)
        <div class="card mb-3" style="border-top: 3px solid {{ $accentColor }};">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <div>
                    <h3 class="card-title mb-0">Materi &amp; Tugas Umum</h3>
                    <div class="text-secondary small">Materi, video, tugas, dan kuis pengajaran yang berlaku umum.</div>
                </div>
            </div>
            <div class="list-group list-group-flush">
                @foreach ($umum['materi'] as $m)
                    <div class="list-group-item siswa-list-item py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="badge bg-primary-lt text-primary me-1">Materi</span>
                            <span class="fw-semibold text-body">{{ $m->judul }}</span>
                            @if ($m->deskripsi)
                                <div class="small text-secondary">{{ \Illuminate\Support\Str::limit($m->deskripsi, 100) }}</div>
                            @endif
                        </div>
                        @if ($m->file_path)
                            <a href="{{ route('siswa.materi.download', $m) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-download me-1"></i> Unduh
                            </a>
                        @endif
                    </div>
                @endforeach

                @foreach ($umum['video'] as $v)
                    <div class="list-group-item siswa-list-item py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="badge bg-info-lt text-info me-1">Video</span>
                            <span class="fw-semibold text-body">{{ $v->judul }}</span>
                        </div>
                        <a href="{{ route('siswa.video.index', ['pengajaran_id' => $pengajaran->id]) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-play-circle me-1"></i> Tonton
                        </a>
                    </div>
                @endforeach

                @foreach ($umum['tugas'] as $t)
                    @php
                        $submission = $t->pengumpulan->first();
                        $submitted = $submission && $submission->submitted_at !== null;
                    @endphp
                    <div class="list-group-item siswa-list-item py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="badge bg-warning-lt text-warning me-1">Tugas</span>
                            <span class="fw-semibold text-body">{{ $t->judul }}</span>
                            <div class="small text-secondary">
                                Tenggat: {{ $t->batas_pengumpulan->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                                &bull;
                                @if ($submitted)
                                    <span class="text-success fw-medium">Sudah dikumpulkan</span>
                                @elseif ($t->isTerlambat())
                                    <span class="text-danger fw-medium">Terlambat</span>
                                @else
                                    <span class="text-warning fw-medium">Belum dikumpulkan</span>
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('siswa.tugas.show', $t) }}" class="btn btn-sm btn-outline-primary">
                            Buka Tugas
                        </a>
                    </div>
                @endforeach

                @foreach ($umum['kuis'] as $k)
                    <div class="list-group-item siswa-list-item py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="badge bg-success-lt text-success me-1">Kuis</span>
                            <span class="fw-semibold text-body">{{ $k->judul }}</span>
                            <div class="small text-secondary">
                                {{ $k->soal_count }} Soal &bull; {{ $k->durasi_menit }} Menit
                            </div>
                        </div>
                        <a href="{{ route('siswa.kuis.index', ['pengajaran_id' => $pengajaran->id]) }}" class="btn btn-sm btn-outline-primary">
                            Lihat Kuis
                        </a>
                    </div>
                @endforeach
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
            <div class="accordion accordion-flush" id="accordionPertemuan">
                @foreach ($pertemuanItems as $item)
                    @php
                        $p = $item['jadwal'];
                        $isOpen = $item['is_open'];
                        $abs = $item['absensi'];
                        $collapseId = 'pertemuanCollapse' . $p->id;
                        $countKonten = $item['materi']->count() + $item['video']->count() + $item['tugas']->count() + $item['kuis']->count();
                    @endphp
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button
                                class="accordion-button {{ $isOpen ? '' : 'collapsed' }} py-3"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#{{ $collapseId }}"
                                aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                                aria-controls="{{ $collapseId }}"
                            >
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 w-100 pe-2">
                                    <div>
                                        <div class="fw-bold text-body">
                                            Pertemuan Ke-{{ $p->pertemuan_ke }}: {{ $p->topik ?: 'Pembelajaran Kelas' }}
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
                                        @else
                                            <span class="badge bg-secondary-lt text-secondary">Belum Diabsen</span>
                                        @endif
                                    </div>
                                </div>
                            </button>
                        </h2>
                        <div
                            id="{{ $collapseId }}"
                            class="accordion-collapse collapse {{ $isOpen ? 'show' : '' }}"
                            data-bs-parent="#accordionPertemuan"
                        >
                            <div class="accordion-body bg-light bg-opacity-50">
                                @if ($countKonten === 0)
                                    <div class="text-secondary small py-1">
                                        Belum ada materi, video, tugas, atau kuis pada pertemuan ini.
                                    </div>
                                @else
                                    <div class="list-group">
                                        @foreach ($item['materi'] as $m)
                                            <div class="list-group-item siswa-list-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                <div>
                                                    <span class="badge bg-primary-lt text-primary me-1">Materi</span>
                                                    <span class="fw-semibold text-body">{{ $m->judul }}</span>
                                                    @if ($m->deskripsi)
                                                        <div class="small text-secondary">{{ \Illuminate\Support\Str::limit($m->deskripsi, 100) }}</div>
                                                    @endif
                                                </div>
                                                @if ($m->file_path)
                                                    <a href="{{ route('siswa.materi.download', $m) }}" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-download me-1"></i> Unduh
                                                    </a>
                                                @endif
                                            </div>
                                        @endforeach

                                        @foreach ($item['video'] as $v)
                                            <div class="list-group-item siswa-list-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                <div>
                                                    <span class="badge bg-info-lt text-info me-1">Video</span>
                                                    <span class="fw-semibold text-body">{{ $v->judul }}</span>
                                                </div>
                                                <a href="{{ route('siswa.video.index', ['pengajaran_id' => $pengajaran->id]) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-play-circle me-1"></i> Tonton Video
                                                </a>
                                            </div>
                                        @endforeach

                                        @foreach ($item['tugas'] as $t)
                                            @php
                                                $submission = $t->pengumpulan->first();
                                                $submitted = $submission && $submission->submitted_at !== null;
                                            @endphp
                                            <div class="list-group-item siswa-list-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                <div>
                                                    <span class="badge bg-warning-lt text-warning me-1">Tugas</span>
                                                    <span class="fw-semibold text-body">{{ $t->judul }}</span>
                                                    <div class="small text-secondary">
                                                        Tenggat: {{ $t->batas_pengumpulan->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                                                        &bull;
                                                        @if ($submitted)
                                                            <span class="text-success fw-medium">Sudah dikumpulkan</span>
                                                        @elseif ($t->isTerlambat())
                                                            <span class="text-danger fw-medium">Terlambat</span>
                                                        @else
                                                            <span class="text-warning fw-medium">Belum dikumpulkan</span>
                                                        @endif
                                                    </div>
                                                </div>
                                                <a href="{{ route('siswa.tugas.show', $t) }}" class="btn btn-sm btn-outline-primary">
                                                    Buka Tugas
                                                </a>
                                            </div>
                                        @endforeach

                                        @foreach ($item['kuis'] as $k)
                                            @php
                                                $hasil = $k->hasilKuis->first();
                                            @endphp
                                            <div class="list-group-item siswa-list-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                                <div>
                                                    <span class="badge bg-success-lt text-success me-1">Kuis</span>
                                                    <span class="fw-semibold text-body">{{ $k->judul }}</span>
                                                    <div class="small text-secondary">
                                                        {{ $k->soal_count }} Soal &bull; {{ $k->durasi_menit }} Menit
                                                        @if ($hasil && $hasil->selesai_at && $k->is_nilai_published && $hasil->nilai !== null)
                                                            &bull; Nilai: <strong class="text-success">{{ $hasil->nilai }}</strong>
                                                        @endif
                                                    </div>
                                                </div>
                                                <a href="{{ route('siswa.kuis.index', ['pengajaran_id' => $pengajaran->id]) }}" class="btn btn-sm btn-outline-primary">
                                                    Buka Kuis
                                                </a>
                                            </div>
                                        @endforeach
                                    </div>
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
