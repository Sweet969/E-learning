@extends('layouts.app')

@section('title', 'Penilaian Tugas — ' . $tugas->judul)

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Tugas Siswa', 'url' => route('guru.tugas.index')],
    ['label' => 'Penilaian Tugas', 'url' => '']
]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Penilaian & Koreksi Tugas</h4>
        <div class="text-muted small">
            <strong>{{ $tugas->judul }}</strong> &bull; Kelas {{ $tugas->pengajaran->kelas->nama_lengkap }} ({{ $tugas->pengajaran->mataPelajaran->nama }})
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        @if ($tugas->is_nilai_published)
            <span class="badge bg-success py-2 px-3 fs-6 d-inline-flex align-items-center gap-1">
                <i class="bi bi-eye"></i> Nilai Sudah Dipublikasikan
            </span>
            <form action="{{ route('guru.tugas.unpublish', $tugas) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin membatalkan publikasi nilai? Siswa tidak akan dapat melihat nilai lagi.')">
                    <i class="bi bi-eye-slash me-1"></i> Batalkan Publikasi
                </button>
            </form>
        @else
            @if ($canPublish)
                <form action="{{ route('guru.tugas.publish', $tugas) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-send-check me-1"></i> Publikasikan Nilai ke Siswa
                    </button>
                </form>
            @else
                <button type="button" class="btn btn-secondary" disabled title="Semua siswa yang mengumpulkan harus dinilai terlebih dahulu">
                    <i class="bi bi-lock me-1"></i> Publikasikan Nilai
                </button>
                <div class="text-muted small" style="font-size: 11px;">*Nilai dapat dipublikasikan setelah semua kiriman dinilai.</div>
            @endif
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border p-3 bg-white h-100">
            <div class="text-muted small text-uppercase fw-semibold">Tipe Pengumpulan</div>
            <div class="mt-1"><x-badge-tipe-tugas :tipe="$tugas->tipe_pengumpulan" /></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border p-3 bg-white h-100">
            <div class="text-muted small text-uppercase fw-semibold">Batas Waktu</div>
            <div class="mt-1 fw-bold text-dark">{{ $tugas->batas_pengumpulan->format('d M Y, H:i') }} WIB</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border p-3 bg-white h-100">
            <div class="text-muted small text-uppercase fw-semibold">Jumlah Siswa Kelas</div>
            <div class="mt-1 fs-5 fw-bold text-dark">{{ $siswaList->count() }} Siswa</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border p-3 bg-white h-100">
            <div class="text-muted small text-uppercase fw-semibold">Total Mengumpulkan</div>
            <div class="mt-1 fs-5 fw-bold text-primary">{{ $pengumpulanList->count() }} Siswa</div>
        </div>
    </div>
</div>

