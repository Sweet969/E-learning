@extends('layouts.app')

@section('title', 'Rekapitulasi Nilai Siswa')

@section('page-header')
<x-page-header
    title="Rekapitulasi Nilai Siswa"
    subtitle="Pantau nilai tugas, kuis online, serta input nilai harian, UTS, UAS, dan nilai akhir siswa."
    :breadcrumbs="[['label' => 'Rekap Nilai', 'url' => '']]"
>
    @if ($selectedPengajaran)
        <x-slot:actions>
            <a href="{{ route('guru.nilai.input', $selectedPengajaran) }}" class="btn btn-primary btn-sm">
                <i class="bi bi-pencil-square me-1"></i> Input / Edit Nilai Manual
            </a>
        </x-slot:actions>
    @endif
</x-page-header>
@endsection

@section('content')
<p class="small text-secondary mb-2">Angka kecil di bawah komponen adalah kontribusi berbobot. Nilai akhir dihitung dari bobot komponen yang sudah tersedia dan dinormalisasi sementara.</p>
<x-toolbar :action="route('guru.nilai.index')">
    <div class="col-md-5">
        <label class="form-label small text-secondary mb-1">Kelas &amp; Mata Pelajaran</label>
        <select name="pengajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach ($pengajaranList as $p)
                <option value="{{ $p->id }}" {{ $selectedPengajaran?->id == $p->id ? 'selected' : '' }}>
                    Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                </option>
            @endforeach
        </select>
    </div>
</x-toolbar>

<div class="card">
    @if ($selectedPengajaran && isset($rekapData['rekap']))
        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th class="text-center">Tugas <small class="d-block text-secondary">{{ $rekapData['weights']['tugas'] ?? 20 }}%</small></th>
                        <th class="text-center">Kuis <small class="d-block text-secondary">{{ $rekapData['weights']['kuis'] ?? 20 }}%</small></th>
                        <th class="text-center">Harian <small class="d-block text-secondary">{{ $rekapData['weights']['harian'] ?? 20 }}%</small></th>
                        <th class="text-center">UTS <small class="d-block text-secondary">{{ $rekapData['weights']['uts'] ?? 20 }}%</small></th>
                        <th class="text-center">UAS <small class="d-block text-secondary">{{ $rekapData['weights']['uas'] ?? 20 }}%</small></th>
                        <th class="text-center">Nilai Akhir</th>
                        <th class="text-center">Predikat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rekapData['rekap'] as $r)
                        @php
                            $scores = $r['mapel_scores'][$selectedPengajaran->id] ?? null;
                            $akhir = $scores['akhir'] ?? null;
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
                            <td><span class="badge bg-light text-dark border font-monospace">{{ $r['siswa']->nip_nis }}</span></td>
                            <td class="fw-semibold text-body">{{ $r['siswa']->name }}</td>
                            <td class="text-center">
                                @if (isset($scores['avg_tugas']) && $scores['avg_tugas'] !== null)
                                    <span class="badge bg-light text-dark border">{{ $scores['avg_tugas'] }}</span>
                                    <small class="d-block text-secondary">{{ $scores['breakdown']['tugas']['weighted_contribution'] ?? '—' }} kontribusi</small>
                                @else
                                    <span class="text-secondary small">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if (isset($scores['avg_kuis']) && $scores['avg_kuis'] !== null)
                                    <span class="badge bg-light text-dark border">{{ $scores['avg_kuis'] }}</span>
                                    <small class="d-block text-secondary">{{ $scores['breakdown']['kuis']['weighted_contribution'] ?? '—' }} kontribusi</small>
                                @else
                                    <span class="text-secondary small">-</span>
                                @endif
                            </td>
                            <td class="text-center">{{ $scores['harian'] ?? '-' }}<small class="d-block text-secondary">{{ $scores['breakdown']['harian']['weighted_contribution'] ?? '' }}</small></td>
                            <td class="text-center">{{ $scores['uts'] ?? '-' }}<small class="d-block text-secondary">{{ $scores['breakdown']['uts']['weighted_contribution'] ?? '' }}</small></td>
                            <td class="text-center">{{ $scores['uas'] ?? '-' }}<small class="d-block text-secondary">{{ $scores['breakdown']['uas']['weighted_contribution'] ?? '' }}</small></td>
                            <td class="text-center">
                                @if ($akhir !== null)
                                    <span class="badge bg-primary text-white fw-semibold px-2">{{ $akhir }}</span>
                                    <small class="d-block text-secondary">Bobot tersedia {{ $scores['weight_used'] ?? 100 }}%</small>
                                    @if (!empty($scores['final_is_manual']))<small class="d-block text-warning">Input akhir manual</small>@endif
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
                                <x-empty-state icon="bi-people" title="Tidak ada siswa terdaftar dalam kelas ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <x-empty-state
            icon="bi-file-earmark-bar-graph"
            title="Pilih Kelas & Mata Pelajaran"
            subtitle="Pilih rombel kelas dan mata pelajaran untuk menampilkan rekapitulasi nilai."
        />
    @endif
</div>
@endsection
