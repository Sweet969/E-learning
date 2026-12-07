@extends('layouts.app')

@section('title', 'E-Rapor Wali Kelas')

@section('page-header')
<x-page-header
    title="E-Rapor Wali Kelas"
    subtitle="{{ $kelas ? 'Rapor dan keterangan wali kelas untuk rombel ' . $kelas->nama_lengkap . '.' : 'Modul rapor khusus wali kelas pada tahun ajaran aktif.' }}"
    :breadcrumbs="[['label' => 'E-Rapor', 'url' => '']]"
>
    @if ($kelas)
        <x-slot:actions>
            <span class="badge bg-primary-lt text-primary py-2 px-3">
                <i class="bi bi-calendar-check me-1"></i> TA {{ $kelas->tahunAjaran->nama }} ({{ ucfirst($kelas->tahunAjaran->semester) }})
            </span>
        </x-slot:actions>
    @endif
</x-page-header>
@endsection

@section('content')
@if (!$kelas)
    <div class="card">
        <x-empty-state
            icon="bi-person-workspace"
            title="Anda Bukan Wali Kelas"
            subtitle="Modul E-Rapor hanya tersedia bagi guru yang ditetapkan sebagai wali kelas pada tahun ajaran aktif."
        />
    </div>
@else
    <div class="mhy-summary-strip px-3 py-2 mb-3">
        <div class="d-flex flex-wrap align-items-center small">
            <div class="mhy-summary-item pe-3 py-1">
                <span class="text-secondary">Rombel:</span>
                <strong class="text-body ms-1">{{ $kelas->nama_lengkap }}</strong>
            </div>
            <div class="mhy-summary-item px-md-3 pe-3 py-1">
                <span class="text-secondary">Jumlah Siswa:</span>
                <strong class="text-body ms-1">{{ $siswaList->count() }} Siswa</strong>
            </div>
            <div class="mhy-summary-item px-md-3 py-1">
                <span class="text-secondary">Keterangan Wali Terisi:</span>
                <strong class="text-primary ms-1">{{ $catatanMap->filter(fn($c) => filled($c->catatan))->count() }} / {{ $siswaList->count() }}</strong>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>Keterangan Wali Kelas</th>
                        <th class="text-end" style="width: 160px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siswaList as $index => $siswa)
                        @php
                            $catatanSiswa = $catatanMap->get($siswa->id);
                            $sudahDiisi = filled($catatanSiswa?->catatan);
                        @endphp
                        <tr>
                            <td class="text-secondary">{{ $index + 1 }}</td>
                            <td><span class="badge bg-light text-dark border font-monospace">{{ $siswa->nip_nis }}</span></td>
                            <td class="fw-semibold text-body">{{ $siswa->name }}</td>
                            <td>
                                @if ($sudahDiisi)
                                    <span class="badge bg-success-lt text-success">Sudah Diisi</span>
                                @else
                                    <span class="badge bg-warning-lt text-warning">Belum Diisi</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('guru.rapor.show', $siswa) }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-file-earmark-text me-1"></i> Buka Rapor
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="bi-people" title="Belum ada siswa pada rombel kelas ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
