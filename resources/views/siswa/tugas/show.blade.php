@extends('layouts.app')

@section('title', 'Detail Tugas — ' . $tugas->judul)

@section('page-header')
@php
    $fromMapelId = request()->query('from') === 'mapel' && is_numeric(request()->query('mapel_id'))
        ? (int) request()->query('mapel_id')
        : null;
    $backUrl = $fromMapelId ? route('siswa.mapel.show', $fromMapelId) : route('siswa.tugas.index');
    $backLabel = $fromMapelId ? 'Kembali ke Ruang Mapel' : 'Kembali';
    $breadcrumbs = $fromMapelId
        ? [
            ['label' => 'Mapel Saya', 'url' => route('siswa.mapel.index')],
            ['label' => $tugas->pengajaran->mataPelajaran->nama, 'url' => $backUrl],
            ['label' => 'Detail Tugas', 'url' => ''],
        ]
        : [
            ['label' => 'Tugas Saya', 'url' => route('siswa.tugas.index')],
            ['label' => 'Detail Tugas', 'url' => ''],
        ];
@endphp
<x-page-header
    title="{{ $tugas->judul }}"
    subtitle="{{ $tugas->pengajaran->mataPelajaran->nama }} • Guru: {{ $tugas->pengajaran->guru->name }}"
    :breadcrumbs="$breadcrumbs"
>
    <x-slot:actions>
        <a href="{{ $backUrl }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> {{ $backLabel }}
        </a>
    </x-slot:actions>
</x-page-header>
@endsection

