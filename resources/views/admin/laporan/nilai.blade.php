@extends('layouts.app')

@section('title', 'Laporan Rekap Nilai Siswa')

@section('content')
<x-breadcrumb :items="[['label' => 'Laporan Nilai', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Rekapitulasi Nilai</h4>
        <p class="text-muted small mb-0">Rekapitulasi capaian nilai siswa per kelas dan mata pelajaran per semester dalam format PDF dan Excel.</p>
    </div>
    @if ($activeKelasId && isset($rekapData['rekap']) && count($rekapData['rekap']) > 0)
        <div class="d-flex gap-2">
            <a href="{{ route('admin.laporan.nilai.pdf', request()->query()) }}" class="btn btn-outline-danger btn-sm d-flex align-items-center gap-1">
                <i class="bi bi-file-earmark-pdf-fill"></i> Unduh PDF
            </a>
            <a href="{{ route('admin.laporan.nilai.excel', request()->query()) }}" class="btn btn-outline-success btn-sm d-flex align-items-center gap-1">
                <i class="bi bi-file-earmark-excel-fill"></i> Unduh Excel
            </a>
        </div>
    @endif
</div>

<x-card class="mb-4">
    <form method="GET" action="{{ route('admin.laporan.nilai') }}" class="row g-2">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Tahun Ajaran <span class="text-danger">*</span></label>
            <select name="tahun_ajaran_id" class="form-select form-select-sm" required onchange="this.form.submit()">
                @foreach ($tahunAjaranList as $ta)
                    <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                        TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">Rombel Kelas <span class="text-danger">*</span></label>
            <select name="kelas_id" class="form-select form-select-sm" required onchange="this.form.submit()">
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}" {{ $activeKelasId == $k->id ? 'selected' : '' }}>
                        {{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">Mata Pelajaran (Opsional)</label>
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
            <label class="form-label small fw-semibold">Siswa (Opsional)</label>
            <select name="siswa_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Siswa</option>
                @foreach ($siswaFilterList as $s)
                    <option value="{{ $s->id }}" {{ $selectedSiswaId == $s->id ? 'selected' : '' }}>
                        {{ $s->nip_nis }} - {{ $s->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>
</x-card>

<x-card>
    @if ($activeKelasId && isset($rekapData['rekap']) && count($rekapData['rekap']) > 0)
        @if ($selectedSiswa)
            <div class="alert alert-info py-2 px-3 small d-flex justify-content-between align-items-center mb-3">
                <div>
                    <i class="bi bi-person-badge me-1"></i> Menampilkan laporan nilai individual untuk siswa:
                    <strong>{{ $selectedSiswa->nip_nis }} — {{ $selectedSiswa->name }}</strong>
                </div>
                <a href="{{ route('admin.laporan.nilai', request()->except('siswa_id')) }}" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 11px;">
                    <i class="bi bi-x-circle me-1"></i> Reset Filter Siswa
                </a>
            </div>
        @endif
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light text-center">
                    <tr>
                        <th rowspan="2" style="width: 50px;">No</th>
                        <th rowspan="2" style="width: 120px;">NIS</th>
                        <th rowspan="2">Nama Siswa</th>
                        @foreach ($rekapData['pengajaranList'] as $p)
                            <th colspan="6">
                                <div>{{ $p->mataPelajaran->nama }}</div>
                                <div class="text-muted fw-normal" style="font-size: 11px;">
                                    Guru: {{ $p->guru?->name ?? '-' }}
                                </div>
                            </th>
                        @endforeach
                    </tr>
                    <tr style="font-size: 11px;">
                        @foreach ($rekapData['pengajaranList'] as $p)
                            <th>Tugas</th>
                            <th>Kuis</th>
                            <th>Harian</th>
                            <th>UTS</th>
                            <th>UAS</th>
                            <th class="table-primary text-primary fw-bold">Akhir</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rekapData['rekap'] as $r)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td class="text-center"><code>{{ $r['siswa']->nip_nis }}</code></td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $r['siswa']->name }}</div>
                            </td>
                            @foreach ($rekapData['pengajaranList'] as $p)
                                @php
                                    $score = $r['mapel_scores'][$p->id] ?? null;
                                @endphp
                                <td class="text-center small">{{ $score['avg_tugas'] ?? '-' }}</td>
                                <td class="text-center small">{{ $score['avg_kuis'] ?? '-' }}</td>
                                <td class="text-center small">{{ $score['harian'] ?? '-' }}</td>
                                <td class="text-center small">{{ $score['uts'] ?? '-' }}</td>
                                <td class="text-center small">{{ $score['uas'] ?? '-' }}</td>
                                <td class="text-center fw-bold table-light text-primary">
                                    {{ $score['akhir'] ?? '-' }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="text-center py-5 text-muted">
            <i class="bi bi-file-earmark-bar-graph fs-1 d-block mb-2 text-secondary"></i>
            @if ($activeKelasId)
                Tidak ada data nilai siswa yang ditemukan untuk kriteria filter yang dipilih.
            @else
                Silakan pilih tahun ajaran dan kelas untuk melihat laporan rekap nilai.
            @endif
        </div>
    @endif
</x-card>
@endsection
