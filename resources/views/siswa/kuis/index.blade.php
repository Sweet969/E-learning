@extends('layouts.app')

@section('title', 'Kuis Online')

@section('content')
<x-breadcrumb :items="[['label' => 'Kuis Online', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Daftar Kuis Online</h4>
        <p class="text-muted small mb-0">Ikuti evaluasi kuis online sesuai jadwal dan batas waktu pengerjaan yang ditentukan.</p>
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
                <a href="{{ route('siswa.kuis.index') }}" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 12px;">
                    <i class="bi bi-x me-1"></i> Tampilkan Semua Mapel
                </a>
            @endif
        </div>
        <hr class="my-2">
        <div class="d-flex flex-wrap gap-2 pt-1">
            <a href="{{ route('siswa.kuis.index') }}" class="btn btn-sm {{ !$selectedPengajaranId ? 'btn-primary' : 'btn-outline-secondary' }}">
                Semua Mapel
            </a>
            @foreach ($pengajaranList as $p)
                <a href="{{ route('siswa.kuis.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm {{ $selectedPengajaranId == $p->id ? 'btn-primary' : 'btn-outline-secondary' }}">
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
                        <th>Judul Kuis</th>
                        <th>Mata Pelajaran & Guru</th>
                        <th>Durasi</th>
                        <th>Jadwal Kuis</th>
                        <th>Percobaan Anda</th>
                        <th>Nilai Terbaik</th>
                        <th style="width: 140px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kuisList as $k)
                        @php
                            $attempts = $k->hasilKuis;
                            $attemptCount = $attempts->count();
                            $canAttempt = $k->canAttempt(auth()->id());
                            $bestScore = $attempts->whereNotNull('nilai')->max('nilai');
                            $hasOngoing = $attempts->whereNull('selesai_at')->first();
                        @endphp
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $k->judul }}</div>
                                <div class="small text-muted">{{ $k->soal_count }} Butir Soal</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-primary">{{ $k->pengajaran->mataPelajaran->nama }}</div>
                                <div class="small text-muted">{{ $k->pengajaran->guru->name }}</div>
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark">
                                    <i class="bi bi-clock me-1"></i> {{ $k->durasi_menit }} Menit
                                </div>
                            </td>
                            <td>
                                <div class="small">{{ $k->waktu_mulai->format('d M Y, H:i') }}</div>
                                <div class="text-muted" style="font-size: 11px;">s.d. {{ $k->waktu_selesai->format('d M Y, H:i') }} WIB</div>
                                <div class="mt-1">
                                    @if (now()->lessThan($k->waktu_mulai))
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle" style="font-size: 10px;">Belum Dibuka</span>
                                    @elseif (now()->greaterThan($k->waktu_selesai))
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 10px;">Ditutup</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 10px;">Sedang Dibuka</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ $attemptCount }} / {{ $k->max_percobaan }}x
                                </span>
                            </td>
                            <td>
                                @if ($k->is_nilai_published)
                                    @if ($bestScore !== null)
                                        <span class="badge bg-success fs-6 py-1 px-2 d-inline-flex align-items-center gap-1">
                                            <i class="bi bi-award"></i> {{ $bestScore }}
                                        </span>
                                    @elseif ($attemptCount > 0)
                                        <span class="badge bg-warning text-dark">Menunggu Nilai</span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                @else
                                    @if ($attemptCount > 0)
                                        <span class="badge bg-secondary text-white">Belum Dipublikasikan</span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($hasOngoing)
                                    <a href="{{ route('siswa.kuis.kerjakan', [$k, $hasOngoing]) }}" class="btn btn-sm btn-warning">
                                        <i class="bi bi-play-fill me-1"></i> Lanjutkan
                                    </a>
                                @elseif ($canAttempt)
                                    <form action="{{ route('siswa.kuis.mulai', $k) }}" method="POST" onsubmit="return confirm('Apakah Anda siap memulai kuis sekarang? Waktu pengerjaan akan langsung berjalan.')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            <i class="bi bi-pencil-square me-1"></i> Mulai Kuis
                                        </button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-sm btn-secondary" disabled>
                                        @if ($attemptCount >= $k->max_percobaan)
                                            Limit Habis
                                        @elseif (now()->greaterThan($k->waktu_selesai))
                                            Kuis Berakhir
                                        @else
                                            Belum Dibuka
                                        @endif
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-patch-question fs-1 d-block mb-2 text-secondary"></i>
                                Belum ada kuis online untuk kelas Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($kuisList->hasPages())
                <div class="mt-3">
                    {{ $kuisList->links() }}
                </div>
            @endif
        </x-card>
    </div>
@endif
@endsection
