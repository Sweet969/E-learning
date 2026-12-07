@extends('layouts.app')

@section('title', 'Penugasan Guru (Pengajaran)')

@section('page-header')
<x-page-header
    title="Guru Pengampu"
    subtitle="Tentukan guru yang mengajar mata pelajaran pada setiap kelas."
    :breadcrumbs="[['label' => 'Penugasan Guru', 'url' => '']]"
>
    <x-slot:actions>
        <a href="{{ route('admin.pengajaran.create', ['tahun_ajaran_id' => $selectedTahunId]) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Guru Pengampu
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
@include('admin.jadwal-mapel._tabs')
<x-toolbar :action="route('admin.pengajaran.index')">
    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Tahun Pelajaran</label>
        <select name="tahun_ajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Tahun Pelajaran</option>
            @foreach ($tahunAjaranList as $ta)
                <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                    TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★' : '' }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Kelas</label>
        <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Kelas</option>
            @foreach ($kelasList as $k)
                <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>
                    {{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3">
        <label class="form-label small text-secondary mb-1">Guru</label>
        <select name="guru_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Guru</option>
            @foreach ($guruList as $g)
                <option value="{{ $g->id }}" {{ $selectedGuruId == $g->id ? 'selected' : '' }}>
                    {{ $g->name }}
                </option>
            @endforeach
        </select>
    </div>

    @if ($selectedTahunId || $selectedKelasId || $selectedGuruId)
        <div class="col-md-auto">
            <a href="{{ route('admin.pengajaran.index') }}" class="btn btn-outline-secondary btn-sm">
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
                    <th>Rombel Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Tahun Ajaran</th>
                    <th>Aktivitas Terkait</th>
                    <th class="text-end" style="width: 120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pengajaranList as $index => $p)
                    <tr>
                        <td class="text-secondary">{{ $pengajaranList->firstItem() + $index }}</td>
                        <td class="fw-semibold text-body">
                            {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }}
                        </td>
                        <td>
                            <span class="badge bg-primary-lt text-primary me-1">{{ $p->mataPelajaran->kode }}</span>
                            <span class="fw-medium text-body">{{ $p->mataPelajaran->nama }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-body">{{ $p->guru->name }}</div>
                            <div class="small text-secondary">NIP: {{ $p->guru->nip_nis }}</div>
                        </td>
                        <td class="small text-secondary">
                            {{ $p->tahunAjaran->nama }} ({{ ucfirst($p->tahunAjaran->semester) }})
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <span class="badge bg-secondary-lt text-secondary">{{ $p->jadwal_pertemuan_count }} Jadwal</span>
                                <span class="badge bg-secondary-lt text-secondary">{{ $p->materi_count }} Materi</span>
                                <span class="badge bg-secondary-lt text-secondary">{{ $p->tugas_count }} Tugas</span>
                                <span class="badge bg-secondary-lt text-secondary">{{ $p->kuis_count }} Kuis</span>
                            </div>
                        </td>
                        <td>
                            <x-action-buttons>
                                <a href="{{ route('admin.pengajaran.edit', $p) }}" class="btn btn-outline-primary btn-sm" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>

                                <button type="button" class="btn btn-outline-danger btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteModal{{ $p->id }}"
                                    title="Hapus"
                                    {{ ($p->jadwal_pertemuan_count + $p->materi_count + $p->tugas_count + $p->kuis_count) > 0 ? 'disabled' : '' }}>
                                    <i class="bi bi-trash"></i>
                                </button>
                            </x-action-buttons>

                            <x-modal-confirm
                                id="deleteModal{{ $p->id }}"
                                title="Hapus Penugasan Mengajar"
                                message="Apakah Anda yakin ingin menghapus penugasan {{ $p->guru->name }} pada kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} ({{ $p->mataPelajaran->nama }})?"
                                confirmText="Ya, Hapus"
                                confirmClass="btn-danger"
                                :formAction="route('admin.pengajaran.destroy', $p)"
                                formMethod="DELETE"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-empty-state icon="bi-person-video3" title="Belum ada penugasan guru yang tercatat." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($pengajaranList->hasPages())
        <div class="card-footer">
            <x-pagination :paginator="$pengajaranList" />
        </div>
    @endif
</div>
@endsection
