@extends('layouts.app')

@section('title', 'Pengaturan Penilaian')

@section('page-header')
<x-page-header
    title="Pengaturan Penilaian"
    subtitle="Atur komposisi nilai per tahun ajaran dan kebijakan remedial kuis/ujian."
    :breadcrumbs="[
        ['label' => 'Pengaturan', 'url' => ''],
        ['label' => 'Penilaian', 'url' => ''],
    ]"
/>
@endsection

@section('content')
<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link" href="{{ route('admin.pengaturan.absensi') }}"><i class="bi bi-clock-history me-1"></i> Absensi</a></li>
    <li class="nav-item"><a class="nav-link active" href="{{ route('admin.pengaturan.penilaian') }}"><i class="bi bi-award me-1"></i> Penilaian &amp; Kuis</a></li>
</ul>

@if ($tahunAjaranList->isEmpty())
    <div class="card"><x-empty-state icon="bi-calendar-x" title="Belum ada tahun ajaran" subtitle="Buat tahun ajaran terlebih dahulu sebelum mengatur persentase penilaian." /></div>
@else
    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('admin.pengaturan.penilaian') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="tahun_ajaran_filter">Periode Penilaian</label>
                    <select class="form-select" id="tahun_ajaran_filter" name="tahun_ajaran_id" onchange="this.form.submit()">
                        @foreach ($tahunAjaranList as $ta)
                            <option value="{{ $ta->id }}" {{ $selectedTahunAjaranId == $ta->id ? 'selected' : '' }}>
                                TA {{ $ta->nama }} ({{ ucfirst($ta->semester) }}){{ $ta->is_aktif ? ' — Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.pengaturan.penilaian.update') }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="tahun_ajaran_id" value="{{ $selectedTahunAjaranId }}">

        <div class="row row-cards">
            <div class="col-12 col-xl-6">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title mb-0">Bobot Komponen Nilai</h3></div>
                    <div class="card-body">
                        <p class="text-secondary small">Bobot berlaku hanya untuk periode yang dipilih. Nilai akhir dihitung dari komponen yang sudah tersedia; bobot aktif akan dinormalisasi sementara saat komponen lain belum dinilai.</p>
                        @php
                            $labels = [
                                'tugas' => 'Tugas',
                                'kuis' => 'Kuis Harian',
                                'harian' => 'Nilai Harian Manual',
                                'uts' => 'UTS',
                                'uas' => 'UAS',
                            ];
                        @endphp
                        <div class="row g-3">
                            @foreach ($labels as $key => $label)
                                <div class="col-12 col-md-6">
                                    <label class="form-label" for="bobot_{{ $key }}">{{ $label }}</label>
                                    <div class="input-group">
                                        <input type="number" id="bobot_{{ $key }}" name="bobot[{{ $key }}]" class="form-control bobot-input @error('bobot.' . $key) is-invalid @enderror" min="0" max="100" step="0.01" value="{{ old('bobot.' . $key, $weights[$key]) }}" required>
                                        <span class="input-group-text">%</span>
                                        @error('bobot.' . $key)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @error('bobot')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                        <div class="alert alert-info mt-3 mb-0 d-flex justify-content-between align-items-center">
                            <span>Total bobot</span>
                            <strong><span id="bobotTotal">0</span>% <span id="bobotStatus" class="small fw-normal"></span></strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-6">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title mb-0">Kebijakan Kuis &amp; Ujian</h3></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="maks_percobaan_kuis" class="form-label">Batas maksimum percobaan per penilaian</label>
                            <div class="input-group">
                                <input type="number" id="maks_percobaan_kuis" name="maks_percobaan_kuis" class="form-control @error('maks_percobaan_kuis') is-invalid @enderror" min="1" max="10" value="{{ old('maks_percobaan_kuis', $maksPercobaan) }}" required>
                                <span class="input-group-text">kali</span>
                                @error('maks_percobaan_kuis')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-hint">Guru dapat memilih batas lebih rendah saat membuat kuis. Berlaku pula untuk UTS/UAS.</div>
                        </div>

                        <div class="mb-3">
                            <label for="kkm_minimum" class="form-label">KKM minimum</label>
                            <div class="input-group">
                                <input type="number" id="kkm_minimum" name="kkm_minimum" class="form-control @error('kkm_minimum') is-invalid @enderror" min="0" max="100" step="0.01" value="{{ old('kkm_minimum', $kkm) }}" required>
                                <span class="input-group-text">/ 100</span>
                                @error('kkm_minimum')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input type="hidden" name="ulang_di_bawah_kkm" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="ulang_di_bawah_kkm" name="ulang_di_bawah_kkm" value="1" {{ old('ulang_di_bawah_kkm', $allowRetakeBelowKkm) ? 'checked' : '' }}>
                            <label class="form-check-label" for="ulang_di_bawah_kkm">Izinkan remedial jika nilai terbaik di bawah KKM</label>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input type="hidden" name="hentikan_percobaan_setelah_lulus" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="hentikan_percobaan_setelah_lulus" name="hentikan_percobaan_setelah_lulus" value="1" {{ old('hentikan_percobaan_setelah_lulus', $stopAfterPassing) ? 'checked' : '' }}>
                            <label class="form-check-label" for="hentikan_percobaan_setelah_lulus">Hentikan percobaan baru setelah siswa mencapai KKM</label>
                        </div>

                        <div class="mb-3">
                            <label for="kebijakan_keluar_ujian" class="form-label">Jika siswa meninggalkan halaman ujian</label>
                            <select class="form-select @error('kebijakan_keluar_ujian') is-invalid @enderror" id="kebijakan_keluar_ujian" name="kebijakan_keluar_ujian" required>
                                <option value="resume" {{ old('kebijakan_keluar_ujian', $exitPolicy) === 'resume' ? 'selected' : '' }}>Simpan sesi dan izinkan melanjutkan (disarankan)</option>
                                <option value="auto_submit" {{ old('kebijakan_keluar_ujian', $exitPolicy) === 'auto_submit' ? 'selected' : '' }}>Kumpulkan jawaban tersimpan saat halaman ditutup</option>
                            </select>
                            <div class="form-hint">Pengumpulan otomatis menggunakan beacon browser (best effort). Jawaban yang telah tersimpan tetap menjadi sumber nilai jika koneksi terputus.</div>
                            @error('kebijakan_keluar_ujian')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <span class="small text-secondary">Kebijakan kuis berlaku global; bobot nilai khusus periode.</span>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pengaturan</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputs = document.querySelectorAll('.bobot-input');
    const total = document.getElementById('bobotTotal');
    const status = document.getElementById('bobotStatus');
    function updateTotal() {
        const sum = Array.from(inputs).reduce((value, input) => value + (Number(input.value) || 0), 0);
        total.textContent = sum.toFixed(2).replace(/\.00$/, '');
        const valid = Math.abs(sum - 100) < 0.001;
        status.textContent = valid ? '✓ valid' : '— harus tepat 100%';
        status.className = 'small fw-normal ' + (valid ? 'text-success' : 'text-danger');
    }
    inputs.forEach(input => input.addEventListener('input', updateTotal));
    updateTotal();
});
</script>
@endpush
