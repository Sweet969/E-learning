<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;

class KelasSeeder extends Seeder
{
    public function run(): void
    {
        $tahunAjaran = TahunAjaran::where('is_aktif', true)->first();
        if (!$tahunAjaran) {
            return;
        }

        $waliKelas = User::where('nip_nis', '197501012000031001')->first();
        $guru2     = User::where('nip_nis', '198205122005012003')->first();

        // 1 Kelas contoh
        $kelas = Kelas::updateOrCreate(
            [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'jenjang'         => 'SMP',
                'tingkat'         => 'VII',
                'nama'            => 'A',
            ],
            [
                'wali_kelas_id'   => $waliKelas?->id,
            ]
        );

        // Masukkan 5 siswa ke kelas ini
        $siswaList = User::where('role', 'siswa')->get();
        foreach ($siswaList as $siswa) {
            SiswaKelas::updateOrCreate(
                [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'siswa_id'        => $siswa->id,
                ],
                [
                    'kelas_id'        => $kelas->id,
                ]
            );
        }

        // Pengajaran contoh
        $mapelMat = MataPelajaran::where('kode', 'MAT')->first();
        $mapelInd = MataPelajaran::where('kode', 'IND')->first();

        if ($waliKelas && $mapelMat) {
            Pengajaran::updateOrCreate(
                [
                    'tahun_ajaran_id'   => $tahunAjaran->id,
                    'kelas_id'          => $kelas->id,
                    'guru_id'           => $waliKelas->id,
                    'mata_pelajaran_id' => $mapelMat->id,
                ]
            );
        }

        if ($guru2 && $mapelInd) {
            Pengajaran::updateOrCreate(
                [
                    'tahun_ajaran_id'   => $tahunAjaran->id,
                    'kelas_id'          => $kelas->id,
                    'guru_id'           => $guru2->id,
                    'mata_pelajaran_id' => $mapelInd->id,
                ]
            );
        }
    }
}
