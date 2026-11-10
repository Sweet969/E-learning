@extends('layouts.app')

@section('title', 'Manajemen Rombel Kelas')

@section('content')
<x-breadcrumb :items="[['label' => 'Rombel Kelas', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Rombongan Belajar (Kelas)</h4>
        <p class="text-muted small mb-0">Kelola rombel kelas dan penetapan wali kelas per tahun ajaran.</p>
    </div>
    <a href="{{ route('admin.kelas.create') }}" class="btn btn-primary btn-sm d-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i> Tambah Rombel Kelas
    </a>
</div>

<x-card>
    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <form method="GET" action="{{ route('admin.kelas.index') }}" id="filterForm">
                <div class="d-flex gap-2">
                    <select name="tahun_ajaran_id" class="form-select form-select-sm" onchange="document.getElementById('filterForm').submit()">
                        <option value="">Semua Tahun Ajaran</option>
                        @foreach ($tahunAjaranList as $ta)
                            <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                                TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★ Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>
        <div class="col-md-4 ms-auto">
            <form method="GET" action="{{ route('admin.kelas.index') }}">
                <input type="hidden" name="tahun_ajaran_id" value="{{ $selectedTahunId }}">
                <div class="input-group input-group-sm">
                    <input type="text" name="search" class="form-control" placeholder="Cari rombel kelas..." value="{{ $search }}">
                    <button class="btn btn-outline-secondary" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                    @if ($search)
                        <a href="{{ route('admin.kelas.index', ['tahun_ajaran_id' => $selectedTahunId]) }}" class="btn btn-outline-danger">
                            <i class="bi bi-x"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Rombel Kelas</th>
                    <th>Jenjang / Tingkat</th>
                    <th>Tahun Ajaran</th>
                    <th>Wali Kelas</th>
                    <th>Total Siswa</th>
                    <th style="width: 220px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kelasList as $index => $k)
                    <tr>
                        <td>{{ $kelasList->firstItem() + $index }}</td>
                        <td>
                            <span class="fw-bold text-dark fs-6">{{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}</span>
                        </td>
                        <td>
                            <span class="badge bg-light text-secondary border">
                                {{ $k->jenjang }} / {{ $k->tingkat }}
                            </span>
                        </td>
                        <td>
                            <span class="small text-muted">
                                {{ $k->tahunAjaran->nama }} ({{ ucfirst($k->tahunAjaran->semester) }})
                            </span>
                        </td>
                        <td>
                            @if ($k->waliKelas)
                                <div class="fw-semibold text-dark">{{ $k->waliKelas->name }}</div>
                                <div class="small text-muted" style="font-size: 11px;">NIP: {{ $k->waliKelas->nip_nis }}</div>
                            @else
                                <span class="text-muted small fst-italic">Belum ditentukan</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary px-2 py-1">
                                <i class="bi bi-people me-1"></i> {{ $k->siswa_kelas_count }} Siswa
                            </span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center justify-content-center gap-1">
                                <a href="{{ route('admin.kelas.siswa', $k) }}" class="btn btn-outline-info btn-sm py-1 px-2" title="Kelola Siswa">
                                    <i class="bi bi-people"></i> Siswa
                                </a>

                                <a href="{{ route('admin.kelas.edit', $k) }}" class="btn btn-outline-primary btn-sm py-1 px-2" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                                <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#deleteModal{{ $k->id }}" 
                                    title="Hapus"
                                    {{ $k->siswa_kelas_count > 0 ? 'disabled' : '' }}>
                                    <i class="bi bi-trash"></i>
                                </button>

                                <x-modal-confirm 
                                    id="deleteModal{{ $k->id }}"
                                    title="Hapus Rombel Kelas"
                                    message="Apakah Anda yakin ingin menghapus kelas {{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}?"
                                    confirmText="Ya, Hapus"
                                    confirmClass="btn-danger"
                                    :formAction="route('admin.kelas.destroy', $k)"
                                    formMethod="DELETE"
                                />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-2 d-block mb-1"></i>
                            Belum ada rombel kelas yang terdaftar pada filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$kelasList" />
</x-card>
@endsection
