@extends('layouts.app')

@section('title', 'Mengerjakan Kuis — ' . $kuis->judul)

@section('content')
<!-- Sticky Timer Header -->
<div class="card sticky-top mb-3 shadow-sm" style="top: 64px; z-index: 1005;">
    <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3 class="card-title mb-0">{{ $kuis->judul }}</h3>
            <div class="small text-secondary">
                {{ $kuis->pengajaran->mataPelajaran->nama }} &bull; Percobaan ke-{{ $hasilKuis->percobaan_ke }} / {{ $kuis->effective_max_attempts }}
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <span id="autosaveStatus" class="badge bg-secondary-lt text-secondary">
                <i class="bi bi-cloud-check me-1"></i> Tersimpan
            </span>
            <div class="text-end">
                <div class="text-uppercase text-secondary fw-semibold" style="font-size: 11px;">Sisa Waktu</div>
                <div id="countdownTimer" class="h3 mb-0 fw-bold text-danger font-monospace">--:--</div>
            </div>
            <button type="button" class="btn btn-success btn-sm" onclick="konfirmasiSubmit()">
                <i class="bi bi-check2-circle me-1"></i> Selesai &amp; Kumpulkan
            </button>
        </div>
    </div>
</div>

<form id="formKuis" action="{{ route('siswa.kuis.submit', [$kuis, $hasilKuis]) }}" method="POST">
    @csrf

    <div class="row justify-content-center">
        <div class="col-lg-10">
            @foreach ($soalList as $index => $soal)
                <div class="card mb-3">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                        <span class="badge bg-primary text-white">Soal No. {{ $index + 1 }}</span>
                        <span class="badge bg-white text-secondary border">Bobot: {{ $soal->poin }} Poin</span>
                    </div>
                    <div class="card-body">
                        @php
                            $saved = isset($savedJawaban) ? $savedJawaban->get($soal->id) : null;
                        @endphp
                        <div class="fw-medium text-body mb-3" style="line-height: 1.65; white-space: pre-line;">{{ $soal->pertanyaan }}</div>

                        @if ($soal->isPilihanGanda())
                            <div class="d-flex flex-column gap-2">
                                @php
                                    $hurufList = ['A', 'B', 'C', 'D', 'E'];
                                @endphp
                                @foreach ($soal->pilihanJawaban as $idx => $pilihan)
                                    <label class="p-3 border rounded d-flex align-items-center gap-3 bg-white cursor-pointer" for="pilihan_{{ $soal->id }}_{{ $pilihan->id }}">
                                        <input
                                            class="form-check-input mt-0 kuis-autosave-radio"
                                            type="radio"
                                            name="jawaban[{{ $soal->id }}]"
                                            id="pilihan_{{ $soal->id }}_{{ $pilihan->id }}"
                                            value="{{ $pilihan->id }}"
                                            data-soal-id="{{ $soal->id }}"
                                            {{ ($saved && (int) $saved->pilihan_id === (int) $pilihan->id) ? 'checked' : '' }}
                                        >
                                        <div>
                                            <span class="fw-bold me-1">{{ $hurufList[$idx] ?? '-' }}.</span>
                                            <span class="text-body">{{ $pilihan->teks }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <div>
                                <label for="isian_{{ $soal->id }}" class="form-label text-secondary small">Jawaban Teks / Esai Anda:</label>
                                <textarea
                                    name="jawaban[{{ $soal->id }}]"
                                    id="isian_{{ $soal->id }}"
                                    rows="5"
                                    class="form-control kuis-autosave-text"
                                    data-soal-id="{{ $soal->id }}"
                                    placeholder="Ketikkan jawaban Anda di sini..."
                                >{{ $saved?->teks_jawaban ?? '' }}</textarea>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach

            <div class="card mb-4">
                <div class="card-body text-center py-4">
                    <h4 class="mb-1">Sudah selesai menjawab seluruh soal?</h4>
                    <p class="text-secondary small mb-3">Pastikan seluruh butir soal sudah diperiksa sebelum mengirimkan jawaban.</p>
                    <button type="button" class="btn btn-success" onclick="konfirmasiSubmit()">
                        <i class="bi bi-send-check me-1"></i> Kumpulkan &amp; Selesaikan Kuis
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
let totalSeconds = {{ max(0, $sisaDetik) }};
const timerDisplay = document.getElementById('countdownTimer');
const formKuis = document.getElementById('formKuis');
const autosaveStatus = document.getElementById('autosaveStatus');
const autosaveUrl = @json(route('siswa.kuis.autosave', [$kuis, $hasilKuis]));
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const localDraftKey = @json('kuis-draft-' . auth()->id() . '-' . $hasilKuis->id);
const leavePolicy = @json($kuis->isUjianResmi() ? $exitPolicy : 'resume');
const leaveUrl = @json(route('siswa.kuis.abandon', [$kuis, $hasilKuis]));

let isSubmitting = false;
const dirtySoals = new Set();
const inFlightSoals = new Set();
const debounceTimers = {};
const retryTimers = {};

function setAutosaveBadge(state) {
    if (!autosaveStatus) return;
    if (state === 'saving') {
        autosaveStatus.className = 'badge bg-info-lt text-info';
        autosaveStatus.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i> Menyimpan...';
    } else if (state === 'saved') {
        autosaveStatus.className = 'badge bg-success-lt text-success';
        autosaveStatus.innerHTML = '<i class="bi bi-cloud-check me-1"></i> Tersimpan';
    } else if (state === 'error') {
        autosaveStatus.className = 'badge bg-warning text-dark';
        autosaveStatus.innerHTML = '<i class="bi bi-exclamation-triangle me-1"></i> Gagal menyimpan, mencoba lagi';
    } else if (state === 'offline') {
        autosaveStatus.className = 'badge bg-warning-lt text-warning';
        autosaveStatus.innerHTML = '<i class="bi bi-wifi-off me-1"></i> Offline — tersimpan di perangkat';
    }
}

function buildPayload(soalId) {
    const checkedRadio = formKuis.querySelector('input[type="radio"][data-soal-id="' + soalId + '"]:checked');
    if (checkedRadio) {
        return { soal_id: Number(soalId), pilihan_id: Number(checkedRadio.value) };
    }
    const textArea = formKuis.querySelector('textarea[data-soal-id="' + soalId + '"]');
    if (textArea) {
        return { soal_id: Number(soalId), teks_jawaban: textArea.value };
    }
    return { soal_id: Number(soalId) };
}

function readLocalDraft() {
    try {
        const draft = JSON.parse(localStorage.getItem(localDraftKey) || '{}');
        return draft && typeof draft === 'object' ? draft : {};
    } catch (error) {
        return {};
    }
}

function writeLocalDraft(soalId) {
    try {
        const draft = readLocalDraft();
        draft[String(soalId)] = { ...buildPayload(soalId), updated_at: Date.now() };
        localStorage.setItem(localDraftKey, JSON.stringify(draft));
    } catch (error) {
        // Server autosave remains the source of truth when browser storage is unavailable.
    }
}

function restoreLocalDraft() {
    const draft = readLocalDraft();
    Object.keys(draft).forEach(function (soalId) {
        const answer = draft[soalId];
        if (!answer || typeof answer !== 'object') return;
        if (answer.pilihan_id) {
            const radio = formKuis.querySelector('input[type="radio"][data-soal-id="' + soalId + '"][value="' + answer.pilihan_id + '"]');
            if (radio) radio.checked = true;
        }
        if (typeof answer.teks_jawaban === 'string') {
            const textarea = formKuis.querySelector('textarea[data-soal-id="' + soalId + '"]');
            if (textarea) textarea.value = answer.teks_jawaban;
        }
        dirtySoals.add(String(soalId));
    });
    if (dirtySoals.size) {
        setAutosaveBadge(navigator.onLine ? 'saving' : 'offline');
        if (navigator.onLine) flushAutosaves();
    }
}

function sendAutosave(soalId) {
    if (isSubmitting || !navigator.onLine || inFlightSoals.has(String(soalId))) return;
    const key = String(soalId);
    const snapshot = buildPayload(soalId);
    const snapshotSignature = JSON.stringify(snapshot);
    inFlightSoals.add(key);
    setAutosaveBadge('saving');

    fetch(autosaveUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(snapshot),
    })
    .then(async function (res) {
        const data = await res.json().catch(function () { return {}; });
        if (res.ok && data.ok) {
            clearTimeout(retryTimers[soalId]);
            retryTimers[soalId] = null;
            if (JSON.stringify(buildPayload(soalId)) === snapshotSignature) {
                dirtySoals.delete(key);
                try {
                    const draft = readLocalDraft();
                    delete draft[key];
                    if (Object.keys(draft).length) localStorage.setItem(localDraftKey, JSON.stringify(draft));
                    else localStorage.removeItem(localDraftKey);
                } catch (error) {}
            }
            return;
        }
        if (res.status === 422 && data.expired) {
            isSubmitting = true;
            clearInterval(timerInterval);
            clearInterval(periodicInterval);
            formKuis.submit();
            return;
        }
        throw new Error(data.message || 'Gagal menyimpan');
    })
    .catch(function () {
        if (isSubmitting) return;
        setAutosaveBadge(navigator.onLine ? 'error' : 'offline');
        clearTimeout(retryTimers[soalId]);
        if (navigator.onLine) {
            retryTimers[soalId] = setTimeout(function () {
                retryTimers[soalId] = null;
                sendAutosave(soalId);
            }, 3000);
        }
    })
    .finally(function () {
        inFlightSoals.delete(key);
        if (dirtySoals.has(key) && navigator.onLine && !retryTimers[soalId]) {
            sendAutosave(soalId);
        } else if (dirtySoals.size === 0) {
            setAutosaveBadge('saved');
        }
    });
}

