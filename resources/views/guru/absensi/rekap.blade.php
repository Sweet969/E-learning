@extends('layouts.app')

@section('title', 'Rekap Absensi Siswa')

@section('content')
<x-breadcrumb :items="[['label' => 'Absensi Siswa', 'url' => route('guru.absensi.index')], ['label' => 'Rekap Absensi', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Rekap Absensi Siswa</h4>
        <p class="text-muted small mb-0">Rekapitulasi catatan presensi siswa berdasarkan kelas dan mata pelajaran yang Anda ampu.</p>
    </div>
    @if (!empty($selectedTahunId) && $tahunAjaranList->isNotEmpty())
        @php
            $currentTa = $tahunAjaranList->firstWhere('id', $selectedTahunId);
        @endphp
        @if ($currentTa)
            <div class="badge bg-primary fs-6 py-2 px-3">
                <i class="bi bi-calendar-check me-1"></i> TA {{ $currentTa->nama }} ({{ ucfirst($currentTa->semester) }}) {{ $currentTa->is_aktif ? '★' : '' }}
            </div>
        @endif
    @endif
</div>

@if (!$hasTeachingHistory)
    <!-- Empty State: Guru belum pernah mengajar -->
    <x-card class="text-center py-5 border-dashed mb-4">
        <div class="py-4">
            <i class="bi bi-calendar-x text-warning display-3 mb-3 d-block"></i>
            <h5 class="fw-bold text-dark mb-2">Belum Ada Riwayat Mengajar</h5>
            <p class="text-muted col-md-7 mx-auto mb-0">
                Anda belum memiliki data penugasan pengajaran pada sistem E-Learning MH YASIN. Rekapitulasi absensi hanya tersedia untuk rombel kelas dan mata pelajaran yang Anda ampu.
            </p>
        </div>
    </x-card>
