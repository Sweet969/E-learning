@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
<x-breadcrumb :items="[['label' => 'Data Pengguna', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Pengguna</h4>
        <p class="text-muted small mb-0">Kelola akun administrator, tenaga pendidik (guru), dan peserta didik (siswa).</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm d-flex align-items-center gap-1">
        <i class="bi bi-person-plus-fill"></i> Tambah Pengguna
    </a>
</div>

<!-- Role Filter Pills -->
<div class="d-flex gap-2 mb-3 flex-wrap">
    <a href="{{ route('admin.users.index', ['role' => 'all', 'search' => $search]) }}" 
        class="btn btn-sm {{ $role === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">
        Semua Pengguna <span class="badge {{ $role === 'all' ? 'bg-light text-primary' : 'bg-secondary' }} ms-1">{{ $counts['all'] }}</span>
    </a>
    <a href="{{ route('admin.users.index', ['role' => 'admin', 'search' => $search]) }}" 
        class="btn btn-sm {{ $role === 'admin' ? 'btn-primary' : 'btn-outline-secondary' }}">
        Administrator <span class="badge {{ $role === 'admin' ? 'bg-light text-primary' : 'bg-secondary' }} ms-1">{{ $counts['admin'] }}</span>
    </a>
    <a href="{{ route('admin.users.index', ['role' => 'guru', 'search' => $search]) }}" 
        class="btn btn-sm {{ $role === 'guru' ? 'btn-primary' : 'btn-outline-secondary' }}">
        Guru <span class="badge {{ $role === 'guru' ? 'bg-light text-primary' : 'bg-secondary' }} ms-1">{{ $counts['guru'] }}</span>
    </a>
    <a href="{{ route('admin.users.index', ['role' => 'siswa', 'search' => $search]) }}" 
        class="btn btn-sm {{ $role === 'siswa' ? 'btn-primary' : 'btn-outline-secondary' }}">
        Siswa <span class="badge {{ $role === 'siswa' ? 'bg-light text-primary' : 'bg-secondary' }} ms-1">{{ $counts['siswa'] }}</span>
    </a>
</div>

<x-card>
    <div class="row g-2 mb-3">
        <div class="col-md-4">
            <form method="GET" action="{{ route('admin.users.index') }}">
                <input type="hidden" name="role" value="{{ $role }}">
                <div class="input-group input-group-sm">
                    <input type="text" name="search" class="form-control" placeholder="Cari nama atau NIP/NIS..." value="{{ $search }}">
                    <button class="btn btn-outline-secondary" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                    @if ($search)
                        <a href="{{ route('admin.users.index', ['role' => $role]) }}" class="btn btn-outline-danger">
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
                    <th>NIP / NIS</th>
                    <th>Nama Lengkap</th>
                    <th>Role</th>
                    <th>Status Akun</th>
                    <th style="width: 200px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $index => $u)
                    <tr>
                        <td>{{ $users->firstItem() + $index }}</td>
                        <td>
                            <span class="badge bg-light text-dark border font-monospace">{{ $u->nip_nis }}</span>
                        </td>
                        <td class="fw-semibold text-dark">{{ $u->name }}</td>
                        <td>
                            @if ($u->role === 'admin')
                                <span class="badge bg-danger-subtle text-danger">ADMIN</span>
                            @elseif ($u->role === 'guru')
                                <span class="badge bg-primary-subtle text-primary">GURU</span>
                            @else
                                <span class="badge bg-success-subtle text-success">SISWA</span>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.toggle-active', $u) }}" class="d-inline">
                                @csrf
                                <button type="submit" 
                                    class="btn btn-sm py-0 px-2 {{ $u->is_active ? 'btn-outline-success' : 'btn-outline-secondary' }}" 
                                    title="Klik untuk ubah status akun"
                                    {{ $u->id === auth()->id() ? 'disabled' : '' }}>
                                    <i class="bi {{ $u->is_active ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }} me-1"></i>
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td>
                            <div class="d-flex align-items-center justify-content-center gap-1">
                                <!-- Tombol Reset Password -->
                                <button type="button" class="btn btn-outline-warning btn-sm py-1 px-2" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#resetPasswordModal{{ $u->id }}" 
                                    title="Reset Password">
                                    <i class="bi bi-key"></i>
                                </button>

                                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-outline-primary btn-sm py-1 px-2" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                                <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#deleteModal{{ $u->id }}" 
                                    title="Hapus"
                                    {{ $u->id === auth()->id() ? 'disabled' : '' }}>
                                    <i class="bi bi-trash"></i>
                                </button>

                                <!-- Modal Reset Password -->
                                <div class="modal fade text-start" id="resetPasswordModal{{ $u->id }}" tabindex="-1" aria-labelledby="resetModalLabel{{ $u->id }}" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold" id="resetModalLabel{{ $u->id }}">Reset Password Pengguna</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <form method="POST" action="{{ route('admin.users.reset-password', $u) }}">
                                                @csrf
                                                <div class="modal-body">
                                                    <p class="small text-muted mb-3">
                                                        Masukkan password baru untuk pengguna <strong>{{ $u->name }}</strong> (ID: {{ $u->nip_nis }}).
                                                    </p>

                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Password Baru <span class="text-danger">*</span></label>
                                                        <input type="password" name="password" class="form-control form-control-sm" placeholder="Minimal 6 karakter" required>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                                                        <input type="password" name="password_confirmation" class="form-control form-control-sm" placeholder="Ulangi password baru" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-warning btn-sm">Simpan Password Baru</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Modal Hapus -->
                                <x-modal-confirm 
                                    id="deleteModal{{ $u->id }}"
                                    title="Hapus Pengguna"
                                    message="Apakah Anda yakin ingin menghapus akun pengguna {{ $u->name }} ({{ $u->nip_nis }})?"
                                    confirmText="Ya, Hapus"
                                    confirmClass="btn-danger"
                                    :formAction="route('admin.users.destroy', $u)"
                                    formMethod="DELETE"
                                />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="bi bi-people fs-2 d-block mb-1"></i>
                            Tidak ada pengguna ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$users" />
</x-card>
@endsection
