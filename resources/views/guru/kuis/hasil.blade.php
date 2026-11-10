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
