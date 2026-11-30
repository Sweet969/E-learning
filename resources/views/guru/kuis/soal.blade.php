@extends('layouts.app')

@section('title', 'Bank Soal — ' . $kuis->judul)

@section('page-header')
<x-page-header
    title="Bank Soal Kuis"
    subtitle="{{ $kuis->judul }} • Kelas {{ $kuis->pengajaran->kelas->nama_lengkap }} ({{ $kuis->pengajaran->mataPelajaran->nama }})"
    :breadcrumbs="[
        ['label' => 'Kuis Online', 'url' => route('guru.kuis.index')],
        ['label' => 'Bank Soal', 'url' => ''],
    ]"
>
    <x-slot:actions>
        @if (!empty($dariMapelId))
            <a href="{{ route('guru.mapel.show', $dariMapelId) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Ruang Mapel
            </a>
        @else
            <a href="{{ route('guru.kuis.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kuis
            </a>
        @endif
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
@if ($kuis->isUjianResmi())
    @php
        $ujianLocked = $kuis->hasStartedAttempts();
        $canPublish = $kuis->canPublishUjian();
    @endphp
    <div class="card mb-3 border-primary">
        <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge bg-primary text-white">{{ $kuis->jenis_label }}</span>
                @if ($kuis->is_published)
                    <span class="badge bg-success-lt text-success">Terbit</span>
                @else
                    <span class="badge bg-warning text-dark">Belum Terbit</span>
                @endif
                <span class="small text-secondary">{{ $soalList->count() }} Butir Soal</span>
                @if ($kuis->token_akses)
                    <span class="badge bg-light text-dark border font-monospace">
                        Token: <strong>{{ $kuis->token_akses }}</strong>
                    </span>
                @endif
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if ($kuis->token_akses && !$ujianLocked)
                    <form action="{{ route('guru.kuis.regenerate-token', $kuis) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-arrow-clockwise me-1"></i> Buat Ulang Token
                        </button>
                    </form>
                @endif

                @if (!$kuis->is_published)
                    <form action="{{ route('guru.kuis.terbitkan', $kuis) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-success" {{ $canPublish ? '' : 'disabled' }} title="{{ $canPublish ? 'Terbitkan Ujian ke Siswa' : 'Tambahkan minimal 1 soal sebelum menerbitkan' }}">
                            <i class="bi bi-send-check me-1"></i> Terbitkan {{ $kuis->jenis_label }}
                        </button>
                    </form>
                @elseif (!$ujianLocked)
                    <form action="{{ route('guru.kuis.tarik', $kuis) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-warning">
                            <i class="bi bi-eye-slash me-1"></i> Tarik Publikasi
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endif

