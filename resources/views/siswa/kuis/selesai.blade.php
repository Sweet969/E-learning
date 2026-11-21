@extends('layouts.app')

@section('title', 'Kuis Selesai — ' . $kuis->judul)

@section('content')
<div class="row justify-content-center py-4">
    <div class="col-lg-7 text-center">
        <div class="card border shadow-sm p-4">
            <div class="mb-3">
                <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center p-3 mb-2" style="width: 80px; height: 80px;">
                    <i class="bi bi-check2-circle fs-1"></i>
                </div>
                <h3 class="fw-bold text-dark">Kuis Berhasil Diselesaikan!</h3>
                <p class="text-muted small mb-0">{{ $kuis->judul }} &bull; {{ $kuis->pengajaran->mataPelajaran->nama }}</p>
            </div>

            <div class="card bg-light border p-4 mb-4 text-center">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Hasil Nilai Kuis (Percobaan {{ $hasilKuis->percobaan_ke }} / {{ $kuis->max_percobaan }})</div>

                @if (!$kuis->is_nilai_published)
                    <div class="my-3">
                        <span class="badge bg-secondary text-white fs-6 py-2 px-3">
                            <i class="bi bi-clock-history me-1"></i> Nilai Belum Dipublikasikan
                        </span>
                        <p class="text-muted small mt-2 mb-0">
                            Pengerjaan kuis Anda telah tersimpan dengan aman. Nilai kuis akan ditampilkan setelah guru pengampu mempublikasikan hasil kuis.
                        </p>
                    </div>
                @elseif ($adaIsianPending)
                    <div class="my-3">
                        <span class="badge bg-warning text-dark fs-6 py-2 px-3">
                            <i class="bi bi-clock-history me-1"></i> Menunggu Koreksi Guru
                        </span>
                        <p class="text-muted small mt-2 mb-0">
                            Soal pilihan ganda telah dinilai ({{ $pgBenarCount }} benar dari {{ $soalPgCount }} soal PG). Nilai akhir akan muncul setelah guru selesai mengoreksi {{ $soalIsianCount }} butir soal isian.
                        </p>
                    </div>
                @else
                    <div class="display-3 fw-bold text-success mb-1">
                        {{ $hasilKuis->nilai ?? '0.00' }}
                    </div>
                    <div class="text-muted small">Skala Penilaian: 0 - 100</div>

                    @if ($soalPgCount > 0)
                        <div class="mt-3 pt-3 border-top small text-muted">
                            Jawaban Benar PG: <strong>{{ $pgBenarCount }}</strong> dari <strong>{{ $soalPgCount }}</strong> butir soal.
                        </div>
                    @endif
                @endif
            </div>

            <div class="d-flex justify-content-center gap-2">
                <a href="{{ route('siswa.kuis.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kuis
                </a>

                @if ($kuis->canAttempt(auth()->id()))
                    <form action="{{ route('siswa.kuis.mulai', $kuis) }}" method="POST" onsubmit="return confirm('Apakah Anda ingin mengulang kuis sekarang?')">
                        @csrf
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-arrow-repeat me-1"></i> Kerjakan Ulang Kuis
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
