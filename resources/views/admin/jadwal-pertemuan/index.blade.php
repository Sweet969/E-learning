@extends('layouts.app')

@section('title', 'Manajemen Jadwal Pertemuan')

@section('content')
<x-breadcrumb :items="[['label' => 'Jadwal Pertemuan', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Jadwal Pertemuan</h4>
        <p class="text-muted small mb-0">Kelola jadwal pertemuan kegiatan belajar mengajar (KBM) dan sesi absensi.</p>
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
        <div class="col-md-3">
            <select name="tahun_ajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Tahun Ajaran</option>
                @foreach ($tahunAjaranList as $ta)
                    <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                        TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Rombel Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>
                        {{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <select name="guru_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Guru</option>
                @foreach ($guruList as $g)
                    <option value="{{ $g->id }}" {{ $selectedGuruId == $g->id ? 'selected' : '' }}>
                        {{ $g->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3 d-flex gap-2">
            <input type="date" name="tanggal" class="form-control form-control-sm" value="{{ $selectedTanggal }}" onchange="this.form.submit()" placeholder="Tanggal">
            @if ($selectedTahunId || $selectedKelasId || $selectedGuruId || $selectedTanggal)
                <a href="{{ route('admin.jadwal.index') }}" class="btn btn-outline-danger btn-sm text-nowrap">
                    <i class="bi bi-x-circle"></i> Reset
                </a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Pertemuan</th>
                    <th>Hari, Tanggal</th>
                    <th>Jam</th>
                    <th>Rombel Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Status Absensi</th>
                    <th style="width: 120px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($jadwalList as $index => $j)
                    <tr>
                        <td>{{ $jadwalList->firstItem() + $index }}</td>
                        <td>
                            <span class="badge bg-primary px-2 py-1">Ke-{{ $j->pertemuan_ke }}</span>
                            @if ($j->is_generated)
                                <span class="badge bg-light text-secondary border ms-1" title="Dibuat via auto-generate"><i class="bi bi-magic"></i></span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($j->tanggal)->translatedFormat('l, d M Y') }}</div>
                            @if ($j->topik)
                                <div class="small text-muted" style="font-size: 11px;">Topik: {{ $j->topik }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                <i class="bi bi-clock me-1"></i>
                                {{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}
                            </span>
                        </td>
                        <td class="fw-semibold">{{ $j->pengajaran?->kelas?->jenjang }} {{ $j->pengajaran?->kelas?->tingkat }} - {{ $j->pengajaran?->kelas?->nama }}</td>
                        <td>
                            <span class="badge bg-light text-primary border me-1">{{ $j->pengajaran?->mataPelajaran?->kode }}</span>
                            {{ $j->pengajaran?->mataPelajaran?->nama }}
                        </td>
                        <td>{{ $j->pengajaran?->guru?->name }}</td>
                        <td>
                            @if ($j->absensi_count > 0)
                                <span class="badge bg-success-subtle text-success">
                                    <i class="bi bi-check2-circle me-1"></i> Terisi ({{ $j->absensi_count }})
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning">
                                    <i class="bi bi-hourglass me-1"></i> Belum Diisi
                                </span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex align-items-center justify-content-center gap-1">
                                <a href="{{ route('admin.jadwal.edit', $j) }}" class="btn btn-outline-primary btn-sm py-1 px-2" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                                <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#deleteModal{{ $j->id }}" 
                                    title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>

                                <x-modal-confirm 
                                    id="deleteModal{{ $j->id }}"
                                    title="Hapus Jadwal Pertemuan"
                                    message="Apakah Anda yakin ingin menghapus Jadwal Pertemuan ke-{{ $j->pertemuan_ke }} tanggal {{ $j->tanggal->format('d/m/Y') }}? Seluruh data absensi terkait juga akan terhapus."
                                    confirmText="Ya, Hapus"
                                    confirmClass="btn-danger"
                                    :formAction="route('admin.jadwal.destroy', $j)"
                                    formMethod="DELETE"
                                />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            <i class="bi bi-calendar-x fs-2 d-block mb-1"></i>
                            Tidak ada jadwal pertemuan yang ditemukan pada filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$jadwalList" />
</x-card>
@endsection
