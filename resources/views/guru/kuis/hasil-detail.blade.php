@extends('layouts.app')

@section('title', 'Detail Lembar Jawaban Siswa — ' . $hasilKuis->siswa->name)

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Kuis Online', 'url' => route('guru.kuis.index')],
    ['label' => 'Rekap Hasil', 'url' => route('guru.kuis.hasil', $kuis)],
    ['label' => 'Lembar Jawaban', 'url' => '']
]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Lembar Jawaban Siswa</h4>
        <div class="text-muted small">
            <strong>{{ $hasilKuis->siswa->name }}</strong> (NIS: {{ $hasilKuis->siswa->nip_nis }}) &bull; Percobaan ke-{{ $hasilKuis->percobaan_ke }}
        </div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="text-end">
            <div class="text-muted small">Nilai Akhir:</div>
            <div class="fs-4 fw-bold {{ $hasilKuis->nilai !== null ? 'text-primary' : 'text-warning' }}">
                {{ $hasilKuis->nilai !== null ? $hasilKuis->nilai : 'Menunggu Koreksi' }}
            </div>
        </div>
        <a href="{{ route('guru.kuis.hasil', $kuis) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Rekap
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-12">
        @foreach ($kuis->soal as $index => $soal)
            @php
                $jawaban = $hasilKuis->jawaban->firstWhere('soal_id', $soal->id);
            @endphp
            <div class="card mb-3 border shadow-sm">
                <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-dark">Nomor {{ $index + 1 }}</span>
                        @if ($soal->isPilihanGanda())
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Pilihan Ganda</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Isian / Esai</span>
                        @endif
                        <span class="badge bg-light text-muted border">Maks: {{ $soal->poin }} Poin</span>
                    </div>

                    <div>
                        @if ($soal->isPilihanGanda())
                            @if ($jawaban && $jawaban->is_benar)
                                <span class="badge bg-success d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-check-circle-fill"></i> Benar (+{{ $jawaban->poin_diperoleh }} Poin)
                                </span>
                            @else
                                <span class="badge bg-danger d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-x-circle-fill"></i> Salah (0 Poin)
                                </span>
                            @endif
                        @else
                            @if ($jawaban && $jawaban->poin_diperoleh !== null)
                                @php
                                    $numPoin = (float) $jawaban->poin_diperoleh;
                                    $displayPoin = (floor($numPoin) == $numPoin) ? (int)$numPoin : number_format(round($numPoin, 2), 2, '.', '');
                                @endphp
                                <span class="badge bg-success d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-check2"></i> Dinilai: {{ $displayPoin }} / {{ $soal->poin }} Poin
                                </span>
                            @else
                                <span class="badge bg-warning text-dark d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-clock"></i> Belum Dikoreksi
                                </span>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="card-body">
                    <p class="fw-semibold text-dark mb-3" style="white-space: pre-line;">{{ $soal->pertanyaan }}</p>

                    @if ($soal->isPilihanGanda())
                        <div class="list-group list-group-flush border rounded mb-2">
                            @foreach ($soal->pilihanJawaban as $pilihan)
                                @php
                                    $dipilih = $jawaban && $jawaban->pilihan_id === $pilihan->id;
                                    $kunci = $pilihan->is_benar;
                                @endphp
                                <div class="list-group-item d-flex justify-content-between align-items-center py-2
                                    {{ $dipilih && $kunci ? 'bg-success-subtle text-success fw-bold' : '' }}
                                    {{ $dipilih && !$kunci ? 'bg-danger-subtle text-danger fw-semibold' : '' }}
                                    {{ !$dipilih && $kunci ? 'border-success' : '' }}">
                                    <div>
                                        <i class="bi {{ $dipilih ? 'bi-record-circle-fill' : 'bi-circle' }} me-2"></i>
                                        <span>{{ $pilihan->teks }}</span>
                                    </div>
                                    <div class="d-flex gap-1">
                                        @if ($dipilih)
                                            <span class="badge {{ $kunci ? 'bg-success' : 'bg-danger' }}">Jawaban Siswa</span>
                                        @endif
                                        @if ($kunci)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Kunci Jawaban</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <!-- Jawaban Isian Siswa -->
                        <div class="p-3 bg-light rounded border mb-3">
                            <div class="small fw-bold text-muted mb-1">Jawaban Teks Siswa:</div>
                            <div class="text-dark" style="white-space: pre-line;">
                                {{ $jawaban?->teks_jawaban ?: '(Siswa tidak mengisi jawaban)' }}
                            </div>
                        </div>

                        <!-- Form Input Poin Guru untuk Isian -->
                        @if ($jawaban)
                            <form action="{{ route('guru.kuis.nilai.isian', [$kuis, $jawaban]) }}" method="POST" class="row g-2 align-items-center bg-white p-2 border rounded">
                                @csrf
                                <div class="col-auto">
                                    <label class="form-label mb-0 small fw-bold">Beri Poin Nilai (0 - {{ $soal->poin }}):</label>
                                </div>
                                <div class="col-auto" style="width: 130px;">
                                    @php
                                        $currentPoin = old('poin', $jawaban->poin_diperoleh);
                                        $formattedPoin = $currentPoin;
                                        if ($currentPoin !== null && $currentPoin !== '' && is_numeric(str_replace(',', '.', (string)$currentPoin))) {
                                            $num = (float) str_replace(',', '.', (string)$currentPoin);
                                            $formattedPoin = (floor($num) == $num) ? (int)$num : number_format(round($num, 2), 2, '.', '');
                                        }
                                    @endphp
                                    <input type="text" inputmode="decimal" name="poin" class="form-control form-control-sm text-center fw-bold nilai-input" value="{{ $formattedPoin !== null ? $formattedPoin : '0' }}" placeholder="0 - {{ $soal->poin }}" autocomplete="off" required>
                                </div>
                                <div class="col-auto">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="bi bi-check2 me-1"></i> Simpan Poin Soal Ini
                                    </button>
                                </div>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.nilai-input').forEach(function(input) {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9.,]/g, '');
        });
    });
});
</script>
@endpush
@endsection
