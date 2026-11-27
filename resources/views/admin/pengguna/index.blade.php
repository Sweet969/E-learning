@extends('layouts.app')

@section('title', 'Data Pengguna')

@section('page-header')
<x-page-header
    title="Manajemen Pengguna"
    subtitle="Kelola akun administrator, guru pengampu, dan siswa."
    :breadcrumbs="[['label' => 'Data Pengguna', 'url' => '']]"
>
    <x-slot:actions>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus me-1"></i> Tambah Pengguna
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<div class="d-flex gap-2 mb-3 flex-wrap">
    <a href="{{ route('admin.users.index', ['role' => 'all', 'search' => $search]) }}"
        class="btn btn-sm {{ $role === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">
        Semua <span class="badge {{ $role === 'all' ? 'bg-white text-primary' : 'bg-secondary-lt text-secondary' }} ms-1">{{ $counts['all'] }}</span>
    </a>
    <a href="{{ route('admin.users.index', ['role' => 'admin', 'search' => $search]) }}"
        class="btn btn-sm {{ $role === 'admin' ? 'btn-primary' : 'btn-outline-secondary' }}">
        Administrator <span class="badge {{ $role === 'admin' ? 'bg-white text-primary' : 'bg-secondary-lt text-secondary' }} ms-1">{{ $counts['admin'] }}</span>
    </a>
    <a href="{{ route('admin.users.index', ['role' => 'guru', 'search' => $search]) }}"
        class="btn btn-sm {{ $role === 'guru' ? 'btn-primary' : 'btn-outline-secondary' }}">
        Guru <span class="badge {{ $role === 'guru' ? 'bg-white text-primary' : 'bg-secondary-lt text-secondary' }} ms-1">{{ $counts['guru'] }}</span>
    </a>
    <a href="{{ route('admin.users.index', ['role' => 'siswa', 'search' => $search]) }}"
        class="btn btn-sm {{ $role === 'siswa' ? 'btn-primary' : 'btn-outline-secondary' }}">
        Siswa <span class="badge {{ $role === 'siswa' ? 'bg-white text-primary' : 'bg-secondary-lt text-secondary' }} ms-1">{{ $counts['siswa'] }}</span>
    </a>
</div>

<x-toolbar :action="route('admin.users.index')">
    <input type="hidden" name="role" value="{{ $role }}">
    <div class="col-md-5">
        <div class="input-group input-group-sm">
            <input type="text" name="search" class="form-control" placeholder="Cari nama atau NIP/NIS..." value="{{ $search }}">
            <button class="btn btn-primary" type="submit">
                <i class="bi bi-search me-1"></i> Cari
            </button>
            @if ($search)
                <a href="{{ route('admin.users.index', ['role' => $role]) }}" class="btn btn-outline-secondary" title="Reset Pencarian">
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
                    <th>NIP / NIS</th>
                    <th>Nama Lengkap</th>
                    <th>Peran</th>
                    <th>Status Akun</th>
                    <th class="text-end" style="width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $index => $u)
                    <tr>
                        <td class="text-secondary">{{ $users->firstItem() + $index }}</td>
                        <td>
                            <span class="badge bg-light text-dark border font-monospace">{{ $u->nip_nis }}</span>
                        </td>
                        <td class="fw-semibold text-body">{{ $u->name }}</td>
                        <td>
                            @if ($u->role === 'admin')
                                <span class="badge bg-danger-lt text-danger">ADMIN</span>
                            @elseif ($u->role === 'guru')
                                <span class="badge bg-primary-lt text-primary">GURU</span>
                            @else
                                <span class="badge bg-success-lt text-success">SISWA</span>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.toggle-active', $u) }}" class="d-inline">
                                @csrf
                                <button type="submit"
                                    class="btn btn-sm {{ $u->is_active ? 'btn-outline-success' : 'btn-outline-secondary' }}"
                                    title="Klik untuk ubah status akun"
                                    {{ $u->id === auth()->id() ? 'disabled' : '' }}>
                                    <i class="bi {{ $u->is_active ? 'bi-check-circle' : 'bi-x-circle' }} me-1"></i>
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td>
                            <x-action-buttons>
                                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-primary" title="Edit Pengguna">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                @if ($u->id !== auth()->id())
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteUser{{ $u->id }}"
                                        title="Hapus Pengguna">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @endif
                            </x-action-buttons>

                            @if ($u->id !== auth()->id())
                                <x-modal-confirm
                                    id="deleteUser{{ $u->id }}"
                                    title="Hapus Pengguna"
                                    message="Apakah Anda yakin ingin menghapus akun {{ $u->name }} ({{ $u->nip_nis }})? Tindakan ini tidak dapat dibatalkan jika akun memiliki relasi akademik."
                                    :formAction="route('admin.users.destroy', $u)"
                                    formMethod="DELETE"
                                    confirmText="Ya, Hapus"
                                    confirmClass="btn-danger"
                                />
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state icon="bi-people" title="Tidak ada data pengguna ditemukan." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
        <div class="card-footer">
            <x-pagination :paginator="$users" />
        </div>
    @endif
</div>
@endsection
