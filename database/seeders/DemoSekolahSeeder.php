<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\PolaJadwal;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DemoSekolahSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Demo@2026';

    /**
     * Seeder skala besar untuk simulasi seluruh sistem pada Tahun Pelajaran aktif.
     *
     * Penanda data demo:
     * - Admin demo : nip_nis = 'DEMOADM01'
     * - Guru demo  : nip_nis awalan '198801' (10 akun baru) + 3 guru DemoSiswaSeeder (198903152015021001, 199107222018032002, 199411082020121003)
     * - Siswa demo : nip_nis awalan '2026' (pola 20260001..20260115)
     * - Kelas baru : X-B, XI-A, XI-B pada Tahun Pelajaran aktif (X-A memakai yang sudah ada)
     */
    public function run(): void
    {
        $tahunAjaran = TahunAjaran::where('is_aktif', true)->first();
        if (!$tahunAjaran) {
            throw new \RuntimeException('Tahun Pelajaran aktif tidak ditemukan.');
        }

        $hashedPassword = Hash::make(self::DEMO_PASSWORD);

        $result = DB::transaction(function () use ($tahunAjaran, $hashedPassword) {
            // -----------------------------------------------------------------
            // 1. 1 Akun Admin Demo
            // -----------------------------------------------------------------
            $adminDemo = User::firstOrCreate(
                ['nip_nis' => 'DEMOADM01'],
                [
                    'name'      => 'Admin Demo Sekolah',
                    'password'  => $hashedPassword,
                    'role'      => 'admin',
                    'is_active' => true,
                ]
            );

            // -----------------------------------------------------------------
            // 2. Pengecualian 3 Guru Fiktif dari DemoSiswaSeeder: samakan password
            // -----------------------------------------------------------------
            $demoSiswaTeacherDefs = [
                '199107222018032002' => ['name' => 'Ratna Kusuma, M.Pd.', 'mapel' => 'Bahasa Indonesia'],
                '199411082020121003' => ['name' => 'Bagus Prasetyo, S.Kom.', 'mapel' => 'Informatika'],
                '198903152015021001' => ['name' => 'Hendra Wijaya, M.Si.', 'mapel' => 'Fisika'],
            ];

            $syncedExistingDemoTeachers = [];
            foreach ($demoSiswaTeacherDefs as $nip => $meta) {
                $existing = User::where('nip_nis', $nip)->where('role', 'guru')->first();
                if ($existing) {
                    $existing->update(['password' => $hashedPassword]);
                    $syncedExistingDemoTeachers[] = [
                        'user'  => $existing,
                        'mapel' => $meta['mapel'],
                    ];
                }
            }

            // -----------------------------------------------------------------
            // 3. 10 Akun Guru Demo Baru (NIP fiktif 18 digit unik)
            // -----------------------------------------------------------------
            $guruDefs = [
                'MAT' => ['nip' => '198801012026011001', 'name' => 'Arif Rahman Hakim, M.Pd.', 'mapel' => 'Matematika'],
                'IND' => ['nip' => '198801022026012002', 'name' => 'Dewi Anggraini, M.Pd.', 'mapel' => 'Bahasa Indonesia'],
                'ING' => ['nip' => '198801032026011003', 'name' => 'Fajar Ramadhan, S.Pd.', 'mapel' => 'Bahasa Inggris'],
                'FIS' => ['nip' => '198801042026012004', 'name' => 'Nadia Permatasari, M.Si.', 'mapel' => 'Fisika'],
                'KIM' => ['nip' => '198801052026011005', 'name' => 'Rizky Kurniawan, S.Si.', 'mapel' => 'Kimia'],
                'BIO' => ['nip' => '198801062026012006', 'name' => 'Putri Wulandari, M.Pd.', 'mapel' => 'Biologi'],
                'SEJ' => ['nip' => '198801072026011007', 'name' => 'Dimas Prasetya, S.Pd.', 'mapel' => 'Sejarah'],
                'EKO' => ['nip' => '198801082026012008', 'name' => 'Sari Melati, M.E.', 'mapel' => 'Ekonomi'],
                'INF' => ['nip' => '198801092026011009', 'name' => 'Galih Nugroho, S.Kom.', 'mapel' => 'Informatika'],
                'PJK' => ['nip' => '198801102026011010', 'name' => 'Taufik Hidayatullah, S.Pd.', 'mapel' => 'PJOK'],
            ];

            $guruDemoMap = [];
            $guruCreated = 0;

            foreach ($guruDefs as $kode => $gd) {
                $guru = User::firstOrCreate(
                    ['nip_nis' => $gd['nip']],
                    [
                        'name'      => $gd['name'],
                        'password'  => $hashedPassword,
                        'role'      => 'guru',
                        'is_active' => true,
                    ]
                );
                if ($guru->wasRecentlyCreated) {
                    $guruCreated++;
                }
                $guruDemoMap[$kode] = $guru;
            }

            // -----------------------------------------------------------------
            // 4. 4 Kelas (X-A pakai yang sudah ada, tambah X-B, XI-A, XI-B)
            // -----------------------------------------------------------------
            $kelasXA = Kelas::where('tahun_ajaran_id', $tahunAjaran->id)
                ->where(function ($q) {
                    $q->where('nama', 'X-A')
                        ->orWhere(fn($q2) => $q2->where('tingkat', 'X')->where('nama', 'like', '%A%'));
                })
                ->first();

            if (!$kelasXA) {
                $kelasXA = Kelas::firstOrCreate(
                    ['tahun_ajaran_id' => $tahunAjaran->id, 'jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-A'],
                    ['wali_kelas_id' => $guruDemoMap['MAT']->id]
                );
            }

            $kelasSpecs = [
                'X-A'  => $kelasXA,
                'X-B'  => Kelas::firstOrCreate(
                    ['tahun_ajaran_id' => $tahunAjaran->id, 'jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-B'],
                    ['wali_kelas_id' => $guruDemoMap['IND']->id]
                ),
                'XI-A' => Kelas::firstOrCreate(
                    ['tahun_ajaran_id' => $tahunAjaran->id, 'jenjang' => 'SMA', 'tingkat' => 'XI', 'nama' => 'XI-A'],
                    ['wali_kelas_id' => $guruDemoMap['KIM']->id]
                ),
                'XI-B' => Kelas::firstOrCreate(
                    ['tahun_ajaran_id' => $tahunAjaran->id, 'jenjang' => 'SMA', 'tingkat' => 'XI', 'nama' => 'XI-B'],
                    ['wali_kelas_id' => $guruDemoMap['EKO']->id]
                ),
            ];

            // -----------------------------------------------------------------
            // 5. Siswa: 30 per kelas (X-A ditambah hingga 30, siswa lama tetap)
            // -----------------------------------------------------------------
            $namaPool = $this->generateIndonesianNames();
            $usedNis = User::pluck('nip_nis')->flip()->all();
            $nextSeq = 1;
            $siswaCreated = 0;

            foreach ($kelasSpecs as $kelasLabel => $kelasObj) {
                $currentCount = SiswaKelas::where('tahun_ajaran_id', $tahunAjaran->id)
                    ->where('kelas_id', $kelasObj->id)
                    ->count();

                $needed = max(0, 30 - $currentCount);

                for ($i = 0; $i < $needed; $i++) {
                    do {
                        $nis = '2026' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
                        $nextSeq++;
                    } while (isset($usedNis[$nis]));

                    $usedNis[$nis] = true;
                    $nama = $namaPool[($nextSeq - 2) % count($namaPool)];

                    $siswa = User::firstOrCreate(
                        ['nip_nis' => $nis],
                        [
                            'name'      => $nama,
                            'password'  => $hashedPassword,
                            'role'      => 'siswa',
                            'is_active' => true,
                        ]
                    );
                    if ($siswa->wasRecentlyCreated) {
                        $siswaCreated++;
                    }

                    SiswaKelas::firstOrCreate(
                        [
                            'tahun_ajaran_id' => $tahunAjaran->id,
                            'siswa_id'        => $siswa->id,
                        ],
                        [
                            'kelas_id' => $kelasObj->id,
                        ]
                    );
                }
            }

            // -----------------------------------------------------------------
            // 6. 10 Mata Pelajaran Umum SMA pada Tahun Pelajaran aktif
            // -----------------------------------------------------------------
            $mapelDefs = [
                'MAT' => ['nama' => 'Matematika', 'deskripsi' => 'Aljabar, Fungsi, Trigonometri, dan Kalkulus Dasar'],
                'IND' => ['nama' => 'Bahasa Indonesia', 'deskripsi' => 'Teks Akademik, Sastra, dan Keterampilan Menulis'],
                'ING' => ['nama' => 'Bahasa Inggris', 'deskripsi' => 'Reading Comprehension, Grammar, and Writing'],
                'FIS' => ['nama' => 'Fisika', 'deskripsi' => 'Mekanika, Energi, Gelombang, dan Listrik'],
                'KIM' => ['nama' => 'Kimia', 'deskripsi' => 'Struktur Atom, Ikatan Kimia, dan Stoikiometri'],
                'BIO' => ['nama' => 'Biologi', 'deskripsi' => 'Keanekaragaman Hayati, Sel, dan Ekosistem'],
                'SEJ' => ['nama' => 'Sejarah', 'deskripsi' => 'Sejarah Indonesia dan Peradaban Dunia'],
                'EKO' => ['nama' => 'Ekonomi', 'deskripsi' => 'Konsep Ekonomi Mikro, Makro, dan Akuntansi Dasar'],
                'INF' => ['nama' => 'Informatika', 'deskripsi' => 'Algoritma, Pemrograman, dan Literasi Digital'],
                'PJK' => ['nama' => 'PJOK', 'deskripsi' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan'],
            ];

            $mapelMap = [];
            $mapelCreated = 0;

            foreach ($mapelDefs as $kode => $info) {
                $mapel = MataPelajaran::firstOrCreate(
                    [
                        'tahun_ajaran_id' => $tahunAjaran->id,
                        'kode'            => $kode,
                    ],
                    [
                        'nama'      => $info['nama'],
                        'deskripsi' => $info['deskripsi'],
                    ]
                );
                if ($mapel->wasRecentlyCreated) {
                    $mapelCreated++;
                }
                $mapelMap[$kode] = $mapel;
            }

            // -----------------------------------------------------------------
            // 7. Pengajaran: 10 mapel per kelas dengan guru tersebar wajar
            // -----------------------------------------------------------------
            $pengajaranList = [];
            $pengajaranCreated = 0;

            foreach ($kelasSpecs as $kelasLabel => $kelasObj) {
                foreach ($mapelMap as $kode => $mapelObj) {
                    $existingPengajaran = Pengajaran::where('tahun_ajaran_id', $tahunAjaran->id)
                        ->where('kelas_id', $kelasObj->id)
                        ->where('mata_pelajaran_id', $mapelObj->id)
                        ->first();

                    if ($existingPengajaran) {
                        $pengajaranList[] = $existingPengajaran;
                        continue;
                    }

                    $pengajaran = Pengajaran::firstOrCreate([
                        'tahun_ajaran_id'   => $tahunAjaran->id,
                        'kelas_id'          => $kelasObj->id,
                        'guru_id'           => $guruDemoMap[$kode]->id,
                        'mata_pelajaran_id' => $mapelObj->id,
                    ]);
                    if ($pengajaran->wasRecentlyCreated) {
                        $pengajaranCreated++;
                    }
                    $pengajaranList[] = $pengajaran;
                }
            }

            // -----------------------------------------------------------------
            // 8. Pola Jadwal Mingguan (Senin-Sabtu, 07:30-14:30, bebas bentrok guru & kelas)
            // -----------------------------------------------------------------
            $tglMulaiTa = $tahunAjaran->tanggal_mulai->toDateString();
            $tglSelesaiTa = $tahunAjaran->tanggal_selesai->toDateString();

            $occupiedKelas = [];
            $occupiedGuru = [];

            $existingPolas = PolaJadwal::with('pengajaran')
                ->whereDate('tanggal_selesai', '>=', now('Asia/Jakarta')->toDateString())
                ->get();

            foreach ($existingPolas as $ep) {
                if (!$ep->pengajaran) {
                    continue;
                }
                $occupiedKelas[$ep->pengajaran->kelas_id][$ep->hari][] = [$ep->jam_mulai, $ep->jam_selesai];
                $occupiedGuru[$ep->pengajaran->guru_id][$ep->hari][] = [$ep->jam_mulai, $ep->jam_selesai];
            }

            $days = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
            $slots = [
                ['07:30:00', '09:00:00'],
                ['09:15:00', '10:45:00'],
                ['11:00:00', '12:30:00'],
                ['13:00:00', '14:30:00'],
            ];

            $polaCreated = 0;

            foreach ($pengajaranList as $idx => $p) {
                if (PolaJadwal::where('pengajaran_id', $p->id)->exists()) {
                    continue;
                }

                $assigned = false;
                $startDayOffset = $idx % count($days);

                for ($d = 0; $d < count($days) && !$assigned; $d++) {
                    $hari = $days[($startDayOffset + $d) % count($days)];

                    foreach ($slots as [$mulai, $selesai]) {
                        $kelasSlots = $occupiedKelas[$p->kelas_id][$hari] ?? [];
                        $guruSlots = $occupiedGuru[$p->guru_id][$hari] ?? [];

                        if ($this->hasOverlap($kelasSlots, $mulai, $selesai) || $this->hasOverlap($guruSlots, $mulai, $selesai)) {
                            continue;
                        }

                        PolaJadwal::create([
                            'pengajaran_id'   => $p->id,
                            'hari'            => $hari,
                            'jam_mulai'       => $mulai,
                            'jam_selesai'     => $selesai,
                            'tanggal_mulai'   => $tglMulaiTa,
                            'tanggal_selesai' => $tglSelesaiTa,
                        ]);

                        $occupiedKelas[$p->kelas_id][$hari][] = [$mulai, $selesai];
                        $occupiedGuru[$p->guru_id][$hari][] = [$mulai, $selesai];
                        $polaCreated++;
                        $assigned = true;
                        break;
                    }
                }

                if (!$assigned) {
                    throw new \RuntimeException("Gagal menemukan slot jadwal bebas bentrok untuk Pengajaran ID {$p->id}.");
                }
            }

            // -----------------------------------------------------------------
            // 9. Ekspor Daftar Akun Demo ke storage/app/demo-akun.csv
            // -----------------------------------------------------------------
            $csvRows = [];

            $csvRows[] = ['admin', $adminDemo->name, $adminDemo->nip_nis, 'Administrator Demo', self::DEMO_PASSWORD];

            foreach ($guruDefs as $kode => $gd) {
                $csvRows[] = ['guru', $gd['name'], $gd['nip'], $gd['mapel'], self::DEMO_PASSWORD];
            }
            foreach ($syncedExistingDemoTeachers as $st) {
                $csvRows[] = ['guru', $st['user']->name, $st['user']->nip_nis, $st['mapel'], self::DEMO_PASSWORD];
            }

            $demoStudents = SiswaKelas::with(['siswa', 'kelas'])
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->whereHas('siswa', fn($q) => $q->where('nip_nis', 'like', '2026%'))
                ->orderBy('kelas_id')
                ->orderBy('siswa_id')
                ->get();

            foreach ($demoStudents as $sk) {
                if (!$sk->siswa) {
                    continue;
                }
                $csvRows[] = [
                    'siswa',
                    $sk->siswa->name,
                    $sk->siswa->nip_nis,
                    $sk->kelas?->nama ?? '-',
                    self::DEMO_PASSWORD,
                ];
            }

            $handle = fopen('php://temp', 'w+');
            fputcsv($handle, ['role', 'nama', 'NIS/NIP', 'kelas atau mapel utama', 'password']);
            foreach ($csvRows as $row) {
                fputcsv($handle, $row);
            }
            rewind($handle);
            $csvContent = stream_get_contents($handle);
            fclose($handle);

            Storage::disk('local')->put('demo-akun.csv', $csvContent);

            return [
                'counts' => [
                    'kelas_target' => count($kelasSpecs),
                    'mapel_baru'   => $mapelCreated,
                    'pengajaran_baru' => $pengajaranCreated,
                    'pola_baru'    => $polaCreated,
                    'admin_demo'   => 1,
                    'guru_demo'    => count($guruDefs) + count($syncedExistingDemoTeachers),
                    'siswa_demo'   => $demoStudents->count(),
                    'guru_baru'    => $guruCreated,
                    'siswa_baru'   => $siswaCreated,
                ],
                'samples' => [
                    'admin' => array_slice(array_values(array_filter($csvRows, fn($r) => $r[0] === 'admin')), 0, 3),
                    'guru'  => array_slice(array_values(array_filter($csvRows, fn($r) => $r[0] === 'guru')), 0, 3),
                    'siswa' => array_slice(array_values(array_filter($csvRows, fn($r) => $r[0] === 'siswa')), 0, 3),
                ],
            ];
        });

        if ($this->command) {
            $c = $result['counts'];
            $this->command->info("DemoSekolahSeeder selesai (TA {$tahunAjaran->nama} - {$tahunAjaran->semester}).");
            $this->command->info("Akun demo -> Admin: {$c['admin_demo']}, Guru: {$c['guru_demo']} (baru: {$c['guru_baru']}), Siswa: {$c['siswa_demo']} (baru: {$c['siswa_baru']}).");
            $this->command->info("Akademik baru -> Mapel: {$c['mapel_baru']}, Pengajaran: {$c['pengajaran_baru']}, Pola Jadwal: {$c['pola_baru']}.");
            $this->command->info('Daftar akun diekspor ke: storage/app/demo-akun.csv');

            foreach (['admin' => 'Admin', 'guru' => 'Guru', 'siswa' => 'Siswa'] as $role => $label) {
                $this->command->line("Contoh {$label}:");
                foreach ($result['samples'][$role] as $s) {
                    $this->command->line("  - {$s[1]} | {$s[2]} | {$s[3]} | Pass: {$s[4]}");
                }
            }
        }
    }

    private function hasOverlap(array $existingSlots, string $mulai, string $selesai): bool
    {
        foreach ($existingSlots as [$eMulai, $eSelesai]) {
            if ($mulai < $eSelesai && $selesai > $eMulai) {
                return true;
            }
        }

        return false;
    }

    private function generateIndonesianNames(): array
    {
        $firstNames = [
            'Aditya', 'Bagas', 'Cahya', 'Daffa', 'Eka', 'Farhan', 'Gilang', 'Hafiz',
            'Ilham', 'Jihan', 'Keisha', 'Lutfi', 'Maulana', 'Nabila', 'Oktavia', 'Putra',
            'Qory', 'Rafi', 'Salsa', 'Tariq', 'Umar', 'Vina', 'Wahyu', 'Yusuf', 'Zahra',
        ];
        $lastNames = [
            'Pratama', 'Azzahra', 'Saputra', 'Ramadhani', 'Hidayat', 'Nugroho', 'Sari',
            'Kurniawan', 'Permata', 'Wijaya', 'Utami', 'Santoso', 'Fauzan', 'Lestari', 'Mahendra',
        ];

        $names = [];
        foreach ($firstNames as $fIdx => $fn) {
            foreach ($lastNames as $lIdx => $ln) {
                $names[] = $fn . ' ' . $ln;
                if (count($names) >= 150) {
                    return $names;
                }
            }
        }

        return $names;
    }
}
