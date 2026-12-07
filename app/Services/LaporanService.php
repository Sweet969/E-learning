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
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

class LaporanService
{
    /**
     * Ambil data rekapitulasi absensi per siswa berdasarkan filter.
     *
     * @param int $tahunAjaranId
     * @param int|null $kelasId
     * @param int|null $mapelId
     * @param string|null $tanggalMulai
     * @param string|null $tanggalSelesai
     * @param int|null $pengajaranId
     * @param int|null $guruId
     * @param int|null $perPage
     * @param int|null $page
     * @return array
     */
    public function getRekapAbsensi(
        int $tahunAjaranId,
        ?int $kelasId = null,
        ?int $mapelId = null,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null,
        ?int $pengajaranId = null,
        ?int $guruId = null,
        ?int $perPage = null,
        ?int $page = null
    ): array {
        $tahunAjaran = TahunAjaran::find($tahunAjaranId);
        if (!$tahunAjaran) {
            return [
                'total_pertemuan' => 0,
                'rekap'           => $perPage !== null ? new LengthAwarePaginator([], 0, $perPage, 1) : [],
            ];
        }

        if ($pengajaranId !== null) {
            $pengajaran = Pengajaran::find($pengajaranId);
            if (!$pengajaran) {
                return [
                    'total_pertemuan' => 0,
                    'rekap'           => $perPage !== null ? new LengthAwarePaginator([], 0, $perPage, 1) : [],
                ];
            }

            // Validasi bahwa record pengajaran cocok dengan tahun ajaran
            if ((int) $pengajaran->tahun_ajaran_id !== (int) $tahunAjaranId) {
                return [
                    'total_pertemuan' => 0,
                    'rekap'           => $perPage !== null ? new LengthAwarePaginator([], 0, $perPage, 1) : [],
                ];
            }

            // Validasi kecocokan guru_id jika diberikan
            if ($guruId !== null && (int) $pengajaran->guru_id !== (int) $guruId) {
                return [
                    'total_pertemuan' => 0,
                    'rekap'           => $perPage !== null ? new LengthAwarePaginator([], 0, $perPage, 1) : [],
                ];
            }

            // Validasi kecocokan kelas_id jika diberikan
            if ($kelasId !== null && (int) $pengajaran->kelas_id !== (int) $kelasId) {
                return [
                    'total_pertemuan' => 0,
                    'rekap'           => $perPage !== null ? new LengthAwarePaginator([], 0, $perPage, 1) : [],
                ];
            }

            // Validasi kecocokan mata_pelajaran_id jika diberikan
            if ($mapelId !== null && (int) $pengajaran->mata_pelajaran_id !== (int) $mapelId) {
                return [
                    'total_pertemuan' => 0,
                    'rekap'           => $perPage !== null ? new LengthAwarePaginator([], 0, $perPage, 1) : [],
                ];
            }

            // Pastikan parameter kelas, mapel, dan guru selalu sinkron dengan pengajaran terpilih
            $kelasId = (int) $pengajaran->kelas_id;
            $mapelId = (int) $pengajaran->mata_pelajaran_id;
            $guruId  = (int) $pengajaran->guru_id;
        }

        $today = now()->toDateString();

        // 1. Ambil jadwal pertemuan yang memenuhi syarat:
        // - Berstatus 'dikonfirmasi' (pertemuan draft & dibatalkan tidak dihitung)
        // - Tanggal pelaksanaan tidak di masa depan (tanggal <= today)
        // - Sesuai dengan tahun ajaran, kelas, dan mata pelajaran
        // - Sesuai dengan pengajaran dan guru pengampu (jika disaring)
        // - Berada dalam rentang periode tahun ajaran / semester
        $jadwalQuery = JadwalPertemuan::where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
            ->where('tanggal', '<=', $today)
            ->whereHas('pengajaran', function ($q) use ($tahunAjaranId, $kelasId, $mapelId, $pengajaranId, $guruId) {
                $q->where('tahun_ajaran_id', $tahunAjaranId);
                if ($kelasId) {
                    $q->where('kelas_id', $kelasId);
                }
                if ($mapelId) {
                    $q->where('mata_pelajaran_id', $mapelId);
                }
                if ($pengajaranId) {
                    $q->where('id', $pengajaranId);
                }
                if ($guruId) {
                    $q->where('guru_id', $guruId);
                }
            });

        // Batas periode tahun ajaran (semester) yang dipilih
        if ($tahunAjaran->tanggal_mulai) {
            $jadwalQuery->where('tanggal', '>=', $tahunAjaran->tanggal_mulai->format('Y-m-d'));
        }
        if ($tahunAjaran->tanggal_selesai) {
            $jadwalQuery->where('tanggal', '<=', $tahunAjaran->tanggal_selesai->format('Y-m-d'));
        }

        // Filter rentang tanggal dari request jika diisi
        if ($tanggalMulai) {
            $jadwalQuery->where('tanggal', '>=', $tanggalMulai);
        }
        if ($tanggalSelesai) {
            $jadwalQuery->where('tanggal', '<=', $tanggalSelesai);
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

        $currentPage = max((int) ($page ?? 1), 1);

        if ($perPage !== null) {
            $paginatedSiswa = $siswaQuery
                ->orderBy('name')
                ->orderBy('nip_nis')
                ->orderBy('id')
                ->paginate($perPage, ['*'], 'page', $currentPage);

            $siswaList = collect($paginatedSiswa->items());
            $totalSiswa = $paginatedSiswa->total();
        } else {
            $siswaList = $siswaQuery
                ->orderBy('name')
                ->orderBy('nip_nis')
                ->orderBy('id')
                ->get();
            $totalSiswa = $siswaList->count();
        }

        // 3. Agregasi SQL absensi untuk seluruh siswa (menghilangkan N+1 query)
        // Jika dipaginasi, agregasi SQL HANYA dibatasi pada siswa di halaman aktif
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

        if ($perPage !== null) {
            $rekapResult = new LengthAwarePaginator(
                $rekap,
                $totalSiswa,
                $perPage,
                $currentPage,
                [
                    'path'  => request()->url(),
                    'query' => request()->query(),
                ]
            );
        } else {
            $rekapResult = $rekap;
        }

        return [
            'total_pertemuan' => $totalPertemuan,
            'rekap'           => $rekapResult,
        ];
    }

    /**
     * Ambil data rekapitulasi nilai per siswa dalam satu kelas (tugas, kuis, harian, uts, uas, akhir).
     * Mendukung penyaringan per siswa (siswa_id) dan memfilter hanya tugas/kuis yang sudah dipublikasikan.
     */
    public function getRekapNilaiKelas(int $tahunAjaranId, int $kelasId, ?int $pengajaranId = null, ?int $siswaId = null): array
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

        $siswaQuery = User::siswa()->whereHas('siswaKelas', function ($q) use ($tahunAjaranId, $kelasId) {
            $q->where('tahun_ajaran_id', $tahunAjaranId)
              ->where('kelas_id', $kelasId);
        });

        if ($siswaId !== null) {
            $siswaQuery->where('id', $siswaId);
        }

        $siswaList = $siswaQuery->orderBy('name')->orderBy('nip_nis')->orderBy('id')->get();

        $rekap = [];
        $penilaianPolicy = app(PenilaianPolicyService::class);
        $weights = $penilaianPolicy->weightsFor($tahunAjaranId);
        foreach ($siswaList as $siswa) {
            $mapelScores = [];

            foreach ($pengajaranList as $pengajaran) {
                // Rata-rata Tugas (hanya yang sudah dipublish dan dinilai)
                $avgTugas = PengumpulanTugas::where('siswa_id', $siswa->id)
                    ->whereHas('tugas', fn($q) => $q->where('pengajaran_id', $pengajaran->id)->where('is_nilai_published', true))
                    ->whereNotNull('nilai')
                    ->avg('nilai');

                // Rata-rata nilai terbaik per kuis yang sudah dipublikasikan, dipisah menurut jenis ujian.
                $kuisQuery = Kuis::where('pengajaran_id', $pengajaran->id);
                if (Schema::hasColumn('kuis', 'is_nilai_published')) {
                    $kuisQuery->where('is_nilai_published', true);
                }
                $hasJenisKuis = Schema::hasColumn('kuis', 'jenis');
                $quizRows = $kuisQuery->get($hasJenisKuis ? ['id', 'jenis'] : ['id']);
                $quizScoresByType = ['kuis' => [], 'ujian_uts' => [], 'ujian_uas' => []];

                foreach ($quizRows as $quiz) {
                    $jenisKuis = $hasJenisKuis && isset($quiz->jenis) && array_key_exists($quiz->jenis, $quizScoresByType)
                        ? $quiz->jenis
                        : 'kuis';
                    $bestAttempt = HasilKuis::where('kuis_id', $quiz->id)
                        ->where('siswa_id', $siswa->id)
                        ->whereNotNull('selesai_at')
                        ->whereNotNull('nilai')
                        ->max('nilai');
                    if ($bestAttempt !== null) {
                        $quizScoresByType[$jenisKuis][] = (float) $bestAttempt;
                    }
                }

                $average = static fn(array $scores): ?float => $scores
                    ? array_sum($scores) / count($scores)
                    : null;
                $avgKuis = $average($quizScoresByType['kuis']);
                $avgUtsQuiz = $average($quizScoresByType['ujian_uts']);
                $avgUasQuiz = $average($quizScoresByType['ujian_uas']);

                // Nilai manual guru (harian, uts, uas, akhir)
                $nilaiRecords = Nilai::where('pengajaran_id', $pengajaran->id)
                    ->where('siswa_id', $siswa->id)
                    ->get()
                    ->keyBy('jenis');

                $nilaiHarian = $nilaiRecords->get('harian')?->nilai;
                $nilaiUtsManual = $nilaiRecords->get('uts')?->nilai;
                $nilaiUasManual = $nilaiRecords->get('uas')?->nilai;
                $nilaiAkhir  = $nilaiRecords->get('akhir')?->nilai;

                // Nilai ujian resmi dipakai bila sudah dipublikasikan; input manual tetap menjadi fallback.
                $nilaiUts = $avgUtsQuiz ?? $nilaiUtsManual;
                $nilaiUas = $avgUasQuiz ?? $nilaiUasManual;

                $componentScores = [
                    'tugas'  => $avgTugas !== null ? (float) $avgTugas : null,
                    'kuis'   => $avgKuis !== null ? (float) $avgKuis : null,
                    'harian' => $nilaiHarian !== null ? (float) $nilaiHarian : null,
                    'uts'    => $nilaiUts !== null ? (float) $nilaiUts : null,
                    'uas'    => $nilaiUas !== null ? (float) $nilaiUas : null,
                ];

                $weightedSum = 0.0;
                $availableWeight = 0.0;
                $breakdown = [];
                foreach ($componentScores as $component => $score) {
                    $weight = (float) ($weights[$component] ?? 0);
                    $contribution = $score !== null && $weight > 0 ? $score * $weight / 100 : null;
                    if ($score !== null && $weight > 0) {
                        $weightedSum += $score * $weight;
                        $availableWeight += $weight;
                    }
                    $breakdown[$component] = [
                        'score' => $score,
                        'weight' => $weight,
                        'weighted_contribution' => $contribution !== null ? round($contribution, 2) : null,
                    ];
                }

                if ($nilaiAkhir === null) {
                    if ($availableWeight > 0) {
                        // Interim grade uses available components and discloses the active weight below.
                        $nilaiAkhir = round($weightedSum / $availableWeight, 2);
                    }
                }

                $mapelScores[$pengajaran->id] = [
                    'pengajaran'  => $pengajaran,
                    'mapel_nama'  => $pengajaran->mataPelajaran->nama,
                    'guru_nama'   => $pengajaran->guru?->name ?? '-',
                    'avg_tugas'   => $avgTugas !== null ? round((float) $avgTugas, 2) : null,
                    'avg_kuis'    => $avgKuis !== null ? round((float) $avgKuis, 2) : null,
                    'harian'      => $nilaiHarian !== null ? (float) $nilaiHarian : null,
                    'uts'         => $nilaiUts !== null ? (float) $nilaiUts : null,
                    'uas'         => $nilaiUas !== null ? (float) $nilaiUas : null,
                    'akhir'       => $nilaiAkhir !== null ? (float) $nilaiAkhir : null,
                    'breakdown'   => $breakdown,
                    'weight_used' => $availableWeight,
                    'weighted_total' => round($weightedSum / 100, 2),
                    'final_is_manual' => $nilaiRecords->get('akhir')?->nilai !== null,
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
            'weights'        => $weights,
        ];
    }
}
