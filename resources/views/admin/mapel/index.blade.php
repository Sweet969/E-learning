@extends('layouts.app')

@section('title', 'Manajemen Mata Pelajaran')

@section('content')
<x-breadcrumb :items="[['label' => 'Mata Pelajaran', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Mata Pelajaran</h4>
        <p class="text-muted small mb-0">Kelola daftar kurikulum mata pelajaran institusi per tahun ajaran.</p>
    </div>
    <a href="{{ route('admin.mapel.create', ['tahun_ajaran_id' => $selectedTahunId]) }}" class="btn btn-primary btn-sm d-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i> Tambah Mata Pelajaran
    </a>
</div>

<x-card>
    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <form method="GET" action="{{ route('admin.mapel.index') }}" id="filterTaForm">
                @if ($search)
                    <input type="hidden" name="search" value="{{ $search }}">
                @endif
                <div class="input-group input-group-sm">
                    <label class="input-group-text bg-light text-muted" for="taSelect">Tahun Ajaran</label>
                    <select name="tahun_ajaran_id" id="taSelect" class="form-select" onchange="document.getElementById('filterTaForm').submit()">
                        <option value="">Semua Tahun Ajaran</option>
                        @foreach ($tahunAjaranList as $ta)
                            <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                                {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★ Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>
        <div class="col-md-4">
            <form method="GET" action="{{ route('admin.mapel.index') }}">
                @if ($selectedTahunId)
                    <input type="hidden" name="tahun_ajaran_id" value="{{ $selectedTahunId }}">
                @endif
                <div class="input-group input-group-sm">
                    <input type="text" name="search" class="form-control" placeholder="Cari kode atau nama..." value="{{ $search }}">
                    <button class="btn btn-outline-secondary" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                    @if ($search)
                        <a href="{{ route('admin.mapel.index', ['tahun_ajaran_id' => $selectedTahunId]) }}" class="btn btn-outline-danger">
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
                    <th style="width: 120px;">Kode</th>
                    <th>Nama Mata Pelajaran</th>
                    <th>Tahun Ajaran</th>
                    <th>Deskripsi</th>
                    <th>Penugasan Guru</th>
                    <th style="width: 120px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($mataPelajaran as $index => $m)
                    <tr>
                        <td>{{ $mataPelajaran->firstItem() + $index }}</td>
                        <td>
                            <span class="badge bg-primary px-2 py-1">{{ $m->kode }}</span>
                        </td>
                        <td class="fw-bold text-dark">{{ $m->nama }}</td>
                        <td>
                            @if ($m->tahunAjaran)
                                <span class="badge {{ $m->tahunAjaran->is_aktif ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $m->tahunAjaran->nama }} ({{ ucfirst($m->tahunAjaran->semester) }})
                                </span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="small text-muted">{{ $m->deskripsi ?? '—' }}</td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                {{ $m->pengajaran_count }} Kelas
                            </span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center justify-content-center gap-1">
                                <a href="{{ route('admin.mapel.edit', $m) }}" class="btn btn-outline-primary btn-sm py-1 px-2" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                                <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#deleteModal{{ $m->id }}" 
                                    title="Hapus"
                                    {{ $m->pengajaran_count > 0 ? 'disabled' : '' }}>
                                    <i class="bi bi-trash"></i>
                                </button>

                                <x-modal-confirm 
                                    id="deleteModal{{ $m->id }}"
                                    title="Hapus Mata Pelajaran"
                                    message="Apakah Anda yakin ingin menghapus mata pelajaran {{ $m->nama }} ({{ $m->kode }})?"
                                    confirmText="Ya, Hapus"
                                    confirmClass="btn-danger"
                                    :formAction="route('admin.mapel.destroy', $m)"
                                    formMethod="DELETE"
                                />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-2 d-block mb-1"></i>
                            Belum ada data mata pelajaran.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$mataPelajaran" />
</x-card>
@endsection
