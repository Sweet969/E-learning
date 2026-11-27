@extends('layouts.app')

@section('title', 'Tugas Saya')

@section('page-header')
<x-page-header
    title="Daftar Tugas Sekolah"
    subtitle="Kerjakan dan kumpulkan tugas sebelum batas waktu yang ditentukan oleh guru."
    :breadcrumbs="[['label' => 'Tugas Sekolah', 'url' => '']]"
>
    @if ($kelas)
        <x-slot:actions>
            <span class="badge bg-primary-lt text-primary py-2 px-3">
                <i class="bi bi-mortarboard me-1"></i> Kelas {{ $kelas->nama_lengkap }}
            </span>
        </x-slot:actions>
    @endif
</x-page-header>
@endsection

@section('content')
@if (!$kelas)
    <div class="alert alert-warning">
        <div class="d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-4"></i>
            <div><strong>Anda belum ditempatkan pada kelas aktif.</strong></div>
        </div>
    </div>
@else
    <div class="card mb-3">
        <div class="card-body py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="small fw-semibold text-secondary me-1">Mata Pelajaran:</span>
                    <a href="{{ route('siswa.tugas.index') }}" class="btn btn-sm {{ !$selectedPengajaranId ? 'btn-primary' : 'btn-outline-secondary' }}">
                        Semua Mapel
                    </a>
                    @foreach ($pengajaranList as $p)
                        <a href="{{ route('siswa.tugas.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm {{ $selectedPengajaranId == $p->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                            {{ $p->mataPelajaran->nama }}
                        </a>
                    @endforeach
                </div>
                @if ($selectedPengajaranId)
                    <a href="{{ route('siswa.tugas.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Judul Tugas</th>
                        <th>Mata Pelajaran &amp; Guru</th>
                        <th>Tipe Pengumpulan</th>
                        <th>Batas Waktu</th>
                        <th>Status Kiriman</th>
                        <th class="text-end" style="width: 130px;">Aksi</th>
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
                            <td class="text-secondary">{{ $loop->iteration }}</td>
                            <td>
                                <a href="{{ route('siswa.tugas.show', $t) }}" class="fw-semibold text-body text-decoration-none">
                                    {{ $t->judul }}
                                </a>
                                @if ($t->file_soal)
                                    <div class="small text-secondary text-truncate mt-1" style="max-width: 240px;" title="{{ $t->file_soal_name }}">
                                        <i class="bi bi-paperclip text-primary"></i> {{ $t->file_soal_name ?: 'Berkas Soal' }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-primary">{{ $t->pengajaran->mataPelajaran->nama }}</div>
                                <div class="small text-secondary">{{ $t->pengajaran->guru->name }}</div>
                            </td>
                            <td>
                                <x-badge-tipe-tugas :tipe="$t->tipe_pengumpulan" />
                            </td>
                            <td class="text-nowrap">
                                <div class="small fw-semibold {{ $terlambat && !$sudahKumpul ? 'text-danger' : 'text-body' }}">
                                    {{ $t->batas_pengumpulan->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                                </div>
                                <span class="small {{ $terlambat ? 'text-danger' : 'text-success' }}">
                                    {{ $terlambat ? 'Batas waktu lewat' : 'Masih dibuka' }}
                                </span>
                            </td>
                            <td>
                                @if ($sudahKumpul)
                                    @if ($t->is_nilai_published && $p->nilai !== null)
                                        @php
                                            $val = (float) $p->nilai;
                                            $displayVal = (floor($val) == $val) ? (int)$val : number_format(round($val, 2), 2, '.', '');
                                        @endphp
                                        <span class="badge bg-success text-white">Nilai: {{ $displayVal }}</span>
                                    @else
                                        <x-status-badge status="terkumpul" />
                                        <div class="text-secondary small">Menunggu penilaian</div>
                                    @endif
                                @else
                                    @if ($terlambat)
                                        <span class="badge bg-danger-lt text-danger">Tidak Mengumpulkan</span>
                                    @else
                                        <x-status-badge status="belum_kumpul" />
                                    @endif
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('siswa.tugas.show', $t) }}" class="btn btn-sm {{ $sudahKumpul ? 'btn-outline-primary' : 'btn-primary' }}">
                                    Buka Tugas
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty-state icon="bi-clipboard-x" title="Belum ada penugasan untuk kelas Anda." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tugasList->hasPages())
            <div class="card-footer">
                <x-pagination :paginator="$tugasList" />
            </div>
        @endif
    </div>
@endif
@endsection
