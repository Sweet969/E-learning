<?php

namespace Database\Seeders;

use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MataPelajaranSeeder extends Seeder
{
    public function run(): void
    {
        $activeTaQuery = TahunAjaran::where('is_aktif', true);
        $activeCount = $activeTaQuery->count();

        if ($activeCount === 0) {
            throw new \RuntimeException(
                'MataPelajaranSeeder membutuhkan tepat satu Tahun Ajaran aktif. Periksa data Tahun Ajaran sebelum menjalankan seeder (tidak ada tahun ajaran aktif).'
            );
        }

        if ($activeCount > 1) {
            throw new \RuntimeException(
                "MataPelajaranSeeder membutuhkan tepat satu Tahun Ajaran aktif. Ditemukan {$activeCount} tahun ajaran aktif yang ambigu. Periksa data Tahun Ajaran sebelum menjalankan seeder."
            );
        }

        $activeTa = $activeTaQuery->first();

        $mapelList = [
            ['kode' => 'MAT', 'nama' => 'Matematika', 'deskripsi' => 'Mata pelajaran Matematika'],
            ['kode' => 'IND', 'nama' => 'Bahasa Indonesia', 'deskripsi' => 'Mata pelajaran Bahasa Indonesia'],
            ['kode' => 'IPA', 'nama' => 'Ilmu Pengetahuan Alam', 'deskripsi' => 'Mata pelajaran IPA Terpadu'],
            ['kode' => 'ING', 'nama' => 'Bahasa Inggris', 'deskripsi' => 'Mata pelajaran Bahasa Inggris'],
            ['kode' => 'PAI', 'nama' => 'Pendidikan Agama Islam', 'deskripsi' => 'Mata pelajaran Pendidikan Agama Islam'],
        ];

        DB::transaction(function () use ($mapelList, $activeTa) {
            foreach ($mapelList as $m) {
                MataPelajaran::updateOrCreate(
                    [
                        'tahun_ajaran_id' => $activeTa->id,
                        'kode'            => $m['kode'],
                    ],
                    [
                        'nama'      => $m['nama'],
                        'deskripsi' => $m['deskripsi'],
                    ]
                );
            }
        });
    }
}
