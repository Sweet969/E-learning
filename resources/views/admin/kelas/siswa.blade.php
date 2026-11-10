@extends('layouts.app')

@section('title', 'Anggota Siswa — ' . $kelas->jenjang . ' ' . $kelas->tingkat . ' ' . $kelas->nama)

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Rombel Kelas', 'url' => route('admin.kelas.index', ['tahun_ajaran_id' => $kelas->tahun_ajaran_id])],
    ['label' => 'Siswa ' . $kelas->jenjang . ' ' . $kelas->tingkat . ' - ' . $kelas->nama, 'url' => ''],
]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Anggota Kelas: {{ $kelas->jenjang }} {{ $kelas->tingkat }} - {{ $kelas->nama }}</h4>
        <p class="text-muted small mb-0">
            Tahun Ajaran: <strong>{{ $kelas->tahunAjaran->nama }} ({{ ucfirst($kelas->tahunAjaran->semester) }})</strong> &bull;
            Wali Kelas: <strong>{{ $kelas->waliKelas?->name ?? 'Belum ditentukan' }}</strong>
        </p>
    </div>
    <a href="{{ route('admin.kelas.index', ['tahun_ajaran_id' => $kelas->tahun_ajaran_id]) }}" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1">
        <i class="bi bi-arrow-left"></i> Kembali ke Daftar Kelas
    </a>
</div>

<div class="row g-4">
    <!-- Form Tambah Siswa -->
    <div class="col-lg-4">
        <x-card title="Daftarkan Siswa ke Kelas Ini" icon="bi-person-plus">
            @if ($siswaTersedia->isEmpty())
                <div class="alert alert-info py-2 small mb-0">
                    <i class="bi bi-info-circle me-1"></i> Seluruh siswa aktif sudah memiliki rombel kelas pada Tahun Ajaran ini.
                </div>
            @else
                <form method="POST" action="{{ route('admin.kelas.siswa.add', $kelas) }}">
                    @csrf

                    <div class="mb-3">
                        <label for="siswa_id" class="form-label small fw-semibold">Pilih Siswa</label>
                        <select name="siswa_id" id="siswa_id" class="form-select form-select-sm @error('siswa_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Siswa Belum Terdaftar --</option>
                            @foreach ($siswaTersedia as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} (NIS: {{ $s->nip_nis }})</option>
                            @endforeach
                        </select>
                        @error('siswa_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle me-1"></i> Masukkan ke Kelas
                        </button>
                    </div>
                </form>
            @endif
        </x-card>
    </div>

    <!-- Tabel Daftar Siswa Kelas -->
    <div class="col-lg-8">
        <x-card title="Daftar Siswa Terdaftar ({{ $anggotaKelas->count() }} Siswa)" icon="bi-people-fill">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>NIS</th>
                            <th>Nama Lengkap Siswa</th>
                            <th>Status Akun</th>
                            <th style="width: 100px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($anggotaKelas as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $item->siswa->nip_nis }}</span>
                                </td>
                                <td class="fw-semibold text-dark">{{ $item->siswa->name }}</td>
                                <td>
                                    @if ($item->siswa->is_active)
                                        <span class="badge bg-success-subtle text-success">Aktif</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#removeModal{{ $item->siswa->id }}" 
                                        title="Keluarkan dari kelas">
                                        <i class="bi bi-person-x"></i>
                                    </button>

                                    <x-modal-confirm 
                                        id="removeModal{{ $item->siswa->id }}"
                                        title="Keluarkan Siswa"
                                        message="Apakah Anda yakin ingin mengeluarkan {{ $item->siswa->name }} dari kelas ini?"
                                        confirmText="Keluarkan"
                                        confirmClass="btn-danger"
                                        :formAction="route('admin.kelas.siswa.remove', ['kelas' => $kelas, 'siswa' => $item->siswa])"
                                        formMethod="DELETE"
                                    />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="bi bi-person-x fs-2 d-block mb-1"></i>
                                    Belum ada siswa yang didaftarkan ke kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</div>
@endsection
