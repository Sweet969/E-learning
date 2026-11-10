@extends('layouts.app')

@section('title', 'Pengisian Absensi Siswa')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Absensi Siswa', 'url' => route('guru.absensi.index')],
    ['label' => 'Pertemuan Ke-' . $jadwal->pertemuan_ke, 'url' => ''],
]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">
            Pengisian Absensi: Pertemuan Ke-{{ $jadwal->pertemuan_ke }}
        </h4>
        <p class="text-muted small mb-0">
            Kelas: <strong>{{ $jadwal->pengajaran->kelas->jenjang }} {{ $jadwal->pengajaran->kelas->tingkat }} - {{ $jadwal->pengajaran->kelas->nama }}</strong> &bull;
            Mapel: <strong>{{ $jadwal->pengajaran->mataPelajaran->nama }}</strong> &bull;
            Hari/Tanggal: <strong>{{ \Carbon\Carbon::parse($jadwal->tanggal)->translatedFormat('l, d F Y') }}</strong> ({{ substr($jadwal->jam_mulai, 0, 5) }} - {{ substr($jadwal->jam_selesai, 0, 5) }})
        </p>
    </div>
    <a href="{{ route('guru.absensi.index', ['pengajaran_id' => $jadwal->pengajaran_id]) }}" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1">
        <i class="bi bi-arrow-left"></i> Kembali ke Daftar Jadwal
    </a>
</div>

@if ($isLocked)
    <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
        <i class="bi bi-lock-fill fs-4 me-3"></i>
        <div>
            <div class="fw-bold">Absensi Terkunci (Read-Only)</div>
            <div class="small">
                Jadwal pertemuan ini telah berakhir pada {{ $jadwal->tanggal->format('d/m/Y') }} pukul {{ substr($jadwal->jam_selesai, 0, 5) }}. 
                Sesuai kebijakan sistem, pengisian dan pengeditan absensi hanya dapat dilakukan sebelum jam pertemuan berakhir.
            </div>
        </div>
    </div>
@endif

<form method="POST" action="{{ route('guru.absensi.simpan', $jadwal) }}">
    @csrf

    <x-card>
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div>
                <span class="fw-semibold text-dark">Daftar Siswa ({{ $siswaList->count() }} Orang)</span>
            </div>
            @if (!$isLocked && $siswaList->isNotEmpty())
                <div>
                    <button type="button" class="btn btn-outline-success btn-sm" id="btnSetAllHadir">
                        <i class="bi bi-check-all me-1"></i> Tandai Semua Hadir
                    </button>
                </div>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th style="width: 120px;">NIS</th>
                        <th>Nama Siswa</th>
                        <th style="width: 320px;" class="text-center">Status Kehadiran</th>
                        <th>Keterangan / Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($siswaList as $index => $siswa)
                        @php
                            $curr = $existingAbsensi->get($siswa->id);
                            $selectedStatus = old("absensi.{$siswa->id}.status", $curr?->status ?? 'alpa');
                            $currKeterangan = old("absensi.{$siswa->id}.keterangan", $curr?->keterangan ?? '');
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $siswa->nip_nis }}</span>
                            </td>
                            <td class="fw-semibold text-dark">{{ $siswa->name }}</td>
                            <td>
                                <div class="btn-group btn-group-sm w-100" role="group" aria-label="Status Absensi {{ $siswa->name }}">
                                    <!-- Hadir -->
                                    <input type="radio" class="btn-check radio-hadir" name="absensi[{{ $siswa->id }}][status]" 
                                        id="status_h_{{ $siswa->id }}" value="hadir" 
                                        {{ $selectedStatus === 'hadir' ? 'checked' : '' }} 
                                        {{ $isLocked ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-success" for="status_h_{{ $siswa->id }}">Hadir</label>

                                    <!-- Izin -->
                                    <input type="radio" class="btn-check" name="absensi[{{ $siswa->id }}][status]" 
                                        id="status_i_{{ $siswa->id }}" value="izin" 
                                        {{ $selectedStatus === 'izin' ? 'checked' : '' }} 
                                        {{ $isLocked ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-info" for="status_i_{{ $siswa->id }}">Izin</label>

                                    <!-- Sakit -->
                                    <input type="radio" class="btn-check" name="absensi[{{ $siswa->id }}][status]" 
                                        id="status_s_{{ $siswa->id }}" value="sakit" 
                                        {{ $selectedStatus === 'sakit' ? 'checked' : '' }} 
                                        {{ $isLocked ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-warning" for="status_s_{{ $siswa->id }}">Sakit</label>

                                    <!-- Alpa -->
                                    <input type="radio" class="btn-check" name="absensi[{{ $siswa->id }}][status]" 
                                        id="status_a_{{ $siswa->id }}" value="alpa" 
                                        {{ $selectedStatus === 'alpa' ? 'checked' : '' }} 
                                        {{ $isLocked ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-danger" for="status_a_{{ $siswa->id }}">Alpa</label>
                                </div>
                            </td>
                            <td>
                                <input type="text" name="absensi[{{ $siswa->id }}][keterangan]" 
                                    class="form-control form-control-sm" 
                                    placeholder="Catatan tambahan (opsional)..." 
                                    value="{{ $currKeterangan }}"
                                    {{ $isLocked ? 'disabled' : '' }}>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="bi bi-people fs-2 d-block mb-1"></i>
                                Belum ada siswa yang didaftarkan pada rombel kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (!$isLocked && $siswaList->isNotEmpty())
            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('guru.absensi.index') }}" class="btn btn-secondary btn-sm">Batal</a>
                <button type="submit" class="btn btn-primary btn-sm px-4">
                    <i class="bi bi-save me-1"></i> Simpan Data Absensi
                </button>
            </div>
        @endif
    </x-card>
</form>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const btnSetAllHadir = document.getElementById('btnSetAllHadir');
        if (btnSetAllHadir) {
            btnSetAllHadir.addEventListener('click', function () {
                document.querySelectorAll('.radio-hadir').forEach(radio => {
                    radio.checked = true;
                });
            });
        }
    });
</script>
@endpush
