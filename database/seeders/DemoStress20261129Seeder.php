<?php

namespace Database\Seeders;

use App\Models\Kuis;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoStress20261129Seeder extends Seeder
{
    public const TARGET_DB = 'elearning_ui_stress_20261129';

    public function run(): void
    {
        $activeDb = DB::selectOne('SELECT DATABASE() AS db')->db ?? null;
        if ($activeDb !== self::TARGET_DB) {
            throw new \RuntimeException("ABORT: DemoStress20261129Seeder hanya boleh berjalan pada '" . self::TARGET_DB . "', aktif: '{$activeDb}'");
        }

        DB::disableQueryLog();

        $now = Carbon::now()->format('Y-m-d H:i:s');
        $hashedPassword = Hash::make((string) env('DEMO_STRESS_PASSWORD', 'GANTI_PASSWORD_DEMO'));

        // 1. Users: 1 Admin + 40 Guru + 600 Siswa = 641 users
        $userRows = [];
        $userRows[] = [
            'name'       => 'DEMO Administrator Sistem',
            'nip_nis'    => 'DEMO_ADMIN',
            'password'   => $hashedPassword,
            'role'       => 'admin',
            'is_active'  => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        for ($i = 1; $i <= 40; $i++) {
            $code = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $userRows[] = [
                'name'       => "DEMO Guru {$code}",
                'nip_nis'    => "DEMO_GURU_{$code}",
                'password'   => $hashedPassword,
                'role'       => 'guru',
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        for ($i = 1; $i <= 600; $i++) {
            $code = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $userRows[] = [
                'name'       => "DEMO Siswa {$code}",
                'nip_nis'    => "DEMO_SISWA_{$code}",
                'password'   => $hashedPassword,
                'role'       => 'siswa',
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($userRows, 500) as $chunk) {
            DB::table('users')->insert($chunk);
        }

        $guruIds = DB::table('users')->where('role', 'guru')->orderBy('id')->pluck('id')->all();
        $siswaIds = DB::table('users')->where('role', 'siswa')->orderBy('id')->pluck('id')->all();
        $allUserIds = DB::table('users')->orderBy('id')->pluck('id')->all();

        // 2. Tahun Ajaran (2)
        $ta1Id = DB::table('tahun_ajaran')->insertGetId([
            'nama'            => '2025/2026',
            'semester'        => 'genap',
            'tanggal_mulai'   => '2026-01-05',
            'tanggal_selesai' => '2026-06-20',
            'is_aktif'        => 0,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $ta2Id = DB::table('tahun_ajaran')->insertGetId([
            'nama'            => '2026/2027',
            'semester'        => 'ganjil',
            'tanggal_mulai'   => '2026-07-15',
            'tanggal_selesai' => '2026-12-20',
            'is_aktif'        => 1,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        // 3. Kelas (30: 15 di TA2 aktif, 15 di TA1 arsip)
        $tingkats = ['X', 'XI', 'XII'];
        $kelasRows = [];
        foreach ([$ta2Id, $ta1Id] as $taIdx => $taId) {
            for ($k = 0; $k < 15; $k++) {
                $tingkat = $tingkats[intdiv($k, 5)];
                $paralel = ($k % 5) + 1;
                $kelasRows[] = [
                    'tahun_ajaran_id' => $taId,
                    'wali_kelas_id'   => $guruIds[($taIdx * 15 + $k) % count($guruIds)],
                    'jenjang'         => 'SMA',
                    'tingkat'         => $tingkat,
                    'nama'            => "STRESS_{$tingkat}-{$paralel}",
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
            }
        }
        DB::table('kelas')->insert($kelasRows);

        $kelasTa2 = DB::table('kelas')->where('tahun_ajaran_id', $ta2Id)->orderBy('id')->pluck('id')->all();
        $kelasTa1 = DB::table('kelas')->where('tahun_ajaran_id', $ta1Id)->orderBy('id')->pluck('id')->all();

        // 4. Siswa Kelas (600 siswa di TA2 aktif + 600 di TA1 = 1200; 40 siswa per kelas)
        $siswaPerKelasTa2 = [];
        $siswaKelasRows = [];
        foreach ($siswaIds as $idx => $siswaId) {
            $kIdx = intdiv($idx, 40); // 600 / 40 = 15 kelas
            $k2Id = $kelasTa2[$kIdx];
            $k1Id = $kelasTa1[$kIdx];
            $siswaPerKelasTa2[$k2Id][] = $siswaId;
            $siswaKelasRows[] = [
                'tahun_ajaran_id' => $ta2Id,
                'kelas_id'        => $k2Id,
                'siswa_id'        => $siswaId,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
            $siswaKelasRows[] = [
                'tahun_ajaran_id' => $ta1Id,
                'kelas_id'        => $k1Id,
                'siswa_id'        => $siswaId,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }
        foreach (array_chunk($siswaKelasRows, 500) as $chunk) {
            DB::table('siswa_kelas')->insert($chunk);
        }

        // 5. Mata Pelajaran (15 per TA = 30)
        $mapelNames = [
            'Matematika', 'Bahasa Indonesia', 'Bahasa Inggris', 'Fisika', 'Kimia',
            'Biologi', 'Sejarah', 'Geografi', 'Ekonomi', 'Sosiologi',
            'Informatika', 'PKn', 'Pendidikan Agama', 'Seni Budaya', 'PJOK',
        ];
        $mapelRows = [];
        foreach ([$ta2Id, $ta1Id] as $taId) {
            foreach ($mapelNames as $mIdx => $mName) {
                $num = str_pad((string) ($mIdx + 1), 2, '0', STR_PAD_LEFT);
                $mapelRows[] = [
                    'tahun_ajaran_id' => $taId,
                    'nama'            => "STRESS {$mName}",
                    'kode'            => "STRESS_M{$num}",
                    'deskripsi'       => "Mata pelajaran {$mName} untuk pengujian skala besar.",
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
            }
        }
        DB::table('mata_pelajaran')->insert($mapelRows);

        $mapelTa2 = DB::table('mata_pelajaran')->where('tahun_ajaran_id', $ta2Id)->orderBy('id')->pluck('id')->all();
        $mapelTa1 = DB::table('mata_pelajaran')->where('tahun_ajaran_id', $ta1Id)->orderBy('id')->pluck('id')->all();

        // 6. Pengajaran (250: 180 di TA2 aktif [15 kelas x 12 mapel], 70 di TA1 arsip)
        $pengajaranRows = [];
        // 15 kelas x 12 mapel = 180
        foreach ($kelasTa2 as $kIdx => $kId) {
            for ($m = 0; $m < 12; $m++) {
                $guruId = ($kIdx === 0 && $m < 3) ? $guruIds[0] : (($kIdx === 0 && $m === 3) ? $guruIds[1] : $guruIds[($kIdx * 12 + $m) % count($guruIds)]);
                $pengajaranRows[] = [
                    'tahun_ajaran_id'   => $ta2Id,
                    'kelas_id'          => $kId,
                    'guru_id'           => $guruId,
                    'mata_pelajaran_id' => $mapelTa2[$m],
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
            }
        }
        // 70 pengajaran di TA1
        for ($i = 0; $i < 70; $i++) {
            $kId = $kelasTa1[intdiv($i, 5)];
            $mId = $mapelTa1[$i % 15];
            $pengajaranRows[] = [
                'tahun_ajaran_id'   => $ta1Id,
                'kelas_id'          => $kId,
                'guru_id'           => $guruIds[$i % count($guruIds)],
                'mata_pelajaran_id' => $mId,
                'created_at'        => $now,
                'updated_at'        => $now,
            ];
        }
        DB::table('pengajaran')->insert($pengajaranRows);

        $pengajaranList = DB::table('pengajaran')->orderBy('id')->get(['id', 'tahun_ajaran_id', 'kelas_id', 'guru_id'])->all();

        // 7. Jadwal Pertemuan (3.600)
        $jadwalRows = [];
        $baseDate = Carbon::parse('2026-08-03');
        foreach ($pengajaranList as $pIdx => $p) {
            $countPerP = $pIdx < 100 ? 15 : 14; // 100*15 + 150*14 = 1500 + 2100 = 3600
            for ($ke = 1; $ke <= $countPerP; $ke++) {
                $tgl = $baseDate->copy()->addWeeks($ke - 1)->addDays($pIdx % 5)->format('Y-m-d');
                $jadwalRows[] = [
                    'pengajaran_id'     => $p->id,
                    'pola_jadwal_id'    => null,
                    'pertemuan_ke'      => $ke,
                    'tanggal'           => $tgl,
                    'jam_mulai'         => '08:00:00',
                    'jam_selesai'       => '09:30:00',
                    'topik'             => "STRESS Topik Pertemuan {$ke}",
                    'is_generated'      => 0,
                    'status_konfirmasi' => ($ke % 20 === 0) ? 'draft' : 'dikonfirmasi',
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
            }
        }
        foreach (array_chunk($jadwalRows, 1000) as $chunk) {
            DB::table('jadwal_pertemuan')->insert($chunk);
        }

        $jadwalByPengajaran = [];
        $jadwalConfirmedTa2 = [];
        foreach (DB::table('jadwal_pertemuan')->orderBy('id')->get(['id', 'pengajaran_id', 'status_konfirmasi']) as $j) {
            $jadwalByPengajaran[$j->pengajaran_id][] = $j->id;
        }
        $ta2PengajaranMap = [];
        foreach ($pengajaranList as $p) {
            $ta2PengajaranMap[$p->id] = $p;
        }

        // 8. Materi (1.000 = 250 * 4) & Video (250 = 250 * 1)
        $materiRows = [];
        $videoRows = [];
        foreach ($pengajaranList as $p) {
            $jIds = $jadwalByPengajaran[$p->id] ?? [];
            for ($m = 1; $m <= 4; $m++) {
                $materiRows[] = [
                    'pengajaran_id'       => $p->id,
                    'jadwal_pertemuan_id' => $m <= 3 && isset($jIds[$m - 1]) ? $jIds[$m - 1] : null,
                    'judul'               => "STRESS Materi {$m} P{$p->id}",
                    'deskripsi'           => "Materi pembelajaran sintetis ke-{$m}.",
                    'file_path'           => null,
                    'original_filename'   => null,
                    'urutan'              => $m,
                    'is_published'        => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ];
            }
            $videoRows[] = [
                'pengajaran_id'       => $p->id,
                'jadwal_pertemuan_id' => $jIds[0] ?? null,
                'judul'               => "STRESS Video Pembelajaran P{$p->id}",
                'deskripsi'           => 'Video pembelajaran sintetis untuk uji beban UI.',
                'url_video'           => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'file_path'           => null,
                'original_filename'   => null,
                'urutan'              => 1,
                'is_published'        => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ];
        }
        foreach (array_chunk($materiRows, 500) as $chunk) {
            DB::table('materi')->insert($chunk);
        }
        DB::table('video_pembelajaran')->insert($videoRows);

        // 9. Tugas (500 = 250 * 2) & Pengumpulan Tugas (12.000 = 500 * 24)
        $tugasRows = [];
        $deadline = Carbon::now()->addDays(7)->format('Y-m-d H:i:s');
        foreach ($pengajaranList as $p) {
            $jIds = $jadwalByPengajaran[$p->id] ?? [];
            for ($t = 1; $t <= 2; $t++) {
                $tugasRows[] = [
                    'pengajaran_id'       => $p->id,
                    'jadwal_pertemuan_id' => $jIds[$t - 1] ?? null,
                    'judul'               => "STRESS Tugas {$t} P{$p->id}",
                    'deskripsi'           => "Deskripsi tugas sintetis {$t}.",
                    'file_soal'           => null,
                    'file_soal_original_name' => null,
                    'tipe_pengumpulan'    => 'teks',
                    'batas_pengumpulan'   => $deadline,
                    'is_nilai_published'  => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ];
            }
        }
        DB::table('tugas')->insert($tugasRows);

        $tugasList = DB::table('tugas')->orderBy('id')->get(['id', 'pengajaran_id']);
        $pengumpulanRows = [];
        foreach ($tugasList as $tg) {
            $p = $ta2PengajaranMap[$tg->pengajaran_id];
            $kelasSiswa = $siswaPerKelasTa2[$p->kelas_id] ?? array_slice($siswaIds, 0, 40);
            for ($s = 0; $s < 24; $s++) {
                $pengumpulanRows[] = [
                    'tugas_id'      => $tg->id,
                    'siswa_id'      => $kelasSiswa[$s],
                    'teks_jawaban'  => "STRESS jawaban tugas {$tg->id} siswa {$s}",
                    'nilai'         => 75 + ($s % 25),
                    'catatan_guru'  => 'Bagus (data sintetis)',
                    'submitted_at'  => $now,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
            }
            if (count($pengumpulanRows) >= 1000) {
                DB::table('pengumpulan_tugas')->insert($pengumpulanRows);
                $pengumpulanRows = [];
            }
        }
        if ($pengumpulanRows) {
            DB::table('pengumpulan_tugas')->insert($pengumpulanRows);
        }

        // 10. Kuis (250), Soal (1.500 = 250 * 6), Pilihan (6.000 = 1.500 * 4), Hasil Kuis (5.000 = 250 * 20)
        $kuisMulai = Carbon::now()->subDays(1)->format('Y-m-d H:i:s');
        $kuisSelesai = Carbon::now()->addDays(7)->format('Y-m-d H:i:s');
        $kuisRows = [];
        foreach ($pengajaranList as $pIdx => $p) {
            $jenis = match ($pIdx % 5) {
                3 => Kuis::JENIS_UTS,
                4 => Kuis::JENIS_UAS,
                default => Kuis::JENIS_KUIS,
            };
            $isUjian = $jenis !== Kuis::JENIS_KUIS;
            $kuisRows[] = [
                'pengajaran_id'       => $p->id,
                'jadwal_pertemuan_id' => $isUjian ? null : ($jadwalByPengajaran[$p->id][0] ?? null),
                'jenis'               => $jenis,
                'judul'               => "STRESS " . ($isUjian ? strtoupper($jenis) : 'Kuis') . " P{$p->id}",
                'deskripsi'           => 'Evaluasi sintetis untuk stress test.',
                'durasi_menit'        => $isUjian ? 60 : 20,
                'max_percobaan'       => $isUjian ? 1 : 2,
                'waktu_mulai'         => $kuisMulai,
                'waktu_selesai'       => $kuisSelesai,
                'is_nilai_published'  => 1,
                'is_published'        => 1,
                'token_akses'         => $isUjian ? Kuis::generateRandomToken() : null,
                'acak_soal'           => $isUjian ? 1 : 0,
                'acak_opsi'           => $isUjian ? 1 : 0,
                'created_at'          => $now,
                'updated_at'          => $now,
            ];
        }
        DB::table('kuis')->insert($kuisRows);

        $kuisList = DB::table('kuis')->orderBy('id')->get(['id', 'pengajaran_id']);
        $soalRows = [];
        foreach ($kuisList as $k) {
            for ($q = 1; $q <= 6; $q++) {
                $soalRows[] = [
                    'kuis_id'    => $k->id,
                    'pertanyaan' => "STRESS Soal {$q} pada Kuis {$k->id}?",
                    'tipe'       => 'pilihan_ganda',
                    'urutan'     => $q,
                    'poin'       => 10,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        foreach (array_chunk($soalRows, 500) as $chunk) {
            DB::table('soal_kuis')->insert($chunk);
        }

        $soalIds = DB::table('soal_kuis')->orderBy('id')->pluck('id')->all();
        $pilihanRows = [];
        foreach ($soalIds as $sId) {
            for ($o = 1; $o <= 4; $o++) {
                $pilihanRows[] = [
                    'soal_id'    => $sId,
                    'teks'       => "Opsi {$o}",
                    'is_benar'   => $o === 1 ? 1 : 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (count($pilihanRows) >= 1000) {
                DB::table('pilihan_jawaban')->insert($pilihanRows);
                $pilihanRows = [];
            }
        }
        if ($pilihanRows) {
            DB::table('pilihan_jawaban')->insert($pilihanRows);
        }

        $hasilRows = [];
        foreach ($kuisList as $k) {
            $p = $ta2PengajaranMap[$k->pengajaran_id];
            $kelasSiswa = $siswaPerKelasTa2[$p->kelas_id] ?? array_slice($siswaIds, 0, 40);
            for ($s = 0; $s < 20; $s++) {
                $hasilRows[] = [
                    'kuis_id'      => $k->id,
                    'siswa_id'     => $kelasSiswa[$s],
                    'percobaan_ke' => 1,
                    'nilai'        => 60 + (($s * 7) % 41),
                    'mulai_at'     => $kuisMulai,
                    'selesai_at'   => $now,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ];
            }
            if (count($hasilRows) >= 1000) {
                DB::table('hasil_kuis')->insert($hasilRows);
                $hasilRows = [];
            }
        }
        if ($hasilRows) {
            DB::table('hasil_kuis')->insert($hasilRows);
        }

        // 11. Riwayat Absensi (60.000 = 1.500 jadwal * 40 siswa di kelasnya)
        $absensiStatuses = ['hadir', 'hadir', 'hadir', 'hadir', 'hadir', 'hadir', 'izin', 'sakit', 'alpa'];
        $absensiJadwals = DB::table('jadwal_pertemuan')
            ->where('status_konfirmasi', 'dikonfirmasi')
            ->orderBy('id')
            ->limit(1500)
            ->get(['id', 'pengajaran_id']);
        $absensiRows = [];
        foreach ($absensiJadwals as $j) {
            $p = $ta2PengajaranMap[$j->pengajaran_id];
            $kelasSiswa = $siswaPerKelasTa2[$p->kelas_id] ?? array_slice($siswaIds, 0, 40);
            foreach ($kelasSiswa as $idx => $sId) {
                $absensiRows[] = [
                    'jadwal_pertemuan_id' => $j->id,
                    'siswa_id'            => $sId,
                    'status'              => $absensiStatuses[($j->id + $idx) % count($absensiStatuses)],
                    'keterangan'          => null,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ];
            }
            if (count($absensiRows) >= 2000) {
                DB::table('absensi')->insert($absensiRows);
                $absensiRows = [];
            }
        }
        if ($absensiRows) {
            DB::table('absensi')->insert($absensiRows);
        }

        // 12. Forum (600 topik) & Tanggapan (6.000 balasan = 10 per topik)
        $topikRows = [];
        for ($i = 0; $i < 600; $i++) {
            $p = $pengajaranList[$i % count($pengajaranList)];
            $topikRows[] = [
                'pengajaran_id' => $p->id,
                'user_id'       => $p->guru_id,
                'parent_id'     => null,
                'judul'         => "STRESS Topik Diskusi " . ($i + 1),
                'isi'           => "Pertanyaan diskusi sintetis nomor " . ($i + 1) . ".",
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
        }
        DB::table('forum_diskusi')->insert($topikRows);

        $topikList = DB::table('forum_diskusi')->whereNull('parent_id')->orderBy('id')->get(['id', 'pengajaran_id']);
        $balasanRows = [];
        foreach ($topikList as $t) {
            $p = $ta2PengajaranMap[$t->pengajaran_id];
            $kelasSiswa = $siswaPerKelasTa2[$p->kelas_id] ?? array_slice($siswaIds, 0, 40);
            for ($b = 0; $b < 10; $b++) {
                $balasanRows[] = [
                    'pengajaran_id' => $t->pengajaran_id,
                    'user_id'       => $kelasSiswa[$b],
                    'parent_id'     => $t->id,
                    'judul'         => null,
                    'isi'           => "STRESS tanggapan ke-" . ($b + 1) . " pada topik {$t->id}.",
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
            }
            if (count($balasanRows) >= 1000) {
                DB::table('forum_diskusi')->insert($balasanRows);
                $balasanRows = [];
            }
        }
        if ($balasanRows) {
            DB::table('forum_diskusi')->insert($balasanRows);
        }

        // 13. Notifikasi (10.000)
        $notifTipes = ['jadwal', 'tugas', 'kuis', 'nilai', 'forum'];
        $notifRows = [];
        for ($n = 0; $n < 10000; $n++) {
            $uId = $allUserIds[$n % count($allUserIds)];
            $notifRows[] = [
                'user_id'    => $uId,
                'judul'      => "STRESS Notifikasi #" . ($n + 1),
                'pesan'      => "Pesan notifikasi sintetis ke-" . ($n + 1) . " untuk stress test.",
                'tipe'       => $notifTipes[$n % 5],
                'url'        => '/',
                'is_read'    => ($n % 3 === 0) ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (count($notifRows) >= 1000) {
                DB::table('notifikasi')->insert($notifRows);
                $notifRows = [];
            }
        }
        if ($notifRows) {
            DB::table('notifikasi')->insert($notifRows);
        }
    }
}
