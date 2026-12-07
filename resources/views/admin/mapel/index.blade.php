@extends('layouts.app')

@section('title', 'Manajemen Mata Pelajaran')

@section('page-header')
<x-page-header
    title="Mata Pelajaran"
    subtitle="Kelola daftar mata pelajaran sekolah per tahun pelajaran."
    :breadcrumbs="[['label' => 'Mata Pelajaran', 'url' => '']]"
>
    <x-slot:actions>
        <a href="{{ route('admin.mapel.create', ['tahun_ajaran_id' => $selectedTahunId]) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Mata Pelajaran
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
@include('admin.jadwal-mapel._tabs')
<x-toolbar :action="route('admin.mapel.index')">
    <div class="col-md-5">
        <label class="form-label small text-secondary mb-1" for="taSelect">Tahun Pelajaran</label>
        <select name="tahun_ajaran_id" id="taSelect" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Tahun Pelajaran</option>
            @foreach ($tahunAjaranList as $ta)
                <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                    {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★ Aktif' : '' }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-5 ms-auto">
        <label class="form-label small text-secondary mb-1" for="mapelSearch">Pencarian</label>
        <div class="input-group input-group-sm">
            <input type="text" name="search" id="mapelSearch" class="form-control" placeholder="Cari kode atau nama mapel..." value="{{ $search }}">
            <button class="btn btn-primary" type="submit" title="Cari">
                <i class="bi bi-search me-1"></i> Cari
            </button>
            @if ($search)
                <a href="{{ route('admin.mapel.index', ['tahun_ajaran_id' => $selectedTahunId]) }}" class="btn btn-outline-secondary" title="Reset Pencarian">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
        </div>
    </div>
</x-toolbar>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead>
                <tr>
                    <th style="width: 50px;">No</th>
                    <th style="width: 110px;">Kode</th>
                    <th>Nama Mata Pelajaran</th>
                    <th>Tahun Ajaran</th>
                    <th>Deskripsi</th>
                    <th>Penugasan Guru</th>
                    <th class="text-end" style="width: 120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($mataPelajaran as $index => $m)
                    <tr>
                        <td class="text-secondary">{{ $mataPelajaran->firstItem() + $index }}</td>
                        <td>
                            <span class="badge bg-primary-lt text-primary fw-semibold">{{ $m->kode }}</span>
                        </td>
                        <td class="fw-semibold text-body">{{ $m->nama }}</td>
                        <td>
                            @if ($m->tahunAjaran)
                                <span class="badge {{ $m->tahunAjaran->is_aktif ? 'bg-success-lt text-success' : 'bg-secondary-lt text-secondary' }}">
                                    {{ $m->tahunAjaran->nama }} ({{ ucfirst($m->tahunAjaran->semester) }})
                                </span>
                            @else
                                <span class="text-secondary">—</span>
                            @endif
                        </td>
                        <td class="small text-secondary">{{ $m->deskripsi ?? '—' }}</td>
                        <td>
                            <span class="badge bg-secondary-lt text-secondary">{{ $m->pengajaran_count }} Kelas</span>
                        </td>
                        <td>
                            <x-action-buttons>
                                <a href="{{ route('admin.mapel.edit', $m) }}" class="btn btn-outline-primary btn-sm" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <button type="button" class="btn btn-outline-danger btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteModal{{ $m->id }}"
                                    title="Hapus"
                                    {{ $m->pengajaran_count > 0 ? 'disabled' : '' }}>
                                    <i class="bi bi-trash"></i>
                                </button>
                            </x-action-buttons>

                            <x-modal-confirm
                                id="deleteModal{{ $m->id }}"
                                title="Hapus Mata Pelajaran"
                                message="Apakah Anda yakin ingin menghapus mata pelajaran {{ $m->nama }} ({{ $m->kode }})?"
                                confirmText="Ya, Hapus"
                                confirmClass="btn-danger"
                                :formAction="route('admin.mapel.destroy', $m)"
                                formMethod="DELETE"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="bi-book" title="Belum ada data mata pelajaran." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($mataPelajaran->hasPages())
        <div class="card-footer">
            <x-pagination :paginator="$mataPelajaran" />
        </div>
    @endif
</div>
@endsection
