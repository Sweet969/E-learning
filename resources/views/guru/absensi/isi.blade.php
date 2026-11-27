@extends('layouts.app')

@section('title', 'Pengisian Absensi Siswa')

@section('page-header')
<x-page-header
    title="Pengisian Absensi: Pertemuan Ke-{{ $jadwal->pertemuan_ke }}"
    subtitle="Kelas {{ $jadwal->pengajaran->kelas->jenjang }} {{ $jadwal->pengajaran->kelas->tingkat }} - {{ $jadwal->pengajaran->kelas->nama }} • {{ $jadwal->pengajaran->mataPelajaran->nama }} • {{ \Carbon\Carbon::parse($jadwal->tanggal)->locale('id')->translatedFormat('l, d F Y') }} ({{ substr($jadwal->jam_mulai, 0, 5) }} - {{ substr($jadwal->jam_selesai, 0, 5) }} WIB)"
    :breadcrumbs="[
        ['label' => 'Absensi Siswa', 'url' => route('guru.absensi.index')],
        ['label' => 'Pertemuan Ke-' . $jadwal->pertemuan_ke, 'url' => ''],
    ]"
>
    <x-slot:actions>
        <a href="{{ route('guru.absensi.index', ['pengajaran_id' => $jadwal->pengajaran_id]) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Jadwal
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
@if ($isLocked)
    <div class="alert alert-warning mb-3" role="alert">
        <div class="d-flex">
            <div><i class="bi bi-lock-fill alert-icon me-2"></i></div>
            <div>
                <h4 class="alert-title">Absensi Sudah Ditutup (Hanya Lihat)</h4>
                <div class="small">
                    Jadwal pertemuan ini telah berakhir pada {{ $jadwal->tanggal->format('d/m/Y') }} pukul {{ substr($jadwal->jam_selesai, 0, 5) }} WIB dan telah melewati batas toleransi edit guru.
                </div>
            </div>
        </div>
    </div>
@endif

