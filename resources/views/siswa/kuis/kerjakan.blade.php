@extends('layouts.app')

@section('title', 'Mengerjakan Kuis — ' . $kuis->judul)

@section('content')
<!-- Sticky Timer Header -->
<div class="card sticky-top mb-3 shadow-sm" style="top: 64px; z-index: 1005;">
    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="card-title mb-0">{{ $kuis->judul }}</h3>
            <div class="small text-secondary">
                {{ $kuis->pengajaran->mataPelajaran->nama }} &bull; Percobaan ke-{{ $hasilKuis->percobaan_ke }} / {{ $kuis->max_percobaan }}
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <div class="text-end">
                <div class="text-uppercase text-secondary fw-semibold" style="font-size: 11px;">Sisa Waktu</div>
                <div id="countdownTimer" class="h3 mb-0 fw-bold text-danger font-monospace">--:--</div>
            </div>
            <button type="button" class="btn btn-success btn-sm" onclick="konfirmasiSubmit()">
                <i class="bi bi-check2-circle me-1"></i> Selesai &amp; Kumpulkan
            </button>
        </div>
    </div>
</div>

<form id="formKuis" action="{{ route('siswa.kuis.submit', [$kuis, $hasilKuis]) }}" method="POST">
    @csrf

    <div class="row justify-content-center">
        <div class="col-lg-10">
            @foreach ($soalList as $index => $soal)
                <div class="card mb-3">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                        <span class="badge bg-primary text-white">Soal No. {{ $index + 1 }}</span>
                        <span class="badge bg-white text-secondary border">Bobot: {{ $soal->poin }} Poin</span>
                    </div>
                    <div class="card-body">
                        <div class="fw-medium text-body mb-3" style="line-height: 1.65; white-space: pre-line;">{{ $soal->pertanyaan }}</div>

                        @if ($soal->isPilihanGanda())
                            <div class="d-flex flex-column gap-2">
                                @php
                                    $hurufList = ['A', 'B', 'C', 'D', 'E'];
                                @endphp
                                @foreach ($soal->pilihanJawaban as $idx => $pilihan)
                                    <label class="p-3 border rounded d-flex align-items-center gap-3 bg-white cursor-pointer" for="pilihan_{{ $soal->id }}_{{ $pilihan->id }}">
                                        <input class="form-check-input mt-0" type="radio" name="jawaban[{{ $soal->id }}]" id="pilihan_{{ $soal->id }}_{{ $pilihan->id }}" value="{{ $pilihan->id }}">
                                        <div>
                                            <span class="fw-bold me-1">{{ $hurufList[$idx] ?? '-' }}.</span>
                                            <span class="text-body">{{ $pilihan->teks }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <div>
                                <label for="isian_{{ $soal->id }}" class="form-label text-secondary small">Jawaban Teks / Esai Anda:</label>
                                <textarea name="jawaban[{{ $soal->id }}]" id="isian_{{ $soal->id }}" rows="5" class="form-control" placeholder="Ketikkan jawaban Anda di sini..."></textarea>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach

            <div class="card mb-4">
                <div class="card-body text-center py-4">
                    <h4 class="mb-1">Sudah selesai menjawab seluruh soal?</h4>
                    <p class="text-secondary small mb-3">Pastikan seluruh butir soal sudah diperiksa sebelum mengirimkan jawaban.</p>
                    <button type="button" class="btn btn-success" onclick="konfirmasiSubmit()">
                        <i class="bi bi-send-check me-1"></i> Kumpulkan &amp; Selesaikan Kuis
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
