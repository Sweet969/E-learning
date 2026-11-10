<?php

namespace Database\Seeders;

use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;

class TahunAjaranSeeder extends Seeder
{
    public function run(): void
    {
        TahunAjaran::updateOrCreate(
            ['nama' => '2024/2025', 'semester' => 'ganjil'],
            [
                'tanggal_mulai'   => '2024-07-15',
                'tanggal_selesai' => '2024-12-20',
                'is_aktif'        => true,
            ]
        );
    }
}
