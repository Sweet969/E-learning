<?php

namespace App\Services;

use App\Models\JadwalPertemuan;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;

class GuruMapelService
{
    /**
     * Kartu ringkasan kelas & mata pelajaran yang diampu guru pada tahun ajaran tertentu.
     */
    public function buildCards(int $guruId, TahunAjaran $tahunAjaran): Collection
    {
        $pengajaranList = Pengajaran::with([
                'mataPelajaran',
                'kelas',
                'jadwalPertemuan' => fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
                    ->orderBy('tanggal')
                    ->orderBy('jam_mulai'),
            ])
            ->where('guru_id', $guruId)
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->get();

        $pengajaranIds = $pengajaranList->pluck('id');
        $kelasIds = $pengajaranList->pluck('kelas_id')->unique()->values();

        $siswaCountsByKelas = $kelasIds->isEmpty()
            ? collect()
            : SiswaKelas::whereIn('kelas_id', $kelasIds)
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->selectRaw('kelas_id, COUNT(*) as total')
                ->groupBy('kelas_id')
                ->pluck('total', 'kelas_id');

        $perluDinilaiCounts = $pengajaranIds->isEmpty()
            ? collect()
            : PengumpulanTugas::join('tugas', 'pengumpulan_tugas.tugas_id', '=', 'tugas.id')
                ->whereIn('tugas.pengajaran_id', $pengajaranIds)
                ->whereNull('tugas.deleted_at')
                ->whereNotNull('pengumpulan_tugas.submitted_at')
                ->whereNull('pengumpulan_tugas.nilai')
                ->selectRaw('tugas.pengajaran_id, COUNT(*) as total')
                ->groupBy('tugas.pengajaran_id')
                ->pluck('total', 'tugas.pengajaran_id');

        return $pengajaranList->map(function (Pengajaran $pengajaran) use ($siswaCountsByKelas, $perluDinilaiCounts) {
            $pertemuan = $pengajaran->jadwalPertemuan;
            $totalPertemuan = $pertemuan->count();
            $selesaiCount = $pertemuan->filter(fn(JadwalPertemuan $j) => $j->status === 'selesai')->count();
            $berikutnya = $pertemuan->first(fn(JadwalPertemuan $j) => in_array($j->status, ['berlangsung', 'terjadwal'], true));

            return [
                'pengajaran'          => $pengajaran,
                'color'               => $pengajaran->accent_color,
                'siswa_count'         => (int) ($siswaCountsByKelas[$pengajaran->kelas_id] ?? 0),
                'selesai_count'       => $selesaiCount,
                'total_pertemuan'     => $totalPertemuan,
                'progress_pct'        => $totalPertemuan > 0 ? (int) round(($selesaiCount / $totalPertemuan) * 100) : 0,
                'tugas_perlu_dinilai' => (int) ($perluDinilaiCounts[$pengajaran->id] ?? 0),
                'berikutnya'          => $berikutnya,
            ];
        })->values();
    }
}
