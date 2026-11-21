@extends('layouts.app')

@section('title', 'Laporan Rekap & Koreksi Presensi Siswa')

@section('content')
<x-breadcrumb :items="[['label' => 'Laporan Absensi', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Rekapitulasi Presensi</h4>
        <p class="text-muted small mb-0">Pantau rekapitulasi kehadiran siswa, unduh laporan, serta kelola koreksi administratif presensi siswa.</p>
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

{{-- Tab Navigasi: Rekapitulasi vs Koreksi Presensi --}}
<ul class="nav nav-pills mb-3" id="absensiTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ !$selectedJadwalId ? 'active' : '' }}" id="rekap-tab" data-bs-toggle="pill" data-bs-target="#rekap-pane" type="button" role="tab">
            <i class="bi bi-table me-1"></i> Rekapitulasi Kehadiran
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ $selectedJadwalId ? 'active' : '' }}" id="koreksi-tab" data-bs-toggle="pill" data-bs-target="#koreksi-pane" type="button" role="tab">
            <i class="bi bi-pencil-square me-1"></i> Koreksi Presensi Pertemuan (R7)
        </button>
    </li>
</ul>

<div class="tab-content" id="absensiTabContent">
    {{-- PANE 1: REKAPITULASI --}}
    <div class="tab-pane fade {{ !$selectedJadwalId ? 'show active' : '' }}" id="rekap-pane" role="tabpanel">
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
    </div>

    {{-- PANE 2: KOREKSI PRESENSI PERTEMUAN (R7) --}}
    <div class="tab-pane fade {{ $selectedJadwalId ? 'show active' : '' }}" id="koreksi-pane" role="tabpanel">
        <x-card title="Pilih Jadwal Pertemuan Untuk Koreksi Presensi" icon="bi-calendar-event" class="mb-4">
            <form method="GET" action="{{ route('admin.laporan.absensi') }}" class="row g-2 align-items-end">
                <input type="hidden" name="tahun_ajaran_id" value="{{ $selectedTahunId }}">
                <input type="hidden" name="kelas_id" value="{{ $selectedKelasId }}">
                <input type="hidden" name="mata_pelajaran_id" value="{{ $selectedMapelId }}">
                @if ($tanggalMulai)<input type="hidden" name="tanggal_mulai" value="{{ $tanggalMulai }}">@endif
                @if ($tanggalSelesai)<input type="hidden" name="tanggal_selesai" value="{{ $tanggalSelesai }}">@endif

                <div class="col-md-9">
                    <label class="form-label small fw-semibold">Pilih Pertemuan Terjadwal</label>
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
            </form>
        </x-card>

        @if ($selectedJadwal)
            <x-card title="Presensi Pertemuan Ke-{{ $selectedJadwal->pertemuan_ke }}: {{ $selectedJadwal->pengajaran?->mataPelajaran?->nama }} — {{ $selectedJadwal->tanggal->format('d/m/Y') }}" icon="bi-people">
                <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3 py-2">
                    <div class="small">
                        <strong>Guru Pengampu:</strong> {{ $selectedJadwal->pengajaran?->guru?->name ?? '-' }} |
                        <strong>Kelas:</strong> {{ $selectedJadwal->pengajaran?->kelas?->jenjang }} {{ $selectedJadwal->pengajaran?->kelas?->tingkat }}-{{ $selectedJadwal->pengajaran?->kelas?->nama }} |
                        <strong>Topik:</strong> {{ $selectedJadwal->topik ?? 'Tidak ada topik' }}
                    </div>
                    <span class="badge bg-secondary">Status: {{ ucfirst($selectedJadwal->status_konfirmasi) }}</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">No</th>
                                <th style="width: 120px;">NIS</th>
                                <th>Nama Siswa</th>
                                <th class="text-center" style="width: 120px;">Status Presensi</th>
                                <th>Keterangan</th>
                                <th style="width: 140px;" class="text-center">Riwayat Audit</th>
                                <th style="width: 120px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($absensiPertemuanList as $idx => $absen)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $absen->siswa?->nip_nis }}</span></td>
                                    <td class="fw-semibold">{{ $absen->siswa?->name }}</td>
                                    <td class="text-center">
                                        @if ($absen->status === 'hadir')
                                            <span class="badge bg-success">Hadir</span>
                                        @elseif ($absen->status === 'izin')
                                            <span class="badge bg-info">Izin</span>
                                        @elseif ($absen->status === 'sakit')
                                            <span class="badge bg-warning text-dark">Sakit</span>
                                        @else
                                            <span class="badge bg-danger">Alpa</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ $absen->keterangan ?: '-' }}</td>
                                    <td class="text-center">
                                        @if ($absen->riwayatKoreksi->count() > 0)
                                            <span class="badge bg-primary" title="{{ $absen->riwayatKoreksi->count() }}x dikoreksi admin">
                                                <i class="bi bi-clock-history me-1"></i> {{ $absen->riwayatKoreksi->count() }}x Koreksi
                                            </span>
                                        @else
                                            <span class="badge bg-light text-muted border">Asli (Guru)</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <button type="button"
                                                class="btn btn-warning btn-sm d-flex align-items-center justify-content-center gap-1 mx-auto"
                                                data-bs-toggle="modal"
                                                data-bs-target="#koreksiModal{{ $absen->id }}">
                                            <i class="bi bi-pencil-square"></i> Koreksi
                                        </button>
                                    </td>
                                </tr>

                                {{-- MODAL KOREKSI ABSENSI --}}
                                <div class="modal fade" id="koreksiModal{{ $absen->id }}" tabindex="-1" aria-labelledby="koreksiModalLabel{{ $absen->id }}" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('admin.laporan.absensi.koreksi', $selectedJadwal->id) }}">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="absensi_id" value="{{ $absen->id }}">

                                                <div class="modal-header">
                                                    <h6 class="modal-title fw-bold" id="koreksiModalLabel{{ $absen->id }}">
                                                        <i class="bi bi-shield-check text-warning me-1"></i> Koreksi Presensi Siswa (Admin)
                                                    </h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3 bg-light p-2 rounded small">
                                                        <div><strong>Siswa:</strong> {{ $absen->siswa?->name }} (NIS: {{ $absen->siswa?->nip_nis }})</div>
                                                        <div><strong>Pertemuan:</strong> Ke-{{ $selectedJadwal->pertemuan_ke }} ({{ $selectedJadwal->tanggal->format('d/m/Y') }})</div>
                                                        <div><strong>Status Saat Ini:</strong> <span class="badge bg-secondary">{{ ucfirst($absen->status) }}</span></div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold small">Status Baru <span class="text-danger">*</span></label>
                                                        <select name="status" class="form-select form-select-sm" required>
                                                            <option value="hadir" {{ $absen->status === 'hadir' ? 'selected' : '' }}>Hadir</option>
                                                            <option value="izin" {{ $absen->status === 'izin' ? 'selected' : '' }}>Izin</option>
                                                            <option value="sakit" {{ $absen->status === 'sakit' ? 'selected' : '' }}>Sakit</option>
                                                            <option value="alpa" {{ $absen->status === 'alpa' ? 'selected' : '' }}>Alpa</option>
                                                        </select>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold small">Alasan Koreksi (Wajib) <span class="text-danger">*</span></label>
                                                        <textarea name="alasan"
                                                                  class="form-control form-control-sm"
                                                                  rows="3"
                                                                  placeholder="Tuliskan alasan koreksi presensi (misal: surat sakit disusulkan oleh wali murid)..."
                                                                  minlength="5"
                                                                  maxlength="500"
                                                                  required></textarea>
                                                        <div class="form-text small" style="font-size: 11px;">
                                                            Alasan wajib diisi (minimal 5 karakter, maksimal 500 karakter) dan akan tersimpan permanen pada audit log.
                                                        </div>
                                                    </div>

                                                    @if ($absen->riwayatKoreksi->count() > 0)
                                                        <div class="border-top pt-2 mt-3">
                                                            <label class="fw-semibold small text-muted mb-1"><i class="bi bi-clock-history"></i> Riwayat Koreksi Sebelumnya:</label>
                                                            <div class="small" style="max-height: 120px; overflow-y: auto;">
                                                                @foreach ($absen->riwayatKoreksi as $rk)
                                                                    <div class="p-1 mb-1 border rounded bg-light" style="font-size: 11px;">
                                                                        <div class="d-flex justify-content-between">
                                                                            <span class="fw-bold">{{ $rk->admin?->name ?? 'Admin' }}</span>
                                                                            <span class="text-muted">{{ $rk->created_at->format('d/m/Y H:i') }} WIB</span>
                                                                        </div>
                                                                        <div>{{ ucfirst($rk->status_sebelum) }} &rarr; <strong class="text-primary">{{ ucfirst($rk->status_sesudah) }}</strong></div>
                                                                        <div class="text-muted fst-italic">"{{ $rk->alasan }}"</div>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="modal-footer py-2">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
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
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        Belum ada rekaman presensi pada pertemuan ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        @else
            <div class="alert alert-info d-flex align-items-center gap-2">
                <i class="bi bi-info-circle fs-5"></i>
                <div>
                    Silakan pilih jadwal pertemuan di atas untuk melihat dan melakukan koreksi administratif presensi siswa.
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
