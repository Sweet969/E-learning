@extends('layouts.app')

@section('title', 'Rekap Hasil Kuis — ' . $kuis->judul)

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Kuis Online', 'url' => route('guru.kuis.index')],
    ['label' => 'Rekap Hasil', 'url' => '']
]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Rekap Hasil Pengerjaan Kuis</h4>
        <div class="text-muted small">
            <strong>{{ $kuis->judul }}</strong> &bull; Kelas {{ $kuis->pengajaran->kelas->nama_lengkap }} ({{ $kuis->pengajaran->mataPelajaran->nama }})
        </div>
    </div>
    <div>
        <a href="{{ route('guru.kuis.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kuis
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4 {{ $kuis->is_nilai_published ? 'border-start border-success border-4' : 'border-start border-warning border-4' }}">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3 p-3">
        <div class="d-flex align-items-center gap-3">
            @if ($kuis->is_nilai_published)
                <div class="rounded-circle bg-success-subtle text-success p-2 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="bi bi-check-circle fs-4"></i>
                </div>
                <div>
                    <div class="fw-bold text-success d-flex align-items-center gap-2">
                        <span>Nilai Kuis Sudah Dipublikasikan</span>
                        <span class="badge bg-success">Publik</span>
                    </div>
                    <div class="text-muted small">Nilai kuis saat ini sudah dapat dilihat oleh siswa pada rekapitulasi nilai dan rapor.</div>
                </div>
            @else
                <div class="rounded-circle bg-warning-subtle text-warning p-2 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                    <i class="bi bi-eye-slash fs-4"></i>
                </div>
                <div>
                    <div class="fw-bold text-dark d-flex align-items-center gap-2">
                        <span>Nilai Kuis Belum Dipublikasikan</span>
                        <span class="badge bg-secondary">Draft</span>
                    </div>
                    <div class="text-muted small">
                        @if ($canPublish)
                            Semua jawaban telah dinilai. Klik tombol publikasikan agar nilai tampil pada rekap nilai siswa.
                        @elseif ($totalPeserta === 0)
                            Belum ada siswa yang mengerjakan kuis ini.
                        @else
                            Masih ada butir isian yang perlu dikoreksi sebelum nilai dapat dipublikasikan.
                        @endif
                    </div>
                </div>
            @endif
        </div>
        <div>
            @if ($kuis->is_nilai_published)
                <form method="POST" action="{{ route('guru.kuis.unpublish', $kuis) }}" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan publikasi nilai kuis ini? Nilai tidak akan tampil pada rekap nilai siswa.')">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm px-3">
                        <i class="bi bi-eye-slash me-1"></i> Batalkan Publikasi
                    </button>
                </form>
            @else
                @if ($canPublish)
                    <form method="POST" action="{{ route('guru.kuis.publish', $kuis) }}" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin mempublikasikan nilai kuis ini kepada siswa?')">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm px-3">
                            <i class="bi bi-check-circle me-1"></i> Publikasikan Nilai Kuis
                        </button>
                    </form>
                @else
                    <button type="button" class="btn btn-secondary btn-sm px-3" disabled title="{{ $totalPeserta === 0 ? 'Belum ada peserta yang mengerjakan' : 'Masih ada jawaban isian yang belum dinilai' }}">
                        <i class="bi bi-check-circle me-1"></i> Publikasikan Nilai Kuis
                    </button>
                @endif
            @endif
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border p-3 bg-white h-100">
            <div class="text-muted small text-uppercase fw-semibold">Total Peserta Ikut</div>
            <div class="fs-4 fw-bold text-dark mt-1">{{ $totalPeserta }} Siswa</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border p-3 bg-white h-100">
            <div class="text-muted small text-uppercase fw-semibold">Rata-Rata Nilai</div>
            <div class="fs-4 fw-bold text-primary mt-1">{{ $nilaiRataRata !== null ? number_format($nilaiRataRata, 1) : '-' }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border p-3 bg-white h-100">
            <div class="text-muted small text-uppercase fw-semibold">Nilai Tertinggi</div>
            <div class="fs-4 fw-bold text-success mt-1">{{ $nilaiTertinggi !== null ? $nilaiTertinggi : '-' }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border p-3 bg-white h-100">
            <div class="text-muted small text-uppercase fw-semibold">Nilai Terendah</div>
            <div class="fs-4 fw-bold text-danger mt-1">{{ $nilaiTerendah !== null ? $nilaiTerendah : '-' }}</div>
        </div>
    </div>
</div>

<x-card title="Daftar Sesi Percobaan Siswa">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th class="text-center">Percobaan Ke</th>
                    <th>Mulai Mengerjakan</th>
                    <th>Selesai</th>
                    <th class="text-center">Nilai Akhir</th>
                    <th style="width: 140px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($hasilList as $h)
                    @php
                        $pendingIsian = $h->jawaban->whereNull('poin_diperoleh')->where('teks_jawaban', '!=', null)->count();
                    @endphp
                    <tr>
                        <td class="text-center">{{ $loop->iteration + ($hasilList->currentPage() - 1) * $hasilList->perPage() }}</td>
                        <td><code>{{ $h->siswa->nip_nis }}</code></td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $h->siswa->name }}</div>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border">Percobaan {{ $h->percobaan_ke }} / {{ $kuis->max_percobaan }}</span>
                        </td>
                        <td>
                            <div class="small">{{ $h->mulai_at->format('d M Y') }}</div>
                            <div class="text-muted" style="font-size: 11px;">{{ $h->mulai_at->format('H:i') }} WIB</div>
                        </td>
                        <td>
                            @if ($h->selesai_at)
                                <div class="small">{{ $h->selesai_at->format('d M Y') }}</div>
                                <div class="text-muted" style="font-size: 11px;">{{ $h->selesai_at->format('H:i') }} WIB</div>
                            @else
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Sedang Berjalan</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($h->nilai !== null)
                                <span class="badge bg-primary fs-6">{{ $h->nilai }}</span>
                            @elseif ($pendingIsian > 0)
                                <span class="badge bg-warning text-dark">
                                    <i class="bi bi-clock me-1"></i> Perlu Koreksi ({{ $pendingIsian }} Isian)
                                </span>
                            @elseif ($h->selesai_at)
                                <span class="badge bg-secondary">0.00</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <a href="{{ route('guru.kuis.hasil.detail', [$kuis, $h]) }}" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                <i class="bi bi-card-checklist"></i>
                                <span>{{ $pendingIsian > 0 ? 'Koreksi Isian' : 'Lihat Detail' }}</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                            Belum ada siswa yang mengerjakan kuis ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($hasilList->hasPages())
        <div class="mt-3">
            {{ $hasilList->links() }}
        </div>
    @endif
</x-card>
@endsection
