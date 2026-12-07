@extends('layouts.app')

@section('title', 'Rekap Nilai Saya')

@section('page-header')
<x-page-header
    title="Rekapitulasi Nilai Akademik"
    subtitle="Pantau akumulasi nilai tugas, kuis online, dan nilai akhir per mata pelajaran pada semester aktif."
    :breadcrumbs="[['label' => 'Nilai Saya', 'url' => '']]"
>
    @if ($kelas)
        <x-slot:actions>
            <span class="badge bg-primary-lt text-primary py-2 px-3">
                <i class="bi bi-mortarboard me-1"></i> Kelas {{ $kelas->nama_lengkap }} (TA {{ $kelas->tahunAjaran->nama }})
            </span>
        </x-slot:actions>
    @endif
</x-page-header>
@endsection

@section('content')
@if (!$kelas)
    <div class="alert alert-warning">
        <div class="d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-4"></i>
            <div><strong>Anda belum ditempatkan pada kelas aktif.</strong></div>
        </div>
    </div>
@else
    <p class="small text-secondary mb-2">Angka kecil di bawah tiap komponen adalah kontribusi bobot terhadap nilai akhir. Nilai sementara menggunakan normalisasi bobot komponen yang sudah tersedia.</p>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Mata Pelajaran</th>
                        <th>Guru Pengampu</th>
                <th class="text-center">Tugas <small class="d-block text-secondary">{{ $weights['tugas'] ?? 20 }}%</small></th>
                <th class="text-center">Kuis <small class="d-block text-secondary">{{ $weights['kuis'] ?? 20 }}%</small></th>
                <th class="text-center">Harian <small class="d-block text-secondary">{{ $weights['harian'] ?? 20 }}%</small></th>
                <th class="text-center">UTS <small class="d-block text-secondary">{{ $weights['uts'] ?? 20 }}%</small></th>
                <th class="text-center">UAS <small class="d-block text-secondary">{{ $weights['uas'] ?? 20 }}%</small></th>
                        <th class="text-center">Nilai Akhir</th>
                        <th class="text-center">Predikat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mapelScores as $ms)
                        @php
                            $akhir = $ms['akhir'] ?? null;
                            $predikat = '—';
                            if ($akhir !== null) {
                                if ($akhir >= 85) $predikat = 'A';
                                elseif ($akhir >= 75) $predikat = 'B';
                                elseif ($akhir >= 60) $predikat = 'C';
                                else $predikat = 'D';
                            }
                        @endphp
                        <tr>
                            <td class="text-secondary">{{ $loop->iteration }}</td>
                            <td class="fw-semibold text-body">{{ $ms['mapel_nama'] }}</td>
                            <td class="text-secondary small">{{ $ms['pengajaran']->guru->name }}</td>
                            <td class="text-center">
                                @if ($ms['avg_tugas'] !== null)
                                    <span class="badge bg-light text-dark border">{{ $ms['avg_tugas'] }}</span>
                                    <small class="d-block text-secondary">Kontribusi {{ $ms['breakdown']['tugas']['weighted_contribution'] ?? '—' }}</small>
                                @else
                                    <span class="text-secondary small">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($ms['avg_kuis'] !== null)
                                    <span class="badge bg-light text-dark border">{{ $ms['avg_kuis'] }}</span>
                                    <small class="d-block text-secondary">Kontribusi {{ $ms['breakdown']['kuis']['weighted_contribution'] ?? '—' }}</small>
                                @else
                                    <span class="text-secondary small">-</span>
                                @endif
                            </td>
                            <td class="text-center">{{ $ms['harian'] ?? '-' }}<small class="d-block text-secondary">{{ $ms['breakdown']['harian']['weighted_contribution'] ?? '' }}</small></td>
                            <td class="text-center">{{ $ms['uts'] ?? '-' }}<small class="d-block text-secondary">{{ $ms['breakdown']['uts']['weighted_contribution'] ?? '' }}</small></td>
                            <td class="text-center">{{ $ms['uas'] ?? '-' }}<small class="d-block text-secondary">{{ $ms['breakdown']['uas']['weighted_contribution'] ?? '' }}</small></td>
                            <td class="text-center">
                                @if ($akhir !== null)
                                    <span class="badge bg-success text-white fw-semibold px-2">{{ $akhir }}</span>
                                    <small class="d-block text-secondary">Bobot tersedia {{ $ms['weight_used'] ?? 100 }}%</small>
                                    @if (!empty($ms['final_is_manual']))<small class="d-block text-warning">Nilai akhir diinput manual</small>@endif
                                @else
                                    <span class="text-secondary small">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($predikat === 'A')
                                    <span class="badge bg-success-lt text-success fw-bold">{{ $predikat }}</span>
                                @elseif ($predikat === 'B')
                                    <span class="badge bg-primary-lt text-primary fw-bold">{{ $predikat }}</span>
                                @elseif ($predikat === 'C')
                                    <span class="badge bg-warning-lt text-warning fw-bold">{{ $predikat }}</span>
                                @elseif ($predikat === 'D')
                                    <span class="badge bg-danger-lt text-danger fw-bold">{{ $predikat }}</span>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                <x-empty-state icon="bi-award" title="Belum ada mata pelajaran terdaftar untuk kelas Anda." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
