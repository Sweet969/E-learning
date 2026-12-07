<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\PolaJadwal;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\LaporanService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JadwalAbsensiTest extends TestCase
{
    protected User $admin;
    protected User $guru1;
    protected User $guru2;
    protected User $siswa1;
    protected TahunAjaran $ta;
    protected Pengajaran $pengajaran1;

    // Tracking array untuk pencatatan entitas yang dibuat selama test
    protected array $createdPolaIds = [];
    protected array $createdJadwalIds = [];
    protected array $createdAbsensiIds = [];
    protected array $createdUserIds = [];
    protected array $createdKelasIds = [];
    protected array $createdMapelIds = [];
    protected array $createdPengajaranIds = [];
    protected array $createdSiswaKelasIds = [];
    protected array $createdTahunAjaranIds = [];
    protected array $savedTahunAjaranStatuses = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin  = User::where('nip_nis', 'ADMIN001')->first();
        $this->guru1  = User::where('nip_nis', '197501012000031001')->first();
        $this->guru2  = User::where('nip_nis', '198205122005012003')->first();
        $this->siswa1 = User::where('nip_nis', '20240001')->first();
        $this->ta     = TahunAjaran::where('is_aktif', true)->first();

        // Pengajaran Guru 1 (Matematika di Kelas VII-A)
        $this->pengajaran1 = Pengajaran::where('guru_id', $this->guru1->id)->first();
    }

    protected function tearDown(): void
    {
        if (!empty($this->createdAbsensiIds)) {
            Absensi::whereIn('id', $this->createdAbsensiIds)->delete();
            $this->createdAbsensiIds = [];
        }
        if (!empty($this->createdSiswaKelasIds)) {
            SiswaKelas::whereIn('id', $this->createdSiswaKelasIds)->delete();
            $this->createdSiswaKelasIds = [];
        }
        if (!empty($this->createdPolaIds)) {
            $orphanJadwalIds = JadwalPertemuan::whereIn('pola_jadwal_id', $this->createdPolaIds)->pluck('id')->all();
            if (!empty($orphanJadwalIds)) {
                Absensi::whereIn('jadwal_pertemuan_id', $orphanJadwalIds)->delete();
                JadwalPertemuan::whereIn('id', $orphanJadwalIds)->delete();
            }
            PolaJadwal::whereIn('id', $this->createdPolaIds)->delete();
            $this->createdPolaIds = [];
        }
        if (!empty($this->createdJadwalIds)) {
            Absensi::whereIn('jadwal_pertemuan_id', $this->createdJadwalIds)->delete();
            JadwalPertemuan::whereIn('id', $this->createdJadwalIds)->delete();
            $this->createdJadwalIds = [];
        }
        if (!empty($this->createdPengajaranIds)) {
            Pengajaran::whereIn('id', $this->createdPengajaranIds)->delete();
            $this->createdPengajaranIds = [];
        }
        if (!empty($this->createdMapelIds)) {
            MataPelajaran::whereIn('id', $this->createdMapelIds)->delete();
            $this->createdMapelIds = [];
        }
        if (!empty($this->createdKelasIds)) {
            Kelas::withTrashed()->whereIn('id', $this->createdKelasIds)->forceDelete();
            $this->createdKelasIds = [];
        }
        if (!empty($this->createdUserIds)) {
            User::withTrashed()->whereIn('id', $this->createdUserIds)->forceDelete();
            $this->createdUserIds = [];
        }

        $this->restoreTahunAjaranStatuses();

        if (!empty($this->createdTahunAjaranIds)) {
            TahunAjaran::withTrashed()->whereIn('id', $this->createdTahunAjaranIds)->forceDelete();
            $this->createdTahunAjaranIds = [];
        }

        parent::tearDown();
    }

    // Helper tracking
    protected function trackPola(PolaJadwal $pola): PolaJadwal
    {
        $this->createdPolaIds[] = $pola->id;
        return $pola;
    }

    protected function trackJadwal(JadwalPertemuan $j): JadwalPertemuan
    {
        $this->createdJadwalIds[] = $j->id;
        return $j;
    }

    protected function trackAbsensi(Absensi $a): Absensi
    {
        $this->createdAbsensiIds[] = $a->id;
        return $a;
    }

    protected function trackUser(User $u): User
    {
        $this->createdUserIds[] = $u->id;
        return $u;
    }

    protected function trackKelas(Kelas $k): Kelas
    {
        $this->createdKelasIds[] = $k->id;
        return $k;
    }

    protected function getOrCreateKelasLain(int $excludeKelasId): Kelas
    {
        $kelas = Kelas::where('id', '!=', $excludeKelasId)->first();
        if (!$kelas) {
            $kelas = $this->trackKelas(Kelas::create([
                'tahun_ajaran_id' => $this->ta->id,
                'jenjang'         => 'SMP',
                'tingkat'         => 'VIII',
                'nama'            => 'B',
                'wali_kelas_id'   => null,
            ]));
        }
        return $kelas;
    }

    protected function trackMapel(MataPelajaran $m): MataPelajaran
    {
        $this->createdMapelIds[] = $m->id;
        return $m;
    }

    protected function getOrCreateMapelLain(int $excludeMapelId): MataPelajaran
    {
        $mapel = MataPelajaran::where('id', '!=', $excludeMapelId)->first();
        if (!$mapel) {
            $mapel = $this->trackMapel(MataPelajaran::create([
                'kode'      => 'MAPEL_TEST_2',
                'nama'      => 'Mapel Test 2',
                'deskripsi' => 'Deskripsi Mapel Test 2',
            ]));
        }
        return $mapel;
    }

    protected function trackPengajaran(Pengajaran $p): Pengajaran
    {
        $this->createdPengajaranIds[] = $p->id;
        return $p;
    }

    protected function trackSiswaKelas(SiswaKelas $sk): SiswaKelas
    {
        $this->createdSiswaKelasIds[] = $sk->id;
        return $sk;
    }

    protected function trackTahunAjaran(TahunAjaran $ta): TahunAjaran
    {
        $this->createdTahunAjaranIds[] = $ta->id;
        return $ta;
    }

    protected function withoutActiveTahunAjaran(callable $callback): void
    {
        $this->savedTahunAjaranStatuses = DB::table('tahun_ajaran')->select('id', 'is_aktif', 'updated_at')->get()->keyBy('id')->toArray();

        try {
            DB::table('tahun_ajaran')->update(['is_aktif' => 0]);
            $callback();
        } finally {
            $this->restoreTahunAjaranStatuses();
        }
    }

    protected function restoreTahunAjaranStatuses(): void
    {
        if (!empty($this->savedTahunAjaranStatuses)) {
            foreach ($this->savedTahunAjaranStatuses as $id => $row) {
                $isAktif = is_object($row) ? $row->is_aktif : $row['is_aktif'];
                $updatedAt = is_object($row) ? $row->updated_at : $row['updated_at'];
                DB::table('tahun_ajaran')->where('id', $id)->update([
                    'is_aktif' => $isAktif,
                    'updated_at' => $updatedAt,
                ]);
            }
            $this->savedTahunAjaranStatuses = [];
        }
    }

    // ==========================================
    // 1. JADWAL PERTEMUAN TESTS (ADMIN)
    // ==========================================

    public function test_admin_can_create_manual_jadwal(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(12)->format('Y-m-d');

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.store'), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 10,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
            'topik'         => 'Uji Coba Pertemuan',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('jadwal_pertemuan', [
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 10,
            'topik'             => 'Uji Coba Pertemuan',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        $created = JadwalPertemuan::where('pengajaran_id', $this->pengajaran1->id)
            ->where('pertemuan_ke', 10)
            ->first();
        if ($created) {
            $this->trackJadwal($created);
        }
    }

    public function test_admin_can_create_pola_and_generate_jadwal_mingguan(): void
    {
        $existingPolaIds = PolaJadwal::pluck('id')->all();
        $existingJadwalIds = JadwalPertemuan::pluck('id')->all();

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.pola.store'), [
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'senin',
            'jam_mulai'       => '07:30',
            'jam_selesai'     => '09:00',
            'tanggal_mulai'   => '2024-08-01',
            'tanggal_selesai' => '2024-08-31',
            'auto_generate'   => '1',
        ]);

        $response->assertRedirect(route('admin.jadwal.pola.index', ['tahun_ajaran_id' => $this->ta->id]));
        $this->assertDatabaseHas('pola_jadwal', [
            'pengajaran_id' => $this->pengajaran1->id,
            'hari'          => 'senin',
        ]);

        $newPolas = PolaJadwal::whereNotIn('id', $existingPolaIds)->get();
        foreach ($newPolas as $pola) {
            $this->trackPola($pola);
        }

        // Verifikasi jadwal pertemuan otomatis terbentuk
        $newGenerated = JadwalPertemuan::whereNotIn('id', $existingJadwalIds)->get();
        $this->assertGreaterThan(0, $newGenerated->count());
        foreach ($newGenerated as $g) {
            $this->trackJadwal($g);
        }
    }

    // ==========================================
    // 2. GURU ABSENSI TESTS (SECURITY & IDOR)
    // ==========================================

    public function test_guru_can_view_absensi_index_and_form(): void
    {
        // Jadwal pertemuan hari ini di masa depan (belum lewat jam_selesai)
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 99,
            'tanggal'       => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '12:00',
            'topik'         => 'Pertemuan Masa Depan',
        ]));

        // Guru 1 dapat melihat halaman absensi jadwal miliknya
        $response = $this->actingAs($this->guru1)->get(route('guru.absensi.isi', $jadwal));
        $response->assertStatus(200);
        $response->assertSee('Pertemuan Ke-99');
        $response->assertSee('Tandai Semua Hadir');

        // Guru 2 (yang bukan pengampu) dilarang mengakses form absensi ini (403)
        $responseOtherGuru = $this->actingAs($this->guru2)->get(route('guru.absensi.isi', $jadwal));
        $responseOtherGuru->assertStatus(403);
    }

    public function test_guru_can_save_absensi_siswa(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 55,
            'tanggal'       => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '12:00',
            'topik'         => 'Pertemuan Test Save Absensi',
        ]));

        $response = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'hadir',
                    'keterangan' => 'Tepat waktu',
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('absensi', [
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
            'keterangan'          => 'Tepat waktu',
        ]);
    }

    public function test_guru_cannot_fill_absensi_for_students_of_other_class(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 60,
            'tanggal'       => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '12:00',
            'topik'         => 'Test IDOR Siswa Kelas Lain',
        ]));

        // Buat kelas B dan siswa di kelas B
        $kelasB = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'KELAS_IDOR_' . substr(uniqid(), -5),
        ]));

        $siswaLain = $this->trackUser(User::create([
            'nip_nis'   => 'SISWA_LAIN_' . substr(uniqid(), -5),
            'name'      => 'Siswa Kelas Lain',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]));

        $this->trackSiswaKelas(SiswaKelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelasB->id,
            'siswa_id'        => $siswaLain->id,
        ]));

        // Guru 1 mencoba menyimpan absensi dengan ID siswa dari kelas lain
        $response = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $siswaLain->id => [
                    'status'     => 'hadir',
                    'keterangan' => 'Injeksi siswa kelas lain',
                ],
            ],
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('absensi', [
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $siswaLain->id,
        ]);
    }

    public function test_guru_cannot_fill_absensi_for_admin_or_guru_role(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 61,
            'tanggal'       => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '12:00',
            'topik'         => 'Test IDOR Non Siswa',
        ]));

        // Guru 1 mencoba mengirimkan ID admin sebagai peserta absensi
        $responseAdmin = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->admin->id => [
                    'status' => 'hadir',
                ],
            ],
        ]);
        $responseAdmin->assertStatus(403);
        $this->assertDatabaseMissing('absensi', [
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->admin->id,
        ]);

        // Guru 1 mencoba mengirimkan ID guru2 sebagai peserta absensi
        $responseGuru = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->guru2->id => [
                    'status' => 'hadir',
                ],
            ],
        ]);
        $responseGuru->assertStatus(403);
        $this->assertDatabaseMissing('absensi', [
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->guru2->id,
        ]);
    }

    public function test_guru_cannot_fill_absensi_on_other_guru_teaching(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 62,
            'tanggal'       => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '12:00',
            'topik'         => 'Test Akses Guru Lain',
        ]));

        // Guru 2 (bukan pengampu) mencoba simpan absensi di jadwal Guru 1
        $response = $this->actingAs($this->guru2)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status' => 'hadir',
                ],
            ],
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('absensi', [
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
        ]);
    }

    public function test_guru_can_fill_absensi_for_own_class_and_teaching(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 63,
            'tanggal'       => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '12:00',
            'topik'         => 'Test Simpan Sah',
        ]));

        $response = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'hadir',
                    'keterangan' => 'Tepat waktu',
                ],
            ],
        ]);

        $response->assertRedirect(route('guru.absensi.index', ['pengajaran_id' => $jadwal->pengajaran_id]));
        $this->assertDatabaseHas('absensi', [
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
            'keterangan'          => 'Tepat waktu',
        ]);
    }

    // ==========================================
    // 3. CHECK ABSENSI LOCK TEST
    // ==========================================

    public function test_absensi_lock_prevents_submitting_after_jam_selesai(): void
    {
        // Buat jadwal yang sudah lampau (kemarin)
        $jadwalLampau = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 88,
            'tanggal'       => Carbon::now()->subDays(2)->format('Y-m-d'),
            'jam_mulai'     => '07:30',
            'jam_selesai'   => '09:00',
            'topik'         => 'Jadwal Lampau Terkunci',
        ]));

        // Coba simpan absensi untuk jadwal yang sudah lampau
        $response = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwalLampau), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'hadir',
                    'keterangan' => 'Terlambat mengisi',
                ],
            ],
        ]);

        // Harus dicegat oleh middleware absensi.lock
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('absensi', [
            'jadwal_pertemuan_id' => $jadwalLampau->id,
            'siswa_id'            => $this->siswa1->id,
        ]);
    }

    // ==========================================
    // 4. SISWA ABSENSI & ISOLASI TAHUN AJARAN TESTS
    // ==========================================

    public function test_siswa_can_view_riwayat_absensi(): void
    {
        $response = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index'));
        $response->assertStatus(200);
        $response->assertSee('Riwayat Kehadiran Siswa');
        $response->assertSee('Tingkat Kehadiran');
    }

    public function test_siswa_only_sees_absensi_of_active_tahun_ajaran(): void
    {
        // 1. Buat tahun ajaran lama yang tidak aktif
        $taLama = $this->trackTahunAjaran(TahunAjaran::create([
            'nama'            => '2020/2021',
            'semester'        => 'ganjil',
            'tanggal_mulai'   => Carbon::now()->subYears(3)->toDateString(),
            'tanggal_selesai' => Carbon::now()->subYears(2)->toDateString(),
            'is_aktif'        => false,
        ]));

        $kelasLama = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $taLama->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'KELAS_OLD_' . substr(uniqid(), -5),
        ]));

        $mapelLama = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $taLama->id,
            'kode' => 'MP_L_' . substr(uniqid(), -5),
            'nama' => 'Mata Pelajaran Tahun Lama',
        ]));

        $pengajaranLama = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $taLama->id,
            'kelas_id'          => $kelasLama->id,
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $mapelLama->id,
        ]));

        $jadwalLama = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $pengajaranLama->id,
            'pertemuan_ke'  => 1,
            'tanggal'       => Carbon::now()->subYears(3)->toDateString(),
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
            'topik'         => 'Topik Jadwal Lampau Sekali',
        ]));

        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwalLama->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
            'keterangan'          => 'Catatan Absensi Lama',
        ]));

        // 2. Buat jadwal & absensi di TA aktif
        $jadwalAktif = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 64,
            'tanggal'       => Carbon::now()->toDateString(),
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
            'topik'         => 'Topik Jadwal Aktif Saat Ini',
        ]));

        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwalAktif->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
            'keterangan'          => 'Catatan Absensi Aktif',
        ]));

        $response = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index'));
        $response->assertStatus(200);
        $response->assertSee('Catatan Absensi Aktif');
        $response->assertDontSee('Mata Pelajaran Tahun Lama');
        $response->assertDontSee('Catatan Absensi Lama');
    }

    public function test_empty_state_when_no_active_tahun_ajaran_for_guru_and_siswa(): void
    {
        $this->withoutActiveTahunAjaran(function () {
            // Sisi Guru Absensi
            $resGuru = $this->actingAs($this->guru1)->get(route('guru.absensi.index'));
            $resGuru->assertStatus(200);
            $resGuru->assertSee('Tidak Ada Tahun Ajaran Aktif');
            $this->assertTrue($resGuru->viewData('pengajaranList')->isEmpty());

            // Sisi Siswa Absensi
            $resSiswa = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index'));
            $resSiswa->assertStatus(200);
            $resSiswa->assertSee('Tidak Ada Tahun Ajaran Aktif');
            $stats = $resSiswa->viewData('stats');
            $this->assertEquals(0, $stats['hadir']);
            $this->assertEquals(0, $stats['total']);

            // Sisi Siswa Dashboard
            $resDash = $this->actingAs($this->siswa1)->get(route('siswa.dashboard'));
            $resDash->assertStatus(200);
            $dashStats = $resDash->viewData('absensiStats');
            $this->assertEquals(0, $dashStats['hadir']);
            $this->assertEquals(0, $dashStats['izin']);
            $this->assertEquals(0, $dashStats['sakit']);
            $this->assertEquals(0, $dashStats['alpa']);
            $this->assertTrue($resDash->viewData('jadwalHariIni')->isEmpty());
        });
    }

    public function test_absensi_statistics_do_not_mix_academic_years(): void
    {
        // Buat TA lama
        $taLama = $this->trackTahunAjaran(TahunAjaran::create([
            'nama'            => '2018/2019',
            'semester'        => 'ganjil',
            'tanggal_mulai'   => Carbon::now()->subYears(5)->toDateString(),
            'tanggal_selesai' => Carbon::now()->subYears(4)->toDateString(),
            'is_aktif'        => false,
        ]));

        $kelasLama = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $taLama->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'KELAS_STAT_' . substr(uniqid(), -5),
        ]));

        $mapelLama = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $taLama->id,
            'kode' => 'MP_S_' . substr(uniqid(), -5),
            'nama' => 'Mapel Statistik Lama',
        ]));

        $pengajaranLama = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $taLama->id,
            'kelas_id'          => $kelasLama->id,
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $mapelLama->id,
        ]));

        $jadwalLama = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $pengajaranLama->id,
            'pertemuan_ke'  => 1,
            'tanggal'       => Carbon::now()->subYears(5)->toDateString(),
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
        ]));

        // Buat 1 Alpa pada tahun ajaran lama
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwalLama->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'alpa',
        ]));

        // Buat 1 Hadir pada tahun ajaran aktif
        $jadwalAktif = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 65,
            'tanggal'       => Carbon::now()->toDateString(),
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
        ]));

        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwalAktif->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
        ]));

        $response = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index'));
        $response->assertStatus(200);

        $stats = $response->viewData('stats');
        // Alpa dari tahun ajaran lama TIDAK boleh terhitung pada semester aktif
        $this->assertEquals(0, $stats['alpa']);
        $this->assertEquals(1, $stats['hadir']);
        $this->assertEquals(1, $stats['total']);
        $this->assertEquals(100.0, $stats['persenKehadiran']);
    }

    // ==========================================
    // 5. PROTEKSI PENGHAPUSAN JADWAL PERTEMUAN (ADMIN)
    // ==========================================

    public function test_admin_cannot_delete_jadwal_that_has_attendance_records(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 66,
            'tanggal'       => Carbon::now()->addDays(2)->format('Y-m-d'),
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
            'topik'         => 'Pertemuan dengan Absensi',
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
        ]));

        // Admin mencoba menghapus pertemuan yang sudah memiliki data absensi
        $response = $this->actingAs($this->admin)->delete(route('admin.jadwal.destroy', $jadwal));

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Jadwal pertemuan tidak dapat dihapus karena sudah memiliki data absensi siswa.');

        // Record tetap ada di database
        $this->assertDatabaseHas('jadwal_pertemuan', ['id' => $jadwal->id]);
        $this->assertDatabaseHas('absensi', ['id' => $absensi->id]);
    }

    public function test_admin_can_delete_jadwal_without_attendance(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 67,
            'tanggal'       => Carbon::now()->addDays(3)->format('Y-m-d'),
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '11:30',
            'topik'         => 'Pertemuan Kosong Siap Dihapus',
        ]));

        $response = $this->actingAs($this->admin)->delete(route('admin.jadwal.destroy', $jadwal));

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Jadwal pertemuan berhasil dihapus.');
        $this->assertDatabaseMissing('jadwal_pertemuan', ['id' => $jadwal->id]);
    }

    public function test_guru_simpan_and_admin_destroy_use_consistent_row_locking(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 70,
            'tanggal'       => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '12:00',
            'topik'         => 'Test Lock Consistency',
        ]));

        // 1. Verifikasi bahwa Guru simpan absensi mengeksekusi row lock dengan urutan Pengajaran -> JadwalPertemuan
        $guruQueries = [];
        DB::listen(function ($query) use (&$guruQueries) {
            $guruQueries[] = $query->sql;
        });

        $resGuru = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'hadir',
                    'keterangan' => 'Tepat waktu',
                ],
            ],
        ]);
        $resGuru->assertRedirect();

        $guruPengajaranLockIndex = collect($guruQueries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'pengajaran') && str_contains($lower, 'for update');
        });
        $guruJadwalLockIndex = collect($guruQueries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'jadwal_pertemuan') && str_contains($lower, 'for update');
        });

        $this->assertNotFalse($guruPengajaranLockIndex, 'Guru AbsensiController@simpan harus mengunci record pengajaran dengan FOR UPDATE.');
        $this->assertNotFalse($guruJadwalLockIndex, 'Guru AbsensiController@simpan harus mengunci record jadwal_pertemuan dengan FOR UPDATE.');
        $this->assertLessThan($guruJadwalLockIndex, $guruPengajaranLockIndex, 'Urutan penguncian harus Pengajaran terlebih dahulu, baru kemudian JadwalPertemuan.');

        // 2. Verifikasi bahwa Admin destroy jadwal juga mengeksekusi row lock sesuai hirarki Pengajaran -> JadwalPertemuan
        $adminQueries = [];
        DB::listen(function ($query) use (&$adminQueries) {
            $adminQueries[] = $query->sql;
        });

        $resAdmin = $this->actingAs($this->admin)->delete(route('admin.jadwal.destroy', $jadwal));
        $resAdmin->assertRedirect();
        $resAdmin->assertSessionHas('error', 'Jadwal pertemuan tidak dapat dihapus karena sudah memiliki data absensi siswa.');

        $adminPengajaranLockIndex = collect($adminQueries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'pengajaran') && str_contains($lower, 'for update');
        });
        $adminJadwalLockIndex = collect($adminQueries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'jadwal_pertemuan') && str_contains($lower, 'for update');
        });

        $this->assertNotFalse($adminPengajaranLockIndex, 'Admin JadwalPertemuanController@destroy harus mengunci record pengajaran dengan FOR UPDATE.');
        $this->assertNotFalse($adminJadwalLockIndex, 'Admin JadwalPertemuanController@destroy harus mengunci record jadwal_pertemuan dengan FOR UPDATE.');
        $this->assertLessThan($adminJadwalLockIndex, $adminPengajaranLockIndex, 'Urutan penguncian pada destroy harus Pengajaran terlebih dahulu, baru kemudian JadwalPertemuan.');
    }

    // ==========================================
    // 6. LAPORAN ABSENSI (ADMIN) TESTS
    // ==========================================

    public function test_admin_can_view_laporan_absensi(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.absensi', [
            'tahun_ajaran_id' => $this->ta->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Laporan Rekapitulasi Presensi');
        $response->assertSee('Unduh PDF');
        $response->assertSee('Unduh Excel');
    }

    public function test_admin_can_export_laporan_absensi_pdf(): void
    {
        $this->withoutExceptionHandling();
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.absensi.pdf', [
            'tahun_ajaran_id' => $this->ta->id,
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_export_laporan_absensi_excel(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.absensi.excel', [
            'tahun_ajaran_id' => $this->ta->id,
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-disposition');
    }

    // ==========================================
    // 7. STEP 3.2: GENERATE DAN KONFIRMASI PERTEMUAN TESTS
    // ==========================================

    // --- 7.1 Migrasi dan Data Lama ---

    public function test_default_status_konfirmasi_is_dikonfirmasi(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(14)->format('Y-m-d');
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 101,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '13:00',
            'jam_selesai'   => '14:30',
            'topik'         => 'Test Default Status',
        ]));

        $reloaded = $jadwal->fresh();
        $this->assertEquals(JadwalPertemuan::STATUS_DIKONFIRMASI, $reloaded->status_konfirmasi);
        $this->assertTrue($reloaded->isDikonfirmasi());
    }

    public function test_admin_manual_create_sets_status_dikonfirmasi(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(15)->format('Y-m-d');
        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.store'), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 102,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '13:00',
            'jam_selesai'   => '14:30',
            'topik'         => 'Manual Dikonfirmasi',
        ]);

        $response->assertRedirect();
        $jadwal = JadwalPertemuan::where('pengajaran_id', $this->pengajaran1->id)
            ->where('pertemuan_ke', 102)
            ->first();
        $this->assertNotNull($jadwal);
        $this->trackJadwal($jadwal);
        $this->assertEquals(JadwalPertemuan::STATUS_DIKONFIRMASI, $jadwal->status_konfirmasi);
    }

    public function test_generator_creates_meetings_with_status_draft(): void
    {
        $pola = $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'kamis',
            'jam_mulai'       => '07:30',
            'jam_selesai'     => '09:00',
            'tanggal_mulai'   => Carbon::parse($this->ta->tanggal_mulai)->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse($this->ta->tanggal_mulai)->addWeeks(3)->format('Y-m-d'),
        ]));

        $service = app(\App\Services\JadwalService::class);
        $count = $service->generateFromPola($pola);
        $this->assertGreaterThan(0, $count);

        $generated = JadwalPertemuan::where('pola_jadwal_id', $pola->id)->get();
        foreach ($generated as $j) {
            $this->trackJadwal($j);
            $this->assertEquals(JadwalPertemuan::STATUS_DRAFT, $j->status_konfirmasi);
            $this->assertTrue($j->isDraft());
        }
    }

    // --- 7.2 Generator Pertemuan ---

    public function test_generator_is_idempotent(): void
    {
        $pola = $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'jumat',
            'jam_mulai'       => '08:00',
            'jam_selesai'     => '09:30',
            'tanggal_mulai'   => Carbon::parse($this->ta->tanggal_mulai)->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse($this->ta->tanggal_mulai)->addWeeks(3)->format('Y-m-d'),
        ]));

        $service = app(\App\Services\JadwalService::class);
        $countFirst = $service->generateFromPola($pola);
        $generatedFirst = JadwalPertemuan::where('pola_jadwal_id', $pola->id)->get();
        foreach ($generatedFirst as $j) {
            $this->trackJadwal($j);
        }

        $countSecond = $service->generateFromPola($pola);
        $generatedSecond = JadwalPertemuan::where('pola_jadwal_id', $pola->id)->get();

        $this->assertEquals($countFirst, $generatedSecond->count());
        $this->assertEquals(0, $countSecond);
    }

    public function test_generator_preserves_confirmed_meetings_status_and_dates(): void
    {
        $pola = $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'selasa',
            'jam_mulai'       => '10:00',
            'jam_selesai'     => '11:30',
            'tanggal_mulai'   => Carbon::parse($this->ta->tanggal_mulai)->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse($this->ta->tanggal_mulai)->addWeeks(3)->format('Y-m-d'),
        ]));

        $service = app(\App\Services\JadwalService::class);
        $service->generateFromPola($pola);
        $generated = JadwalPertemuan::where('pola_jadwal_id', $pola->id)->get();
        foreach ($generated as $j) {
            $this->trackJadwal($j);
        }

        $firstMeeting = $generated->first();
        $firstMeeting->update(['status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI]);
        $originalTanggal = $firstMeeting->tanggal->format('Y-m-d');

        // Generate ulang
        $service->generateFromPola($pola);

        $reloaded = $firstMeeting->fresh();
        $this->assertEquals(JadwalPertemuan::STATUS_DIKONFIRMASI, $reloaded->status_konfirmasi);
        $this->assertEquals($originalTanggal, $reloaded->tanggal->format('Y-m-d'));
    }

    public function test_generator_preserves_meetings_with_attendance(): void
    {
        $pola = $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'rabu',
            'jam_mulai'       => '10:00',
            'jam_selesai'     => '11:30',
            'tanggal_mulai'   => Carbon::parse($this->ta->tanggal_mulai)->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse($this->ta->tanggal_mulai)->addWeeks(3)->format('Y-m-d'),
        ]));

        $service = app(\App\Services\JadwalService::class);
        $service->generateFromPola($pola);
        $generated = JadwalPertemuan::where('pola_jadwal_id', $pola->id)->get();
        foreach ($generated as $j) {
            $this->trackJadwal($j);
        }

        $firstMeeting = $generated->first();
        $firstMeeting->update(['status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI]);

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $firstMeeting->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_HADIR,
            'waktu_absen'         => now(),
        ]));

        // Generate ulang
        $service->generateFromPola($pola);

        $this->assertDatabaseHas('jadwal_pertemuan', ['id' => $firstMeeting->id]);
        $this->assertDatabaseHas('absensi', ['id' => $absensi->id, 'jadwal_pertemuan_id' => $firstMeeting->id]);
    }

    public function test_generator_adjusts_unconfirmed_drafts_if_pola_changes(): void
    {
        $pola = $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'sabtu',
            'jam_mulai'       => '08:00',
            'jam_selesai'     => '09:30',
            'tanggal_mulai'   => Carbon::parse($this->ta->tanggal_mulai)->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse($this->ta->tanggal_mulai)->addWeeks(2)->format('Y-m-d'),
        ]));

        $service = app(\App\Services\JadwalService::class);
        $service->generateFromPola($pola);
        $generated = JadwalPertemuan::where('pola_jadwal_id', $pola->id)->get();
        foreach ($generated as $j) {
            $this->trackJadwal($j);
        }

        // Ubah jam pada pola
        $pola->update([
            'jam_mulai'   => '08:30',
            'jam_selesai' => '10:00',
        ]);

        // Generate ulang untuk sinkronisasi draft
        $service->generateFromPola($pola);

        $reloadedDraft = JadwalPertemuan::where('pola_jadwal_id', $pola->id)->first();
        $this->assertEquals('08:30', substr($reloadedDraft->jam_mulai, 0, 5));
        $this->assertEquals('10:00', substr($reloadedDraft->jam_selesai, 0, 5));
    }

    public function test_generator_only_creates_dates_within_academic_year(): void
    {
        $taStartStr = Carbon::parse($this->ta->tanggal_mulai)->format('Y-m-d');
        $taEndStr   = Carbon::parse($this->ta->tanggal_selesai)->format('Y-m-d');

        $pola = $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'senin',
            'jam_mulai'       => '13:00',
            'jam_selesai'     => '14:30',
            'tanggal_mulai'   => Carbon::parse($this->ta->tanggal_mulai)->subWeeks(2)->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse($this->ta->tanggal_selesai)->addWeeks(2)->format('Y-m-d'),
        ]));

        $service = app(\App\Services\JadwalService::class);
        $service->generateFromPola($pola);
        $generated = JadwalPertemuan::where('pola_jadwal_id', $pola->id)->get();
        $this->assertNotEmpty($generated);
        foreach ($generated as $j) {
            $this->trackJadwal($j);
            $this->assertGreaterThanOrEqual($taStartStr, $j->tanggal->format('Y-m-d'));
            $this->assertLessThanOrEqual($taEndStr, $j->tanggal->format('Y-m-d'));
        }
    }

    public function test_generator_stores_pola_jadwal_id(): void
    {
        $pola = $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'kamis',
            'jam_mulai'       => '13:00',
            'jam_selesai'     => '14:30',
            'tanggal_mulai'   => Carbon::parse($this->ta->tanggal_mulai)->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse($this->ta->tanggal_mulai)->addWeeks(2)->format('Y-m-d'),
        ]));

        $service = app(\App\Services\JadwalService::class);
        $service->generateFromPola($pola);
        $generated = JadwalPertemuan::where('pola_jadwal_id', $pola->id)->get();
        $this->assertNotEmpty($generated);
        foreach ($generated as $j) {
            $this->trackJadwal($j);
            $this->assertEquals($pola->id, $j->pola_jadwal_id);
        }
    }

    public function test_two_patterns_same_pengajaran_generate_meetings_same_date_different_hours(): void
    {
        // Pola 1: Senin pagi (07:30 - 09:00)
        $pola1 = $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'senin',
            'jam_mulai'       => '07:30',
            'jam_selesai'     => '09:00',
            'tanggal_mulai'   => Carbon::parse($this->ta->tanggal_mulai)->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse($this->ta->tanggal_mulai)->addWeeks(2)->format('Y-m-d'),
        ]));

        // Pola 2: Senin siang (10:00 - 11:30) pada pengajaran yang sama
        $pola2 = $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'senin',
            'jam_mulai'       => '10:00',
            'jam_selesai'     => '11:30',
            'tanggal_mulai'   => Carbon::parse($this->ta->tanggal_mulai)->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse($this->ta->tanggal_mulai)->addWeeks(2)->format('Y-m-d'),
        ]));

        $service = app(\App\Services\JadwalService::class);
        $count1 = $service->generateFromPola($pola1);
        $count2 = $service->generateFromPola($pola2);

        $this->assertGreaterThan(0, $count1);
        $this->assertGreaterThan(0, $count2);

        $jadwalsPola1 = JadwalPertemuan::where('pola_jadwal_id', $pola1->id)->get();
        $jadwalsPola2 = JadwalPertemuan::where('pola_jadwal_id', $pola2->id)->get();

        foreach ($jadwalsPola1 as $j) {
            $this->trackJadwal($j);
        }
        foreach ($jadwalsPola2 as $j) {
            $this->trackJadwal($j);
        }

        // Pastikan tanggal pertemuannya sama tetapi jamnya berbeda
        $tglPola1 = $jadwalsPola1->pluck('tanggal')->map(fn($d) => $d->format('Y-m-d'))->sort()->values();
        $tglPola2 = $jadwalsPola2->pluck('tanggal')->map(fn($d) => $d->format('Y-m-d'))->sort()->values();
        $this->assertEquals($tglPola1, $tglPola2);

        // Pastikan pertemuan_ke unik seluruhnya tanpa tabrakan
        $allNumbers = $jadwalsPola1->pluck('pertemuan_ke')->concat($jadwalsPola2->pluck('pertemuan_ke'));
        $this->assertEquals($allNumbers->count(), $allNumbers->unique()->count());
    }

    public function test_draft_of_other_pola_not_modified_when_pola_changes(): void
    {
        // Pola 1: Rabu pagi (07:30 - 09:00)
        $pola1 = $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'rabu',
            'jam_mulai'       => '07:30',
            'jam_selesai'     => '09:00',
            'tanggal_mulai'   => Carbon::parse($this->ta->tanggal_mulai)->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse($this->ta->tanggal_mulai)->addWeeks(1)->format('Y-m-d'),
        ]));

        // Pola 2: Rabu siang (10:00 - 11:30)
        $pola2 = $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'rabu',
            'jam_mulai'       => '10:00',
            'jam_selesai'     => '11:30',
            'tanggal_mulai'   => Carbon::parse($this->ta->tanggal_mulai)->format('Y-m-d'),
            'tanggal_selesai' => Carbon::parse($this->ta->tanggal_mulai)->addWeeks(1)->format('Y-m-d'),
        ]));

        $service = app(\App\Services\JadwalService::class);
        $service->generateFromPola($pola1);
        $service->generateFromPola($pola2);

        $jadwalsPola1 = JadwalPertemuan::where('pola_jadwal_id', $pola1->id)->get();
        $jadwalsPola2 = JadwalPertemuan::where('pola_jadwal_id', $pola2->id)->get();
        foreach ($jadwalsPola1 as $j) { $this->trackJadwal($j); }
        foreach ($jadwalsPola2 as $j) { $this->trackJadwal($j); }

        $originalPola2Jam = $jadwalsPola2->first()->jam_mulai;

        // Ubah jam Pola 1 menjadi 08:00 - 09:30 lalu re-generate Pola 1
        $pola1->update([
            'jam_mulai'   => '08:00',
            'jam_selesai' => '09:30',
        ]);
        $service->generateFromPola($pola1);

        // Draft Pola 1 ter-update
        $this->assertEquals('08:00', substr($jadwalsPola1->first()->fresh()->jam_mulai, 0, 5));

        // Draft Pola 2 TIDAK IKUT BERUBAH
        $this->assertEquals($originalPola2Jam, $jadwalsPola2->first()->fresh()->jam_mulai);
    }

    public function test_manual_meeting_not_modified_by_pola_generator(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(14)->format('Y-m-d');
        // Buat jadwal manual
        $manual = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 150,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '13:00',
            'jam_selesai'       => '14:30',
            'topik'             => 'Topik Manual Spesial',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            'pola_jadwal_id'    => null,
        ]));

        $dayNames = [1 => 'senin', 2 => 'selasa', 3 => 'rabu', 4 => 'kamis', 5 => 'jumat', 6 => 'sabtu'];
        $hari = $dayNames[Carbon::parse($validTanggal)->dayOfWeek] ?? 'senin';

        $pola = $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => $hari,
            'jam_mulai'       => '08:00',
            'jam_selesai'     => '09:30',
            'tanggal_mulai'   => $validTanggal,
            'tanggal_selesai' => $validTanggal,
        ]));

        $service = app(\App\Services\JadwalService::class);
        $service->generateFromPola($pola);

        $generated = JadwalPertemuan::where('pola_jadwal_id', $pola->id)->get();
        foreach ($generated as $j) { $this->trackJadwal($j); }

        // Pastikan jadwal manual tidak berubah apa pun
        $reloadedManual = $manual->fresh();
        $this->assertEquals('Topik Manual Spesial', $reloadedManual->topik);
        $this->assertEquals('13:00', substr($reloadedManual->jam_mulai, 0, 5));
        $this->assertNull($reloadedManual->pola_jadwal_id);
    }

    // --- 7.3 Konfirmasi oleh Admin ---

    public function test_admin_can_confirm_single_meeting(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(16)->format('Y-m-d');
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 103,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '14:00',
            'jam_selesai'       => '15:30',
            'topik'             => 'Draft Konfirmasi',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.konfirmasi', $jadwal));
        $response->assertRedirect();
        $this->assertEquals(JadwalPertemuan::STATUS_DIKONFIRMASI, $jadwal->fresh()->status_konfirmasi);
    }

    public function test_admin_can_bulk_confirm_meetings(): void
    {
        $validTanggal1 = Carbon::parse($this->ta->tanggal_mulai)->addDays(17)->format('Y-m-d');
        $validTanggal2 = Carbon::parse($this->ta->tanggal_mulai)->addDays(18)->format('Y-m-d');

        $j1 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 104,
            'tanggal'           => $validTanggal1,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));
        $j2 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 105,
            'tanggal'           => $validTanggal2,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.bulk-konfirmasi'), [
            'jadwal_ids' => [$j1->id, $j2->id],
        ]);
        $response->assertRedirect();

        $this->assertEquals(JadwalPertemuan::STATUS_DIKONFIRMASI, $j1->fresh()->status_konfirmasi);
        $this->assertEquals(JadwalPertemuan::STATUS_DIKONFIRMASI, $j2->fresh()->status_konfirmasi);
    }

    public function test_non_admin_cannot_confirm_meetings(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(19)->format('Y-m-d');
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 106,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));

        $resGuru = $this->actingAs($this->guru1)->post(route('admin.jadwal.konfirmasi', $jadwal));
        $resGuru->assertStatus(403);

        $resSiswa = $this->actingAs($this->siswa1)->post(route('admin.jadwal.konfirmasi', $jadwal));
        $resSiswa->assertStatus(403);

        $this->assertEquals(JadwalPertemuan::STATUS_DRAFT, $jadwal->fresh()->status_konfirmasi);
    }

    public function test_confirmation_rejected_on_schedule_conflict(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(20)->format('Y-m-d');
        $j1 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 107,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $j2 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 108,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '09:00',
            'jam_selesai'       => '10:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.konfirmasi', $j2));
        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertEquals(JadwalPertemuan::STATUS_DRAFT, $j2->fresh()->status_konfirmasi);
    }

    public function test_bulk_confirmation_is_atomic_on_conflict(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(21)->format('Y-m-d');
        $existing = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 109,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $validTanggalLain = Carbon::parse($this->ta->tanggal_mulai)->addDays(22)->format('Y-m-d');
        $jA = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 110,
            'tanggal'           => $validTanggalLain,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));
        $jB = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 111,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:30',
            'jam_selesai'       => '10:00',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.bulk-konfirmasi'), [
            'jadwal_ids' => [$jA->id, $jB->id],
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertEquals(JadwalPertemuan::STATUS_DRAFT, $jA->fresh()->status_konfirmasi);
        $this->assertEquals(JadwalPertemuan::STATUS_DRAFT, $jB->fresh()->status_konfirmasi);
    }

    // --- 7.4 Hak Akses Guru terhadap Pertemuan ---

    public function test_guru_can_access_and_save_absensi_on_confirmed_meeting(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 112,
            'tanggal'           => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '18:00',
            'topik'             => 'Pertemuan Dikonfirmasi',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $resGet = $this->actingAs($this->guru1)->get(route('guru.absensi.isi', $jadwal));
        $resGet->assertStatus(200);

        $resPost = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status' => 'hadir',
                ],
            ],
        ]);
        $resPost->assertRedirect();
        $this->assertDatabaseHas('absensi', [
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
        ]);

        $createdAbsensi = Absensi::where('jadwal_pertemuan_id', $jadwal->id)->first();
        if ($createdAbsensi) {
            $this->trackAbsensi($createdAbsensi);
        }
    }

    public function test_guru_cannot_access_absensi_form_on_draft_meeting(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 113,
            'tanggal'           => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '18:00',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));

        $response = $this->actingAs($this->guru1)->get(route('guru.absensi.isi', $jadwal));
        $response->assertStatus(403);
    }

    public function test_guru_cannot_save_absensi_on_draft_meeting(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 114,
            'tanggal'           => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '18:00',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));

        $response = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status' => 'hadir',
                ],
            ],
        ]);
        $response->assertStatus(403);
        $this->assertDatabaseMissing('absensi', [
            'jadwal_pertemuan_id' => $jadwal->id,
        ]);
    }

    public function test_guru_cannot_access_absensi_form_on_cancelled_meeting(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 115,
            'tanggal'           => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '18:00',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIBATALKAN,
        ]));

        $response = $this->actingAs($this->guru1)->get(route('guru.absensi.isi', $jadwal));
        $response->assertStatus(403);
    }

    public function test_other_guru_cannot_access_absensi_even_if_confirmed(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 116,
            'tanggal'           => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '18:00',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $resGet = $this->actingAs($this->guru2)->get(route('guru.absensi.isi', $jadwal));
        $resGet->assertStatus(403);

        $resPost = $this->actingAs($this->guru2)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status' => 'hadir',
                ],
            ],
        ]);
        $resPost->assertStatus(403);
    }

    // --- 7.5 Perubahan dan Pembatalan ---

    public function test_admin_can_update_date_time_when_no_attendance(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(23)->format('Y-m-d');
        $newTanggal   = Carbon::parse($this->ta->tanggal_mulai)->addDays(24)->format('Y-m-d');

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 117,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'topik'             => 'Topik Asli',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $response = $this->actingAs($this->admin)->put(route('admin.jadwal.update', $jadwal), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 117,
            'tanggal'       => $newTanggal,
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '11:30',
            'topik'         => 'Topik Update',
        ]);
        $response->assertRedirect();

        $reloaded = $jadwal->fresh();
        $this->assertEquals($newTanggal, $reloaded->tanggal->format('Y-m-d'));
        $this->assertEquals('10:00', substr($reloaded->jam_mulai, 0, 5));
        $this->assertEquals('Topik Update', $reloaded->topik);
    }

    public function test_admin_cannot_update_date_time_when_attendance_exists(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(25)->format('Y-m-d');
        $newTanggal   = Carbon::parse($this->ta->tanggal_mulai)->addDays(26)->format('Y-m-d');

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 118,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'topik'             => 'Topik Sebelum Hadir',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_HADIR,
            'waktu_absen'         => now(),
        ]));

        $response = $this->actingAs($this->admin)->put(route('admin.jadwal.update', $jadwal), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 118,
            'tanggal'       => $newTanggal,
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '11:30',
            'topik'         => 'Coba Ubah Tanggal',
        ]);
        $response->assertRedirect();
        $response->assertSessionHas('error', 'Identitas pertemuan (pengajaran, pertemuan ke, tanggal, dan jam) tidak dapat diubah karena sudah memiliki data absensi siswa.');

        $reloaded = $jadwal->fresh();
        $this->assertEquals($validTanggal, $reloaded->tanggal->format('Y-m-d'));
        $this->assertEquals('08:00', substr($reloaded->jam_mulai, 0, 5));
    }

    public function test_admin_cannot_update_pengajaran_id_when_attendance_exists(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(25)->format('Y-m-d');

        $pengajaranLain = Pengajaran::where('id', '!=', $this->pengajaran1->id)
            ->where('tahun_ajaran_id', $this->ta->id)
            ->first();

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 130,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'topik'             => 'Topik Asli',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_HADIR,
            'waktu_absen'         => now(),
        ]));

        $response = $this->actingAs($this->admin)->put(route('admin.jadwal.update', $jadwal), [
            'pengajaran_id' => $pengajaranLain->id,
            'pertemuan_ke'  => 130,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
            'topik'         => 'Coba Ubah Pengajaran',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Identitas pertemuan (pengajaran, pertemuan ke, tanggal, dan jam) tidak dapat diubah karena sudah memiliki data absensi siswa.');

        $reloaded = $jadwal->fresh();
        $this->assertEquals($this->pengajaran1->id, $reloaded->pengajaran_id);
    }

    public function test_admin_cannot_update_pertemuan_ke_when_attendance_exists(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(25)->format('Y-m-d');

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 131,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'topik'             => 'Topik Asli',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_HADIR,
            'waktu_absen'         => now(),
        ]));

        $response = $this->actingAs($this->admin)->put(route('admin.jadwal.update', $jadwal), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 132,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
            'topik'         => 'Coba Ubah Nomor Pertemuan',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Identitas pertemuan (pengajaran, pertemuan ke, tanggal, dan jam) tidak dapat diubah karena sudah memiliki data absensi siswa.');

        $reloaded = $jadwal->fresh();
        $this->assertEquals(131, $reloaded->pertemuan_ke);
    }

    public function test_admin_can_update_only_topik_when_attendance_exists(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(25)->format('Y-m-d');

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 133,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'topik'             => 'Topik Sebelum Diubah',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_HADIR,
            'waktu_absen'         => now(),
        ]));

        $response = $this->actingAs($this->admin)->put(route('admin.jadwal.update', $jadwal), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 133,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
            'topik'         => 'Topik Diskusi Baru Berhasil Disimpan',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Jadwal pertemuan berhasil diperbarui.');

        $reloaded = $jadwal->fresh();
        $this->assertEquals('Topik Diskusi Baru Berhasil Disimpan', $reloaded->topik);
        $this->assertEquals($validTanggal, $reloaded->tanggal->format('Y-m-d'));
        $this->assertEquals(133, $reloaded->pertemuan_ke);
        $this->assertDatabaseHas('absensi', ['id' => $absensi->id]);
    }

    public function test_locking_order_pengajaran_before_jadwal_pertemuan_in_update(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(25)->format('Y-m-d');

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 134,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'topik'             => 'Test Locking Order Update',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        $response = $this->actingAs($this->admin)->put(route('admin.jadwal.update', $jadwal), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 134,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
            'topik'         => 'Topik Baru Updated',
        ]);
        $response->assertRedirect();

        $pengajaranLockIndex = collect($queries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'pengajaran') && str_contains($lower, 'for update');
        });
        $jadwalLockIndex = collect($queries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'jadwal_pertemuan') && str_contains($lower, 'for update');
        });

        $this->assertNotFalse($pengajaranLockIndex, 'Admin update harus mengunci record pengajaran dengan FOR UPDATE.');
        $this->assertNotFalse($jadwalLockIndex, 'Admin update harus mengunci record jadwal_pertemuan dengan FOR UPDATE.');
        $this->assertLessThan($jadwalLockIndex, $pengajaranLockIndex, 'Urutan penguncian pada update harus Pengajaran terlebih dahulu, baru kemudian JadwalPertemuan.');
    }

    public function test_admin_can_cancel_meeting_without_attendance(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(27)->format('Y-m-d');
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 119,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.batalkan', $jadwal));
        $response->assertRedirect();

        $this->assertEquals(JadwalPertemuan::STATUS_DIBATALKAN, $jadwal->fresh()->status_konfirmasi);
        $this->assertTrue($jadwal->fresh()->isDibatalkan());
    }

    public function test_cancelled_meeting_does_not_appear_in_guru_and_siswa_jadwal(): void
    {
        $validTanggal = today()->addDays(5)->format('Y-m-d');
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 120,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'topik'             => 'Pertemuan Batal Khusus',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIBATALKAN,
        ]));

        $resGuru = $this->actingAs($this->guru1)->get(route('guru.jadwal.index'));
        $resGuru->assertStatus(200);
        $resGuru->assertDontSee('Pertemuan Batal Khusus');

        $resSiswa = $this->actingAs($this->siswa1)->get(route('siswa.jadwal.index'));
        $resSiswa->assertStatus(200);
        $resSiswa->assertDontSee('Pertemuan Batal Khusus');
    }

    public function test_admin_cannot_cancel_meeting_with_attendance(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(29)->format('Y-m-d');
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 121,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_HADIR,
            'waktu_absen'         => now(),
        ]));

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.batalkan', $jadwal));
        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertEquals(JadwalPertemuan::STATUS_DIKONFIRMASI, $jadwal->fresh()->status_konfirmasi);
    }

    // --- 7.6 Bentrok Jadwal ---

    public function test_conflict_same_pengajaran_overlapping_time_rejected(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(30)->format('Y-m-d');
        $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 122,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.store'), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 123,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '08:30',
            'jam_selesai'   => '10:00',
            'topik'         => 'Bentrok Pengajaran Sama',
        ]);
        $response->assertRedirect();
        $response->assertSessionHasErrors(['jam_mulai']);
    }

    public function test_conflict_same_guru_different_kelas_overlapping_time_rejected(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(31)->format('Y-m-d');
        $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 124,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $kelasLain = $this->getOrCreateKelasLain($this->pengajaran1->kelas_id);
        $pengajaranLain = Pengajaran::create([
            'guru_id'           => $this->guru1->id,
            'kelas_id'          => $kelasLain->id,
            'mata_pelajaran_id' => $this->pengajaran1->mata_pelajaran_id,
            'tahun_ajaran_id'   => $this->ta->id,
        ]);
        $this->createdPengajaranIds[] = $pengajaranLain->id;

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.store'), [
            'pengajaran_id' => $pengajaranLain->id,
            'pertemuan_ke'  => 1,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '08:30',
            'jam_selesai'   => '10:00',
            'topik'         => 'Bentrok Guru Kelas Beda',
        ]);
        $response->assertRedirect();
        $response->assertSessionHasErrors(['jam_mulai']);
    }

    public function test_conflict_same_kelas_different_mapel_overlapping_time_rejected(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(32)->format('Y-m-d');
        $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 125,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $pengajaranKelasSama = Pengajaran::where('kelas_id', $this->pengajaran1->kelas_id)
            ->where('id', '!=', $this->pengajaran1->id)
            ->where('tahun_ajaran_id', $this->ta->id)
            ->first();

        if (!$pengajaranKelasSama) {
            $newMapel = MataPelajaran::create([
                'tahun_ajaran_id' => $this->ta->id,
                'kode'            => 'MPL-T-' . rand(100, 999),
                'nama'            => 'Mapel Pengujian Unik',
            ]);
            $this->createdMapelIds[] = $newMapel->id;

            $pengajaranKelasSama = Pengajaran::create([
                'guru_id'           => $this->guru2->id,
                'kelas_id'          => $this->pengajaran1->kelas_id,
                'mata_pelajaran_id' => $newMapel->id,
                'tahun_ajaran_id'   => $this->ta->id,
            ]);
            $this->createdPengajaranIds[] = $pengajaranKelasSama->id;
        }

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.store'), [
            'pengajaran_id' => $pengajaranKelasSama->id,
            'pertemuan_ke'  => 1,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '09:00',
            'jam_selesai'   => '10:30',
            'topik'         => 'Bentrok Kelas Sama Mapel Beda',
        ]);
        $response->assertRedirect();
        $response->assertSessionHasErrors(['jam_mulai']);
    }

    public function test_no_conflict_different_guru_and_different_kelas_allowed(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(33)->format('Y-m-d');
        $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 126,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $kelasLain = $this->getOrCreateKelasLain($this->pengajaran1->kelas_id);
        $mapelLain = $this->getOrCreateMapelLain($this->pengajaran1->mata_pelajaran_id);
        $pengajaranBeda = Pengajaran::create([
            'guru_id'           => $this->guru2->id,
            'kelas_id'          => $kelasLain->id,
            'mata_pelajaran_id' => $mapelLain->id,
            'tahun_ajaran_id'   => $this->ta->id,
        ]);
        $this->createdPengajaranIds[] = $pengajaranBeda->id;

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.store'), [
            'pengajaran_id' => $pengajaranBeda->id,
            'pertemuan_ke'  => 1,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
            'topik'         => 'Waktu Sama Beda Kelas dan Guru',
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('jadwal_pertemuan', [
            'pengajaran_id' => $pengajaranBeda->id,
            'pertemuan_ke'  => 1,
        ]);

        $created = JadwalPertemuan::where('pengajaran_id', $pengajaranBeda->id)->first();
        if ($created) {
            $this->trackJadwal($created);
        }
    }

    public function test_no_conflict_consecutive_meetings_allowed(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(34)->format('Y-m-d');
        $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 127,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.store'), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 128,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '09:30',
            'jam_selesai'   => '11:00',
            'topik'         => 'Berurutan Tepat',
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('jadwal_pertemuan', [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 128,
        ]);

        $created = JadwalPertemuan::where('pengajaran_id', $this->pengajaran1->id)
            ->where('pertemuan_ke', 128)
            ->first();
        if ($created) {
            $this->trackJadwal($created);
        }
    }

    // ==========================================
    // 8. ADVANCED CONCURRENCY & CLUSTER LOCKING TESTS
    // ==========================================

    public function test_admin_update_moving_origin_to_destination_pengajaran_locks_both_clusters_and_succeeds(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(35)->format('Y-m-d');

        $pengajaranTujuan = Pengajaran::where('id', '!=', $this->pengajaran1->id)
            ->where('tahun_ajaran_id', $this->ta->id)
            ->first();

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 140,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '13:00',
            'jam_selesai'       => '14:30',
            'topik'             => 'Pindah Pengajaran Tanpa Absensi',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        $response = $this->actingAs($this->admin)->put(route('admin.jadwal.update', $jadwal), [
            'pengajaran_id' => $pengajaranTujuan->id,
            'pertemuan_ke'  => 140,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '13:00',
            'jam_selesai'   => '14:30',
            'topik'         => 'Berhasil Pindah ke Pengajaran Tujuan',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Jadwal pertemuan berhasil diperbarui.');

        // Verifikasi penguncian Level 1 (Pengajaran) mencakup cluster asal dan tujuan sebelum JadwalPertemuan (Level 3)
        $pengajaranLockIndex = collect($queries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'pengajaran') && str_contains($lower, 'for update');
        });
        $jadwalLockIndex = collect($queries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'jadwal_pertemuan') && str_contains($lower, 'for update');
        });

        $this->assertNotFalse($pengajaranLockIndex, 'Update pemindahan harus mengunci record kelompok pengajaran dengan FOR UPDATE.');
        $this->assertNotFalse($jadwalLockIndex, 'Update pemindahan harus mengunci record jadwal_pertemuan dengan FOR UPDATE.');
        $this->assertLessThan($jadwalLockIndex, $pengajaranLockIndex, 'Urutan locking harus Pengajaran terlebih dahulu (Level 1) sebelum JadwalPertemuan (Level 3).');

        $reloaded = $jadwal->fresh();
        $this->assertEquals($pengajaranTujuan->id, $reloaded->pengajaran_id);
    }

    public function test_admin_update_moving_origin_to_destination_fails_if_conflict_on_destination(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(36)->format('Y-m-d');

        $pengajaranTujuan = Pengajaran::where('id', '!=', $this->pengajaran1->id)
            ->where('tahun_ajaran_id', $this->ta->id)
            ->first();

        // Buat jadwal pada pengajaran tujuan di jam 08:00 - 09:30
        $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranTujuan->id,
            'pertemuan_ke'      => 141,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Buat jadwal pada pengajaran asal di jam 08:30 - 10:00
        $jadwalAsal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 142,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:30',
            'jam_selesai'       => '10:00',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Coba pindahkan jadwal asal ke pengajaran tujuan yang bertabrakan waktu
        $response = $this->actingAs($this->admin)->put(route('admin.jadwal.update', $jadwalAsal), [
            'pengajaran_id' => $pengajaranTujuan->id,
            'pertemuan_ke'  => 142,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '08:30',
            'jam_selesai'   => '10:00',
            'topik'         => 'Coba Pindah Bentrok',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['jam_mulai']);

        $reloaded = $jadwalAsal->fresh();
        $this->assertEquals($this->pengajaran1->id, $reloaded->pengajaran_id);
    }

    public function test_destroy_and_simpan_lock_entire_related_pengajaran_cluster(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 143,
            'tanggal'           => Carbon::now()->addDays(4)->format('Y-m-d'),
            'jam_mulai'         => '10:00',
            'jam_selesai'       => '23:59',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // 1. Simpan absensi guru mengunci kelompok pengajaran dengan in (...)
        $simpanQueries = [];
        DB::listen(function ($query) use (&$simpanQueries) {
            $simpanQueries[] = $query->sql;
        });

        $resSimpan = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status' => 'hadir',
                ],
            ],
        ]);
        $resSimpan->assertRedirect();

        $simpanPengajaranLockIndex = collect($simpanQueries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'pengajaran') && str_contains($lower, 'for update');
        });
        $simpanJadwalLockIndex = collect($simpanQueries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'jadwal_pertemuan') && str_contains($lower, 'for update');
        });

        $this->assertNotFalse($simpanPengajaranLockIndex, 'Guru AbsensiController@simpan harus mengunci kelompok pengajaran terkait dengan FOR UPDATE.');
        $this->assertNotFalse($simpanJadwalLockIndex, 'Guru AbsensiController@simpan harus mengunci record jadwal_pertemuan dengan FOR UPDATE.');
        $this->assertLessThan($simpanJadwalLockIndex, $simpanPengajaranLockIndex, 'Urutan locking simpan harus Pengajaran (Level 1) sebelum JadwalPertemuan (Level 3).');

        // 2. Admin destroy jadwal mengunci kelompok pengajaran
        $destroyQueries = [];
        DB::listen(function ($query) use (&$destroyQueries) {
            $destroyQueries[] = $query->sql;
        });

        $resDestroy = $this->actingAs($this->admin)->delete(route('admin.jadwal.destroy', $jadwal));
        $resDestroy->assertRedirect();

        $destroyPengajaranLockIndex = collect($destroyQueries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'pengajaran') && str_contains($lower, 'for update');
        });
        $destroyJadwalLockIndex = collect($destroyQueries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'jadwal_pertemuan') && str_contains($lower, 'for update');
        });

        $this->assertNotFalse($destroyPengajaranLockIndex, 'Admin JadwalPertemuanController@destroy harus mengunci kelompok pengajaran terkait dengan FOR UPDATE.');
        $this->assertNotFalse($destroyJadwalLockIndex, 'Admin JadwalPertemuanController@destroy harus mengunci record jadwal_pertemuan dengan FOR UPDATE.');
        $this->assertLessThan($destroyJadwalLockIndex, $destroyPengajaranLockIndex, 'Urutan locking destroy harus Pengajaran (Level 1) sebelum JadwalPertemuan (Level 3).');
    }

    public function test_bulk_confirmation_atomic_locking_and_retry_protection(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(38)->format('Y-m-d');

        $j1 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 144,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));

        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.bulk-konfirmasi'), [
            'jadwal_ids' => [$j1->id],
        ]);
        $response->assertRedirect();

        $pengajaranLockIndex = collect($queries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'pengajaran') && str_contains($lower, 'for update');
        });
        $jadwalLockIndex = collect($queries)->search(function ($sql) {
            $lower = strtolower($sql);
            return str_contains($lower, 'jadwal_pertemuan') && str_contains($lower, 'for update');
        });

        $this->assertNotFalse($pengajaranLockIndex);
        $this->assertNotFalse($jadwalLockIndex);
        $this->assertLessThan($jadwalLockIndex, $pengajaranLockIndex, 'Bulk konfirmasi harus mengunci Pengajaran sebelum JadwalPertemuan.');
        $this->assertEquals(JadwalPertemuan::STATUS_DIKONFIRMASI, $j1->fresh()->status_konfirmasi);
    }

    public function test_parallel_transaction_row_locking_with_separate_pdo_connection(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(39)->format('Y-m-d');

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 145,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '10:00',
            'jam_selesai'       => '11:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $host = config('database.connections.mysql.host', '127.0.0.1');
        $port = config('database.connections.mysql.port', '3306');
        $database = config('database.connections.mysql.database', 'elearning_test');
        $username = config('database.connections.mysql.username', 'root');
        $password = config('database.connections.mysql.password', '');

        // Buka dua koneksi PDO independen
        $pdo1 = new \PDO("mysql:host={$host};port={$port};dbname={$database}", $username, $password, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo2 = new \PDO("mysql:host={$host};port={$port};dbname={$database}", $username, $password, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        ]);

        // Transaksi 1 mengunci baris jadwal_pertemuan
        $pdo1->beginTransaction();
        $stmt1 = $pdo1->query("SELECT id FROM jadwal_pertemuan WHERE id = {$jadwal->id} FOR UPDATE");
        $this->assertNotEmpty($stmt1->fetchAll());

        // Transaksi 2 mencoba mengunci baris yang sama dengan NOWAIT -> Harus ditolak langsung oleh InnoDB (Error 3572)
        $lockConflictDetected = false;
        try {
            $pdo2->beginTransaction();
            $pdo2->query("SELECT id FROM jadwal_pertemuan WHERE id = {$jadwal->id} FOR UPDATE NOWAIT");
        } catch (\PDOException $e) {
            $lockConflictDetected = true;
            // 3572 = Statement aborted because lock(s) could not be acquired immediately and NOWAIT is set
            $this->assertTrue(
                str_contains($e->getMessage(), '3572') || str_contains($e->getMessage(), 'NOWAIT') || str_contains($e->getMessage(), '1205'),
                'PDO2 harus menangkap error konflik lock InnoDB.'
            );
        } finally {
            $pdo2->rollBack();
        }

        $this->assertTrue($lockConflictDetected, 'Koneksi database kedua harus dicegat saat mencoba mengunci baris yang sedang dikunci oleh Transaksi 1.');

        // Transaksi 1 melepaskan kunci
        $pdo1->rollBack();

        // Setelah Transaksi 1 rollback, Transaksi 2 sekarang harus berhasil memperoleh kunci
        $pdo2->beginTransaction();
        $stmt2 = $pdo2->query("SELECT id FROM jadwal_pertemuan WHERE id = {$jadwal->id} FOR UPDATE NOWAIT");
        $this->assertNotEmpty($stmt2->fetchAll(), 'Koneksi database kedua harus berhasil memperoleh lock setelah Transaksi 1 selesai.');
        $pdo2->rollBack();
    }

    public function test_destroy_aborts_if_parent_modified_concurrently(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(40)->format('Y-m-d');

        $kelasLain = $this->getOrCreateKelasLain($this->pengajaran1->kelas_id);
        $guruLain = User::where('role', 'guru')->where('id', '!=', $this->pengajaran1->guru_id)->first();
        $mapelLain = $this->getOrCreateMapelLain($this->pengajaran1->mata_pelajaran_id);

        $pengajaranLain = Pengajaran::firstOrCreate([
            'guru_id'           => $guruLain->id,
            'kelas_id'          => $kelasLain->id,
            'mata_pelajaran_id' => $mapelLain->id,
            'tahun_ajaran_id'   => $this->ta->id,
        ]);
        $this->createdPengajaranIds[] = $pengajaranLain->id;

        // Di database, jadwal telah dipindahkan ke pengajaranLain
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranLain->id,
            'pertemuan_ke'      => 250,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Simulasikan stale instance yang masih memegang pengajaran1 saat memanggil destroy
        $staleJadwal = clone $jadwal;
        $staleJadwal->pengajaran_id = $this->pengajaran1->id;

        $this->actingAs($this->admin);
        $controller = app(\App\Http\Controllers\Admin\JadwalPertemuanController::class);
        $response = $controller->destroy($staleJadwal);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('Terjadi perubahan pengajaran pada jadwal pertemuan secara bersamaan. Silakan ulangi operasi.', session('error'));

        // Jadwal tetap ada di database dan tidak terhapus
        $this->assertDatabaseHas('jadwal_pertemuan', ['id' => $jadwal->id]);
    }

    public function test_guru_simpan_aborts_if_jadwal_moved_to_another_pengajaran(): void
    {
        $validTanggal = Carbon::now()->addDays(5)->format('Y-m-d');

        $kelasLain = $this->getOrCreateKelasLain($this->pengajaran1->kelas_id);
        $guruLain = User::where('role', 'guru')->where('id', '!=', $this->pengajaran1->guru_id)->first();
        $mapelLain = $this->getOrCreateMapelLain($this->pengajaran1->mata_pelajaran_id);

        $pengajaranLain = Pengajaran::firstOrCreate([
            'guru_id'           => $guruLain->id,
            'kelas_id'          => $kelasLain->id,
            'mata_pelajaran_id' => $mapelLain->id,
            'tahun_ajaran_id'   => $this->ta->id,
        ]);
        $this->createdPengajaranIds[] = $pengajaranLain->id;

        // Di database, jadwal telah dipindahkan ke pengajaranLain
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranLain->id,
            'pertemuan_ke'      => 251,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '10:00',
            'jam_selesai'       => '23:59',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Simulasikan form Guru 1 memuat jadwal saat masih di pengajaran 1
        $staleJadwal = clone $jadwal;
        $staleJadwal->pengajaran_id = $this->pengajaran1->id;
        $staleJadwal->setRelation('pengajaran', $this->pengajaran1);

        $request = \Illuminate\Http\Request::create(route('guru.absensi.simpan', $staleJadwal), 'POST', [
            'absensi' => [
                $this->siswa1->id => [
                    'status' => 'hadir',
                ],
            ],
        ]);

        $this->actingAs($this->guru1);
        $controller = app(\App\Http\Controllers\Guru\AbsensiController::class);
        $response = $controller->simpan($request, $staleJadwal);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('Jadwal pertemuan telah dipindahkan ke pengajaran lain secara bersamaan. Silakan muat ulang halaman.', session('error'));

        // Absensi tidak tersimpan
        $this->assertDatabaseMissing('absensi', ['jadwal_pertemuan_id' => $jadwal->id]);
    }

    public function test_batalkan_aborts_if_parent_modified_concurrently(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(41)->format('Y-m-d');

        $kelasLain = $this->getOrCreateKelasLain($this->pengajaran1->kelas_id);
        $guruLain = User::where('role', 'guru')->where('id', '!=', $this->pengajaran1->guru_id)->first();
        $mapelLain = $this->getOrCreateMapelLain($this->pengajaran1->mata_pelajaran_id);

        $pengajaranLain = Pengajaran::firstOrCreate([
            'guru_id'           => $guruLain->id,
            'kelas_id'          => $kelasLain->id,
            'mata_pelajaran_id' => $mapelLain->id,
            'tahun_ajaran_id'   => $this->ta->id,
        ]);
        $this->createdPengajaranIds[] = $pengajaranLain->id;

        // Di database, jadwal sebenarnya milik pengajaranLain
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranLain->id,
            'pertemuan_ke'      => 252,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $staleJadwal = clone $jadwal;
        $staleJadwal->pengajaran_id = $this->pengajaran1->id;

        $this->actingAs($this->admin);
        $controller = app(\App\Http\Controllers\Admin\JadwalPertemuanController::class);
        $response = $controller->batalkan($staleJadwal);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('Terjadi perubahan pengajaran pada jadwal pertemuan secara bersamaan. Silakan ulangi operasi.', session('error'));

        $this->assertNotEquals(JadwalPertemuan::STATUS_DIBATALKAN, $jadwal->fresh()->status_konfirmasi);
    }

    public function test_update_aborts_if_parent_modified_concurrently(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(42)->format('Y-m-d');

        $kelasLain = $this->getOrCreateKelasLain($this->pengajaran1->kelas_id);
        $guruLain = User::where('role', 'guru')->where('id', '!=', $this->pengajaran1->guru_id)->first();
        $mapelLain = $this->getOrCreateMapelLain($this->pengajaran1->mata_pelajaran_id);

        $pengajaran3 = Pengajaran::firstOrCreate([
            'guru_id'           => $guruLain->id,
            'kelas_id'          => $kelasLain->id,
            'mata_pelajaran_id' => $mapelLain->id,
            'tahun_ajaran_id'   => $this->ta->id,
        ]);
        $this->createdPengajaranIds[] = $pengajaran3->id;

        // Di database, jadwal sebenarnya milik pengajaran3
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaran3->id,
            'pertemuan_ke'      => 253,
            'tanggal'           => $validTanggal,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $staleJadwal = clone $jadwal;
        $staleJadwal->pengajaran_id = $this->pengajaran1->id;

        $this->actingAs($this->admin);

        $formRequest = \App\Http\Requests\Admin\JadwalPertemuanRequest::create(
            route('admin.jadwal.update', $staleJadwal),
            'PUT',
            [
                'pengajaran_id' => $this->pengajaran1->id,
                'pertemuan_ke'  => 253,
                'tanggal'       => $validTanggal,
                'jam_mulai'     => '08:00',
                'jam_selesai'   => '09:30',
                'topik'         => 'Coba Update saat Parent Berubah',
            ]
        );
        $formRequest->setUserResolver(fn() => $this->admin);
        $formRequest->setContainer(app())->validateResolved();

        $controller = app(\App\Http\Controllers\Admin\JadwalPertemuanController::class);
        $response = $controller->update($formRequest, $staleJadwal, app(\App\Services\JadwalService::class));

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('Terjadi perubahan pengajaran pada jadwal pertemuan secara bersamaan. Silakan ulangi operasi.', session('error'));
    }

    public function test_bulk_confirmation_is_fully_atomic_if_one_jadwal_fails(): void
    {
        $validTanggal1 = Carbon::parse($this->ta->tanggal_mulai)->addDays(43)->format('Y-m-d');
        $validTanggal2 = Carbon::parse($this->ta->tanggal_mulai)->addDays(44)->format('Y-m-d');
        $validTanggalConflict = Carbon::parse($this->ta->tanggal_mulai)->addDays(45)->format('Y-m-d');

        // Buat jadwal terkonfirmasi yang menjadi pemicu bentrok
        $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 260,
            'tanggal'           => $validTanggalConflict,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Buat 3 jadwal draft: J1 valid, J2 valid, J3 bertabrakan dengan pertemuan 260
        $j1 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 261,
            'tanggal'           => $validTanggal1,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));
        $j2 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 262,
            'tanggal'           => $validTanggal2,
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));
        $j3 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 263,
            'tanggal'           => $validTanggalConflict,
            'jam_mulai'         => '08:30',
            'jam_selesai'       => '10:00',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));

        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.bulk-konfirmasi'), [
            'jadwal_ids' => [$j1->id, $j2->id, $j3->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Verifikasi atomisitas penuh: TIDAK ADA satu pun jadwal draft yang berubah menjadi dikonfirmasi
        $this->assertEquals(JadwalPertemuan::STATUS_DRAFT, $j1->fresh()->status_konfirmasi);
        $this->assertEquals(JadwalPertemuan::STATUS_DRAFT, $j2->fresh()->status_konfirmasi);
        $this->assertEquals(JadwalPertemuan::STATUS_DRAFT, $j3->fresh()->status_konfirmasi);
    }

    // ==========================================
    // 8. STEP 3.3.1: OPTIMASI REKAP ABSENSI ADMIN
    // ==========================================

    public function test_rekap_absensi_calculates_only_confirmed_past_and_today_meetings_within_period(): void
    {
        Carbon::setTestNow('2024-09-15 10:00:00');

        try {
            $siswa = User::siswa()->whereHas('siswaKelas', function ($q) {
                $q->where('kelas_id', $this->pengajaran1->kelas_id)
                  ->where('tahun_ajaran_id', $this->ta->id);
            })->first();

            $this->assertNotNull($siswa, 'Siswa harus ada di kelas pengajaran 1');

            // 1. Confirmed, masa lalu (2024-09-10), dalam TA -> DIHITUNG (Hadir)
            $j1 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran1->id,
                'pertemuan_ke'      => 301,
                'tanggal'           => '2024-09-10',
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]));
            $this->trackAbsensi(Absensi::create([
                'jadwal_pertemuan_id' => $j1->id,
                'siswa_id'            => $siswa->id,
                'status'              => Absensi::STATUS_HADIR,
            ]));

            // 2. Confirmed, hari ini (2024-09-15), dalam TA -> DIHITUNG (Izin)
            $j2 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran1->id,
                'pertemuan_ke'      => 302,
                'tanggal'           => '2024-09-15',
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]));
            $this->trackAbsensi(Absensi::create([
                'jadwal_pertemuan_id' => $j2->id,
                'siswa_id'            => $siswa->id,
                'status'              => Absensi::STATUS_IZIN,
            ]));

            // 3. Draft, masa lalu (2024-09-08), dalam TA -> TIDAK DIHITUNG
            $j3 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran1->id,
                'pertemuan_ke'      => 303,
                'tanggal'           => '2024-09-08',
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
            ]));
            $this->trackAbsensi(Absensi::create([
                'jadwal_pertemuan_id' => $j3->id,
                'siswa_id'            => $siswa->id,
                'status'              => Absensi::STATUS_ALPA,
            ]));

            // 4. Dibatalkan, masa lalu (2024-09-07), dalam TA -> TIDAK DIHITUNG
            $j4 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran1->id,
                'pertemuan_ke'      => 304,
                'tanggal'           => '2024-09-07',
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIBATALKAN,
            ]));

            // 5. Confirmed, masa depan (2024-09-20), dalam TA -> TIDAK DIHITUNG
            $j5 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran1->id,
                'pertemuan_ke'      => 305,
                'tanggal'           => '2024-09-20',
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]));
            $this->trackAbsensi(Absensi::create([
                'jadwal_pertemuan_id' => $j5->id,
                'siswa_id'            => $siswa->id,
                'status'              => Absensi::STATUS_SAKIT,
            ]));

            // 6. Confirmed, sebelum tanggal_mulai TA (2024-06-01) -> TIDAK DIHITUNG
            $j6 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran1->id,
                'pertemuan_ke'      => 306,
                'tanggal'           => '2024-06-01',
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]));
            $this->trackAbsensi(Absensi::create([
                'jadwal_pertemuan_id' => $j6->id,
                'siswa_id'            => $siswa->id,
                'status'              => Absensi::STATUS_HADIR,
            ]));

            // 7. Confirmed, setelah tanggal_selesai TA (2025-01-10) -> TIDAK DIHITUNG
            $j7 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran1->id,
                'pertemuan_ke'      => 307,
                'tanggal'           => '2025-01-10',
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]));
            $this->trackAbsensi(Absensi::create([
                'jadwal_pertemuan_id' => $j7->id,
                'siswa_id'            => $siswa->id,
                'status'              => Absensi::STATUS_HADIR,
            ]));

            $laporanService = app(LaporanService::class);
            $result = $laporanService->getRekapAbsensi(
                $this->ta->id,
                $this->pengajaran1->kelas_id,
                $this->pengajaran1->mata_pelajaran_id
            );

            // Total pertemuan yang dihitung hanya 2 (j1 dan j2)
            $this->assertEquals(2, $result['total_pertemuan']);

            // Cari rekap milik siswa uji
            $siswaRow = collect($result['rekap'])->firstWhere('siswa.id', $siswa->id);
            $this->assertNotNull($siswaRow);

            $this->assertEquals(1, $siswaRow['hadir'], 'Hadir hanya dari j1');
            $this->assertEquals(1, $siswaRow['izin'], 'Izin hanya dari j2');
            $this->assertEquals(0, $siswaRow['sakit'], 'Sakit pada jadwal masa depan tidak boleh dihitung');
            $this->assertEquals(0, $siswaRow['alpa'], 'Alpa pada jadwal draft tidak boleh dihitung');
            $this->assertEquals(2, $siswaRow['total'], 'Total kehadiran terdata harus 2');
            $this->assertEquals(50.0, $siswaRow['persentase'], 'Persentase kehadiran: (1 hadir / 2 total) * 100 = 50.0%');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_rekap_absensi_custom_date_filter_respects_boundaries_and_today(): void
    {
        Carbon::setTestNow('2024-09-15 10:00:00');

        try {
            $siswa = User::siswa()->whereHas('siswaKelas', function ($q) {
                $q->where('kelas_id', $this->pengajaran1->kelas_id)
                  ->where('tahun_ajaran_id', $this->ta->id);
            })->first();

            // Pertemuan 1: 2024-09-10 (sebelum tanggal_mulai filter 2024-09-12) -> DILUAR FILTER
            $j1 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran1->id,
                'pertemuan_ke'      => 311,
                'tanggal'           => '2024-09-10',
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]));
            $this->trackAbsensi(Absensi::create([
                'jadwal_pertemuan_id' => $j1->id,
                'siswa_id'            => $siswa->id,
                'status'              => Absensi::STATUS_HADIR,
            ]));

            // Pertemuan 2: 2024-09-15 (hari ini, dalam rentang) -> MASUK FILTER
            $j2 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran1->id,
                'pertemuan_ke'      => 312,
                'tanggal'           => '2024-09-15',
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]));
            $this->trackAbsensi(Absensi::create([
                'jadwal_pertemuan_id' => $j2->id,
                'siswa_id'            => $siswa->id,
                'status'              => Absensi::STATUS_IZIN,
            ]));

            // Pertemuan 3: 2024-09-20 (masa depan, meskipun <= tanggal_selesai filter) -> TIDAK DIHITUNG
            $j3 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran1->id,
                'pertemuan_ke'      => 313,
                'tanggal'           => '2024-09-20',
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]));

            $laporanService = app(LaporanService::class);
            $result = $laporanService->getRekapAbsensi(
                $this->ta->id,
                $this->pengajaran1->kelas_id,
                $this->pengajaran1->mata_pelajaran_id,
                '2024-09-12',
                '2024-09-25'
            );

            // Hanya j2 yang masuk rentang dan tidak di masa depan
            $this->assertEquals(1, $result['total_pertemuan']);

            $siswaRow = collect($result['rekap'])->firstWhere('siswa.id', $siswa->id);
            $this->assertEquals(0, $siswaRow['hadir']);
            $this->assertEquals(1, $siswaRow['izin']);
            $this->assertEquals(1, $siswaRow['total']);
            $this->assertEquals(0.0, $siswaRow['persentase']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_rekap_absensi_eliminates_n_plus_1_query_with_sql_aggregation(): void
    {
        Carbon::setTestNow('2024-09-15 10:00:00');

        try {
            // Buat beberapa jadwal terkonfirmasi
            $j1 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran1->id,
                'pertemuan_ke'      => 321,
                'tanggal'           => '2024-09-10',
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]));
            $j2 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran1->id,
                'pertemuan_ke'      => 322,
                'tanggal'           => '2024-09-15',
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]));

            // Pastikan ada beberapa siswa
            $siswaList = User::siswa()->whereHas('siswaKelas', function ($q) {
                $q->where('kelas_id', $this->pengajaran1->kelas_id)
                  ->where('tahun_ajaran_id', $this->ta->id);
            })->get();

            $this->assertGreaterThanOrEqual(2, $siswaList->count(), 'Harus ada minimal 2 siswa untuk uji N+1');

            foreach ($siswaList as $idx => $s) {
                $this->trackAbsensi(Absensi::create([
                    'jadwal_pertemuan_id' => $j1->id,
                    'siswa_id'            => $s->id,
                    'status'              => ($idx % 2 === 0) ? Absensi::STATUS_HADIR : Absensi::STATUS_IZIN,
                ]));
            }

            DB::enableQueryLog();
            $queryCountBefore = count(DB::getQueryLog());

            $laporanService = app(LaporanService::class);
            $result = $laporanService->getRekapAbsensi(
                $this->ta->id,
                $this->pengajaran1->kelas_id,
                $this->pengajaran1->mata_pelajaran_id
            );

            $executedQueries = array_slice(DB::getQueryLog(), $queryCountBefore);
            DB::disableQueryLog();

            // Total queries dieksekusi harus O(1) independen dari jumlah siswa
            // Maksimal 6 kueri (find tahun ajaran, pluck jadwal, fetch siswa, eager siswaKelas, eager kelas, aggregated absensi)
            $this->assertLessThanOrEqual(6, count($executedQueries), 'Kueri rekap absensi harus maksimal 6 kueri (O(1)), tidak boleh N+1.');
            $this->assertCount($siswaList->count(), $result['rekap']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_rekap_absensi_validates_parameter_consistency_and_pengajaran(): void
    {
        $laporanService = app(LaporanService::class);
        $pengajaran = $this->pengajaran1;
        $taId = (int) $this->ta->id;
        $guruId = (int) $pengajaran->guru_id;
        $kelasId = (int) $pengajaran->kelas_id;
        $mapelId = (int) $pengajaran->mata_pelajaran_id;

        $otherGuru = $this->guru2;
        $otherKelas = $this->getOrCreateKelasLain($kelasId);
        $otherMapel = $this->getOrCreateMapelLain($mapelId);
        $otherTa = $this->trackTahunAjaran(TahunAjaran::create([
            'nama' => '2025/2026',
            'semester' => 'ganjil',
            'is_aktif' => false,
            'tanggal_mulai' => '2025-07-01',
            'tanggal_selesai' => '2025-12-31',
        ]));

        // 1. Pengajaran tidak ditemukan
        $resNotFound = $laporanService->getRekapAbsensi($taId, null, null, null, null, 999999);
        $this->assertEquals(0, $resNotFound['total_pertemuan']);
        $this->assertEmpty($resNotFound['rekap']);

        // 2. pengajaranId tidak cocok dengan guruId
        $resGuruMismatch = $laporanService->getRekapAbsensi($taId, null, null, null, null, $pengajaran->id, $otherGuru->id);
        $this->assertEquals(0, $resGuruMismatch['total_pertemuan']);
        $this->assertEmpty($resGuruMismatch['rekap']);

        // 3. pengajaranId tidak cocok dengan tahunAjaranId
        $resTaMismatch = $laporanService->getRekapAbsensi($otherTa->id, null, null, null, null, $pengajaran->id);
        $this->assertEquals(0, $resTaMismatch['total_pertemuan']);
        $this->assertEmpty($resTaMismatch['rekap']);

        // 4. pengajaranId tidak cocok dengan kelasId
        $resKelasMismatch = $laporanService->getRekapAbsensi($taId, $otherKelas->id, null, null, null, $pengajaran->id);
        $this->assertEquals(0, $resKelasMismatch['total_pertemuan']);
        $this->assertEmpty($resKelasMismatch['rekap']);

        // 5. pengajaranId tidak cocok dengan mapelId
        $resMapelMismatch = $laporanService->getRekapAbsensi($taId, null, $otherMapel->id, null, null, $pengajaran->id);
        $this->assertEquals(0, $resMapelMismatch['total_pertemuan']);
        $this->assertEmpty($resMapelMismatch['rekap']);

        // 6. Pemanggilan Admin tanpa parameter pengajaranId dan guruId tetap menghasilkan perilaku normal
        $adminResult = $laporanService->getRekapAbsensi($taId, $kelasId, $mapelId);
        $this->assertIsArray($adminResult);
        $this->assertArrayHasKey('total_pertemuan', $adminResult);
        $this->assertArrayHasKey('rekap', $adminResult);
        $this->assertNotEmpty($adminResult['rekap']);

        // 7. Pemanggilan valid dengan pengajaranId dan guruId menghasilkan daftar siswa dari kelas pengajaran tersebut
        $validResult = $laporanService->getRekapAbsensi($taId, null, null, null, null, $pengajaran->id, $guruId);
        $this->assertIsArray($validResult);
        $this->assertArrayHasKey('total_pertemuan', $validResult);
        $this->assertArrayHasKey('rekap', $validResult);
        $this->assertNotEmpty($validResult['rekap']);

        $expectedSiswaIds = User::siswa()->whereHas('siswaKelas', function ($q) use ($taId, $kelasId) {
            $q->where('tahun_ajaran_id', $taId)->where('kelas_id', $kelasId);
        })->pluck('id')->all();
        $actualSiswaIds = collect($validResult['rekap'])->pluck('siswa.id')->all();
        sort($expectedSiswaIds);
        sort($actualSiswaIds);
        $this->assertEquals($expectedSiswaIds, $actualSiswaIds);
    }

    public function test_siswa_absensi_filter_mata_pelajaran_and_stats(): void
    {
        // 1. Ambil kelas aktif siswa1
        $sk = SiswaKelas::where('siswa_id', $this->siswa1->id)
            ->where('tahun_ajaran_id', $this->ta->id)
            ->firstOrFail();

        // 2. Buat mapel tambahan untuk kelas ini
        $mapelB = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MP_B_' . substr(uniqid(), -4),
            'nama'            => 'Biologi Siswa Test',
        ]));

        $pengajaranB = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $sk->kelas_id,
            'guru_id'           => $this->guru2->id,
            'mata_pelajaran_id' => $mapelB->id,
        ]));

        // 3. Buat jadwal dan absensi untuk Mapel A
        $pengajaranA = Pengajaran::where('tahun_ajaran_id', $this->ta->id)
            ->where('kelas_id', $sk->kelas_id)
            ->where('id', '!=', $pengajaranB->id)
            ->first();

        if (!$pengajaranA) {
            $mapelA = $this->trackMapel(MataPelajaran::create([
                'tahun_ajaran_id' => $this->ta->id,
                'kode'            => 'MP_A_' . substr(uniqid(), -4),
                'nama'            => 'Fisika Siswa Test',
            ]));
            $pengajaranA = $this->trackPengajaran(Pengajaran::create([
                'tahun_ajaran_id'   => $this->ta->id,
                'kelas_id'          => $sk->kelas_id,
                'guru_id'           => $this->guru1->id,
                'mata_pelajaran_id' => $mapelA->id,
            ]));
        } else {
            $mapelA = $pengajaranA->mataPelajaran;
        }

        // Pertemuan Mapel A: J1 Hadir, J2 Izin
        $jA1 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranA->id,
            'pertemuan_ke'      => 801,
            'tanggal'           => '2024-09-01',
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jA1->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_HADIR,
            'keterangan'          => 'Catatan Hadir Mapel A',
        ]));

        $jA2 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranA->id,
            'pertemuan_ke'      => 802,
            'tanggal'           => '2024-09-02',
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jA2->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_IZIN,
            'keterangan'          => 'Catatan Izin Mapel A',
        ]));

        // Pertemuan Mapel B: J3 Sakit
        $jB1 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranB->id,
            'pertemuan_ke'      => 803,
            'tanggal'           => '2024-09-03',
            'jam_mulai'         => '10:00',
            'jam_selesai'       => '11:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jB1->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_SAKIT,
            'keterangan'          => 'Catatan Sakit Mapel B',
        ]));

        // a. Tanpa filter: melihat semua catatan dan statistik gabungan
        $resAll = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index'));
        $resAll->assertStatus(200);
        $resAll->assertSee('Catatan Hadir Mapel A');
        $resAll->assertSee('Catatan Izin Mapel A');
        $resAll->assertSee('Catatan Sakit Mapel B');
        $statsAll = $resAll->viewData('stats');
        $this->assertEquals(1, $statsAll['hadir']);
        $this->assertEquals(1, $statsAll['izin']);
        $this->assertEquals(1, $statsAll['sakit']);
        $this->assertEquals(0, $statsAll['alpa']);
        $this->assertEquals(3, $statsAll['total']);
        $this->assertEquals(33.3, $statsAll['persenKehadiran']);

        // b. Filter Mapel A: hanya melihat catatan & statistik Mapel A
        $resA = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index', ['mata_pelajaran_id' => $mapelA->id]));
        $resA->assertStatus(200);
        $resA->assertSee('Catatan Hadir Mapel A');
        $resA->assertSee('Catatan Izin Mapel A');
        $resA->assertDontSee('Catatan Sakit Mapel B');
        $statsA = $resA->viewData('stats');
        $this->assertEquals(1, $statsA['hadir']);
        $this->assertEquals(1, $statsA['izin']);
        $this->assertEquals(0, $statsA['sakit']);
        $this->assertEquals(0, $statsA['alpa']);
        $this->assertEquals(2, $statsA['total']);
        $this->assertEquals(50.0, $statsA['persenKehadiran']);
        $this->assertEquals($mapelA->id, $resA->viewData('selectedMapelId'));

        // c. Filter Mapel B: hanya melihat catatan & statistik Mapel B
        $resB = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index', ['mata_pelajaran_id' => $mapelB->id]));
        $resB->assertStatus(200);
        $resB->assertDontSee('Catatan Hadir Mapel A');
        $resB->assertDontSee('Catatan Izin Mapel A');
        $resB->assertSee('Catatan Sakit Mapel B');
        $statsB = $resB->viewData('stats');
        $this->assertEquals(0, $statsB['hadir']);
        $this->assertEquals(0, $statsB['izin']);
        $this->assertEquals(1, $statsB['sakit']);
        $this->assertEquals(0, $statsB['alpa']);
        $this->assertEquals(1, $statsB['total']);
        $this->assertEquals(0.0, $statsB['persenKehadiran']);

        // d. Filter ID Mapel tidak valid (misal mapel tidak terdaftar di kelas): diabaikan secara aman
        $resInvalid = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index', ['mata_pelajaran_id' => 999999]));
        $resInvalid->assertStatus(200);
        $this->assertNull($resInvalid->viewData('selectedMapelId'));
        $statsInvalid = $resInvalid->viewData('stats');
        $this->assertEquals(3, $statsInvalid['total']);
    }

    public function test_siswa_cannot_see_other_student_absensi(): void
    {
        $sk = SiswaKelas::where('siswa_id', $this->siswa1->id)
            ->where('tahun_ajaran_id', $this->ta->id)
            ->firstOrFail();

        // Cari atau buat siswa lain di kelas dan tahun ajaran yang sama
        $siswa2 = User::siswa()
            ->where('id', '!=', $this->siswa1->id)
            ->whereHas('siswaKelas', function ($q) use ($sk) {
                $q->where('kelas_id', $sk->kelas_id)
                  ->where('tahun_ajaran_id', $sk->tahun_ajaran_id);
            })
            ->first();

        if (!$siswa2) {
            $siswa2 = $this->trackUser(User::create([
                'nip_nis'   => '20249999',
                'name'      => 'Siswa Lain Uji Privasi',
                'email'     => 'siswa_lain_' . uniqid() . '@example.com',
                'password'  => bcrypt('password'),
                'role'      => 'siswa',
                'is_aktif'  => true,
            ]));

            $this->trackSiswaKelas(SiswaKelas::create([
                'siswa_id'        => $siswa2->id,
                'kelas_id'        => $sk->kelas_id,
                'tahun_ajaran_id' => $sk->tahun_ajaran_id,
            ]));
        }

        // Verifikasi kepastian pendaftaran siswa kedua pada kelas dan tahun ajaran yang sama
        $this->assertTrue(
            SiswaKelas::where('siswa_id', $siswa2->id)
                ->where('kelas_id', $sk->kelas_id)
                ->where('tahun_ajaran_id', $sk->tahun_ajaran_id)
                ->exists(),
            'Siswa kedua harus terdaftar pada kelas dan tahun ajaran yang sama dengan siswa pertama'
        );

        $j = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 850,
            'tanggal'           => '2024-09-05',
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $j->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_HADIR,
            'keterangan'          => 'Catatan Rahasia Siswa 1',
        ]));

        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $j->id,
            'siswa_id'            => $siswa2->id,
            'status'              => Absensi::STATUS_ALPA,
            'keterangan'          => 'Catatan Sangat Rahasia Siswa 2',
        ]));

        // Siswa 1 login dan mencoba memanipulasi parameter URL ?siswa_id
        $res = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index', ['siswa_id' => $siswa2->id]));
        $res->assertStatus(200);
        $res->assertSee('Catatan Rahasia Siswa 1');
        $res->assertDontSee('Catatan Sangat Rahasia Siswa 2');

        // Seluruh item absensi yang ditampilkan harus milik siswa 1
        $absensiItems = $res->viewData('absensiList');
        foreach ($absensiItems as $item) {
            $this->assertEquals($this->siswa1->id, $item->siswa_id);
        }
    }

    public function test_siswa_absensi_chronological_ordering(): void
    {
        $j1 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 861,
            'tanggal'           => '2024-08-10',
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));
        $j2 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 862,
            'tanggal'           => '2024-08-15',
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));
        $j3 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 863,
            'tanggal'           => '2024-08-15',
            'jam_mulai'         => '10:00',
            'jam_selesai'       => '11:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Simpan absensi secara acak
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $j1->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_HADIR,
            'keterangan'          => 'Urutan Paling Lama',
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $j3->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_HADIR,
            'keterangan'          => 'Urutan Paling Baru',
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $j2->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => Absensi::STATUS_HADIR,
            'keterangan'          => 'Urutan Pertengahan',
        ]));

        $res = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index'));
        $res->assertStatus(200);

        $absensiItems = $res->viewData('absensiList')->items();
        $this->assertNotEmpty($absensiItems);

        // Ambil catatan uji yang baru dibuat
        $ujiItems = array_values(array_filter($absensiItems, fn($it) => in_array($it->jadwal_pertemuan_id, [$j1->id, $j2->id, $j3->id])));
        $this->assertCount(3, $ujiItems);

        // Kronologis descending: j3 (2024-08-15 10:00) > j2 (2024-08-15 08:00) > j1 (2024-08-10 08:00)
        $this->assertEquals($j3->id, $ujiItems[0]->jadwal_pertemuan_id);
        $this->assertEquals($j2->id, $ujiItems[1]->jadwal_pertemuan_id);
        $this->assertEquals($j1->id, $ujiItems[2]->jadwal_pertemuan_id);
    }

    public function test_siswa_absensi_pagination_and_empty_states(): void
    {
        $sk = SiswaKelas::where('siswa_id', $this->siswa1->id)
            ->where('tahun_ajaran_id', $this->ta->id)
            ->firstOrFail();

        // 1. Buat mapel kosong tanpa absensi untuk uji empty state per mapel
        $mapelKosong = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MP_K_' . substr(uniqid(), -4),
            'nama'            => 'Astronomi Kosong',
        ]));
        $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $sk->kelas_id,
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $mapelKosong->id,
        ]));

        $resEmpty = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index', ['mata_pelajaran_id' => $mapelKosong->id]));
        $resEmpty->assertStatus(200);
        $resEmpty->assertSee('Belum ada riwayat absensi yang tercatat untuk mata pelajaran yang dipilih.');
        $statsEmpty = $resEmpty->viewData('stats');
        $this->assertEquals(0, $statsEmpty['total']);
        $this->assertEquals(0, $statsEmpty['persenKehadiran']);

        // 2. Mapel kelas lain tidak boleh muncul di dropdown pilihan siswa
        $kelasLain = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VIII',
            'nama'            => 'KELAS_OTHER_' . substr(uniqid(), -4),
        ]));
        $mapelKelasLain = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MP_O_' . substr(uniqid(), -4),
            'nama'            => 'Mapel Khusus Kelas Lain',
        ]));
        $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelasLain->id,
            'guru_id'           => $this->guru2->id,
            'mata_pelajaran_id' => $mapelKelasLain->id,
        ]));

        $resMapelList = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index'));
        $resMapelList->assertStatus(200);
        $mapelOptions = $resMapelList->viewData('mapelList');
        $this->assertFalse($mapelOptions->contains('id', $mapelKelasLain->id), 'Mapel kelas lain tidak boleh muncul di filter siswa');

        // Pengujian HTTP GET menggunakan parameter mata_pelajaran_id dari kelas lain
        $resMapelLain = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index', [
            'mata_pelajaran_id' => $mapelKelasLain->id,
        ]));
        $resMapelLain->assertStatus(200);
        $this->assertNull($resMapelLain->viewData('selectedMapelId'), 'selectedMapelId harus bernilai null jika mapel bukan milik kelas siswa');
        $statsOther = $resMapelLain->viewData('stats');
        $this->assertIsArray($statsOther);
        $this->assertEquals($resMapelList->viewData('stats')['total'], $statsOther['total'], 'Statistik tetap menggunakan data siswa sendiri tanpa menerapkan filter mapel kelas lain');

        // 3. Uji pagination mempertahankan filter (withQueryString)
        $pengajaranUji = Pengajaran::where('tahun_ajaran_id', $this->ta->id)
            ->where('kelas_id', $sk->kelas_id)
            ->firstOrFail();

        for ($i = 1; $i <= 16; $i++) {
            $j = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $pengajaranUji->id,
                'pertemuan_ke'      => 900 + $i,
                'tanggal'           => Carbon::parse('2024-07-20')->addDays($i)->toDateString(),
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]));
            $this->trackAbsensi(Absensi::create([
                'jadwal_pertemuan_id' => $j->id,
                'siswa_id'            => $this->siswa1->id,
                'status'              => Absensi::STATUS_HADIR,
            ]));
        }

        $resPage2 = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index', [
            'mata_pelajaran_id' => $pengajaranUji->mata_pelajaran_id,
            'page'              => 2,
        ]));
        $resPage2->assertStatus(200);
        $paginator = $resPage2->viewData('absensiList');
        $this->assertEquals(2, $paginator->currentPage());
        // Memastikan query string 'mata_pelajaran_id' tertanam di paginator
        $this->assertStringContainsString('mata_pelajaran_id=' . $pengajaranUji->mata_pelajaran_id, $paginator->url(1));
    }

    // ==========================================
    // 5. GURU REKAP ABSENSI TESTS (STEP 3.3.2 TAHAP 3)
    // ==========================================

    public function test_guru_can_view_own_rekap_absensi_page_and_siswa_forbidden(): void
    {
        // 1. Guru dapat mengakses halaman rekap absensi miliknya
        $resGuru = $this->actingAs($this->guru1)->get(route('guru.absensi.index', ['tampilan' => 'rekap']));
        $resGuru->assertStatus(200);
        $resGuru->assertSee('Rekap Absensi Siswa');
        $resGuru->assertSee('Tahun Ajaran');

        // 2. Siswa dilarang mengakses halaman rekap guru (HTTP 403)
        $resSiswa = $this->actingAs($this->siswa1)->get(route('guru.absensi.index', ['tampilan' => 'rekap']));
        $resSiswa->assertStatus(403);

        // 3. Admin dilarang mengakses halaman rekap guru sesuai middleware role guru (HTTP 403)
        $resAdmin = $this->actingAs($this->admin)->get(route('guru.absensi.index', ['tampilan' => 'rekap']));
        $resAdmin->assertStatus(403);

        // 4. Halaman rekap murni read-only: tidak memuat form/action untuk membuat atau mengubah absensi/jadwal
        $resGuru->assertDontSee('guru/absensi/simpan');
        $resGuru->assertDontSee('admin/jadwal');
    }

    public function test_guru_rekap_isolation_between_two_gurus_same_class_and_mapel(): void
    {
        // Setup: Guru A ($this->guru1) dan Guru B ($this->guru2) mengajar mapel yang sama di kelas yang sama
        $mapelBersama = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MAPEL_TEAM_' . substr(uniqid(), -4),
            'nama'            => 'Matematika Terpadu Team',
        ]));

        $kelasBersama = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'IX',
            'nama'            => 'IX-TEAM-' . substr(uniqid(), -4),
        ]));

        $siswaA = $this->trackUser(User::create([
            'nip_nis'   => '20248801',
            'name'      => 'Siswa Team Teaching A',
            'email'     => 'siswa_team_a_' . uniqid() . '@example.com',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_aktif'  => true,
        ]));

        $siswaB = $this->trackUser(User::create([
            'nip_nis'   => '20248802',
            'name'      => 'Siswa Team Teaching B',
            'email'     => 'siswa_team_b_' . uniqid() . '@example.com',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_aktif'  => true,
        ]));

        $this->trackSiswaKelas(SiswaKelas::create([
            'siswa_id'        => $siswaA->id,
            'kelas_id'        => $kelasBersama->id,
            'tahun_ajaran_id' => $this->ta->id,
        ]));

        $this->trackSiswaKelas(SiswaKelas::create([
            'siswa_id'        => $siswaB->id,
            'kelas_id'        => $kelasBersama->id,
            'tahun_ajaran_id' => $this->ta->id,
        ]));

        // Dua record Pengajaran berbeda untuk Guru A dan Guru B
        $pengajaranGuruA = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelasBersama->id,
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $mapelBersama->id,
        ]));

        $pengajaranGuruB = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelasBersama->id,
            'guru_id'           => $this->guru2->id,
            'mata_pelajaran_id' => $mapelBersama->id,
        ]));

        // Pertemuan KBM Guru A:
        // - J1: dikonfirmasi, tanggal lewat (2024-08-01) -> Dihitung
        // - J2: draft, tanggal lewat (2024-08-02) -> Tidak boleh dihitung
        // - J3: dikonfirmasi, tanggal masa depan (2099-01-01) -> Tidak boleh dihitung
        $jA1 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranGuruA->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => '2024-08-01',
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jA1->id,
            'siswa_id'            => $siswaA->id,
            'status'              => Absensi::STATUS_HADIR,
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jA1->id,
            'siswa_id'            => $siswaB->id,
            'status'              => Absensi::STATUS_IZIN,
        ]));

        $jA2 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranGuruA->id,
            'pertemuan_ke'      => 2,
            'tanggal'           => '2024-08-02',
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jA2->id,
            'siswa_id'            => $siswaA->id,
            'status'              => Absensi::STATUS_ALPA,
        ]));

        $jA3 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranGuruA->id,
            'pertemuan_ke'      => 3,
            'tanggal'           => '2099-01-01',
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jA3->id,
            'siswa_id'            => $siswaA->id,
            'status'              => Absensi::STATUS_SAKIT,
        ]));

        // Pertemuan KBM Guru B:
        // - JB1: dikonfirmasi, tanggal lewat (2024-08-03)
        $jB1 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranGuruB->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => '2024-08-03',
            'jam_mulai'         => '10:00',
            'jam_selesai'       => '11:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jB1->id,
            'siswa_id'            => $siswaA->id,
            'status'              => Absensi::STATUS_SAKIT,
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jB1->id,
            'siswa_id'            => $siswaB->id,
            'status'              => Absensi::STATUS_ALPA,
        ]));

        // VERIFIKASI 1: Guru A mengakses rekap pengajarannya
        $resA = $this->actingAs($this->guru1)->get(route('guru.absensi.index', ['tampilan' => 'rekap',
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelasBersama->id,
            'mata_pelajaran_id' => $mapelBersama->id,
        ]));
        $resA->assertStatus(200);

        $summaryA = $resA->viewData('summary');
        // Total pertemuan yang dihitung hanya 1 (jA1), draft & masa depan dikecualikan
        $this->assertEquals(1, $summaryA['total_pertemuan']);
        $this->assertEquals(2, $summaryA['total_siswa']);

        $rekapA = collect($resA->viewData('dataLaporan')['rekap']);
        $rowSiswaA = $rekapA->firstWhere('siswa.id', $siswaA->id);
        $rowSiswaB = $rekapA->firstWhere('siswa.id', $siswaB->id);

        $this->assertNotNull($rowSiswaA);
        $this->assertNotNull($rowSiswaB);

        // Data absensi Guru A murni terisolasi: Siswa A Hadir=1, Izin=0, Sakit=0, Alpa=0 (Sakit dari Guru B tidak masuk)
        $this->assertEquals(1, $rowSiswaA['hadir']);
        $this->assertEquals(0, $rowSiswaA['izin']);
        $this->assertEquals(0, $rowSiswaA['sakit']);
        $this->assertEquals(0, $rowSiswaA['alpa']);
        $this->assertEquals(1, $rowSiswaA['total']);
        $this->assertEquals(100.0, $rowSiswaA['persentase']);

        // Siswa B Hadir=0, Izin=1, Sakit=0, Alpa=0 (Alpa dari Guru B tidak masuk)
        $this->assertEquals(0, $rowSiswaB['hadir']);
        $this->assertEquals(1, $rowSiswaB['izin']);
        $this->assertEquals(0, $rowSiswaB['sakit']);
        $this->assertEquals(0, $rowSiswaB['alpa']);
        $this->assertEquals(1, $rowSiswaB['total']);
        $this->assertEquals(0.0, $rowSiswaB['persentase']);

        // Rata-rata kelas: (100.0 + 0.0) / 2 = 50.0%
        $this->assertEquals(50.0, $summaryA['rata_rata_kehadiran']);

        // VERIFIKASI 2: Guru B mengakses rekap pengajarannya
        $resB = $this->actingAs($this->guru2)->get(route('guru.absensi.index', ['tampilan' => 'rekap',
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelasBersama->id,
            'mata_pelajaran_id' => $mapelBersama->id,
        ]));
        $resB->assertStatus(200);

        $summaryB = $resB->viewData('summary');
        $this->assertEquals(1, $summaryB['total_pertemuan']);

        $rekapB = collect($resB->viewData('dataLaporan')['rekap']);
        $rowSiswaA_inB = $rekapB->firstWhere('siswa.id', $siswaA->id);
        $rowSiswaB_inB = $rekapB->firstWhere('siswa.id', $siswaB->id);

        // Data absensi Guru B murni terisolasi: Siswa A Hadir=0, Sakit=1; Siswa B Alpa=1
        $this->assertEquals(0, $rowSiswaA_inB['hadir']);
        $this->assertEquals(1, $rowSiswaA_inB['sakit']);
        $this->assertEquals(1, $rowSiswaA_inB['total']);
        $this->assertEquals(0.0, $rowSiswaA_inB['persentase']);

        $this->assertEquals(0, $rowSiswaB_inB['hadir']);
        $this->assertEquals(1, $rowSiswaB_inB['alpa']);
        $this->assertEquals(1, $rowSiswaB_inB['total']);
        $this->assertEquals(0.0, $rowSiswaB_inB['persentase']);

        // VERIFIKASI 3: Proteksi IDOR — Guru A memanipulasi pengajaran_id milik Guru B
        $idorResA = $this->actingAs($this->guru1)->get(route('guru.absensi.index', ['tampilan' => 'rekap',
            'pengajaran_id' => $pengajaranGuruB->id,
        ]));
        $idorResA->assertStatus(403);

        // Guru B memanipulasi pengajaran_id milik Guru A
        $idorResB = $this->actingAs($this->guru2)->get(route('guru.absensi.index', ['tampilan' => 'rekap',
            'pengajaran_id' => $pengajaranGuruA->id,
        ]));
        $idorResB->assertStatus(403);
    }

    public function test_guru_rekap_smart_default_academic_year(): void
    {
        // 1. Buat guru baru yang tidak memiliki pengajaran di TA aktif, namun memiliki pengajaran di TA lampau
        $guruLampau = $this->trackUser(User::create([
            'nip_nis'   => '198501012010011005',
            'name'      => 'Guru Riwayat Lampau',
            'email'     => 'guru_lampau_' . uniqid() . '@example.com',
            'password'  => bcrypt('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]));

        $taLampau = $this->trackTahunAjaran(TahunAjaran::create([
            'nama'            => '2021/2022',
            'semester'        => 'genap',
            'is_aktif'        => false,
            'tanggal_mulai'   => '2022-01-02',
            'tanggal_selesai' => '2022-06-20',
        ]));

        $kelasLampau = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $taLampau->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'VII-LAMPAU-' . substr(uniqid(), -4),
        ]));

        $mapelLampau = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $taLampau->id,
            'kode'            => 'MP_L_' . substr(uniqid(), -4),
            'nama'            => 'Sejarah Lampau',
        ]));

        $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $taLampau->id,
            'kelas_id'          => $kelasLampau->id,
            'guru_id'           => $guruLampau->id,
            'mata_pelajaran_id' => $mapelLampau->id,
        ]));

        // Guru Lampau mengakses halaman rekap tanpa menyertakan tahun_ajaran_id
        $res = $this->actingAs($guruLampau)->get(route('guru.absensi.index', ['tampilan' => 'rekap']));
        $res->assertStatus(200);
        // Otomatis memilih tahun ajaran lampau sebagai default
        $this->assertEquals($taLampau->id, $res->viewData('selectedTahunId'));
        $this->assertTrue($res->viewData('hasTeachingHistory'));

        // 2. Guru yang sama sekali tidak memiliki riwayat mengajar mendapatkan empty state yang informatif
        $guruBaru = $this->trackUser(User::create([
            'nip_nis'   => '199501012024011009',
            'name'      => 'Guru Baru Belum Mengajar',
            'email'     => 'guru_baru_' . uniqid() . '@example.com',
            'password'  => bcrypt('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]));

        $resEmpty = $this->actingAs($guruBaru)->get(route('guru.absensi.index', ['tampilan' => 'rekap']));
        $resEmpty->assertStatus(200);
        $resEmpty->assertSee('Belum Ada Riwayat Mengajar');
        $this->assertFalse($resEmpty->viewData('hasTeachingHistory'));
    }

    public function test_guru_rekap_filter_consistency_and_validation(): void
    {
        // Guru mencoba mengirim kelas dan mapel yang tidak diajarnya -> HTTP 403
        $kelasAsing = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VIII',
            'nama'            => 'VIII-ASING-' . substr(uniqid(), -4),
        ]));

        $mapelAsing = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MP_ASING_' . substr(uniqid(), -4),
            'nama'            => 'Ekonomi Asing',
        ]));

        $res = $this->actingAs($this->guru1)->get(route('guru.absensi.index', ['tampilan' => 'rekap',
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelasAsing->id,
            'mata_pelajaran_id' => $mapelAsing->id,
        ]));
        $res->assertStatus(403);
    }

    public function test_guru_rekap_tampering_tahun_ajaran_returns_forbidden(): void
    {
        // Guru 1 memiliki pengajaran di TA A ($this->ta)
        // Buat TA B di mana Guru 1 sama sekali tidak memiliki riwayat pengajaran
        $taB = $this->trackTahunAjaran(TahunAjaran::create([
            'nama'            => '2028/2029',
            'semester'        => 'ganjil',
            'is_aktif'        => false,
            'tanggal_mulai'   => '2028-07-01',
            'tanggal_selesai' => '2028-12-31',
        ]));

        // Guru 1 mencoba mengirim request dengan tahun_ajaran_id milik TA B
        $res = $this->actingAs($this->guru1)->get(route('guru.absensi.index', ['tampilan' => 'rekap',
            'tahun_ajaran_id' => $taB->id,
        ]));

        // Pastikan respons HTTP 403 Forbidden
        $res->assertStatus(403);
    }

    public function test_guru_rekap_custom_date_range_filter_and_validation(): void
    {
        // 1. Buat rombel kelas dan mapel khusus
        $kelas = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'VII-TGL-' . substr(uniqid(), -4),
        ]));

        $mapel = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MP_TGL_' . substr(uniqid(), -4),
            'nama'            => 'Matematika Tanggal',
        ]));

        $pengajaran = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $mapel->id,
        ]));

        $siswa = $this->trackUser(User::create([
            'nip_nis'   => '20249901',
            'name'      => 'Siswa Filter Tanggal',
            'email'     => 'siswa_tgl_' . uniqid() . '@example.com',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]));

        $this->trackSiswaKelas(SiswaKelas::create([
            'siswa_id'        => $siswa->id,
            'kelas_id'        => $kelas->id,
            'tahun_ajaran_id' => $this->ta->id,
        ]));

        // Buat 3 pertemuan terkonfirmasi:
        // J1: 2024-08-01 (Di luar rentang - sebelum)
        $j1 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaran->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => '2024-08-01',
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $j1->id,
            'siswa_id'            => $siswa->id,
            'status'              => Absensi::STATUS_ALPA,
        ]));

        // J2: 2024-08-10 (Di dalam rentang)
        $j2 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaran->id,
            'pertemuan_ke'      => 2,
            'tanggal'           => '2024-08-10',
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $j2->id,
            'siswa_id'            => $siswa->id,
            'status'              => Absensi::STATUS_HADIR,
        ]));

        // J3: 2024-08-20 (Di luar rentang - sesudah)
        $j3 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaran->id,
            'pertemuan_ke'      => 3,
            'tanggal'           => '2024-08-20',
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $j3->id,
            'siswa_id'            => $siswa->id,
            'status'              => Absensi::STATUS_IZIN,
        ]));

        // 2. Akses route guru.absensi.rekap menggunakan filter rentang tanggal 2024-08-05 s/d 2024-08-15
        $res = $this->actingAs($this->guru1)->get(route('guru.absensi.index', ['tampilan' => 'rekap',
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'tanggal_mulai'     => '2024-08-05',
            'tanggal_selesai'   => '2024-08-15',
        ]));
        $res->assertStatus(200);

        // Hanya 1 pertemuan terlaksana dalam rentang ini (J2)
        $summary = $res->viewData('summary');
        $this->assertEquals(1, $summary['total_pertemuan']);

        $rekap = collect($res->viewData('dataLaporan')['rekap']);
        $rowSiswa = $rekap->firstWhere('siswa.id', $siswa->id);
        $this->assertNotNull($rowSiswa);

        // Hanya pertemuan J2 (Hadir=1) yang dihitung; J1 (Alpa) dan J3 (Izin) di luar rentang tidak ikut dihitung
        $this->assertEquals(1, $rowSiswa['hadir']);
        $this->assertEquals(0, $rowSiswa['izin']);
        $this->assertEquals(0, $rowSiswa['sakit']);
        $this->assertEquals(0, $rowSiswa['alpa']);
        $this->assertEquals(1, $rowSiswa['total']);
        $this->assertEquals(100.0, $rowSiswa['persentase']);

        // 3. Validasi tanggal_mulai melebihi tanggal_selesai
        $resInvalidRange = $this->actingAs($this->guru1)->get(route('guru.absensi.index', ['tampilan' => 'rekap',
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'tanggal_mulai'     => '2024-08-20',
            'tanggal_selesai'   => '2024-08-10',
        ]));
        $resInvalidRange->assertSessionHasErrors(['tanggal_selesai']);

        // 4. Validasi format tanggal tidak valid
        $resBadFormat = $this->actingAs($this->guru1)->get(route('guru.absensi.index', ['tampilan' => 'rekap',
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'tanggal_mulai'     => '10-08-2024',
        ]));
        $resBadFormat->assertSessionHasErrors(['tanggal_mulai']);
    }

    // ==========================================
    // 6. FILTER VALIDATION & UI CONSISTENCY TESTS (STEP 3.3.3 TAHAP 1)
    // ==========================================

    public function test_admin_laporan_absensi_date_validation_and_reset_button(): void
    {
        $this->actingAs($this->admin);

        // 1. Laporan Admin menerima format tanggal valid
        $resValid = $this->get(route('admin.laporan.absensi', [
            'tahun_ajaran_id' => $this->ta->id,
            'tanggal_mulai'   => '2024-07-01',
            'tanggal_selesai' => '2024-07-31',
        ]));
        $resValid->assertStatus(200);
        $resValid->assertSessionHasNoErrors();

        // 2. Laporan Admin menolak format tanggal tidak valid
        $resBadFormat = $this->get(route('admin.laporan.absensi', [
            'tahun_ajaran_id' => $this->ta->id,
            'tanggal_mulai'   => '01-07-2024',
        ]));
        $resBadFormat->assertSessionHasErrors(['tanggal_mulai']);

        // 3. Laporan Admin menolak tanggal_selesai sebelum tanggal_mulai
        $resInverted = $this->get(route('admin.laporan.absensi', [
            'tahun_ajaran_id' => $this->ta->id,
            'tanggal_mulai'   => '2024-07-31',
            'tanggal_selesai' => '2024-07-01',
        ]));
        $resInverted->assertSessionHasErrors(['tanggal_selesai']);

        // 4. Konsistensi validasi pada endpoint export PDF
        $resPdfInverted = $this->get(route('admin.laporan.absensi.pdf', [
            'tahun_ajaran_id' => $this->ta->id,
            'tanggal_mulai'   => '2024-07-31',
            'tanggal_selesai' => '2024-07-01',
        ]));
        $resPdfInverted->assertSessionHasErrors(['tanggal_selesai']);

        $resPdfBadFormat = $this->get(route('admin.laporan.absensi.pdf', [
            'tahun_ajaran_id' => $this->ta->id,
            'tanggal_mulai'   => 'invalid-date',
        ]));
        $resPdfBadFormat->assertSessionHasErrors(['tanggal_mulai']);

        // 5. Konsistensi validasi pada endpoint export Excel
        $resExcelInverted = $this->get(route('admin.laporan.absensi.excel', [
            'tahun_ajaran_id' => $this->ta->id,
            'tanggal_mulai'   => '2024-07-31',
            'tanggal_selesai' => '2024-07-01',
        ]));
        $resExcelInverted->assertSessionHasErrors(['tanggal_selesai']);

        $resExcelBadFormat = $this->get(route('admin.laporan.absensi.excel', [
            'tahun_ajaran_id' => $this->ta->id,
            'tanggal_mulai'   => 'invalid-date',
        ]));
        $resExcelBadFormat->assertSessionHasErrors(['tanggal_mulai']);

        // 6. Ekspor PDF dan Excel dengan tanggal valid berhasil mengambil data
        $resPdfValid = $this->get(route('admin.laporan.absensi.pdf', [
            'tahun_ajaran_id' => $this->ta->id,
            'tanggal_mulai'   => '2024-07-01',
            'tanggal_selesai' => '2024-07-31',
        ]));
        $resPdfValid->assertStatus(200);
        $this->assertEquals('application/pdf', $resPdfValid->headers->get('Content-Type'));

        $resExcelValid = $this->get(route('admin.laporan.absensi.excel', [
            'tahun_ajaran_id' => $this->ta->id,
            'tanggal_mulai'   => '2024-07-01',
            'tanggal_selesai' => '2024-07-31',
        ]));
        $resExcelValid->assertStatus(200);
        $this->assertStringContainsString('.xlsx', $resExcelValid->headers->get('Content-Disposition') ?? '');

        // 7. Tombol Reset Filter mengembalikan filter ke kondisi awal
        $resWithFilter = $this->get(route('admin.laporan.absensi', [
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $this->pengajaran1->kelas_id,
            'mata_pelajaran_id' => $this->pengajaran1->mata_pelajaran_id,
        ]));
        $resWithFilter->assertStatus(200);
        $resWithFilter->assertSee(route('admin.laporan.absensi'));
        $resWithFilter->assertSee('title="Reset Filter"', false);
    }

    public function test_guru_and_admin_jadwal_date_filter_validation(): void
    {
        // 1. Guru Absensi Index menerima tanggal valid
        $resGuruValid = $this->actingAs($this->guru1)->get(route('guru.absensi.index', [
            'tanggal' => '2024-07-20',
        ]));
        $resGuruValid->assertStatus(200);
        $resGuruValid->assertSessionHasNoErrors();

        // 2. Guru Absensi Index menolak format tanggal tidak valid
        $resGuruBad = $this->actingAs($this->guru1)->get(route('guru.absensi.index', [
            'tanggal' => 'invalid-date',
        ]));
        $resGuruBad->assertSessionHasErrors(['tanggal']);

        // 3. Admin Jadwal Index menerima tanggal valid
        $resAdminValid = $this->actingAs($this->admin)->get(route('admin.jadwal.index', [
            'tanggal' => '2024-07-20',
        ]));
        $resAdminValid->assertStatus(200);
        $resAdminValid->assertSessionHasNoErrors();

        // 4. Admin Jadwal Index menolak format tanggal tidak valid
        $resAdminBad = $this->actingAs($this->admin)->get(route('admin.jadwal.index', [
            'tanggal' => '20-07-2024',
        ]));
        $resAdminBad->assertSessionHasErrors(['tanggal']);
    }

    // ==========================================
    // 7. PAGINATION, SORTING & QUERY OPTIMIZATION TESTS (STEP 3.3.3 TAHAP 2)
    // ==========================================

    public function test_admin_laporan_absensi_pagination_and_export_completeness(): void
    {
        $this->actingAs($this->admin);

        // Buat 185 siswa via batch insert (20 + 35 + 50 + 80) agar setiap rombel memiliki siswa independen
        // tanpa melanggar unique constraint (tahun_ajaran_id, siswa_id)
        $batchUsers = [];
        $uniqueSuffix = substr(uniqid(), -5);
        $now = now();
        $totalUsers = 185;
        for ($i = 1; $i <= $totalUsers; $i++) {
            $batchUsers[] = [
                'name'       => sprintf('Siswa Batch %s %03d', $uniqueSuffix, $i),
                'nip_nis'    => sprintf('P%s%04d', $uniqueSuffix, $i),
                'role'       => 'siswa',
                'is_active'  => true,
                'password'   => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('users')->insert($batchUsers);

        $insertedUsers = User::where('nip_nis', 'like', "P{$uniqueSuffix}%")
            ->orderBy('nip_nis')
            ->get();
        foreach ($insertedUsers as $u) {
            $this->trackUser($u);
        }

        // 1. Uji data kurang dari 35 siswa (20 siswa: index 0..19)
        $kelas20 = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'K20-' . $uniqueSuffix,
        ]));
        $sk20 = [];
        for ($i = 0; $i < 20; $i++) {
            $sk20[] = [
                'siswa_id'        => $insertedUsers[$i]->id,
                'kelas_id'        => $kelas20->id,
                'tahun_ajaran_id' => $this->ta->id,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }
        DB::table('siswa_kelas')->insert($sk20);
        foreach (SiswaKelas::where('kelas_id', $kelas20->id)->get() as $sk) {
            $this->trackSiswaKelas($sk);
        }

        $res20 = $this->get(route('admin.laporan.absensi', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelas20->id,
        ]));
        $res20->assertStatus(200);
        $paginator20 = $res20->viewData('dataLaporan')['rekap'];
        $this->assertEquals(20, $paginator20->total());
        $this->assertEquals(20, $paginator20->count());
        $this->assertEquals(1, $paginator20->lastPage());
        $this->assertFalse($paginator20->hasPages());
        $res20->assertSee('Menampilkan <span class="fw-semibold">1</span> sampai <span class="fw-semibold">20</span> dari <span class="fw-semibold">20</span> siswa', false);

        // 2. Uji data tepat 35 siswa (index 20..54, habis terbagi, tidak membuat halaman kedua kosong)
        $kelas35 = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'K35-' . $uniqueSuffix,
        ]));
        $sk35 = [];
        for ($i = 20; $i < 55; $i++) {
            $sk35[] = [
                'siswa_id'        => $insertedUsers[$i]->id,
                'kelas_id'        => $kelas35->id,
                'tahun_ajaran_id' => $this->ta->id,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }
        DB::table('siswa_kelas')->insert($sk35);
        foreach (SiswaKelas::where('kelas_id', $kelas35->id)->get() as $sk) {
            $this->trackSiswaKelas($sk);
        }

        $res35 = $this->get(route('admin.laporan.absensi', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelas35->id,
        ]));
        $res35->assertStatus(200);
        $paginator35 = $res35->viewData('dataLaporan')['rekap'];
        $this->assertEquals(35, $paginator35->total());
        $this->assertEquals(35, $paginator35->count());
        $this->assertEquals(1, $paginator35->lastPage());
        $this->assertFalse($paginator35->hasPages());
        $res35->assertSee('Menampilkan <span class="fw-semibold">1</span> sampai <span class="fw-semibold">35</span> dari <span class="fw-semibold">35</span> siswa', false);

        // 3. Uji data 50 siswa (index 55..104, menghasilkan 35 + 15 pada 2 halaman)
        $kelas50 = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'K50-' . $uniqueSuffix,
        ]));
        $sk50 = [];
        for ($i = 55; $i < 105; $i++) {
            $sk50[] = [
                'siswa_id'        => $insertedUsers[$i]->id,
                'kelas_id'        => $kelas50->id,
                'tahun_ajaran_id' => $this->ta->id,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }
        DB::table('siswa_kelas')->insert($sk50);
        foreach (SiswaKelas::where('kelas_id', $kelas50->id)->get() as $sk) {
            $this->trackSiswaKelas($sk);
        }

        // Buat KBM terkonfirmasi untuk kelas 50 untuk menguji akurasi data absensi per siswa di tiap halaman
        $pengajaran50 = $this->trackPengajaran(Pengajaran::create([
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $this->pengajaran1->mata_pelajaran_id,
            'kelas_id'          => $kelas50->id,
            'tahun_ajaran_id'   => $this->ta->id,
        ]));

        $jadwal50 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaran50->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => '2024-07-25',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '09:00:00',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Siswa index 55 (halaman 1) Hadir
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal50->id,
            'siswa_id'            => $insertedUsers[55]->id,
            'status'              => 'hadir',
        ]));

        // Siswa index 90 (55 + 35 = index 90, yaitu siswa pertama di halaman 2) Sakit
        $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal50->id,
            'siswa_id'            => $insertedUsers[90]->id,
            'status'              => 'sakit',
        ]));

        // Halaman 1 (50 siswa -> 35 siswa)
        $res50P1 = $this->get(route('admin.laporan.absensi', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelas50->id,
            'page'            => 1,
        ]));
        $res50P1->assertStatus(200);
        $paginator50P1 = $res50P1->viewData('dataLaporan')['rekap'];
        $this->assertEquals(50, $paginator50P1->total());
        $this->assertEquals(35, $paginator50P1->count());
        $this->assertEquals(1, $paginator50P1->firstItem());
        $this->assertEquals(35, $paginator50P1->lastItem());
        $this->assertEquals(2, $paginator50P1->lastPage());
        $this->assertTrue($paginator50P1->hasPages());
        $res50P1->assertSee('Menampilkan <span class="fw-semibold">1</span> sampai <span class="fw-semibold">35</span> dari <span class="fw-semibold">50</span> siswa', false);

        // Verifikasi keakuratan statistik absensi siswa halaman 1
        $rowSiswaH1 = collect($paginator50P1->items())->firstWhere('siswa.id', $insertedUsers[55]->id);
        $this->assertNotNull($rowSiswaH1);
        $this->assertEquals(1, $rowSiswaH1['hadir']);
        $this->assertEquals(0, $rowSiswaH1['sakit']);
        $this->assertEquals(100.0, $rowSiswaH1['persentase']);

        // Halaman 2 (50 siswa -> 15 siswa)
        $res50P2 = $this->get(route('admin.laporan.absensi', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelas50->id,
            'page'            => 2,
        ]));
        $res50P2->assertStatus(200);
        $paginator50P2 = $res50P2->viewData('dataLaporan')['rekap'];
        $this->assertEquals(50, $paginator50P2->total());
        $this->assertEquals(15, $paginator50P2->count());
        $this->assertEquals(36, $paginator50P2->firstItem());
        $this->assertEquals(50, $paginator50P2->lastItem());
        $res50P2->assertSee('Menampilkan <span class="fw-semibold">36</span> sampai <span class="fw-semibold">50</span> dari <span class="fw-semibold">50</span> siswa', false);

        // Verifikasi keakuratan statistik absensi siswa halaman 2
        $rowSiswaH2 = collect($paginator50P2->items())->firstWhere('siswa.id', $insertedUsers[90]->id);
        $this->assertNotNull($rowSiswaH2);
        $this->assertEquals(0, $rowSiswaH2['hadir']);
        $this->assertEquals(1, $rowSiswaH2['sakit']);
        $this->assertEquals(0.0, $rowSiswaH2['persentase']);

        // Pastikan tidak ada data duplikat atau terlewat antarhalaman
        $idsP1 = collect($paginator50P1->items())->pluck('siswa.id')->all();
        $idsP2 = collect($paginator50P2->items())->pluck('siswa.id')->all();
        $this->assertEmpty(array_intersect($idsP1, $idsP2), 'Halaman 1 dan 2 tidak boleh memiliki siswa duplikat');
        $allIds50 = array_merge($idsP1, $idsP2);
        $this->assertCount(50, $allIds50);
        $this->assertCount(50, array_unique($allIds50));

        // 4. Uji data 80 siswa (menghasilkan 35 + 35 + 10 pada 3 halaman) dengan pembuktian query database-level
        $kelas80 = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'K80-' . $uniqueSuffix,
        ]));
        $sk80 = [];
        for ($i = 105; $i < 185; $i++) {
            $sk80[] = [
                'siswa_id'        => $insertedUsers[$i]->id,
                'kelas_id'        => $kelas80->id,
                'tahun_ajaran_id' => $this->ta->id,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }
        DB::table('siswa_kelas')->insert($sk80);
        foreach (SiswaKelas::where('kelas_id', $kelas80->id)->get() as $sk) {
            $this->trackSiswaKelas($sk);
        }

        // Halaman 1: verifikasi query limit 35 offset 0
        DB::flushQueryLog();
        DB::enableQueryLog();

        $res80P1 = $this->get(route('admin.laporan.absensi', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelas80->id,
            'page'            => 1,
        ]));
        $queriesP1 = DB::getQueryLog();
        DB::disableQueryLog();

        $paginator80P1 = $res80P1->viewData('dataLaporan')['rekap'];
        $this->assertEquals(35, $paginator80P1->count());
        $this->assertEquals(3, $paginator80P1->lastPage());

        $userQueryP1 = collect($queriesP1)->first(fn($q) => str_contains(strtolower($q['query']), 'from `users`') && str_contains(strtolower($q['query']), 'limit 35 offset 0'));
        $this->assertNotNull($userQueryP1, 'Database query pada halaman 1 wajib menggunakan LIMIT 35 OFFSET 0');

        // Halaman 2: verifikasi query limit 35 offset 35
        DB::flushQueryLog();
        DB::enableQueryLog();

        $res80P2 = $this->get(route('admin.laporan.absensi', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelas80->id,
            'page'            => 2,
        ]));
        $queriesP2 = DB::getQueryLog();
        DB::disableQueryLog();

        $paginator80P2 = $res80P2->viewData('dataLaporan')['rekap'];
        $this->assertEquals(35, $paginator80P2->count());
        $this->assertEquals(36, $paginator80P2->firstItem());
        $this->assertEquals(70, $paginator80P2->lastItem());

        $userQueryP2 = collect($queriesP2)->first(fn($q) => str_contains(strtolower($q['query']), 'from `users`') && str_contains(strtolower($q['query']), 'limit 35 offset 35'));
        $this->assertNotNull($userQueryP2, 'Database query pada halaman 2 wajib menggunakan LIMIT 35 OFFSET 35');

        // Halaman 3: verifikasi query limit 35 offset 70
        DB::flushQueryLog();
        DB::enableQueryLog();

        $res80P3 = $this->get(route('admin.laporan.absensi', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelas80->id,
            'page'            => 3,
        ]));
        $queriesP3 = DB::getQueryLog();
        DB::disableQueryLog();

        $paginator80P3 = $res80P3->viewData('dataLaporan')['rekap'];
        $this->assertEquals(10, $paginator80P3->count());
        $this->assertEquals(71, $paginator80P3->firstItem());
        $this->assertEquals(80, $paginator80P3->lastItem());
        $res80P3->assertSee('Menampilkan <span class="fw-semibold">71</span> sampai <span class="fw-semibold">80</span> dari <span class="fw-semibold">80</span> siswa', false);

        $userQueryP3 = collect($queriesP3)->first(fn($q) => str_contains(strtolower($q['query']), 'from `users`') && str_contains(strtolower($q['query']), 'limit 35 offset 70'));
        $this->assertNotNull($userQueryP3, 'Database query pada halaman 3 wajib menggunakan LIMIT 35 OFFSET 70');

        // 5. Query string filter tetap dipertahankan saat berpindah halaman
        $filterParams = [
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelas50->id,
            'mata_pelajaran_id' => $this->pengajaran1->mata_pelajaran_id,
            'tanggal_mulai'     => '2024-07-01',
            'tanggal_selesai'   => '2024-07-31',
            'page'              => 2,
        ];
        $resFilterP2 = $this->get(route('admin.laporan.absensi', $filterParams));
        $resFilterP2->assertStatus(200);
        $paginatorFilterP2 = $resFilterP2->viewData('dataLaporan')['rekap'];
        $paginationLinks = (string) $paginatorFilterP2->withQueryString()->links('pagination::bootstrap-5');
        $this->assertStringContainsString('kelas_id=' . $kelas50->id, $paginationLinks);
        $this->assertStringContainsString('mata_pelajaran_id=' . $this->pengajaran1->mata_pelajaran_id, $paginationLinks);
        $this->assertStringContainsString('tanggal_mulai=2024-07-01', $paginationLinks);
        $this->assertStringContainsString('tanggal_selesai=2024-07-31', $paginationLinks);

        // 6. Ekspor PDF dan Excel tetap lengkap (50 siswa, tidak terpotong 35 oleh pagination)
        $laporanService = app(LaporanService::class);
        $fullRekap50 = $laporanService->getRekapAbsensi($this->ta->id, $kelas50->id);
        $this->assertCount(50, $fullRekap50['rekap']);

        $resPdf50 = $this->get(route('admin.laporan.absensi.pdf', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelas50->id,
            'page'            => 2,
        ]));
        $resPdf50->assertStatus(200);
        $this->assertEquals('application/pdf', $resPdf50->headers->get('Content-Type'));

        $resExcel50 = $this->get(route('admin.laporan.absensi.excel', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelas50->id,
            'page'            => 2,
        ]));
        $resExcel50->assertStatus(200);
        $this->assertStringContainsString('.xlsx', $resExcel50->headers->get('Content-Disposition') ?? '');

        // 7. Ekspor PDF dan Excel untuk 80 siswa tetap lengkap (tidak terpotong 35)
        $fullRekap80 = $laporanService->getRekapAbsensi($this->ta->id, $kelas80->id);
        $this->assertCount(80, $fullRekap80['rekap']);

        $resPdf80 = $this->get(route('admin.laporan.absensi.pdf', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelas80->id,
            'page'            => 3,
        ]));
        $resPdf80->assertStatus(200);
        $this->assertEquals('application/pdf', $resPdf80->headers->get('Content-Type'));

        $resExcel80 = $this->get(route('admin.laporan.absensi.excel', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelas80->id,
            'page'            => 3,
        ]));
        $resExcel80->assertStatus(200);
        $this->assertStringContainsString('.xlsx', $resExcel80->headers->get('Content-Disposition') ?? '');
    }

    public function test_sorting_guru_and_admin_consistency_and_student_tie_breaker(): void
    {
        // 1. Sorting Guru: konsisten untuk tanggal dan jam sama
        // Buat 2 pengajaran berbeda milik Guru 1 agar tidak melanggar unique constraint (pengajaran_id, tanggal, jam_mulai)
        $kelasA = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'SORT-A-' . substr(uniqid(), -4),
        ]));
        $kelasB = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'SORT-B-' . substr(uniqid(), -4),
        ]));

        $pengajaranA = $this->trackPengajaran(Pengajaran::create([
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $this->pengajaran1->mata_pelajaran_id,
            'kelas_id'          => $kelasA->id,
            'tahun_ajaran_id'   => $this->ta->id,
        ]));
        $pengajaranB = $this->trackPengajaran(Pengajaran::create([
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $this->pengajaran1->mata_pelajaran_id,
            'kelas_id'          => $kelasB->id,
            'tahun_ajaran_id'   => $this->ta->id,
        ]));

        $j1 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranA->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => '2024-08-10',
            'jam_mulai'         => '09:00:00',
            'jam_selesai'       => '10:00:00',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $j2 = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranB->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => '2024-08-10',
            'jam_mulai'         => '09:00:00',
            'jam_selesai'       => '10:00:00',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $this->assertGreaterThan($j1->id, $j2->id);

        // Guru Absensi Index: j2 harus muncul sebelum j1 karena tie-breaker id DESC
        $resGuru = $this->actingAs($this->guru1)->get(route('guru.absensi.index', [
            'tanggal' => '2024-08-10',
        ]));
        $resGuru->assertStatus(200);
        $jadwalGuruItems = collect($resGuru->viewData('jadwalList')->items());
        $idxJ1Guru = $jadwalGuruItems->search(fn($item) => $item->id === $j1->id);
        $idxJ2Guru = $jadwalGuruItems->search(fn($item) => $item->id === $j2->id);
        $this->assertNotFalse($idxJ1Guru);
        $this->assertNotFalse($idxJ2Guru);
        $this->assertLessThan($idxJ1Guru, $idxJ2Guru, 'Pertemuan j2 (id lebih besar) harus muncul lebih dulu dari j1 pada Guru');

        // 2. Sorting Admin: konsisten untuk tanggal dan jam sama
        // Admin Jadwal Index: j2 harus muncul sebelum j1 karena tie-breaker id DESC
        $resAdmin = $this->actingAs($this->admin)->get(route('admin.jadwal.index', [
            'tanggal' => '2024-08-10',
        ]));
        $resAdmin->assertStatus(200);
        $jadwalAdminItems = collect($resAdmin->viewData('jadwalList')->items());
        $idxJ1Admin = $jadwalAdminItems->search(fn($item) => $item->id === $j1->id);
        $idxJ2Admin = $jadwalAdminItems->search(fn($item) => $item->id === $j2->id);
        $this->assertNotFalse($idxJ1Admin);
        $this->assertNotFalse($idxJ2Admin);
        $this->assertLessThan($idxJ1Admin, $idxJ2Admin, 'Pertemuan j2 (id lebih besar) harus muncul lebih dulu dari j1 pada Admin');

        // 3. Tie-breaker Siswa konsisten untuk nama yang sama
        $kelasTie = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'TIE-' . substr(uniqid(), -4),
        ]));

        $siswaZakyB = $this->trackUser(User::create([
            'nip_nis'   => 'TIE002',
            'name'      => 'Ahmad Kembar',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]));

        $siswaZakyA = $this->trackUser(User::create([
            'nip_nis'   => 'TIE001',
            'name'      => 'Ahmad Kembar',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]));

        $this->trackSiswaKelas(SiswaKelas::create([
            'siswa_id'        => $siswaZakyB->id,
            'kelas_id'        => $kelasTie->id,
            'tahun_ajaran_id' => $this->ta->id,
        ]));
        $this->trackSiswaKelas(SiswaKelas::create([
            'siswa_id'        => $siswaZakyA->id,
            'kelas_id'        => $kelasTie->id,
            'tahun_ajaran_id' => $this->ta->id,
        ]));

        $laporanService = app(LaporanService::class);
        $rekapTie = $laporanService->getRekapAbsensi($this->ta->id, $kelasTie->id);
        $rekapTieSiswa = collect($rekapTie['rekap'])->pluck('siswa.nip_nis')->all();
        $this->assertEquals(['TIE001', 'TIE002'], $rekapTieSiswa, 'Siswa dengan nama sama harus terurut konsisten berdasarkan NIS');

        // 4. Guru Pagination kosong tetap mempertahankan query string
        $this->withoutActiveTahunAjaran(function () {
            $resEmptyGuru = $this->actingAs($this->guru1)->get(route('guru.absensi.index', [
                'tanggal'       => '2024-08-10',
                'pengajaran_id' => 9999,
            ]));
            $resEmptyGuru->assertStatus(200);
            $jadwalList = $resEmptyGuru->viewData('jadwalList');
            $this->assertEquals(0, $jadwalList->total());
            $queryUrl = $jadwalList->url(1);
            $this->assertStringContainsString('tanggal=2024-08-10', $queryUrl);
            $this->assertStringContainsString('pengajaran_id=9999', $queryUrl);
        });
    }

    public function test_date_query_optimization_produces_identical_results(): void
    {
        // Pastikan query optimasi dengan where('tanggal', ...) menghasilkan hasil identik 100%
        // dibandingkan query legasi whereDate('tanggal', ...)
        $today = now()->toDateString();

        // 1. Perbandingan batas hari ini (<= today)
        $idsWhereDateToday = JadwalPertemuan::where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
            ->whereDate('tanggal', '<=', $today)
            ->pluck('id')
            ->toArray();
        $idsWhereDirectToday = JadwalPertemuan::where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
            ->where('tanggal', '<=', $today)
            ->pluck('id')
            ->toArray();
        $this->assertEquals($idsWhereDateToday, $idsWhereDirectToday, 'Filter batas hari ini harus 100% identik');

        // 2. Perbandingan rentang tanggal spesifik
        $tMulai = '2024-07-01';
        $tSelesai = '2024-07-31';
        $idsWhereDateRange = JadwalPertemuan::where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
            ->whereDate('tanggal', '>=', $tMulai)
            ->whereDate('tanggal', '<=', $tSelesai)
            ->pluck('id')
            ->toArray();
        $idsWhereDirectRange = JadwalPertemuan::where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
            ->where('tanggal', '>=', $tMulai)
            ->where('tanggal', '<=', $tSelesai)
            ->pluck('id')
            ->toArray();
        $this->assertEquals($idsWhereDateRange, $idsWhereDirectRange, 'Filter rentang tanggal harus 100% identik');

        // 3. Perbandingan tanggal tunggal (equality)
        $tExact = '2024-07-15';
        $idsWhereDateExact = JadwalPertemuan::whereDate('tanggal', $tExact)->pluck('id')->toArray();
        $idsWhereDirectExact = JadwalPertemuan::where('tanggal', $tExact)->pluck('id')->toArray();
        $this->assertEquals($idsWhereDateExact, $idsWhereDirectExact, 'Filter tanggal tunggal harus 100% identik');
    }
}
