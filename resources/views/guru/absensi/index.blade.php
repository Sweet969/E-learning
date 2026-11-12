@extends('layouts.app')

@section('title', 'Absensi Pertemuan Siswa')

@section('content')
<x-breadcrumb :items="[['label' => 'Absensi Siswa', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Absensi Pertemuan Siswa</h4>
        <p class="text-muted small mb-0">Isi dan pantau kehadiran siswa berdasarkan jadwal pertemuan yang telah dibuat oleh Administrator.</p>
    </div>
    @if ($tahunAjaranAktif)
        <div class="badge bg-primary fs-6 py-2 px-3">
            <i class="bi bi-calendar-check me-1"></i> TA {{ $tahunAjaranAktif->nama }} ({{ ucfirst($tahunAjaranAktif->semester) }})
        </div>
    @endif
</div>

@if (!$tahunAjaranAktif)
    <!-- Empty State: Tidak ada tahun ajaran aktif -->
    <x-card class="text-center py-5 border-dashed mb-4">
        <div class="py-4">
            <i class="bi bi-calendar-x text-warning display-3 mb-3 d-block"></i>
            <h5 class="fw-bold text-dark mb-2">Tidak Ada Tahun Ajaran Aktif</h5>
            <p class="text-muted col-md-7 mx-auto mb-0">
                Saat ini belum ada tahun ajaran yang diaktifkan oleh Administrator di sistem E-Learning. Pengelolaan absensi pertemuan hanya dapat ditampilkan pada periode tahun ajaran aktif.
            </p>
        </div>
    </x-card>
@else
<x-card>
    <form method="GET" action="{{ route('guru.absensi.index') }}" class="row g-2 mb-3">
        <div class="col-md-5">
            <select name="pengajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Rombel & Mapel</option>
                @foreach ($pengajaranList as $p)
                    <option value="{{ $p->id }}" {{ $selectedPengajaranId == $p->id ? 'selected' : '' }}>
                        Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <input type="date" name="tanggal" class="form-control form-control-sm @error('tanggal') is-invalid @enderror" value="{{ old('tanggal', $selectedTanggal) }}">
            @error('tanggal')
                <div class="invalid-feedback d-block small" style="font-size: 11px;">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3" title="Terapkan Filter">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if ($selectedPengajaranId || $selectedTanggal)
                <a href="{{ route('guru.absensi.index') }}" class="btn btn-outline-secondary btn-sm px-3" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filter
                </a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 45px;" class="align-middle">No</th>
                    <th style="min-width: 90px;" class="align-middle">Pertemuan</th>
                    <th style="min-width: 160px;" class="align-middle">Hari, Tanggal</th>
                    <th style="min-width: 115px;" class="align-middle">Jam</th>
                    <th style="min-width: 130px;" class="align-middle">Rombel Kelas</th>
                    <th style="min-width: 160px;" class="align-middle">Mata Pelajaran</th>
                    <th style="min-width: 120px;" class="align-middle">Status Absensi</th>
                    <th style="min-width: 110px;" class="align-middle">Batas Waktu</th>
                    <th style="width: 140px;" class="text-center align-middle">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jadwalList as $index => $j)
                    @php
                        $isTerbuka = $j->isAbsensiTerbuka();
                    @endphp
                    <tr>
                        <td class="text-muted small">{{ $jadwalList->firstItem() + $index }}</td>
                        <td>
                            <span class="badge bg-primary px-2 py-1">Ke-{{ $j->pertemuan_ke }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark text-nowrap">
                                <i class="bi bi-calendar3 text-muted me-1"></i>{{ \Carbon\Carbon::parse($j->tanggal)->translatedFormat('l, d M Y') }}
                            </div>
                            @if ($j->topik)
                                <div class="small text-muted text-truncate mt-1" style="max-width: 220px;" title="Topik: {{ $j->topik }}">
                                    <i class="bi bi-journal-text me-1"></i>{{ $j->topik }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border font-monospace text-nowrap px-2 py-1">
                                <i class="bi bi-clock me-1 text-muted"></i>{{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}
                            </span>
                        </td>
                        <td>
                            <span class="fw-semibold text-dark text-nowrap">
                                {{ $j->pengajaran?->kelas?->jenjang }} {{ $j->pengajaran?->kelas?->tingkat }} - {{ $j->pengajaran?->kelas?->nama }}
                            </span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-1">
                                @if ($j->pengajaran?->mataPelajaran?->kode)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace">{{ $j->pengajaran?->mataPelajaran?->kode }}</span>
                                @endif
                                <span class="fw-medium text-dark">{{ $j->pengajaran?->mataPelajaran?->nama }}</span>
                            </div>
                        </td>
                        <td>
                            @if ($j->absensi_count > 0)
                                <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1 px-2 py-1">
                                    <i class="bi bi-check2-circle"></i> Terisi ({{ $j->absensi_count }})
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle d-inline-flex align-items-center gap-1 px-2 py-1">
                                    <i class="bi bi-hourglass"></i> Belum Diisi
                                </span>
                            @endif
                        </td>
                        <td>
                            @if ($isTerbuka)
                                <span class="badge bg-info-subtle text-info border border-info-subtle d-inline-flex align-items-center gap-1 px-2 py-1">
                                    <i class="bi bi-unlock"></i> Terbuka
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle d-inline-flex align-items-center gap-1 px-2 py-1">
                                    <i class="bi bi-lock-fill"></i> Terkunci
                                </span>
                            @endif
                        </td>
                        <td class="text-center">
                            <a href="{{ route('guru.absensi.isi', $j) }}" 
                                class="btn btn-sm py-1 px-3 {{ $isTerbuka ? 'btn-primary' : 'btn-outline-secondary' }}">
                                <i class="bi {{ $isTerbuka ? 'bi-card-checklist' : 'bi-eye' }} me-1"></i>
                                {{ $isTerbuka ? ($j->absensi_count > 0 ? 'Edit Absensi' : 'Isi Absensi') : 'Lihat Rekap' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            <i class="bi bi-calendar-x fs-2 d-block mb-1"></i>
                            Tidak ada jadwal mengajar pada filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$jadwalList" />
</x-card>
@endif
@endsection
