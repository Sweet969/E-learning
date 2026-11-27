@extends('layouts.app')

@section('title', 'Tugas Siswa')

@section('page-header')
<x-page-header
    title="Manajemen Tugas Siswa"
    subtitle="Kelola penugasan belajar, batas waktu pengumpulan, dan pemeriksaan jawaban siswa."
    :breadcrumbs="[['label' => 'Tugas Siswa', 'url' => '']]"
>
    <x-slot:actions>
        <a href="{{ route('guru.tugas.create', ['pengajaran_id' => $selectedPengajaranId]) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Buat Tugas Baru
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<x-toolbar :action="route('guru.tugas.index')">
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
            <a href="{{ route('guru.tugas.index') }}" class="btn btn-outline-secondary btn-sm">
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
                    <th style="width: 50px;">No</th>
                    <th>Judul Tugas</th>
                    <th>Kelas &amp; Mapel</th>
                    <th>Tipe Pengumpulan</th>
                    <th>Batas Waktu</th>
                    <th>Kiriman Siswa</th>
                    <th>Status Nilai</th>
                    <th class="text-end" style="width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tugasList as $t)
                    <tr>
                        <td class="text-secondary">{{ $loop->iteration + ($tugasList->currentPage() - 1) * $tugasList->perPage() }}</td>
                        <td>
                            <div class="fw-semibold text-body">{{ $t->judul }}</div>
                            @if ($t->file_soal)
                                <a href="{{ route('guru.tugas.download-soal', $t) }}" class="small text-secondary d-inline-flex align-items-center gap-1 mt-1 text-truncate" style="max-width: 240px;" title="{{ $t->file_soal_name }}">
                                    <i class="bi bi-paperclip text-primary"></i> {{ $t->file_soal_name ?: 'Lampiran Soal' }}
                                </a>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-lt text-primary">{{ $t->pengajaran->kelas->nama_lengkap }}</span>
                            <div class="small text-secondary mt-1">{{ $t->pengajaran->mataPelajaran->nama }}</div>
                        </td>
                        <td>
                            <x-badge-tipe-tugas :tipe="$t->tipe_pengumpulan" />
                        </td>
                        <td class="text-nowrap">
                            <div class="small fw-semibold {{ $t->isTerlambat() ? 'text-danger' : 'text-body' }}">
                                {{ $t->batas_pengumpulan->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                            </div>
                            @if ($t->isTerlambat())
                                <span class="badge bg-danger-lt text-danger">Berakhir</span>
                            @else
                                <span class="badge bg-success-lt text-success">Aktif</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('guru.tugas.penilaian', $t) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-people me-1"></i>{{ $t->pengumpulan_count }} Kiriman
                            </a>
                        </td>
                        <td>
                            <x-status-badge :status="$t->is_nilai_published ? 'published' : 'unpublished'" />
                        </td>
                        <td>
                            <x-action-buttons>
                                <a href="{{ route('guru.tugas.penilaian', $t) }}" class="btn btn-sm btn-outline-primary" title="Nilai Tugas Siswa">
                                    <i class="bi bi-clipboard-check"></i>
                                </a>
                                <a href="{{ route('guru.tugas.edit', $t) }}" class="btn btn-sm btn-outline-secondary" title="Edit Tugas">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteTugas{{ $t->id }}" title="Hapus Tugas">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </x-action-buttons>

                            <x-modal-confirm
                                id="deleteTugas{{ $t->id }}"
                                title="Hapus Tugas Siswa"
                                message="Apakah Anda yakin ingin menghapus tugas '{{ $t->judul }}'? Seluruh data kiriman siswa untuk tugas ini juga akan terhapus."
                                :formAction="route('guru.tugas.destroy', $t)"
                                formMethod="DELETE"
                                confirmText="Ya, Hapus"
                                confirmClass="btn-danger"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-empty-state icon="bi-clipboard2-x" title="Belum ada penugasan yang dibuat.">
                                <a href="{{ route('guru.tugas.create') }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i> Buat Tugas Pertama
                                </a>
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tugasList->hasPages())
        <div class="card-footer">
            <x-pagination :paginator="$tugasList" />
        </div>
    @endif
</div>
@endsection
