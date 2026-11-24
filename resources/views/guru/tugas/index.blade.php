@extends('layouts.app')

@section('title', 'Tugas Siswa')

@section('content')
<x-breadcrumb :items="[['label' => 'Tugas Siswa', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Tugas Siswa</h4>
        <p class="text-muted small mb-0">Buat penugasan, atur tipe pengumpulan (file/teks/link YouTube), dan periksa hasil kiriman siswa.</p>
    </div>
    <div>
        <a href="{{ route('guru.tugas.create', ['pengajaran_id' => $selectedPengajaranId]) }}" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Buat Tugas Baru
        </a>
    </div>
</div>

<x-card>
    <form method="GET" action="{{ route('guru.tugas.index') }}" class="row g-2 mb-3">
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
                <a href="{{ route('guru.tugas.index') }}" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-x-circle me-1"></i> Reset Filter
                </a>
            @endif
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Judul Tugas</th>
                    <th>Kelas & Mapel</th>
                    <th>Tipe Pengumpulan</th>
                    <th>Batas Waktu</th>
                    <th>Kiriman Siswa</th>
                    <th>Status Nilai</th>
                    <th style="width: 170px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tugasList as $t)
                    <tr>
                        <td class="text-center">{{ $loop->iteration + ($tugasList->currentPage() - 1) * $tugasList->perPage() }}</td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $t->judul }}</div>
                            @if ($t->file_soal)
                                <a href="{{ route('guru.tugas.download-soal', $t) }}" class="small text-muted d-inline-flex align-items-center gap-1 mt-1 text-truncate" style="max-width: 250px;" title="{{ $t->file_soal_name }}">
                                    <i class="bi bi-paperclip"></i> {{ $t->file_soal_name ?: 'Lampiran Soal' }}
                                </a>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                {{ $t->pengajaran->kelas->nama_lengkap }}
                            </span>
                            <div class="small text-muted mt-1">{{ $t->pengajaran->mataPelajaran->nama }}</div>
                        </td>
                        <td>
                            <x-badge-tipe-tugas :tipe="$t->tipe_pengumpulan" />
                        </td>
                        <td>
                            <div class="small fw-semibold {{ $t->isTerlambat() ? 'text-danger' : 'text-dark' }}">
                                {{ $t->batas_pengumpulan->format('d M Y, H:i') }} WIB
                            </div>
                            <div class="small text-muted">
                                @if ($t->isTerlambat())
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 10px;">Berakhir</span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 10px;">Aktif</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <a href="{{ route('guru.tugas.penilaian', $t) }}" class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1">
                                <i class="bi bi-people"></i>
                                <span>{{ $t->pengumpulan_count }} Kiriman</span>
                            </a>
                        </td>
                        <td>
                            @if ($t->is_nilai_published)
                                <span class="badge bg-success d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-eye"></i> Dipublikasikan
                                </span>
                            @else
                                <span class="badge bg-secondary d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-eye-slash"></i> Belum Publish
                                </span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('guru.tugas.penilaian', $t) }}" class="btn btn-outline-primary" title="Nilai Tugas">
                                    <i class="bi bi-clipboard-check"></i>
                                </a>
                                <a href="{{ route('guru.tugas.edit', $t) }}" class="btn btn-outline-warning" title="Edit Tugas">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteTugas{{ $t->id }}" title="Hapus Tugas">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>

                            <x-modal-confirm
                                id="deleteTugas{{ $t->id }}"
                                title="Hapus Tugas Siswa"
                                message="Apakah Anda yakin ingin menghapus tugas '{{ $t->judul }}'? Seluruh data kiriman siswa untuk tugas ini juga akan terhapus."
                                :action="route('guru.tugas.destroy', $t)"
                                method="DELETE"
                                confirmText="Ya, Hapus"
                                btnColor="danger"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-clipboard2-x fs-1 d-block mb-2 text-secondary"></i>
                            Belum ada penugasan yang dibuat.
                            <div class="mt-2">
                                <a href="{{ route('guru.tugas.create') }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i> Buat Tugas Pertama
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tugasList->hasPages())
        <div class="mt-3">
            {{ $tugasList->links() }}
        </div>
    @endif
</x-card>
@endsection
