@extends('layouts.app')

@section('title', 'Materi Pelajaran')

@section('page-header')
<x-page-header
    title="Materi Pembelajaran"
    subtitle="Kelola dan unggah modul/dokumen bahan ajar untuk kelas yang Anda ampu."
    :breadcrumbs="[['label' => 'Materi Pelajaran', 'url' => '']]"
>
    <x-slot:actions>
        <a href="{{ route('guru.materi.create', ['pengajaran_id' => $selectedPengajaranId]) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-cloud-arrow-up me-1"></i> Unggah Materi Baru
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<x-toolbar :action="route('guru.materi.index')">
    <div class="col-md-6 col-lg-5">
        <label class="form-label small text-secondary mb-1">Kelas &amp; Mata Pelajaran</label>
        <select name="pengajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Rombel &amp; Mata Pelajaran</option>
            @foreach ($pengajaranList as $p)
                <option value="{{ $p->id }}" {{ $selectedPengajaranId == $p->id ? 'selected' : '' }}>
                    Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                </option>
            @endforeach
        </select>
    </div>
    @if ($selectedPengajaranId)
        <div class="col-auto">
            <a href="{{ route('guru.materi.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-x-circle me-1"></i> Reset Filter
            </a>
        </div>
    @endif
</x-toolbar>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead>
                <tr>
                    <th style="width: 70px;" class="text-center">Urutan</th>
                    <th>Judul &amp; Ringkasan Materi</th>
                    <th>Kelas &amp; Mata Pelajaran</th>
                    <th>Berkas File</th>
                    <th>Tanggal Dibuat</th>
                    <th class="text-end" style="width: 110px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($materiList as $m)
                    <tr>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border">{{ $m->urutan ?: '-' }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-body">{{ $m->judul }}</div>
                            @if ($m->deskripsi)
                                <div class="text-secondary small text-truncate" style="max-width: 320px;">
                                    {{ Str::limit($m->deskripsi, 85) }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-lt text-primary">{{ $m->pengajaran->kelas->nama_lengkap }}</span>
                            <div class="small text-secondary mt-1">{{ $m->pengajaran->mataPelajaran->nama }}</div>
                        </td>
                        <td>
                            @if ($m->file_path)
                                <div class="d-flex flex-column align-items-start gap-1">
                                    <a href="{{ route('guru.materi.download', $m) }}" class="btn btn-sm btn-outline-primary" title="Unduh {{ $m->file_name }}">
                                        <i class="bi {{ $m->file_icon }} me-1"></i>
                                        <span class="text-uppercase">{{ $m->file_extension ?: 'FILE' }}</span>
                                        <i class="bi bi-download ms-1"></i>
                                    </a>
                                    <span class="small text-secondary text-truncate" style="max-width: 180px;" title="{{ $m->file_name }}">
                                        {{ $m->file_name }}
                                    </span>
                                </div>
                            @else
                                <span class="badge bg-secondary-lt text-secondary">Teks Saja</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <div class="small">{{ $m->created_at->locale('id')->translatedFormat('d M Y') }}</div>
                            <div class="text-secondary small">{{ $m->created_at->format('H:i') }} WIB</div>
                        </td>
                        <td>
                            <x-action-buttons>
                                <a href="{{ route('guru.materi.edit', $m) }}" class="btn btn-sm btn-outline-primary" title="Edit Materi">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteMateri{{ $m->id }}" title="Hapus Materi">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </x-action-buttons>

                            <x-modal-confirm
                                id="deleteMateri{{ $m->id }}"
                                title="Hapus Materi Pembelajaran"
                                message="Apakah Anda yakin ingin menghapus materi '{{ $m->judul }}'? File yang tersimpan di server juga akan dihapus."
                                :formAction="route('guru.materi.destroy', $m)"
                                formMethod="DELETE"
                                confirmText="Ya, Hapus"
                                confirmClass="btn-danger"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state icon="bi-journal-x" title="Belum ada materi pembelajaran yang diunggah.">
                                <a href="{{ route('guru.materi.create') }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i> Unggah Materi Pertama
                                </a>
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($materiList->hasPages())
        <div class="card-footer">
            <x-pagination :paginator="$materiList" />
        </div>
    @endif
</div>
@endsection
