@extends('layouts.app')

@section('title', 'Laporan Rekap Absensi Siswa')

@section('content')
<x-breadcrumb :items="[['label' => 'Laporan Absensi', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Rekapitulasi Presensi</h4>
        <p class="text-muted small mb-0">Pantau dan unduh rekapitulasi kehadiran seluruh siswa dalam format PDF dan Excel.</p>
    </div>
    @if ($selectedTahunId && ($dataLaporan['rekap'] instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $dataLaporan['rekap']->total() > 0 : count($dataLaporan['rekap']) > 0))
        <div class="d-flex gap-2">
            <a href="{{ route('admin.laporan.absensi.pdf', request()->except('page')) }}" class="btn btn-outline-danger btn-sm d-flex align-items-center gap-1">
                <i class="bi bi-file-earmark-pdf-fill"></i> Unduh PDF
            </a>
            <a href="{{ route('admin.laporan.absensi.excel', request()->except('page')) }}" class="btn btn-outline-success btn-sm d-flex align-items-center gap-1">
                <i class="bi bi-file-earmark-excel-fill"></i> Unduh Excel
            </a>
        </div>
    @endif
</div>

<x-card class="mb-4">
    <form method="GET" action="{{ route('admin.laporan.absensi') }}" class="row g-2">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Tahun Ajaran <span class="text-danger">*</span></label>
            <select name="tahun_ajaran_id" class="form-select form-select-sm" required>
                <option value="">-- Pilih Tahun Ajaran --</option>
                @foreach ($tahunAjaranList as $ta)
                    <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                        TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">Rombel Kelas</label>
            <select name="kelas_id" class="form-select form-select-sm">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>
                        {{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <label class="form-label small fw-semibold">Mata Pelajaran</label>
            <select name="mata_pelajaran_id" class="form-select form-select-sm">
                <option value="">Semua Mapel</option>
                @foreach ($mapelList as $m)
                    <option value="{{ $m->id }}" {{ $selectedMapelId == $m->id ? 'selected' : '' }}>
                        {{ $m->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <label class="form-label small fw-semibold">Dari Tanggal</label>
            <input type="date" name="tanggal_mulai" class="form-control form-control-sm @error('tanggal_mulai') is-invalid @enderror" value="{{ old('tanggal_mulai', $tanggalMulai) }}">
            @error('tanggal_mulai')
                <div class="invalid-feedback d-block small" style="font-size: 11px;">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-2">
            <label class="form-label small fw-semibold">Sampai Tanggal</label>
            <div class="d-flex gap-1">
                <input type="date" name="tanggal_selesai" class="form-control form-control-sm @error('tanggal_selesai') is-invalid @enderror" value="{{ old('tanggal_selesai', $tanggalSelesai) }}">
                <button type="submit" class="btn btn-primary btn-sm px-3" title="Terapkan Filter">
                    <i class="bi bi-filter"></i>
                </button>
                @if ($selectedKelasId || $selectedMapelId || $tanggalMulai || $tanggalSelesai || (isset($tahunAjaranAktif) && $selectedTahunId != $tahunAjaranAktif?->id))
                    <a href="{{ route('admin.laporan.absensi') }}" class="btn btn-outline-secondary btn-sm px-2" title="Reset Filter">
                        <i class="bi bi-x-circle"></i>
                    </a>
                @endif
            </div>
            @error('tanggal_selesai')
                <div class="invalid-feedback d-block small" style="font-size: 11px;">{{ $message }}</div>
            @enderror
        </div>
    </form>
</x-card>

<x-card title="Rekapitulasi Kehadiran Siswa (Total: {{ $dataLaporan['total_pertemuan'] }} Pertemuan Terjadwal)" icon="bi-table">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th style="width: 120px;">NIS</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th class="text-center text-success" style="width: 80px;">Hadir</th>
                    <th class="text-center text-info" style="width: 80px;">Izin</th>
                    <th class="text-center text-warning" style="width: 80px;">Sakit</th>
                    <th class="text-center text-danger" style="width: 80px;">Alpa</th>
                    <th class="text-center" style="width: 100px;">Total</th>
                    <th class="text-center" style="width: 120px;">% Kehadiran</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataLaporan['rekap'] as $index => $row)
                    <tr>
                        <td>{{ ($dataLaporan['rekap'] instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) ? ($dataLaporan['rekap']->firstItem() + $loop->index) : ($index + 1) }}</td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $row['siswa']->nip_nis }}</span>
                        </td>
                        <td class="fw-semibold text-dark">{{ $row['siswa']->name }}</td>
                        <td>{{ $row['kelas'] }}</td>
                        <td class="text-center fw-bold text-success">{{ $row['hadir'] }}</td>
                        <td class="text-center fw-bold text-info">{{ $row['izin'] }}</td>
                        <td class="text-center fw-bold text-warning">{{ $row['sakit'] }}</td>
                        <td class="text-center fw-bold text-danger">{{ $row['alpa'] }}</td>
                        <td class="text-center fw-semibold">{{ $row['total'] }}</td>
                        <td class="text-center">
                            <div class="d-flex align-items-center justify-content-center gap-2">
                                <div class="progress flex-grow-1" style="height: 6px; width: 50px;">
                                    <div class="progress-bar bg-{{ $row['persentase'] >= 75 ? 'success' : ($row['persentase'] >= 50 ? 'warning' : 'danger') }}" 
                                        role="progressbar" 
                                        style="width: {{ $row['persentase'] }}%">
                                    </div>
                                </div>
                                <span class="small fw-bold">{{ $row['persentase'] }}%</span>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center py-4 text-muted">
                            <i class="bi bi-file-earmark-text fs-2 d-block mb-1"></i>
                            Pilih Tahun Ajaran dan klik filter untuk menampilkan data laporan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($dataLaporan['rekap'] instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $dataLaporan['rekap']->total() > 0)
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3 border-top mt-3">
            <div class="small text-muted">
                Menampilkan <span class="fw-semibold">{{ $dataLaporan['rekap']->firstItem() ?? 0 }}</span> sampai <span class="fw-semibold">{{ $dataLaporan['rekap']->lastItem() ?? 0 }}</span> dari <span class="fw-semibold">{{ $dataLaporan['rekap']->total() }}</span> siswa
            </div>
            @if ($dataLaporan['rekap']->hasPages())
                <div>
                    {{ $dataLaporan['rekap']->withQueryString()->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    @endif
</x-card>
@endsection
