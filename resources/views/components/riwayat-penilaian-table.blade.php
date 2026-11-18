@props(['riwayat', 'targetTitle' => ''])

<div class="riwayat-penilaian-wrapper">
    @if (!empty($targetTitle))
        <div class="mb-3 p-2 bg-light rounded border">
            <span class="text-muted small fw-semibold">Target Penilaian:</span>
            <div class="fw-bold text-dark">{{ $targetTitle }}</div>
        </div>
    @endif

    @if ($riwayat->isEmpty())
        <div class="text-center py-4 text-muted">
            <i class="bi bi-clock-history fs-3 d-block mb-2"></i>
            <div>Belum ada riwayat perubahan nilai untuk target ini.</div>
            <div class="small">Perubahan nilai pertama kali akan dicatat secara otomatis.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-bordered table-sm table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 60px;">Rev</th>
                        <th style="width: 140px;">Waktu Efektif</th>
                        <th>Aktor & Peran</th>
                        <th class="text-center" style="width: 130px;">Perubahan Nilai</th>
                        <th>Catatan / Alasan Koreksi</th>
                        <th class="text-center" style="width: 110px;">Tipe Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riwayat as $item)
                        @php
                            $isKuis = isset($item->poin_sesudah);
                            $sebelum = $isKuis ? $item->poin_sebelum : $item->nilai_sebelum;
                            $sesudah = $isKuis ? $item->poin_sesudah : $item->nilai_sesudah;
                            $isRoleAdmin = $item->actor_role_at_action === 'admin';
                        @endphp
                        <tr>
                            <td class="text-center fw-bold">#{{ $item->revisi_ke }}</td>
                            <td>
                                <div>{{ $item->waktu_efektif ? $item->waktu_efektif->format('d/m/Y H:i') : '-' }}</div>
                                <small class="text-muted" style="font-size: 11px;">WIB (Server)</small>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $item->actor_name_snapshot }}</div>
                                @if ($isRoleAdmin)
                                    <span class="badge bg-danger text-uppercase" style="font-size: 10px;">Admin Yayasan</span>
                                @else
                                    <span class="badge bg-primary text-uppercase" style="font-size: 10px;">Guru Pengampu</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($sebelum === null)
                                    <span class="text-muted fst-italic">Awal</span>
                                @else
                                    <span class="text-secondary fw-semibold">{{ number_format((float)$sebelum, 2) }}</span>
                                @endif
                                <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                <span class="fw-bold text-success">{{ number_format((float)$sesudah, 2) }}</span>
                            </td>
                            <td>
                                @if ($item->alasan_koreksi)
                                    <div class="mb-1">
                                        <span class="badge bg-warning text-dark me-1" style="font-size: 10px;">Alasan Koreksi:</span>
                                        <span class="fw-semibold text-dark">{{ $item->alasan_koreksi }}</span>
                                    </div>
                                @endif
                                @if ($item->catatan_sesudah)
                                    <div class="text-muted small">
                                        <em>Catatan: {{ $item->catatan_sesudah }}</em>
                                    </div>
                                @endif
                                @if (!$item->alasan_koreksi && !$item->catatan_sesudah)
                                    <span class="text-muted small fst-italic">- Tidak ada catatan tambahan -</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($item->tipe_aksi === 'penilaian_awal')
                                    <span class="badge bg-info text-dark" style="font-size: 11px;">Penilaian Awal</span>
                                @elseif ($item->tipe_aksi === 'revisi_guru')
                                    <span class="badge bg-primary" style="font-size: 11px;">Revisi Guru</span>
                                @elseif ($item->tipe_aksi === 'koreksi_admin')
                                    <span class="badge bg-danger" style="font-size: 11px;">Koreksi Admin</span>
                                @else
                                    <span class="badge bg-secondary" style="font-size: 11px;">{{ $item->tipe_aksi }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
