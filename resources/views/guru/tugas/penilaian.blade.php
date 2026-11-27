@extends('layouts.app')

@section('title', 'Penilaian Tugas — ' . $tugas->judul)

@section('page-header')
<x-page-header
    title="Penilaian & Koreksi Tugas"
    subtitle="{{ $tugas->judul }} • Kelas {{ $tugas->pengajaran->kelas->nama_lengkap }} ({{ $tugas->pengajaran->mataPelajaran->nama }})"
    :breadcrumbs="[
        ['label' => 'Tugas Siswa', 'url' => route('guru.tugas.index')],
        ['label' => 'Penilaian Tugas', 'url' => ''],
    ]"
>
    <x-slot:actions>
        @if ($tugas->is_nilai_published)
            <span class="badge bg-success-lt text-success py-2 px-3">
                <i class="bi bi-eye me-1"></i> Nilai Sudah Dipublikasikan
            </span>
            <form action="{{ route('guru.tugas.unpublish', $tugas) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin membatalkan publikasi nilai? Siswa tidak akan dapat melihat nilai lagi.')">
                    <i class="bi bi-eye-slash me-1"></i> Batalkan Publikasi
                </button>
            </form>
        @else
            @if ($canPublish)
                <form action="{{ route('guru.tugas.publish', $tugas) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="bi bi-send-check me-1"></i> Publikasikan Nilai ke Siswa
                    </button>
                </form>
            @else
                <button type="button" class="btn btn-secondary btn-sm" disabled title="Semua siswa yang mengumpulkan harus dinilai terlebih dahulu">
                    <i class="bi bi-lock me-1"></i> Publikasikan Nilai
                </button>
            @endif
        @endif
        <a href="{{ route('guru.tugas.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<div class="mhy-summary-strip px-3 py-2 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div><span class="text-secondary me-1">Tipe:</span><x-badge-tipe-tugas :tipe="$tugas->tipe_pengumpulan" /></div>
            <div><span class="text-secondary">Batas Waktu:</span> <strong class="text-body">{{ $tugas->batas_pengumpulan->locale('id')->translatedFormat('d M Y, H:i') }} WIB</strong></div>
            <div><span class="text-secondary">Siswa Kelas:</span> <strong class="text-body">{{ $siswaList->count() }}</strong></div>
            <div><span class="text-secondary">Mengumpulkan:</span> <strong class="text-primary">{{ $pengumpulanList->count() }}</strong></div>
        </div>
        @if (!$tugas->is_nilai_published && !$canPublish)
            <span class="text-secondary">*Publikasi aktif setelah seluruh kiriman dinilai.</span>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header py-2">
        <h3 class="card-title mb-0">Daftar Siswa &amp; Nilai</h3>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead>
                <tr>
                    <th style="width: 45px;">No</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Status Pengumpulan</th>
                    <th>Waktu Kirim</th>
                    <th>Jawaban Siswa</th>
                    <th class="text-center" style="width: 110px;">Nilai</th>
                    <th>Catatan Guru</th>
                    <th class="text-end" style="width: 130px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($siswaList as $s)
                    @php
                        $p = $pengumpulanList->get($s->id);
                        $isTerlambat = $p && $p->submitted_at && $p->submitted_at->greaterThan($tugas->batas_pengumpulan);
                    @endphp
                    <tr>
                        <td class="text-secondary">{{ $loop->iteration }}</td>
                        <td><span class="badge bg-light text-dark border font-monospace">{{ $s->nip_nis }}</span></td>
                        <td class="fw-semibold text-body">{{ $s->name }}</td>
                        <td>
                            @if ($p && $p->sudahDikumpulkan())
                                <x-status-badge status="terkumpul" />
                                @if ($isTerlambat)
                                    <span class="badge bg-danger-lt text-danger ms-1">Terlambat</span>
                                @endif
                            @else
                                <x-status-badge status="belum_kumpul" />
                            @endif
                        </td>
                        <td class="text-nowrap">
                            @if ($p && $p->submitted_at)
                                <div class="small">{{ $p->submitted_at->locale('id')->translatedFormat('d M Y') }}</div>
                                <div class="text-secondary small">{{ $p->submitted_at->format('H:i') }} WIB</div>
                            @else
                                <span class="text-secondary">-</span>
                            @endif
                        </td>
                        <td>
                            @if ($p && $p->sudahDikumpulkan())
                                @if ($tugas->tipe_pengumpulan === 'file' && $p->file_jawaban)
                                    <a href="{{ route('guru.tugas.download-jawaban', [$tugas, $p]) }}" class="btn btn-sm btn-outline-primary" title="{{ $p->file_jawaban_name }}">
                                        <i class="bi bi-download me-1"></i>
                                        <span class="text-truncate d-inline-block align-bottom" style="max-width: 140px;">{{ $p->file_jawaban_name ?: 'Unduh Berkas' }}</span>
                                    </a>
                                @elseif ($tugas->tipe_pengumpulan === 'teks' && $p->teks_jawaban)
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalTeks{{ $p->id }}">
                                        <i class="bi bi-file-text me-1"></i> Baca Jawaban
                                    </button>
                                @elseif ($tugas->tipe_pengumpulan === 'link_youtube' && $p->link_youtube)
                                    <a href="{{ $p->link_youtube }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-youtube me-1"></i> Tonton Video
                                    </a>
                                @endif
                            @else
                                <span class="text-secondary">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($p && $p->nilai !== null)
                                @php
                                    $numBadge = (float) $p->nilai;
                                    $displayBadge = (floor($numBadge) == $numBadge) ? (int)$numBadge : number_format(round($numBadge, 2), 2, '.', '');
                                @endphp
                                <span class="badge bg-primary text-white fw-semibold px-2">{{ $displayBadge }}</span>
                            @elseif ($p && $p->sudahDikumpulkan())
                                <span class="badge bg-warning-lt text-warning">Belum Dinilai</span>
                            @else
                                <span class="text-secondary">-</span>
                            @endif
                        </td>
                        <td>
                            <div class="small text-secondary text-truncate" style="max-width: 180px;">
                                {{ $p?->catatan_guru ?: '-' }}
                            </div>
                        </td>
                        <td>
                            <x-action-buttons>
                                @if ($p && $p->sudahDikumpulkan())
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalNilai{{ $p->id }}">
                                        <i class="bi bi-pencil-square me-1"></i> Nilai
                                    </button>
                                    @if ($p->riwayatPenilaian->isNotEmpty())
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalRiwayatTugas_{{ $p->id }}" title="Lihat Riwayat Perubahan Nilai">
                                            <i class="bi bi-clock-history"></i>
                                        </button>
                                    @endif
                                @else
                                    <span class="text-secondary small">-</span>
                                @endif
                            </x-action-buttons>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @foreach ($siswaList as $s)
        @php
            $p = $pengumpulanList->get($s->id);
        @endphp
        @if ($p)
            @if ($tugas->tipe_pengumpulan === 'teks' && $p->teks_jawaban)
                <div class="modal fade" id="modalTeks{{ $p->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title fw-bold">Jawaban: {{ $s->name }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <div class="p-3 bg-light rounded border" style="white-space: pre-line;">{{ $p->teks_jawaban }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($p->sudahDikumpulkan())
                <div class="modal fade" id="modalNilai{{ $p->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form action="{{ route('guru.tugas.nilai', [$tugas, $p]) }}" method="POST" class="guru-tugas-grading-form" data-domain="tugas" data-target-id="{{ $p->id }}">
                                @csrf
                                <input type="hidden" name="idempotency_key" class="idempotency-key-input" value="">
                                <input type="hidden" name="expected_revisi_ke" value="{{ (int) ($p->riwayatPenilaian->max('revisi_ke') ?? 0) }}">
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Penilaian: {{ $s->name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    @php
                                        $rawVal = old('nilai', $p->nilai);
                                        $fmtVal = $rawVal;
                                        if ($rawVal !== null && $rawVal !== '' && is_numeric(str_replace(',', '.', (string)$rawVal))) {
                                            $num = (float) str_replace(',', '.', (string)$rawVal);
                                            $fmtVal = (floor($num) == $num) ? (int)$num : number_format(round($num, 2), 2, '.', '');
                                        }
                                    @endphp
                                    <div class="mb-3">
                                        <label for="nilai_{{ $p->id }}" class="form-label required">Nilai (0 - 100)</label>
                                        <input type="text" inputmode="decimal" name="nilai" id="nilai_{{ $p->id }}" class="form-control fw-bold nilai-input" value="{{ $fmtVal }}" placeholder="0 - 100" autocomplete="off" required>
                                    </div>
                                    <div>
                                        <label for="catatan_{{ $p->id }}" class="form-label">Catatan / Umpan Balik Guru</label>
                                        <textarea name="catatan_guru" id="catatan_{{ $p->id }}" rows="3" class="form-control" placeholder="Tuliskan evaluasi atau koreksi untuk siswa...">{{ old('catatan_guru', $p->catatan_guru) }}</textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan Nilai</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                @if ($p->riwayatPenilaian->isNotEmpty())
                    <div class="modal fade" id="modalRiwayatTugas_{{ $p->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Riwayat Penilaian: {{ $s->name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body p-3">
                                    <x-riwayat-penilaian-table :riwayat="$p->riwayatPenilaian" :targetTitle="'Tugas: ' . $tugas->judul . ' — Siswa: ' . $s->name" />
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endif
        @endif
    @endforeach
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
    var currentActorRole = '{{ auth()->user()?->role ?? "guest" }}';

    document.querySelectorAll('.guru-tugas-grading-form').forEach(function(form) {
        var domain = form.dataset.domain || 'tugas';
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
                    var proceed = confirm('Status penyimpanan sebelumnya belum dapat dipastikan karena ketiadaan storage. Lanjutkan tindakan baru?');
                    if (!proceed) {
                        e.preventDefault();
                        return false;
                    }
                    inputKey.value = generateUUID();
                }
                var submitBtn = form.querySelector('button[type="submit"]');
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
            var submitBtn = form.querySelector('button[type="submit"]');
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
