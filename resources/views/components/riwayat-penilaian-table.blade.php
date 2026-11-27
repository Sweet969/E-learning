@props(['riwayat', 'targetTitle' => ''])

<div class="riwayat-penilaian-wrapper">
    @if (!empty($targetTitle))
        <div class="mb-3 p-2 bg-light rounded border">
            <span class="text-secondary small fw-semibold">Target Penilaian:</span>
            <div class="fw-bold text-body">{{ $targetTitle }}</div>
        </div>
    @endif

    @if ($riwayat->isEmpty())
        <x-empty-state
            icon="bi-clock-history"
            title="Belum ada riwayat perubahan nilai"
            subtitle="Perubahan nilai pertama kali akan dicatat secara otomatis."
        />
    @else
        <div class="table-responsive">
            <table class="table table-vcenter table-bordered table-sm table-hover mb-0">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 60px;">Rev</th>
                        <th style="width: 140px;">Waktu Efektif</th>
                        <th>Aktor &amp; Peran</th>
                        <th class="text-center" style="width: 140px;">Perubahan Nilai</th>
                        <th>Catatan / Alasan Koreksi</th>
                        <th class="text-center" style="width: 120px;">Tipe Aksi</th>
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
                                <small class="text-secondary">WIB</small>
                            </td>
                            <td>
                                <div class="fw-semibold text-body">{{ $item->actor_name_snapshot }}</div>
                                @if ($isRoleAdmin)
                                    <span class="badge bg-danger-lt text-danger text-uppercase">Admin</span>
                                @else
                                    <span class="badge bg-primary-lt text-primary text-uppercase">Guru Pengampu</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($sebelum === null)
                                    <span class="text-secondary fst-italic">Awal</span>
                                @else
                                    <span class="text-secondary fw-semibold">{{ number_format((float)$sebelum, 2) }}</span>
                                @endif
                                <i class="bi bi-arrow-right mx-1 text-secondary"></i>
                                <span class="fw-bold text-success">{{ number_format((float)$sesudah, 2) }}</span>
                            </td>
                            <td>
                                @if ($item->alasan_koreksi)
                                    <div class="mb-1">
                                        <span class="badge bg-warning-lt text-warning me-1">Alasan Koreksi:</span>
                                        <span class="fw-semibold text-body">{{ $item->alasan_koreksi }}</span>
                                    </div>
                                @endif
                                @if ($item->catatan_sesudah)
                                    <div class="text-secondary small">
                                        <em>Catatan: {{ $item->catatan_sesudah }}</em>
                                    </div>
                                @endif
                                @if (!$item->alasan_koreksi && !$item->catatan_sesudah)
                                    <span class="text-secondary small fst-italic">- Tidak ada catatan tambahan -</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($item->tipe_aksi === 'penilaian_awal')
                                    <span class="badge bg-info-lt text-info">Penilaian Awal</span>
                                @elseif ($item->tipe_aksi === 'revisi_guru')
                                    <span class="badge bg-primary-lt text-primary">Revisi Guru</span>
                                @elseif ($item->tipe_aksi === 'koreksi_admin')
                                    <span class="badge bg-danger-lt text-danger">Koreksi Admin</span>
                                @else
                                    <span class="badge bg-secondary-lt text-secondary">{{ $item->tipe_aksi }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
