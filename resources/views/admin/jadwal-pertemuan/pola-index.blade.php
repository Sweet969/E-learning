@extends('layouts.app')

@section('title', 'Pola Jadwal & Generate Otomatis')

@section('page-header')
<x-page-header
    title="Pola Jadwal Mingguan"
    subtitle="Atur pola jam belajar mingguan dan buat jadwal pertemuan satu semester otomatis."
    :breadcrumbs="[
        ['label' => 'Jadwal Pertemuan', 'url' => route('admin.jadwal.index')],
        ['label' => 'Pola Jadwal Mingguan', 'url' => ''],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('admin.jadwal.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Jadwal
        </a>
        <a href="{{ route('admin.jadwal.pola.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Pola Jadwal
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead>
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Rombel Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Hari &amp; Jam</th>
                    <th>Rentang Periode</th>
                    <th class="text-end" style="width: 190px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($polaList as $index => $p)
                    <tr>
                        <td class="text-secondary">{{ $polaList->firstItem() + $index }}</td>
                        <td class="fw-semibold text-body">
                            {{ $p->pengajaran?->kelas?->jenjang }} {{ $p->pengajaran?->kelas?->tingkat }} - {{ $p->pengajaran?->kelas?->nama }}
                        </td>
                        <td>
                            <span class="badge bg-primary-lt text-primary me-1">{{ $p->pengajaran?->mataPelajaran?->kode }}</span>
                            {{ $p->pengajaran?->mataPelajaran?->nama }}
                        </td>
                        <td class="text-secondary">{{ $p->pengajaran?->guru?->name }}</td>
                        <td>
                            <span class="badge bg-primary text-white text-uppercase me-1">{{ $p->hari }}</span>
                            <span class="small fw-semibold text-body">{{ substr($p->jam_mulai, 0, 5) }} - {{ substr($p->jam_selesai, 0, 5) }}</span>
                        </td>
                        <td class="small text-secondary">
                            {{ \Carbon\Carbon::parse($p->tanggal_mulai)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($p->tanggal_selesai)->format('d/m/Y') }}
                        </td>
                        <td>
                            <x-action-buttons>
                                <form method="POST" action="{{ route('admin.jadwal.pola.generate', $p) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm" title="Generate Jadwal Pertemuan">
                                        <i class="bi bi-magic me-1"></i> Generate
                                    </button>
                                </form>

                                <button type="button" class="btn btn-outline-danger btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteModal{{ $p->id }}"
                                    title="Hapus Pola">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </x-action-buttons>

                            <x-modal-confirm
                                id="deleteModal{{ $p->id }}"
                                title="Hapus Pola Jadwal"
                                message="Apakah Anda yakin ingin menghapus pola jadwal hari {{ ucfirst($p->hari) }} untuk kelas {{ $p->pengajaran?->kelas?->nama }}?"
                                confirmText="Ya, Hapus"
                                confirmClass="btn-danger"
                                :formAction="route('admin.jadwal.pola.destroy', $p)"
                                formMethod="DELETE"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="bi-arrow-repeat" title="Belum ada pola jadwal mingguan yang dikonfigurasi." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($polaList->hasPages())
        <div class="card-footer">
            <x-pagination :paginator="$polaList" />
        </div>
    @endif
</div>
@endsection
