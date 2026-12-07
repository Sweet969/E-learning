@extends('layouts.app')

@section('title', 'Absensi Siswa')

@section('page-header')
<x-page-header
    title="Absensi Siswa"
    subtitle="{{ ($tampilan ?? 'pertemuan') === 'rekap'
        ? 'Rekapitulasi kehadiran siswa berdasarkan kelas dan mata pelajaran yang Anda ampu.'
        : 'Isi dan pantau kehadiran siswa berdasarkan jadwal pertemuan kelas yang Anda ampu.' }}"
    :breadcrumbs="[['label' => 'Absensi Siswa', 'url' => '']]"
/>
@endsection

@section('content')
@if (!$tahunAjaranAktif && ($tampilan ?? 'pertemuan') !== 'rekap')
    <div class="card">
        <x-empty-state
            icon="bi-calendar-x"
            title="Tidak Ada Tahun Ajaran Aktif"
            subtitle="Pengelolaan absensi pertemuan hanya dapat ditampilkan pada periode tahun ajaran aktif."
        />
    </div>
@else
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a href="{{ route('guru.absensi.index') }}" class="nav-link {{ ($tampilan ?? 'pertemuan') === 'rekap' ? '' : 'active' }}">
                <i class="bi bi-card-checklist me-1"></i> Daftar Pertemuan
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('guru.absensi.index', ['tampilan' => 'rekap']) }}" class="nav-link {{ ($tampilan ?? 'pertemuan') === 'rekap' ? 'active' : '' }}">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Rekap Kehadiran
            </a>
        </li>
    </ul>

    @if (($tampilan ?? 'pertemuan') === 'rekap')
        @include('guru.absensi._rekap')
    @else
    <x-toolbar :action="route('guru.absensi.index')">
        <div class="col-md-5">
            <label class="form-label small text-secondary mb-1">Kelas &amp; Mata Pelajaran</label>
            <select name="pengajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Rombel &amp; Mapel</option>
                @foreach ($pengajaranList as $p)
                    <option value="{{ $p->id }}" {{ $selectedPengajaranId == $p->id ? 'selected' : '' }}>
                        Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label small text-secondary mb-1">Tanggal</label>
            <input type="date" name="tanggal" class="form-control form-control-sm @error('tanggal') is-invalid @enderror" value="{{ old('tanggal', $selectedTanggal) }}">
            @error('tanggal')
                <div class="invalid-feedback d-block small">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-funnel me-1"></i> Filter
            </button>
            @if ($selectedPengajaranId || $selectedTanggal)
                <a href="{{ route('guru.absensi.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </a>
            @endif
        </div>
    </x-toolbar>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th style="width: 45px;">No</th>
                        <th>Pertemuan</th>
                        <th>Hari, Tanggal</th>
                        <th>Jam</th>
                        <th>Rombel Kelas</th>
                        <th>Mata Pelajaran</th>
                        <th>Status Absensi</th>
                        <th>Akses Edit</th>
                        <th class="text-end" style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jadwalList as $index => $j)
                        @php
                            $isTerbuka = $j->isAbsensiTerbuka();
                        @endphp
                        <tr>
                            <td class="text-secondary small">{{ $jadwalList->firstItem() + $index }}</td>
                            <td>
                                <span class="badge bg-primary-lt text-primary fw-semibold">Ke-{{ $j->pertemuan_ke }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-body text-nowrap">
                                    {{ \Carbon\Carbon::parse($j->tanggal)->locale('id')->translatedFormat('l, d M Y') }}
                                </div>
                                @if ($j->topik)
                                    <div class="small text-secondary text-truncate" style="max-width: 220px;" title="{{ $j->topik }}">
                                        {{ $j->topik }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace text-nowrap">
                                    {{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}
                                </span>
                            </td>
                            <td class="fw-semibold text-body text-nowrap">
                                {{ $j->pengajaran?->kelas?->jenjang }} {{ $j->pengajaran?->kelas?->tingkat }} - {{ $j->pengajaran?->kelas?->nama }}
                            </td>
                            <td>
                                @if ($j->pengajaran?->mataPelajaran?->kode)
                                    <span class="badge bg-primary-lt text-primary font-monospace me-1">{{ $j->pengajaran?->mataPelajaran?->kode }}</span>
                                @endif
                                <span class="fw-medium text-body">{{ $j->pengajaran?->mataPelajaran?->nama }}</span>
                            </td>
                            <td>
                                @if ($j->absensi_count > 0)
                                    <span class="badge bg-success-lt text-success">Terisi ({{ $j->absensi_count }})</span>
                                @else
                                    <span class="badge bg-warning-lt text-warning">Belum Diisi</span>
                                @endif
                            </td>
                            <td>
                                @if ($isTerbuka)
                                    <span class="badge bg-info-lt text-info"><i class="bi bi-unlock me-1"></i>Terbuka</span>
                                @else
                                    <span class="badge bg-secondary-lt text-secondary"><i class="bi bi-lock-fill me-1"></i>Terkunci</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('guru.absensi.isi', $j) }}"
                                    class="btn btn-sm {{ $isTerbuka ? 'btn-primary' : 'btn-outline-secondary' }}">
                                    <i class="bi {{ $isTerbuka ? 'bi-card-checklist' : 'bi-eye' }} me-1"></i>
                                    {{ $isTerbuka ? ($j->absensi_count > 0 ? 'Edit Absensi' : 'Isi Absensi') : 'Lihat Rekap' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-empty-state icon="bi-calendar-x" title="Tidak ada jadwal mengajar pada filter ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($jadwalList->hasPages())
            <div class="card-footer">
                <x-pagination :paginator="$jadwalList" />
            </div>
        @endif
    </div>
    @endif
@endif
@endsection
