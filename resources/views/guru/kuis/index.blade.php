@extends('layouts.app')

@section('title', 'Kuis Online')

@section('content')
<x-breadcrumb :items="[['label' => 'Kuis Online', 'url' => '']]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Kuis Online</h4>
        <p class="text-muted small mb-0">Kelola kuis online, butir soal pilihan ganda & isian, serta pantau hasil nilai pengerjaan siswa.</p>
    </div>
    <div>
        <a href="{{ route('guru.kuis.create', ['pengajaran_id' => $selectedPengajaranId]) }}" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Buat Kuis Baru
        </a>
    </div>
</div>

<x-card>
    <form method="GET" action="{{ route('guru.kuis.index') }}" class="row g-2 mb-3">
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
                <a href="{{ route('guru.kuis.index') }}" class="btn btn-outline-danger btn-sm">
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
                    <th>Judul Kuis</th>
                    <th>Kelas & Mapel</th>
                    <th>Durasi & Limit</th>
                    <th>Rentang Waktu</th>
                    <th>Bank Soal</th>
                    <th>Peserta</th>
                    <th style="width: 170px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kuisList as $k)
                    <tr>
                        <td class="text-center">{{ $loop->iteration + ($kuisList->currentPage() - 1) * $kuisList->perPage() }}</td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $k->judul }}</div>
                            @if ($k->deskripsi)
                                <div class="small text-muted text-truncate" style="max-width: 250px;">
                                    {{ Str::limit($k->deskripsi, 60) }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                {{ $k->pengajaran->kelas->nama_lengkap }}
                            </span>
                            <div class="small text-muted mt-1">{{ $k->pengajaran->mataPelajaran->nama }}</div>
                        </td>
                        <td>
                            <div class="small fw-semibold text-dark">
                                <i class="bi bi-clock me-1"></i> {{ $k->durasi_menit }} Menit
                            </div>
                            <div class="small text-muted" style="font-size: 11px;">Maks. {{ $k->max_percobaan }}x Percobaan</div>
                        </td>
                        <td>
                            <div class="small">{{ $k->waktu_mulai->format('d M, H:i') }} - {{ $k->waktu_selesai->format('d M, H:i') }}</div>
                            <div class="mt-1">
                                @if (now()->lessThan($k->waktu_mulai))
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle" style="font-size: 10px;">Belum Dimulai</span>
                                @elseif (now()->greaterThan($k->waktu_selesai))
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 10px;">Selesai</span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 10px;">Sedang Berlangsung</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <a href="{{ route('guru.kuis.soal', $k) }}" class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1">
                                <i class="bi bi-question-circle"></i>
                                <span>{{ $k->soal_count }} Butir Soal</span>
                            </a>
                        </td>
                        <td>
                            <a href="{{ route('guru.kuis.hasil', $k) }}" class="btn btn-sm btn-outline-success py-1 px-2 d-inline-flex align-items-center gap-1">
                                <i class="bi bi-trophy"></i>
                                <span>{{ $k->hasil_kuis_count }} Rekap</span>
                            </a>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('guru.kuis.soal', $k) }}" class="btn btn-outline-primary" title="Kelola Soal">
                                    <i class="bi bi-list-task"></i>
                                </a>
                                <a href="{{ route('guru.kuis.hasil', $k) }}" class="btn btn-outline-success" title="Rekap Hasil">
                                    <i class="bi bi-bar-chart"></i>
                                </a>
                                <a href="{{ route('guru.kuis.edit', $k) }}" class="btn btn-outline-warning" title="Edit Kuis">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteKuis{{ $k->id }}" title="Hapus Kuis">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>

                            <x-modal-confirm
                                id="deleteKuis{{ $k->id }}"
                                title="Hapus Kuis Online"
                                message="Apakah Anda yakin ingin menghapus kuis '{{ $k->judul }}'? Seluruh bank soal dan riwayat hasil pengerjaan siswa akan ikut terhapus."
                                :action="route('guru.kuis.destroy', $k)"
                                method="DELETE"
                                confirmText="Ya, Hapus"
                                btnColor="danger"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-patch-question fs-1 d-block mb-2 text-secondary"></i>
                            Belum ada kuis online yang dibuat.
                            <div class="mt-2">
                                <a href="{{ route('guru.kuis.create') }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i> Buat Kuis Pertama
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($kuisList->hasPages())
        <div class="mt-3">
            {{ $kuisList->links() }}
        </div>
    @endif
</x-card>
@endsection
