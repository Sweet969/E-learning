<div class="modal fade" id="modalKoreksiKuis{{ $item->id }}" tabindex="-1" aria-labelledby="modalKoreksiKuisLabel{{ $item->id }}" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('admin.koreksi.kuis.update', $item) }}" method="POST" class="modal-content admin-koreksi-form" data-domain="kuis_isian" data-target-id="{{ $item->id }}">
            @csrf
            <input type="hidden" name="idempotency_key" class="idempotency-key-input" value="">

            <div class="modal-header bg-warning bg-opacity-10">
                <h5 class="modal-title fs-6 fw-bold" id="modalKoreksiKuisLabel{{ $item->id }}">
                    <i class="bi bi-pencil-square text-warning me-1"></i> Koreksi Poin Kuis Esai
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 p-2 bg-light rounded border">
                    <div class="small text-muted">Siswa:</div>
                    <div class="fw-bold">{{ $item->siswa->name }} ({{ $item->siswa->nisn ?? 'No NISN' }})</div>
                    <div class="small text-muted mt-1">Kuis:</div>
                    <div class="fw-semibold text-dark">{{ $item->kuis?->judul ?? 'Kuis Tidak Ditemukan' }}</div>
                    <div class="small text-muted mt-1">Pertanyaan Soal:</div>
                    <div class="small text-secondary mb-1" style="white-space: pre-line;">{{ \Illuminate\Support\Str::limit($item->soal->pertanyaan, 150) }}</div>
                    <div class="small text-muted">Jawaban Siswa:</div>
                    <div class="p-2 bg-white rounded border small text-dark fst-italic">{{ $item->teks_jawaban ?: '- Tidak ada teks jawaban -' }}</div>
                    <div class="small text-muted mt-1">Poin Saat Ini / Bobot Maks:</div>
                    <span class="badge bg-secondary fs-6">{{ $item->poin_diperoleh !== null ? number_format((float)$item->poin_diperoleh, 2) : 'Belum Dinilai' }} / {{ $item->soal->poin }} Poin</span>
                </div>

                <div class="mb-3">
                    <label for="poinKuis{{ $item->id }}" class="form-label fw-semibold small">Poin Baru (0 - {{ $item->soal->poin }}): <span class="text-danger">*</span></label>
                    <input type="text" inputmode="decimal" name="poin" id="poinKuis{{ $item->id }}"
                           class="form-control text-center fw-bold nilai-input"
                           value="{{ old('poin', $item->poin_diperoleh) }}"
                           placeholder="0 - {{ $item->soal->poin }}" required>
                    <div class="form-text" style="font-size: 11px;">Mendukung desimal koma maupun titik, maksimal 2 angka di belakang koma.</div>
                </div>

                <div class="mb-3">
                    <label for="alasanKuis{{ $item->id }}" class="form-label fw-semibold small text-danger">Alasan Koreksi Admin (Wajib Min 10 Karakter): <span class="text-danger">*</span></label>
                    <textarea name="alasan_koreksi" id="alasanKuis{{ $item->id }}" rows="3" class="form-control border-danger border-opacity-50" minlength="10" placeholder="Tuliskan justifikasi koreksi poin administratif (minimal 10 karakter)..." required>{{ old('alasan_koreksi') }}</textarea>
                    <div class="form-text text-danger" style="font-size: 11px;">*Wajib diisi sebagai pertanggungjawaban audit akademik yayasan.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-warning fw-semibold submit-koreksi-btn">
                    <i class="bi bi-check-circle me-1"></i> Simpan Koreksi Admin
                </button>
            </div>
        </form>
    </div>
</div>
