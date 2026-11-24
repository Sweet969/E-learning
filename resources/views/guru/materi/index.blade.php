@extends('layouts.app')

@section('title', 'Materi Pembelajaran')

@section('content')
<x-breadcrumb :items="[['label' => 'Materi Pembelajaran', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Materi Pembelajaran</h4>
        <p class="text-muted small mb-0">Kelola dan unggah modul/berkas materi pembelajaran untuk kelas yang Anda ampu.</p>
    </div>
    <div>
        <a href="{{ route('guru.materi.create', ['pengajaran_id' => $selectedPengajaranId]) }}" class="btn btn-primary">
            <i class="bi bi-cloud-arrow-up me-1"></i> Unggah Materi Baru
        </a>
    </div>
</div>

<x-card>
    <form method="GET" action="{{ route('guru.materi.index') }}" class="row g-2 mb-3">
        <div class="col-md-5">
            <select name="pengajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Rombel & Mata Pelajaran</option>
                @foreach ($pengajaranList as $p)
                    <option value="{{ $p->id }}" {{ $selectedPengajaranId == $p->id ? 'selected' : '' }}>
                        Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            @if ($selectedPengajaranId)
                <a href="{{ route('guru.materi.index') }}" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-x-circle me-1"></i> Reset Filter
                </a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">Urutan</th>
                    <th>Judul & Deskripsi</th>
                    <th>Kelas & Mata Pelajaran</th>
                    <th>Berkas File</th>
                    <th>Tanggal Dibuat</th>
                    <th style="width: 140px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($materiList as $m)
                    <tr>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border">{{ $m->urutan }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $m->judul }}</div>
                            @if ($m->deskripsi)
                                <div class="text-muted small mt-1 text-truncate" style="max-width: 320px;">
                                    {{ Str::limit($m->deskripsi, 90) }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                {{ $m->pengajaran->kelas->nama_lengkap }}
                            </span>
                            <div class="small text-muted mt-1">{{ $m->pengajaran->mataPelajaran->nama }}</div>
                        </td>
                        <td>
                            @if ($m->file_path)
                                <a href="{{ route('guru.materi.download', $m) }}" class="btn btn-sm btn-outline-secondary py-1 px-2 d-inline-flex align-items-center gap-1" title="{{ $m->file_name }}">
                                    <i class="bi {{ $m->file_icon }}"></i>
                                    <span class="small text-uppercase">{{ $m->file_extension ?: 'FILE' }}</span>
                                    <i class="bi bi-download ms-1"></i>
                                </a>
                                <div class="small text-muted text-truncate mt-1" style="max-width: 150px;" title="{{ $m->file_name }}">{{ $m->file_name }}</div>
                            @else
                                <span class="badge bg-light text-muted">Tidak ada file</span>
                            @endif
                        </td>
                        <td>
                            <div class="small">{{ $m->created_at->format('d M Y') }}</div>
                            <div class="text-muted" style="font-size: 11px;">{{ $m->created_at->format('H:i') }} WIB</div>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('guru.materi.edit', $m) }}" class="btn btn-outline-warning" title="Edit Materi">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteMateri{{ $m->id }}" title="Hapus Materi">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>

                            <x-modal-confirm
                                id="deleteMateri{{ $m->id }}"
                                title="Hapus Materi Pembelajaran"
                                message="Apakah Anda yakin ingin menghapus materi '{{ $m->judul }}'? File yang tersimpan pada server juga akan dihapus."
                                :action="route('guru.materi.destroy', $m)"
                                method="DELETE"
                                confirmText="Ya, Hapus"
                                btnColor="danger"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-file-earmark-x fs-1 d-block mb-2 text-secondary"></i>
                            Belum ada materi pembelajaran yang diunggah.
                            <div class="mt-2">
                                <a href="{{ route('guru.materi.create') }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i> Tambah Materi Pertama
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($materiList->hasPages())
        <div class="mt-3">
            {{ $materiList->links() }}
        </div>
    @endif
</x-card>
@endsection
