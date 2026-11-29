@php
    $isEdit = isset($pola);
    $defaultPengajaran = old('pengajaran_id', $isEdit ? $pola->pengajaran_id : '');
    $defaultHari = old('hari', $isEdit ? $pola->hari : '');
    $defaultJamMulai = old('jam_mulai', $isEdit ? substr((string) $pola->jam_mulai, 0, 5) : '07:30');
    $defaultJamSelesai = old('jam_selesai', $isEdit ? substr((string) $pola->jam_selesai, 0, 5) : '09:00');
    $defaultTglMulai = old('tanggal_mulai', $isEdit ? $pola->tanggal_mulai?->format('Y-m-d') : ($tahunAjaranAktif?->tanggal_mulai?->format('Y-m-d') ?? ''));
    $defaultTglSelesai = old('tanggal_selesai', $isEdit ? $pola->tanggal_selesai?->format('Y-m-d') : ($tahunAjaranAktif?->tanggal_selesai?->format('Y-m-d') ?? ''));
@endphp

<div class="mb-3">
    <label for="pengajaran_id" class="form-label required">Rombel Kelas &amp; Mata Pelajaran</label>
    <select name="pengajaran_id" id="pengajaran_id" class="form-select @error('pengajaran_id') is-invalid @enderror" required>
        <option value="">-- Pilih Penugasan Mengajar --</option>
        @foreach ($pengajaranList as $p)
            <option value="{{ $p->id }}" {{ (string) $defaultPengajaran === (string) $p->id ? 'selected' : '' }}>
                {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }} (Guru: {{ $p->guru->name }})
            </option>
        @endforeach
    </select>
    @error('pengajaran_id')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label for="hari" class="form-label required">Hari Pembelajaran</label>
        <select name="hari" id="hari" class="form-select @error('hari') is-invalid @enderror" required>
            <option value="">-- Pilih Hari --</option>
            @foreach (['senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu', 'kamis' => 'Kamis', 'jumat' => 'Jumat', 'sabtu' => 'Sabtu'] as $val => $label)
                <option value="{{ $val }}" {{ $defaultHari === $val ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('hari')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="jam_mulai" class="form-label required">Jam Mulai</label>
        <input type="time" name="jam_mulai" id="jam_mulai" class="form-control @error('jam_mulai') is-invalid @enderror" value="{{ $defaultJamMulai }}" required>
        @error('jam_mulai')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="jam_selesai" class="form-label required">Jam Selesai</label>
        <input type="time" name="jam_selesai" id="jam_selesai" class="form-control @error('jam_selesai') is-invalid @enderror" value="{{ $defaultJamSelesai }}" required>
        @error('jam_selesai')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label for="tanggal_mulai" class="form-label required">Rentang Tanggal Mulai</label>
        <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control @error('tanggal_mulai') is-invalid @enderror" value="{{ $defaultTglMulai }}" required>
        @error('tanggal_mulai')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="tanggal_selesai" class="form-label required">Rentang Tanggal Selesai</label>
        <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control @error('tanggal_selesai') is-invalid @enderror" value="{{ $defaultTglSelesai }}" required>
        @error('tanggal_selesai')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
