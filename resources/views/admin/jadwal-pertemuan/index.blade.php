@extends('layouts.app')

@section('title', 'Manajemen Jadwal Pertemuan')

@section('page-header')
<x-page-header
    title="Manajemen Jadwal Pertemuan"
    subtitle="Kelola jadwal kegiatan belajar mengajar (KBM), periksa draft jadwal, dan konfirmasi sesi kelas."
    :breadcrumbs="[['label' => 'Jadwal Pertemuan', 'url' => '']]"
>
    <x-slot:actions>
        <a href="{{ route('admin.jadwal.pola.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-arrow-repeat me-1"></i> Pola &amp; Buat Otomatis
        </a>
        <a href="{{ route('admin.jadwal.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Jadwal Manual
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
@include('admin.jadwal-mapel._tabs')
<x-toolbar :action="route('admin.jadwal.index')">
    <div class="col-md-4 col-lg-2">
        <label class="form-label small text-secondary mb-1">Tahun Pelajaran</label>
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
        <label class="form-label small text-secondary mb-1">Kelas</label>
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
        <label class="form-label small text-secondary mb-1">Guru</label>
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
        <label class="form-label small text-secondary mb-1">Status</label>
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <option value="draft" {{ $selectedStatus === 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="dikonfirmasi" {{ $selectedStatus === 'dikonfirmasi' ? 'selected' : '' }}>Dikonfirmasi</option>
            <option value="dibatalkan" {{ $selectedStatus === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
        </select>
    </div>

    <div class="col-md-4 col-lg-2">
        <label class="form-label small text-secondary mb-1">Tanggal</label>
        <input type="date" name="tanggal" class="form-control form-control-sm @error('tanggal') is-invalid @enderror" value="{{ old('tanggal', $selectedTanggal) }}">
        @error('tanggal')
            <div class="invalid-feedback d-block small">{{ $message }}</div>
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
</x-toolbar>

<div class="card">
    <form method="POST" action="{{ route('admin.jadwal.bulk-konfirmasi') }}" id="bulkConfirmForm">
        @csrf
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
            <div class="small text-secondary">
                Pilih pertemuan berstatus <strong>Draft</strong> untuk konfirmasi massal.
            </div>
            <button type="submit" class="btn btn-success btn-sm" id="btnBulkConfirm" disabled>
                <i class="bi bi-check-all me-1"></i> Konfirmasi Terpilih (<span id="selectedCount">0</span>)
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th style="width: 44px;" class="text-center p-1">
                            <label class="d-flex justify-content-center align-items-center m-0 p-1" style="cursor: pointer;" title="Pilih Semua Draft">
                                <input type="checkbox" class="form-check-input m-0" id="checkAll" style="cursor: pointer;">
                            </label>
                        </th>
                        <th style="width: 45px;">No</th>
                        <th>Pertemuan</th>
                        <th>Status</th>
                        <th>Hari, Tanggal</th>
                        <th>Jam</th>
                        <th>Rombel Kelas</th>
                        <th>Mata Pelajaran</th>
                        <th>Guru Pengampu</th>
                        <th>Absensi</th>
                        <th class="text-end" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jadwalList as $index => $j)
                        <tr>
                            <td class="text-center p-1">
                                @if ($j->isDraft())
                                    <label class="d-flex justify-content-center align-items-center m-0 p-1" style="cursor: pointer;" title="Pilih pertemuan ke-{{ $j->pertemuan_ke }}">
                                        <input type="checkbox" name="jadwal_ids[]" value="{{ $j->id }}" class="form-check-input check-item m-0" style="cursor: pointer;">
                                    </label>
                                @else
                                    <div class="d-flex justify-content-center align-items-center m-0 p-1" title="Hanya jadwal berstatus draft yang dapat dipilih">
                                        <input type="checkbox" class="form-check-input m-0" disabled>
                                    </div>
                                @endif
                            </td>
                            <td class="text-secondary small">{{ $jadwalList->firstItem() + $index }}</td>
                            <td>
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span class="badge bg-primary-lt text-primary fw-semibold">Ke-{{ $j->pertemuan_ke }}</span>
                                    @if ($j->is_generated)
                                        <span class="badge bg-secondary-lt text-secondary" title="Dibuat via auto-generate (Pola #{{ $j->pola_jadwal_id ?? '-' }})">
                                            <i class="bi bi-magic"></i>
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($j->isDraft())
                                    <span class="badge bg-warning-lt text-warning"><i class="bi bi-clock-history me-1"></i>Draft</span>
                                @elseif ($j->isDikonfirmasi())
                                    <span class="badge bg-success-lt text-success"><i class="bi bi-check-circle me-1"></i>Dikonfirmasi</span>
                                @elseif ($j->isDibatalkan())
                                    <span class="badge bg-danger-lt text-danger"><i class="bi bi-x-circle me-1"></i>Dibatalkan</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold text-body text-nowrap">
                                    {{ \Carbon\Carbon::parse($j->tanggal)->locale('id')->translatedFormat('l, d M Y') }}
                                </div>
                                @if ($j->topik)
                                    <div class="small text-secondary text-truncate" style="max-width: 220px;" title="{{ $j->topik }}">
                                        {{ $j->topik }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace text-nowrap">
                                    {{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}
                                </span>
                            </td>
                            <td class="fw-semibold text-body text-nowrap">
                                {{ $j->pengajaran?->kelas?->jenjang }} {{ $j->pengajaran?->kelas?->tingkat }} - {{ $j->pengajaran?->kelas?->nama }}
                            </td>
                            <td>
                                @if ($j->pengajaran?->mataPelajaran?->kode)
                                    <span class="badge bg-primary-lt text-primary font-monospace me-1">{{ $j->pengajaran?->mataPelajaran?->kode }}</span>
                                @endif
                                <span class="fw-medium text-body">{{ $j->pengajaran?->mataPelajaran?->nama }}</span>
                            </td>
                            <td class="text-nowrap text-secondary">
                                {{ $j->pengajaran?->guru?->name }}
                            </td>
                            <td>
                                @if ($j->absensi_count > 0)
                                    <span class="badge bg-success-lt text-success">Terisi ({{ $j->absensi_count }})</span>
                                @else
                                    <span class="badge bg-warning-lt text-warning">Belum Diisi</span>
                                @endif
                            </td>
                            <td>
                                <x-action-buttons>
                                    @if ($j->isDraft())
                                        <button type="button" class="btn btn-outline-success btn-sm"
                                            title="Konfirmasi Pertemuan"
                                            onclick="document.getElementById('formKonfirmasi{{ $j->id }}').submit();">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    @endif

                                    <a href="{{ route('admin.jadwal.edit', $j) }}" class="btn btn-outline-primary btn-sm" title="{{ $j->absensi_count > 0 ? 'Edit Topik (Waktu Terkunci)' : 'Edit Jadwal' }}">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    @if ($j->absensi_count > 0)
                                        <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Tidak dapat dihapus karena sudah terisi absensi">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @else
                                        @if ($j->isDikonfirmasi())
                                            <button type="button" class="btn btn-outline-warning btn-sm"
                                                title="Batalkan Pertemuan"
                                                onclick="if(confirm('Batalkan Jadwal Pertemuan ke-{{ $j->pertemuan_ke }}?')){ document.getElementById('formBatal{{ $j->id }}').submit(); }">
                                                <i class="bi bi-slash-circle"></i>
                                            </button>
                                        @endif

                                        <button type="button" class="btn btn-outline-danger btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteModal{{ $j->id }}"
                                            title="Hapus Pertemuan">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                </x-action-buttons>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <x-empty-state icon="bi-calendar-x" title="Tidak ada jadwal pertemuan yang ditemukan pada filter ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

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

    @if ($jadwalList->hasPages())
        <div class="card-footer">
            <x-pagination :paginator="$jadwalList" />
        </div>
    @endif
</div>

@push('scripts')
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
@endpush
@endsection
