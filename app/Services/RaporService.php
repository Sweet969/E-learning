<?php

namespace App\Services;

use App\Models\CatatanWaliKelas;
use App\Models\Kelas;
use App\Models\SiswaKelas;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class RaporService
{
    public function __construct(private LaporanService $laporanService)
    {
    }

    /**
     * Kelas yang diampu guru sebagai wali kelas pada tahun ajaran aktif.
     */
    public function kelasWaliAktif(User $user): ?Kelas
    {
        return Kelas::with('tahunAjaran')
            ->where('wali_kelas_id', $user->id)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->first();
    }

    /**
     * Seluruh siswa pada rombel kelas pada tahun ajaran kelas tersebut.
     */
    public function siswaKelas(Kelas $kelas): Collection
    {
        return User::siswa()
            ->whereHas('siswaKelas', function ($q) use ($kelas) {
                $q->where('kelas_id', $kelas->id)
                  ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id);
            })
            ->orderBy('name')
            ->orderBy('nip_nis')
            ->orderBy('id')
            ->get();
    }

    public function siswaTerdaftar(Kelas $kelas, User $siswa): bool
    {
        return SiswaKelas::where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('siswa_id', $siswa->id)
            ->exists();
    }

    public function catatanFor(Kelas $kelas, User $siswa): ?CatatanWaliKelas
    {
        return CatatanWaliKelas::where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->where('siswa_id', $siswa->id)
            ->first();
    }

    /**
     * Susun data rapor satu siswa: nilai per mapel dan rekap kehadiran.
     */
    public function buildRapor(Kelas $kelas, User $siswa): array
    {
        $nilai = $this->laporanService->getRekapNilaiKelas($kelas->tahun_ajaran_id, $kelas->id, null, $siswa->id);
        $pengajaranList = $nilai['pengajaranList'] ?? collect();
        $mapelScores = $nilai['rekap'][0]['mapel_scores'] ?? [];

        $absensi = $this->laporanService->getRekapAbsensi($kelas->tahun_ajaran_id, $kelas->id);
        $absensiSiswa = collect($absensi['rekap'] ?? [])
            ->first(fn($row) => (int) $row['siswa']->id === (int) $siswa->id);

        return [
            'pengajaranList' => $pengajaranList,
            'mapelScores'    => $mapelScores,
            'weights'        => $nilai['weights'] ?? [],
            'absensi'        => $absensiSiswa ?? [
                'hadir'      => 0,
                'izin'       => 0,
                'sakit'      => 0,
                'alpa'       => 0,
                'total'      => 0,
                'persentase' => 0,
            ],
            'totalPertemuan' => $absensi['total_pertemuan'] ?? 0,
        ];
    }

    public function simpanCatatan(Kelas $kelas, User $siswa, int $waliKelasId, ?string $catatan): CatatanWaliKelas
    {
        return CatatanWaliKelas::updateOrCreate(
            [
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'siswa_id'        => $siswa->id,
            ],
            [
                'kelas_id'      => $kelas->id,
                'wali_kelas_id' => $waliKelasId,
                'catatan'       => $catatan,
            ]
        );
    }
}