@section('content')
<div class="row row-cards">
    <!-- Informasi Tugas -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h3 class="card-title mb-0">Petunjuk &amp; Rincian Tugas</h3>
                <x-badge-tipe-tugas :tipe="$tugas->tipe_pengumpulan" />
            </div>
            <div class="card-body">
                <div class="p-3 bg-light rounded border mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="text-secondary small fw-semibold text-uppercase">Batas Waktu Pengumpulan:</span>
                    <span class="fw-bold {{ $tugas->isTerlambat() ? 'text-danger' : 'text-primary' }}">
                        {{ $tugas->batas_pengumpulan->locale('id')->translatedFormat('d F Y, H:i') }} WIB
                    </span>
                </div>
                @if ($tugas->isTerlambat())
                    <div class="text-danger small mb-3">
                        <i class="bi bi-exclamation-octagon me-1"></i> Batas waktu pengumpulan telah terlewati.
                    </div>
                @endif

                <h4 class="mb-2">Instruksi Guru</h4>
                <div class="text-body mb-4" style="white-space: pre-line; line-height: 1.65;">{{ $tugas->deskripsi }}</div>

                @if ($tugas->file_soal)
                    <div class="border-top pt-3">
                        <div class="small fw-semibold text-secondary mb-2">Lampiran Berkas Soal:</div>
                        <a href="{{ route('siswa.tugas.download-soal', $tugas) }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-download me-1"></i> Unduh Lembar Soal ({{ $tugas->file_soal_name }})
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Status & Form Pengumpulan Siswa -->
    <div class="col-lg-5">
        @if ($tugas->is_nilai_published && $pengumpulan && $pengumpulan->nilai !== null)
            <div class="card border-success mb-3">
                <div class="card-header bg-success text-white py-2">
                    <h3 class="card-title mb-0 text-white"><i class="bi bi-award-fill me-2"></i>Nilai Tugas Anda</h3>
                </div>
                <div class="card-body text-center">
                    @php
                        $val = (float) $pengumpulan->nilai;
                        $displayVal = (floor($val) == $val) ? (int)$val : number_format(round($val, 2), 2, '.', '');
                    @endphp
                    <div class="display-4 fw-bold text-success">{{ $displayVal }}</div>
                    <div class="text-secondary small">Skala 0 - 100</div>

                    @if ($pengumpulan->catatan_guru)
                        <div class="mt-3 p-3 bg-light rounded text-start border">
                            <div class="small fw-bold text-body mb-1">Catatan dari Guru:</div>
                            <div class="small text-secondary" style="white-space: pre-line;">{{ $pengumpulan->catatan_guru }}</div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-header py-2">
                <h3 class="card-title mb-0">Pengumpulan Jawaban Anda</h3>
            </div>
            <div class="card-body">
                @if ($pengumpulan && $pengumpulan->sudahDikumpulkan())
                    <div class="alert alert-success mb-3">
                        <div class="d-flex">
                            <div><i class="bi bi-check-circle-fill alert-icon me-2"></i></div>
                            <div>
                                <strong>Tugas Sudah Dikumpulkan</strong>
                                <div class="small">Dikirim pada: {{ $pengumpulan->submitted_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-secondary small">Berkas / Jawaban Terkirim:</label>
                        @if ($tugas->tipe_pengumpulan === 'file' && $pengumpulan->file_jawaban)
                            <div class="p-2 border rounded bg-light d-flex align-items-center justify-content-between gap-2">
                                <span class="small text-truncate" title="{{ $pengumpulan->file_jawaban_name }}">
                                    <i class="bi bi-file-earmark-check me-1"></i> {{ $pengumpulan->file_jawaban_name }}
                                </span>
                                <a href="{{ route('siswa.tugas.download-jawaban', $tugas) }}" class="btn btn-sm btn-outline-primary flex-shrink-0">
                                    <i class="bi bi-download me-1"></i> Unduh
                                </a>
                            </div>
                        @elseif ($tugas->tipe_pengumpulan === 'teks' && $pengumpulan->teks_jawaban)
                            <div class="p-3 border rounded bg-light small" style="white-space: pre-line;">{{ $pengumpulan->teks_jawaban }}</div>
                        @elseif ($tugas->tipe_pengumpulan === 'link_youtube' && $pengumpulan->link_youtube)
                            <div class="p-2 border rounded bg-light">
                                <a href="{{ $pengumpulan->link_youtube }}" target="_blank" rel="noopener noreferrer" class="small text-danger fw-semibold">
                                    <i class="bi bi-youtube me-1"></i> Buka Tautan Video YouTube
                                </a>
                            </div>
                        @endif
                    </div>

                    @if (!$tugas->isTerlambat() && !$pengumpulan->sudahDinilai())
                        <hr>
                        <p class="small text-secondary mb-2">Ingin mengganti jawaban Anda sebelum batas waktu?</p>
                    @endif
                @endif

                @if (!$tugas->isTerlambat() && (!$pengumpulan || !$pengumpulan->sudahDinilai()))
                    <form action="{{ route('siswa.tugas.submit', $tugas) }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        @if ($tugas->tipe_pengumpulan === 'file')
                            <div class="mb-3">
                                <label for="file_jawaban" class="form-label required">Unggah File Jawaban</label>
                                <input type="file" name="file_jawaban" id="file_jawaban" class="form-control @error('file_jawaban') is-invalid @enderror" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.rar,.txt,.jpg,.jpeg,.png" required>
                                <div class="form-hint">Format: PDF, Word, Excel, PowerPoint, ZIP/RAR, atau Foto lembar jawaban (Maks. 20 MB).</div>
                                @error('file_jawaban')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @elseif ($tugas->tipe_pengumpulan === 'teks')
                            <div class="mb-3">
                                <label for="teks_jawaban" class="form-label required">Ketikkan Teks Jawaban / Esai</label>
                                <textarea name="teks_jawaban" id="teks_jawaban" rows="8" class="form-control @error('teks_jawaban') is-invalid @enderror" placeholder="Tuliskan jawaban Anda secara lengkap..." required>{{ old('teks_jawaban', $pengumpulan?->teks_jawaban) }}</textarea>
                                @error('teks_jawaban')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @elseif ($tugas->tipe_pengumpulan === 'link_youtube')
                            <div class="mb-3">
                                <label for="link_youtube" class="form-label required">Tautan / Link Video YouTube</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-youtube text-danger"></i></span>
                                    <input type="url" name="link_youtube" id="link_youtube" class="form-control @error('link_youtube') is-invalid @enderror" value="{{ old('link_youtube', $pengumpulan?->link_youtube) }}" placeholder="https://www.youtube.com/watch?v=..." required>
                                </div>
                                <div class="form-hint">Pastikan video di YouTube dapat diakses publik atau unlisted.</div>
                                @error('link_youtube')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-send-fill me-1"></i> {{ $pengumpulan && $pengumpulan->sudahDikumpulkan() ? 'Kirim Ulang Jawaban' : 'Kumpulkan Tugas Sekarang' }}
                        </button>
                    </form>
                @elseif ($tugas->isTerlambat() && (!$pengumpulan || !$pengumpulan->sudahDikumpulkan()))
                    <div class="alert alert-danger mb-0">
                        <i class="bi bi-x-circle me-1"></i> Batas waktu pengumpulan telah ditutup. Anda tidak dapat mengirimkan jawaban lagi.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
