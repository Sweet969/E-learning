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
        $tahunAjaran = TahunAjaran::find($tahunAjaranId);
        if (!$tahunAjaran) {
            return [
                'total_pertemuan' => 0,
                'rekap'           => [],
            ];
        }

        $today = now()->toDateString();

        // 1. Ambil jadwal pertemuan yang memenuhi syarat:
        // - Berstatus 'dikonfirmasi' (pertemuan draft & dibatalkan tidak dihitung)
        // - Tanggal pelaksanaan tidak di masa depan (tanggal <= today)
        // - Sesuai dengan tahun ajaran, kelas, dan mata pelajaran
        // - Berada dalam rentang periode tahun ajaran / semester
        $jadwalQuery = JadwalPertemuan::where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
            ->whereDate('tanggal', '<=', $today)
            ->whereHas('pengajaran', function ($q) use ($tahunAjaranId, $kelasId, $mapelId) {
                $q->where('tahun_ajaran_id', $tahunAjaranId);
                if ($kelasId) {
                    $q->where('kelas_id', $kelasId);
                }
                if ($mapelId) {
                    $q->where('mata_pelajaran_id', $mapelId);
                }
            });

        // Batas periode tahun ajaran (semester) yang dipilih
        if ($tahunAjaran->tanggal_mulai) {
            $jadwalQuery->whereDate('tanggal', '>=', $tahunAjaran->tanggal_mulai->format('Y-m-d'));
        }
        if ($tahunAjaran->tanggal_selesai) {
            $jadwalQuery->whereDate('tanggal', '<=', $tahunAjaran->tanggal_selesai->format('Y-m-d'));
        }

        // Filter rentang tanggal dari request jika diisi
        if ($tanggalMulai) {
            $jadwalQuery->whereDate('tanggal', '>=', $tanggalMulai);
        }
        if ($tanggalSelesai) {
            $jadwalQuery->whereDate('tanggal', '<=', $tanggalSelesai);
        }

        $jadwalIds = $jadwalQuery->pluck('id');
        $totalPertemuan = $jadwalIds->count();

        // 2. Ambil daftar siswa pada tahun ajaran dan kelas yang dipilih
        $siswaQuery = User::siswa()->whereHas('siswaKelas', function ($q) use ($tahunAjaranId, $kelasId) {
            $q->where('tahun_ajaran_id', $tahunAjaranId);
            if ($kelasId) {
                $q->where('kelas_id', $kelasId);
            }
        })->with(['siswaKelas' => function ($q) use ($tahunAjaranId, $kelasId) {
            $q->where('tahun_ajaran_id', $tahunAjaranId);
            if ($kelasId) {
                $q->where('kelas_id', $kelasId);
            }
            $q->with('kelas');
        }]);

        $siswaList = $siswaQuery->orderBy('name')->get();

        // 3. Agregasi SQL absensi untuk seluruh siswa (menghilangkan N+1 query)
        $absensiStats = collect();
        if ($jadwalIds->isNotEmpty() && $siswaList->isNotEmpty()) {
            $absensiStats = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
                ->whereIn('siswa_id', $siswaList->pluck('id'))
                ->selectRaw("
                    siswa_id,
                    SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
                    SUM(CASE WHEN status = 'izin'  THEN 1 ELSE 0 END) as izin,
                    SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit,
                    SUM(CASE WHEN status = 'alpa'  THEN 1 ELSE 0 END) as alpa
                ")
                ->groupBy('siswa_id')
                ->get()
                ->keyBy('siswa_id');
        }

        // 4. Rekapitulasi per siswa
        $rekap = [];
        foreach ($siswaList as $siswa) {
            $stat = $absensiStats->get($siswa->id);

            $hadir = (int) ($stat?->hadir ?? 0);
            $izin  = (int) ($stat?->izin ?? 0);
            $sakit = (int) ($stat?->sakit ?? 0);
            $alpa  = (int) ($stat?->alpa ?? 0);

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
