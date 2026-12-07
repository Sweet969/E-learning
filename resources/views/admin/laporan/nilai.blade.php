@extends('layouts.app')

@section('title', 'Laporan Rekap Nilai Siswa')

@section('page-header')
<x-page-header
    title="Laporan Rekapitulasi Nilai"
    subtitle="Rekapitulasi capaian nilai siswa per kelas dan mata pelajaran dalam format PDF dan Excel."
    :breadcrumbs="[['label' => 'Laporan Nilai', 'url' => '']]"
>
    @if ($activeKelasId && isset($rekapData['rekap']) && count($rekapData['rekap']) > 0)
        @php
            $exportNilaiParams = array_merge(request()->query(), [
                'tahun_ajaran_id' => $selectedTahunId,
                'kelas_id'        => $activeKelasId,
            ]);
        @endphp
        <x-slot:actions>
            <a href="{{ route('admin.laporan.nilai.pdf', $exportNilaiParams) }}" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
            </a>
            <a href="{{ route('admin.laporan.nilai.excel', $exportNilaiParams) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-excel me-1"></i> Unduh Excel
            </a>
        </x-slot:actions>
    @endif
</x-page-header>
@endsection

@section('content')
<x-toolbar :action="route('admin.laporan.nilai')">
    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Tahun Ajaran <span class="text-danger">*</span></label>
        <select name="tahun_ajaran_id" class="form-select form-select-sm" required onchange="this.form.submit()">
            @foreach ($tahunAjaranList as $ta)
                <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                    TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★' : '' }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Rombel Kelas <span class="text-danger">*</span></label>
        <select name="kelas_id" class="form-select form-select-sm" required onchange="this.form.submit()">
            @foreach ($kelasList as $k)
                <option value="{{ $k->id }}" {{ $activeKelasId == $k->id ? 'selected' : '' }}>
                    {{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Mata Pelajaran</label>
        <select name="pengajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Mata Pelajaran</option>
            @foreach ($pengajaranList as $p)
                <option value="{{ $p->id }}" {{ $selectedPengajaranId == $p->id ? 'selected' : '' }}>
                    {{ $p->mataPelajaran->nama }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Siswa</label>
        <select name="siswa_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Siswa</option>
            @foreach ($siswaFilterList as $s)
                <option value="{{ $s->id }}" {{ $selectedSiswaId == $s->id ? 'selected' : '' }}>
                    {{ $s->nip_nis }} - {{ $s->name }}
                </option>
            @endforeach
        </select>
    </div>
</x-toolbar>

<div class="card">
    @if ($activeKelasId && isset($rekapData['rekap']) && count($rekapData['rekap']) > 0)
        @if ($selectedSiswa)
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <div class="small">
                    <i class="bi bi-person-badge me-1 text-primary"></i> Laporan nilai individual:
                    <strong>{{ $selectedSiswa->nip_nis }} — {{ $selectedSiswa->name }}</strong>
                </div>
                <a href="{{ route('admin.laporan.nilai', request()->except('siswa_id')) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-x-circle me-1"></i> Reset Filter Siswa
                </a>
            </div>
        @endif
        <div class="card-body py-2 small text-secondary">Komponen menampilkan skor dan kontribusi bobotnya; nilai sementara dinormalisasi dari komponen yang sudah tersedia.</div>
        <div class="table-responsive">
            <table class="table table-vcenter table-bordered card-table table-hover">
                <thead class="text-center">
                    <tr>
                        <th rowspan="2" style="width: 50px;">No</th>
                        <th rowspan="2" style="width: 110px;">NIS</th>
                        <th rowspan="2" class="text-start">Nama Siswa</th>
                        @foreach ($rekapData['pengajaranList'] as $p)
                            <th colspan="6">
                                <div>{{ $p->mataPelajaran->nama }}</div>
                                <div class="text-secondary fw-normal small">Guru: {{ $p->guru?->name ?? '-' }}</div>
                            </th>
                        @endforeach
                    </tr>
                    <tr class="small">
                        @foreach ($rekapData['pengajaranList'] as $p)
                            <th>Tugas<br><small>{{ $rekapData['weights']['tugas'] ?? 20 }}%</small></th>
                            <th>Kuis<br><small>{{ $rekapData['weights']['kuis'] ?? 20 }}%</small></th>
                            <th>Harian<br><small>{{ $rekapData['weights']['harian'] ?? 20 }}%</small></th>
                            <th>UTS<br><small>{{ $rekapData['weights']['uts'] ?? 20 }}%</small></th>
                            <th>UAS<br><small>{{ $rekapData['weights']['uas'] ?? 20 }}%</small></th>
                            <th class="text-primary fw-bold">Akhir</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rekapData['rekap'] as $r)
                        <tr>
                            <td class="text-center text-secondary">{{ $loop->iteration }}</td>
                            <td class="text-center"><span class="badge bg-light text-dark border font-monospace">{{ $r['siswa']->nip_nis }}</span></td>
                            <td class="fw-semibold text-body">{{ $r['siswa']->name }}</td>
                            @foreach ($rekapData['pengajaranList'] as $p)
                                @php
                                    $score = $r['mapel_scores'][$p->id] ?? null;
                                @endphp
                                <td class="text-center small">{{ $score['avg_tugas'] ?? '-' }}<br><small class="text-secondary">{{ $score['breakdown']['tugas']['weighted_contribution'] ?? '' }}</small></td>
                                <td class="text-center small">{{ $score['avg_kuis'] ?? '-' }}<br><small class="text-secondary">{{ $score['breakdown']['kuis']['weighted_contribution'] ?? '' }}</small></td>
                                <td class="text-center small">{{ $score['harian'] ?? '-' }}<br><small class="text-secondary">{{ $score['breakdown']['harian']['weighted_contribution'] ?? '' }}</small></td>
                                <td class="text-center small">{{ $score['uts'] ?? '-' }}<br><small class="text-secondary">{{ $score['breakdown']['uts']['weighted_contribution'] ?? '' }}</small></td>
                                <td class="text-center small">{{ $score['uas'] ?? '-' }}<br><small class="text-secondary">{{ $score['breakdown']['uas']['weighted_contribution'] ?? '' }}</small></td>
                                <td class="text-center fw-bold text-primary bg-light">{{ $score['akhir'] ?? '-' }}@if (!empty($score['final_is_manual']))<br><small class="text-warning">Manual</small>@else<br><small class="text-secondary">Bobot {{ $score['weight_used'] ?? 0 }}%</small>@endif</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <x-empty-state
            icon="bi-file-earmark-bar-graph"
            :title="$activeKelasId ? 'Tidak ada data nilai siswa yang ditemukan' : 'Pilih tahun ajaran dan kelas'"
            :subtitle="$activeKelasId ? 'Tidak ada data nilai siswa yang ditemukan untuk kriteria filter yang dipilih.' : 'Silakan pilih tahun ajaran dan kelas untuk menampilkan rekap nilai.'"
        />
    @endif
</div>
@endsection
