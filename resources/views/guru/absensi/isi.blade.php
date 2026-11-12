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

        {{-- 1. Desktop & Tablet View (>= 768px): Tabel Absensi Standar --}}
        <div class="d-none d-md-block table-responsive" id="desktopTableContainer">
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
                                <span class="badge bg-light text-dark border font-monospace">{{ $siswa->nip_nis }}</span>
                            </td>
                            <td class="fw-semibold text-dark">{{ $siswa->name }}</td>
                            <td>
                                <div class="btn-group btn-group-sm w-100" role="group" aria-label="Status Absensi {{ $siswa->name }}">
                                    <!-- Hadir -->
                                    <input type="radio" class="btn-check radio-hadir desktop-radio" name="desktop_status[{{ $siswa->id }}]"
                                        id="status_h_{{ $siswa->id }}" value="hadir"
                                        data-student-id="{{ $siswa->id }}"
                                        {{ $selectedStatus === 'hadir' ? 'checked' : '' }}
                                        {{ $isLocked ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-success" for="status_h_{{ $siswa->id }}">Hadir</label>

                                    <!-- Izin -->
                                    <input type="radio" class="btn-check desktop-radio" name="desktop_status[{{ $siswa->id }}]"
                                        id="status_i_{{ $siswa->id }}" value="izin"
                                        data-student-id="{{ $siswa->id }}"
                                        {{ $selectedStatus === 'izin' ? 'checked' : '' }}
                                        {{ $isLocked ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-info" for="status_i_{{ $siswa->id }}">Izin</label>

                                    <!-- Sakit -->
                                    <input type="radio" class="btn-check desktop-radio" name="desktop_status[{{ $siswa->id }}]"
                                        id="status_s_{{ $siswa->id }}" value="sakit"
                                        data-student-id="{{ $siswa->id }}"
                                        {{ $selectedStatus === 'sakit' ? 'checked' : '' }}
                                        {{ $isLocked ? 'disabled' : '' }}>
                                    <label class="btn btn-outline-warning" for="status_s_{{ $siswa->id }}">Sakit</label>

                                    <!-- Alpa -->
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
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="bi bi-people fs-2 d-block mb-1"></i>
                                Belum ada siswa yang didaftarkan pada rombel kelas ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- 2. Mobile View (< 768px): Kartu Siswa Ramah Sentuhan (Touch-Friendly Cards) --}}
        <div class="d-md-none" id="mobileCardsContainer">
            @forelse ($siswaList as $index => $siswa)
                @php
                    $curr = $existingAbsensi->get($siswa->id);
                    $selectedStatus = old("absensi.{$siswa->id}.status", $curr?->status ?? 'alpa');
                    $currKeterangan = old("absensi.{$siswa->id}.keterangan", $curr?->keterangan ?? '');
                @endphp
                <div class="card mb-3 shadow-sm border border-light-subtle rounded-3 student-card" id="student_card_{{ $siswa->id }}">
                    <div class="card-header bg-body-tertiary py-2 px-3 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1 small fw-bold">#{{ $index + 1 }}</span>
                            <span class="fw-bold text-dark fs-6">{{ $siswa->name }}</span>
                        </div>
                        @if ($siswa->nip_nis)
                            <span class="badge bg-light text-muted border font-monospace small">NIS: {{ $siswa->nip_nis }}</span>
                        @endif
                    </div>
                    <div class="card-body p-3">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold text-muted mb-1 d-flex align-items-center gap-1">
                                <i class="bi bi-person-check"></i> Status Kehadiran
                            </label>
                            <div class="btn-group w-100" role="group" aria-label="Status Absensi {{ $siswa->name }}">
                                <!-- Hadir -->
                                <input type="radio" class="btn-check radio-hadir mobile-radio"
                                    name="mobile_status[{{ $siswa->id }}]"
                                    id="m_status_h_{{ $siswa->id }}" value="hadir"
                                    data-student-id="{{ $siswa->id }}"
                                    {{ $selectedStatus === 'hadir' ? 'checked' : '' }}
                                    {{ $isLocked ? 'disabled' : '' }}>
                                <label class="btn btn-outline-success d-flex align-items-center justify-content-center py-2 px-1 fw-semibold text-truncate"
                                    for="m_status_h_{{ $siswa->id }}" style="min-height: 44px;">
                                    <i class="bi bi-check-circle me-1"></i> Hadir
                                </label>

                                <!-- Izin -->
                                <input type="radio" class="btn-check mobile-radio"
                                    name="mobile_status[{{ $siswa->id }}]"
                                    id="m_status_i_{{ $siswa->id }}" value="izin"
                                    data-student-id="{{ $siswa->id }}"
                                    {{ $selectedStatus === 'izin' ? 'checked' : '' }}
                                    {{ $isLocked ? 'disabled' : '' }}>
                                <label class="btn btn-outline-info d-flex align-items-center justify-content-center py-2 px-1 fw-semibold text-truncate"
                                    for="m_status_i_{{ $siswa->id }}" style="min-height: 44px;">
                                    <i class="bi bi-info-circle me-1"></i> Izin
                                </label>

                                <!-- Sakit -->
                                <input type="radio" class="btn-check mobile-radio"
                                    name="mobile_status[{{ $siswa->id }}]"
                                    id="m_status_s_{{ $siswa->id }}" value="sakit"
                                    data-student-id="{{ $siswa->id }}"
                                    {{ $selectedStatus === 'sakit' ? 'checked' : '' }}
                                    {{ $isLocked ? 'disabled' : '' }}>
                                <label class="btn btn-outline-warning d-flex align-items-center justify-content-center py-2 px-1 fw-semibold text-truncate"
                                    for="m_status_s_{{ $siswa->id }}" style="min-height: 44px;">
                                    <i class="bi bi-heart-pulse me-1"></i> Sakit
                                </label>

                                <!-- Alpa -->
                                <input type="radio" class="btn-check mobile-radio"
                                    name="mobile_status[{{ $siswa->id }}]"
                                    id="m_status_a_{{ $siswa->id }}" value="alpa"
                                    data-student-id="{{ $siswa->id }}"
                                    {{ $selectedStatus === 'alpa' ? 'checked' : '' }}
                                    {{ $isLocked ? 'disabled' : '' }}>
                                <label class="btn btn-outline-danger d-flex align-items-center justify-content-center py-2 px-1 fw-semibold text-truncate"
                                    for="m_status_a_{{ $siswa->id }}" style="min-height: 44px;">
                                    <i class="bi bi-x-circle me-1"></i> Alpa
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="form-label small fw-semibold text-muted mb-1 d-flex align-items-center gap-1" for="m_ket_{{ $siswa->id }}">
                                <i class="bi bi-chat-left-text"></i> Keterangan / Catatan
                            </label>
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
                <div class="text-center py-4 text-muted border rounded-3 bg-light">
                    <i class="bi bi-people fs-2 d-block mb-1"></i>
                    Belum ada siswa yang didaftarkan pada rombel kelas ini.
                </div>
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
        const isLocked = @json($isLocked);
        const formAbsensi = document.getElementById('formAbsensi');
        const desktopContainer = document.getElementById('desktopTableContainer');
        const mobileContainer = document.getElementById('mobileCardsContainer');
        const mql = window.matchMedia('(min-width: 768px)');

        /**
         * Mengaktifkan hanya satu set input keterangan aktif (Desktop ATAU Mobile)
         * dan memastikan hidden input status selalu aktif untuk dikirim ke backend.
         */
        function updateInputState() {
            if (!desktopContainer || !mobileContainer) return;

            const hiddenInputs = document.querySelectorAll('.status-hidden-input');

            if (isLocked) {
                desktopContainer.querySelectorAll('input').forEach(el => el.disabled = true);
                mobileContainer.querySelectorAll('input').forEach(el => el.disabled = true);
                hiddenInputs.forEach(el => el.disabled = true);
                return;
            }

            // Pastikan hidden input status selalu aktif selama jadwal tidak terkunci
            hiddenInputs.forEach(el => el.disabled = false);

            const isDesktop = mql.matches;
            if (isDesktop) {
                // Layar Desktop/Tablet (>= 768px): Aktifkan desktop, nonaktifkan mobile
                desktopContainer.querySelectorAll('input').forEach(el => el.disabled = false);
                mobileContainer.querySelectorAll('input').forEach(el => el.disabled = true);
            } else {
                // Layar Mobile (< 768px): Aktifkan mobile, nonaktifkan desktop
                desktopContainer.querySelectorAll('input').forEach(el => el.disabled = true);
                mobileContainer.querySelectorAll('input').forEach(el => el.disabled = false);
            }
        }

        // Jalankan saat load awal
        updateInputState();

        // Tanggapi perubahan breakpoint (resize / rotasi layar)
        if (mql.addEventListener) {
            mql.addEventListener('change', updateInputState);
        } else if (mql.addListener) {
            mql.addListener(updateInputState);
        }
        window.addEventListener('resize', updateInputState);

        /**
         * -------------------------------------------------------------
         * PROTEKSI UNSAVED CHANGES (STEP 3.3.4.3 & 3.3.4.6)
         * -------------------------------------------------------------
         * Mencatat kondisi awal saat halaman dimuat. Snapshot status dibaca
         * langsung dari Single Source of Truth (hidden input status).
         * Jika terdapat perubahan status atau keterangan siswa dan pengguna
         * mencoba meninggalkan halaman tanpa menyimpan, browser akan menampilkan konfirmasi.
         */
        let isSubmitting = false;
        const initialState = {};

        if (!isLocked) {
            // Snapshot kondisi awal seluruh siswa berdasarkan hidden input dan input keterangan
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

        /**
         * Memeriksa apakah formulir berada dalam kondisi kotor (terdapat perubahan yang belum disimpan)
         */
        function isFormDirty() {
            if (isLocked) return false;

            for (const studentId in initialState) {
                const initial = initialState[studentId];

                // Dapatkan status saat ini langsung dari hidden input (Single Source of Truth)
                const hiddenInput = document.getElementById(`status_val_${studentId}`);
                const currentStatus = hiddenInput ? hiddenInput.value : '';

                // Dapatkan catatan keterangan saat ini (sinkron antara desktop dan mobile)
                const ketInput = document.querySelector(`.desktop-keterangan[data-student-id="${studentId}"]`)
                    || document.querySelector(`.mobile-keterangan[data-student-id="${studentId}"]`);
                const currentKeterangan = ketInput ? ketInput.value : '';

                if (currentStatus !== initial.status || currentKeterangan !== initial.keterangan) {
                    return true;
                }
            }

            return false;
        }

        // Peringatan sebelum meninggalkan halaman (beforeunload)
        window.addEventListener('beforeunload', function (e) {
            if (!isLocked && !isSubmitting && isFormDirty()) {
                e.preventDefault();
                e.returnValue = ''; // Standar browser per spesifikasi WHATWG
                return '';
            }
        });

        // Submit form: tandai isSubmitting agar tidak dicegat beforeunload, lalu pastikan disabled state
        if (formAbsensi) {
            formAbsensi.addEventListener('submit', function () {
                isSubmitting = true;
                updateInputState();
            });
        }

        /**
         * Sinkronisasi nilai status dan keterangan secara dua arah:
         * Desktop <-> Mobile
         * Pembaruan status selalu memperbarui hidden input (Single Source of Truth)
         */
        document.addEventListener('change', function (e) {
            if (e.target.matches('.desktop-radio')) {
                const studentId = e.target.getAttribute('data-student-id');
                const status = e.target.value;

                // 1. Update Single Source of Truth hidden input
                const hiddenInput = document.getElementById(`status_val_${studentId}`);
                if (hiddenInput) {
                    hiddenInput.value = status;
                }

                // 2. Sinkronkan radio mobile pasangannya
                const targetMobile = document.querySelector(`.mobile-radio[data-student-id="${studentId}"][value="${status}"]`);
                if (targetMobile) {
                    targetMobile.checked = true;
                }
            } else if (e.target.matches('.mobile-radio')) {
                const studentId = e.target.getAttribute('data-student-id');
                const status = e.target.value;

                // 1. Update Single Source of Truth hidden input
                const hiddenInput = document.getElementById(`status_val_${studentId}`);
                if (hiddenInput) {
                    hiddenInput.value = status;
                }

                // 2. Sinkronkan radio desktop pasangannya
                const targetDesktop = document.querySelector(`.desktop-radio[data-student-id="${studentId}"][value="${status}"]`);
                if (targetDesktop) {
                    targetDesktop.checked = true;
                }
            }
        });

        document.addEventListener('input', function (e) {
            if (e.target.matches('.desktop-keterangan')) {
                const studentId = e.target.getAttribute('data-student-id');
                const targetMobile = document.querySelector(`.mobile-keterangan[data-student-id="${studentId}"]`);
                if (targetMobile && targetMobile.value !== e.target.value) {
                    targetMobile.value = e.target.value;
                }
            } else if (e.target.matches('.mobile-keterangan')) {
                const studentId = e.target.getAttribute('data-student-id');
                const targetDesktop = document.querySelector(`.desktop-keterangan[data-student-id="${studentId}"]`);
                if (targetDesktop && targetDesktop.value !== e.target.value) {
                    targetDesktop.value = e.target.value;
                }
            }
        });

        /**
         * Tombol "Tandai Semua Hadir" menandai seluruh radio Hadir baik di desktop maupun mobile,
         * dan memperbarui seluruh hidden input status (Single Source of Truth).
         */
        const btnSetAllHadir = document.getElementById('btnSetAllHadir');
        if (btnSetAllHadir) {
            btnSetAllHadir.addEventListener('click', function () {
                if (isLocked) return;

                // 1. Centang seluruh radio hadir (baik desktop maupun mobile)
                document.querySelectorAll('.radio-hadir').forEach(radio => {
                    radio.checked = true;
                });

                // 2. Perbarui seluruh hidden input status (Single Source of Truth)
                document.querySelectorAll('.status-hidden-input').forEach(hidden => {
                    hidden.value = 'hadir';
                });
            });
        }
    });
</script>
@endpush
