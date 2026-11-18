<div class="modal fade" id="modalKoreksiTugas{{ $item->id }}" tabindex="-1" aria-labelledby="modalKoreksiTugasLabel{{ $item->id }}" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('admin.koreksi.tugas.update', $item) }}" method="POST" class="modal-content admin-koreksi-form" data-domain="tugas" data-target-id="{{ $item->id }}">
            @csrf
            <input type="hidden" name="idempotency_key" class="idempotency-key-input" value="">

            <div class="modal-header bg-warning bg-opacity-10">
                <h5 class="modal-title fs-6 fw-bold" id="modalKoreksiTugasLabel{{ $item->id }}">
                    <i class="bi bi-pencil-square text-warning me-1"></i> Koreksi Nilai Tugas
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 p-2 bg-light rounded border">
                    <div class="small text-muted">Siswa:</div>
                    <div class="fw-bold">{{ $item->siswa->name }} ({{ $item->siswa->nisn ?? 'No NISN' }})</div>
                    <div class="small text-muted mt-1">Tugas:</div>
                    <div class="fw-semibold text-dark">{{ $item->tugas?->judul ?? 'Tugas Tidak Ditemukan' }}</div>
                    <div class="small text-muted mt-1">Nilai Saat Ini:</div>
                    <span class="badge bg-secondary fs-6">{{ $item->nilai !== null ? number_format((float)$item->nilai, 2) : 'Belum Dinilai' }}</span>
                </div>

                <div class="mb-3">
                    <label for="nilaiTugas{{ $item->id }}" class="form-label fw-semibold small">Nilai Baru (0 - 100): <span class="text-danger">*</span></label>
                    <input type="text" inputmode="decimal" name="nilai" id="nilaiTugas{{ $item->id }}"
                           class="form-control text-center fw-bold nilai-input"
                           value="{{ old('nilai', $item->nilai) }}"
                           placeholder="Contoh: 85.50" required>
                    <div class="form-text" style="font-size: 11px;">Mendukung desimal koma maupun titik, maksimal 2 angka di belakang koma.</div>
                </div>

                <div class="mb-3">
                    <label for="catatanTugas{{ $item->id }}" class="form-label fw-semibold small">Catatan Guru / Evaluasi:</label>
                    <textarea name="catatan_guru" id="catatanTugas{{ $item->id }}" rows="2" class="form-control" placeholder="Catatan evaluasi tambahan (opsional)">{{ old('catatan_guru', $item->catatan_guru) }}</textarea>
                </div>

                <div class="mb-3">
                    <label for="alasanTugas{{ $item->id }}" class="form-label fw-semibold small text-danger">Alasan Koreksi Admin (Wajib Min 10 Karakter): <span class="text-danger">*</span></label>
                    <textarea name="alasan_koreksi" id="alasanTugas{{ $item->id }}" rows="3" class="form-control border-danger border-opacity-50" minlength="10" placeholder="Tuliskan justifikasi koreksi nilai administratif (minimal 10 karakter)..." required>{{ old('alasan_koreksi') }}</textarea>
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
