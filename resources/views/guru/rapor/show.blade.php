@extends('layouts.app')

@section('title', 'Rapor ' . $siswa->name)

@section('page-header')
<x-page-header
    title="Rapor Siswa"
    subtitle="{{ $siswa->name }} (NIS: {{ $siswa->nip_nis }}) — {{ $kelas->nama_lengkap }}"
    :breadcrumbs="[
        ['label' => 'E-Rapor', 'url' => route('guru.rapor.index')],
        ['label' => $siswa->name, 'url' => ''],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('guru.rapor.cetak', $siswa) }}" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
@php
    $absensi = $rapor['absensi'];
    $persen = $absensi['persentase'];
@endphp

<div class="card mb-3">
    <div class="card-header py-2">
        <h3 class="card-title mb-0">Capaian Nilai per Mata Pelajaran</h3>
    </div>
    <div class="card-body py-2 small text-secondary">Angka kecil di bawah komponen menunjukkan kontribusi berbobot. Nilai sementara dinormalisasi dari bobot yang sudah tersedia.</div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>Mata Pelajaran</th>
                    <th>Guru</th>
                    <th class="text-center">Tugas<br><small>{{ $rapor['weights']['tugas'] ?? 20 }}%</small></th>
                    <th class="text-center">Kuis<br><small>{{ $rapor['weights']['kuis'] ?? 20 }}%</small></th>
                    <th class="text-center">Harian<br><small>{{ $rapor['weights']['harian'] ?? 20 }}%</small></th>
                    <th class="text-center">UTS<br><small>{{ $rapor['weights']['uts'] ?? 20 }}%</small></th>
                    <th class="text-center">UAS<br><small>{{ $rapor['weights']['uas'] ?? 20 }}%</small></th>
                    <th class="text-center">Nilai Akhir</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rapor['pengajaranList'] as $p)
                    @php
                        $score = $rapor['mapelScores'][$p->id] ?? null;
                    @endphp
                    <tr>
                        <td class="fw-semibold text-body">{{ $p->mataPelajaran->nama }}</td>
                        <td class="text-secondary small">{{ $p->guru?->name ?? '-' }}</td>
                        <td class="text-center">{{ $score['avg_tugas'] ?? '-' }}<small class="d-block text-secondary">{{ $score['breakdown']['tugas']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                        <td class="text-center">{{ $score['avg_kuis'] ?? '-' }}<small class="d-block text-secondary">{{ $score['breakdown']['kuis']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                        <td class="text-center">{{ $score['harian'] ?? '-' }}<small class="d-block text-secondary">{{ $score['breakdown']['harian']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                        <td class="text-center">{{ $score['uts'] ?? '-' }}<small class="d-block text-secondary">{{ $score['breakdown']['uts']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                        <td class="text-center">{{ $score['uas'] ?? '-' }}<small class="d-block text-secondary">{{ $score['breakdown']['uas']['weighted_contribution'] ?? '' }} kontribusi</small></td>
                        <td class="text-center fw-bold text-primary">{{ $score['akhir'] ?? '-' }}<small class="d-block text-secondary">Bobot: {{ $score['weight_used'] ?? 0 }}%</small>@if (!empty($score['final_is_manual']))<small class="d-block text-warning">Input manual</small>@endif</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-empty-state icon="bi-journals" title="Belum ada mata pelajaran pada rombel ini." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="row row-cards mb-3">
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header py-2">
                <h3 class="card-title mb-0">Rekap Kehadiran</h3>
            </div>
            <div class="card-body">
                <div class="row text-center g-2">
                    <div class="col-3"><div class="small text-secondary">Hadir</div><div class="fw-bold fs-3 text-success">{{ $absensi['hadir'] }}</div></div>
                    <div class="col-3"><div class="small text-secondary">Izin</div><div class="fw-bold fs-3 text-info">{{ $absensi['izin'] }}</div></div>
                    <div class="col-3"><div class="small text-secondary">Sakit</div><div class="fw-bold fs-3 text-warning">{{ $absensi['sakit'] }}</div></div>
                    <div class="col-3"><div class="small text-secondary">Alpa</div><div class="fw-bold fs-3 text-danger">{{ $absensi['alpa'] }}</div></div>
                </div>
                <div class="mt-3 small text-secondary d-flex justify-content-between">
                    <span>Kehadiran {{ $persen }}% dari {{ $absensi['total'] }} pertemuan terdata</span>
                    <span>Total pertemuan: {{ $rapor['totalPertemuan'] }}</span>
                </div>
                <div class="progress progress-sm mt-2">
                    <div class="progress-bar {{ $persen >= 75 ? 'bg-success' : ($persen >= 50 ? 'bg-warning' : 'bg-danger') }}"
                         role="progressbar"
                         style="width: {{ $persen }}%;"
                         aria-valuenow="{{ $persen }}"
                         aria-valuemin="0"
                         aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header py-2">
                <h3 class="card-title mb-0">Keterangan Wali Kelas</h3>
            </div>
            <form method="POST" action="{{ route('guru.rapor.catatan', $siswa) }}" class="card-body d-flex flex-column">
                @csrf
                @method('PUT')
                <label class="form-label" for="catatan">Catatan untuk rapor siswa</label>
                <textarea
                    id="catatan"
                    name="catatan"
                    rows="6"
                    maxlength="1000"
                    class="form-control @error('catatan') is-invalid @enderror"
                    placeholder="Tuliskan perkembangan, sikap, dan saran untuk siswa pada semester ini."
                >{{ old('catatan', $catatan?->catatan) }}</textarea>
                @error('catatan')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <span class="small text-secondary">
                        @if ($catatan?->updated_at)
                            Terakhir diperbarui {{ $catatan->updated_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                        @else
                            Belum ada keterangan tersimpan
                        @endif
                    </span>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan Keterangan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