function scheduleAutosave(soalId, delayMs) {
    dirtySoals.add(String(soalId));
    writeLocalDraft(soalId);
    if (!navigator.onLine) {
        setAutosaveBadge('offline');
        return;
    }
    clearTimeout(debounceTimers[soalId]);
    debounceTimers[soalId] = setTimeout(function () {
        sendAutosave(soalId);
    }, delayMs);
}

function flushAutosaves() {
    dirtySoals.forEach(function (soalId) {
        clearTimeout(retryTimers[soalId]);
        retryTimers[soalId] = null;
        sendAutosave(soalId);
    });
}

formKuis.querySelectorAll('.kuis-autosave-radio').forEach(function (radio) {
    radio.addEventListener('change', function () {
        scheduleAutosave(this.dataset.soalId, 150);
    });
});

formKuis.querySelectorAll('.kuis-autosave-text').forEach(function (ta) {
    ta.addEventListener('input', function () {
        scheduleAutosave(this.dataset.soalId, 800);
    });
});

window.addEventListener('online', flushAutosaves);
window.addEventListener('offline', function () {
    if (dirtySoals.size) setAutosaveBadge('offline');
});

restoreLocalDraft();

const periodicInterval = setInterval(function () {
    if (navigator.onLine) flushAutosaves();
}, 30000);

