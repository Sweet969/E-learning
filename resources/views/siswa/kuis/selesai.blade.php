@extends('layouts.app')

@section('title', 'Kuis Selesai — ' . $kuis->judul)

@section('content')
@php
    $kkm = app(\App\Services\PenilaianPolicyService::class)->kkm();
@endphp
<div class="row justify-content-center py-4">
    <div class="col-lg-7">
        <div class="card text-center">
            <div class="card-body p-4">
                <span class="avatar avatar-xl rounded-circle bg-success-lt text-success mb-3">
                    <i class="bi bi-check2-circle fs-1"></i>
                </span>
                <h2 class="mb-1">Kuis Berhasil Diselesaikan</h2>
                <p class="text-secondary small mb-4">{{ $kuis->judul }} &bull; {{ $kuis->pengajaran->mataPelajaran->nama }}</p>

                <div class="p-4 bg-light rounded border mb-4">
                    <div class="text-secondary small text-uppercase fw-semibold mb-2">
                        Hasil Nilai Kuis (Percobaan {{ $hasilKuis->percobaan_ke }} / {{ $kuis->effective_max_attempts }})
                    </div>

                    @if (!$kuis->is_nilai_published)
                        <span class="badge bg-secondary text-white py-2 px-3">
                            <i class="bi bi-clock-history me-1"></i> Nilai Belum Dipublikasikan
                        </span>
                        <p class="text-secondary small mt-2 mb-0">
                            Pengerjaan kuis Anda telah tersimpan. Nilai akan tampil setelah guru mempublikasikan hasil kuis.
                        </p>
                    @elseif ($adaIsianPending)
                        <span class="badge bg-warning-lt text-warning py-2 px-3">
                            <i class="bi bi-clock-history me-1"></i> Menunggu Koreksi Guru
                        </span>
                        <p class="text-secondary small mt-2 mb-0">
                            Soal pilihan ganda telah dinilai ({{ $pgBenarCount }} benar dari {{ $soalPgCount }} soal PG). Nilai akhir akan muncul setelah guru mengoreksi {{ $soalIsianCount }} butir soal isian.
                        </p>
                    @else
                        <div class="display-4 fw-bold text-success mb-1">{{ $hasilKuis->nilai ?? '0.00' }}</div>
                        <div class="text-secondary small">Skala Penilaian: 0 - 100</div>
                        <div class="mt-2">
                            @if ((float) $hasilKuis->nilai >= $kkm)
                                <span class="badge bg-success-lt text-success">Tuntas — KKM {{ number_format($kkm, 0) }} tercapai</span>
                            @else
                                <span class="badge bg-warning-lt text-warning">Belum tuntas — KKM {{ number_format($kkm, 0) }}</span>
                            @endif
                        </div>

                        @if ($soalPgCount > 0)
                            <div class="mt-3 pt-3 border-top small text-secondary">
                                Jawaban Benar PG: <strong>{{ $pgBenarCount }}</strong> dari <strong>{{ $soalPgCount }}</strong> butir soal.
                            </div>
                        @endif
                    @endif
                </div>

                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <a href="{{ route('siswa.kuis.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kuis
                    </a>

                    @if ($kuis->canAttempt(auth()->id()))
                        <form action="{{ route('siswa.kuis.mulai', $kuis) }}" method="POST" onsubmit="return confirm('Apakah Anda ingin mengulang kuis sekarang?')">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="bi bi-arrow-repeat me-1"></i> Kerjakan Ulang Kuis
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
try { localStorage.removeItem(@json('kuis-draft-' . auth()->id() . '-' . $hasilKuis->id)); } catch (error) {}
</script>
@endpush
@endsection