<div class="row row-cards">
    <!-- Form Tambah Soal Baru -->
    <div class="col-lg-5">
        <form action="{{ route('guru.kuis.soal.store', $kuis) }}" method="POST" id="formSoalKuis">
            @csrf
            @if (!empty($dariMapelId))
                <input type="hidden" name="dari_mapel" value="{{ $dariMapelId }}">
            @endif
            <x-form-section title="Tambah Butir Soal Baru" icon="bi-plus-circle">
                <div class="mb-3">
                    <label class="form-label required">Tipe Soal</label>
                    <div class="d-flex flex-column gap-2">
                        <label class="form-check">
                            <input class="form-check-input" type="radio" name="tipe" id="tipe_pg" value="pilihan_ganda" {{ old('tipe', 'pilihan_ganda') === 'pilihan_ganda' ? 'checked' : '' }} onchange="toggleTipeSoal(this.value)">
                            <span class="form-check-label fw-medium">Pilihan Ganda (Nilai Otomatis)</span>
                        </label>
                        <label class="form-check">
                            <input class="form-check-input" type="radio" name="tipe" id="tipe_isian" value="isian" {{ old('tipe') === 'isian' ? 'checked' : '' }} onchange="toggleTipeSoal(this.value)">
                            <span class="form-check-label fw-medium">Isian / Esai (Dikoreksi Guru)</span>
                        </label>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label for="poin" class="form-label required">Bobot Poin</label>
                        <input type="number" name="poin" id="poin" class="form-control @error('poin') is-invalid @enderror" value="{{ old('poin', 10) }}" min="1" max="100" required>
                        @error('poin')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="urutan" class="form-label">Nomor Urutan</label>
                        <input type="number" name="urutan" id="urutan" class="form-control" value="{{ old('urutan', $soalList->count() + 1) }}" min="1">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="pertanyaan" class="form-label required">Pertanyaan Soal</label>
                    <textarea name="pertanyaan" id="pertanyaan" rows="4" class="form-control @error('pertanyaan') is-invalid @enderror" placeholder="Tuliskan butir soal di sini..." required>{{ old('pertanyaan') }}</textarea>
                    @error('pertanyaan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Bagian Opsi Pilihan Ganda -->
                <div id="sectionPilihanGanda" class="{{ old('tipe', 'pilihan_ganda') === 'isian' ? 'd-none' : '' }}">
                    <label class="form-label required">Opsi Jawaban (A–E) &amp; Kunci Benar</label>
                    <div class="form-hint mb-2">Isi kelima opsi A–E, lalu pilih tombol bulat di sebelah huruf untuk menandai kunci jawaban benar.</div>

                    @php
                        $opsiLabels = ['A', 'B', 'C', 'D', 'E'];
                    @endphp

                    @foreach ($opsiLabels as $idx => $huruf)
                        <div class="input-group input-group-sm mb-2">
                            <div class="input-group-text bg-light">
                                <input class="form-check-input mt-0" type="radio" name="jawaban_benar" value="{{ $idx }}" {{ old('jawaban_benar', 0) == $idx ? 'checked' : '' }} title="Tandai sebagai kunci jawaban benar">
                                <span class="ms-2 fw-bold">{{ $huruf }}.</span>
                            </div>
                            <input type="text" name="pilihan[{{ $idx }}]" class="form-control pg-option-input @error("pilihan.{$idx}") is-invalid @enderror" placeholder="Teks pilihan {{ $huruf }}" value="{{ old("pilihan.{$idx}") }}" {{ old('tipe', 'pilihan_ganda') === 'pilihan_ganda' ? 'required' : '' }}>
                        </div>
                    @endforeach
                    @error('jawaban_benar')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div id="sectionIsianNotice" class="{{ old('tipe', 'pilihan_ganda') === 'isian' ? '' : 'd-none' }} alert alert-info mb-0 small">
                    <i class="bi bi-info-circle me-1"></i> Soal isian tidak memerlukan kunci pilihan ganda; guru menilai jawaban pada halaman Rekap Hasil.
                </div>

                <x-slot:footer>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-plus-circle me-1"></i> Tambahkan ke Bank Soal
                    </button>
                </x-slot:footer>
            </x-form-section>
        </form>
    </div>

    <!-- Daftar Soal Terdaftar -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h3 class="card-title mb-0">Daftar Soal Kuis ({{ $soalList->count() }} Butir)</h3>
                <span class="small text-secondary">
                    Total Bobot: <strong class="text-body">{{ $soalList->sum('poin') }} Poin</strong>
                    ({{ $soalList->where('tipe', 'pilihan_ganda')->count() }} PG &bull; {{ $soalList->where('tipe', 'isian')->count() }} Isian)
                </span>
            </div>
            <div class="card-body">
                @forelse ($soalList as $s)
                    <div class="card mb-3">
                        <div class="card-header py-2 d-flex justify-content-between align-items-center bg-light">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-dark text-white">#{{ $s->urutan }}</span>
                                @if ($s->isPilihanGanda())
                                    <span class="badge bg-primary-lt text-primary">Pilihan Ganda</span>
                                @else
                                    <span class="badge bg-secondary-lt text-secondary">Isian</span>
                                @endif
                                <span class="badge bg-white text-dark border">{{ $s->poin }} Poin</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteSoal{{ $s->id }}">
                                <i class="bi bi-trash me-1"></i> Hapus
                            </button>

                            <x-modal-confirm
                                id="deleteSoal{{ $s->id }}"
                                title="Hapus Butir Soal"
                                message="Apakah Anda yakin ingin menghapus soal nomor {{ $s->urutan }} ini?"
                                :formAction="route('guru.kuis.soal.destroy', [$kuis, $s])"
                                formMethod="DELETE"
                                confirmText="Ya, Hapus"
                                confirmClass="btn-danger"
                            />
                        </div>
                        <div class="card-body">
                            <p class="fw-medium text-body mb-3" style="white-space: pre-line;">{{ $s->pertanyaan }}</p>

                            @if ($s->isPilihanGanda())
                                <div class="list-group list-group-flush border rounded">
                                    @php
                                        $hurufList = ['A', 'B', 'C', 'D', 'E'];
                                    @endphp
                                    @foreach ($s->pilihanJawaban as $idx => $p)
                                        <div class="list-group-item d-flex align-items-center justify-content-between py-2 {{ $p->is_benar ? 'bg-success-lt text-success fw-semibold' : '' }}">
                                            <div>
                                                <span class="me-2">{{ $hurufList[$idx] ?? '-' }}.</span>
                                                <span>{{ $p->teks }}</span>
                                            </div>
                                            @if ($p->is_benar)
                                                <span class="badge bg-success text-white">Kunci Benar</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-secondary small fst-italic p-2 bg-light rounded border">
                                    Soal Isian / Esai (Penilaian jawaban dilakukan guru secara manual).
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-empty-state
                        icon="bi-card-checklist"
                        title="Belum ada butir soal pada kuis ini"
                        subtitle="Tambahkan soal pilihan ganda atau esai melalui formulir di samping."
                    />
                @endforelse
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function toggleTipeSoal(tipe) {
    const sectionPG = document.getElementById('sectionPilihanGanda');
    const noticeIsian = document.getElementById('sectionIsianNotice');
    const pgInputs = document.querySelectorAll('.pg-option-input');
    if (tipe === 'isian') {
        sectionPG.classList.add('d-none');
        noticeIsian.classList.remove('d-none');
        pgInputs.forEach(function (el) { el.removeAttribute('required'); });
    } else {
        sectionPG.classList.remove('d-none');
        noticeIsian.classList.add('d-none');
        pgInputs.forEach(function (el) { el.setAttribute('required', 'required'); });
    }
}
</script>
@endpush
@endsection
