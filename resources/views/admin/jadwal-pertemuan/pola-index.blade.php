@extends('layouts.app')

@section('title', 'Pola Jadwal & Generate Otomatis')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Jadwal Pertemuan', 'url' => route('admin.jadwal.index')],
    ['label' => 'Pola Jadwal Mingguan', 'url' => ''],
]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Pola Jadwal Mingguan & Generate Otomatis</h4>
        <p class="text-muted small mb-0">Atur pola jam belajar mingguan dan generate jadwal pertemuan satu semester dalam 1 kali klik.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.jadwal.index') }}" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i> Kembali ke Jadwal
        </a>
        <a href="{{ route('admin.jadwal.pola.create') }}" class="btn btn-primary btn-sm d-flex align-items-center gap-1">
            <i class="bi bi-plus-lg"></i> Tambah Pola Jadwal
        </a>
    </div>
</div>

<x-card>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Rombel Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Hari & Jam</th>
                    <th>Rentang Periode</th>
                    <th style="width: 200px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($polaList as $index => $p)
                    <tr>
                        <td>{{ $polaList->firstItem() + $index }}</td>
                        <td>
                            <span class="fw-bold text-dark">{{ $p->pengajaran?->kelas?->jenjang }} {{ $p->pengajaran?->kelas?->tingkat }} - {{ $p->pengajaran?->kelas?->nama }}</span>
                        </td>
                        <td>
                            <span class="badge bg-light text-primary border me-1">{{ $p->pengajaran?->mataPelajaran?->kode }}</span>
                            {{ $p->pengajaran?->mataPelajaran?->nama }}
                        </td>
                        <td>{{ $p->pengajaran?->guru?->name }}</td>
                        <td>
                            <span class="badge bg-primary text-uppercase me-1">{{ $p->hari }}</span>
                            <span class="small fw-semibold text-dark">{{ substr($p->jam_mulai, 0, 5) }} - {{ substr($p->jam_selesai, 0, 5) }}</span>
                        </td>
                        <td class="small text-muted">
                            {{ \Carbon\Carbon::parse($p->tanggal_mulai)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($p->tanggal_selesai)->format('d/m/Y') }}
                        </td>
                        <td>
                            <div class="d-flex align-items-center justify-content-center gap-1">
                                <form method="POST" action="{{ route('admin.jadwal.pola.generate', $p) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm py-1 px-2" title="Generate Jadwal Pertemuan">
                                        <i class="bi bi-magic me-1"></i> Generate
                                    </button>
                                </form>

                                <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#deleteModal{{ $p->id }}" 
                                    title="Hapus Pola">
                                    <i class="bi bi-trash"></i>
                                </button>

                                <x-modal-confirm 
                                    id="deleteModal{{ $p->id }}"
                                    title="Hapus Pola Jadwal"
                                    message="Apakah Anda yakin ingin menghapus pola jadwal hari {{ ucfirst($p->hari) }} untuk kelas {{ $p->pengajaran?->kelas?->nama }}?"
                                    confirmText="Ya, Hapus"
                                    confirmClass="btn-danger"
                                    :formAction="route('admin.jadwal.pola.destroy', $p)"
                                    formMethod="DELETE"
                                />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-arrow-repeat fs-2 d-block mb-1"></i>
                            Belum ada pola jadwal mingguan yang dikonfigurasi.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$polaList" />
</x-card>
@endsection
