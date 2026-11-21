@extends('layouts.app')

@section('title', 'Pengaturan Batas Waktu Absensi')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Pengaturan', 'url' => ''],
    ['label' => 'Batas Waktu Absensi', 'url' => '']
]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Pengaturan Batas Waktu Absensi</h4>
        <p class="text-muted small mb-0">Kelola durasi toleransi pengisian dan perbaikan absensi siswa oleh guru setelah jam jadwal pelajaran berakhir.</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-7">
        <x-card title="Konfigurasi Toleransi Pengeditan Absensi Guru" icon="bi-clock-history">
            <form method="POST" action="{{ route('admin.pengaturan.absensi.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="batas_edit_absensi_jam" class="form-label fw-semibold">
                        Durasi Toleransi Pengeditan Guru (Jam) <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <input type="number"
                               name="batas_edit_absensi_jam"
                               id="batas_edit_absensi_jam"
                               class="form-control @error('batas_edit_absensi_jam') is-invalid @enderror"
                               value="{{ old('batas_edit_absensi_jam', $batasEditAbsensiJam) }}"
                               min="0"
                               max="168"
                               step="1"
                               required>
                        <span class="input-group-text">Jam</span>
                        @error('batas_edit_absensi_jam')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-text mt-2">
                        <i class="bi bi-info-circle me-1"></i>
                        Default sistem adalah <strong>12 jam</strong>. Batas minimum adalah <strong>0 jam</strong> (terkunci tepat saat jadwal selesai) dan maksimum <strong>168 jam</strong> (7 hari).
                    </div>
                </div>

                <div class="alert alert-info d-flex align-items-start gap-2 py-2 small mb-4">
                    <i class="bi bi-shield-check fs-5 flex-shrink-0 text-info"></i>
                    <div>
                        <strong>Catatan Kebijakan Akademik:</strong>
                        Perhitungan deadline menggunakan rumus <code>waktu_selesai_jadwal + batas_toleransi</code> (zona waktu <code>Asia/Jakarta / WIB</code>).
                        Setelah melewati tenggat ini, guru tidak lagi dapat mengisi maupun memodifikasi data presensi pada pertemuan tersebut.
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <button type="submit" class="btn btn-primary btn-sm px-3">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </x-card>
    </div>

    <div class="col-lg-5">
        <x-card title="Informasi Batas Toleransi" icon="bi-question-circle">
            <h6 class="fw-bold mb-2">Simulasi Tenggat Waktu Absensi:</h6>
            <ul class="list-group list-group-flush small mb-3">
                <li class="list-group-item px-0">
                    <strong>Contoh Jadwal:</strong> Pertemuan selesai pukul <strong>10.00 WIB</strong>.
                </li>
                <li class="list-group-item px-0">
                    <strong>Toleransi Saat Ini:</strong> {{ $batasEditAbsensiJam }} jam.
                </li>
                <li class="list-group-item px-0">
                    <strong>Tenggat Akhir Guru:</strong> Pukul
                    <strong>
                        @php
                            $jamContoh = (10 + (int) $batasEditAbsensiJam) % 24;
                            $hariBerikutnya = floor((10 + (int) $batasEditAbsensiJam) / 24);
                        @endphp
                        {{ sprintf('%02d:00', $jamContoh) }} WIB
                        @if ($hariBerikutnya > 0)
                            (+{{ $hariBerikutnya }} hari)
                        @else
                            (hari yang sama)
                        @endif
                    </strong>
                </li>
            </ul>
            <p class="text-muted small mb-0">
                <i class="bi bi-exclamation-triangle text-warning me-1"></i>
                Koreksi absensi setelah melewati batas waktu tetap dapat dilakukan oleh Administrator melalui menu <strong>Laporan &gt; Absensi</strong>.
            </p>
        </x-card>
    </div>
</div>
@endsection
