@extends('layouts.app')

@section('title', 'Koreksi Nilai Administratif — Admin')

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
    ['label' => 'Koreksi Nilai', 'url' => '']
]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Koreksi Nilai Administratif</h4>
        <div class="text-muted small">Kelola penyesuaian nilai tugas dan kuis esai dengan pertanggungjawaban audit akademik terpadu.</div>
    </div>
</div>

{{-- Flash Messages --}}
@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle me-1"></i> Terjadi kesalahan validasi:</div>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Navigation Tabs --}}
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'tugas' ? 'active fw-bold' : '' }}" href="{{ route('admin.koreksi.index', array_merge(request()->query(), ['tab' => 'tugas'])) }}">
            <i class="bi bi-journal-text me-1"></i> Penilaian Tugas
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'kuis' ? 'active fw-bold' : '' }}" href="{{ route('admin.koreksi.index', array_merge(request()->query(), ['tab' => 'kuis'])) }}">
            <i class="bi bi-patch-question me-1"></i> Penilaian Kuis Esai
        </a>
    </li>
</ul>

{{-- Filter Card --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <form action="{{ route('admin.koreksi.index') }}" method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">

            <div class="col-md-3">
                <label for="filter_ta" class="form-label small text-muted mb-1">Tahun Ajaran</label>
                <select name="tahun_ajaran_id" id="filter_ta" class="form-select form-select-sm">
                    <option value="">Semua Tahun Ajaran</option>
                    @foreach ($tahunAjaranList as $ta)
                        <option value="{{ $ta->id }}" {{ $tahunAjaranId == $ta->id ? 'selected' : '' }}>
                            {{ $ta->nama }} {{ $ta->is_aktif ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label for="filter_kelas" class="form-label small text-muted mb-1">Kelas</label>
                <select name="kelas_id" id="filter_kelas" class="form-select form-select-sm">
                    <option value="">Semua Kelas</option>
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}" {{ $kelasId == $k->id ? 'selected' : '' }}>
                            {{ $k->nama_lengkap ?? $k->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label for="filter_mapel" class="form-label small text-muted mb-1">Mata Pelajaran</label>
                <select name="mapel_id" id="filter_mapel" class="form-select form-select-sm">
                    <option value="">Semua Mata Pelajaran</option>
                    @foreach ($mapelList as $m)
                        <option value="{{ $m->id }}" {{ $mapelId == $m->id ? 'selected' : '' }}>
                            {{ $m->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label for="filter_q" class="form-label small text-muted mb-1">Cari Siswa</label>
                <div class="input-group input-group-sm">
                    <input type="text" name="q" id="filter_q" class="form-control" placeholder="Nama, NISN, email..." value="{{ $search }}">
                    <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
                </div>
            </div>

            <div class="col-md-1">
                <a href="{{ route('admin.koreksi.index', ['tab' => $tab]) }}" class="btn btn-sm btn-outline-danger w-100" title="Reset Filter">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
    </div>
</div>

{{-- Content Table --}}
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        @if ($tab === 'tugas')
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 220px;">Siswa</th>
                            <th>Tugas & Pembelajaran</th>
                            <th class="text-center" style="width: 120px;">Nilai Terkini</th>
                            <th>Status & Penilai Terakhir</th>
                            <th class="text-center" style="width: 160px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tugasList as $item)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $item->siswa->name }}</div>
                                    <small class="text-muted">NISN: {{ $item->siswa->nisn ?? '-' }}</small>
                                </td>
                                <td>
                                    <div class="fw-semibold text-primary">{{ $item->tugas?->judul ?? 'Tugas Tidak Ditemukan' }}</div>
                                    <div class="text-muted small">
                                        {{ $item->tugas?->pengajaran?->mataPelajaran?->nama ?? '-' }} &bull;
                                        Kelas {{ $item->tugas?->pengajaran?->kelas?->nama_lengkap ?? ($item->tugas?->pengajaran?->kelas?->nama ?? '-') }} &bull;
                                        TA {{ $item->tugas?->pengajaran?->tahunAjaran?->nama ?? '-' }}
                                    </div>
                                </td>
                                <td class="text-center">
                                    @if ($item->nilai !== null)
                                        <span class="badge bg-success py-2 px-3 fs-6">{{ number_format((float)$item->nilai, 2) }}</span>
                                    @else
                                        <span class="badge bg-secondary py-2 px-2 text-white">Belum Dinilai</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($item->latestRiwayat)
                                        <div class="fw-semibold text-dark">{{ $item->latestRiwayat->actor_name_snapshot }}</div>
                                        <div class="text-muted small" style="font-size: 11px;">
                                            Revisi #{{ $item->latestRiwayat->revisi_ke }} &bull; {{ $item->latestRiwayat->waktu_efektif ? $item->latestRiwayat->waktu_efektif->diffForHumans() : '-' }}
                                        </div>
                                    @else
                                        <span class="text-muted fst-italic small">Belum ada riwayat revisi</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalKoreksiTugas{{ $item->id }}" title="Koreksi Nilai">
                                            <i class="bi bi-pencil-square"></i> Koreksi
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalRiwayattugas_{{ $item->id }}" title="Lihat Riwayat">
                                            <i class="bi bi-clock-history"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                    Tidak ada data pengumpulan tugas yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($tugasList->hasPages())
                <div class="p-3 border-top">
                    {{ $tugasList->links() }}
                </div>
            @endif

            {{-- Modals for Tugas --}}
            @foreach ($tugasList as $item)
                @include('admin.koreksi._modal-tugas', ['item' => $item])
                @include('admin.koreksi._modal-riwayat', ['item' => $item, 'domain' => 'tugas'])
            @endforeach

        @else
            {{-- Tab Kuis Esai --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 220px;">Siswa</th>
                            <th>Kuis & Butir Soal Esai</th>
                            <th class="text-center" style="width: 140px;">Poin / Bobot</th>
                            <th>Status & Penilai Terakhir</th>
                            <th class="text-center" style="width: 160px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kuisList as $item)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $item->siswa->name }}</div>
                                    <small class="text-muted">NISN: {{ $item->siswa->nisn ?? '-' }}</small>
                                </td>
                                <td>
                                    <div class="fw-semibold text-primary">{{ $item->kuis?->judul ?? 'Kuis Tidak Ditemukan' }}</div>
                                    <div class="text-secondary small text-truncate" style="max-width: 350px;">
                                        <em>{{ $item->soal->pertanyaan }}</em>
                                    </div>
                                    <div class="text-muted small" style="font-size: 11px;">
                                        {{ $item->kuis?->pengajaran?->mataPelajaran?->nama ?? '-' }} &bull;
                                        Kelas {{ $item->kuis?->pengajaran?->kelas?->nama_lengkap ?? ($item->kuis?->pengajaran?->kelas?->nama ?? '-') }}
                                    </div>
                                </td>
                                <td class="text-center">
                                    @if ($item->poin_diperoleh !== null)
                                        <span class="badge bg-success py-2 px-3 fs-6">
                                            {{ number_format((float)$item->poin_diperoleh, 2) }} / {{ $item->soal->poin }}
                                        </span>
                                    @else
                                        <span class="badge bg-warning text-dark py-2 px-2">Belum Dinilai</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($item->latestRiwayat)
                                        <div class="fw-semibold text-dark">{{ $item->latestRiwayat->actor_name_snapshot }}</div>
                                        <div class="text-muted small" style="font-size: 11px;">
                                            Revisi #{{ $item->latestRiwayat->revisi_ke }} &bull; {{ $item->latestRiwayat->waktu_efektif ? $item->latestRiwayat->waktu_efektif->diffForHumans() : '-' }}
                                        </div>
                                    @else
                                        <span class="text-muted fst-italic small">Belum ada riwayat revisi</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalKoreksiKuis{{ $item->id }}" title="Koreksi Poin">
                                            <i class="bi bi-pencil-square"></i> Koreksi
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalRiwayatkuis_isian_{{ $item->id }}" title="Lihat Riwayat">
                                            <i class="bi bi-clock-history"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                    Tidak ada data butir jawaban kuis esai yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($kuisList->hasPages())
                <div class="p-3 border-top">
                    {{ $kuisList->links() }}
                </div>
            @endif

            {{-- Modals for Kuis --}}
            @foreach ($kuisList as $item)
                @include('admin.koreksi._modal-kuis', ['item' => $item])
                @include('admin.koreksi._modal-riwayat', ['item' => $item, 'domain' => 'kuis_isian'])
            @endforeach
        @endif
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Deteksi Ketersediaan Storage Browser
    function isStorageAvailable(type) {
        try {
            var storage = window[type];
            var testKey = '__storage_test__';
            storage.setItem(testKey, testKey);
            storage.removeItem(testKey);
            return true;
        } catch (e) {
            return false;
        }
    }
    var hasLocalStorage = isStorageAvailable('localStorage');
    var hasSessionStorage = isStorageAvailable('sessionStorage');

    // 2. Tab Identifier (unik per tab browser untuk isolasi antar tab)
    function getTabId() {
        if (!hasSessionStorage) return 'tab_ephemeral_' + Date.now();
        var tabId = sessionStorage.getItem('app:tab_id');
        if (!tabId) {
            tabId = 'tab_' + Math.random().toString(36).substring(2, 11) + '_' + Date.now();
            sessionStorage.setItem('app:tab_id', tabId);
        }
        return tabId;
    }

    // 3. UUID v4 Generator
    function generateUUID() {
        if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
            return crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            var r = Math.random() * 16 | 0, v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }

    // 4. Koreksi Kedua — Atomicity Registry Multi-Tab dengan Key Independen
    // Pola: app:idempotency:{uuid} (Setiap UUID memiliki key penyimpanan independen)
    // Tidak menggunakan satu objek JSON bersama untuk menghindari read-modify-write race antar tab.
    // Dilarang keras menyimpan nilai, catatan, jawaban siswa, password, maupun token autentikasi.
    function getEntry(uuid) {
        if (!hasLocalStorage || !uuid) return null;
        try {
            var raw = localStorage.getItem('app:idempotency:' + uuid);
            return raw ? JSON.parse(raw) : null;
        } catch (e) {
            return null;
        }
    }

    function setEntry(uuid, entry) {
        if (!hasLocalStorage || !uuid) return;
        try {
            localStorage.setItem('app:idempotency:' + uuid, JSON.stringify(entry));
        } catch (e) {}
    }

    // Pemeriksaan Diagnostik: Memastikan dua tab dengan UUID berbeda memperbarui key berbeda tanpa kehilangan entri
    window.__verifyIdempotencyIsolation = function() {
        if (!hasLocalStorage) return true;
        var testUuid1 = 'test-uuid-tab1-' + Date.now();
        var testUuid2 = 'test-uuid-tab2-' + Date.now();
        setEntry(testUuid1, { uuid: testUuid1, tab_id: 'tab_1', status: 'pending' });
        setEntry(testUuid2, { uuid: testUuid2, tab_id: 'tab_2', status: 'pending' });
        var entry1 = getEntry(testUuid1);
        var entry2 = getEntry(testUuid2);
        var isolated = (entry1 !== null && entry2 !== null && entry1.tab_id === 'tab_1' && entry2.tab_id === 'tab_2');
        try {
            localStorage.removeItem('app:idempotency:' + testUuid1);
            localStorage.removeItem('app:idempotency:' + testUuid2);
        } catch (e) {}
        return isolated;
    };

    // 5. Koreksi Ketiga — Server Success Correlation
    // JavaScript hanya boleh menandai UUID sebagai completed apabila seluruh identitas cocok.
    // Pesan session('success') biasa tanpa payload korelasi TIDAK BOLEH membersihkan pending UUID.
    @if(session('idempotency_success'))
        (function() {
            var confirmed = @json(session('idempotency_success'));
            if (confirmed && confirmed.idempotency_key && confirmed.domain && confirmed.target_id) {
                var uuid = confirmed.idempotency_key;
                var entry = getEntry(uuid);
                if (entry &&
                    entry.uuid === uuid &&
                    entry.domain === confirmed.domain &&
                    String(entry.target_id) === String(confirmed.target_id) &&
                    confirmed.status === 'completed') {
                    entry.status = 'completed';
                    entry.updated_at = Date.now();
                    setEntry(uuid, entry);

                    if (hasSessionStorage) {
                        var sessKey = 'idempotency:active:' + confirmed.domain + ':' + confirmed.target_id;
                        if (sessionStorage.getItem(sessKey) === uuid) {
                            sessionStorage.removeItem(sessKey);
                        }
                    }
                }
            }
        })();
    @endif

    // 6. Normalisasi input numerik desimal
    document.querySelectorAll('.nilai-input').forEach(function(input) {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9.,]/g, '');
        });
    });

    // 7. Inisialisasi Form Koreksi Admin (Tugas & Kuis)
    var currentActorId = {{ auth()->id() ?? 'null' }};
    var currentActorRole = '{{ auth()->user()?->role ?? "admin" }}';

    document.querySelectorAll('.admin-koreksi-form').forEach(function(form) {
        var domain = form.dataset.domain;
        var targetId = form.dataset.targetId;
        var inputKey = form.querySelector('.idempotency-key-input');
        if (!inputKey || !targetId) return;

        var tabId = getTabId();
        var sessionKey = 'idempotency:active:' + domain + ':' + targetId;

        // Koreksi Pertama — Penanganan Storage Tidak Tersedia / Terhapus
        if (!hasLocalStorage || !hasSessionStorage) {
            inputKey.value = '';
            var modalBody = form.querySelector('.modal-body');
            if (modalBody && !modalBody.querySelector('.idempotency-storage-alert')) {
                var alertBox = document.createElement('div');
                alertBox.className = 'alert alert-warning py-2 px-3 small mb-3 idempotency-storage-alert';
                alertBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Perhatian:</strong> Storage browser tidak tersedia atau diblokir. Status penyimpanan sebelumnya belum dapat dipastikan. Nilai mutakhir telah dimuat dari server. Pastikan nilai sebelum menyimpan koreksi.';
                modalBody.prepend(alertBox);
            }

            form.addEventListener('submit', function(e) {
                if (!inputKey.value) {
                    var proceed = confirm('Status penyimpanan sebelumnya belum dapat dipastikan karena ketiadaan storage. Lanjutkan tindakan koreksi baru?');
                    if (!proceed) {
                        e.preventDefault();
                        return false;
                    }
                    inputKey.value = generateUUID();
                }
                var submitBtn = form.querySelector('.submit-koreksi-btn');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Menyimpan...';
                }
            });
            return;
        }

        // Cari pending UUID:
        // Prioritas 1: Dari sessionStorage tab aktif (persisten saat reload tab yang sama)
        var activeUuid = sessionStorage.getItem(sessionKey);
        var chosenUuid = null;

        if (activeUuid) {
            var existingEntry = getEntry(activeUuid);
            if (existingEntry && existingEntry.status === 'pending') {
                chosenUuid = activeUuid;
            }
        }

        // Prioritas 2: Jika tidak di sessionStorage, cari di localStorage key independen (app:idempotency:*)
        if (!chosenUuid) {
            for (var i = 0; i < localStorage.length; i++) {
                var key = localStorage.key(i);
                if (key && key.indexOf('app:idempotency:') === 0) {
                    try {
                        var item = JSON.parse(localStorage.getItem(key));
                        if (item &&
                            item.domain === domain &&
                            String(item.target_id) === String(targetId) &&
                            item.tab_id === tabId &&
                            item.status === 'pending') {
                            chosenUuid = item.uuid;
                            sessionStorage.setItem(sessionKey, chosenUuid);
                            break;
                        }
                    } catch (e) {}
                }
            }
        }

        // Jika tidak ada pending UUID (atau tindakan sebelumnya sudah selesai), buat UUID baru untuk tindakan baru
        if (!chosenUuid) {
            chosenUuid = generateUUID();
            var newEntry = {
                uuid: chosenUuid,
                actor_id: currentActorId,
                actor_role: currentActorRole,
                domain: domain,
                target_id: targetId,
                tab_id: tabId,
                status: 'pending',
                created_at: Date.now(),
                updated_at: Date.now()
            };
            setEntry(chosenUuid, newEntry);
            sessionStorage.setItem(sessionKey, chosenUuid);
        }

        inputKey.value = chosenUuid;

        form.addEventListener('submit', function() {
            var submitBtn = form.querySelector('.submit-koreksi-btn');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Menyimpan...';
            }
        });
    });
});
</script>
@endpush
@endsection
