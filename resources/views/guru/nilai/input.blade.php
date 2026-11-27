@extends('layouts.app')

@section('title', 'Input Nilai Siswa')

@section('page-header')
<x-page-header
    title="Input / Perbarui Nilai Siswa"
    subtitle="Kelas {{ $pengajaran->kelas->nama_lengkap }} • {{ $pengajaran->mataPelajaran->nama }}"
    :breadcrumbs="[
        ['label' => 'Rekap Nilai', 'url' => route('guru.nilai.index', ['pengajaran_id' => $pengajaran->id])],
        ['label' => 'Input Nilai', 'url' => ''],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('guru.nilai.index', ['pengajaran_id' => $pengajaran->id]) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Rekap
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<div class="card">
    <form action="{{ route('guru.nilai.simpan', $pengajaran) }}" method="POST">
        @csrf

        <div class="card-header bg-light d-flex flex-wrap align-items-center justify-content-between gap-3 py-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <label for="jenis" class="form-label fw-semibold mb-0">Komponen Nilai:</label>
                <select name="jenis" id="jenis" class="form-select form-select-sm w-auto @error('jenis') is-invalid @enderror" onchange="gantiKomponen(this.value)" required>
                    <option value="harian" {{ old('jenis', request('jenis', 'harian')) === 'harian' ? 'selected' : '' }}>Nilai Harian / Tugas Rutin</option>
                    <option value="uts" {{ old('jenis', request('jenis')) === 'uts' ? 'selected' : '' }}>Ujian Tengah Semester (UTS)</option>
                    <option value="uas" {{ old('jenis', request('jenis')) === 'uas' ? 'selected' : '' }}>Ujian Akhir Semester (UAS)</option>
                    <option value="akhir" {{ old('jenis', request('jenis')) === 'akhir' ? 'selected' : '' }}>Nilai Akhir Rapor (Manual)</option>
                </select>
                @error('jenis')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="text-secondary small">Masukkan angka dalam rentang 0 sampai 100.</div>
        </div>

        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th style="width: 150px;">Nilai (0 - 100)</th>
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
                            <td class="text-secondary">{{ $loop->iteration }}</td>
                            <td><span class="badge bg-light text-dark border font-monospace">{{ $s->nip_nis }}</span></td>
                            <td class="fw-semibold text-body">{{ $s->name }}</td>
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

        <div class="card-footer d-flex justify-content-end gap-2">
            <a href="{{ route('guru.nilai.index', ['pengajaran_id' => $pengajaran->id]) }}" class="btn btn-outline-secondary btn-sm">Batal</a>
            <button type="submit" class="btn btn-primary btn-sm px-4">
                <i class="bi bi-save me-1"></i> Simpan Seluruh Nilai
            </button>
        </div>
    </form>
</div>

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
