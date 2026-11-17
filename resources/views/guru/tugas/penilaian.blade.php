@extends('layouts.app')

@section('title', 'Penilaian Tugas — ' . $tugas->judul)

@section('content')
<x-breadcrumb :items="[
    ['label' => 'Tugas Siswa', 'url' => route('guru.tugas.index')],
    ['label' => 'Penilaian Tugas', 'url' => '']
]" />

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Penilaian & Koreksi Tugas</h4>
        <div class="text-muted small">
            <strong>{{ $tugas->judul }}</strong> &bull; Kelas {{ $tugas->pengajaran->kelas->nama_lengkap }} ({{ $tugas->pengajaran->mataPelajaran->nama }})
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        @if ($tugas->is_nilai_published)
            <span class="badge bg-success py-2 px-3 fs-6 d-inline-flex align-items-center gap-1">
                <i class="bi bi-eye"></i> Nilai Sudah Dipublikasikan
            </span>
            <form action="{{ route('guru.tugas.unpublish', $tugas) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin membatalkan publikasi nilai? Siswa tidak akan dapat melihat nilai lagi.')">
                    <i class="bi bi-eye-slash me-1"></i> Batalkan Publikasi
                </button>
            </form>
        @else
            @if ($canPublish)
                <form action="{{ route('guru.tugas.publish', $tugas) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-send-check me-1"></i> Publikasikan Nilai ke Siswa
                    </button>
                </form>
            @else
                <button type="button" class="btn btn-secondary" disabled title="Semua siswa yang mengumpulkan harus dinilai terlebih dahulu">
                    <i class="bi bi-lock me-1"></i> Publikasikan Nilai
                </button>
                <div class="text-muted small" style="font-size: 11px;">*Nilai dapat dipublikasikan setelah semua kiriman dinilai.</div>
            @endif
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border p-3 bg-white h-100">
            <div class="text-muted small text-uppercase fw-semibold">Tipe Pengumpulan</div>
            <div class="mt-1"><x-badge-tipe-tugas :tipe="$tugas->tipe_pengumpulan" /></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border p-3 bg-white h-100">
            <div class="text-muted small text-uppercase fw-semibold">Batas Waktu</div>
            <div class="mt-1 fw-bold text-dark">{{ $tugas->batas_pengumpulan->format('d M Y, H:i') }} WIB</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border p-3 bg-white h-100">
            <div class="text-muted small text-uppercase fw-semibold">Jumlah Siswa Kelas</div>
            <div class="mt-1 fs-5 fw-bold text-dark">{{ $siswaList->count() }} Siswa</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border p-3 bg-white h-100">
            <div class="text-muted small text-uppercase fw-semibold">Total Mengumpulkan</div>
            <div class="mt-1 fs-5 fw-bold text-primary">{{ $pengumpulanList->count() }} Siswa</div>
        </div>
    </div>
</div>

