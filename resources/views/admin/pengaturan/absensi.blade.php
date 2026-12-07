@extends('layouts.app')

@section('title', 'Pengaturan Batas Waktu Absensi')

@section('page-header')
<x-page-header
    title="Pengaturan Batas Waktu Absensi"
    subtitle="Kelola durasi toleransi pengisian dan perbaikan absensi siswa oleh guru setelah jadwal selesai."
    :breadcrumbs="[
        ['label' => 'Pengaturan', 'url' => ''],
        ['label' => 'Batas Waktu Absensi', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link active" href="{{ route('admin.pengaturan.absensi') }}"><i class="bi bi-clock-history me-1"></i> Absensi</a></li>
    <li class="nav-item"><a class="nav-link" href="{{ route('admin.pengaturan.penilaian') }}"><i class="bi bi-award me-1"></i> Penilaian &amp; Kuis</a></li>
</ul>

<div class="row row-cards">
    <div class="col-lg-7">
        <form method="POST" action="{{ route('admin.pengaturan.absensi.update') }}">
            @csrf
            @method('PUT')
            <x-form-section title="Toleransi Pengeditan Absensi Guru" icon="bi-clock-history">
                <div class="mb-3">
                    <label for="batas_edit_absensi_jam" class="form-label required">Durasi Toleransi Pengeditan Guru (Jam)</label>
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
                    <div class="form-hint">
                        Default sistem adalah <strong>12 jam</strong>. Batas minimum <strong>0 jam</strong> (terkunci tepat saat jadwal selesai) dan maksimum <strong>168 jam</strong> (7 hari).
                    </div>
                </div>

                <div class="alert alert-info mb-0 small">
                    <div class="d-flex">
                        <div><i class="bi bi-shield-check alert-icon me-2"></i></div>
                        <div>
                            <strong>Kebijakan Akademik:</strong> Batas pengeditan dihitung sejak waktu selesai jadwal pelajaran ditambah durasi toleransi (WIB). Setelah melewati tenggat, guru tidak dapat mengubah presensi pertemuan tersebut.
                        </div>
                    </div>
                </div>

                <x-slot:footer>
                    <span class="text-secondary small">Berlaku global untuk seluruh jadwal aktif.</span>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header py-2">
                <h3 class="card-title mb-0"><i class="bi bi-info-circle me-2 text-primary"></i>Simulasi Tenggat Waktu</h3>
            </div>
            <div class="list-group list-group-flush small">
                <div class="list-group-item">
                    <strong>Contoh Jadwal:</strong> Pertemuan selesai pukul <strong>10.00 WIB</strong>.
                </div>
                <div class="list-group-item">
                    <strong>Toleransi Saat Ini:</strong> {{ $batasEditAbsensiJam }} jam.
                </div>
                <div class="list-group-item">
                    <strong>Tenggat Akhir Guru:</strong>
                    @php
                        $jamContoh = (10 + (int) $batasEditAbsensiJam) % 24;
                        $hariBerikutnya = floor((10 + (int) $batasEditAbsensiJam) / 24);
                    @endphp
                    <strong>
                        {{ sprintf('%02d:00', $jamContoh) }} WIB
                        {{ $hariBerikutnya > 0 ? "(+$hariBerikutnya hari)" : '(hari yang sama)' }}
                    </strong>
                </div>
            </div>
            <div class="card-footer small text-secondary">
                Koreksi absensi setelah melewati batas waktu tetap dapat dilakukan Administrator melalui menu <strong>Absensi</strong>.
            </div>
        </div>
    </div>
</div>
@endsection
