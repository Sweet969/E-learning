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
@include('admin.jadwal-mapel._tabs')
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
                    <th class="text-end" style="width: 280px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($polaList as $index => $p)
                    @php
                        $expectedCount = $expectedCounts[$p->id] ?? 0;
                    @endphp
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
                            <div class="text-muted">({{ $p->jadwal_pertemuan_count }}/{{ $expectedCount }} pertemuan)</div>
                        </td>
                        <td>
                            <x-action-buttons>
                                <button type="button" class="btn btn-outline-success btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#generateModal{{ $p->id }}"
                                    title="Generate Jadwal Pertemuan">
                                    <i class="bi bi-magic me-1"></i> Generate
                                </button>

                                <form method="POST" action="{{ route('admin.jadwal.pola.sync', $p) }}" class="d-inline" onsubmit="return confirm('Sinkronkan pertemuan mendatang yang masih kosong (tanpa absensi & konten) sesuai pola ini?');">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-primary btn-sm" title="Sinkronkan Pertemuan Mendatang">
                                        <i class="bi bi-arrow-repeat me-1"></i> Sinkronkan
                                    </button>
                                </form>

                                <a href="{{ route('admin.jadwal.pola.edit', $p) }}" class="btn btn-outline-secondary btn-sm" title="Edit Pola">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <button type="button" class="btn btn-outline-danger btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteModal{{ $p->id }}"
                                    title="Hapus Pola">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </x-action-buttons>

                            {{-- Modal Konfirmasi Generate --}}
                            <div class="modal fade text-start" id="generateModal{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">Generate Jadwal Pertemuan</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="mb-2">
                                                Pola <strong>{{ ucfirst($p->hari) }} {{ substr($p->jam_mulai, 0, 5) }}-{{ substr($p->jam_selesai, 0, 5) }}</strong>
                                                untuk <strong>{{ $p->pengajaran?->mataPelajaran?->nama }}</strong> ({{ $p->pengajaran?->kelas?->nama }}) mencakup perkiraan
                                                <strong>{{ $expectedCount }} pertemuan</strong>.
                                            </p>
                                            <p class="text-secondary small mb-0">
                                                Secara default, pertemuan baru akan berstatus <strong>Dikonfirmasi</strong> (langsung terlihat oleh guru dan siswa). Tanggal yang bentrok akan dilewati.
                                            </p>
                                        </div>
                                        <div class="modal-footer justify-content-between">
                                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                            <div class="d-flex gap-2">
                                                <form method="POST" action="{{ route('admin.jadwal.pola.generate', $p) }}">
                                                    @csrf
                                                    <input type="hidden" name="langsung_konfirmasi" value="0">
                                                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                                                        Generate sebagai Draft
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.jadwal.pola.generate', $p) }}">
                                                    @csrf
                                                    <input type="hidden" name="langsung_konfirmasi" value="1">
                                                    <button type="submit" class="btn btn-success btn-sm">
                                                        <i class="bi bi-check2-circle me-1"></i> Generate &amp; Konfirmasi
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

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
