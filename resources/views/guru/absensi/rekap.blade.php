@extends('layouts.app')

@section('title', 'Rekap Absensi Siswa')

@section('page-header')
<x-page-header
    title="Rekap Absensi Siswa"
    subtitle="Rekapitulasi catatan presensi siswa berdasarkan kelas dan mata pelajaran yang Anda ampu."
    :breadcrumbs="[
        ['label' => 'Absensi Siswa', 'url' => route('guru.absensi.index')],
        ['label' => 'Rekap Absensi', 'url' => ''],
    ]"
>
    @if (!empty($selectedTahunId) && $tahunAjaranList->isNotEmpty())
        @php
            $currentTa = $tahunAjaranList->firstWhere('id', $selectedTahunId);
        @endphp
        @if ($currentTa)
            <x-slot:actions>
                <span class="badge bg-primary-lt text-primary py-2 px-3">
                    <i class="bi bi-calendar-check me-1"></i> TA {{ $currentTa->nama }} ({{ ucfirst($currentTa->semester) }}) {{ $currentTa->is_aktif ? '★' : '' }}
                </span>
            </x-slot:actions>
        @endif
    @endif
</x-page-header>
@endsection

@section('content')
@if (!$hasTeachingHistory)
    <div class="card">
        <x-empty-state
            icon="bi-calendar-x"
            title="Belum Ada Riwayat Mengajar"
            subtitle="Rekapitulasi absensi tersedia untuk kelas dan mata pelajaran yang Anda ampu."
        />
    </div>
@else
    <x-toolbar :action="route('guru.absensi.rekap')">
        <div class="col-md-4">
            <label class="form-label small text-secondary mb-1">Tahun Ajaran</label>
            <select name="tahun_ajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach ($tahunAjaranList as $ta)
                    <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                        TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label small text-secondary mb-1">Rombel Kelas</label>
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
            <label class="form-label small text-secondary mb-1">Mata Pelajaran</label>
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
            <label class="form-label small text-secondary mb-1">Dari Tanggal (Opsional)</label>
            <input type="date" name="tanggal_mulai" class="form-control form-control-sm @error('tanggal_mulai') is-invalid @enderror" value="{{ old('tanggal_mulai', $tanggalMulai) }}">
            @error('tanggal_mulai')
                <div class="invalid-feedback small">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-4">
            <label class="form-label small text-secondary mb-1">Sampai Tanggal (Opsional)</label>
            <input type="date" name="tanggal_selesai" class="form-control form-control-sm @error('tanggal_selesai') is-invalid @enderror" value="{{ old('tanggal_selesai', $tanggalSelesai) }}">
            @error('tanggal_selesai')
                <div class="invalid-feedback small">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-funnel me-1"></i> Tampilkan
            </button>
            @if ($selectedKelasId || $selectedMapelId || $tanggalMulai || $tanggalSelesai)
                <a href="{{ route('guru.absensi.rekap', ['tahun_ajaran_id' => $selectedTahunId]) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </a>
            @endif
        </div>
    </x-toolbar>

    @if (!$selectedPengajaran)
        <div class="card">
            <x-empty-state
                icon="bi-funnel"
                title="Pilih Kelas & Mata Pelajaran"
                subtitle="Tentukan Rombel Kelas dan Mata Pelajaran pada filter di atas untuk melihat rekapitulasi kehadiran siswa."
            />
        </div>
    @else
        <div class="mhy-summary-strip px-3 py-2 mb-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                <div class="d-flex flex-wrap align-items-center">
                    <div class="mhy-summary-item pe-3 py-1">
                        <span class="text-secondary">Total Siswa:</span>
                        <strong class="text-body ms-1">{{ $summary['total_siswa'] }} Siswa</strong>
                    </div>
                    <div class="mhy-summary-item px-md-3 pe-3 py-1">
                        <span class="text-secondary">Pertemuan Terlaksana:</span>
                        <strong class="text-body ms-1">{{ $summary['total_pertemuan'] }}</strong>
                    </div>
                    <div class="mhy-summary-item px-md-3 py-1">
                        <span class="text-secondary">Rata-rata Kehadiran Kelas:</span>
                        <strong class="text-primary ms-1">{{ $summary['rata_rata_kehadiran'] }}%</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header py-2">
                <h3 class="card-title mb-0">
                    Rekapitulasi: {{ $selectedPengajaran->kelas->jenjang }} {{ $selectedPengajaran->kelas->tingkat }} - {{ $selectedPengajaran->kelas->nama }} | {{ $selectedPengajaran->mataPelajaran->nama }}
                </h3>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table table-hover">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th class="text-center">Hadir</th>
                            <th class="text-center">Izin</th>
                            <th class="text-center">Sakit</th>
                            <th class="text-center">Alpa</th>
                            <th class="text-center">Total Terdata</th>
                            <th style="width: 170px;">% Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dataLaporan['rekap'] as $index => $item)
                            <tr>
                                <td class="text-secondary">{{ $index + 1 }}</td>
                                <td><span class="badge bg-light text-dark border font-monospace">{{ $item['siswa']->nip_nis }}</span></td>
                                <td class="fw-semibold text-body">{{ $item['siswa']->name }}</td>
                                <td class="text-center"><x-badge-status-absensi status="hadir" variant="subtle" :label="$item['hadir']" :icon="false" /></td>
                                <td class="text-center"><x-badge-status-absensi status="izin" variant="subtle" :label="$item['izin']" :icon="false" /></td>
                                <td class="text-center"><x-badge-status-absensi status="sakit" variant="subtle" :label="$item['sakit']" :icon="false" /></td>
                                <td class="text-center"><x-badge-status-absensi status="alpa" variant="subtle" :label="$item['alpa']" :icon="false" /></td>
                                <td class="text-center fw-semibold">{{ $item['total'] }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold small" style="min-width: 42px;">{{ $item['persentase'] }}%</span>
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
                                <td colspan="9">
                                    <x-empty-state icon="bi-people" title="Belum ada data siswa atau catatan presensi pada kelas ini." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif
@endsection
