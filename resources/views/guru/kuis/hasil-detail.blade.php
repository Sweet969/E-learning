@extends('layouts.app')

@section('title', 'Detail Lembar Jawaban Siswa — ' . $hasilKuis->siswa->name)

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Kuis Online', 'url' => route('guru.kuis.index')],
    ['label' => 'Rekap Hasil', 'url' => route('guru.kuis.hasil', $kuis)],
    ['label' => 'Lembar Jawaban', 'url' => '']
]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Lembar Jawaban Siswa</h4>
        <div class="text-muted small">
            <strong>{{ $hasilKuis->siswa->name }}</strong> (NIS: {{ $hasilKuis->siswa->nip_nis }}) &bull; Percobaan ke-{{ $hasilKuis->percobaan_ke }}
        </div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="text-end">
            <div class="text-muted small">Nilai Akhir:</div>
            <div class="fs-4 fw-bold {{ $hasilKuis->nilai !== null ? 'text-primary' : 'text-warning' }}">
                {{ $hasilKuis->nilai !== null ? $hasilKuis->nilai : 'Menunggu Koreksi' }}
            </div>
        </div>
        <a href="{{ route('guru.kuis.hasil', $kuis) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Rekap
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-12">
        @foreach ($kuis->soal as $index => $soal)
            @php
                $jawaban = $hasilKuis->jawaban->firstWhere('soal_id', $soal->id);
            @endphp
            <div class="card mb-3 border shadow-sm">
                <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-dark">Nomor {{ $index + 1 }}</span>
                        @if ($soal->isPilihanGanda())
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Pilihan Ganda</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Isian / Esai</span>
                        @endif
                        <span class="badge bg-light text-muted border">Maks: {{ $soal->poin }} Poin</span>
                    </div>

                    <div>
                        @if ($soal->isPilihanGanda())
                            @if ($jawaban && $jawaban->is_benar)
                                <span class="badge bg-success d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-check-circle-fill"></i> Benar (+{{ $jawaban->poin_diperoleh }} Poin)
                                </span>
                            @else
                                <span class="badge bg-danger d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-x-circle-fill"></i> Salah (0 Poin)
                                </span>
                            @endif
                        @else
                            @if ($jawaban && $jawaban->poin_diperoleh !== null)
                                @php
                                    $numPoin = (float) $jawaban->poin_diperoleh;
                                    $displayPoin = (floor($numPoin) == $numPoin) ? (int)$numPoin : number_format(round($numPoin, 2), 2, '.', '');
                                @endphp
                                <span class="badge bg-success d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-check2"></i> Dinilai: {{ $displayPoin }} / {{ $soal->poin }} Poin
                                </span>
                            @else
                                <span class="badge bg-warning text-dark d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-clock"></i> Belum Dikoreksi
                                </span>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="card-body">
                    <p class="fw-semibold text-dark mb-3" style="white-space: pre-line;">{{ $soal->pertanyaan }}</p>

                    @if ($soal->isPilihanGanda())
                        <div class="list-group list-group-flush border rounded mb-2">
                            @foreach ($soal->pilihanJawaban as $pilihan)
                                @php
                                    $dipilih = $jawaban && $jawaban->pilihan_id === $pilihan->id;
                                    $kunci = $pilihan->is_benar;
                                @endphp
                                <div class="list-group-item d-flex justify-content-between align-items-center py-2
                                    {{ $dipilih && $kunci ? 'bg-success-subtle text-success fw-bold' : '' }}
                                    {{ $dipilih && !$kunci ? 'bg-danger-subtle text-danger fw-semibold' : '' }}
                                    {{ !$dipilih && $kunci ? 'border-success' : '' }}">
                                    <div>
                                        <i class="bi {{ $dipilih ? 'bi-record-circle-fill' : 'bi-circle' }} me-2"></i>
                                        <span>{{ $pilihan->teks }}</span>
                                    </div>
                                    <div class="d-flex gap-1">
                                        @if ($dipilih)
                                            <span class="badge {{ $kunci ? 'bg-success' : 'bg-danger' }}">Jawaban Siswa</span>
                                        @endif
                                        @if ($kunci)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Kunci Jawaban</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <!-- Jawaban Isian Siswa -->
                        <div class="p-3 bg-light rounded border mb-3">
                            <div class="small fw-bold text-muted mb-1">Jawaban Teks Siswa:</div>
                            <div class="text-dark" style="white-space: pre-line;">
                                {{ $jawaban?->teks_jawaban ?: '(Siswa tidak mengisi jawaban)' }}
                            </div>
                        </div>

                        <!-- Form Input Poin Guru untuk Isian -->
                        @if ($jawaban)
                            <form action="{{ route('guru.kuis.nilai.isian', [$kuis, $jawaban]) }}" method="POST" class="row g-2 align-items-center bg-white p-2 border rounded guru-kuis-grading-form" data-domain="kuis_isian" data-target-id="{{ $jawaban->id }}">
                                @csrf
                                <input type="hidden" name="idempotency_key" class="idempotency-key-input" value="">
                                <input type="hidden" name="expected_revisi_ke" value="{{ (int) ($jawaban->riwayatPenilaian()->max('revisi_ke') ?? 0) }}">
                                <div class="col-auto">
                                    <label class="form-label mb-0 small fw-bold">Beri Poin Nilai (0 - {{ $soal->poin }}):</label>
                                </div>
                                <div class="col-auto" style="width: 130px;">
                                    @php
                                        $currentPoin = old('poin', $jawaban->poin_diperoleh);
                                        $formattedPoin = $currentPoin;
                                        if ($currentPoin !== null && $currentPoin !== '' && is_numeric(str_replace(',', '.', (string)$currentPoin))) {
                                            $num = (float) str_replace(',', '.', (string)$currentPoin);
                                            $formattedPoin = (floor($num) == $num) ? (int)$num : number_format(round($num, 2), 2, '.', '');
                                        }
                                    @endphp
                                    <input type="text" inputmode="decimal" name="poin" class="form-control form-control-sm text-center fw-bold nilai-input" value="{{ $formattedPoin !== null ? $formattedPoin : '0' }}" placeholder="0 - {{ $soal->poin }}" autocomplete="off" required>
                                </div>
                                <div class="col-auto">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="bi bi-check2 me-1"></i> Simpan Poin Soal Ini
                                    </button>
                                </div>
                                @if ($jawaban->riwayatPenilaian()->exists())
                                    <div class="col-auto">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalRiwayatKuis_{{ $jawaban->id }}" title="Lihat Riwayat Perubahan Nilai">
                                            <i class="bi bi-clock-history"></i> Riwayat
                                        </button>
                                    </div>
                                @endif
                            </form>

                            @if ($jawaban->riwayatPenilaian()->exists())
                                <div class="modal fade" id="modalRiwayatKuis_{{ $jawaban->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header bg-light">
                                                <h5 class="modal-title fs-6 fw-bold">Riwayat Penilaian Esai: {{ $hasilKuis->siswa->name }}</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body p-3">
                                                <x-riwayat-penilaian-table :riwayat="$jawaban->riwayatPenilaian" :targetTitle="'Kuis: ' . $kuis->judul . ' — Soal #' . $loop->iteration" />
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endif
                    @endif
                </div>
            </div>
        @endforeach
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

    // 6. Sanitasi input desimal fleksibel (koma dan titik)
    document.querySelectorAll('.nilai-input').forEach(function(input) {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9.,]/g, '');
        });
    });

    // 7. Inisialisasi Form Penilaian Guru Kuis Isian
    var currentActorId = {{ auth()->id() ?? 'null' }};
    var currentActorRole = '{{ auth()->user()?->role ?? "guest" }}';

    document.querySelectorAll('.guru-kuis-grading-form').forEach(function(form) {
        var domain = form.dataset.domain || 'kuis_isian';
        var targetId = form.dataset.targetId;
        var inputKey = form.querySelector('.idempotency-key-input');
        if (!inputKey || !targetId) return;

        var tabId = getTabId();
        var sessionKey = 'idempotency:active:' + domain + ':' + targetId;

        // Koreksi Pertama — Penanganan Storage Tidak Tersedia / Terhapus
        if (!hasLocalStorage || !hasSessionStorage) {
            inputKey.value = '';
            var cardBody = form.closest('.card-body') || form;
            if (cardBody && !cardBody.querySelector('.idempotency-storage-alert')) {
                var alertBox = document.createElement('div');
                alertBox.className = 'alert alert-warning py-2 px-3 small mb-3 idempotency-storage-alert';
                alertBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Perhatian:</strong> Storage browser tidak tersedia atau diblokir. Status penyimpanan sebelumnya belum dapat dipastikan. Nilai mutakhir telah dimuat dari server. Pastikan nilai sebelum menyimpan.';
                cardBody.prepend(alertBox);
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
