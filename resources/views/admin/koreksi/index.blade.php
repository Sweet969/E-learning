@extends('layouts.app')

@section('title', 'Koreksi Nilai Administratif — Admin')

@section('page-header')
<x-page-header
    title="Koreksi Nilai Administratif"
    subtitle="Kelola penyesuaian nilai tugas dan kuis esai dengan riwayat audit perubahan yang tercatat."
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Koreksi Nilai', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'tugas' ? 'active fw-semibold' : '' }}" href="{{ route('admin.koreksi.index', array_merge(request()->query(), ['tab' => 'tugas'])) }}">
            <i class="bi bi-journal-text me-1"></i> Penilaian Tugas
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'kuis' ? 'active fw-semibold' : '' }}" href="{{ route('admin.koreksi.index', array_merge(request()->query(), ['tab' => 'kuis'])) }}">
            <i class="bi bi-patch-question me-1"></i> Penilaian Kuis Esai
        </a>
    </li>
</ul>

<x-toolbar :action="route('admin.koreksi.index')">
    <input type="hidden" name="tab" value="{{ $tab }}">

    <div class="col-md-3">
        <label for="filter_ta" class="form-label small text-secondary mb-1">Tahun Ajaran</label>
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
        <label for="filter_kelas" class="form-label small text-secondary mb-1">Kelas</label>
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
        <label for="filter_mapel" class="form-label small text-secondary mb-1">Mata Pelajaran</label>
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
        <label for="filter_q" class="form-label small text-secondary mb-1">Cari Siswa</label>
        <div class="input-group input-group-sm">
            <input type="text" name="q" id="filter_q" class="form-control" placeholder="Nama atau NIS..." value="{{ $search }}">
            <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
        </div>
    </div>

    <div class="col-md-1">
        <a href="{{ route('admin.koreksi.index', ['tab' => $tab]) }}" class="btn btn-sm btn-outline-secondary w-100" title="Reset Filter">
            <i class="bi bi-x-lg"></i>
        </a>
    </div>
</x-toolbar>

