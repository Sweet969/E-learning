<div class="modal fade" id="modalRiwayat{{ $domain }}_{{ $item->id }}" tabindex="-1" aria-labelledby="modalRiwayatLabel{{ $domain }}_{{ $item->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fs-6 fw-bold" id="modalRiwayatLabel{{ $domain }}_{{ $item->id }}">
                    <i class="bi bi-clock-history text-primary me-1"></i> Linimasa Riwayat Penilaian
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                @php
                    $riwayatCollection = $item->riwayatPenilaian;
                    $title = ($domain === 'tugas')
                        ? 'Tugas: ' . ($item->tugas?->judul ?? 'Tugas Tidak Ditemukan') . ' — Siswa: ' . ($item->siswa?->name ?? 'Siswa')
                        : 'Kuis: ' . ($item->kuis?->judul ?? 'Kuis Tidak Ditemukan') . ' — Siswa: ' . ($item->siswa?->name ?? 'Siswa');
                @endphp

                <x-riwayat-penilaian-table :riwayat="$riwayatCollection" :targetTitle="$title" />
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
