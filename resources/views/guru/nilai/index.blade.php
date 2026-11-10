@extends('layouts.app')

@section('title', 'Rekapitulasi Nilai Siswa')

@section('content')
<x-breadcrumb :items="[['label' => 'Rekap Nilai', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Rekapitulasi Nilai Siswa</h4>
        <p class="text-muted small mb-0">Pantau nilai tugas, kuis online, serta input nilai harian, UTS, UAS, dan nilai akhir siswa.</p>
    </div>
    @if ($selectedPengajaran)
        <div>
            <a href="{{ route('guru.nilai.input', $selectedPengajaran) }}" class="btn btn-primary">
                <i class="bi bi-pencil-square me-1"></i> Input / Edit Nilai Manual
            </a>
        </div>
    @endif
</div>

<x-card>
    <form method="GET" action="{{ route('guru.nilai.index') }}" class="row g-2 mb-3">
        <div class="col-md-5">
            <select name="pengajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach ($pengajaranList as $p)
                    <option value="{{ $p->id }}" {{ $selectedPengajaran?->id == $p->id ? 'selected' : '' }}>
                        Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>

    @if ($selectedPengajaran && isset($rekapData['rekap']))
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th class="text-center">Rata Tugas</th>
                        <th class="text-center">Rata Kuis</th>
                        <th class="text-center">Nilai Harian</th>
                        <th class="text-center">UTS</th>
                        <th class="text-center">UAS</th>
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
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td><code>{{ $r['siswa']->nip_nis }}</code></td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $r['siswa']->name }}</div>
                            </td>
                            <td class="text-center">
                                @if (isset($scores['avg_tugas']) && $scores['avg_tugas'] !== null)
                                    <span class="badge bg-light text-dark border">{{ $scores['avg_tugas'] }}</span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if (isset($scores['avg_kuis']) && $scores['avg_kuis'] !== null)
                                    <span class="badge bg-light text-dark border">{{ $scores['avg_kuis'] }}</span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                {{ $scores['harian'] ?? '-' }}
                            </td>
                            <td class="text-center">
                                {{ $scores['uts'] ?? '-' }}
                            </td>
                            <td class="text-center">
                                {{ $scores['uas'] ?? '-' }}
                            </td>
                            <td class="text-center">
                                @if ($akhir !== null)
                                    <span class="badge bg-primary fs-6 py-1 px-2">{{ $akhir }}</span>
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
                            <td colspan="10" class="text-center py-4 text-muted">
                                Tidak ada siswa terdaftar dalam kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="text-center py-5 text-muted">
            <i class="bi bi-file-earmark-bar-graph fs-1 d-block mb-2 text-secondary"></i>
            Silakan pilih rombel kelas & mata pelajaran untuk menampilkan rekapitulasi nilai.
        </div>
    @endif
</x-card>
@endsection
