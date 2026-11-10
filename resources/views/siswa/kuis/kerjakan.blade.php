@extends('layouts.app')

@section('title', 'Mengerjakan Kuis — ' . $kuis->judul)

@section('content')
<!-- Sticky Timer Header -->
<div class="card shadow-sm border sticky-top mb-4 bg-white" style="top: 70px; z-index: 1020;">
    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="fw-bold text-dark mb-0">{{ $kuis->judul }}</h5>
            <div class="small text-muted">
                {{ $kuis->pengajaran->mataPelajaran->nama }} &bull; Percobaan ke-{{ $hasilKuis->percobaan_ke }} / {{ $kuis->max_percobaan }}
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <div class="text-end">
                <div class="text-uppercase text-muted fw-bold" style="font-size: 11px;">Sisa Waktu:</div>
                <div id="countdownTimer" class="fs-4 fw-bold text-danger font-monospace">--:--</div>
            </div>
            <button type="button" class="btn btn-success d-flex align-items-center gap-1" onclick="konfirmasiSubmit()">
                <i class="bi bi-check2-circle"></i> Selesai & Kumpulkan
            </button>
        </div>
    </div>
</div>

<form id="formKuis" action="{{ route('siswa.kuis.submit', [$kuis, $hasilKuis]) }}" method="POST">
    @csrf

    <div class="row justify-content-center">
        <div class="col-lg-10">
            @foreach ($soalList as $index => $soal)
                <div class="card mb-4 border shadow-sm">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                        <span class="badge bg-primary fs-6">Soal No. {{ $index + 1 }}</span>
                        <span class="badge bg-light text-muted border">Bobot: {{ $soal->poin }} Poin</span>
                    </div>
                    <div class="card-body p-4">
                        <h5 class="card-title fw-medium text-dark mb-4" style="line-height: 1.6; white-space: pre-line;">
                            {{ $soal->pertanyaan }}
                        </h5>

                        @if ($soal->isPilihanGanda())
                            <div class="d-flex flex-column gap-2">
                                @php
                                    $hurufList = ['A', 'B', 'C', 'D', 'E'];
                                @endphp
                                @foreach ($soal->pilihanJawaban as $idx => $pilihan)
                                    <label class="p-3 border rounded d-flex align-items-center gap-3 hover-shadow cursor-pointer transition bg-white" for="pilihan_{{ $soal->id }}_{{ $pilihan->id }}">
                                        <input class="form-check-input mt-0 fs-5" type="radio" name="jawaban[{{ $soal->id }}]" id="pilihan_{{ $soal->id }}_{{ $pilihan->id }}" value="{{ $pilihan->id }}">
                                        <div>
                                            <span class="fw-bold me-1">{{ $hurufList[$idx] ?? '-' }}.</span>
                                            <span class="text-secondary">{{ $pilihan->teks }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <div>
                                <label for="isian_{{ $soal->id }}" class="form-label text-muted small fw-semibold">Jawaban Teks / Esai Anda:</label>
                                <textarea name="jawaban[{{ $soal->id }}]" id="isian_{{ $soal->id }}" rows="5" class="form-control" placeholder="Ketikkan jawaban Anda di sini..."></textarea>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach

            <div class="card border p-4 text-center bg-light mb-5">
                <h5 class="fw-bold text-dark mb-1">Sudah selesai menjawab seluruh soal?</h5>
                <p class="text-muted small mb-3">Pastikan kembali seluruh butir soal telah dijawab dengan teliti sebelum mengirimkan lembar ujian.</p>
                <div class="d-flex justify-content-center">
                    <button type="button" class="btn btn-success btn-lg px-5" onclick="konfirmasiSubmit()">
                        <i class="bi bi-send-check-fill me-2"></i> Kumpulkan & Selesaikan Kuis
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
let totalSeconds = {{ max(0, $sisaDetik) }};
const timerDisplay = document.getElementById('countdownTimer');
const formKuis = document.getElementById('formKuis');

function updateTimer() {
    if (totalSeconds <= 0) {
        timerDisplay.textContent = "00:00";
        alert("Waktu pengerjaan kuis telah habis! Jawaban Anda akan otomatis dikumpulkan.");
        formKuis.submit();
        return;
    }

    const minutes = Math.floor(totalSeconds / 60);
    const seconds = totalSeconds % 60;

    const formattedMinutes = minutes < 10 ? "0" + minutes : minutes;
    const formattedSeconds = seconds < 10 ? "0" + seconds : seconds;

    timerDisplay.textContent = formattedMinutes + ":" + formattedSeconds;

    totalSeconds--;
}

updateTimer();
const timerInterval = setInterval(updateTimer, 1000);

function konfirmasiSubmit() {
    if (confirm("Apakah Anda yakin ingin menyelesaikan dan mengumpulkan kuis ini?")) {
        clearInterval(timerInterval);
        formKuis.submit();
    }
}
</script>
@endpush
@endsection
