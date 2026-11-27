@extends('layouts.app')

@section('title', 'Laporan Rekap & Koreksi Presensi Siswa')

@section('page-header')
<x-page-header
    title="Laporan Rekapitulasi Presensi"
    subtitle="Pantau rekap kehadiran siswa, unduh laporan PDF/Excel, serta koreksi presensi pertemuan."
    :breadcrumbs="[['label' => 'Laporan Absensi', 'url' => '']]"
>
    @if ($selectedTahunId && ($dataLaporan['rekap'] instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $dataLaporan['rekap']->total() > 0 : count($dataLaporan['rekap']) > 0))
        <x-slot:actions>
            <a href="{{ route('admin.laporan.absensi.pdf', request()->except('page')) }}" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF
            </a>
            <a href="{{ route('admin.laporan.absensi.excel', request()->except('page')) }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-excel me-1"></i> Unduh Excel
            </a>
        </x-slot:actions>
    @endif
</x-page-header>
@endsection

@section('content')
<x-toolbar :action="route('admin.laporan.absensi')">
    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Tahun Ajaran <span class="text-danger">*</span></label>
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
        <label class="form-label small text-secondary mb-1">Rombel Kelas</label>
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
        <label class="form-label small text-secondary mb-1">Mata Pelajaran</label>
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
        <label class="form-label small text-secondary mb-1">Dari Tanggal</label>
        <input type="date" name="tanggal_mulai" class="form-control form-control-sm @error('tanggal_mulai') is-invalid @enderror" value="{{ old('tanggal_mulai', $tanggalMulai) }}">
        @error('tanggal_mulai')
            <div class="invalid-feedback d-block small">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-2">
        <label class="form-label small text-secondary mb-1">Sampai Tanggal</label>
        <div class="d-flex gap-1">
            <input type="date" name="tanggal_selesai" class="form-control form-control-sm @error('tanggal_selesai') is-invalid @enderror" value="{{ old('tanggal_selesai', $tanggalSelesai) }}">
            <button type="submit" class="btn btn-primary btn-sm" title="Terapkan Filter">
                <i class="bi bi-funnel"></i>
            </button>
            @if ($selectedKelasId || $selectedMapelId || $tanggalMulai || $tanggalSelesai || (isset($tahunAjaranAktif) && $selectedTahunId != $tahunAjaranAktif?->id))
                <a href="{{ route('admin.laporan.absensi') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filter">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
        </div>
        @error('tanggal_selesai')
            <div class="invalid-feedback d-block small">{{ $message }}</div>
        @enderror
    </div>
</x-toolbar>

<ul class="nav nav-tabs mb-3" id="absensiTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ !$selectedJadwalId ? 'active' : '' }}" id="rekap-tab" data-bs-toggle="tab" data-bs-target="#rekap-pane" type="button" role="tab">
            <i class="bi bi-table me-1"></i> Rekapitulasi Kehadiran
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ $selectedJadwalId ? 'active' : '' }}" id="koreksi-tab" data-bs-toggle="tab" data-bs-target="#koreksi-pane" type="button" role="tab">
            <i class="bi bi-pencil-square me-1"></i> Koreksi Presensi Pertemuan
        </button>
    </li>
</ul>

