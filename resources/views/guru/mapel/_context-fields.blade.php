@php
    $isEdit = isset($model);
    $currentPengajaran = old('pengajaran_id', $isEdit ? $model->pengajaran_id : ($selectedPengajaranId ?? ''));
    $currentPertemuan = old('jadwal_pertemuan_id', $isEdit ? $model->jadwal_pertemuan_id : ($selectedPertemuanId ?? ''));
    $isLocked = !$isEdit && !empty($dariMapelId) && !empty($lockedPengajaran);
    $uid = $contextUid ?? 'ctx';
@endphp

@if (!empty($dariMapelId))
    <input type="hidden" name="dari_mapel" value="{{ $dariMapelId }}">
@endif

@if ($isLocked)
    <input type="hidden" name="pengajaran_id" value="{{ $lockedPengajaran->id }}">
    <input type="hidden" name="jadwal_pertemuan_id" value="{{ $lockedPertemuanId ?? '' }}">
    <div class="p-3 bg-light border rounded mb-3">
        <div class="small text-secondary mb-1">Kelas &amp; Mata Pelajaran</div>
        <div class="fw-semibold text-body mb-2">
            Kelas {{ $lockedPengajaran->kelas->jenjang }} {{ $lockedPengajaran->kelas->tingkat }} - {{ $lockedPengajaran->kelas->nama }}
            | {{ $lockedPengajaran->mataPelajaran->nama }}
        </div>
        <div class="small text-secondary mb-1">Pertemuan</div>
        <div class="fw-semibold text-body">{{ $lockedPertemuanLabel }}</div>
    </div>
@else
    <div class="row g-3 mb-3">
        <div class="col-md-7">
            <label for="pengajaran_id_{{ $uid }}" class="form-label required">Rombel Kelas &amp; Mata Pelajaran</label>
            <select name="pengajaran_id" id="pengajaran_id_{{ $uid }}" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
                <option value="">-- Pilih Kelas &amp; Mapel yang Diampu --</option>
                @foreach ($pengajaranList as $p)
                    <option value="{{ $p->id }}" {{ (string) $currentPengajaran === (string) $p->id ? 'selected' : '' }}>
                        Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                    </option>
                @endforeach
            </select>
            @error('pengajaran_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-md-5">
            <label for="jadwal_pertemuan_id_{{ $uid }}" class="form-label">Pertemuan (Opsional)</label>
            <select name="jadwal_pertemuan_id" id="jadwal_pertemuan_id_{{ $uid }}" class="form-select @error('jadwal_pertemuan_id') is-invalid @enderror">
                <option value="">-- Umum (Tanpa Pertemuan) --</option>
            </select>
            @error('jadwal_pertemuan_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const pertemuanMap = @json($pertemuanByPengajaran ?? []);
        const pengajaranSelect = document.getElementById('pengajaran_id_{{ $uid }}');
        const pertemuanSelect = document.getElementById('jadwal_pertemuan_id_{{ $uid }}');
        if (!pengajaranSelect || !pertemuanSelect) return;

        const initialPertemuan = @json((string) $currentPertemuan);

        function renderPertemuanOptions(selectedValue) {
            const pid = pengajaranSelect.value;
            const items = pertemuanMap[pid] || [];
            pertemuanSelect.innerHTML = '<option value="">-- Umum (Tanpa Pertemuan) --</option>';
            items.forEach(function (item) {
                const opt = document.createElement('option');
                opt.value = String(item.id);
                opt.textContent = item.label;
                if (String(item.id) === String(selectedValue)) {
                    opt.selected = true;
                }
                pertemuanSelect.appendChild(opt);
            });
        }

        renderPertemuanOptions(initialPertemuan);
        pengajaranSelect.addEventListener('change', function () {
            renderPertemuanOptions('');
        });
    });
    </script>
    @endpush
@endif
