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

    protected function trackMapel(MataPelajaran $m): MataPelajaran
    {
        $this->createdMapelIds[] = $m->id;
        return $m;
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
        $this->savedTahunAjaranStatuses = TahunAjaran::pluck('is_aktif', 'id')->toArray();

        try {
            TahunAjaran::query()->update(['is_aktif' => false]);
            $callback();
        } finally {
            $this->restoreTahunAjaranStatuses();
        }
    }

    protected function restoreTahunAjaranStatuses(): void
    {
        if (!empty($this->savedTahunAjaranStatuses)) {
            foreach ($this->savedTahunAjaranStatuses as $id => $isAktif) {
                TahunAjaran::where('id', $id)->update(['is_aktif' => $isAktif]);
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

        $pola = PolaJadwal::where('pengajaran_id', $this->pengajaran1->id)->where('hari', 'senin')->first();
        if ($pola) {
            $this->trackPola($pola);
        }

        // Verifikasi jadwal pertemuan otomatis terbentuk
        $generated = JadwalPertemuan::where('pengajaran_id', $this->pengajaran1->id)
            ->where('is_generated', true)
            ->get();

        $this->assertGreaterThan(0, $generated->count());
        foreach ($generated as $g) {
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

        $kelasLain = Kelas::where('id', '!=', $this->pengajaran1->kelas_id)->first();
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
                'kode_pelajaran' => 'MPL-T-' . rand(100, 999),
                'nama_pelajaran' => 'Mapel Pengujian Unik',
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

        $kelasLain = Kelas::where('id', '!=', $this->pengajaran1->kelas_id)->first();
        $mapelLain = MataPelajaran::where('id', '!=', $this->pengajaran1->mata_pelajaran_id)->first();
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
        $database = 'elearning_test';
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

        $kelasLain = Kelas::where('id', '!=', $this->pengajaran1->kelas_id)->first();
        $guruLain = User::where('role', 'guru')->where('id', '!=', $this->pengajaran1->guru_id)->first();
        $mapelLain = MataPelajaran::where('id', '!=', $this->pengajaran1->mata_pelajaran_id)->first();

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

        $kelasLain = Kelas::where('id', '!=', $this->pengajaran1->kelas_id)->first();
        $guruLain = User::where('role', 'guru')->where('id', '!=', $this->pengajaran1->guru_id)->first();
        $mapelLain = MataPelajaran::where('id', '!=', $this->pengajaran1->mata_pelajaran_id)->first();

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

        $kelasLain = Kelas::where('id', '!=', $this->pengajaran1->kelas_id)->first();
        $guruLain = User::where('role', 'guru')->where('id', '!=', $this->pengajaran1->guru_id)->first();
        $mapelLain = MataPelajaran::where('id', '!=', $this->pengajaran1->mata_pelajaran_id)->first();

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

        $kelasLain = Kelas::where('id', '!=', $this->pengajaran1->kelas_id)->first();
        $guruLain = User::where('role', 'guru')->where('id', '!=', $this->pengajaran1->guru_id)->first();
        $mapelLain = MataPelajaran::where('id', '!=', $this->pengajaran1->mata_pelajaran_id)->first();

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
}
