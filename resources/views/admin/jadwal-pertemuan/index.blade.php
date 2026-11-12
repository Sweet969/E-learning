@extends('layouts.app')

@section('title', 'Manajemen Jadwal Pertemuan')

@section('content')
<x-breadcrumb :items="[['label' => 'Jadwal Pertemuan', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Jadwal Pertemuan</h4>
        <p class="text-muted small mb-0">Kelola jadwal pertemuan kegiatan belajar mengajar (KBM), review status draft, dan konfirmasi sesi absensi.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.jadwal.pola.index') }}" class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1">
            <i class="bi bi-arrow-repeat"></i> Pola & Generate Otomatis
        </a>
        <a href="{{ route('admin.jadwal.create') }}" class="btn btn-primary btn-sm d-flex align-items-center gap-1">
            <i class="bi bi-plus-lg"></i> Tambah Jadwal Manual
        </a>
    </div>
</div>

<x-card>
    <form method="GET" action="{{ route('admin.jadwal.index') }}" class="row g-2 mb-3">
        <div class="col-md-4 col-lg-2">
            <select name="tahun_ajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Tahun Ajaran</option>
                @foreach ($tahunAjaranList as $ta)
                    <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                        TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-4 col-lg-2">
            <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Rombel Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>
                        {{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-4 col-lg-2">
            <select name="guru_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Guru</option>
                @foreach ($guruList as $g)
                    <option value="{{ $g->id }}" {{ $selectedGuruId == $g->id ? 'selected' : '' }}>
                        {{ $g->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-4 col-lg-2">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="draft" {{ $selectedStatus === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="dikonfirmasi" {{ $selectedStatus === 'dikonfirmasi' ? 'selected' : '' }}>Dikonfirmasi</option>
                <option value="dibatalkan" {{ $selectedStatus === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
        </div>

        <div class="col-md-4 col-lg-2">
            <input type="date" name="tanggal" class="form-control form-control-sm @error('tanggal') is-invalid @enderror" value="{{ old('tanggal', $selectedTanggal) }}">
            @error('tanggal')
                <div class="invalid-feedback d-block small" style="font-size: 11px;">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-4 col-lg-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1" title="Terapkan Filter">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if ($selectedTahunId || $selectedKelasId || $selectedGuruId || $selectedTanggal || $selectedStatus)
                <a href="{{ route('admin.jadwal.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            @endif
        </div>
    </form>

    <form method="POST" action="{{ route('admin.jadwal.bulk-konfirmasi') }}" id="bulkConfirmForm">
        @csrf
        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
            <div class="small text-muted">
                Menampilkan data jadwal pertemuan KBM MH YASIN.
            </div>
            <div>
                <button type="submit" class="btn btn-success btn-sm d-flex align-items-center gap-1" id="btnBulkConfirm" disabled>
                    <i class="bi bi-check-all"></i> Konfirmasi Terpilih (<span id="selectedCount">0</span>)
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 44px;" class="text-center align-middle p-1">
                            <label class="d-flex justify-content-center align-items-center m-0 p-1" style="cursor: pointer;" title="Pilih Semua Draft">
                                <input type="checkbox" class="form-check-input m-0" id="checkAll" style="width: 1.15rem; height: 1.15rem; cursor: pointer;">
                            </label>
                        </th>
                        <th style="width: 45px;" class="align-middle">No</th>
                        <th style="min-width: 90px;" class="align-middle">Pertemuan</th>
                        <th style="min-width: 110px;" class="align-middle">Status</th>
                        <th style="min-width: 160px;" class="align-middle">Hari, Tanggal</th>
                        <th style="min-width: 115px;" class="align-middle">Jam</th>
                        <th style="min-width: 130px;" class="align-middle">Rombel Kelas</th>
                        <th style="min-width: 160px;" class="align-middle">Mata Pelajaran</th>
                        <th style="min-width: 140px;" class="align-middle">Guru Pengampu</th>
                        <th style="min-width: 120px;" class="align-middle">Status Absensi</th>
                        <th style="width: 140px;" class="text-center align-middle">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jadwalList as $index => $j)
                        <tr>
                            <td class="text-center align-middle p-1">
                                @if ($j->isDraft())
                                    <label class="d-flex justify-content-center align-items-center m-0 p-1" style="cursor: pointer;" title="Pilih pertemuan ke-{{ $j->pertemuan_ke }}">
                                        <input type="checkbox" name="jadwal_ids[]" value="{{ $j->id }}" class="form-check-input check-item m-0" style="width: 1.15rem; height: 1.15rem; cursor: pointer;">
                                    </label>
                                @else
                                    <div class="d-flex justify-content-center align-items-center m-0 p-1" style="cursor: not-allowed;" title="Hanya jadwal berstatus draft yang dapat dipilih">
                                        <input type="checkbox" class="form-check-input m-0" disabled style="width: 1.15rem; height: 1.15rem; cursor: not-allowed;">
                                    </div>
                                @endif
                            </td>
                            <td class="text-muted small">{{ $jadwalList->firstItem() + $index }}</td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span class="badge bg-primary px-2 py-1">Ke-{{ $j->pertemuan_ke }}</span>
                                    @if ($j->is_generated)
                                        <span class="badge bg-light text-secondary border" title="Dibuat via auto-generate (Pola #{{ $j->pola_jadwal_id ?? '-' }})">
                                            <i class="bi bi-magic"></i>
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($j->isDraft())
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle d-inline-flex align-items-center gap-1 px-2 py-1">
                                        <i class="bi bi-clock-history"></i> Draft
                                    </span>
                                @elseif ($j->isDikonfirmasi())
                                    <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1 px-2 py-1">
                                        <i class="bi bi-check-circle"></i> Dikonfirmasi
                                    </span>
                                @elseif ($j->isDibatalkan())
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle d-inline-flex align-items-center gap-1 px-2 py-1">
                                        <i class="bi bi-x-circle"></i> Dibatalkan
                                    </span>
                                @endif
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
                            <td class="text-nowrap">
                                <div class="d-flex align-items-center gap-1">
                                    <i class="bi bi-person text-muted"></i>
                                    <span>{{ $j->pengajaran?->guru?->name }}</span>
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
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    {{-- Tombol Konfirmasi Satuan jika masih Draft --}}
                                    @if ($j->isDraft())
                                        <button type="button" class="btn btn-outline-success btn-sm py-1 px-2"
                                            title="Konfirmasi Pertemuan"
                                            onclick="document.getElementById('formKonfirmasi{{ $j->id }}').submit();">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    @endif

                                    {{-- Tombol Edit --}}
                                    <a href="{{ route('admin.jadwal.edit', $j) }}" class="btn btn-outline-primary btn-sm py-1 px-2" title="{{ $j->absensi_count > 0 ? 'Edit Topik (Waktu Terkunci)' : 'Edit Jadwal' }}">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    {{-- Tombol Batalkan / Hapus --}}
                                    @if ($j->absensi_count > 0)
                                        <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2"
                                            disabled
                                            title="Tidak dapat dibatalkan atau dihapus karena sudah terisi absensi">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @else
                                        {{-- Tombol Batalkan jika sudah dikonfirmasi tapi belum berabsensi --}}
                                        @if ($j->isDikonfirmasi())
                                            <button type="button" class="btn btn-outline-warning btn-sm py-1 px-2"
                                                title="Batalkan Pertemuan"
                                                onclick="if(confirm('Batalkan Jadwal Pertemuan ke-{{ $j->pertemuan_ke }}?')){ document.getElementById('formBatal{{ $j->id }}').submit(); }">
                                                <i class="bi bi-slash-circle"></i>
                                            </button>
                                        @endif

                                        <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteModal{{ $j->id }}"
                                            title="Hapus Pertemuan">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center py-4 text-muted">
                                <i class="bi bi-calendar-x fs-2 d-block mb-1"></i>
                                Tidak ada jadwal pertemuan yang ditemukan pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    {{-- Form tersembunyi untuk konfirmasi satuan & pembatalan --}}
    @foreach ($jadwalList as $j)
        @if ($j->isDraft())
            <form id="formKonfirmasi{{ $j->id }}" method="POST" action="{{ route('admin.jadwal.konfirmasi', $j) }}" style="display: none;">
                @csrf
            </form>
        @endif
        @if ($j->isDikonfirmasi() && $j->absensi_count == 0)
            <form id="formBatal{{ $j->id }}" method="POST" action="{{ route('admin.jadwal.batalkan', $j) }}" style="display: none;">
                @csrf
            </form>
        @endif
        @if ($j->absensi_count == 0)
            <x-modal-confirm
                id="deleteModal{{ $j->id }}"
                title="Hapus Jadwal Pertemuan"
                message="Apakah Anda yakin ingin menghapus Jadwal Pertemuan ke-{{ $j->pertemuan_ke }} tanggal {{ $j->tanggal->format('d/m/Y') }}?"
                confirmText="Ya, Hapus"
                confirmClass="btn-danger"
                :formAction="route('admin.jadwal.destroy', $j)"
                formMethod="DELETE"
            />
        @endif
    @endforeach

    <x-pagination :paginator="$jadwalList" />
</x-card>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkAll = document.getElementById('checkAll');
    const items = document.querySelectorAll('.check-item');
    const btnBulk = document.getElementById('btnBulkConfirm');
    const countSpan = document.getElementById('selectedCount');

    function updateState() {
        const checked = document.querySelectorAll('.check-item:checked');
        const count = checked.length;
        if (countSpan) countSpan.textContent = count;
        if (btnBulk) btnBulk.disabled = count === 0;
    }

    if (checkAll) {
        checkAll.addEventListener('change', function () {
            items.forEach(cb => {
                if (!cb.disabled) cb.checked = checkAll.checked;
            });
            updateState();
        });
    }

    items.forEach(cb => {
        cb.addEventListener('change', function () {
            updateState();
            if (!this.checked && checkAll) checkAll.checked = false;
        });
    });
});
</script>
@endsection