<x-card title="Daftar Siswa & Nilai">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 40px;">No</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Status Pengumpulan</th>
                    <th>Waktu Kirim</th>
                    <th>Jawaban Siswa</th>
                    <th style="width: 120px;" class="text-center">Nilai</th>
                    <th>Catatan Guru</th>
                    <th style="width: 100px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($siswaList as $s)
                    @php
                        $p = $pengumpulanList->get($s->id);
                        $isTerlambat = $p && $p->submitted_at && $p->submitted_at->greaterThan($tugas->batas_pengumpulan);
                    @endphp
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td><code>{{ $s->nip_nis }}</code></td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $s->name }}</div>
                        </td>
                        <td>
                            @if ($p && $p->sudahDikumpulkan())
                                <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-check-circle"></i> Sudah Mengumpulkan
                                </span>
                                @if ($isTerlambat)
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle d-block mt-1 text-center" style="font-size: 10px;">Terlambat</span>
                                @endif
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                    Belum Mengumpulkan
                                </span>
                            @endif
                        </td>
                        <td>
                            @if ($p && $p->submitted_at)
                                <div class="small">{{ $p->submitted_at->format('d M Y') }}</div>
                                <div class="text-muted" style="font-size: 11px;">{{ $p->submitted_at->format('H:i') }} WIB</div>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if ($p && $p->sudahDikumpulkan())
                                @if ($tugas->tipe_pengumpulan === 'file' && $p->file_jawaban)
                                    <a href="{{ route('guru.tugas.download-jawaban', [$tugas, $p]) }}" class="btn btn-sm btn-outline-primary py-0 px-2 d-inline-flex align-items-center gap-1" style="font-size: 12px;">
                                        <i class="bi bi-download"></i> Unduh Berkas
                                    </a>
                                @elseif ($tugas->tipe_pengumpulan === 'teks' && $p->teks_jawaban)
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 12px;" data-bs-toggle="modal" data-bs-target="#modalTeks{{ $p->id }}">
                                        <i class="bi bi-file-text me-1"></i> Baca Jawaban
                                    </button>

                                    <!-- Modal Teks -->
                                    <div class="modal fade" id="modalTeks{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Jawaban: {{ $s->name }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="p-3 bg-light rounded" style="white-space: pre-line;">{{ $p->teks_jawaban }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @elseif ($tugas->tipe_pengumpulan === 'link_youtube' && $p->link_youtube)
                                    <a href="{{ $p->link_youtube }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger py-0 px-2 d-inline-flex align-items-center gap-1" style="font-size: 12px;">
                                        <i class="bi bi-youtube"></i> Tonton Video
                                    </a>
                                @endif
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($p && $p->nilai !== null)
                                @php
                                    $numBadge = (float) $p->nilai;
                                    $displayBadge = (floor($numBadge) == $numBadge) ? (int)$numBadge : number_format(round($numBadge, 2), 2, '.', '');
                                @endphp
                                <span class="badge bg-primary fs-6">{{ $displayBadge }}</span>
                            @elseif ($p && $p->sudahDikumpulkan())
                                <span class="badge bg-warning text-dark">Belum Dinilai</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <div class="small text-muted text-truncate" style="max-width: 180px;">
                                {{ $p?->catatan_guru ?: '-' }}
                            </div>
                        </td>
                        <td class="text-center">
                            @if ($p && $p->sudahDikumpulkan())
                                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalNilai{{ $p->id }}">
                                    <i class="bi bi-pencil-square me-1"></i> Nilai
                                </button>

                                <!-- Modal Nilai -->
                                <div class="modal fade" id="modalNilai{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form action="{{ route('guru.tugas.nilai', [$tugas, $p]) }}" method="POST">
                                                @csrf
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Penilaian: {{ $s->name }}</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    @php
                                                        $rawVal = old('nilai', $p->nilai);
                                                        $fmtVal = $rawVal;
                                                        if ($rawVal !== null && $rawVal !== '' && is_numeric(str_replace(',', '.', (string)$rawVal))) {
                                                            $num = (float) str_replace(',', '.', (string)$rawVal);
                                                            $fmtVal = (floor($num) == $num) ? (int)$num : number_format(round($num, 2), 2, '.', '');
                                                        }
                                                    @endphp
                                                    <div class="mb-3">
                                                        <label for="nilai_{{ $p->id }}" class="form-label fw-semibold">Nilai (0 - 100) <span class="text-danger">*</span></label>
                                                        <input type="text" inputmode="decimal" name="nilai" id="nilai_{{ $p->id }}" class="form-control fw-bold nilai-input" value="{{ $fmtVal }}" placeholder="0 - 100" autocomplete="off" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="catatan_{{ $p->id }}" class="form-label fw-semibold">Catatan / Umpan Balik Guru</label>
                                                        <textarea name="catatan_guru" id="catatan_{{ $p->id }}" rows="3" class="form-control" placeholder="Tuliskan evaluasi atau koreksi untuk siswa...">{{ old('catatan_guru', $p->catatan_guru) }}</textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-primary">Simpan Nilai</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-card>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.nilai-input').forEach(function(input) {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9.,]/g, '');
        });
    });
});
</script>
@endpush
@endsection
