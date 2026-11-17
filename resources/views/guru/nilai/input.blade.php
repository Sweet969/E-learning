@extends('layouts.app')

@section('title', 'Input Nilai Siswa')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Rekap Nilai', 'url' => route('guru.nilai.index', ['pengajaran_id' => $pengajaran->id])],
    ['label' => 'Input Nilai', 'url' => '']
]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Input / Perbarui Nilai Siswa</h4>
        <div class="text-muted small">
            Kelas {{ $pengajaran->kelas->nama_lengkap }} &bull; <strong>{{ $pengajaran->mataPelajaran->nama }}</strong>
        </div>
    </div>
    <div>
        <a href="{{ route('guru.nilai.index', ['pengajaran_id' => $pengajaran->id]) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Rekap
        </a>
    </div>
</div>

<x-card>
    <form action="{{ route('guru.nilai.simpan', $pengajaran) }}" method="POST">
        @csrf

        <div class="row g-3 mb-4 align-items-center bg-light p-3 rounded border">
            <div class="col-md-3">
                <label for="jenis" class="form-label fw-bold mb-0">Pilih Komponen Nilai:</label>
            </div>
            <div class="col-md-5">
                <select name="jenis" id="jenis" class="form-select @error('jenis') is-invalid @enderror" onchange="gantiKomponen(this.value)" required>
                    <option value="harian" {{ old('jenis', request('jenis', 'harian')) === 'harian' ? 'selected' : '' }}>Nilai Harian / Tugas Rutin</option>
                    <option value="uts" {{ old('jenis', request('jenis')) === 'uts' ? 'selected' : '' }}>Ujian Tengah Semester (UTS)</option>
                    <option value="uas" {{ old('jenis', request('jenis')) === 'uas' ? 'selected' : '' }}>Ujian Akhir Semester (UAS)</option>
                    <option value="akhir" {{ old('jenis', request('jenis')) === 'akhir' ? 'selected' : '' }}>Nilai Akhir Rapor (Manual)</option>
                </select>
                @error('jenis')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-4 text-muted small">
                *Masukkan nilai angka dalam rentang 0 sampai 100.
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th style="width: 140px;">Nilai (0 - 100)</th>
                        <th>Keterangan / Catatan (Opsional)</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $selectedJenis = old('jenis', request('jenis', 'harian'));
                    @endphp
                    @foreach ($siswaList as $s)
                        @php
                            $nilaiItem = $existingNilai->get($s->id)?->firstWhere('jenis', $selectedJenis);
                            $currentNilai = old("nilai.{$s->id}", $nilaiItem?->nilai);
                            $formattedNilai = $currentNilai;
                            if ($currentNilai !== null && $currentNilai !== '' && is_numeric(str_replace(',', '.', (string)$currentNilai))) {
                                $num = (float) str_replace(',', '.', (string)$currentNilai);
                                $formattedNilai = (floor($num) == $num) ? (int)$num : number_format(round($num, 2), 2, '.', '');
                            }
                            $currentKet = old("keterangan.{$s->id}", $nilaiItem?->keterangan);
                        @endphp
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td><code>{{ $s->nip_nis }}</code></td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $s->name }}</div>
                            </td>
                            <td>
                                <input type="text" inputmode="decimal" name="nilai[{{ $s->id }}]" class="form-control form-control-sm text-center fw-bold nilai-input" value="{{ $formattedNilai }}" placeholder="0 - 100" autocomplete="off">
                            </td>
                            <td>
                                <input type="text" name="keterangan[{{ $s->id }}]" class="form-control form-control-sm" value="{{ $currentKet }}" placeholder="Catatan capaian kompetensi...">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end gap-2 border-top pt-3 mt-4">
            <a href="{{ route('guru.nilai.index', ['pengajaran_id' => $pengajaran->id]) }}" class="btn btn-light">Batal</a>
            <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-save me-1"></i> Simpan Seluruh Nilai
            </button>
        </div>
    </form>
</x-card>

@push('scripts')
<script>
function gantiKomponen(jenis) {
    const url = new URL(window.location.href);
    url.searchParams.set('jenis', jenis);
    window.location.href = url.toString();
}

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