<x-card title="Daftar Siswa & Nilai">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 40px;">No</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Status Pengumpulan</th>
                    <th>Waktu Kirim</th>
                    <th>Jawaban Siswa</th>
                    <th style="width: 120px;" class="text-center">Nilai</th>
                    <th>Catatan Guru</th>
                    <th style="width: 100px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($siswaList as $s)
                    @php
                        $p = $pengumpulanList->get($s->id);
                        $isTerlambat = $p && $p->submitted_at && $p->submitted_at->greaterThan($tugas->batas_pengumpulan);
                    @endphp
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td><code>{{ $s->nip_nis }}</code></td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $s->name }}</div>
                        </td>
                        <td>
                            @if ($p && $p->sudahDikumpulkan())
                                <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-check-circle"></i> Sudah Mengumpulkan
                                </span>
                                @if ($isTerlambat)
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle d-block mt-1 text-center" style="font-size: 10px;">Terlambat</span>
                                @endif
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                    Belum Mengumpulkan
                                </span>
                            @endif
                        </td>
                        <td>
                            @if ($p && $p->submitted_at)
                                <div class="small">{{ $p->submitted_at->format('d M Y') }}</div>
                                <div class="text-muted" style="font-size: 11px;">{{ $p->submitted_at->format('H:i') }} WIB</div>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if ($p && $p->sudahDikumpulkan())
                                @if ($tugas->tipe_pengumpulan === 'file' && $p->file_jawaban)
                                    <a href="{{ route('guru.tugas.download-jawaban', [$tugas, $p]) }}" class="btn btn-sm btn-outline-primary py-0 px-2 d-inline-flex align-items-center gap-1" style="font-size: 12px;">
                                        <i class="bi bi-download"></i> Unduh Berkas
                                    </a>
                                @elseif ($tugas->tipe_pengumpulan === 'teks' && $p->teks_jawaban)
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 12px;" data-bs-toggle="modal" data-bs-target="#modalTeks{{ $p->id }}">
                                        <i class="bi bi-file-text me-1"></i> Baca Jawaban
                                    </button>

                                    <!-- Modal Teks -->
                                    <div class="modal fade" id="modalTeks{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Jawaban: {{ $s->name }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="p-3 bg-light rounded" style="white-space: pre-line;">{{ $p->teks_jawaban }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @elseif ($tugas->tipe_pengumpulan === 'link_youtube' && $p->link_youtube)
                                    <a href="{{ $p->link_youtube }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger py-0 px-2 d-inline-flex align-items-center gap-1" style="font-size: 12px;">
                                        <i class="bi bi-youtube"></i> Tonton Video
                                    </a>
                                @endif
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($p && $p->nilai !== null)
                                @php
                                    $numBadge = (float) $p->nilai;
                                    $displayBadge = (floor($numBadge) == $numBadge) ? (int)$numBadge : number_format(round($numBadge, 2), 2, '.', '');
                                @endphp
                                <span class="badge bg-primary fs-6">{{ $displayBadge }}</span>
                            @elseif ($p && $p->sudahDikumpulkan())
                                <span class="badge bg-warning text-dark">Belum Dinilai</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <div class="small text-muted text-truncate" style="max-width: 180px;">
                                {{ $p?->catatan_guru ?: '-' }}
                            </div>
                        </td>
                        <td class="text-center">
                            @if ($p && $p->sudahDikumpulkan())
                                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalNilai{{ $p->id }}">
                                    <i class="bi bi-pencil-square me-1"></i> Nilai
                                </button>
                                @if ($p->riwayatPenilaian()->exists())
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalRiwayatTugas_{{ $p->id }}" title="Lihat Riwayat Perubahan Nilai">
                                        <i class="bi bi-clock-history"></i>
                                    </button>
                                @endif

                                <!-- Modal Nilai -->
                                <div class="modal fade" id="modalNilai{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form action="{{ route('guru.tugas.nilai', [$tugas, $p]) }}" method="POST" class="guru-tugas-grading-form" data-domain="tugas" data-target-id="{{ $p->id }}">
                                                @csrf
                                                <input type="hidden" name="idempotency_key" class="idempotency-key-input" value="">
                                                <input type="hidden" name="expected_revisi_ke" value="{{ (int) ($p->riwayatPenilaian()->max('revisi_ke') ?? 0) }}">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Penilaian: {{ $s->name }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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
                                                        <label for="nilai_{{ $p->id }}" class="form-label fw-semibold">Nilai (0 - 100) <span class="text-danger">*</span></label>
                                                        <input type="text" inputmode="decimal" name="nilai" id="nilai_{{ $p->id }}" class="form-control fw-bold nilai-input" value="{{ $fmtVal }}" placeholder="0 - 100" autocomplete="off" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="catatan_{{ $p->id }}" class="form-label fw-semibold">Catatan / Umpan Balik Guru</label>
                                                        <textarea name="catatan_guru" id="catatan_{{ $p->id }}" rows="3" class="form-control" placeholder="Tuliskan evaluasi atau koreksi untuk siswa...">{{ old('catatan_guru', $p->catatan_guru) }}</textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-primary">Simpan Nilai</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                @if ($p->riwayatPenilaian()->exists())
                                    <div class="modal fade" id="modalRiwayatTugas_{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header bg-light">
                                                    <h5 class="modal-title fs-6 fw-bold">Riwayat Penilaian: {{ $s->name }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-3">
                                                    <x-riwayat-penilaian-table :riwayat="$p->riwayatPenilaian" :targetTitle="'Tugas: ' . $tugas->judul . ' — Siswa: ' . $s->name" />
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-card>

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

    // 7. Inisialisasi Form Penilaian Guru Tugas
    var currentActorId = {{ auth()->id() ?? 'null' }};
    var currentActorRole = '{{ auth()->user()?->role ?? "guest" }}';

    document.querySelectorAll('.guru-tugas-grading-form').forEach(function(form) {
        var domain = form.dataset.domain || 'tugas';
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
                alertBox.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> <strong>Perhatian:</strong> Storage browser tidak tersedia atau diblokir. Status penyimpanan sebelumnya belum dapat dipastikan. Nilai mutakhir telah dimuat dari server. Pastikan nilai sebelum menyimpan.';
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
