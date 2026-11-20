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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class JadwalPelajaranTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $guru1;
    private User $guru2;
    private User $siswa1;
    private User $siswa2;
    private TahunAjaran $ta;
    private Kelas $kelasA;
    private MataPelajaran $mapel1;
    private Pengajaran $pengajaran1;

    // Tracking array untuk pencatatan ID record yang dibuat saat pengujian,
    // mencegah cleanup global yang menghapus data lain / data seeder.
    protected array $createdPolaIds = [];
    protected array $createdJadwalIds = [];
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
        $this->siswa2 = User::where('nip_nis', '20240002')->first();
        $this->ta     = TahunAjaran::where('is_aktif', true)->first();

        $this->pengajaran1 = Pengajaran::where('guru_id', $this->guru1->id)->first();
        $this->kelasA      = $this->pengajaran1->kelas;
        $this->mapel1      = $this->pengajaran1->mataPelajaran;
    }

    protected function tearDown(): void
    {
        // Cleanup aman berbasis ID record yang dibuat selama test berlangsung
        if (!empty($this->createdSiswaKelasIds)) {
            SiswaKelas::whereIn('id', $this->createdSiswaKelasIds)->delete();
            $this->createdSiswaKelasIds = [];
        }
        if (!empty($this->createdPolaIds)) {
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

        // Pulihkan status tahun ajaran jika ada pengujian yang menyimpannya
        $this->restoreTahunAjaranStatuses();

        if (!empty($this->createdTahunAjaranIds)) {
            TahunAjaran::withTrashed()->whereIn('id', $this->createdTahunAjaranIds)->forceDelete();
            $this->createdTahunAjaranIds = [];
        }

        parent::tearDown();
    }

    // Helper methods untuk mencatat ID record uji
    protected function trackPola(PolaJadwal $pola): PolaJadwal
    {
        $this->createdPolaIds[] = $pola->id;
        return $pola;
    }

    protected function trackJadwal(JadwalPertemuan $jadwal): JadwalPertemuan
    {
        $this->createdJadwalIds[] = $jadwal->id;
        return $jadwal;
    }

    protected function trackUser(User $user): User
    {
        $this->createdUserIds[] = $user->id;
        return $user;
    }

    protected function trackKelas(Kelas $kelas): Kelas
    {
        $this->createdKelasIds[] = $kelas->id;
        return $kelas;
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

    /**
     * Jalankan closure dengan seluruh status tahun ajaran dinonaktifkan sementara,
     * lalu pulihkan seluruh record ke status is_aktif aslinya secara presisi.
     */
    protected function withoutActiveTahunAjaran(callable $callback): void
    {
        // 1. Simpan snapshot status awal seluruh record tahun ajaran yang ada
        $this->savedTahunAjaranStatuses = TahunAjaran::pluck('is_aktif', 'id')->toArray();

        try {
            // 2. Nonaktifkan seluruh tahun ajaran
            TahunAjaran::query()->update(['is_aktif' => false]);

            // 3. Eksekusi callback pengujian
            $callback();
        } finally {
            // 4. Pulihkan setiap record sesuai status aslinya
            $this->restoreTahunAjaranStatuses();
        }
    }

    /**
     * Pulihkan status is_aktif tahun ajaran sesuai snapshot yang tersimpan.
     */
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
    // 1. OTENTIKASI & OTORISASI ROLE
    // ==========================================

    public function test_guest_cannot_access_jadwal_siswa(): void
    {
        $response = $this->get(route('siswa.jadwal.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_jadwal_guru(): void
    {
        $response = $this->get(route('guru.jadwal.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_wrong_role_cannot_access_other_role_jadwal(): void
    {
        // Siswa tidak bisa akses jadwal guru (403)
        $responseSiswa = $this->actingAs($this->siswa1)->get(route('guru.jadwal.index'));
        $responseSiswa->assertStatus(403);

        // Guru tidak bisa akses jadwal siswa (403)
        $responseGuru = $this->actingAs($this->guru1)->get(route('siswa.jadwal.index'));
        $responseGuru->assertStatus(403);

        // Admin tidak bisa akses jadwal siswa langsung (role guard: 403)
        $responseAdmin = $this->actingAs($this->admin)->get(route('siswa.jadwal.index'));
        $responseAdmin->assertStatus(403);
    }

    // ==========================================
    // 2. JADWAL PELAJARAN SISWA
    // ==========================================

    public function test_siswa_can_view_jadwal_pelajaran_of_own_class(): void
    {
        // Buat pola jadwal mingguan dengan tanggal dinamis yang sedang aktif
        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'senin',
            'jam_mulai'       => '07:30',
            'jam_selesai'     => '09:00',
            'tanggal_mulai'   => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(60)->toDateString(),
        ]));

        $response = $this->actingAs($this->siswa1)->get(route('siswa.jadwal.index'));
        $response->assertStatus(200);

        // Memastikan informasi utama jadwal tertampil
        $response->assertSee('Jadwal Pelajaran Siswa');
        $response->assertSee($this->kelasA->nama);
        $response->assertSee('Senin');
        $response->assertSee('07:30');
        $response->assertSee('09:00');
        $response->assertSee($this->mapel1->nama);
        $response->assertSee($this->guru1->name);
    }

    public function test_siswa_cannot_see_jadwal_of_other_class_via_parameter_tampering(): void
    {
        // 1. Buat jadwal untuk kelas A
        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'senin',
            'jam_mulai'       => '07:30',
            'jam_selesai'     => '09:00',
            'tanggal_mulai'   => today()->subDays(5)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
        ]));

        // 2. Buat kelas B dan pengajaran di kelas B
        $kelasB = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'KELAS_TEST_B',
        ]));

        $mapelB = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MP_B_' . substr(uniqid(), -6),
            'nama'            => 'Mata Pelajaran Rahasia Kelas B',
        ]));

        $pengajaranB = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelasB->id,
            'guru_id'           => $this->guru2->id,
            'mata_pelajaran_id' => $mapelB->id,
        ]));

        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $pengajaranB->id,
            'hari'            => 'selasa',
            'jam_mulai'       => '10:00',
            'jam_selesai'     => '11:30',
            'tanggal_mulai'   => today()->subDays(5)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
        ]));

        // 3. Siswa 1 mencoba memanipulasi parameter query ?kelas_id=kelasB
        $response = $this->actingAs($this->siswa1)->get(route('siswa.jadwal.index', ['kelas_id' => $kelasB->id]));
        $response->assertStatus(200);

        // Siswa 1 tetap hanya melihat jadwal kelasnya sendiri
        $response->assertSee($this->mapel1->nama);
        $response->assertDontSee('Mata Pelajaran Rahasia Kelas B');
    }

    public function test_siswa_without_active_class_sees_empty_state(): void
    {
        $siswaTanpaKelas = $this->trackUser(User::create([
            'nip_nis'   => 'SISWA_TEST_99',
            'name'      => 'Siswa Belum Ada Kelas',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]));

        $response = $this->actingAs($siswaTanpaKelas)->get(route('siswa.jadwal.index'));
        $response->assertStatus(200);
        $response->assertSee('Anda Belum Terdaftar di Kelas Aktif');
    }

    // ==========================================
    // 3. JADWAL MENGAJAR GURU
    // ==========================================

    public function test_guru_can_view_jadwal_mengajar_of_own_teaching(): void
    {
        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'rabu',
            'jam_mulai'       => '08:00',
            'jam_selesai'     => '09:30',
            'tanggal_mulai'   => today()->subDays(5)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
        ]));

        $response = $this->actingAs($this->guru1)->get(route('guru.jadwal.index'));
        $response->assertStatus(200);

        // Memastikan komponen jadwal mengajar guru tertampil
        $response->assertSee('Jadwal Mengajar Guru');
        $response->assertSee('Rabu');
        $response->assertSee('08:00');
        $response->assertSee('09:30');
        $response->assertSee($this->mapel1->nama);
        $response->assertSee($this->kelasA->nama);
    }

    public function test_guru_cannot_see_jadwal_of_other_guru(): void
    {
        // Guru 1 mengajar Mapel 1
        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'senin',
            'jam_mulai'       => '07:30',
            'jam_selesai'     => '09:00',
            'tanggal_mulai'   => today()->subDays(5)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
        ]));

        // Buat pengajaran khusus Guru 2
        $mapelGuru2 = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MP_G2_' . substr(uniqid(), -6),
            'nama'            => 'Mata Pelajaran Khusus Guru 2',
        ]));

        $pengajaranGuru2 = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $this->kelasA->id,
            'guru_id'           => $this->guru2->id,
            'mata_pelajaran_id' => $mapelGuru2->id,
        ]));

        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $pengajaranGuru2->id,
            'hari'            => 'kamis',
            'jam_mulai'       => '13:00',
            'jam_selesai'     => '14:30',
            'tanggal_mulai'   => today()->subDays(5)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
        ]));

        // Guru 1 membuka jadwal mengajar dan mencoba injeksi ?guru_id=guru2
        $response = $this->actingAs($this->guru1)->get(route('guru.jadwal.index', ['guru_id' => $this->guru2->id]));
        $response->assertStatus(200);

        // Guru 1 hanya melihat jadwalnya sendiri
        $response->assertSee($this->mapel1->nama);
        $response->assertDontSee('Mata Pelajaran Khusus Guru 2');
    }

    public function test_empty_state_displayed_when_no_jadwal_available(): void
    {
        // Buat rombel kelas baru yang belum memiliki jadwal apapun
        $kelasKosong = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'KELAS_KOSONG_' . uniqid(),
        ]));

        $siswaKosong = $this->trackUser(User::create([
            'nip_nis'   => 'SISWA_EMPTY_99',
            'name'      => 'Siswa Rombel Tanpa Jadwal',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]));

        $this->trackSiswaKelas(SiswaKelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelasKosong->id,
            'siswa_id'        => $siswaKosong->id,
        ]));

        $responseSiswa = $this->actingAs($siswaKosong)->get(route('siswa.jadwal.index'));
        $responseSiswa->assertStatus(200);
        $responseSiswa->assertSee('Belum Ada Jadwal Pelajaran');

        // Guru baru tanpa jadwal penugasan
        $guruBaru = $this->trackUser(User::create([
            'nip_nis'   => 'GURU_TEST_99',
            'name'      => 'Guru Baru Belum Terjadwal',
            'password'  => bcrypt('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]));

        $responseGuru = $this->actingAs($guruBaru)->get(route('guru.jadwal.index'));
        $responseGuru->assertStatus(200);
        $responseGuru->assertSee('Belum Ada Jadwal Mengajar');
    }

    // ==========================================
    // 4. FILTER TANGGAL BERLAKU POLA JADWAL (DINAMIS)
    // ==========================================

    public function test_jadwal_only_displays_currently_active_period(): void
    {
        // 1. Jadwal Sedang Berlaku (tanggal_mulai <= today dan tanggal_selesai >= today)
        $mapelAktif = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MP_AKT_' . substr(uniqid(), -6),
            'nama'            => 'Pelajaran Aktif Periode Ini',
        ]));
        $pengajaranAktif = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $this->kelasA->id,
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $mapelAktif->id,
        ]));
        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $pengajaranAktif->id,
            'hari'            => 'senin',
            'jam_mulai'       => '07:30',
            'jam_selesai'     => '09:00',
            'tanggal_mulai'   => today()->subDays(10)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
        ]));

        // 2. Jadwal Belum Mulai (tanggal_mulai > today)
        $mapelMasaDepan = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MP_FUT_' . substr(uniqid(), -6),
            'nama'            => 'Pelajaran Masa Depan Belum Mulai',
        ]));
        $pengajaranMasaDepan = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $this->kelasA->id,
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $mapelMasaDepan->id,
        ]));
        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $pengajaranMasaDepan->id,
            'hari'            => 'selasa',
            'jam_mulai'       => '09:15',
            'jam_selesai'     => '10:45',
            'tanggal_mulai'   => today()->addDays(5)->toDateString(),
            'tanggal_selesai' => today()->addDays(60)->toDateString(),
        ]));

        // 3. Jadwal Sudah Berakhir (tanggal_selesai < today)
        $mapelKadaluwarsa = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MP_PAS_' . substr(uniqid(), -6),
            'nama'            => 'Pelajaran Kadaluwarsa Sudah Selesai',
        ]));
        $pengajaranKadaluwarsa = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $this->kelasA->id,
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $mapelKadaluwarsa->id,
        ]));
        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $pengajaranKadaluwarsa->id,
            'hari'            => 'rabu',
            'jam_mulai'       => '11:00',
            'jam_selesai'     => '12:30',
            'tanggal_mulai'   => today()->subDays(60)->toDateString(),
            'tanggal_selesai' => today()->subDays(5)->toDateString(),
        ]));

        // Verifikasi dari sisi Siswa
        $resSiswa = $this->actingAs($this->siswa1)->get(route('siswa.jadwal.index'));
        $resSiswa->assertStatus(200);
        $resSiswa->assertSee('Pelajaran Aktif Periode Ini');
        $resSiswa->assertDontSee('Pelajaran Masa Depan Belum Mulai');
        $resSiswa->assertDontSee('Pelajaran Kadaluwarsa Sudah Selesai');

        // Verifikasi dari sisi Guru
        $resGuru = $this->actingAs($this->guru1)->get(route('guru.jadwal.index'));
        $resGuru->assertStatus(200);
        $resGuru->assertSee('Pelajaran Aktif Periode Ini');
        $resGuru->assertDontSee('Pelajaran Masa Depan Belum Mulai');
        $resGuru->assertDontSee('Pelajaran Kadaluwarsa Sudah Selesai');
    }

    // ==========================================
    // 5. ATURAN PENGELOLAAN ABSENSI (ADMIN VS GURU VS SISWA)
    // ==========================================

    public function test_pertemuan_absensi_can_only_be_created_by_admin(): void
    {
        $validTanggal = Carbon::parse($this->ta->tanggal_mulai)->addDays(15)->toDateString();

        // Admin membuat jadwal pertemuan absensi -> Berhasil (302 redirect)
        $resAdmin = $this->actingAs($this->admin)->post(route('admin.jadwal.store'), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 81,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
            'topik'         => 'Topik Admin Sah',
        ]);
        $resAdmin->assertRedirect();
        $this->assertDatabaseHas('jadwal_pertemuan', [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 81,
            'topik'         => 'Topik Admin Sah',
        ]);

        $createdJadwal = JadwalPertemuan::where('pengajaran_id', $this->pengajaran1->id)
            ->where('pertemuan_ke', 81)
            ->first();
        $this->trackJadwal($createdJadwal);

        // Guru TIDAK memiliki wewenang membuat jadwal pertemuan absensi (403)
        $resGuru = $this->actingAs($this->guru1)->post(route('admin.jadwal.store'), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 82,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
        ]);
        $resGuru->assertStatus(403);

        // Siswa TIDAK memiliki wewenang membuat jadwal pertemuan absensi (403)
        $resSiswa = $this->actingAs($this->siswa1)->post(route('admin.jadwal.store'), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 83,
            'tanggal'       => $validTanggal,
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
        ]);
        $resSiswa->assertStatus(403);
    }

    public function test_guru_can_only_fill_absensi_for_own_teaching_and_siswa_forbidden(): void
    {
        $jadwalPertemuan = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 91,
            'tanggal'       => today()->addDays(1)->toDateString(),
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '11:30',
            'topik'         => 'Pertemuan Hak Akses Absensi',
        ]));

        // 1. Guru pengampu sah dapat membuka form absensi (200)
        $resGuruSah = $this->actingAs($this->guru1)->get(route('guru.absensi.isi', $jadwalPertemuan));
        $resGuruSah->assertStatus(200);
        $resGuruSah->assertSee('Pertemuan Ke-91');

        // 2. Guru pengampu sah dapat menyimpan absensi
        $resSimpanSah = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwalPertemuan), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'hadir',
                    'keterangan' => 'Tepat waktu',
                ],
            ],
        ]);
        $resSimpanSah->assertRedirect();
        $this->assertDatabaseHas('absensi', [
            'jadwal_pertemuan_id' => $jadwalPertemuan->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
        ]);

        // 3. Guru lain yang bukan pengampu ditolak saat membuka form absensi (403)
        $resGuruLain = $this->actingAs($this->guru2)->get(route('guru.absensi.isi', $jadwalPertemuan));
        $resGuruLain->assertStatus(403);

        // 4. Guru lain ditolak saat mencoba menyimpan absensi jadwal orang lain
        $resSimpanLain = $this->actingAs($this->guru2)->post(route('guru.absensi.simpan', $jadwalPertemuan), [
            'absensi' => [
                $this->siswa1->id => ['status' => 'hadir'],
            ],
        ]);
        $resSimpanLain->assertStatus(403);

        // 5. Siswa dilarang keras mengakses form pengisian absensi guru (403)
        $resSiswaIsi = $this->actingAs($this->siswa1)->get(route('guru.absensi.isi', $jadwalPertemuan));
        $resSiswaIsi->assertStatus(403);

        // 6. Siswa dilarang keras mengirimkan data penyimpanan absensi guru (403)
        $resSiswaSimpan = $this->actingAs($this->siswa1)->post(route('guru.absensi.simpan', $jadwalPertemuan), [
            'absensi' => [
                $this->siswa1->id => ['status' => 'hadir'],
            ],
        ]);
        $resSiswaSimpan->assertStatus(403);

        // 7. Siswa hanya dapat melihat riwayat absensinya sendiri (200)
        $resSiswaRiwayat = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index'));
        $resSiswaRiwayat->assertStatus(200);
        $resSiswaRiwayat->assertSee('Riwayat Kehadiran Siswa');
    }

    // ==========================================
    // 6. FILTER PEMBATASAN TAHUN AJARAN AKTIF
    // ==========================================

    public function test_guru_does_not_see_jadwal_when_no_active_tahun_ajaran(): void
    {
        // 1. Buat mapel unik & pola jadwal untuk Guru 1 di TA aktif
        $mapelGuruKhusus = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MP_GK_' . substr(uniqid(), -6),
            'nama'            => 'Pelajaran Khusus Guru Uji',
        ]));

        $pengajaranGuruKhusus = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $this->kelasA->id,
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $mapelGuruKhusus->id,
        ]));

        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $pengajaranGuruKhusus->id,
            'hari'            => 'senin',
            'jam_mulai'       => '07:30',
            'jam_selesai'     => '09:00',
            'tanggal_mulai'   => today()->subDays(5)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
        ]));

        // 2. Eksekusi pengujian dengan seluruh status tahun ajaran dinonaktifkan sementara
        // dan dipulihkan secara otomatis ke kondisi awalnya
        $this->withoutActiveTahunAjaran(function () {
            $response = $this->actingAs($this->guru1)->get(route('guru.jadwal.index'));
            $response->assertStatus(200);

            // Menampilkan kondisi kosong khusus tahun ajaran aktif
            $response->assertSee('Tidak Ada Tahun Ajaran Aktif');
            $response->assertDontSee('Pelajaran Khusus Guru Uji');
            $response->assertDontSee('Jadwal Mengajar Mingguan');

            // Statistik bernilai 0
            $response->assertViewHas('totalKelasDiajar', 0);
            $response->assertViewHas('totalSesiKeseluruhan', 0);
            $this->assertTrue($response->viewData('jadwalMingguan')->isEmpty());
        });
    }

    public function test_guru_does_not_see_pengajaran_of_inactive_or_different_tahun_ajaran(): void
    {
        // 1. Buat tahun ajaran lama yang tidak aktif
        $taLama = $this->trackTahunAjaran(TahunAjaran::create([
            'nama'            => '2019/2020',
            'semester'        => 'ganjil',
            'tanggal_mulai'   => today()->subYears(3)->toDateString(),
            'tanggal_selesai' => today()->subYears(2)->toDateString(),
            'is_aktif'        => false,
        ]));

        // Buat kelas & mapel di TA lama
        $kelasLama = $this->trackKelas(Kelas::create([
            'tahun_ajaran_id' => $taLama->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'KELAS_OLD_' . substr(uniqid(), -5),
        ]));

        $mapelLama = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $taLama->id,
            'kode'            => 'MP_OLD_' . substr(uniqid(), -6),
            'nama'            => 'Mapel Khusus TA Lama',
        ]));

        // Buat pengajaran di TA lama untuk Guru 1
        $pengajaranLama = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $taLama->id,
            'kelas_id'          => $kelasLama->id,
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $mapelLama->id,
        ]));

        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $pengajaranLama->id,
            'hari'            => 'senin',
            'jam_mulai'       => '07:30',
            'jam_selesai'     => '09:00',
            'tanggal_mulai'   => today()->subDays(5)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
        ]));

        // Buat juga jadwal di TA aktif saat ini
        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $this->pengajaran1->id,
            'hari'            => 'selasa',
            'jam_mulai'       => '09:00',
            'jam_selesai'     => '10:30',
            'tanggal_mulai'   => today()->subDays(5)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
        ]));

        $response = $this->actingAs($this->guru1)->get(route('guru.jadwal.index'));
        $response->assertStatus(200);

        // Hanya menampilkan mapel dari TA aktif
        $response->assertSee($this->mapel1->nama);
        $response->assertDontSee('Mapel Khusus TA Lama');
        $response->assertDontSee($kelasLama->nama);

        // Dropdown kelas tidak memuat kelas lama
        $kelasList = $response->viewData('kelasList');
        $this->assertFalse($kelasList->contains('id', $kelasLama->id));
    }

    public function test_siswa_does_not_see_jadwal_when_no_active_tahun_ajaran(): void
    {
        // 1. Buat mapel unik & pasang jadwal di kelas siswa pada TA aktif
        $mapelKhusus = $this->trackMapel(MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'MP_SP_' . substr(uniqid(), -6),
            'nama'            => 'Pelajaran Khusus Siswa Uji',
        ]));

        $pengajaranKhusus = $this->trackPengajaran(Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $this->kelasA->id,
            'guru_id'           => $this->guru1->id,
            'mata_pelajaran_id' => $mapelKhusus->id,
        ]));

        $this->trackPola(PolaJadwal::create([
            'pengajaran_id'   => $pengajaranKhusus->id,
            'hari'            => 'senin',
            'jam_mulai'       => '07:30',
            'jam_selesai'     => '09:00',
            'tanggal_mulai'   => today()->subDays(5)->toDateString(),
            'tanggal_selesai' => today()->addDays(30)->toDateString(),
        ]));

        // 2. Eksekusi pengujian dengan seluruh status tahun ajaran dinonaktifkan sementara
        // dan dipulihkan secara otomatis ke kondisi awalnya
        $this->withoutActiveTahunAjaran(function () {
            $response = $this->actingAs($this->siswa1)->get(route('siswa.jadwal.index'));
            $response->assertStatus(200);

            // Menampilkan kondisi kosong khusus
            $response->assertSee('Tidak Ada Tahun Ajaran Aktif');
            // Tidak menampilkan nama mapel atau jadwal pelajaran
            $response->assertDontSee('Pelajaran Khusus Siswa Uji');
            $response->assertDontSee('Jadwal Pelajaran Mingguan');

            // Data jadwal dan mapel kosong
            $this->assertTrue($response->viewData('jadwalMingguan')->isEmpty());
            $this->assertEquals(0, $response->viewData('totalMapel'));
        });
    }
}
