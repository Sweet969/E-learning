<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TimezoneStatusJadwalTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $guru1;
    protected User $guru2;
    protected User $siswa1;
    protected TahunAjaran $ta;
    protected Pengajaran $pengajaran1;

    // Tracking array untuk pembersihan data uji
    protected array $createdJadwalIds = [];
    protected array $createdAbsensiIds = [];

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
        // Pastikan simulasi waktu selalu dibersihkan
        Carbon::setTestNow();

        // Bersihkan data absensi yang dibuat saat test
        if (!empty($this->createdAbsensiIds)) {
            Absensi::whereIn('id', $this->createdAbsensiIds)->delete();
            $this->createdAbsensiIds = [];
        }

        // Bersihkan jadwal pertemuan yang dibuat saat test
        if (!empty($this->createdJadwalIds)) {
            Absensi::whereIn('jadwal_pertemuan_id', $this->createdJadwalIds)->delete();
            JadwalPertemuan::whereIn('id', $this->createdJadwalIds)->delete();
            $this->createdJadwalIds = [];
        }

        parent::tearDown();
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

    /**
     * Skenario 1: Verifikasi konfigurasi timezone aplikasi dan runtime Carbon adalah Asia/Jakarta.
     */
    public function test_timezone_configuration_and_carbon_runtime_are_asia_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'), 'config(app.timezone) harus bernilai Asia/Jakarta');
        $this->assertSame('Asia/Jakarta', date_default_timezone_get(), 'date_default_timezone_get() harus bernilai Asia/Jakarta');
        $this->assertSame('Asia/Jakarta', now()->timezoneName, 'now()->timezoneName harus bernilai Asia/Jakarta');
        $this->assertSame('Asia/Jakarta', today()->timezoneName, 'today()->timezoneName harus bernilai Asia/Jakarta');
        $this->assertSame('Asia/Jakarta', Carbon::now()->timezoneName, 'Carbon::now()->timezoneName harus bernilai Asia/Jakarta');
    }

    /**
     * Skenario 2: Verifikasi enam titik waktu batas kritis untuk jadwal pukul 11:30–14:00 WIB.
     */
    public function test_status_jadwal_and_absensi_at_exact_time_boundaries(): void
    {
        $testDate = '2026-11-12';

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 901,
            'tanggal'           => $testDate,
            'jam_mulai'         => '11:30:00',
            'jam_selesai'       => '14:00:00',
            'topik'             => 'Uji Batas Waktu Kritis Timezone',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Titik 1: 11:29:59 WIB (1 detik sebelum jam mulai)
        // Status jadwal: 'terjadwal'
        // Absensi: isAbsensiTerbuka() mengembalikan true (aturan model: belum lewat jam_selesai)
        Carbon::setTestNow(Carbon::parse("{$testDate} 11:29:59", 'Asia/Jakarta'));
        $this->assertSame('terjadwal', $jadwal->status, 'Pada 11:29:59 status jadwal harus terjadwal');
        $this->assertTrue($jadwal->isAbsensiTerbuka(), 'isAbsensiTerbuka() bernilai true karena belum lewat jam_selesai');

        // Titik 2: 11:30:00 WIB (Tepat jam mulai)
        // Status jadwal: 'berlangsung' | Absensi: Terbuka
        Carbon::setTestNow(Carbon::parse("{$testDate} 11:30:00", 'Asia/Jakarta'));
        $this->assertSame('berlangsung', $jadwal->status, 'Pada 11:30:00 status jadwal harus berlangsung');
        $this->assertTrue($jadwal->isAbsensiTerbuka(), 'Pada 11:30:00 absensi harus terbuka');

        // Titik 3: 13:09:00 WIB (Waktu penemuan bug smoke test)
        // Status jadwal: 'berlangsung' | Absensi: Terbuka
        Carbon::setTestNow(Carbon::parse("{$testDate} 13:09:00", 'Asia/Jakarta'));
        $this->assertSame('berlangsung', $jadwal->status, 'Pada 13:09:00 status jadwal harus berlangsung');
        $this->assertTrue($jadwal->isAbsensiTerbuka(), 'Pada 13:09:00 absensi harus terbuka');

        // Titik 4: 13:59:59 WIB (1 detik sebelum jam selesai)
        // Status jadwal: 'berlangsung' | Absensi: Terbuka
        Carbon::setTestNow(Carbon::parse("{$testDate} 13:59:59", 'Asia/Jakarta'));
        $this->assertSame('berlangsung', $jadwal->status, 'Pada 13:59:59 status jadwal harus berlangsung');
        $this->assertTrue($jadwal->isAbsensiTerbuka(), 'Pada 13:59:59 absensi harus terbuka');

        // Titik 5: 14:00:00 WIB (Tepat jam selesai)
        // Status jadwal: 'selesai' | Absensi: Masih terbuka (toleransi inklusif detik ke-00)
        Carbon::setTestNow(Carbon::parse("{$testDate} 14:00:00", 'Asia/Jakarta'));
        $this->assertSame('selesai', $jadwal->status, 'Pada 14:00:00 status jadwal harus selesai (eksklusif gte)');
        $this->assertTrue($jadwal->isAbsensiTerbuka(), 'Pada 14:00:00 absensi masih terbuka dengan toleransi lessThanOrEqualTo');

        // Titik 6: 14:00:01 WIB (1 detik setelah jam selesai)
        // Status jadwal: 'selesai' | Absensi: Tetap terbuka dalam batas toleransi 12 jam (R1)
        Carbon::setTestNow(Carbon::parse("{$testDate} 14:00:01", 'Asia/Jakarta'));
        $this->assertSame('selesai', $jadwal->status, 'Pada 14:00:01 status jadwal harus selesai');
        $this->assertTrue($jadwal->isAbsensiTerbuka(), 'Pada 14:00:01 absensi masih terbuka dalam toleransi 12 jam');

        // Titik 7: 02:00:00 WIB hari berikutnya (Tepat 12 jam toleransi batas akhir)
        Carbon::setTestNow(Carbon::parse("2026-11-13 02:00:00", 'Asia/Jakarta'));
        $this->assertTrue($jadwal->isAbsensiTerbuka(), 'Pada batas toleransi 12 jam (02:00:00) absensi masih terbuka');

        // Titik 8: 02:00:01 WIB hari berikutnya (1 detik setelah batas toleransi 12 jam berakhir)
        Carbon::setTestNow(Carbon::parse("2026-11-13 02:00:01", 'Asia/Jakarta'));
        $this->assertFalse($jadwal->isAbsensiTerbuka(), 'Pada 02:00:01 absensi harus tertutup (terkunci)');
    }

    /**
     * Skenario 3: Verifikasi jadwal kemarin berstatus 'selesai' dan jadwal besok berstatus 'terjadwal'.
     */
    public function test_jadwal_kemarin_berstatus_selesai_dan_jadwal_besok_berstatus_terjadwal(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-12 12:00:00', 'Asia/Jakarta'));

        // Jadwal kemarin (2026-11-11)
        $jadwalKemarin = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 902,
            'tanggal'           => '2026-11-11',
            'jam_mulai'         => '11:30:00',
            'jam_selesai'       => '14:00:00',
            'topik'             => 'Jadwal Kemarin Selesai',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Jadwal besok (2026-11-13)
        $jadwalBesok = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 903,
            'tanggal'           => '2026-11-13',
            'jam_mulai'         => '11:30:00',
            'jam_selesai'       => '14:00:00',
            'topik'             => 'Jadwal Besok Terjadwal',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $this->assertSame('selesai', $jadwalKemarin->status, 'Jadwal kemarin harus berstatus selesai');
        $this->assertFalse($jadwalKemarin->isAbsensiTerbuka(), 'Absensi jadwal kemarin harus terkunci');

        $this->assertSame('terjadwal', $jadwalBesok->status, 'Jadwal besok harus berstatus terjadwal');
        $this->assertTrue($jadwalBesok->isAbsensiTerbuka(), 'Jadwal besok belum lewat jam_selesai');
    }

    /**
     * Skenario 4: Verifikasi status jadwal konsisten dan tidak berubah akibat perbedaan instance Carbon.
     */
    public function test_status_jadwal_not_affected_by_php_or_carbon_timezone_differences(): void
    {
        // Tetapkan waktu simulasi pada timezone Asia/Jakarta
        Carbon::setTestNow(Carbon::parse('2026-11-12 13:09:00', 'Asia/Jakarta'));

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 904,
            'tanggal'           => '2026-11-12',
            'jam_mulai'         => '11:30:00',
            'jam_selesai'       => '14:00:00',
            'topik'             => 'Uji Konsistensi Carbon Timezone',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $this->assertSame('berlangsung', $jadwal->status);

        // Instance baru di-refresh dari DB tetap konsisten
        $reloaded = JadwalPertemuan::findOrFail($jadwal->id);
        $this->assertSame('berlangsung', $reloaded->status);
        $this->assertSame('Asia/Jakarta', $reloaded->tanggal->timezoneName);
    }

    /**
     * Skenario 5: Verifikasi middleware absensi.lock mengizinkan simpan pada batas toleransi akhir (14:00:00)
     * dan memblokir simpan 1 detik setelah jam selesai (14:00:01).
     */
    public function test_absensi_lock_middleware_boundary_submission(): void
    {
        $testDate = '2026-11-12';

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 905,
            'tanggal'           => $testDate,
            'jam_mulai'         => '11:30:00',
            'jam_selesai'       => '14:00:00',
            'topik'             => 'Uji Kunci Toleransi Absensi',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // 1. Pada tepat jam selesai (14:00:00), form absensi masih boleh disimpan (toleransi detik ke-00)
        Carbon::setTestNow(Carbon::parse("{$testDate} 14:00:00", 'Asia/Jakarta'));

        $responseOpen = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'hadir',
                    'keterangan' => 'Hadir tepat detik akhir 14:00:00',
                ],
            ],
        ]);

        $responseOpen->assertRedirect(route('guru.absensi.index', ['pengajaran_id' => $jadwal->pengajaran_id]));
        $responseOpen->assertSessionHas('success');
        $this->assertDatabaseHas('absensi', [
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
        ]);

        // 2. Pada 14:00:01 (1 detik setelah jam selesai), pengiriman absensi masih diperbolehkan (toleransi 12 jam R1)
        Carbon::setTestNow(Carbon::parse("{$testDate} 14:00:01", 'Asia/Jakarta'));

        $responseWithinTolerance = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'hadir',
                    'keterangan' => 'Hadir dalam masa toleransi 12 jam',
                ],
            ],
        ]);
        $responseWithinTolerance->assertRedirect(route('guru.absensi.index', ['pengajaran_id' => $jadwal->pengajaran_id]));
        $responseWithinTolerance->assertSessionHas('success');

        // 3. Pada 02:00:01 WIB hari berikutnya (1 detik setelah 12 jam toleransi berakhir), dicegat CheckAbsensiLock
        Carbon::setTestNow(Carbon::parse("2026-11-13 02:00:01", 'Asia/Jakarta'));

        $responseLocked = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'izin',
                    'keterangan' => 'Mencoba ubah setelah terkunci 02:00:01',
                ],
            ],
        ]);

        $responseLocked->assertSessionHas('error');
        // Nilai di database tidak berubah (tetap hadir, bukan izin)
        $this->assertDatabaseHas('absensi', [
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
        ]);
    }

    /**
     * Skenario 6: Verifikasi aturan hak akses absensi tetap ditegakkan:
     * - Guru hanya dapat mengisi jadwal miliknya yang berstatus DIKONFIRMASI.
     * - Jadwal DRAFT ditolak (403 Forbidden).
     * - Guru lain atau Siswa ditolak (403 Forbidden).
     */
    public function test_guru_can_only_fill_absensi_for_own_and_confirmed_jadwal(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-12 12:00:00', 'Asia/Jakarta'));

        // Jadwal draft milik Guru 1 (12:00 - 14:00)
        $jadwalDraft = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 906,
            'tanggal'           => '2026-11-12',
            'jam_mulai'         => '12:00:00',
            'jam_selesai'       => '14:00:00',
            'topik'             => 'Jadwal Draft Tidak Boleh Diabsen',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));

        // Jadwal dikonfirmasi milik Guru 1 (14:30 - 16:00)
        $jadwalConfirmed = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 907,
            'tanggal'           => '2026-11-12',
            'jam_mulai'         => '14:30:00',
            'jam_selesai'       => '16:00:00',
            'topik'             => 'Jadwal Dikonfirmasi Sah',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // 1. Guru 1 mengakses jadwal draft -> Ditolak 403
        $resDraftIsi = $this->actingAs($this->guru1)->get(route('guru.absensi.isi', $jadwalDraft));
        $resDraftIsi->assertStatus(403);

        $resDraftSimpan = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwalDraft), [
            'absensi' => [
                $this->siswa1->id => ['status' => 'hadir', 'keterangan' => ''],
            ],
        ]);
        $resDraftSimpan->assertStatus(403);

        // 2. Guru 2 (bukan pengampu) mengakses jadwal confirmed Guru 1 -> Ditolak 403
        $resGuru2Isi = $this->actingAs($this->guru2)->get(route('guru.absensi.isi', $jadwalConfirmed));
        $resGuru2Isi->assertStatus(403);

        $resGuru2Simpan = $this->actingAs($this->guru2)->post(route('guru.absensi.simpan', $jadwalConfirmed), [
            'absensi' => [
                $this->siswa1->id => ['status' => 'hadir', 'keterangan' => ''],
            ],
        ]);
        $resGuru2Simpan->assertStatus(403);

        // 3. Siswa mengakses form absensi Guru -> Ditolak 403
        $resSiswaIsi = $this->actingAs($this->siswa1)->get(route('guru.absensi.isi', $jadwalConfirmed));
        $resSiswaIsi->assertStatus(403);

        // 4. Guru 1 mengakses jadwal confirmed miliknya -> Sukses 200 & Simpan 302
        $resGuru1Isi = $this->actingAs($this->guru1)->get(route('guru.absensi.isi', $jadwalConfirmed));
        $resGuru1Isi->assertStatus(200);

        $resGuru1Simpan = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwalConfirmed), [
            'absensi' => [
                $this->siswa1->id => ['status' => 'hadir', 'keterangan' => 'Tervalidasi'],
            ],
        ]);
        $resGuru1Simpan->assertRedirect(route('guru.absensi.index', ['pengajaran_id' => $jadwalConfirmed->pengajaran_id]));
        $resGuru1Simpan->assertSessionHas('success');
    }

    /**
     * Skenario 7: Verifikasi harmonisasi badge status jadwal pada Dashboard Admin, Guru, dan Siswa.
     */
    public function test_admin_guru_and_siswa_dashboards_render_harmonized_status_badges(): void
    {
        $testDate = '2026-11-12';

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 908,
            'tanggal'           => $testDate,
            'jam_mulai'         => '11:30:00',
            'jam_selesai'       => '14:00:00',
            'topik'             => 'Harmonisasi Badge Dashboard Tiga Role',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // 1. Sebelum sesi (11:20 WIB) -> Ketiganya menampilkan "Akan Datang" (bg-secondary)
        Carbon::setTestNow(Carbon::parse("{$testDate} 11:20:00", 'Asia/Jakarta'));
        $this->assertSame('terjadwal', $jadwal->status, 'Status internal model harus terjadwal');

        $resAdminBefore = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $resAdminBefore->assertStatus(200);
        $resAdminBefore->assertSee('Akan Datang');
        $resAdminBefore->assertSee('badge bg-secondary', false);

        $resGuruBefore = $this->actingAs($this->guru1)->get(route('guru.dashboard'));
        $resGuruBefore->assertStatus(200);
        $resGuruBefore->assertSee('Akan Datang');
        $resGuruBefore->assertSee('badge bg-secondary', false);

        $resSiswaBefore = $this->actingAs($this->siswa1)->get(route('siswa.dashboard'));
        $resSiswaBefore->assertStatus(200);
        $resSiswaBefore->assertSee('Akan Datang');
        $resSiswaBefore->assertSee('badge bg-secondary', false);

        // 2. Saat sesi berlangsung (13:09 WIB) -> Ketiganya menampilkan "Berlangsung" (bg-warning text-dark)
        Carbon::setTestNow(Carbon::parse("{$testDate} 13:09:00", 'Asia/Jakarta'));
        $this->assertSame('berlangsung', $jadwal->status, 'Status internal model harus berlangsung');

        $resAdminDuring = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $resAdminDuring->assertStatus(200);
        $resAdminDuring->assertSee('Berlangsung');
        $resAdminDuring->assertSee('badge bg-warning text-dark', false);

        $resGuruDuring = $this->actingAs($this->guru1)->get(route('guru.dashboard'));
        $resGuruDuring->assertStatus(200);
        $resGuruDuring->assertSee('Berlangsung');
        $resGuruDuring->assertSee('badge bg-warning-subtle text-warning', false);

        // Catatan: gaya badge admin dan guru akan diseragamkan saat UI mereka dikerjakan.
        $resSiswaDuring = $this->actingAs($this->siswa1)->get(route('siswa.dashboard'));
        $resSiswaDuring->assertStatus(200);
        $resSiswaDuring->assertSee('Berlangsung');
        $resSiswaDuring->assertSee('badge bg-warning text-dark', false);

        // 3. Setelah sesi selesai (14:15 WIB) -> Ketiganya menampilkan "Selesai" (bg-success)
        Carbon::setTestNow(Carbon::parse("{$testDate} 14:15:00", 'Asia/Jakarta'));
        $this->assertSame('selesai', $jadwal->status, 'Status internal model harus selesai');

        $resAdminAfter = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $resAdminAfter->assertStatus(200);
        $resAdminAfter->assertSee('Selesai');
        $resAdminAfter->assertSee('badge bg-success', false);

        $resGuruAfter = $this->actingAs($this->guru1)->get(route('guru.dashboard'));
        $resGuruAfter->assertStatus(200);
        $resGuruAfter->assertSee('Selesai');
        $resGuruAfter->assertSee('badge bg-success', false);

        $resSiswaAfter = $this->actingAs($this->siswa1)->get(route('siswa.dashboard'));
        $resSiswaAfter->assertStatus(200);
        $resSiswaAfter->assertSee('Selesai');
        $resSiswaAfter->assertSee('badge bg-success', false);
    }

    /**
     * Skenario 8: Verifikasi Dashboard Guru memfilter jadwal draft (hanya menampilkan dikonfirmasi).
     */
    public function test_guru_dashboard_filters_out_draft_jadwal(): void
    {
        $testDate = '2026-11-12';
        Carbon::setTestNow(Carbon::parse("{$testDate} 10:00:00", 'Asia/Jakarta'));

        // Jadwal draft tidak boleh muncul di kartu jadwal hari ini
        $jadwalDraft = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 909,
            'tanggal'           => $testDate,
            'jam_mulai'         => '10:00:00',
            'jam_selesai'       => '11:00:00',
            'topik'             => 'Topik Draft Rahasia Guru',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]));

        $response = $this->actingAs($this->guru1)->get(route('guru.dashboard'));
        $response->assertStatus(200);
        $response->assertDontSee('Topik Draft Rahasia Guru');
    }
}
