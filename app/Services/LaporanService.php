<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;

class LaporanService
{
    /**
     * Ambil data rekapitulasi absensi per siswa berdasarkan filter.
     */
    public function getRekapAbsensi(
        int $tahunAjaranId,
        ?int $kelasId = null,
        ?int $mapelId = null,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        // Ambil jadwal yang cocok dengan filter
        $jadwalQuery = JadwalPertemuan::whereHas('pengajaran', function ($q) use ($tahunAjaranId, $kelasId, $mapelId) {
            $q->where('tahun_ajaran_id', $tahunAjaranId);
            if ($kelasId) {
                $q->where('kelas_id', $kelasId);
            }
            if ($mapelId) {
                $q->where('mata_pelajaran_id', $mapelId);
            }
        });

        if ($tanggalMulai) {
            $jadwalQuery->whereDate('tanggal', '>=', $tanggalMulai);
        }
        if ($tanggalSelesai) {
            $jadwalQuery->whereDate('tanggal', '<=', $tanggalSelesai);
        }

        $jadwalIds = $jadwalQuery->pluck('id');
        $totalPertemuan = $jadwalIds->count();

        // Ambil daftar siswa
        $siswaQuery = User::siswa()->whereHas('siswaKelas', function ($q) use ($tahunAjaranId, $kelasId) {
            $q->where('tahun_ajaran_id', $tahunAjaranId);
            if ($kelasId) {
                $q->where('kelas_id', $kelasId);
            }
        })->with(['siswaKelas' => function ($q) use ($tahunAjaranId) {
            $q->where('tahun_ajaran_id', $tahunAjaranId)->with('kelas');
        }]);

        $siswaList = $siswaQuery->orderBy('name')->get();

        // Rekapitulasi per siswa
        $rekap = [];
        foreach ($siswaList as $siswa) {
            $hadir = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
                ->where('siswa_id', $siswa->id)
                ->where('status', 'hadir')
                ->count();

            $izin = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
                ->where('siswa_id', $siswa->id)
                ->where('status', 'izin')
                ->count();

            $sakit = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
                ->where('siswa_id', $siswa->id)
                ->where('status', 'sakit')
                ->count();

            $alpa = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
                ->where('siswa_id', $siswa->id)
                ->where('status', 'alpa')
                ->count();

            $totalTerdata = $hadir + $izin + $sakit + $alpa;
            $persen = $totalTerdata > 0 ? round(($hadir / $totalTerdata) * 100, 1) : 0;

            $kelasNama = $siswa->siswaKelas->first()?->kelas;
            $kelasLabel = $kelasNama ? "{$kelasNama->jenjang} {$kelasNama->tingkat} - {$kelasNama->nama}" : '—';

            $rekap[] = [
                'siswa'       => $siswa,
                'kelas'       => $kelasLabel,
                'hadir'       => $hadir,
                'izin'        => $izin,
                'sakit'       => $sakit,
                'alpa'        => $alpa,
                'total'       => $totalTerdata,
                'persentase'  => $persen,
            ];
        }

        return [
            'total_pertemuan' => $totalPertemuan,
            'rekap'           => $rekap,
        ];
    }
}
