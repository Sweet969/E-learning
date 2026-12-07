@extends('layouts.app')

@section('title', 'Kuis Online')

@section('page-header')
<x-page-header
    title="Manajemen Kuis Online"
    subtitle="Kelola kuis online, bank soal pilihan ganda & isian, serta hasil pengerjaan siswa."
    :breadcrumbs="[['label' => 'Kuis Online', 'url' => '']]"
>
    <x-slot:actions>
        <a href="{{ route('guru.kuis.create', ['pengajaran_id' => $selectedPengajaranId]) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Buat Kuis Baru
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<x-toolbar :action="route('guru.kuis.index')">
    <div class="col-md-5">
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
            <a href="{{ route('guru.kuis.index') }}" class="btn btn-outline-secondary btn-sm">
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
                    <th>Judul Kuis</th>
                    <th>Kelas &amp; Mapel</th>
                    <th>Durasi &amp; Limit</th>
                    <th>Rentang Waktu</th>
                    <th>Bank Soal</th>
                    <th>Peserta</th>
                    <th class="text-end" style="width: 170px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kuisList as $k)
                    <tr>
                        <td class="text-secondary">{{ $loop->iteration + ($kuisList->currentPage() - 1) * $kuisList->perPage() }}</td>
                        <td>
                            <div class="fw-semibold text-body">{{ $k->judul }}</div>
                            @if ($k->deskripsi)
                                <div class="small text-secondary text-truncate" style="max-width: 240px;">
                                    {{ Str::limit($k->deskripsi, 60) }}
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-lt text-primary">{{ $k->pengajaran->kelas->nama_lengkap }}</span>
                            <div class="small text-secondary mt-1">{{ $k->pengajaran->mataPelajaran->nama }}</div>
                        </td>
                        <td class="text-nowrap">
                            <div class="small fw-semibold text-body">{{ $k->durasi_menit }} Menit</div>
                            <div class="small text-secondary">Maks. {{ $k->effective_max_attempts }}x</div>
                        </td>
                        <td class="text-nowrap">
                            <div class="small">{{ $k->waktu_mulai->locale('id')->translatedFormat('d M, H:i') }} - {{ $k->waktu_selesai->locale('id')->translatedFormat('d M, H:i') }}</div>
                            <div class="mt-1">
                                @if (now()->lessThan($k->waktu_mulai))
                                    <span class="badge bg-secondary-lt text-secondary">Belum Dimulai</span>
                                @elseif (now()->greaterThan($k->waktu_selesai))
                                    <span class="badge bg-danger-lt text-danger">Selesai</span>
                                @else
                                    <span class="badge bg-success-lt text-success">Sedang Berlangsung</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <a href="{{ route('guru.kuis.soal', $k) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-question-circle me-1"></i>{{ $k->soal_count }} Soal
                            </a>
                        </td>
                        <td>
                            <a href="{{ route('guru.kuis.hasil', $k) }}" class="btn btn-sm btn-outline-success">
                                <i class="bi bi-trophy me-1"></i>{{ $k->hasil_kuis_count }} Rekap
                            </a>
                        </td>
                        <td>
                            <x-action-buttons>
                                <a href="{{ route('guru.kuis.soal', $k) }}" class="btn btn-sm btn-outline-primary" title="Kelola Soal">
                                    <i class="bi bi-list-task"></i>
                                </a>
                                <a href="{{ route('guru.kuis.hasil', $k) }}" class="btn btn-sm btn-outline-success" title="Rekap Hasil">
                                    <i class="bi bi-bar-chart"></i>
                                </a>
                                <a href="{{ route('guru.kuis.edit', $k) }}" class="btn btn-sm btn-outline-secondary" title="Edit Kuis">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteKuis{{ $k->id }}" title="Hapus Kuis">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </x-action-buttons>

                            <x-modal-confirm
                                id="deleteKuis{{ $k->id }}"
                                title="Hapus Kuis Online"
                                message="Apakah Anda yakin ingin menghapus kuis '{{ $k->judul }}'? Seluruh bank soal dan riwayat hasil pengerjaan siswa akan ikut terhapus."
                                :formAction="route('guru.kuis.destroy', $k)"
                                formMethod="DELETE"
                                confirmText="Ya, Hapus"
                                confirmClass="btn-danger"
                            />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-empty-state icon="bi-patch-question" title="Belum ada kuis online yang dibuat.">
                                <a href="{{ route('guru.kuis.create') }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i> Buat Kuis Pertama
                                </a>
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($kuisList->hasPages())
        <div class="card-footer">
            <x-pagination :paginator="$kuisList" />
        </div>
    @endif
</div>
@endsection