<div class="card">
    @if ($tab === 'tugas')
        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>Tugas &amp; Pembelajaran</th>
                        <th class="text-center">Nilai Terkini</th>
                        <th>Status &amp; Penilai Terakhir</th>
                        <th class="text-end" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tugasList as $item)
                        <tr>
                            <td>
                                <div class="fw-semibold text-body">{{ $item->siswa->name }}</div>
                                <small class="text-secondary">NIS: {{ $item->siswa->nip_nis ?? ($item->siswa->nisn ?? '-') }}</small>
                            </td>
                            <td>
                                <div class="fw-semibold text-primary">{{ $item->tugas?->judul ?? 'Tugas Tidak Ditemukan' }}</div>
                                <div class="text-secondary small">
                                    {{ $item->tugas?->pengajaran?->mataPelajaran?->nama ?? '-' }} &bull;
                                    Kelas {{ $item->tugas?->pengajaran?->kelas?->nama_lengkap ?? ($item->tugas?->pengajaran?->kelas?->nama ?? '-') }} &bull;
                                    TA {{ $item->tugas?->pengajaran?->tahunAjaran?->nama ?? '-' }}
                                </div>
                            </td>
                            <td class="text-center">
                                @if ($item->nilai !== null)
                                    <span class="badge bg-success-lt text-success fw-semibold px-3 py-1">{{ number_format((float)$item->nilai, 2) }}</span>
                                @else
                                    <x-status-badge status="belum_dinilai" />
                                @endif
                            </td>
                            <td>
                                @if ($item->latestRiwayat)
                                    <div class="fw-medium text-body">{{ $item->latestRiwayat->actor_name_snapshot }}</div>
                                    <div class="text-secondary small">
                                        Revisi #{{ $item->latestRiwayat->revisi_ke }} &bull; {{ $item->latestRiwayat->waktu_efektif ? $item->latestRiwayat->waktu_efektif->diffForHumans() : '-' }}
                                    </div>
                                @else
                                    <span class="text-secondary fst-italic small">Belum ada riwayat revisi</span>
                                @endif
                            </td>
                            <td>
                                <x-action-buttons>
                                    <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalKoreksiTugas{{ $item->id }}" title="Koreksi Nilai">
                                        <i class="bi bi-pencil-square me-1"></i> Koreksi
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalRiwayattugas_{{ $item->id }}" title="Lihat Riwayat">
                                        <i class="bi bi-clock-history"></i>
                                    </button>
                                </x-action-buttons>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="bi-inbox" title="Tidak ada data pengumpulan tugas yang sesuai dengan filter." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tugasList->hasPages())
            <div class="card-footer">
                <x-pagination :paginator="$tugasList" />
            </div>
        @endif

        @foreach ($tugasList as $item)
            @include('admin.koreksi._modal-tugas', ['item' => $item])
            @include('admin.koreksi._modal-riwayat', ['item' => $item, 'domain' => 'tugas'])
        @endforeach
    @else
        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover">
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>Kuis &amp; Butir Soal Esai</th>
                        <th class="text-center">Poin / Bobot</th>
                        <th>Status &amp; Penilai Terakhir</th>
                        <th class="text-end" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($kuisList as $item)
                        <tr>
                            <td>
                                <div class="fw-semibold text-body">{{ $item->siswa->name }}</div>
                                <small class="text-secondary">NIS: {{ $item->siswa->nip_nis ?? ($item->siswa->nisn ?? '-') }}</small>
                            </td>
                            <td>
                                <div class="fw-semibold text-primary">{{ $item->kuis?->judul ?? 'Kuis Tidak Ditemukan' }}</div>
                                <div class="text-secondary small text-truncate" style="max-width: 350px;">
                                    <em>{{ $item->soal->pertanyaan }}</em>
                                </div>
                                <div class="text-secondary small">
                                    {{ $item->kuis?->pengajaran?->mataPelajaran?->nama ?? '-' }} &bull;
                                    Kelas {{ $item->kuis?->pengajaran?->kelas?->nama_lengkap ?? ($item->kuis?->pengajaran?->kelas?->nama ?? '-') }}
                                </div>
                            </td>
                            <td class="text-center">
                                @if ($item->poin_diperoleh !== null)
                                    <span class="badge bg-success-lt text-success fw-semibold px-3 py-1">
                                        {{ number_format((float)$item->poin_diperoleh, 2) }} / {{ $item->soal->poin }}
                                    </span>
                                @else
                                    <x-status-badge status="belum_dinilai" />
                                @endif
                            </td>
                            <td>
                                @if ($item->latestRiwayat)
                                    <div class="fw-medium text-body">{{ $item->latestRiwayat->actor_name_snapshot }}</div>
                                    <div class="text-secondary small">
                                        Revisi #{{ $item->latestRiwayat->revisi_ke }} &bull; {{ $item->latestRiwayat->waktu_efektif ? $item->latestRiwayat->waktu_efektif->diffForHumans() : '-' }}
                                    </div>
                                @else
                                    <span class="text-secondary fst-italic small">Belum ada riwayat revisi</span>
                                @endif
                            </td>
                            <td>
                                <x-action-buttons>
                                    <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalKoreksiKuis{{ $item->id }}" title="Koreksi Poin">
                                        <i class="bi bi-pencil-square me-1"></i> Koreksi
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalRiwayatkuis_isian_{{ $item->id }}" title="Lihat Riwayat">
                                        <i class="bi bi-clock-history"></i>
                                    </button>
                                </x-action-buttons>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="bi-inbox" title="Tidak ada data butir jawaban kuis esai yang sesuai dengan filter." />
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

        @foreach ($kuisList as $item)
            @include('admin.koreksi._modal-kuis', ['item' => $item])
            @include('admin.koreksi._modal-riwayat', ['item' => $item, 'domain' => 'kuis_isian'])
        @endforeach
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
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

    function getTabId() {
        if (!hasSessionStorage) return 'tab_ephemeral_' + Date.now();
        var tabId = sessionStorage.getItem('app:tab_id');
        if (!tabId) {
            tabId = 'tab_' + Math.random().toString(36).substring(2, 11) + '_' + Date.now();
            sessionStorage.setItem('app:tab_id', tabId);
        }
        return tabId;
    }

    function generateUUID() {
        if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
            return crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            var r = Math.random() * 16 | 0, v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }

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

    document.querySelectorAll('.nilai-input').forEach(function(input) {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9.,]/g, '');
        });
    });

    var currentActorId = {{ auth()->id() ?? 'null' }};
    var currentActorRole = '{{ auth()->user()?->role ?? "admin" }}';

    document.querySelectorAll('.admin-koreksi-form').forEach(function(form) {
        var domain = form.dataset.domain;
        var targetId = form.dataset.targetId;
        var inputKey = form.querySelector('.idempotency-key-input');
        if (!inputKey || !targetId) return;

        var tabId = getTabId();
        var sessionKey = 'idempotency:active:' + domain + ':' + targetId;

        if (!hasLocalStorage || !hasSessionStorage) {
            inputKey.value = '';
            var modalBody = form.querySelector('.modal-body');
            if (modalBody && !modalBody.querySelector('.idempotency-storage-alert')) {
                var alertBox = document.createElement('div');
                alertBox.className = 'alert alert-warning py-2 px-3 small mb-3 idempotency-storage-alert';
                alertBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Perhatian:</strong> Storage browser tidak tersedia atau diblokir. Status penyimpanan sebelumnya belum dapat dipastikan. Nilai mutakhir telah dimuat dari server.';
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

        var activeUuid = sessionStorage.getItem(sessionKey);
        var chosenUuid = null;

        if (activeUuid) {
            var existingEntry = getEntry(activeUuid);
            if (existingEntry && existingEntry.status === 'pending') {
                chosenUuid = activeUuid;
            }
        }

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