window.addEventListener('pagehide', function () {
    if (isSubmitting || leavePolicy !== 'auto_submit' || !navigator.onLine) return;
    const body = new FormData();
    body.append('_token', csrfToken);
    formKuis.querySelectorAll('input[type="radio"][data-soal-id]:checked').forEach(function (radio) {
        body.append('jawaban[' + radio.dataset.soalId + ']', radio.value);
    });
    formKuis.querySelectorAll('textarea[data-soal-id]').forEach(function (textarea) {
        body.append('jawaban[' + textarea.dataset.soalId + ']', textarea.value);
    });
    try {
        navigator.sendBeacon(leaveUrl, body);
    } catch (error) {
        // The server keeps this exam session resumable if the beacon cannot be sent.
    }
});

function updateTimer() {
    if (totalSeconds <= 0) {
        timerDisplay.textContent = "00:00";
        if (!isSubmitting) {
            isSubmitting = true;
            clearInterval(timerInterval);
            clearInterval(periodicInterval);
            formKuis.submit();
        }
        return;
    }

    const minutes = Math.floor(totalSeconds / 60);
    const seconds = totalSeconds % 60;

    const formattedMinutes = minutes < 10 ? "0" + minutes : minutes;
    const formattedSeconds = seconds < 10 ? "0" + seconds : seconds;

    timerDisplay.textContent = formattedMinutes + ":" + formattedSeconds;

    totalSeconds--;
}

updateTimer();
const timerInterval = setInterval(updateTimer, 1000);

function konfirmasiSubmit() {
    if (confirm("Apakah Anda yakin ingin menyelesaikan dan mengumpulkan kuis ini?")) {
        isSubmitting = true;
        clearInterval(timerInterval);
        clearInterval(periodicInterval);
        formKuis.submit();
    }
}
</script>
@endpush
@endsection
