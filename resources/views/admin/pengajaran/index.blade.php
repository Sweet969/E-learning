@extends('layouts.app')

@section('title', 'Penugasan Guru (Pengajaran)')

@section('content')
<x-breadcrumb :items="[['label' => 'Penugasan Guru', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Penugasan Mengajar Guru</h4>
        <p class="text-muted small mb-0">Hubungkan guru, kelas, dan mata pelajaran pada periode tahun ajaran.</p>
    </div>
    <a href="{{ route('admin.pengajaran.create', ['tahun_ajaran_id' => $selectedTahunId]) }}" class="btn btn-primary btn-sm d-flex align-items-center gap-1">
        <i class="bi bi-plus-lg"></i> Tambah Penugasan
    </a>
</div>

<x-card>
    <form method="GET" action="{{ route('admin.pengajaran.index') }}" class="row g-2 mb-3">
        <div class="col-md-3">
            <select name="tahun_ajaran_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Tahun Ajaran</option>
                @foreach ($tahunAjaranList as $ta)
                    <option value="{{ $ta->id }}" {{ $selectedTahunId == $ta->id ? 'selected' : '' }}>
                        TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}) {{ $ta->is_aktif ? '★' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Rombel Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}" {{ $selectedKelasId == $k->id ? 'selected' : '' }}>
                        {{ $k->jenjang }} {{ $k->tingkat }} - {{ $k->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <select name="guru_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Guru</option>
                @foreach ($guruList as $g)
                    <option value="{{ $g->id }}" {{ $selectedGuruId == $g->id ? 'selected' : '' }}>
                        {{ $g->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            @if ($selectedTahunId || $selectedKelasId || $selectedGuruId)
                <a href="{{ route('admin.pengajaran.index') }}" class="btn btn-outline-danger btn-sm">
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
                    <th>Rombel Kelas</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th>Tahun Ajaran</th>
                    <th>Aktivitas Terkait</th>
                    <th style="width: 120px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pengajaranList as $index => $p)
                    <tr>
                        <td>{{ $pengajaranList->firstItem() + $index }}</td>
                        <td>
                            <span class="fw-bold text-dark">{{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }}</span>
                        </td>
                        <td>
                            <span class="badge bg-light text-primary border me-1">{{ $p->mataPelajaran->kode }}</span>
                            <span class="fw-semibold text-dark">{{ $p->mataPelajaran->nama }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $p->guru->name }}</div>
                            <div class="small text-muted" style="font-size: 11px;">NIP: {{ $p->guru->nip_nis }}</div>
                        </td>
                        <td>
                            <span class="small text-muted">
                                {{ $p->tahunAjaran->nama }} ({{ ucfirst($p->tahunAjaran->semester) }})
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap" style="font-size: 11px;">
                                <span class="badge bg-light text-dark border" title="Jadwal Pertemuan">
                                    <i class="bi bi-clock me-1"></i>{{ $p->jadwal_pertemuan_count }} Jadwal
                                </span>
                                <span class="badge bg-light text-dark border" title="Materi">
                                    <i class="bi bi-file-earmark-pdf me-1"></i>{{ $p->materi_count }} Materi
                                </span>
                                <span class="badge bg-light text-dark border" title="Tugas">
                                    <i class="bi bi-clipboard2-check me-1"></i>{{ $p->tugas_count }} Tugas
                                </span>
                                <span class="badge bg-light text-dark border" title="Kuis">
                                    <i class="bi bi-patch-question me-1"></i>{{ $p->kuis_count }} Kuis
                                </span>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center justify-content-center gap-1">
                                <a href="{{ route('admin.pengajaran.edit', $p) }}" class="btn btn-outline-primary btn-sm py-1 px-2" title="Edit">
                                    <i class="bi bi-pencil-square"></i>
                                </a>

                                <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#deleteModal{{ $p->id }}" 
                                    title="Hapus"
                                    {{ ($p->jadwal_pertemuan_count + $p->materi_count + $p->tugas_count + $p->kuis_count) > 0 ? 'disabled' : '' }}>
                                    <i class="bi bi-trash"></i>
                                </button>

                                <x-modal-confirm 
                                    id="deleteModal{{ $p->id }}"
                                    title="Hapus Penugasan Mengajar"
                                    message="Apakah Anda yakin ingin menghapus penugasan {{ $p->guru->name }} pada kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} ({{ $p->mataPelajaran->nama }})?"
                                    confirmText="Ya, Hapus"
                                    confirmClass="btn-danger"
                                    :formAction="route('admin.pengajaran.destroy', $p)"
                                    formMethod="DELETE"
                                />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-person-workspace fs-2 d-block mb-1"></i>
                            Belum ada penugasan guru yang tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$pengajaranList" />
</x-card>
@endsection
