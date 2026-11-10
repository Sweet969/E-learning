@extends('layouts.app')

@section('title', 'Rekap Nilai Saya')

@section('content')
<x-breadcrumb :items="[['label' => 'Nilai Saya', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Rekapitulasi Nilai Akademik</h4>
        <p class="text-muted small mb-0">Pantau akumulasi nilai tugas, kuis online, dan nilai akhir per mata pelajaran pada semester aktif.</p>
    </div>
    @if ($kelas)
        <div class="badge bg-primary fs-6 py-2 px-3">
            <i class="bi bi-mortarboard me-1"></i> Kelas {{ $kelas->nama_lengkap }} (TA {{ $kelas->tahunAjaran->nama }})
        </div>
    @endif
</div>

@if (!$kelas)
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
        <div>
            <strong>Anda belum ditempatkan pada kelas aktif!</strong>
        </div>
    </div>
@else
    <x-card>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>Mata Pelajaran</th>
                        <th>Guru Pengampu</th>
                        <th class="text-center">Rata Tugas</th>
                        <th class="text-center">Rata Kuis</th>
                        <th class="text-center">Harian</th>
                        <th class="text-center">UTS</th>
                        <th class="text-center">UAS</th>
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
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $ms['mapel_nama'] }}</div>
                            </td>
                            <td>
                                <div class="text-muted small">{{ $ms['pengajaran']->guru->name }}</div>
                            </td>
                            <td class="text-center">
                                @if ($ms['avg_tugas'] !== null)
                                    <span class="badge bg-light text-dark border">{{ $ms['avg_tugas'] }}</span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($ms['avg_kuis'] !== null)
                                    <span class="badge bg-light text-dark border">{{ $ms['avg_kuis'] }}</span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-center">{{ $ms['harian'] ?? '-' }}</td>
                            <td class="text-center">{{ $ms['uts'] ?? '-' }}</td>
                            <td class="text-center">{{ $ms['uas'] ?? '-' }}</td>
                            <td class="text-center">
                                @if ($akhir !== null)
                                    <span class="badge bg-success fs-6 py-1 px-2">{{ $akhir }}</span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($predikat === 'A')
                                    <span class="badge bg-success">{{ $predikat }}</span>
                                @elseif ($predikat === 'B')
                                    <span class="badge bg-primary">{{ $predikat }}</span>
                                @elseif ($predikat === 'C')
                                    <span class="badge bg-warning text-dark">{{ $predikat }}</span>
                                @elseif ($predikat === 'D')
                                    <span class="badge bg-danger">{{ $predikat }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-award fs-1 d-block mb-2 text-secondary"></i>
                                Belum ada mata pelajaran terdaftar untuk kelas Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
@endif
@endsection
