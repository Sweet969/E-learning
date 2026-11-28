@php
    $isEdit = isset($video);
    $defaultPengajaran = old('pengajaran_id', $isEdit ? $video->pengajaran_id : ($selectedPengajaranId ?? ''));
    $defaultPertemuan = old('jadwal_pertemuan_id', $isEdit ? $video->jadwal_pertemuan_id : '');
    $defaultSumber = old('sumber', $isEdit ? $video->source_type : 'link');
    $defaultPublished = old('is_published', $isEdit ? ($video->is_published ? '1' : '0') : '1');
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-7">
        <label for="pengajaran_id" class="form-label required">Rombel Kelas &amp; Mata Pelajaran</label>
        <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
            <option value="">-- Pilih Kelas &amp; Mapel yang Diampu --</option>
            @foreach ($pengajaranList as $p)
                <option value="{{ $p->id }}" {{ (string) $defaultPengajaran === (string) $p->id ? 'selected' : '' }}>
                    Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
                </option>
            @endforeach
        </select>
        @error('pengajaran_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-5">
        <label for="jadwal_pertemuan_id" class="form-label">Pertemuan (Opsional)</label>
        <select name="jadwal_pertemuan_id" id="jadwal_pertemuan_id" class="form-select @error('jadwal_pertemuan_id') is-invalid @enderror">
            <option value="">-- Umum (Tanpa Pertemuan) --</option>
        </select>
        @error('jadwal_pertemuan_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-9">
        <label for="judul" class="form-label required">Judul Video</label>
        <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror" value="{{ old('judul', $isEdit ? $video->judul : '') }}" placeholder="Contoh: Video Penjelasan Konsep Gravitasi Newton" required maxlength="200">
        @error('judul')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-3">
        <label for="urutan" class="form-label">Nomor Urutan</label>
        <input type="number" name="urutan" id="urutan" class="form-control @error('urutan') is-invalid @enderror" value="{{ old('urutan', $isEdit ? $video->urutan : 1) }}" min="0">
        @error('urutan')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-3">
    <label class="form-label required">Sumber Video</label>
    <div class="btn-group w-100" role="group" aria-label="Pilih sumber video">
        <input type="radio" class="btn-check" name="sumber" id="sumberLink" value="link" {{ $defaultSumber === 'link' ? 'checked' : '' }}>
        <label class="btn btn-outline-primary" for="sumberLink">
            <i class="bi bi-link-45deg me-1"></i> Tautan (YouTube / Vimeo)
        </label>
        <input type="radio" class="btn-check" name="sumber" id="sumberFile" value="file" {{ $defaultSumber === 'file' ? 'checked' : '' }}>
        <label class="btn btn-outline-primary" for="sumberFile">
            <i class="bi bi-file-earmark-play me-1"></i> Unggah MP4
        </label>
    </div>
    @error('sumber')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

<div id="groupSumberLink" class="mb-3 {{ $defaultSumber === 'link' ? '' : 'd-none' }}">
    <label for="url_video" class="form-label required">Tautan / URL Video (YouTube atau Vimeo)</label>
    <div class="input-group">
        <span class="input-group-text"><i class="bi bi-play-btn text-danger"></i></span>
        <input type="url" name="url_video" id="url_video" class="form-control @error('url_video') is-invalid @enderror" value="{{ old('url_video', $isEdit ? $video->url_video : '') }}" placeholder="https://www.youtube.com/watch?v=... atau https://vimeo.com/...">
    </div>
    <div class="form-hint">Mendukung youtube.com, m.youtube.com, youtu.be (watch, shorts, embed) serta vimeo.com.</div>
    @error('url_video')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

<div id="groupSumberFile" class="mb-3 {{ $defaultSumber === 'file' ? '' : 'd-none' }}">
    <label for="file_video" class="form-label {{ $isEdit && $video->file_path ? '' : 'required' }}">Unggah Berkas Video (MP4)</label>
    <input type="file" name="file_video" id="file_video" accept=".mp4,video/mp4" class="form-control @error('file_video') is-invalid @enderror">
    <div class="form-hint">MP4 (H.264/AAC), maks {{ \App\Models\VideoPembelajaran::MAX_UPLOAD_MB }} MB. Untuk video panjang gunakan tautan YouTube (tidak publik).</div>
    @if ($isEdit && $video->file_path)
        <div class="small text-secondary mt-1">
            <i class="bi bi-file-earmark-check text-success me-1"></i>
            Berkas saat ini: <strong>{{ $video->original_filename ?: basename($video->file_path) }}</strong> (kosongkan jika tidak ingin mengganti).
        </div>
    @endif
    @error('file_video')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

@if ($isEdit && $video->embed_url)
    <div class="mb-3">
        <label class="form-label text-secondary small">Preview Video Saat Ini:</label>
        <div class="ratio ratio-16x9 rounded overflow-hidden border" style="max-height: 320px;">
            <iframe src="{{ $video->embed_url }}" title="{{ $video->judul }}" allowfullscreen></iframe>
        </div>
    </div>
@endif

<div class="mb-3">
    <label for="deskripsi" class="form-label">Deskripsi / Catatan Tambahan</label>
    <textarea name="deskripsi" id="deskripsi" rows="4" class="form-control @error('deskripsi') is-invalid @enderror" placeholder="Tuliskan catatan penting atau instruksi menonton video...">{{ old('deskripsi', $isEdit ? $video->deskripsi : '') }}</textarea>
    @error('deskripsi')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="form-check form-switch">
    <input type="hidden" name="is_published" value="0">
    <input class="form-check-input" type="checkbox" role="switch" id="is_published" name="is_published" value="1" {{ (string) $defaultPublished === '1' ? 'checked' : '' }}>
    <label class="form-check-label" for="is_published">Terbitkan video untuk siswa</label>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pertemuanMap = @json($pertemuanByPengajaran ?? []);
    const pengajaranSelect = document.getElementById('pengajaran_id');
    const pertemuanSelect = document.getElementById('jadwal_pertemuan_id');
    const initialPertemuan = @json((string) $defaultPertemuan);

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

    const radioLink = document.getElementById('sumberLink');
    const radioFile = document.getElementById('sumberFile');
    const groupLink = document.getElementById('groupSumberLink');
    const groupFile = document.getElementById('groupSumberFile');
    const urlInput = document.getElementById('url_video');
    const fileInput = document.getElementById('file_video');

    function syncSumberUI() {
        const isLink = radioLink.checked;
        groupLink.classList.toggle('d-none', !isLink);
        groupFile.classList.toggle('d-none', isLink);
        urlInput.disabled = !isLink;
        fileInput.disabled = isLink;
        if (isLink) {
            fileInput.value = '';
        } else {
            urlInput.value = '';
        }
    }

    syncSumberUI();
    radioLink.addEventListener('change', syncSumberUI);
    radioFile.addEventListener('change', syncSumberUI);
});
</script>
@endpush
