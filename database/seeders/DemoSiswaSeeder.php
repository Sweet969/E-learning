<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\HasilKuis;
use App\Models\JadwalPertemuan;
use App\Models\JawabanKuis;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Materi;
use App\Models\Nilai;
use App\Models\Notifikasi;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\PilihanJawaban;
use App\Models\PolaJadwal;
use App\Models\SoalKuis;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use App\Models\VideoPembelajaran;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DemoSiswaSeeder extends Seeder
{
    /**
     * Seeder khusus data demo untuk menguji tampilan Dashboard Siswa & menu terkait
     * pada kelas X-A (Tahun Pelajaran aktif).
     *
     * Idempoten (aman dijalankan berulang kali) dan tidak menghapus/mengubah data eksisting.
     */
    public function run(): void
    {
        $now = Carbon::now('Asia/Jakarta');

        $tahunAjaran = TahunAjaran::where('is_aktif', true)->first();
        if (!$tahunAjaran) {
            throw new \RuntimeException('Tahun Pelajaran aktif tidak ditemukan.');
        }

        $kelas = Kelas::where('tahun_ajaran_id', $tahunAjaran->id)
            ->where(function ($q) {
                $q->where('nama', 'X-A')
                    ->orWhere(function ($q2) {
                        $q2->where('tingkat', 'X')->where('nama', 'like', '%A%');
                    });
            })
            ->first();

        if (!$kelas) {
            throw new \RuntimeException("Kelas X-A pada Tahun Pelajaran {$tahunAjaran->nama} tidak ditemukan.");
        }

        // Ambil siswa eksisting pada kelas X-A (prioritaskan NIS 20240001 jika ada)
        $targetSiswa = User::where('role', 'siswa')
            ->whereHas('siswaKelas', function ($q) use ($kelas, $tahunAjaran) {
                $q->where('kelas_id', $kelas->id)
                    ->where('tahun_ajaran_id', $tahunAjaran->id);
            })
            ->orderByRaw("CASE WHEN nip_nis = '20240001' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();

        if (!$targetSiswa) {
            throw new \RuntimeException("Tidak ditemukan akun siswa pada kelas {$kelas->nama_lengkap}.");
        }

        $summary = DB::transaction(function () use ($now, $tahunAjaran, $kelas, $targetSiswa) {
            $todayStr = $now->toDateString();

            // -----------------------------------------------------------------
            // 1. Akun Guru (pakai yang sudah ada + buat 3 guru fiktif tambahan)
            // -----------------------------------------------------------------
            $existingGurus = User::where('role', 'guru')->orderBy('id')->get();
            $guruInggris = $existingGurus->get(0) ?? User::firstOrCreate(
                ['nip_nis' => '197501012000031001'],
                ['name' => 'Drs. H. Ahmad Dahlan, M.Pd.', 'password' => Hash::make('guru123'), 'role' => 'guru', 'is_active' => true]
            );
            $guruMatematika = $existingGurus->get(1) ?? User::firstOrCreate(
                ['nip_nis' => '198205122005012003'],
                ['name' => 'Siti Rahmawati, S.Pd.', 'password' => Hash::make('guru123'), 'role' => 'guru', 'is_active' => true]
            );

            $guruTambahanDefs = [
                'IND' => ['nip_nis' => '199107222018032002', 'name' => 'Ratna Kusuma, M.Pd.'],
                'INF' => ['nip_nis' => '199411082020121003', 'name' => 'Bagus Prasetyo, S.Kom.'],
                'FIS' => ['nip_nis' => '198903152015021001', 'name' => 'Hendra Wijaya, M.Si.'],
            ];

            $guruMap = [
                'ING' => $guruInggris,
                'MAT' => $guruMatematika,
            ];
            $guruCreated = 0;

            foreach ($guruTambahanDefs as $kode => $def) {
                $guru = User::firstOrCreate(
                    ['nip_nis' => $def['nip_nis']],
                    [
                        'name'      => $def['name'],
                        'password'  => Hash::make('guru123'),
                        'role'      => 'guru',
                        'is_active' => true,
                    ]
                );
                if ($guru->wasRecentlyCreated) {
                    $guruCreated++;
                }
                $guruMap[$kode] = $guru;
            }

            // Pastikan 5 pengajar benar-benar berbeda jika DB awal hanya punya 1 guru
            if ($guruInggris->id === $guruMatematika->id) {
                $guruMatematika = User::firstOrCreate(
                    ['nip_nis' => '198205122005012003'],
                    ['name' => 'Siti Rahmawati, S.Pd.', 'password' => Hash::make('guru123'), 'role' => 'guru', 'is_active' => true]
                );
                $guruMap['MAT'] = $guruMatematika;
            }

            // -----------------------------------------------------------------
            // 2. Mata Pelajaran & Pengajaran (TA Aktif + Kelas X-A)
            // -----------------------------------------------------------------
            $mapelDefs = [
                'MAT' => ['nama' => 'Matematika', 'deskripsi' => 'Aljabar, Fungsi, Trigonometri, dan Geometri Kelas X'],
                'IND' => ['nama' => 'Bahasa Indonesia', 'deskripsi' => 'Teks Laporan, Eksposisi, dan Literasi Akademik'],
                'ING' => ['nama' => 'Bahasa Inggris', 'deskripsi' => 'English Reading, Grammar, and Academic Communication'],
                'INF' => ['nama' => 'Informatika', 'deskripsi' => 'Algoritma, Pemrograman Dasar, dan Literasi Digital'],
                'FIS' => ['nama' => 'Fisika', 'deskripsi' => 'Pengukuran, Kinematika, dan Hukum Newton'],
            ];

            $pengajaranMap = [];
            $mapelCreated = 0;
            $pengajaranCreated = 0;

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

                // Jika pengajaran untuk kelas X-A + mapel ini pada TA aktif sudah ada (mis. Bahasa Inggris), pakai yang ada
                $pengajaran = Pengajaran::where('tahun_ajaran_id', $tahunAjaran->id)
                    ->where('kelas_id', $kelas->id)
                    ->where('mata_pelajaran_id', $mapel->id)
                    ->first();

                if (!$pengajaran) {
                    $pengajaran = Pengajaran::firstOrCreate([
                        'tahun_ajaran_id'   => $tahunAjaran->id,
                        'kelas_id'          => $kelas->id,
                        'guru_id'           => $guruMap[$kode]->id,
                        'mata_pelajaran_id' => $mapel->id,
                    ]);
                    if ($pengajaran->wasRecentlyCreated) {
                        $pengajaranCreated++;
                    }
                }

                $pengajaranMap[$kode] = $pengajaran;
            }

            // -----------------------------------------------------------------
            // 3. Jadwal Pertemuan
            //    - 2 hari ini (1 selesai, 1 belum selesai)
            //    - 2 besok
            //    - 1 lusa
            //    - 3 lampau berstatus selesai
            //    - Pertemuan lampau tambahan hanya bila dibutuhkan untuk kuota absensi
            // -----------------------------------------------------------------
            $jamSelesaiMulai = $now->lt($now->copy()->setTime(9, 30))
                ? [$now->copy()->subMinutes(75)->format('H:i:00'), $now->copy()->subMinutes(15)->format('H:i:00')]
                : ['07:30:00', '09:00:00'];

            $jamBelumMulai = $now->lt($now->copy()->setTime(21, 30))
                ? ['21:30:00', '23:00:00']
                : [$now->copy()->addMinutes(10)->format('H:i:00'), '23:55:00'];

            $jadwalSpecs = [
                // 2 Hari ini
                ['key' => 'today_done', 'kode' => 'MAT', 'ke' => 101, 'tgl' => $todayStr, 'mulai' => $jamSelesaiMulai[0], 'selesai' => $jamSelesaiMulai[1], 'topik' => 'Persamaan Linear Dua Variabel'],
                ['key' => 'today_open', 'kode' => 'IND', 'ke' => 102, 'tgl' => $todayStr, 'mulai' => $jamBelumMulai[0], 'selesai' => $jamBelumMulai[1], 'topik' => 'Analisis Struktur Teks Eksposisi'],
                // 2 Besok
                ['key' => 'tmr_1', 'kode' => 'INF', 'ke' => 103, 'tgl' => $now->copy()->addDay()->toDateString(), 'mulai' => '07:30:00', 'selesai' => '09:00:00', 'topik' => 'Algoritma Percabangan & Flowchart'],
                ['key' => 'tmr_2', 'kode' => 'FIS', 'ke' => 104, 'tgl' => $now->copy()->addDay()->toDateString(), 'mulai' => '09:30:00', 'selesai' => '11:00:00', 'topik' => 'Besaran Pokok, Satuan, dan Angka Penting'],
                // 1 Lusa
                ['key' => 'lusa_1', 'kode' => 'ING', 'ke' => 105, 'tgl' => $now->copy()->addDays(2)->toDateString(), 'mulai' => '08:00:00', 'selesai' => '09:30:00', 'topik' => 'Descriptive Text & Reading Comprehension'],
                // 3 Lampau selesai
                ['key' => 'past_1', 'kode' => 'MAT', 'ke' => 106, 'tgl' => $now->copy()->subDays(2)->toDateString(), 'mulai' => '08:00:00', 'selesai' => '09:30:00', 'topik' => 'Eksponen dan Sifat Bilangan Berpangkat'],
                ['key' => 'past_2', 'kode' => 'IND', 'ke' => 107, 'tgl' => $now->copy()->subDays(4)->toDateString(), 'mulai' => '10:00:00', 'selesai' => '11:30:00', 'topik' => 'Teks Laporan Hasil Observasi'],
                ['key' => 'past_3', 'kode' => 'INF', 'ke' => 108, 'tgl' => $now->copy()->subDays(6)->toDateString(), 'mulai' => '07:30:00', 'selesai' => '09:00:00', 'topik' => 'Pengantar Berpikir Komputasional'],
            ];

            $jadwalMap = [];
            $jadwalCreated = 0;

            foreach ($jadwalSpecs as $sp) {
                $j = JadwalPertemuan::firstOrCreate(
                    [
                        'pengajaran_id' => $pengajaranMap[$sp['kode']]->id,
                        'pertemuan_ke'  => $sp['ke'],
                    ],
                    [
                        'tanggal'           => $sp['tgl'],
                        'jam_mulai'         => $sp['mulai'],
                        'jam_selesai'       => $sp['selesai'],
                        'topik'             => $sp['topik'],
                        'is_generated'      => false,
                        'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
                    ]
                );
                if ($j->wasRecentlyCreated) {
                    $jadwalCreated++;
                }
                $jadwalMap[$sp['key']] = $j;
            }

            // -----------------------------------------------------------------
            // 4. Absensi Target Siswa: total 8 hadir, 1 izin, 1 sakit, 0 alpa
            //    (Menghitung absensi eksisting agar aman bila dijalankan berulang kali)
            // -----------------------------------------------------------------
            $histSpecs = [
                ['kode' => 'FIS', 'ke' => 109, 'days_ago' => 8],
                ['kode' => 'ING', 'ke' => 110, 'days_ago' => 10],
                ['kode' => 'MAT', 'ke' => 111, 'days_ago' => 12],
                ['kode' => 'IND', 'ke' => 112, 'days_ago' => 14],
                ['kode' => 'INF', 'ke' => 113, 'days_ago' => 16],
                ['kode' => 'FIS', 'ke' => 114, 'days_ago' => 18],
                ['kode' => 'ING', 'ke' => 115, 'days_ago' => 20],
                ['kode' => 'FIS', 'ke' => 116, 'days_ago' => 22],
            ];

            $absensiCreated = 0;
            $baseAbsensiPairs = [
                [$jadwalMap['today_done'], Absensi::STATUS_HADIR, 'Hadir tepat waktu'],
                [$jadwalMap['past_1'], Absensi::STATUS_HADIR, 'Mengikuti sesi latihan soal'],
                [$jadwalMap['past_2'], Absensi::STATUS_IZIN, 'Izin kegiatan lomba sekolah'],
                [$jadwalMap['past_3'], Absensi::STATUS_SAKIT, 'Surat keterangan sakit orang tua'],
            ];

            foreach ($baseAbsensiPairs as [$j, $status, $ket]) {
                $existingCountSameStatus = Absensi::where('siswa_id', $targetSiswa->id)
                    ->where('status', $status)
                    ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
                        ->whereHas('pengajaran', fn($qp) => $qp->where('tahun_ajaran_id', $tahunAjaran->id)))
                    ->count();

                $alreadyForThisJadwal = Absensi::where('jadwal_pertemuan_id', $j->id)
                    ->where('siswa_id', $targetSiswa->id)
                    ->exists();

                $cap = $status === Absensi::STATUS_HADIR ? 8 : 1;
                if (!$alreadyForThisJadwal && $existingCountSameStatus < $cap) {
                    Absensi::firstOrCreate(
                        ['jadwal_pertemuan_id' => $j->id, 'siswa_id' => $targetSiswa->id],
                        ['status' => $status, 'keterangan' => $ket]
                    );
                    $absensiCreated++;
                }
            }

            foreach ($histSpecs as $hs) {
                $currentHadir = Absensi::where('siswa_id', $targetSiswa->id)
                    ->where('status', Absensi::STATUS_HADIR)
                    ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
                        ->whereHas('pengajaran', fn($qp) => $qp->where('tahun_ajaran_id', $tahunAjaran->id)))
                    ->count();

                if ($currentHadir >= 8) {
                    break;
                }

                $jh = JadwalPertemuan::firstOrCreate(
                    [
                        'pengajaran_id' => $pengajaranMap[$hs['kode']]->id,
                        'pertemuan_ke'  => $hs['ke'],
                    ],
                    [
                        'tanggal'           => $now->copy()->subDays($hs['days_ago'])->toDateString(),
                        'jam_mulai'         => '08:00:00',
                        'jam_selesai'       => '09:30:00',
                        'topik'             => 'Pertemuan Terjadwal Semester Ganjil',
                        'is_generated'      => false,
                        'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
                    ]
                );
                if ($jh->wasRecentlyCreated) {
                    $jadwalCreated++;
                }

                $ab = Absensi::firstOrCreate(
                    ['jadwal_pertemuan_id' => $jh->id, 'siswa_id' => $targetSiswa->id],
                    ['status' => Absensi::STATUS_HADIR, 'keterangan' => 'Hadir mengikuti pembelajaran']
                );
                if ($ab->wasRecentlyCreated) {
                    $absensiCreated++;
                }
            }

            // -----------------------------------------------------------------
            // 5. Materi: 6 materi tersebar (4 dokumen PDF + 2 teks bacaan)
            //    + 2 VideoPembelajaran di tabel video_pembelajaran (karena tabel materi tidak punya kolom video)
            // -----------------------------------------------------------------
            $materiDefs = [
                ['kode' => 'MAT', 'judul' => 'Modul 1: Eksponen dan Bentuk Akar', 'deskripsi' => 'Rangkuman sifat-sifat eksponen beserta contoh soal latihan.', 'file' => 'demo_materi_eksponen.pdf', 'urutan' => 1],
                ['kode' => 'MAT', 'judul' => 'Ringkasan Sistem Persamaan Linear', 'deskripsi' => 'Bacaan pengantar metode eliminasi, substitusi, dan grafik untuk SPLDV.', 'file' => null, 'urutan' => 2],
                ['kode' => 'IND', 'judul' => 'Panduan Menyusun Teks Eksposisi', 'deskripsi' => 'Struktur tesis, argumentasi, dan penegasan ulang pada teks eksposisi.', 'file' => 'demo_materi_eksposisi.pdf', 'urutan' => 1],
                ['kode' => 'ING', 'judul' => 'Grammar Reference: Simple Present & Past', 'deskripsi' => 'Catatan ringkas penggunaan tenses beserta latihan pemahaman teks.', 'file' => null, 'urutan' => 1],
                ['kode' => 'INF', 'judul' => 'Dasar Algoritma dan Pemrograman', 'deskripsi' => 'Pengenalan pseudocode, tipe data dasar, dan percabangan logika.', 'file' => 'demo_materi_algoritma.pdf', 'urutan' => 1],
                ['kode' => 'FIS', 'judul' => 'Modul Praktikum Pengukuran & Ketidakpastian', 'deskripsi' => 'Panduan penggunaan jangka sorong, mikrometer sekrup, dan aturan angka penting.', 'file' => 'demo_materi_pengukuran.pdf', 'urutan' => 1],
            ];

            $materiCreated = 0;
            foreach ($materiDefs as $md) {
                $storagePath = null;
                if ($md['file']) {
                    $storagePath = 'materi/' . $md['file'];
                    if (!Storage::disk('private')->exists($storagePath)) {
                        Storage::disk('private')->put($storagePath, $this->buildSamplePdf($md['judul']));
                    }
                }

                $materi = Materi::firstOrCreate(
                    [
                        'pengajaran_id' => $pengajaranMap[$md['kode']]->id,
                        'judul'         => $md['judul'],
                    ],
                    [
                        'deskripsi'         => $md['deskripsi'],
                        'file_path'         => $storagePath,
                        'original_filename' => $md['file'],
                        'urutan'            => $md['urutan'],
                    ]
                );
                if ($materi->wasRecentlyCreated) {
                    $materiCreated++;
                }
            }

            $videoDefs = [
                ['kode' => 'MAT', 'judul' => 'Video Pembahasan Soal SPLDV', 'deskripsi' => 'Pembahasan visual langkah demi langkah menyelesaikan SPLDV.', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'urutan' => 1],
                ['kode' => 'INF', 'judul' => 'Visualisasi Flowchart Percabangan', 'deskripsi' => 'Contoh alur flowchart kasus kelulusan nilai siswa.', 'url' => 'https://www.youtube.com/watch?v=oHg5SJYRHA0', 'urutan' => 1],
            ];

            $videoCreated = 0;
            foreach ($videoDefs as $vd) {
                $video = VideoPembelajaran::firstOrCreate(
                    [
                        'pengajaran_id' => $pengajaranMap[$vd['kode']]->id,
                        'judul'         => $vd['judul'],
                    ],
                    [
                        'deskripsi' => $vd['deskripsi'],
                        'url_video' => $vd['url'],
                        'urutan'    => $vd['urutan'],
                    ]
                );
                if ($video->wasRecentlyCreated) {
                    $videoCreated++;
                }
            }

            // -----------------------------------------------------------------
            // 6. Tugas: 5 kondisi berbeda
            // -----------------------------------------------------------------
            $tugasCreated = 0;

            // (1) Tenggat besok - belum dikumpulkan
            $tugasBesok = Tugas::firstOrCreate(
                [
                    'pengajaran_id' => $pengajaranMap['MAT']->id,
                    'judul'         => 'Latihan Soal SPLDV (Tenggat Besok)',
                ],
                [
                    'deskripsi'          => 'Kerjakan 5 soal persamaan linear dua variabel dan unggah jawaban dalam format PDF.',
                    'tipe_pengumpulan'   => 'file',
                    'batas_pengumpulan'  => $now->copy()->addDay()->setTime(23, 59, 0),
                    'is_nilai_published' => false,
                ]
            );
            if ($tugasBesok->wasRecentlyCreated) $tugasCreated++;

            // (2) Tenggat 3 hari lagi - belum dikumpulkan
            $tugasTigaHari = Tugas::firstOrCreate(
                [
                    'pengajaran_id' => $pengajaranMap['INF']->id,
                    'judul'         => 'Rancangan Pseudocode Program Kasir',
                ],
                [
                    'deskripsi'          => 'Tuliskan pseudocode perhitungan diskon bertingkat secara terstruktur.',
                    'tipe_pengumpulan'   => 'teks',
                    'batas_pengumpulan'  => $now->copy()->addDays(3)->setTime(23, 59, 0),
                    'is_nilai_published' => false,
                ]
            );
            if ($tugasTigaHari->wasRecentlyCreated) $tugasCreated++;

            // (3) Sudah lewat tenggat dan belum dikumpulkan
            $tugasTerlambat = Tugas::firstOrCreate(
                [
                    'pengajaran_id' => $pengajaranMap['FIS']->id,
                    'judul'         => 'Laporan Pengukuran Mikrometer',
                ],
                [
                    'deskripsi'          => 'Kumpulkan tabel hasil pengukuran diameter benda dan analisis ketelitiannya.',
                    'tipe_pengumpulan'   => 'file',
                    'batas_pengumpulan'  => $now->copy()->subDays(2)->setTime(23, 59, 0),
                    'is_nilai_published' => false,
                ]
            );
            if ($tugasTerlambat->wasRecentlyCreated) $tugasCreated++;

            // (4) Sudah dikumpulkan, menunggu nilai
            $tugasMenunggu = Tugas::firstOrCreate(
                [
                    'pengajaran_id' => $pengajaranMap['IND']->id,
                    'judul'         => 'Esai Gagasan Pokok Teks Eksposisi',
                ],
                [
                    'deskripsi'          => 'Susun satu paragraf argumen bertema pendidikan digital di sekolah.',
                    'tipe_pengumpulan'   => 'teks',
                    'batas_pengumpulan'  => $now->copy()->addDays(2)->setTime(20, 0, 0),
                    'is_nilai_published' => false,
                ]
            );
            if ($tugasMenunggu->wasRecentlyCreated) $tugasCreated++;

            PengumpulanTugas::firstOrCreate(
                [
                    'tugas_id' => $tugasMenunggu->id,
                    'siswa_id' => $targetSiswa->id,
                ],
                [
                    'teks_jawaban' => 'Pemanfaatan platform e-learning sekolah membantu siswa mengakses materi pelajaran lebih terstruktur serta melatih kemandirian belajar.',
                    'nilai'        => null,
                    'catatan_guru' => null,
                    'submitted_at' => $now->copy()->subHours(4),
                ]
            );

            // (5) Sudah dikumpulkan dan dinilai (dipublikasikan)
            $tugasDinilai = Tugas::firstOrCreate(
                [
                    'pengajaran_id' => $pengajaranMap['MAT']->id,
                    'judul'         => 'Tugas Pengayaan Bilangan Berpangkat',
                ],
                [
                    'deskripsi'          => 'Selesaikan penyederhanaan bentuk pangkat dan akar berikut dengan langkah lengkap.',
                    'tipe_pengumpulan'   => 'teks',
                    'batas_pengumpulan'  => $now->copy()->subDays(4)->setTime(23, 59, 0),
                    'is_nilai_published' => true,
                ]
            );
            if ($tugasDinilai->wasRecentlyCreated) $tugasCreated++;

            PengumpulanTugas::firstOrCreate(
                [
                    'tugas_id' => $tugasDinilai->id,
                    'siswa_id' => $targetSiswa->id,
                ],
                [
                    'teks_jawaban' => '1) 2^5 x 2^3 = 2^8 = 256. 2) (3^2)^3 = 3^6 = 729. Langkah penyederhanaan lengkap.',
                    'nilai'        => 87.00,
                    'catatan_guru' => 'Langkah pengerjaan rapi dan tepat.',
                    'submitted_at' => $now->copy()->subDays(5),
                ]
            );

            // -----------------------------------------------------------------
            // 7. Kuis: 2 kuis aktif dan 1 kuis selesai dengan nilai dipublikasikan
            // -----------------------------------------------------------------
            $kuisCreated = 0;

            $kuisAktif1 = Kuis::firstOrCreate(
                [
                    'pengajaran_id' => $pengajaranMap['INF']->id,
                    'judul'         => 'Kuis Logika & Algoritma Dasar',
                ],
                [
                    'deskripsi'          => 'Evaluasi pemahaman pseudocode, flowchart, dan percabangan.',
                    'durasi_menit'       => 30,
                    'max_percobaan'      => 2,
                    'waktu_mulai'        => $now->copy()->subHours(3),
                    'waktu_selesai'      => $now->copy()->addDays(2),
                    'is_nilai_published' => false,
                ]
            );
            if ($kuisAktif1->wasRecentlyCreated) $kuisCreated++;

            $soalAktif1Pg = SoalKuis::firstOrCreate(
                ['kuis_id' => $kuisAktif1->id, 'urutan' => 1],
                ['pertanyaan' => 'Simbol flowchart berbentuk belah ketupat digunakan untuk menyatakan...', 'tipe' => 'pilihan_ganda', 'poin' => 50]
            );
            foreach ([
                ['Proses perhitungan', false],
                ['Keputusan / percabangan kondisi', true],
                ['Input atau output data', false],
                ['Mulai dan selesai program', false],
                ['Konektor halaman', false],
            ] as [$teks, $benar]) {
                PilihanJawaban::firstOrCreate(['soal_id' => $soalAktif1Pg->id, 'teks' => $teks], ['is_benar' => $benar]);
            }
            SoalKuis::firstOrCreate(
                ['kuis_id' => $kuisAktif1->id, 'urutan' => 2],
                ['pertanyaan' => 'Jelaskan secara singkat perbedaan antara algoritma dan flowchart.', 'tipe' => 'isian', 'poin' => 50]
            );

            $kuisAktif2 = Kuis::firstOrCreate(
                [
                    'pengajaran_id' => $pengajaranMap['FIS']->id,
                    'judul'         => 'Kuis Besaran, Satuan & Pengukuran',
                ],
                [
                    'deskripsi'          => 'Uji pemahaman besaran pokok SI dan ketelitian alat ukur.',
                    'durasi_menit'       => 25,
                    'max_percobaan'      => 1,
                    'waktu_mulai'        => $now->copy()->subHour(),
                    'waktu_selesai'      => $now->copy()->addDays(4),
                    'is_nilai_published' => false,
                ]
            );
            if ($kuisAktif2->wasRecentlyCreated) $kuisCreated++;

            $soalAktif2Pg = SoalKuis::firstOrCreate(
                ['kuis_id' => $kuisAktif2->id, 'urutan' => 1],
                ['pertanyaan' => 'Satuan Sistem Internasional (SI) untuk kuat arus listrik adalah...', 'tipe' => 'pilihan_ganda', 'poin' => 100]
            );
            foreach ([
                ['Volt', false],
                ['Watt', false],
                ['Ampere', true],
                ['Kelvin', false],
                ['Candela', false],
            ] as [$teks, $benar]) {
                PilihanJawaban::firstOrCreate(['soal_id' => $soalAktif2Pg->id, 'teks' => $teks], ['is_benar' => $benar]);
            }

            // Kuis selesai dengan nilai (published = true)
            $kuisSelesai = Kuis::firstOrCreate(
                [
                    'pengajaran_id' => $pengajaranMap['IND']->id,
                    'judul'         => 'Kuis Evaluasi Teks Observasi',
                ],
                [
                    'deskripsi'          => 'Penilaian akhir bab teks laporan hasil observasi.',
                    'durasi_menit'       => 30,
                    'max_percobaan'      => 1,
                    'waktu_mulai'        => $now->copy()->subDays(7),
                    'waktu_selesai'      => $now->copy()->subDays(5),
                    'is_nilai_published' => true,
                ]
            );
            if ($kuisSelesai->wasRecentlyCreated) $kuisCreated++;

            $soalSelesai1 = SoalKuis::firstOrCreate(
                ['kuis_id' => $kuisSelesai->id, 'urutan' => 1],
                ['pertanyaan' => 'Bagian pembuka teks laporan hasil observasi yang berisi pengertian umum objek disebut...', 'tipe' => 'pilihan_ganda', 'poin' => 50]
            );
            $opsiBenarSelesai = null;
            foreach ([
                ['Pernyataan umum / klasifikasi', true],
                ['Deskripsi manfaat', false],
                ['Koda penutup', false],
                ['Orientasi tokoh', false],
                ['Resolusi konflik', false],
            ] as [$teks, $benar]) {
                $p = PilihanJawaban::firstOrCreate(['soal_id' => $soalSelesai1->id, 'teks' => $teks], ['is_benar' => $benar]);
                if ($benar) $opsiBenarSelesai = $p;
            }
            $soalSelesai2 = SoalKuis::firstOrCreate(
                ['kuis_id' => $kuisSelesai->id, 'urutan' => 2],
                ['pertanyaan' => 'Sebutkan dua ciri kebahasaan teks laporan hasil observasi.', 'tipe' => 'isian', 'poin' => 50]
            );

            $hasilKuisSelesai = HasilKuis::firstOrCreate(
                [
                    'kuis_id'      => $kuisSelesai->id,
                    'siswa_id'     => $targetSiswa->id,
                    'percobaan_ke' => 1,
                ],
                [
                    'nilai'      => 93.00,
                    'mulai_at'   => $now->copy()->subDays(6),
                    'selesai_at' => $now->copy()->subDays(6)->addMinutes(19),
                ]
            );

            JawabanKuis::firstOrCreate(
                ['hasil_kuis_id' => $hasilKuisSelesai->id, 'soal_id' => $soalSelesai1->id],
                [
                    'kuis_id'        => $kuisSelesai->id,
                    'siswa_id'       => $targetSiswa->id,
                    'pilihan_id'     => $opsiBenarSelesai?->id,
                    'is_benar'       => true,
                    'poin_diperoleh' => 50.00,
                ]
            );
            JawabanKuis::firstOrCreate(
                ['hasil_kuis_id' => $hasilKuisSelesai->id, 'soal_id' => $soalSelesai2->id],
                [
                    'kuis_id'        => $kuisSelesai->id,
                    'siswa_id'       => $targetSiswa->id,
                    'teks_jawaban'   => 'Menggunakan kalimat definisi dan kata kerja relasional serta berfokus pada fakta objektif.',
                    'is_benar'       => true,
                    'poin_diperoleh' => 43.00,
                ]
            );

            // -----------------------------------------------------------------
            // 8. Nilai bervariasi (65-95) pada tabel nilai agar Rekap Nilai Siswa terisi lengkap
            // -----------------------------------------------------------------
            $nilaiSeeds = [
                ['kode' => 'MAT', 'jenis' => 'harian', 'nilai' => 84.00, 'ket' => 'Ulangan harian persamaan linear'],
                ['kode' => 'MAT', 'jenis' => 'uts', 'nilai' => 79.00, 'ket' => 'UTS Semester Ganjil'],
                ['kode' => 'IND', 'jenis' => 'harian', 'nilai' => 91.00, 'ket' => 'Penilaian praktik membaca'],
                ['kode' => 'ING', 'jenis' => 'harian', 'nilai' => 74.00, 'ket' => 'Latihan reading comprehension'],
                ['kode' => 'INF', 'jenis' => 'harian', 'nilai' => 95.00, 'ket' => 'Praktikum flowchart algoritma'],
                ['kode' => 'FIS', 'jenis' => 'harian', 'nilai' => 68.00, 'ket' => 'Latihan awal pengukuran'],
            ];

            $nilaiCreated = 0;
            foreach ($nilaiSeeds as $ns) {
                $n = Nilai::firstOrCreate(
                    [
                        'pengajaran_id' => $pengajaranMap[$ns['kode']]->id,
                        'siswa_id'      => $targetSiswa->id,
                        'jenis'         => $ns['jenis'],
                    ],
                    [
                        'nilai'      => $ns['nilai'],
                        'keterangan' => $ns['ket'],
                    ]
                );
                if ($n->wasRecentlyCreated) {
                    $nilaiCreated++;
                }
            }

            // -----------------------------------------------------------------
            // 9. Notifikasi: 3 notifikasi belum dibaca
            // -----------------------------------------------------------------
            $notifikasiDefs = [
                [
                    'judul' => 'Tugas Baru: Latihan Soal SPLDV',
                    'pesan' => 'Batas pengumpulan tugas Matematika besok pukul 23:59 WIB. Segera unggah jawaban Anda.',
                    'tipe'  => 'tugas',
                    'url'   => route('siswa.tugas.show', $tugasBesok, false),
                ],
                [
                    'judul' => 'Kuis Online Dibuka: Logika & Algoritma',
                    'pesan' => 'Kuis Informatika sudah aktif dan dapat dikerjakan hingga 2 hari ke depan.',
                    'tipe'  => 'kuis',
                    'url'   => route('siswa.kuis.index', [], false),
                ],
                [
                    'judul' => 'Nilai Dipublikasikan: Kuis & Tugas Terbaru',
                    'pesan' => 'Nilai Tugas Bilangan Berpangkat (87) dan Kuis Teks Observasi (93) telah dipublikasikan.',
                    'tipe'  => 'nilai',
                    'url'   => route('siswa.nilai.index', [], false),
                ],
            ];

            $notifCreated = 0;
            foreach ($notifikasiDefs as $nd) {
                $notif = Notifikasi::firstOrCreate(
                    [
                        'user_id' => $targetSiswa->id,
                        'judul'   => $nd['judul'],
                    ],
                    [
                        'pesan'   => $nd['pesan'],
                        'tipe'    => $nd['tipe'],
                        'url'     => $nd['url'],
                        'is_read' => false,
                    ]
                );
                if ($notif->wasRecentlyCreated) {
                    $notifCreated++;
                }
            }

            // -----------------------------------------------------------------
            // 10. Pola Jadwal Mingguan (5 mapel X-A tersebar Senin-Sabtu,
            //     jam sekolah wajar tanpa bentrok guru/kelas)
            // -----------------------------------------------------------------
            $tglMulaiTa = $tahunAjaran->tanggal_mulai->toDateString();
            $tglSelesaiTa = $tahunAjaran->tanggal_selesai->toDateString();

            $polaSpecs = [
                ['kode' => 'IND', 'hari' => 'senin', 'mulai' => '09:30:00', 'selesai' => '11:00:00'],
                ['kode' => 'ING', 'hari' => 'rabu',  'mulai' => '08:00:00', 'selesai' => '09:30:00'],
                ['kode' => 'MAT', 'hari' => 'jumat', 'mulai' => '07:30:00', 'selesai' => '09:00:00'],
                ['kode' => 'INF', 'hari' => 'sabtu', 'mulai' => '07:30:00', 'selesai' => '09:00:00'],
                ['kode' => 'FIS', 'hari' => 'sabtu', 'mulai' => '09:30:00', 'selesai' => '11:00:00'],
            ];

            $polaCreated = 0;
            foreach ($polaSpecs as $ps) {
                $pola = PolaJadwal::firstOrCreate(
                    [
                        'pengajaran_id' => $pengajaranMap[$ps['kode']]->id,
                        'hari'          => $ps['hari'],
                        'jam_mulai'     => $ps['mulai'],
                    ],
                    [
                        'jam_selesai'     => $ps['selesai'],
                        'tanggal_mulai'   => $tglMulaiTa,
                        'tanggal_selesai' => $tglSelesaiTa,
                    ]
                );
                if ($pola->wasRecentlyCreated) {
                    $polaCreated++;
                }
            }

            return [
                'siswa'       => "{$targetSiswa->name} ({$targetSiswa->nip_nis})",
                'kelas'       => $kelas->nama_lengkap,
                'ta'          => "{$tahunAjaran->nama} ({$tahunAjaran->semester})",
                'guru'        => $guruCreated,
                'mapel'       => $mapelCreated,
                'pengajaran'  => $pengajaranCreated,
                'pola_jadwal' => $polaCreated,
                'jadwal'      => $jadwalCreated,
                'absensi'     => $absensiCreated,
                'materi'      => $materiCreated,
                'video'       => $videoCreated,
                'tugas'       => $tugasCreated,
                'kuis'        => $kuisCreated,
                'nilai'       => $nilaiCreated,
                'notifikasi'  => $notifCreated,
            ];
        });

        if ($this->command) {
            $this->command->info("DemoSiswaSeeder selesai untuk {$summary['siswa']} di kelas {$summary['kelas']} (TA {$summary['ta']}).");
            $this->command->info(
                "Dibuat baru -> Guru: {$summary['guru']}, Mapel: {$summary['mapel']}, Pengajaran: {$summary['pengajaran']}, " .
                "Pola Jadwal: {$summary['pola_jadwal']}, Jadwal: {$summary['jadwal']}, Absensi: {$summary['absensi']}, " .
                "Materi: {$summary['materi']}, Video: {$summary['video']}, Tugas: {$summary['tugas']}, Kuis: {$summary['kuis']}, " .
                "Nilai: {$summary['nilai']}, Notifikasi: {$summary['notifikasi']}."
            );
        }
    }

    /**
     * Membuat konten PDF minimal yang valid untuk file materi demo.
     */
    private function buildSamplePdf(string $title): string
    {
        $safeTitle = preg_replace('/[^\x20-\x7E]/', '', $title) ?: 'Materi Demo';
        $safeTitle = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $safeTitle);
        $stream = "BT /F1 14 Tf 72 720 Td ({$safeTitle}) Tj ET\n";

        $obj1 = "1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n";
        $obj2 = "2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n";
        $obj3 = "3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R >>endobj\n";
        $obj4 = "4 0 obj<< /Length " . strlen($stream) . " >>stream\n{$stream}endstream\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $o1 = strlen($pdf);
        $pdf .= $obj1;
        $o2 = strlen($pdf);
        $pdf .= $obj2;
        $o3 = strlen($pdf);
        $pdf .= $obj3;
        $o4 = strlen($pdf);
        $pdf .= $obj4;
        $xrefPos = strlen($pdf);

        $pdf .= sprintf(
            "xref\n0 5\n0000000000 65535 f \n%010d 00000 n \n%010d 00000 n \n%010d 00000 n \n%010d 00000 n \n",
            $o1,
            $o2,
            $o3,
            $o4
        );
        $pdf .= "trailer<< /Size 5 /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
    }
}
