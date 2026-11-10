<?php

namespace Database\Seeders;

use App\Models\MataPelajaran;
use Illuminate\Database\Seeder;

class MataPelajaranSeeder extends Seeder
{
    public function run(): void
    {
        $mapelList = [
            ['kode' => 'MAT', 'nama' => 'Matematika', 'deskripsi' => 'Mata pelajaran Matematika'],
            ['kode' => 'IND', 'nama' => 'Bahasa Indonesia', 'deskripsi' => 'Mata pelajaran Bahasa Indonesia'],
            ['kode' => 'IPA', 'nama' => 'Ilmu Pengetahuan Alam', 'deskripsi' => 'Mata pelajaran IPA Terpadu'],
            ['kode' => 'ING', 'nama' => 'Bahasa Inggris', 'deskripsi' => 'Mata pelajaran Bahasa Inggris'],
            ['kode' => 'PAI', 'nama' => 'Pendidikan Agama Islam', 'deskripsi' => 'Mata pelajaran Pendidikan Agama Islam'],
        ];

        foreach ($mapelList as $m) {
            MataPelajaran::updateOrCreate(
                ['kode' => $m['kode']],
                ['nama' => $m['nama'], 'deskripsi' => $m['deskripsi']]
            );
        }
    }
}