<div class="tab-content" id="absensiTabContent">
    {{-- PANE 1: REKAPITULASI --}}
    <div class="tab-pane fade {{ !$selectedJadwalId ? 'show active' : '' }}" id="rekap-pane" role="tabpanel">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h3 class="card-title mb-0">Rekapitulasi Kehadiran Siswa</h3>
                <span class="badge bg-primary-lt text-primary">{{ $dataLaporan['total_pertemuan'] }} Pertemuan</span>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table table-hover">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th class="text-center text-success">Hadir</th>
                            <th class="text-center text-info">Izin</th>
                            <th class="text-center text-warning">Sakit</th>
                            <th class="text-center text-danger">Alpa</th>
                            <th class="text-center">Total</th>
                            <th class="text-center" style="width: 130px;">% Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dataLaporan['rekap'] as $index => $row)
                            <tr>
                                <td class="text-secondary">{{ ($dataLaporan['rekap'] instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) ? ($dataLaporan['rekap']->firstItem() + $loop->index) : ($index + 1) }}</td>
                                <td><span class="badge bg-light text-dark border font-monospace">{{ $row['siswa']->nip_nis }}</span></td>
                                <td class="fw-semibold text-body">{{ $row['siswa']->name }}</td>
                                <td class="text-secondary">{{ $row['kelas'] }}</td>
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
                                <td colspan="10">
                                    <x-empty-state icon="bi-file-earmark-text" title="Belum ada data rekap presensi" subtitle="Pilih Tahun Ajaran dan filter untuk menampilkan rekap kehadiran." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($dataLaporan['rekap'] instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $dataLaporan['rekap']->total() > 0)
                <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small text-secondary">
                        Menampilkan <span class="fw-semibold">{{ $dataLaporan['rekap']->firstItem() ?? 0 }}</span> sampai <span class="fw-semibold">{{ $dataLaporan['rekap']->lastItem() ?? 0 }}</span> dari <span class="fw-semibold">{{ $dataLaporan['rekap']->total() }}</span> siswa
                    </div>
                    @if ($dataLaporan['rekap']->hasPages())
                        <div>
                            {{ $dataLaporan['rekap']->withQueryString()->links('pagination::bootstrap-5') }}
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- PANE 2: KOREKSI PRESENSI PERTEMUAN (R7) --}}
    <div class="tab-pane fade {{ $selectedJadwalId ? 'show active' : '' }}" id="koreksi-pane" role="tabpanel">
        <x-toolbar :action="route('admin.laporan.absensi')">
            <input type="hidden" name="tahun_ajaran_id" value="{{ $selectedTahunId }}">
            <input type="hidden" name="kelas_id" value="{{ $selectedKelasId }}">
            <input type="hidden" name="mata_pelajaran_id" value="{{ $selectedMapelId }}">
            @if ($tanggalMulai)<input type="hidden" name="tanggal_mulai" value="{{ $tanggalMulai }}">@endif
            @if ($tanggalSelesai)<input type="hidden" name="tanggal_selesai" value="{{ $tanggalSelesai }}">@endif

            <div class="col-md-9">
                <label class="form-label small text-secondary mb-1">Pilih Pertemuan Terjadwal</label>
                <select name="jadwal_id" class="form-select form-select-sm" required>
                    <option value="">-- Pilih Jadwal Pertemuan --</option>
                    @foreach ($jadwalList as $j)
                        <option value="{{ $j->id }}" {{ $selectedJadwalId == $j->id ? 'selected' : '' }}>
                            Pertemuan {{ $j->pertemuan_ke }} | {{ $j->pengajaran?->mataPelajaran?->nama }} ({{ $j->pengajaran?->kelas?->jenjang }} {{ $j->pengajaran?->kelas?->tingkat }}-{{ $j->pengajaran?->kelas?->nama }}) | {{ $j->tanggal->format('d/m/Y') }} ({{ substr($j->jam_mulai, 0, 5) }}-{{ substr($j->jam_selesai, 0, 5) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-search me-1"></i> Buka Presensi Pertemuan
                </button>
            </div>
        </x-toolbar>

        @if ($selectedJadwal)
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
                    <div>
                        <h3 class="card-title mb-0">
                            Presensi Pertemuan Ke-{{ $selectedJadwal->pertemuan_ke }}: {{ $selectedJadwal->pengajaran?->mataPelajaran?->nama }} ({{ $selectedJadwal->tanggal->format('d/m/Y') }})
                        </h3>
                        <div class="text-secondary small mt-1">
                            Guru: <strong>{{ $selectedJadwal->pengajaran?->guru?->name ?? '-' }}</strong> &bull;
                            Kelas: <strong>{{ $selectedJadwal->pengajaran?->kelas?->jenjang }} {{ $selectedJadwal->pengajaran?->kelas?->tingkat }}-{{ $selectedJadwal->pengajaran?->kelas?->nama }}</strong> &bull;
                            Topik: {{ $selectedJadwal->topik ?? 'Tidak ada topik' }}
                        </div>
                    </div>
                    <x-status-badge :status="$selectedJadwal->status_konfirmasi" />
                </div>

                <div class="table-responsive">
                    <table class="table table-vcenter card-table table-hover">
                        <thead>
                            <tr>
                                <th style="width: 50px;">No</th>
                                <th>NIS</th>
                                <th>Nama Siswa</th>
                                <th class="text-center">Status Presensi</th>
                                <th>Keterangan</th>
                                <th class="text-center">Riwayat Audit</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($absensiPertemuanList as $idx => $absen)
                                <tr>
                                    <td class="text-secondary">{{ $idx + 1 }}</td>
                                    <td><span class="badge bg-light text-dark border font-monospace">{{ $absen->siswa?->nip_nis }}</span></td>
                                    <td class="fw-semibold text-body">{{ $absen->siswa?->name }}</td>
                                    <td class="text-center">
                                        <x-badge-status-absensi :status="$absen->status" />
                                    </td>
                                    <td class="small text-secondary">{{ $absen->keterangan ?: '-' }}</td>
                                    <td class="text-center">
                                        @if ($absen->riwayatKoreksi->count() > 0)
                                            <span class="badge bg-primary-lt text-primary" title="{{ $absen->riwayatKoreksi->count() }}x dikoreksi admin">
                                                <i class="bi bi-clock-history me-1"></i>{{ $absen->riwayatKoreksi->count() }}x Koreksi
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-lt text-secondary">Asli (Guru)</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <button type="button"
                                                class="btn btn-outline-warning btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#koreksiModal{{ $absen->id }}">
                                            <i class="bi bi-pencil-square me-1"></i> Koreksi
                                        </button>
                                    </td>
                                </tr>

                                <div class="modal fade" id="koreksiModal{{ $absen->id }}" tabindex="-1" aria-labelledby="koreksiModalLabel{{ $absen->id }}" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('admin.laporan.absensi.koreksi', $selectedJadwal->id) }}">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="absensi_id" value="{{ $absen->id }}">

                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold" id="koreksiModalLabel{{ $absen->id }}">
                                                        <i class="bi bi-shield-check text-warning me-1"></i> Koreksi Presensi Siswa (Admin)
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3 bg-light p-2 rounded border small">
                                                        <div><strong>Siswa:</strong> {{ $absen->siswa?->name }} (NIS: {{ $absen->siswa?->nip_nis }})</div>
                                                        <div><strong>Pertemuan:</strong> Ke-{{ $selectedJadwal->pertemuan_ke }} ({{ $selectedJadwal->tanggal->format('d/m/Y') }})</div>
                                                        <div class="mt-1"><strong>Status Saat Ini:</strong> <x-badge-status-absensi :status="$absen->status" /></div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label required">Status Baru</label>
                                                        <select name="status" class="form-select" required>
                                                            <option value="hadir" {{ $absen->status === 'hadir' ? 'selected' : '' }}>Hadir</option>
                                                            <option value="izin" {{ $absen->status === 'izin' ? 'selected' : '' }}>Izin</option>
                                                            <option value="sakit" {{ $absen->status === 'sakit' ? 'selected' : '' }}>Sakit</option>
                                                            <option value="alpa" {{ $absen->status === 'alpa' ? 'selected' : '' }}>Alpa</option>
                                                        </select>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label required">Alasan Koreksi (Wajib)</label>
                                                        <textarea name="alasan"
                                                                  class="form-control"
                                                                  rows="3"
                                                                  placeholder="Tuliskan alasan koreksi presensi..."
                                                                  minlength="5"
                                                                  maxlength="500"
                                                                  required></textarea>
                                                        <div class="form-hint">
                                                            Minimal 5 karakter, maksimal 500 karakter. Tersimpan permanen pada audit log.
                                                        </div>
                                                    </div>

                                                    @if ($absen->riwayatKoreksi->count() > 0)
                                                        <div class="border-top pt-2 mt-3">
                                                            <div class="fw-semibold small text-secondary mb-1"><i class="bi bi-clock-history me-1"></i>Riwayat Koreksi Sebelumnya:</div>
                                                            <div class="small" style="max-height: 120px; overflow-y: auto;">
                                                                @foreach ($absen->riwayatKoreksi as $rk)
                                                                    <div class="p-2 mb-1 border rounded bg-light">
                                                                        <div class="d-flex justify-content-between">
                                                                            <span class="fw-semibold">{{ $rk->admin?->name ?? 'Admin' }}</span>
                                                                            <span class="text-secondary">{{ $rk->created_at->format('d/m/Y H:i') }} WIB</span>
                                                                        </div>
                                                                        <div>{{ ucfirst($rk->status_sebelum) }} &rarr; <strong class="text-primary">{{ ucfirst($rk->status_sesudah) }}</strong></div>
                                                                        <div class="text-secondary fst-italic">"{{ $rk->alasan }}"</div>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-warning btn-sm">
                                                        <i class="bi bi-check-circle me-1"></i> Simpan Koreksi
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <x-empty-state icon="bi-clipboard-x" title="Belum ada rekaman presensi pada pertemuan ini." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="alert alert-info mb-0">
                <div class="d-flex align-items-center">
                    <i class="bi bi-info-circle me-2 fs-4"></i>
                    <div>Silakan pilih jadwal pertemuan di atas untuk melihat dan mengoreksi presensi siswa.</div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
