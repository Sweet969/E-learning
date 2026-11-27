@extends('layouts.app')

@section('title', 'Manajemen Rombel Kelas')

@section('page-header')
<x-page-header
    title="Kelas & Rombel"
    subtitle="Kelola daftar kelas, pembagian rombongan belajar, dan wali kelas per tahun pelajaran."
    :breadcrumbs="[['label' => 'Rombel Kelas', 'url' => '']]"
>
    <x-slot:actions>
        <a href="{{ route('admin.kelas.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Kelas
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<x-toolbar :action="route('admin.kelas.index')">
    <div class="col-md-5">
        <label class="form-label small text-secondary mb-1" for="kelasTaFilter">Tahun Pelajaran</label>
        <select name="tahun_ajaran_id" id="kelasTaFilter" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Tahun Pelajaran</option>
            @foreach ($tahunAjaranList as $ta)
                <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                    TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★ Aktif' : '' }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-5 ms-auto">
        <label class="form-label small text-secondary mb-1" for="kelasSearch">Pencarian</label>
        <div class="input-group input-group-sm">
            <input type="text" name="search" id="kelasSearch" class="form-control" placeholder="Cari nama kelas..." value="{{ $search }}">
            <button class="btn btn-primary" type="submit" title="Cari">
                <i class="bi bi-search me-1"></i> Cari
            </button>
            @if ($search)
                <a href="{{ route('admin.kelas.index', ['tahun_ajaran_id' => $selectedTahunId]) }}" class="btn btn-outline-secondary" title="Reset Pencarian">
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
                    <th>Rombel Kelas</th>
                    <th>Jenjang / Tingkat</th>
                    <th>Tahun Ajaran</th>
                    <th>Wali Kelas</th>
                    <th>Total Siswa</th>
                    <th class="text-end" style="width: 190px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kelasList as $index => $k)
                    <tr>
                        <td class="text-secondary">{{ $kelasList->firstItem() + $index }}</td>
                        <td class="fw-semibold text-body">
                            {{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}
                        </td>
                        <td>
                            <span class="badge bg-secondary-lt text-secondary">{{ $k->jenjang }} / {{ $k->tingkat }}</span>
                        </td>
                        <td class="small text-secondary">
                            {{ $k->tahunAjaran->nama }} ({{ ucfirst($k->tahunAjaran->semester) }})
                        </td>
                        <td>
                            @if ($k->waliKelas)
                                <div class="fw-semibold text-body">{{ $k->waliKelas->name }}</div>
                                <div class="small text-secondary">NIP: {{ $k->waliKelas->nip_nis }}</div>
                            @else
                                <span class="text-secondary small fst-italic">Belum ditentukan</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-lt text-primary">
                                <i class="bi bi-people me-1"></i>{{ $k->siswa_kelas_count }} Siswa
                            </span>
                        </td>
                        <td>
                            <x-action-buttons>
                                <a href="{{ route('admin.kelas.siswa', $k) }}" class="btn btn-outline-primary btn-sm" title="Kelola Anggota Siswa">
                                    <i class="bi bi-people me-1"></i> Siswa
                                </a>

                                <a href="{{ route('admin.kelas.edit', $k) }}" class="btn btn-outline-secondary btn-sm" title="Edit Kelas">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <button type="button" class="btn btn-outline-danger btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteModal{{ $k->id }}"
                                    title="{{ $k->siswa_kelas_count > 0 ? 'Tidak dapat dihapus karena masih memiliki siswa terdaftar' : 'Hapus Kelas' }}"
                                    {{ $k->siswa_kelas_count > 0 ? 'disabled' : '' }}>
                                    <i class="bi bi-trash"></i>
                                </button>
                            </x-action-buttons>

                            <x-modal-confirm
                                id="deleteModal{{ $k->id }}"
                                title="Hapus Rombel Kelas"
                                message="Apakah Anda yakin ingin menghapus kelas {{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}?"
                                confirmText="Ya, Hapus"
                                confirmClass="btn-danger"
                                :formAction="route('admin.kelas.destroy', $k)"
                                formMethod="DELETE"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="bi-diagram-3" title="Belum ada rombel kelas terdaftar." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($kelasList->hasPages())
        <div class="card-footer">
            <x-pagination :paginator="$kelasList" />
        </div>
    @endif
</div>
@endsection
