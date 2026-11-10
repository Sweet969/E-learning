@extends('layouts.app')

@section('title', 'Bank Soal — ' . $kuis->judul)

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Kuis Online', 'url' => route('guru.kuis.index')],
    ['label' => 'Bank Soal', 'url' => '']
]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Bank Soal Kuis</h4>
        <div class="text-muted small">
            <strong>{{ $kuis->judul }}</strong> &bull; Kelas {{ $kuis->pengajaran->kelas->nama_lengkap }} ({{ $kuis->pengajaran->mataPelajaran->nama }})
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('guru.kuis.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kuis
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Form Tambah Soal Baru -->
    <div class="col-lg-5">
        <x-card title="Tambah Butir Soal Baru">
            <form action="{{ route('guru.kuis.soal.store', $kuis) }}" method="POST" id="formSoalKuis">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-semibold">Tipe Soal <span class="text-danger">*</span></label>
                    <div class="d-flex gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="tipe" id="tipe_pg" value="pilihan_ganda" {{ old('tipe', 'pilihan_ganda') === 'pilihan_ganda' ? 'checked' : '' }} onchange="toggleTipeSoal(this.value)">
                            <label class="form-check-label fw-semibold" for="tipe_pg">Pilihan Ganda (Auto-Score)</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="tipe" id="tipe_isian" value="isian" {{ old('tipe') === 'isian' ? 'checked' : '' }} onchange="toggleTipeSoal(this.value)">
                            <label class="form-check-label fw-semibold" for="tipe_isian">Isian / Esai (Manual)</label>
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label for="poin" class="form-label fw-semibold">Bobot Poin <span class="text-danger">*</span></label>
                        <input type="number" name="poin" id="poin" class="form-control @error('poin') is-invalid @enderror" value="{{ old('poin', 10) }}" min="1" max="100" required>
                        @error('poin')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="urutan" class="form-label fw-semibold">Nomor Urutan</label>
                        <input type="number" name="urutan" id="urutan" class="form-control" value="{{ old('urutan', $soalList->count() + 1) }}" min="1">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="pertanyaan" class="form-label fw-semibold">Pertanyaan Soal <span class="text-danger">*</span></label>
                    <textarea name="pertanyaan" id="pertanyaan" rows="4" class="form-control @error('pertanyaan') is-invalid @enderror" placeholder="Tuliskan butir soal di sini..." required>{{ old('pertanyaan') }}</textarea>
                    @error('pertanyaan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Bagian Opsi Pilihan Ganda -->
                <div id="sectionPilihanGanda" class="{{ old('tipe', 'pilihan_ganda') === 'isian' ? 'd-none' : '' }}">
                    <label class="form-label fw-semibold mb-1">Opsi Jawaban & Kunci Jawaban Benar <span class="text-danger">*</span></label>
                    <div class="form-text mb-2">Pilih radio button di samping opsi untuk menandai kunci jawaban yang benar.</div>

                    @php
                        $opsiLabels = ['A', 'B', 'C', 'D', 'E'];
                    @endphp

                    @foreach ($opsiLabels as $idx => $huruf)
                        <div class="input-group mb-2">
                            <div class="input-group-text bg-light">
                                <input class="form-check-input mt-0" type="radio" name="jawaban_benar" value="{{ $idx }}" {{ old('jawaban_benar', 0) == $idx ? 'checked' : '' }} title="Tandai sebagai kunci jawaban benar">
                                <span class="ms-2 fw-bold">{{ $huruf }}.</span>
                            </div>
                            <input type="text" name="pilihan[{{ $idx }}]" class="form-control @error("pilihan.{$idx}") is-invalid @enderror" placeholder="Teks pilihan {{ $huruf }}" value="{{ old("pilihan.{$idx}") }}">
                        </div>
                    @endforeach
                    @error('jawaban_benar')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div id="sectionIsianNotice" class="{{ old('tipe', 'pilihan_ganda') === 'isian' ? '' : 'd-none' }} alert alert-info mb-3">
                    <i class="bi bi-info-circle me-1"></i> Soal isian tidak memerlukan kunci pilihan ganda. Guru akan memeriksa jawaban siswa secara manual pada halaman Rekap Hasil.
                </div>

                <div class="d-grid mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i> Tambahkan ke Bank Soal
                    </button>
                </div>
            </form>
        </x-card>
    </div>

    <!-- Daftar Soal Terdaftar -->
    <div class="col-lg-7">
        <x-card title="Daftar Soal Kuis ({{ $soalList->count() }} Butir)">
            <div class="d-flex justify-content-between align-items-center mb-3 p-2 bg-light rounded border">
                <span class="small fw-semibold text-muted">Total Bobot Poin: <strong class="text-dark">{{ $soalList->sum('poin') }} Poin</strong></span>
                <span class="small text-muted">{{ $soalList->where('tipe', 'pilihan_ganda')->count() }} PG &bull; {{ $soalList->where('tipe', 'isian')->count() }} Isian</span>
            </div>

            @forelse ($soalList as $s)
                <div class="card mb-3 border shadow-sm">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-dark">#{{ $s->urutan }}</span>
                            @if ($s->isPilihanGanda())
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Pilihan Ganda</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Isian</span>
                            @endif
                            <span class="badge bg-light text-dark border">{{ $s->poin }} Poin</span>
                        </div>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" data-bs-toggle="modal" data-bs-target="#deleteSoal{{ $s->id }}">
                                <i class="bi bi-trash"></i> Hapus
                            </button>

                            <x-modal-confirm
                                id="deleteSoal{{ $s->id }}"
                                title="Hapus Butir Soal"
                                message="Apakah Anda yakin ingin menghapus soal nomor {{ $s->urutan }} ini?"
                                :action="route('guru.kuis.soal.destroy', [$kuis, $s])"
                                method="DELETE"
                                confirmText="Ya, Hapus"
                                btnColor="danger"
                            />
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="card-text fw-medium text-dark mb-3" style="white-space: pre-line;">{{ $s->pertanyaan }}</p>

                        @if ($s->isPilihanGanda())
                            <div class="list-group list-group-flush border rounded">
                                @php
                                    $hurufList = ['A', 'B', 'C', 'D', 'E'];
                                @endphp
                                @foreach ($s->pilihanJawaban as $idx => $p)
                                    <div class="list-group-item d-flex align-items-center justify-content-between py-2 {{ $p->is_benar ? 'bg-success-subtle border-success-subtle text-success fw-bold' : '' }}">
                                        <div>
                                            <span class="me-2">{{ $hurufList[$idx] ?? '-' }}.</span>
                                            <span>{{ $p->teks }}</span>
                                        </div>
                                        @if ($p->is_benar)
                                            <span class="badge bg-success d-inline-flex align-items-center gap-1">
                                                <i class="bi bi-check-circle-fill"></i> Kunci Benar
                                            </span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-muted small fst-italic p-2 bg-light rounded border">
                                <i class="bi bi-pencil-square me-1"></i> Soal Isian / Esai (Penilaian jawaban siswa dilakukan oleh guru secara manual).
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-card-checklist fs-1 d-block mb-2 text-secondary"></i>
                    Belum ada butir soal pada kuis ini. Silakan buat soal pertama melalui formulir di samping.
                </div>
            @endforelse
        </x-card>
    </div>
</div>

@push('scripts')
<script>
function toggleTipeSoal(tipe) {
    const sectionPG = document.getElementById('sectionPilihanGanda');
    const noticeIsian = document.getElementById('sectionIsianNotice');
    if (tipe === 'isian') {
        sectionPG.classList.add('d-none');
        noticeIsian.classList.remove('d-none');
    } else {
        sectionPG.classList.remove('d-none');
        noticeIsian.classList.add('d-none');
    }
}
</script>
@endpush
@endsection
