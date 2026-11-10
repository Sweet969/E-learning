<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1 Admin
        User::updateOrCreate(
            ['nip_nis' => 'ADMIN001'],
            [
                'name'      => 'Administrator M. HYASIN',
                'password'  => Hash::make('admin123'),
                'role'      => 'admin',
                'is_active' => true,
            ]
        );

        // 2 Guru
        User::updateOrCreate(
            ['nip_nis' => '197501012000031001'],
            [
                'name'      => 'Drs. H. Ahmad Dahlan, M.Pd.',
                'password'  => Hash::make('guru123'),
                'role'      => 'guru',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['nip_nis' => '198205122005012003'],
            [
                'name'      => 'Siti Rahmawati, S.Pd.',
                'password'  => Hash::make('guru123'),
                'role'      => 'guru',
                'is_active' => true,
            ]
        );

        // 5 Siswa
        $siswaList = [
            ['nip_nis' => '20240001', 'name' => 'Muhammad Rizky Pratama'],
            ['nip_nis' => '20240002', 'name' => 'Aisyah Putri Azzahra'],
            ['nip_nis' => '20240003', 'name' => 'Budi Santoso'],
            ['nip_nis' => '20240004', 'name' => 'Dewi Lestari'],
            ['nip_nis' => '20240005', 'name' => 'Fajar Nugraha'],
        ];

        foreach ($siswaList as $siswa) {
            User::updateOrCreate(
                ['nip_nis' => $siswa['nip_nis']],
                [
                    'name'      => $siswa['name'],
                    'password'  => Hash::make('siswa123'),
                    'role'      => 'siswa',
                    'is_active' => true,
                ]
            );
        }
    }
}
