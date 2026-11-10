<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\HasilKuis;
use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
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

    /**
     * Ambil data rekapitulasi nilai per siswa dalam satu kelas (tugas, kuis, harian, uts, uas, akhir).
     */
    public function getRekapNilaiKelas(int $tahunAjaranId, int $kelasId, ?int $pengajaranId = null): array
    {
        $kelas = Kelas::with(['tahunAjaran', 'waliKelas'])->find($kelasId);
        if (!$kelas) {
            return [];
        }

        $pengajaranQuery = Pengajaran::with(['mataPelajaran', 'guru'])
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('kelas_id', $kelasId);

        if ($pengajaranId) {
            $pengajaranQuery->where('id', $pengajaranId);
        }

        $pengajaranList = $pengajaranQuery->get();

        $siswaList = User::siswa()->whereHas('siswaKelas', function ($q) use ($tahunAjaranId, $kelasId) {
            $q->where('tahun_ajaran_id', $tahunAjaranId)
              ->where('kelas_id', $kelasId);
        })->orderBy('name')->get();

        $rekap = [];
        foreach ($siswaList as $siswa) {
            $mapelScores = [];

            foreach ($pengajaranList as $pengajaran) {
                // Rata-rata Tugas (yang sudah dipublish)
                $avgTugas = PengumpulanTugas::where('siswa_id', $siswa->id)
                    ->whereHas('tugas', fn($q) => $q->where('pengajaran_id', $pengajaran->id)->where('is_nilai_published', true))
                    ->whereNotNull('nilai')
                    ->avg('nilai');

                // Rata-rata Kuis (nilai attempt terbaik per kuis)
                $kuisIds = Kuis::where('pengajaran_id', $pengajaran->id)->pluck('id');
                $kuisScores = [];
                foreach ($kuisIds as $kId) {
                    $maxAttempt = HasilKuis::where('kuis_id', $kId)
                        ->where('siswa_id', $siswa->id)
                        ->whereNotNull('nilai')
                        ->max('nilai');
                    if ($maxAttempt !== null) {
                        $kuisScores[] = $maxAttempt;
                    }
                }
                $avgKuis = count($kuisScores) > 0 ? (array_sum($kuisScores) / count($kuisScores)) : null;

                // Nilai manual guru (harian, uts, uas, akhir)
                $nilaiRecords = Nilai::where('pengajaran_id', $pengajaran->id)
                    ->where('siswa_id', $siswa->id)
                    ->get()
                    ->keyBy('jenis');

                $nilaiHarian = $nilaiRecords->get('harian')?->nilai;
                $nilaiUts    = $nilaiRecords->get('uts')?->nilai;
                $nilaiUas    = $nilaiRecords->get('uas')?->nilai;
                $nilaiAkhir  = $nilaiRecords->get('akhir')?->nilai;

                if ($nilaiAkhir === null) {
                    $komponen = array_filter([$avgTugas, $avgKuis, $nilaiHarian, $nilaiUts, $nilaiUas], fn($v) => $v !== null);
                    if (count($komponen) > 0) {
                        $nilaiAkhir = round(array_sum($komponen) / count($komponen), 2);
                    }
                }

                $mapelScores[$pengajaran->id] = [
                    'pengajaran'  => $pengajaran,
                    'mapel_nama'  => $pengajaran->mataPelajaran->nama,
                    'avg_tugas'   => $avgTugas !== null ? round((float) $avgTugas, 2) : null,
                    'avg_kuis'    => $avgKuis !== null ? round((float) $avgKuis, 2) : null,
                    'harian'      => $nilaiHarian !== null ? (float) $nilaiHarian : null,
                    'uts'         => $nilaiUts !== null ? (float) $nilaiUts : null,
                    'uas'         => $nilaiUas !== null ? (float) $nilaiUas : null,
                    'akhir'       => $nilaiAkhir !== null ? (float) $nilaiAkhir : null,
                ];
            }

            $rekap[] = [
                'siswa'        => $siswa,
                'mapel_scores' => $mapelScores,
            ];
        }

        return [
            'kelas'          => $kelas,
            'pengajaranList' => $pengajaranList,
            'rekap'          => $rekap,
        ];
    }
}
