@extends('layouts.app')

@section('title', 'Manajemen Tahun Ajaran')

@section('page-header')
<x-page-header
    title="Tahun Pelajaran"
    subtitle="Kelola periode kalender akademik dan tahun pelajaran aktif di sekolah."
    :breadcrumbs="[['label' => 'Tahun Ajaran', 'url' => '']]"
>
    <x-slot:actions>
        <a href="{{ route('admin.tahun-ajaran.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Tahun Pelajaran
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<x-toolbar :action="route('admin.tahun-ajaran.index')">
    <div class="col-md-5">
        <div class="input-group input-group-sm">
            <input type="text" name="search" class="form-control" placeholder="Cari tahun pelajaran..." value="{{ $search }}">
            <button class="btn btn-primary" type="submit" title="Cari">
                <i class="bi bi-search me-1"></i> Cari
            </button>
            @if ($search)
                <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-outline-secondary" title="Hapus Pencarian">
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
                    <th>Tahun Ajaran</th>
                    <th>Semester</th>
                    <th>Periode</th>
                    <th>Rombel Kelas</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 200px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tahunAjaran as $index => $item)
                    <tr>
                        <td class="text-secondary">{{ $tahunAjaran->firstItem() + $index }}</td>
                        <td class="fw-semibold text-body">{{ $item->nama }}</td>
                        <td>
                            <span class="badge {{ $item->semester === 'ganjil' ? 'bg-primary-lt text-primary' : 'bg-info-lt text-info' }}">
                                Semester {{ ucfirst($item->semester) }}
                            </span>
                        </td>
                        <td class="small text-secondary">
                            {{ \Carbon\Carbon::parse($item->tanggal_mulai)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($item->tanggal_selesai)->format('d/m/Y') }}
                        </td>
                        <td>
                            <span class="badge bg-secondary-lt text-secondary">
                                {{ $item->kelas_count }} Kelas
                            </span>
                        </td>
                        <td>
                            <x-status-badge :status="$item->is_aktif ? 'aktif' : 'nonaktif'" />
                        </td>
                        <td>
                            <x-action-buttons>
                                @if (!$item->is_aktif)
                                    <form method="POST" action="{{ route('admin.tahun-ajaran.toggle-aktif', $item) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success btn-sm" title="Jadikan Tahun Ajaran Aktif">
                                            <i class="bi bi-check-lg me-1"></i> Aktifkan
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('admin.tahun-ajaran.edit', $item) }}" class="btn btn-outline-primary btn-sm" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <button type="button" class="btn btn-outline-danger btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteModal{{ $item->id }}"
                                    title="Hapus"
                                    {{ $item->is_aktif ? 'disabled' : '' }}>
                                    <i class="bi bi-trash"></i>
                                </button>
                            </x-action-buttons>

                            <x-modal-confirm
                                id="deleteModal{{ $item->id }}"
                                title="Hapus Tahun Ajaran"
                                message="Apakah Anda yakin ingin menghapus Tahun Ajaran {{ $item->nama }} (Semester {{ ucfirst($item->semester) }})?"
                                confirmText="Ya, Hapus"
                                confirmClass="btn-danger"
                                :formAction="route('admin.tahun-ajaran.destroy', $item)"
                                formMethod="DELETE"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="bi-calendar3" title="Belum ada data Tahun Ajaran." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tahunAjaran->hasPages())
        <div class="card-footer">
            <x-pagination :paginator="$tahunAjaran" />
        </div>
    @endif
</div>
@endsection