<form method="POST" action="{{ route('guru.absensi.simpan', $jadwal) }}" id="formAbsensi">
    @csrf

    {{-- Single Source of Truth: Hidden input status absensi per siswa --}}
    <div id="hiddenInputsContainer" class="d-none" aria-hidden="true">
        @foreach ($siswaList as $siswa)
            @php
                $curr = $existingAbsensi->get($siswa->id);
                $selectedStatus = old("absensi.{$siswa->id}.status", $curr?->status ?? 'alpa');
            @endphp
            <input type="hidden"
                name="absensi[{{ $siswa->id }}][status]"
                id="status_val_{{ $siswa->id }}"
                class="status-hidden-input"
                data-student-id="{{ $siswa->id }}"
                value="{{ $selectedStatus }}"
                {{ $isLocked ? 'disabled' : '' }}>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
            <h3 class="card-title mb-0">Daftar Siswa ({{ $siswaList->count() }} Orang)</h3>
            @if (!$isLocked && $siswaList->isNotEmpty())
                <button type="button" class="btn btn-outline-success btn-sm" id="btnSetAllHadir">
                    <i class="bi bi-check-all me-1"></i> Tandai Semua Hadir
                </button>
            @endif
        </div>

        {{-- 1. Desktop & Tablet View (>= 768px): Tabel Absensi Standar --}}
        <div class="d-none d-md-block table-responsive" id="desktopTableContainer">
            <table class="table table-vcenter card-table table-hover">
                <thead>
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
                            <td class="text-secondary">{{ $index + 1 }}</td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">{{ $siswa->nip_nis }}</span>
                            </td>
                            <td class="fw-semibold text-body">{{ $siswa->name }}</td>
                            <td>
                                <div class="btn-group btn-group-sm w-100" role="group" aria-label="Status Absensi {{ $siswa->name }}">
                                    <input type="radio" class="btn-check radio-hadir desktop-radio" name="desktop_status[{{ $siswa->id }}]"
                                        id="status_h_{{ $siswa->id }}" value="hadir"
                                        data-student-id="{{ $siswa->id }}"
                                        {{ $selectedStatus === 'hadir' ? 'checked' : '' }}
                                        {{ $isLocked ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-success" for="status_h_{{ $siswa->id }}">Hadir</label>

                                    <input type="radio" class="btn-check desktop-radio" name="desktop_status[{{ $siswa->id }}]"
                                        id="status_i_{{ $siswa->id }}" value="izin"
                                        data-student-id="{{ $siswa->id }}"
                                        {{ $selectedStatus === 'izin' ? 'checked' : '' }}
                                        {{ $isLocked ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-info" for="status_i_{{ $siswa->id }}">Izin</label>

                                    <input type="radio" class="btn-check desktop-radio" name="desktop_status[{{ $siswa->id }}]"
                                        id="status_s_{{ $siswa->id }}" value="sakit"
                                        data-student-id="{{ $siswa->id }}"
                                        {{ $selectedStatus === 'sakit' ? 'checked' : '' }}
                                        {{ $isLocked ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-warning" for="status_s_{{ $siswa->id }}">Sakit</label>

                                    <input type="radio" class="btn-check desktop-radio" name="desktop_status[{{ $siswa->id }}]"
                                        id="status_a_{{ $siswa->id }}" value="alpa"
                                        data-student-id="{{ $siswa->id }}"
                                        {{ $selectedStatus === 'alpa' ? 'checked' : '' }}
                                        {{ $isLocked ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-danger" for="status_a_{{ $siswa->id }}">Alpa</label>
                                </div>
                            </td>
                            <td>
                                <input type="text" name="absensi[{{ $siswa->id }}][keterangan]"
                                    class="form-control form-control-sm desktop-keterangan"
                                    data-student-id="{{ $siswa->id }}"
                                    placeholder="Catatan tambahan (opsional)..."
                                    value="{{ $currKeterangan }}"
                                    {{ $isLocked ? 'disabled' : '' }}>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="bi-people" title="Belum ada siswa yang didaftarkan pada kelas ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- 2. Mobile View (< 768px): Kartu Siswa Ramah Sentuhan --}}
        <div class="d-md-none p-3" id="mobileCardsContainer">
            @forelse ($siswaList as $index => $siswa)
                @php
                    $curr = $existingAbsensi->get($siswa->id);
                    $selectedStatus = old("absensi.{$siswa->id}.status", $curr?->status ?? 'alpa');
                    $currKeterangan = old("absensi.{$siswa->id}.keterangan", $curr?->keterangan ?? '');
                @endphp
                <div class="card mb-3 student-card" id="student_card_{{ $siswa->id }}">
                    <div class="card-header py-2 px-3 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-secondary-lt text-secondary">#{{ $index + 1 }}</span>
                            <span class="fw-semibold text-body">{{ $siswa->name }}</span>
                        </div>
                        @if ($siswa->nip_nis)
                            <span class="badge bg-light text-secondary border font-monospace small">NIS: {{ $siswa->nip_nis }}</span>
                        @endif
                    </div>
                    <div class="card-body p-3">
                        <div class="mb-2">
                            <label class="form-label small text-secondary mb-1">Status Kehadiran</label>
                            <div class="btn-group w-100" role="group" aria-label="Status Absensi {{ $siswa->name }}">
                                <input type="radio" class="btn-check radio-hadir mobile-radio"
                                    name="mobile_status[{{ $siswa->id }}]"
                                    id="m_status_h_{{ $siswa->id }}" value="hadir"
                                    data-student-id="{{ $siswa->id }}"
                                    {{ $selectedStatus === 'hadir' ? 'checked' : '' }}
                                    {{ $isLocked ? 'disabled' : '' }}>
                                <label class="btn btn-outline-success d-flex align-items-center justify-content-center py-2 px-1 text-truncate"
                                    for="m_status_h_{{ $siswa->id }}" style="min-height: 44px;">Hadir</label>

                                <input type="radio" class="btn-check mobile-radio"
                                    name="mobile_status[{{ $siswa->id }}]"
                                    id="m_status_i_{{ $siswa->id }}" value="izin"
                                    data-student-id="{{ $siswa->id }}"
                                    {{ $selectedStatus === 'izin' ? 'checked' : '' }}
                                    {{ $isLocked ? 'disabled' : '' }}>
                                <label class="btn btn-outline-info d-flex align-items-center justify-content-center py-2 px-1 text-truncate"
                                    for="m_status_i_{{ $siswa->id }}" style="min-height: 44px;">Izin</label>

                                <input type="radio" class="btn-check mobile-radio"
                                    name="mobile_status[{{ $siswa->id }}]"
                                    id="m_status_s_{{ $siswa->id }}" value="sakit"
                                    data-student-id="{{ $siswa->id }}"
                                    {{ $selectedStatus === 'sakit' ? 'checked' : '' }}
                                    {{ $isLocked ? 'disabled' : '' }}>
                                <label class="btn btn-outline-warning d-flex align-items-center justify-content-center py-2 px-1 text-truncate"
                                    for="m_status_s_{{ $siswa->id }}" style="min-height: 44px;">Sakit</label>

                                <input type="radio" class="btn-check mobile-radio"
                                    name="mobile_status[{{ $siswa->id }}]"
                                    id="m_status_a_{{ $siswa->id }}" value="alpa"
                                    data-student-id="{{ $siswa->id }}"
                                    {{ $selectedStatus === 'alpa' ? 'checked' : '' }}
                                    {{ $isLocked ? 'disabled' : '' }}>
                                <label class="btn btn-outline-danger d-flex align-items-center justify-content-center py-2 px-1 text-truncate"
                                    for="m_status_a_{{ $siswa->id }}" style="min-height: 44px;">Alpa</label>
                            </div>
                        </div>

                        <div>
                            <label class="form-label small text-secondary mb-1" for="m_ket_{{ $siswa->id }}">Keterangan / Catatan</label>
                            <input type="text"
                                name="absensi[{{ $siswa->id }}][keterangan]"
                                id="m_ket_{{ $siswa->id }}"
                                class="form-control form-control-sm mobile-keterangan"
                                data-student-id="{{ $siswa->id }}"
                                placeholder="Catatan tambahan (opsional)..."
                                value="{{ $currKeterangan }}"
                                style="min-height: 40px;"
                                {{ $isLocked ? 'disabled' : '' }}>
                        </div>
                    </div>
                </div>
            @empty
                <x-empty-state icon="bi-people" title="Belum ada siswa yang didaftarkan pada kelas ini." />
            @endforelse
        </div>

        {{-- Script inline sinkronisasi awal saat DOM pertama kali diparse --}}
        <script>
            (function () {
                try {
                    var isD = window.matchMedia && window.matchMedia('(min-width: 768px)').matches;
                    var dC = document.getElementById('desktopTableContainer');
                    var mC = document.getElementById('mobileCardsContainer');
                    var hC = document.getElementById('hiddenInputsContainer');
                    var locked = {{ $isLocked ? 'true' : 'false' }};
                    if (locked) {
                        if (dC) dC.querySelectorAll('input').forEach(function(el){ el.disabled = true; });
                        if (mC) mC.querySelectorAll('input').forEach(function(el){ el.disabled = true; });
                        if (hC) hC.querySelectorAll('input').forEach(function(el){ el.disabled = true; });
                        return;
                    }
                    if (hC) hC.querySelectorAll('input').forEach(function(el){ el.disabled = false; });
                    if (isD) {
                        if (mC) mC.querySelectorAll('input').forEach(function(el){ el.disabled = true; });
                        if (dC) dC.querySelectorAll('input').forEach(function(el){ el.disabled = false; });
                    } else {
                        if (dC) dC.querySelectorAll('input').forEach(function(el){ el.disabled = true; });
                        if (mC) mC.querySelectorAll('input').forEach(function(el){ el.disabled = false; });
                    }
                } catch (e) {}
            })();
        </script>

        @if (!$isLocked && $siswaList->isNotEmpty())
            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('guru.absensi.index') }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                <button type="submit" class="btn btn-primary btn-sm px-4">
                    <i class="bi bi-save me-1"></i> Simpan Data Absensi
                </button>
            </div>
        @endif
    </div>
</form>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const isLocked = @json($isLocked);
        const formAbsensi = document.getElementById('formAbsensi');
        const desktopContainer = document.getElementById('desktopTableContainer');
        const mobileContainer = document.getElementById('mobileCardsContainer');
        const mql = window.matchMedia('(min-width: 768px)');

        function updateInputState() {
            if (!desktopContainer || !mobileContainer) return;
            const hiddenInputs = document.querySelectorAll('.status-hidden-input');

            if (isLocked) {
                desktopContainer.querySelectorAll('input').forEach(el => el.disabled = true);
                mobileContainer.querySelectorAll('input').forEach(el => el.disabled = true);
                hiddenInputs.forEach(el => el.disabled = true);
                return;
            }

            hiddenInputs.forEach(el => el.disabled = false);

            if (mql.matches) {
                desktopContainer.querySelectorAll('input').forEach(el => el.disabled = false);
                mobileContainer.querySelectorAll('input').forEach(el => el.disabled = true);
            } else {
                desktopContainer.querySelectorAll('input').forEach(el => el.disabled = true);
                mobileContainer.querySelectorAll('input').forEach(el => el.disabled = false);
            }
        }

        updateInputState();

        if (mql.addEventListener) {
            mql.addEventListener('change', updateInputState);
        } else if (mql.addListener) {
            mql.addListener(updateInputState);
        }
        window.addEventListener('resize', updateInputState);

        let isSubmitting = false;
        const initialState = {};

        if (!isLocked) {
            document.querySelectorAll('.status-hidden-input').forEach(hidden => {
                const studentId = hidden.getAttribute('data-student-id');
                const ketInput = document.querySelector(`.desktop-keterangan[data-student-id="${studentId}"]`)
                    || document.querySelector(`.mobile-keterangan[data-student-id="${studentId}"]`);

                initialState[studentId] = {
                    status: hidden.value,
                    keterangan: ketInput ? ketInput.value : '',
                };
            });
        }

        function isFormDirty() {
            if (isLocked) return false;
            for (const studentId in initialState) {
                const initial = initialState[studentId];
                const hiddenInput = document.getElementById(`status_val_${studentId}`);
                const currentStatus = hiddenInput ? hiddenInput.value : '';
                const ketInput = document.querySelector(`.desktop-keterangan[data-student-id="${studentId}"]`)
                    || document.querySelector(`.mobile-keterangan[data-student-id="${studentId}"]`);
                const currentKeterangan = ketInput ? ketInput.value : '';
                if (currentStatus !== initial.status || currentKeterangan !== initial.keterangan) {
                    return true;
                }
            }
            return false;
        }

        window.addEventListener('beforeunload', function (e) {
            if (!isLocked && !isSubmitting && isFormDirty()) {
                e.preventDefault();
                e.returnValue = '';
                return '';
            }
        });

        if (formAbsensi) {
            formAbsensi.addEventListener('submit', function () {
                isSubmitting = true;
                updateInputState();
            });
        }

        document.addEventListener('change', function (e) {
            if (e.target.matches('.desktop-radio')) {
                const studentId = e.target.getAttribute('data-student-id');
                const status = e.target.value;
                const hiddenInput = document.getElementById(`status_val_${studentId}`);
                if (hiddenInput) hiddenInput.value = status;
                const targetMobile = document.querySelector(`.mobile-radio[data-student-id="${studentId}"][value="${status}"]`);
                if (targetMobile) targetMobile.checked = true;
            } else if (e.target.matches('.mobile-radio')) {
                const studentId = e.target.getAttribute('data-student-id');
                const status = e.target.value;
                const hiddenInput = document.getElementById(`status_val_${studentId}`);
                if (hiddenInput) hiddenInput.value = status;
                const targetDesktop = document.querySelector(`.desktop-radio[data-student-id="${studentId}"][value="${status}"]`);
                if (targetDesktop) targetDesktop.checked = true;
            }
        });

        document.addEventListener('input', function (e) {
            if (e.target.matches('.desktop-keterangan')) {
                const studentId = e.target.getAttribute('data-student-id');
                const targetMobile = document.querySelector(`.mobile-keterangan[data-student-id="${studentId}"]`);
                if (targetMobile && targetMobile.value !== e.target.value) targetMobile.value = e.target.value;
            } else if (e.target.matches('.mobile-keterangan')) {
                const studentId = e.target.getAttribute('data-student-id');
                const targetDesktop = document.querySelector(`.desktop-keterangan[data-student-id="${studentId}"]`);
                if (targetDesktop && targetDesktop.value !== e.target.value) targetDesktop.value = e.target.value;
            }
        });

        const btnSetAllHadir = document.getElementById('btnSetAllHadir');
        if (btnSetAllHadir) {
            btnSetAllHadir.addEventListener('click', function () {
                if (isLocked) return;
                document.querySelectorAll('.radio-hadir').forEach(radio => { radio.checked = true; });
                document.querySelectorAll('.status-hidden-input').forEach(hidden => { hidden.value = 'hadir'; });
            });
        }
    });
</script>
@endpush
