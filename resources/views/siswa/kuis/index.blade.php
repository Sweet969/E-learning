@extends('layouts.app')

@section('title', 'Kuis Online')

@section('page-header')
<x-page-header
    title="Daftar Kuis Online"
    subtitle="Ikuti evaluasi kuis online sesuai jadwal dan batas waktu pengerjaan."
    :breadcrumbs="[['label' => 'Kuis Online', 'url' => '']]"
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
                    <a href="{{ route('siswa.kuis.index') }}" class="btn btn-sm {{ !$selectedPengajaranId ? 'btn-primary' : 'btn-outline-secondary' }}">
                        Semua Mapel
                    </a>
                    @foreach ($pengajaranList as $p)
                        <a href="{{ route('siswa.kuis.index', ['pengajaran_id' => $p->id]) }}" class="btn btn-sm {{ $selectedPengajaranId == $p->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                            {{ $p->mataPelajaran->nama }}
                        </a>
                    @endforeach
                </div>
                @if ($selectedPengajaranId)
                    <a href="{{ route('siswa.kuis.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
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
                        <th>Judul Kuis</th>
                        <th>Mata Pelajaran &amp; Guru</th>
                        <th>Durasi</th>
                        <th>Jadwal Kuis</th>
                        <th>Percobaan</th>
                        <th>Nilai Terbaik</th>
                        <th class="text-end" style="width: 140px;">Aksi</th>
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
                            <td class="text-secondary">{{ $loop->iteration }}</td>
                            <td>
                                <div class="d-flex flex-wrap align-items-center gap-1">
                                    @if ($k->isUjianResmi())
                                        <span class="badge bg-primary text-white">{{ $k->jenis_label }}</span>
                                    @endif
                                    <span class="fw-semibold text-body">{{ $k->judul }}</span>
                                </div>
                                <div class="small text-secondary">{{ $k->soal_count }} Butir Soal</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-primary">{{ $k->pengajaran->mataPelajaran->nama }}</div>
                                <div class="small text-secondary">{{ $k->pengajaran->guru->name }}</div>
                            </td>
                            <td class="text-nowrap fw-medium">{{ $k->durasi_menit }} Menit</td>
                            <td class="text-nowrap">
                                <div class="small">{{ $k->waktu_mulai->locale('id')->translatedFormat('d M Y, H:i') }}</div>
                                <div class="text-secondary small">s.d. {{ $k->waktu_selesai->locale('id')->translatedFormat('d M Y, H:i') }} WIB</div>
                                <div class="mt-1">
                                    @if (now()->lessThan($k->waktu_mulai))
                                        <span class="badge bg-secondary-lt text-secondary">Belum Dibuka</span>
                                    @elseif (now()->greaterThan($k->waktu_selesai))
                                        <span class="badge bg-danger-lt text-danger">Ditutup</span>
                                    @else
                                        <span class="badge bg-success-lt text-success">Sedang Dibuka</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $attemptCount }} / {{ $k->effective_max_attempts }}x</span>
                            </td>
                            <td>
                                    @if ($k->is_nilai_published)
                                        @if ($bestScore !== null)
                                            <span class="badge bg-success text-white">{{ $bestScore }}</span>
                                            @if ((float) $bestScore < $kkm)
                                                <div class="small text-warning mt-1">Di bawah KKM {{ number_format($kkm, 0) }}</div>
                                            @else
                                                <div class="small text-success mt-1">KKM tercapai</div>
                                            @endif
                                        @elseif ($attemptCount > 0)
                                        <span class="badge bg-warning-lt text-warning">Menunggu Nilai</span>
                                    @else
                                        <span class="text-secondary">-</span>
                                    @endif
                                @else
                                    @if ($attemptCount > 0)
                                        <span class="badge bg-secondary-lt text-secondary">Belum Dipublikasikan</span>
                                    @else
                                        <span class="text-secondary">-</span>
                                    @endif
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($hasOngoing)
                                    <a href="{{ route('siswa.kuis.kerjakan', [$k, $hasOngoing]) }}" class="btn btn-sm btn-warning">
                                        <i class="bi bi-play-fill me-1"></i> Lanjutkan
                                    </a>
                                @elseif ($canAttempt)
                                    @if ($k->isUjianResmi() && !empty($k->token_akses))
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalTokenUjian{{ $k->id }}">
                                            <i class="bi bi-key me-1"></i> Mulai {{ $k->jenis_label }}
                                        </button>
                                    @else
                                        <form action="{{ route('siswa.kuis.mulai', $k) }}" method="POST" onsubmit="return confirm('Apakah Anda siap memulai {{ $k->isUjianResmi() ? $k->jenis_label : 'kuis' }} sekarang? Waktu pengerjaan akan langsung berjalan.')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary">
                                                <i class="bi bi-pencil-square me-1"></i> {{ $k->isUjianResmi() ? 'Mulai ' . $k->jenis_label : 'Mulai Kuis' }}
                                            </button>
                                        </form>
                                    @endif
                                @else
                                    <button type="button" class="btn btn-sm btn-secondary" disabled>
                                        @if ($attemptCount >= $k->effective_max_attempts)
                                            Limit Habis
                                        @elseif ($attemptCount > 0 && !$k->is_nilai_published)
                                            Menunggu Publikasi Nilai
                                        @elseif ($k->is_nilai_published && $bestScore !== null && $bestScore >= $kkm && $stopAfterPassing)
                                            KKM Tercapai
                                        @elseif ($attemptCount > 0 && !$allowRetakeBelowKkm)
                                            Remedial Ditutup
                                        @elseif ($attemptCount > 0 && $bestScore === null)
                                            Menunggu Nilai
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
                            <td colspan="8">
                                <x-empty-state icon="bi-patch-question" title="Belum ada kuis online untuk kelas Anda." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($kuisList->hasPages())
            <div class="card-footer">
                <x-pagination :paginator="$kuisList" />
            </div>
        @endif
    </div>

    @foreach ($kuisList as $k)
        @php
            $hasOngoing = $k->hasilKuis->whereNull('selesai_at')->first();
            $canAttempt = $k->canAttempt(auth()->id());
        @endphp
        @if (!$hasOngoing && $canAttempt && $k->isUjianResmi() && !empty($k->token_akses))
            <div class="modal fade text-start" id="modalTokenUjian{{ $k->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-sm modal-dialog-centered">
                    <form action="{{ route('siswa.kuis.mulai', $k) }}" method="POST" class="modal-content bg-white shadow">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">Masukkan Token {{ $k->jenis_label }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-secondary mb-2">{{ $k->judul }}</p>
                            <label for="tokenInput{{ $k->id }}" class="form-label required">Token Akses</label>
                            <input type="text" name="token" id="tokenInput{{ $k->id }}" class="form-control font-monospace text-uppercase" placeholder="6 karakter token" required maxlength="12" autocomplete="off">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm">Mulai Ujian</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach
@endif
@endsection
