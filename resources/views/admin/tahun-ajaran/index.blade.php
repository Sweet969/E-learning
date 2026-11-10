@extends('layouts.app')

@section('title', 'Manajemen Tahun Ajaran')

@section('content')
<x-breadcrumb :items="[['label' => 'Tahun Ajaran', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Tahun Ajaran</h4>
        <p class="text-muted small mb-0">Kelola kalender akademik dan tahun ajaran aktif sistem.</p>
    </div>
    <a href="{{ route('admin.tahun-ajaran.create') }}" class="btn btn-primary btn-sm d-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i> Tambah Tahun Ajaran
    </a>
</div>

<x-card>
    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <form method="GET" action="{{ route('admin.tahun-ajaran.index') }}">
                <div class="input-group input-group-sm">
                    <input type="text" name="search" class="form-control" placeholder="Cari tahun ajaran..." value="{{ $search }}">
                    <button class="btn btn-outline-secondary" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                    @if ($search)
                        <a href="{{ route('admin.tahun-ajaran.index') }}" class="btn btn-outline-danger">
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
                    <th>Tahun Ajaran</th>
                    <th>Semester</th>
                    <th>Periode</th>
                    <th>Rombel Kelas</th>
                    <th>Status</th>
                    <th style="width: 220px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tahunAjaran as $index => $item)
                    <tr>
                        <td>{{ $tahunAjaran->firstItem() + $index }}</td>
                        <td class="fw-bold text-dark">{{ $item->nama }}</td>
                        <td>
                            <span class="badge {{ $item->semester === 'ganjil' ? 'bg-primary-subtle text-primary' : 'bg-info-subtle text-info' }}">
                                Semester {{ ucfirst($item->semester) }}
                            </span>
                        </td>
                        <td class="small text-muted">
                            {{ \Carbon\Carbon::parse($item->tanggal_mulai)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($item->tanggal_selesai)->format('d/m/Y') }}
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                {{ $item->kelas_count }} Kelas
                            </span>
                        </td>
                        <td>
                            @if ($item->is_aktif)
                                <span class="badge bg-success d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-check-circle-fill"></i> Aktif
                                </span>
                            @else
                                <span class="badge bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex align-items-center justify-content-center gap-1">
                                @if (!$item->is_aktif)
                                    <form method="POST" action="{{ route('admin.tahun-ajaran.toggle-aktif', $item) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success btn-sm py-1 px-2" title="Jadikan Tahun Ajaran Aktif">
                                            <i class="bi bi-check-lg"></i> Aktifkan
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('admin.tahun-ajaran.edit', $item) }}" class="btn btn-outline-primary btn-sm py-1 px-2" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                                <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#deleteModal{{ $item->id }}" 
                                    title="Hapus"
                                    {{ $item->is_aktif ? 'disabled' : '' }}>
                                    <i class="bi bi-trash"></i>
                                </button>

                                <x-modal-confirm 
                                    id="deleteModal{{ $item->id }}"
                                    title="Hapus Tahun Ajaran"
                                    message="Apakah Anda yakin ingin menghapus Tahun Ajaran {{ $item->nama }} (Semester {{ ucfirst($item->semester) }})?"
                                    confirmText="Ya, Hapus"
                                    confirmClass="btn-danger"
                                    :formAction="route('admin.tahun-ajaran.destroy', $item)"
                                    formMethod="DELETE"
                                />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-2 d-block mb-1"></i>
                            Belum ada data Tahun Ajaran.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$tahunAjaran" />
</x-card>
@endsection
