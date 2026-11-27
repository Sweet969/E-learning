@extends('layouts.app')

@section('title', 'Anggota Siswa — ' . $kelas->jenjang . ' ' . $kelas->tingkat . ' ' . $kelas->nama)

@section('page-header')
<x-page-header
    title="Anggota Kelas: {{ $kelas->jenjang }} {{ $kelas->tingkat }} - {{ $kelas->nama }}"
    subtitle="Tahun Ajaran {{ $kelas->tahunAjaran->nama }} ({{ ucfirst($kelas->tahunAjaran->semester) }}) • Wali Kelas: {{ $kelas->waliKelas?->name ?? 'Belum ditentukan' }}"
    :breadcrumbs="[
        ['label' => 'Rombel Kelas', 'url' => route('admin.kelas.index', ['tahun_ajaran_id' => $kelas->tahun_ajaran_id])],
        ['label' => 'Siswa ' . $kelas->jenjang . ' ' . $kelas->tingkat . ' - ' . $kelas->nama, 'url' => ''],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('admin.kelas.index', ['tahun_ajaran_id' => $kelas->tahun_ajaran_id]) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kelas
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<div class="row row-cards">
    <!-- Form Tambah Siswa -->
    <div class="col-lg-4">
        <x-form-section title="Daftarkan Siswa ke Kelas" icon="bi-person-plus">
            @if ($siswaTersedia->isEmpty())
                <div class="alert alert-info py-2 small mb-0">
                    <i class="bi bi-info-circle me-1"></i> Seluruh siswa aktif sudah memiliki rombel kelas pada Tahun Ajaran ini.
                </div>
            @else
                <form method="POST" action="{{ route('admin.kelas.siswa.add', $kelas) }}">
                    @csrf
                    <div class="mb-3">
                        <label for="siswa_id" class="form-label required">Pilih Siswa</label>
                        <select name="siswa_id" id="siswa_id" class="form-select @error('siswa_id') is-invalid @enderror" required>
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
        </x-form-section>
    </div>

    <!-- Tabel Daftar Siswa Kelas -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h3 class="card-title mb-0">Daftar Siswa Terdaftar</h3>
                <span class="badge bg-primary-lt text-primary">{{ $anggotaKelas->count() }} Siswa</span>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table table-hover">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>NIS</th>
                            <th>Nama Lengkap Siswa</th>
                            <th>Status Akun</th>
                            <th class="text-end" style="width: 90px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($anggotaKelas as $index => $item)
                            <tr>
                                <td class="text-secondary">{{ $index + 1 }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace">{{ $item->siswa->nip_nis }}</span>
                                </td>
                                <td class="fw-semibold text-body">{{ $item->siswa->name }}</td>
                                <td>
                                    <x-status-badge :status="$item->siswa->is_active ? 'aktif' : 'nonaktif'" />
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-outline-danger btn-sm"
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
                                <td colspan="5">
                                    <x-empty-state icon="bi-person-x" title="Belum ada siswa yang didaftarkan ke kelas ini." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
