@extends('layouts.app')

@section('title', 'Detail Tugas — ' . $tugas->judul)

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Tugas Saya', 'url' => route('siswa.tugas.index')],
    ['label' => 'Detail Tugas', 'url' => '']
]" />

<div class="row g-4">
    <!-- Informasi Tugas -->
    <div class="col-lg-7">
        <x-card title="Petunjuk & Rincian Tugas">
            <h4 class="fw-bold text-dark mb-2">{{ $tugas->judul }}</h4>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                    {{ $tugas->pengajaran->mataPelajaran->nama }}
                </span>
                <span class="badge bg-light text-dark border">
                    <i class="bi bi-person me-1"></i> Guru: {{ $tugas->pengajaran->guru->name }}
                </span>
                <x-badge-tipe-tugas :tipe="$tugas->tipe_pengumpulan" />
            </div>

            <div class="p-3 bg-light rounded mb-3 border">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold text-uppercase">Batas Waktu Pengumpulan:</span>
                    <span class="fw-bold {{ $tugas->isTerlambat() ? 'text-danger' : 'text-primary' }}">
                        {{ $tugas->batas_pengumpulan->format('d F Y, H:i') }} WIB
                    </span>
                </div>
                @if ($tugas->isTerlambat())
                    <div class="text-danger small mt-1">
                        <i class="bi bi-exclamation-octagon me-1"></i> Batas waktu pengumpulan telah terlewati.
                    </div>
                @endif
            </div>

            <div class="mb-4">
                <h6 class="fw-bold text-dark">Instruksi Guru:</h6>
                <div class="text-secondary" style="white-space: pre-line; line-height: 1.6;">
                    {{ $tugas->deskripsi }}
                </div>
            </div>

            @if ($tugas->file_soal)
                <div class="border-top pt-3">
                    <h6 class="fw-semibold text-dark mb-2">Lampiran Berkas Soal:</h6>
                    <a href="{{ route('siswa.tugas.download-soal', $tugas) }}" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-2">
                        <i class="bi bi-download"></i>
                        <span>Unduh Lembar Soal ({{ $tugas->file_soal_name }})</span>
                    </a>
                </div>
            @endif
        </x-card>
    </div>

    <!-- Status & Form Pengumpulan Siswa -->
    <div class="col-lg-5">
        <!-- Card Nilai (Jika Sudah Dipublikasikan) -->
        @if ($tugas->is_nilai_published && $pengumpulan && $pengumpulan->nilai !== null)
            <div class="card border-success shadow-sm mb-4">
                <div class="card-header bg-success text-white fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-award-fill"></i> Nilai Tugas Anda
                </div>
                <div class="card-body text-center py-4">
                    @php
                        $val = (float) $pengumpulan->nilai;
                        $displayVal = (floor($val) == $val) ? (int)$val : number_format(round($val, 2), 2, '.', '');
                    @endphp
                    <div class="display-3 fw-bold text-success mb-1">{{ $displayVal }}</div>
                    <div class="text-muted small">Skala 0 - 100</div>

                    @if ($pengumpulan->catatan_guru)
                        <div class="mt-3 p-3 bg-light rounded text-start border">
                            <div class="small fw-bold text-dark mb-1">Catatan dari Guru:</div>
                            <div class="small text-muted" style="white-space: pre-line;">{{ $pengumpulan->catatan_guru }}</div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <x-card title="Pengumpulan Jawaban Anda">
            @if ($pengumpulan && $pengumpulan->sudahDikumpulkan())
                <div class="alert alert-success d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div>
                        <strong>Tugas Sudah Dikumpulkan!</strong>
                        <div class="small">Dikirim pada: {{ $pengumpulan->submitted_at->format('d M Y, H:i') }} WIB</div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold text-muted small">Berkas / Jawaban Terkirim:</label>
                    @if ($tugas->tipe_pengumpulan === 'file' && $pengumpulan->file_jawaban)
                        <div class="p-2 border rounded bg-light d-flex align-items-center justify-content-between">
                            <span class="small text-truncate" title="{{ $pengumpulan->file_jawaban_name }}"><i class="bi bi-file-earmark-check me-1"></i> {{ $pengumpulan->file_jawaban_name }}</span>
                            <a href="{{ route('siswa.tugas.download-jawaban', $tugas) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-download"></i> Unduh
                            </a>
                        </div>
                    @elseif ($tugas->tipe_pengumpulan === 'teks' && $pengumpulan->teks_jawaban)
                        <div class="p-3 border rounded bg-light small" style="white-space: pre-line;">
                            {{ $pengumpulan->teks_jawaban }}
                        </div>
                    @elseif ($tugas->tipe_pengumpulan === 'link_youtube' && $pengumpulan->link_youtube)
                        <div class="p-2 border rounded bg-light mb-2">
                            <a href="{{ $pengumpulan->link_youtube }}" target="_blank" rel="noopener noreferrer" class="small text-danger fw-semibold d-inline-flex align-items-center gap-1">
                                <i class="bi bi-youtube fs-5"></i> Buka Tautan Video YouTube
                            </a>
                        </div>
                    @endif
                </div>

                @if (!$tugas->isTerlambat() && !$pengumpulan->sudahDinilai())
                    <hr>
                    <p class="small text-muted">Ingin mengganti jawaban Anda sebelum batas waktu?</p>
                @endif
            @endif

            @if (!$tugas->isTerlambat() && (!$pengumpulan || !$pengumpulan->sudahDinilai()))
                <form action="{{ route('siswa.tugas.submit', $tugas) }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    @if ($tugas->tipe_pengumpulan === 'file')
                        <div class="mb-3">
                            <label for="file_jawaban" class="form-label fw-semibold">Unggah File Jawaban <span class="text-danger">*</span></label>
                            <input type="file" name="file_jawaban" id="file_jawaban" class="form-control @error('file_jawaban') is-invalid @enderror" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar,.txt,.jpg,.jpeg,.png" required>
                            <div class="form-text">Format: PDF, Word, Excel, PowerPoint, ZIP/RAR, atau Foto lembar jawaban (Maks. 20 MB).</div>
                            @error('file_jawaban')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @elseif ($tugas->tipe_pengumpulan === 'teks')
                        <div class="mb-3">
                            <label for="teks_jawaban" class="form-label fw-semibold">Ketikkan Teks Jawaban / Esai <span class="text-danger">*</span></label>
                            <textarea name="teks_jawaban" id="teks_jawaban" rows="8" class="form-control @error('teks_jawaban') is-invalid @enderror" placeholder="Tuliskan jawaban Anda di sini secara lengkap..." required>{{ old('teks_jawaban', $pengumpulan?->teks_jawaban) }}</textarea>
                            @error('teks_jawaban')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @elseif ($tugas->tipe_pengumpulan === 'link_youtube')
                        <div class="mb-3">
                            <label for="link_youtube" class="form-label fw-semibold">Tautan / Link Video YouTube <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-youtube text-danger"></i></span>
                                <input type="url" name="link_youtube" id="link_youtube" class="form-control @error('link_youtube') is-invalid @enderror" value="{{ old('link_youtube', $pengumpulan?->link_youtube) }}" placeholder="https://www.youtube.com/watch?v=..." required>
                            </div>
                            <div class="form-text">Pastikan video di YouTube dapat diakses publik atau unlisted.</div>
                            @error('link_youtube')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    <button type="submit" class="btn btn-primary w-100 mt-2">
                        <i class="bi bi-send-fill me-1"></i> {{ $pengumpulan && $pengumpulan->sudahDikumpulkan() ? 'Kirim Ulang Jawaban' : 'Kumpulkan Tugas Sekarang' }}
                    </button>
                </form>
            @elseif ($tugas->isTerlambat() && (!$pengumpulan || !$pengumpulan->sudahDikumpulkan()))
                <div class="alert alert-danger mb-0">
                    <i class="bi bi-x-circle me-1"></i> Batas waktu pengumpulan telah ditutup. Anda tidak dapat mengirimkan jawaban untuk tugas ini.
                </div>
            @endif
        </x-card>
    </div>
</div>
@endsection
