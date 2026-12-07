@extends('layouts.app')

@section('title', 'Rekap Hasil Kuis — ' . $kuis->judul)

@section('page-header')
<x-page-header
    title="Rekap Hasil Pengerjaan Kuis"
    subtitle="{{ $kuis->judul }} • Kelas {{ $kuis->pengajaran->kelas->nama_lengkap }} ({{ $kuis->pengajaran->mataPelajaran->nama }})"
    :breadcrumbs="[
        ['label' => 'Kuis Online', 'url' => route('guru.kuis.index')],
        ['label' => 'Rekap Hasil', 'url' => ''],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('guru.kuis.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kuis
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3 py-3">
        <div>
            @if ($kuis->is_nilai_published)
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="fw-bold text-success">Nilai Kuis Sudah Dipublikasikan</span>
                    <x-status-badge status="published" />
                </div>
                <div class="text-secondary small">Nilai kuis sudah dapat dilihat siswa pada menu rekap nilai dan dashboard.</div>
            @else
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="fw-bold text-body">Nilai Kuis Belum Dipublikasikan</span>
                    <x-status-badge status="draft" />
                </div>
                <div class="text-secondary small">
                    @if ($canPublish)
                        Semua jawaban telah dinilai. Klik publikasikan agar nilai tampil ke siswa.
                    @elseif ($totalPeserta === 0)
                        Belum ada siswa yang mengerjakan kuis ini.
                    @else
                        Masih ada butir isian yang perlu dikoreksi sebelum nilai dipublikasikan.
                    @endif
                </div>
            @endif
        </div>
        <div>
            @if ($kuis->is_nilai_published)
                <form method="POST" action="{{ route('guru.kuis.unpublish', $kuis) }}" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan publikasi nilai kuis ini? Nilai tidak akan tampil pada rekap nilai siswa.')">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-eye-slash me-1"></i> Batalkan Publikasi
                    </button>
                </form>
            @else
                @if ($canPublish)
                    <form method="POST" action="{{ route('guru.kuis.publish', $kuis) }}" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin mempublikasikan nilai kuis ini kepada siswa?')">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="bi bi-check-circle me-1"></i> Publikasikan Nilai Kuis
                        </button>
                    </form>
                @else
                    <button type="button" class="btn btn-secondary btn-sm" disabled title="{{ $totalPeserta === 0 ? 'Belum ada peserta yang mengerjakan' : 'Masih ada jawaban isian yang belum dinilai' }}">
                        <i class="bi bi-check-circle me-1"></i> Publikasikan Nilai Kuis
                    </button>
                @endif
            @endif
        </div>
    </div>
</div>

<div class="mhy-summary-strip px-3 py-2 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
        <div class="d-flex flex-wrap align-items-center">
            <div class="mhy-summary-item pe-3 py-1">
                <span class="text-secondary">Total Peserta:</span>
                <strong class="text-body ms-1">{{ $totalPeserta }} Siswa</strong>
            </div>
            <div class="mhy-summary-item px-md-3 pe-3 py-1">
                <span class="text-secondary">Rata-Rata:</span>
                <strong class="text-primary ms-1">{{ $nilaiRataRata !== null ? number_format($nilaiRataRata, 1) : '-' }}</strong>
            </div>
            <div class="mhy-summary-item px-md-3 pe-3 py-1">
                <span class="text-secondary">Tertinggi:</span>
                <strong class="text-success ms-1">{{ $nilaiTertinggi !== null ? $nilaiTertinggi : '-' }}</strong>
            </div>
            <div class="mhy-summary-item px-md-3 py-1">
                <span class="text-secondary">Terendah:</span>
                <strong class="text-danger ms-1">{{ $nilaiTerendah !== null ? $nilaiTerendah : '-' }}</strong>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header py-2 d-flex align-items-center justify-content-between">
        <h3 class="card-title mb-0">{{ $kuis->isUjianResmi() ? 'Status & Sesi Peserta Ujian' : 'Daftar Sesi Percobaan Siswa' }}</h3>
        @if ($kuis->isUjianResmi())
            <span class="badge bg-primary-lt text-primary">{{ $kuis->jenis_label }}</span>
        @endif
    </div>
    <div class="table-responsive">
        @if ($kuis->isUjianResmi())
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>Status</th>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th class="text-center">Nilai Akhir</th>
                        <th class="text-end" style="width: 240px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siswaStatusList as $row)
                        @php
                            $s = $row->siswa;
                            $h = $row->hasil;
                            $pendingIsian = $h ? $h->jawaban->whereNull('poin_diperoleh')->where('teks_jawaban', '!=', null)->count() : 0;
                        @endphp
                        <tr>
                            <td class="text-secondary">{{ $loop->iteration }}</td>
                            <td><span class="badge bg-light text-dark border font-monospace">{{ $s->nip_nis }}</span></td>
                            <td class="fw-semibold text-body">{{ $s->name }}</td>
                            <td>
                                @if (!$h)
                                    <span class="badge bg-secondary-lt text-secondary">Belum Mulai</span>
                                @elseif ($h->selesai_at === null)
                                    <span class="badge bg-warning-lt text-warning">Sedang Mengerjakan</span>
                                @else
                                    <span class="badge bg-success-lt text-success">Selesai</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @if ($h)
                                    <div class="small">{{ $h->mulai_at->locale('id')->translatedFormat('d M Y') }}</div>
                                    <div class="text-secondary small">{{ $h->mulai_at->format('H:i') }} WIB</div>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @if ($h && $h->selesai_at)
                                    <div class="small">{{ $h->selesai_at->locale('id')->translatedFormat('d M Y') }}</div>
                                    <div class="text-secondary small">{{ $h->selesai_at->format('H:i') }} WIB</div>
                                @elseif ($h)
                                    <span class="text-warning small fw-medium">Aktif</span>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($h && $h->nilai !== null)
                                    <span class="badge bg-primary text-white fw-semibold px-2">{{ $h->nilai }}</span>
                                @elseif ($h && $pendingIsian > 0)
                                    <span class="badge bg-warning-lt text-warning">Perlu Koreksi ({{ $pendingIsian }})</span>
                                @elseif ($h && $h->selesai_at)
                                    <span class="badge bg-secondary-lt text-secondary">0.00</span>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @if ($h && $h->selesai_at === null)
                                    <form method="POST" action="{{ route('guru.kuis.reset-sesi', [$kuis, $h]) }}" class="d-inline" onsubmit="return confirm('Reset sesi ujian untuk {{ addslashes($s->name) }}? Perangkat lama akan langsung ditolak dan perangkat baru dapat melanjutkan sisa waktu.')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning me-1">
                                            <i class="bi bi-arrow-repeat me-1"></i> Reset Sesi
                                        </button>
                                    </form>
                                @endif
                                @if ($h)
                                    <a href="{{ route('guru.kuis.hasil.detail', [$kuis, $h]) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-card-checklist me-1"></i>
                                        {{ $pendingIsian > 0 ? 'Koreksi Isian' : 'Lihat Detail' }}
                                    </a>
                                @else
                                    <span class="text-secondary small">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty-state icon="bi-inbox" title="Belum ada siswa pada kelas ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @else
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th class="text-center">Percobaan Ke</th>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th class="text-center">Nilai Akhir</th>
                        <th class="text-end" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($hasilList as $h)
                        @php
                            $pendingIsian = $h->jawaban->whereNull('poin_diperoleh')->where('teks_jawaban', '!=', null)->count();
                        @endphp
                        <tr>
                            <td class="text-secondary">{{ $loop->iteration + ($hasilList->currentPage() - 1) * $hasilList->perPage() }}</td>
                            <td><span class="badge bg-light text-dark border font-monospace">{{ $h->siswa->nip_nis }}</span></td>
                            <td class="fw-semibold text-body">{{ $h->siswa->name }}</td>
                            <td class="text-center">
                                <span class="badge bg-secondary-lt text-secondary">{{ $h->percobaan_ke }} / {{ $kuis->effective_max_attempts }}</span>
                            </td>
                            <td class="text-nowrap">
                                <div class="small">{{ $h->mulai_at->locale('id')->translatedFormat('d M Y') }}</div>
                                <div class="text-secondary small">{{ $h->mulai_at->format('H:i') }} WIB</div>
                            </td>
                            <td class="text-nowrap">
                                @if ($h->selesai_at)
                                    <div class="small">{{ $h->selesai_at->locale('id')->translatedFormat('d M Y') }}</div>
                                    <div class="text-secondary small">{{ $h->selesai_at->format('H:i') }} WIB</div>
                                @else
                                    <span class="badge bg-warning-lt text-warning">Sedang Berjalan</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($h->nilai !== null)
                                    <span class="badge bg-primary text-white fw-semibold px-2">{{ $h->nilai }}</span>
                                @elseif ($pendingIsian > 0)
                                    <span class="badge bg-warning-lt text-warning">Perlu Koreksi ({{ $pendingIsian }})</span>
                                @elseif ($h->selesai_at)
                                    <span class="badge bg-secondary-lt text-secondary">0.00</span>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('guru.kuis.hasil.detail', [$kuis, $h]) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-card-checklist me-1"></i>
                                    {{ $pendingIsian > 0 ? 'Koreksi Isian' : 'Lihat Detail' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty-state icon="bi-inbox" title="Belum ada siswa yang mengerjakan kuis ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>

    @if (!$kuis->isUjianResmi() && $hasilList->hasPages())
        <div class="card-footer">
            <x-pagination :paginator="$hasilList" />
        </div>
    @endif
</div>
@endsection