@else
    <!-- Filter Card -->
    <x-card class="mb-4">
        <form method="GET" action="{{ route('guru.absensi.rekap') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">
                    <i class="bi bi-calendar3 me-1"></i> Tahun Ajaran
                </label>
                <select name="tahun_ajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach ($tahunAjaranList as $ta)
                        <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                            TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">
                    <i class="bi bi-building me-1"></i> Rombel Kelas
                </label>
                <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @if ($kelasList->count() > 1)
                        <option value="">-- Pilih Kelas --</option>
                    @endif
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>
                            {{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">
                    <i class="bi bi-book me-1"></i> Mata Pelajaran
                </label>
                <select name="mata_pelajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @if ($mapelList->count() > 1)
                        <option value="">-- Pilih Mapel --</option>
                    @endif
                    @foreach ($mapelList as $m)
                        <option value="{{ $m->id }}" {{ $selectedMapelId == $m->id ? 'selected' : '' }}>
                            {{ $m->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">
                    <i class="bi bi-calendar-event me-1"></i> Dari Tanggal (Opsional)
                </label>
                <input type="date" name="tanggal_mulai" class="form-control form-control-sm @error('tanggal_mulai') is-invalid @enderror" value="{{ old('tanggal_mulai', $tanggalMulai) }}">
                @error('tanggal_mulai')
                    <div class="invalid-feedback small">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">
                    <i class="bi bi-calendar-event me-1"></i> Sampai Tanggal (Opsional)
                </label>
                <input type="date" name="tanggal_selesai" class="form-control form-control-sm @error('tanggal_selesai') is-invalid @enderror" value="{{ old('tanggal_selesai', $tanggalSelesai) }}">
                @error('tanggal_selesai')
                    <div class="invalid-feedback small">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-4">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm px-3">
                        <i class="bi bi-funnel me-1"></i> Tampilkan
                    </button>
                    @if ($selectedKelasId || $selectedMapelId || $tanggalMulai || $tanggalSelesai)
                        <a href="{{ route('guru.absensi.rekap', ['tahun_ajaran_id' => $selectedTahunId]) }}" class="btn btn-outline-secondary btn-sm px-3">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </x-card>

    @if (!$selectedPengajaran)
        <!-- Empty State: Pengajaran belum dipilih -->
        <x-card class="text-center py-5 border-dashed mb-4">
            <div class="py-4">
                <i class="bi bi-funnel text-primary fs-1 mb-2 d-block"></i>
                <h5 class="fw-bold text-dark mb-2">Pilih Kelas & Mata Pelajaran</h5>
                <p class="text-muted col-md-7 mx-auto mb-0">
                    Silakan tentukan Rombel Kelas dan Mata Pelajaran pada form filter di atas untuk melihat rekapitulasi kehadiran siswa.
                </p>
            </div>
        </x-card>
    @else
        <!-- Summary Cards Row -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-4">
                <div class="card shadow-sm border-0 border-start border-4 border-info h-100">
                    <div class="card-body py-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-muted fw-semibold text-uppercase">Total Siswa Rombel</div>
                            <h3 class="fw-bold text-info mb-0 mt-1">{{ $summary['total_siswa'] }}</h3>
                            <div class="text-muted small">Siswa Terdaftar</div>
                        </div>
                        <div class="fs-1 text-info opacity-50">
                            <i class="bi bi-people-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-4">
                <div class="card shadow-sm border-0 border-start border-4 border-primary h-100">
                    <div class="card-body py-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-muted fw-semibold text-uppercase">Pertemuan Terlaksana</div>
                            <h3 class="fw-bold text-primary mb-0 mt-1">{{ $summary['total_pertemuan'] }}</h3>
                            <div class="text-muted small">Terkonfirmasi & Terjadwal</div>
                        </div>
                        <div class="fs-1 text-primary opacity-50">
                            <i class="bi bi-calendar-check-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-sm-12 col-xl-4">
                <div class="card shadow-sm border-0 bg-primary text-white h-100">
                    <div class="card-body py-3 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-white-50 fw-semibold text-uppercase">Rata-rata Kehadiran Kelas</div>
                            <h2 class="fw-bold mb-0 mt-1">{{ $summary['rata_rata_kehadiran'] }}%</h2>
                            <div class="small text-white-50">Berdasarkan Total Absensi Terdata</div>
                        </div>
                        <div class="fs-1 text-white-50">
                            <i class="bi bi-pie-chart-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Rekapitulasi Per Siswa -->
        <x-card title="Rekapitulasi Kehadiran Siswa: Kelas {{ $selectedPengajaran->kelas->jenjang }} {{ $selectedPengajaran->kelas->tingkat }} - {{ $selectedPengajaran->kelas->nama }} | {{ $selectedPengajaran->mataPelajaran->nama }}" icon="bi-table">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th class="text-center" style="width: 80px;">Hadir</th>
                            <th class="text-center" style="width: 80px;">Izin</th>
                            <th class="text-center" style="width: 80px;">Sakit</th>
                            <th class="text-center" style="width: 80px;">Alpa</th>
                            <th class="text-center" style="width: 100px;">Total Terdata</th>
                            <th style="width: 170px;">% Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dataLaporan['rekap'] as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace">{{ $item['siswa']->nip_nis }}</span>
                                </td>
                                <td>
                                    <span class="fw-semibold text-dark">{{ $item['siswa']->name }}</span>
                                </td>
                                <td class="text-center">
                                    <x-badge-status-absensi status="hadir" variant="subtle" :label="$item['hadir']" :icon="false" class="fs-6 px-2" />
                                </td>
                                <td class="text-center">
                                    <x-badge-status-absensi status="izin" variant="subtle" :label="$item['izin']" :icon="false" class="fs-6 px-2" />
                                </td>
                                <td class="text-center">
                                    <x-badge-status-absensi status="sakit" variant="subtle" :label="$item['sakit']" :icon="false" class="fs-6 px-2" />
                                </td>
                                <td class="text-center">
                                    <x-badge-status-absensi status="alpa" variant="subtle" :label="$item['alpa']" :icon="false" class="fs-6 px-2" />
                                </td>
                                <td class="text-center">
                                    <strong class="text-dark">{{ $item['total'] }}</strong>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold" style="min-width: 45px;">{{ $item['persentase'] }}%</span>
                                        <div class="progress flex-grow-1" style="height: 6px;">
                                            <div class="progress-bar {{ $item['persentase'] >= 75 ? 'bg-success' : ($item['persentase'] >= 50 ? 'bg-warning' : 'bg-danger') }}"
                                                 role="progressbar"
                                                 style="width: {{ $item['persentase'] }}%;"
                                                 aria-valuenow="{{ $item['persentase'] }}"
                                                 aria-valuemin="0"
                                                 aria-valuemax="100"></div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="bi bi-people fs-2 d-block mb-1"></i>
                                    Belum ada data siswa atau catatan presensi pada rombel kelas dan mata pelajaran ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
@endif
@endsection
