@php
    $isEdit = isset($kuis);
    $isLocked = !empty($hasStartedAttempts);
    $defaultJenis = old('jenis', $isEdit ? ($kuis->jenis ?? 'kuis') : request()->query('jenis', 'kuis'));
    $defaultAcakSoal = old('acak_soal', $isEdit ? ($kuis->acak_soal ? '1' : '0') : '0');
    $defaultAcakOpsi = old('acak_opsi', $isEdit ? ($kuis->acak_opsi ? '1' : '0') : '0');
    $defaultPakaiToken = old('pakai_token', $isEdit ? (!empty($kuis->token_akses) ? '1' : '0') : ($defaultJenis !== 'kuis' ? '1' : '0'));
    $defaultToken = old('token_akses', $isEdit ? ($kuis->token_akses ?? '') : \App\Models\Kuis::generateRandomToken());
@endphp

@if ($isLocked)
    <div class="alert alert-warning py-2 small mb-3">
        <i class="bi bi-lock-fill me-1"></i>
        Ujian ini sudah mulai dikerjakan oleh siswa. Jenis, durasi, waktu mulai, token, dan pengaturan acak terkunci; Anda tetap dapat memperpanjang <strong>Waktu Selesai</strong>.
    </div>
@endif

<div class="mb-3">
    <label for="jenis" class="form-label required">Jenis Evaluasi</label>
    <select name="jenis" id="jenis" class="form-select @error('jenis') is-invalid @enderror" {{ $isLocked ? 'disabled' : '' }}>
        <option value="kuis" {{ $defaultJenis === 'kuis' ? 'selected' : '' }}>Kuis Harian</option>
        <option value="ujian_uts" {{ $defaultJenis === 'ujian_uts' ? 'selected' : '' }}>Ujian Tengah Semester (UTS)</option>
        <option value="ujian_uas" {{ $defaultJenis === 'ujian_uas' ? 'selected' : '' }}>Ujian Akhir Semester (UAS)</option>
    </select>
    @if ($isLocked)
        <input type="hidden" name="jenis" value="{{ $defaultJenis }}">
    @endif
    @error('jenis')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div id="ujianSettingsPanel" class="border rounded p-3 bg-light mb-3 {{ $defaultJenis === 'kuis' ? 'd-none' : '' }}">
    <div class="fw-semibold text-body small mb-2">
        <i class="bi bi-shield-lock me-1 text-primary"></i> Pengaturan Ujian Resmi (UTS / UAS)
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-6">
            <div class="form-check form-switch">
                <input type="hidden" name="acak_soal" value="0">
                <input class="form-check-input" type="checkbox" name="acak_soal" id="acak_soal" value="1" {{ (string) $defaultAcakSoal === '1' ? 'checked' : '' }} {{ $isLocked ? 'disabled' : '' }}>
                <label class="form-check-label" for="acak_soal">Acak urutan soal per siswa</label>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-check form-switch">
                <input type="hidden" name="acak_opsi" value="0">
                <input class="form-check-input" type="checkbox" name="acak_opsi" id="acak_opsi" value="1" {{ (string) $defaultAcakOpsi === '1' ? 'checked' : '' }} {{ $isLocked ? 'disabled' : '' }}>
                <label class="form-check-label" for="acak_opsi">Acak urutan pilihan jawaban</label>
            </div>
        </div>
    </div>

    <div>
        <div class="form-check form-switch mb-2">
            <input type="hidden" name="pakai_token" value="0">
            <input class="form-check-input" type="checkbox" name="pakai_token" id="pakai_token" value="1" {{ (string) $defaultPakaiToken === '1' ? 'checked' : '' }} {{ $isLocked ? 'disabled' : '' }}>
            <label class="form-check-label fw-medium" for="pakai_token">Wajibkan token akses masuk ujian</label>
        </div>

        <div id="tokenInputGroup" class="{{ (string) $defaultPakaiToken === '1' ? '' : 'd-none' }}">
            <label for="token_akses" class="form-label small mb-1">Token Akses (6 karakter)</label>
            <div class="input-group input-group-sm" style="max-width: 280px;">
                <input type="text" name="token_akses" id="token_akses" class="form-control font-monospace text-uppercase @error('token_akses') is-invalid @enderror" value="{{ $defaultToken }}" maxlength="12" {{ $isLocked ? 'readonly' : '' }}>
                @if (!$isLocked)
                    <button type="button" class="btn btn-outline-secondary" id="btnRegenerateTokenClient">
                        <i class="bi bi-arrow-clockwise me-1"></i> Buat Ulang
                    </button>
                @endif
            </div>
            @error('token_akses')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const jenisSelect = document.getElementById('jenis');
    const panel = document.getElementById('ujianSettingsPanel');
    const maxPercobaanInput = document.getElementById('max_percobaan');
    const pakaiToken = document.getElementById('pakai_token');
    const tokenGroup = document.getElementById('tokenInputGroup');
    const tokenInput = document.getElementById('token_akses');
    const btnRegen = document.getElementById('btnRegenerateTokenClient');
    const isLocked = @json($isLocked);
    const isEdit = @json($isEdit);
    const tokenEndpoint = @json($isEdit ? route('guru.kuis.regenerate-token', $kuis) : route('guru.kuis.generate-token'));
    const csrfToken = @json(csrf_token());

    async function fetchServerToken() {
        if (!tokenInput || !btnRegen) return;
        btnRegen.disabled = true;
        try {
            const res = await fetch(tokenEndpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            if (res.ok) {
                const data = await res.json();
                if (data.token) {
                    tokenInput.value = data.token;
                }
            }
        } finally {
            btnRegen.disabled = false;
        }
    }

    function syncJenisUI(fromChange) {
        const isUjian = jenisSelect.value === 'ujian_uts' || jenisSelect.value === 'ujian_uas';
        panel.classList.toggle('d-none', !isUjian);
        if (maxPercobaanInput) {
            if (isUjian) {
                maxPercobaanInput.value = '1';
                maxPercobaanInput.readOnly = true;
            } else if (!isLocked) {
                maxPercobaanInput.readOnly = false;
            }
        }
        if (fromChange && isUjian && !isEdit && pakaiToken) {
            pakaiToken.checked = true;
            if (tokenInput && tokenInput.value.trim() === '') {
                fetchServerToken();
            }
        }
        syncTokenUI();
    }

    function syncTokenUI() {
        if (!pakaiToken || !tokenGroup) return;
        tokenGroup.classList.toggle('d-none', !pakaiToken.checked);
    }

    syncJenisUI(false);
    if (!isLocked) {
        jenisSelect.addEventListener('change', function () { syncJenisUI(true); });
        if (pakaiToken) {
            pakaiToken.addEventListener('change', syncTokenUI);
        }
        if (btnRegen && tokenInput) {
            btnRegen.addEventListener('click', fetchServerToken);
        }
    }
});
</script>
@endpush
