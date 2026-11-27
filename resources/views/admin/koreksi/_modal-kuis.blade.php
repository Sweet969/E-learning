<div class="modal fade" id="modalKoreksiKuis{{ $item->id }}" tabindex="-1" aria-labelledby="modalKoreksiKuisLabel{{ $item->id }}" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('admin.koreksi.kuis.update', $item) }}" method="POST" class="modal-content admin-koreksi-form" data-domain="kuis_isian" data-target-id="{{ $item->id }}">
            @csrf
            <input type="hidden" name="idempotency_key" class="idempotency-key-input" value="">

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalKoreksiKuisLabel{{ $item->id }}">
                    <i class="bi bi-pencil-square text-warning me-1"></i> Koreksi Poin Kuis Esai
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 p-2 bg-light rounded border small">
                    <div class="text-secondary">Siswa:</div>
                    <div class="fw-bold">{{ $item->siswa->name }} ({{ $item->siswa->nip_nis ?? ($item->siswa->nisn ?? '-') }})</div>
                    <div class="text-secondary mt-1">Kuis:</div>
                    <div class="fw-semibold text-body">{{ $item->kuis?->judul ?? 'Kuis Tidak Ditemukan' }}</div>
                    <div class="text-secondary mt-1">Pertanyaan Soal:</div>
                    <div class="text-secondary mb-1" style="white-space: pre-line;">{{ \Illuminate\Support\Str::limit($item->soal->pertanyaan, 150) }}</div>
                    <div class="text-secondary">Jawaban Siswa:</div>
                    <div class="p-2 bg-white rounded border text-body fst-italic">{{ $item->teks_jawaban ?: '- Tidak ada teks jawaban -' }}</div>
                    <div class="text-secondary mt-1">Poin Saat Ini / Bobot Maks:</div>
                    <span class="badge bg-secondary-lt text-secondary fw-semibold">{{ $item->poin_diperoleh !== null ? number_format((float)$item->poin_diperoleh, 2) : 'Belum Dinilai' }} / {{ $item->soal->poin }} Poin</span>
                </div>

                <div class="mb-3">
                    <label for="poinKuis{{ $item->id }}" class="form-label required">Poin Baru (0 - {{ $item->soal->poin }})</label>
                    <input type="text" inputmode="decimal" name="poin" id="poinKuis{{ $item->id }}"
                           class="form-control text-center fw-bold nilai-input"
                           value="{{ old('poin', $item->poin_diperoleh) }}"
                           placeholder="0 - {{ $item->soal->poin }}" required>
                    <div class="form-hint">Mendukung desimal koma maupun titik, maksimal 2 angka di belakang koma.</div>
                </div>

                <div>
                    <label for="alasanKuis{{ $item->id }}" class="form-label required text-danger">Alasan Koreksi Admin (Min. 10 Karakter)</label>
                    <textarea name="alasan_koreksi" id="alasanKuis{{ $item->id }}" rows="3" class="form-control" minlength="10" placeholder="Tuliskan justifikasi koreksi poin administratif..." required>{{ old('alasan_koreksi') }}</textarea>
                    <div class="form-hint text-danger">Wajib diisi sebagai pertanggungjawaban audit akademik.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-warning submit-koreksi-btn">
                    <i class="bi bi-check-circle me-1"></i> Simpan Koreksi Admin
                </button>
            </div>
        </form>
    </div>
</div>
