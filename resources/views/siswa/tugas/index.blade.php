@extends('layouts.app')

@section('title', 'Tugas Saya')

@section('content')
<x-breadcrumb :items="[['label' => 'Tugas Saya', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Daftar Penugasan Siswa</h4>
        <p class="text-muted small mb-0">Kerjakan dan kumpulkan tugas sesuai batas waktu dan instruksi dari bapak/ibu guru.</p>
    </div>
    @if ($kelas)
        <div class="badge bg-primary fs-6 py-2 px-3">
            <i class="bi bi-mortarboard me-1"></i> Kelas {{ $kelas->nama_lengkap }}
        </div>
    @endif
</div>

@if (!$kelas)
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
        <div>
            <strong>Anda belum ditempatkan pada kelas aktif!</strong>
        </div>
    </div>
@else
    <!-- Filter Mapel -->
    <x-card class="mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="fw-semibold text-muted small text-uppercase" style="letter-spacing: 0.05em;">
                <i class="bi bi-funnel me-1"></i> Filter Mata Pelajaran
            </div>
            @if ($selectedPengajaranId)
                <a href="{{ route('siswa.tugas.index') }}" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 12px;">
                    <i class="bi bi-x me-1"></i> Tampilkan Semua Mapel
                </a>
            @endif
        </div>
        <hr class="my-2">
        <div class="d-flex flex-wrap gap-2 pt-1">
            <a href="{{ route('siswa.tugas.index') }}" class="btn btn-sm {{ !$selectedPengajaranId ? 'btn-primary' : 'btn-outline-secondary' }}">
                Semua Mapel
            </a>
            @foreach ($pengajaranList as $p)
                <a href="{{ route('siswa.tugas.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm {{ $selectedPengajaranId == $p->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ $p->mataPelajaran->nama }}
                </a>
            @endforeach
        </div>
    </x-card>

    <div class="table-responsive">
        <x-card>
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Judul Tugas</th>
                        <th>Mata Pelajaran & Guru</th>
                        <th>Tipe Pengumpulan</th>
                        <th>Batas Waktu</th>
                        <th>Status Kiriman</th>
                        <th style="width: 130px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tugasList as $t)
                        @php
                            $p = $t->pengumpulan->first();
                            $sudahKumpul = $p && $p->sudahDikumpulkan();
                            $terlambat = $t->isTerlambat();
                        @endphp
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>
                                <div class="fw-semibold">
                                    <a href="{{ route('siswa.tugas.show', $t) }}" class="text-dark text-decoration-none link-primary">
                                        {{ $t->judul }}
                                    </a>
                                </div>
                                @if ($t->file_soal)
                                    <span class="badge bg-light text-muted border mt-1 text-truncate" style="font-size: 10px; max-width: 250px;" title="{{ $t->file_soal_name }}">
                                        <i class="bi bi-paperclip"></i> {{ $t->file_soal_name ?: 'Ada Berkas Soal' }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-primary">{{ $t->pengajaran->mataPelajaran->nama }}</div>
                                <div class="small text-muted">{{ $t->pengajaran->guru->name }}</div>
                            </td>
                            <td>
                                <x-badge-tipe-tugas :tipe="$t->tipe_pengumpulan" />
                            </td>
                            <td>
                                <div class="small fw-semibold {{ $terlambat && !$sudahKumpul ? 'text-danger' : 'text-dark' }}">
                                    {{ $t->batas_pengumpulan->format('d M Y, H:i') }} WIB
                                </div>
                                <div class="small text-muted">
                                    @if ($terlambat)
                                        <span class="text-danger" style="font-size: 11px;">Batas waktu lewat</span>
                                    @else
                                        <span class="text-success" style="font-size: 11px;">Masih dibuka</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($sudahKumpul)
                                    @if ($t->is_nilai_published && $p->nilai !== null)
                                        @php
                                            $val = (float) $p->nilai;
                                            $displayVal = (floor($val) == $val) ? (int)$val : number_format(round($val, 2), 2, '.', '');
                                        @endphp
                                        <span class="badge bg-success fs-6 py-1 px-2 d-inline-flex align-items-center gap-1">
                                            <i class="bi bi-award"></i> Nilai: {{ $displayVal }}
                                        </span>
                                    @else
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle d-inline-flex align-items-center gap-1">
                                            <i class="bi bi-check-circle"></i> Sudah Mengumpulkan
                                        </span>
                                        <div class="text-muted" style="font-size: 10px;">Menunggu penilaian</div>
                                    @endif
                                @else
                                    @if ($terlambat)
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                            Tidak Mengumpulkan
                                        </span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                            Belum Mengumpulkan
                                        </span>
                                    @endif
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('siswa.tugas.show', $t) }}" class="btn btn-sm {{ $sudahKumpul ? 'btn-outline-primary' : 'btn-primary' }}">
                                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka Tugas
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-clipboard-x fs-1 d-block mb-2 text-secondary"></i>
                                Belum ada penugasan untuk kelas Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($tugasList->hasPages())
                <div class="mt-3">
                    {{ $tugasList->links() }}
                </div>
            @endif
        </x-card>
    </div>
@endif
@endsection
