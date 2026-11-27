<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\Pengaturan;
use App\Models\RiwayatKoreksiAbsensi;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\LaporanService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AbsensiDeadlineAndCorrectionTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $guru1;
    protected User $guru2;
    protected User $siswa1;
    protected User $siswa2;
    protected TahunAjaran $ta;
    protected Kelas $kelas;
    protected MataPelajaran $mapel;
    protected Pengajaran $pengajaran1;
    protected Pengajaran $pengajaran2;

    protected array $createdJadwalIds = [];
    protected array $createdAbsensiIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin  = User::where('nip_nis', 'ADMIN001')->firstOrFail();
        $this->guru1  = User::where('nip_nis', '197501012000031001')->firstOrFail();
        $this->guru2  = User::where('nip_nis', '198205122005012003')->firstOrFail();
        $this->siswa1 = User::where('nip_nis', '20240001')->firstOrFail();
        $this->siswa2 = User::where('nip_nis', '20240002')->firstOrFail();
        $this->ta     = TahunAjaran::where('is_aktif', true)->firstOrFail();

        $this->pengajaran1 = Pengajaran::where('guru_id', $this->guru1->id)
            ->where('tahun_ajaran_id', $this->ta->id)
            ->firstOrFail();

        $this->pengajaran2 = Pengajaran::where('guru_id', $this->guru2->id)
            ->where('tahun_ajaran_id', $this->ta->id)
            ->first();

        if (!$this->pengajaran2) {
            $otherMapel = MataPelajaran::where('id', '!=', $this->pengajaran1->mata_pelajaran_id)->firstOrFail();
            $this->pengajaran2 = Pengajaran::create([
                'tahun_ajaran_id'   => $this->ta->id,
                'guru_id'           => $this->guru2->id,
                'kelas_id'          => $this->pengajaran1->kelas_id,
                'mata_pelajaran_id' => $otherMapel->id,
            ]);
        }

        // Pastikan default toleransi adalah 12 jam
        Pengaturan::set('batas_edit_absensi_jam', '12', 'Default toleransi');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        // Kembalikan pengaturan batas waktu absensi ke default 12 jam
        Pengaturan::set('batas_edit_absensi_jam', '12', 'Reset toleransi');

        if (!empty($this->createdAbsensiIds)) {
            RiwayatKoreksiAbsensi::whereIn('absensi_id', $this->createdAbsensiIds)->delete();
            Absensi::whereIn('id', $this->createdAbsensiIds)->delete();
            $this->createdAbsensiIds = [];
        }

        if (!empty($this->createdJadwalIds)) {
            RiwayatKoreksiAbsensi::whereIn('jadwal_pertemuan_id', $this->createdJadwalIds)->delete();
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

    // =========================================================================
    // R1 SCENARIOS (C4)
    // =========================================================================

    /**
     * Skenario R1.1: Guru dapat mengisi absensi sebelum jadwal selesai.
     */
    public function test_r1_1_guru_dapat_mengisi_absensi_sebelum_jadwal_selesai(): void
    {
        $testDate = '2026-11-25';
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 911,
            'tanggal'           => $testDate,
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R1.1 Sebelum Selesai',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Simulasi waktu: Pukul 09:00 WIB (saat jadwal berlangsung)
        Carbon::setTestNow(Carbon::parse("{$testDate} 09:00:00", 'Asia/Jakarta'));

        $this->assertTrue($jadwal->isAbsensiTerbuka());

        $response = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'hadir',
                    'keterangan' => 'Hadir tepat waktu',
                ],
            ],
        ]);

        $response->assertRedirect(route('guru.absensi.index', ['pengajaran_id' => $jadwal->pengajaran_id]));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('absensi', [
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
        ]);
    }

    /**
     * Skenario R1.2: Guru dapat mengubah absensi setelah jadwal selesai tetapi masih dalam rentang toleransi 12 jam.
     */
    public function test_r1_2_guru_dapat_mengubah_absensi_dalam_toleransi_12_jam(): void
    {
        $testDate = '2026-11-25';
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 912,
            'tanggal'           => $testDate,
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R1.2 Dalam Toleransi',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'alpa',
        ]));

        // Simulasi waktu: Pukul 18:00 WIB (8 jam setelah jadwal selesai, toleransi 12 jam)
        Carbon::setTestNow(Carbon::parse("{$testDate} 18:00:00", 'Asia/Jakarta'));

        $this->assertTrue($jadwal->isAbsensiTerbuka());

        $response = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'izin',
                    'keterangan' => 'Surat izin diterima sore',
                ],
            ],
        ]);

        $response->assertSessionHas('success');
        $this->assertSame('izin', $absensi->fresh()->status);
    }

    /**
     * Skenario R1.3: Guru dapat mengubah absensi tepat pada batas akhir toleransi (inklusif).
     */
    public function test_r1_3_guru_dapat_mengubah_absensi_tepat_pada_batas_akhir_toleransi(): void
    {
        $testDate = '2026-11-25';
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 913,
            'tanggal'           => $testDate,
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R1.3 Tepat Batas Akhir',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
        ]));

        // Deadline: 10:00 + 12 jam = 22:00:00 WIB
        Carbon::setTestNow(Carbon::parse("{$testDate} 22:00:00", 'Asia/Jakarta'));

        $this->assertTrue($jadwal->isAbsensiTerbuka());

        $response = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'sakit',
                    'keterangan' => 'Tepat batas waktu',
                ],
            ],
        ]);

        $response->assertSessionHas('success');
        $this->assertSame('sakit', $absensi->fresh()->status);
    }

    /**
     * Skenario R1.4: Guru ditolak setelah melewati batas akhir toleransi.
     */
    public function test_r1_4_guru_ditolak_setelah_melewati_batas_akhir_toleransi(): void
    {
        $testDate = '2026-11-25';
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 914,
            'tanggal'           => $testDate,
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R1.4 Lewat Toleransi',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'hadir',
        ]));

        // 1 detik setelah deadline (22:00:01 WIB)
        Carbon::setTestNow(Carbon::parse("{$testDate} 22:00:01", 'Asia/Jakarta'));

        $this->assertFalse($jadwal->isAbsensiTerbuka());

        // Uji Web Request: redirect back dengan error session
        $responseWeb = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'alpa',
                    'keterangan' => 'Gagal karena telat',
                ],
            ],
        ]);

        $responseWeb->assertSessionHas('error');
        $this->assertSame('hadir', $absensi->fresh()->status);

        // Uji JSON Request: HTTP 403 Forbidden dengan pesan WIB
        $responseJson = $this->actingAs($this->guru1)->postJson(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => [
                    'status'     => 'alpa',
                ],
            ],
        ]);

        $responseJson->assertStatus(403);
        $responseJson->assertJsonFragment([
            'message' => "Batas waktu pengisian/pengubahan absensi untuk pertemuan ini telah berakhir pada 25/11/2026 pukul 22:00 WIB (toleransi 12 jam setelah jadwal selesai). Absensi telah terkunci.",
        ]);
    }

    /**
     * Skenario R1.5: Admin mengubah pengaturan dan perubahan langsung berlaku.
     */
    public function test_r1_5_admin_mengubah_pengaturan_dan_langsung_berlaku(): void
    {
        $testDate = '2026-11-25';
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 915,
            'tanggal'           => $testDate,
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R1.5 Admin Setting Update',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Admin ubah toleransi menjadi 4 jam
        $response = $this->actingAs($this->admin)->put(route('admin.pengaturan.absensi.update'), [
            'batas_edit_absensi_jam' => 4,
        ]);

        $response->assertRedirect(route('admin.pengaturan.absensi'));
        $this->assertSame(4, Pengaturan::getBatasEditAbsensiJam());

        // Waktu uji: 10:00 + 4 jam = 14:00:00 WIB (masih buka)
        Carbon::setTestNow(Carbon::parse("{$testDate} 14:00:00", 'Asia/Jakarta'));
        $this->assertTrue($jadwal->isAbsensiTerbuka());

        // Waktu uji: 14:00:01 WIB (sudah terkunci)
        Carbon::setTestNow(Carbon::parse("{$testDate} 14:00:01", 'Asia/Jakarta'));
        $this->assertFalse($jadwal->isAbsensiTerbuka());
    }

    /**
     * Skenario R1.6: Nilai pengaturan tidak valid ditolak oleh backend.
     */
    public function test_r1_6_nilai_pengaturan_tidak_valid_ditolak(): void
    {
        // 1. Nilai negatif
        $responseNegatif = $this->actingAs($this->admin)->put(route('admin.pengaturan.absensi.update'), [
            'batas_edit_absensi_jam' => -5,
        ]);
        $responseNegatif->assertSessionHasErrors('batas_edit_absensi_jam');

        // 2. Nilai melebihi batas maksimum (168 jam)
        $responseKelebihan = $this->actingAs($this->admin)->put(route('admin.pengaturan.absensi.update'), [
            'batas_edit_absensi_jam' => 200,
        ]);
        $responseKelebihan->assertSessionHasErrors('batas_edit_absensi_jam');

        // 3. Nilai bukan angka
        $responseBukanAngka = $this->actingAs($this->admin)->put(route('admin.pengaturan.absensi.update'), [
            'batas_edit_absensi_jam' => 'dua_belas',
        ]);
        $responseBukanAngka->assertSessionHasErrors('batas_edit_absensi_jam');
    }

    /**
     * Skenario R1.7: Perhitungan deadline melewati tengah malam dengan benar.
     */
    public function test_r1_7_perhitungan_deadline_melewati_tengah_malam(): void
    {
        $testDate = '2026-11-25';
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 917,
            'tanggal'           => $testDate,
            'jam_mulai'         => '19:00:00',
            'jam_selesai'       => '21:00:00', // Selesai pukul 21.00 WIB
            'topik'             => 'R1.7 Melewati Tengah Malam',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Toleransi 12 jam: 21:00 WIB + 12 jam = 09:00:00 WIB hari berikutnya (2026-11-26)
        $deadline = $jadwal->getBatasAbsensi();
        $this->assertSame('2026-11-26 09:00:00', $deadline->format('Y-m-d H:i:s'));

        // Pukul 08:59:59 keesokan harinya: masih terbuka
        Carbon::setTestNow(Carbon::parse("2026-11-26 08:59:59", 'Asia/Jakarta'));
        $this->assertTrue($jadwal->isAbsensiTerbuka());

        // Pukul 09:00:01 keesokan harinya: sudah terkunci
        Carbon::setTestNow(Carbon::parse("2026-11-26 09:00:01", 'Asia/Jakarta'));
        $this->assertFalse($jadwal->isAbsensiTerbuka());
    }

    /**
     * Skenario R1.8: Guru tidak dapat mengakses jadwal milik Guru lain (Proteksi IDOR).
     */
    public function test_r1_8_guru_tidak_dapat_mengakses_jadwal_guru_lain(): void
    {
        $testDate = '2026-11-25';
        // Gunakan waktu deterministik saat periode absensi terbuka (toleransi berakhir pukul 22:00 WIB)
        // agar CheckAbsensiLock meloloskan request hingga pengecekan otorisasi IDOR di controller (HTTP 403).
        Carbon::setTestNow(Carbon::parse("{$testDate} 10:00:00", 'Asia/Jakarta'));

        try {
            $jadwalGuru2 = $this->trackJadwal(JadwalPertemuan::create([
                'pengajaran_id'     => $this->pengajaran2->id,
                'pertemuan_ke'      => 918,
                'tanggal'           => $testDate,
                'jam_mulai'         => '08:00:00',
                'jam_selesai'       => '10:00:00',
                'topik'             => 'R1.8 IDOR Guru Lain',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]));

            // Guru 1 mencoba membuka form absensi Guru 2 -> HTTP 403
            $responseForm = $this->actingAs($this->guru1)->get(route('guru.absensi.isi', $jadwalGuru2));
            $responseForm->assertStatus(403);

            // Guru 1 mencoba menyimpan absensi ke jadwal Guru 2 -> HTTP 403
            $responseSimpan = $this->actingAs($this->guru1)->post(route('guru.absensi.simpan', $jadwalGuru2), [
                'absensi' => [
                    $this->siswa1->id => ['status' => 'hadir'],
                ],
            ]);
            $responseSimpan->assertStatus(403);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * Skenario R1.9: Siswa tidak dapat mengakses endpoint pengubahan absensi.
     */
    public function test_r1_9_siswa_tidak_dapat_mengakses_endpoint_absensi_guru(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 919,
            'tanggal'           => '2026-11-25',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R1.9 Akses Siswa',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $response = $this->actingAs($this->siswa1)->post(route('guru.absensi.simpan', $jadwal), [
            'absensi' => [
                $this->siswa1->id => ['status' => 'hadir'],
            ],
        ]);

        $response->assertStatus(403);
    }

    /**
     * Skenario R1.10: Pengujian menggunakan waktu terkontrol (Carbon::setTestNow).
     */
    public function test_r1_10_pengujian_waktu_terkontrol(): void
    {
        $testDate = '2026-12-01';
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 920,
            'tanggal'           => $testDate,
            'jam_mulai'         => '10:00:00',
            'jam_selesai'       => '12:00:00',
            'topik'             => 'R1.10 Controlled Time Test',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        Carbon::setTestNow(Carbon::parse("{$testDate} 11:00:00", 'Asia/Jakarta'));
        $this->assertTrue(now('Asia/Jakarta')->equalTo(Carbon::parse("{$testDate} 11:00:00", 'Asia/Jakarta')));
        $this->assertTrue($jadwal->isAbsensiTerbuka());

        Carbon::setTestNow(Carbon::parse("{$testDate} 23:59:59", 'Asia/Jakarta'));
        $this->assertTrue($jadwal->isAbsensiTerbuka());

        Carbon::setTestNow(Carbon::parse("2026-12-02 00:00:01", 'Asia/Jakarta'));
        $this->assertFalse($jadwal->isAbsensiTerbuka());
    }

    // =========================================================================
    // R7 SCENARIOS (D5)
    // =========================================================================

    /**
     * Skenario R7.1: Admin berhasil mengoreksi status absensi.
     */
    public function test_r7_1_admin_berhasil_mengoreksi_status_absensi(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 921,
            'tanggal'           => '2026-11-25',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R7.1 Koreksi Sukses',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'alpa',
            'keterangan'          => 'Tidak hadir tanpa keterangan',
        ]));

        $response = $this->actingAs($this->admin)->put(route('admin.laporan.absensi.koreksi', $jadwal), [
            'absensi_id' => $absensi->id,
            'status'     => 'izin',
            'alasan'     => 'Surat izin susulan diserahkan orang tua siswa.',
        ]);

        $response->assertSessionHas('success');
        $this->assertSame('izin', $absensi->fresh()->status);
    }

    /**
     * Skenario R7.2: Admin wajib mengisi alasan koreksi (minimal 5 karakter).
     */
    public function test_r7_2_admin_wajib_mengisi_alasan_koreksi(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 922,
            'tanggal'           => '2026-11-25',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R7.2 Alasan Wajib',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'alpa',
        ]));

        // Alasan kosong
        $responseKosong = $this->actingAs($this->admin)->put(route('admin.laporan.absensi.koreksi', $jadwal), [
            'absensi_id' => $absensi->id,
            'status'     => 'hadir',
            'alasan'     => '',
        ]);
        $responseKosong->assertSessionHasErrors('alasan');

        // Alasan terlalu pendek (< 5 karakter)
        $responsePendek = $this->actingAs($this->admin)->put(route('admin.laporan.absensi.koreksi', $jadwal), [
            'absensi_id' => $absensi->id,
            'status'     => 'hadir',
            'alasan'     => 'ok',
        ]);
        $responsePendek->assertSessionHasErrors('alasan');

        // Status absensi tidak boleh berubah
        $this->assertSame('alpa', $absensi->fresh()->status);
    }

    /**
     * Skenario R7.3: Audit log menyimpan status lama dan status baru secara tepat.
     */
    public function test_r7_3_audit_log_menyimpan_status_lama_dan_baru(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 923,
            'tanggal'           => '2026-11-25',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R7.3 Audit Status Lama & Baru',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'sakit',
        ]));

        $this->actingAs($this->admin)->put(route('admin.laporan.absensi.koreksi', $jadwal), [
            'absensi_id' => $absensi->id,
            'status'     => 'hadir',
            'alasan'     => 'Siswa salah diabsen sakit oleh guru piket.',
        ]);

        $this->assertDatabaseHas('riwayat_koreksi_absensi', [
            'absensi_id'          => $absensi->id,
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status_sebelum'      => 'sakit',
            'status_sesudah'      => 'hadir',
            'alasan'              => 'Siswa salah diabsen sakit oleh guru piket.',
        ]);
    }

    /**
     * Skenario R7.4: Audit log menyimpan identitas Admin dan waktu secara tepat.
     */
    public function test_r7_4_audit_log_menyimpan_identitas_admin_dan_waktu(): void
    {
        $testTime = '2026-11-25 15:30:00';
        Carbon::setTestNow(Carbon::parse($testTime, 'Asia/Jakarta'));

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 924,
            'tanggal'           => '2026-11-25',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R7.4 Admin Identity Audit',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'alpa',
        ]));

        $this->actingAs($this->admin)->put(route('admin.laporan.absensi.koreksi', $jadwal), [
            'absensi_id' => $absensi->id,
            'status'     => 'izin',
            'alasan'     => 'Koreksi administratif berdasarkan surat izin wali kelas.',
        ]);

        $log = RiwayatKoreksiAbsensi::where('absensi_id', $absensi->id)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($this->admin->id, $log->admin_id);
        $this->assertSame($testTime, $log->created_at->format('Y-m-d H:i:s'));
    }

    /**
     * Skenario R7.5: Dua koreksi menghasilkan dua histori terpisah (append-only).
     */
    public function test_r7_5_dua_koreksi_menghasilkan_dua_histori_terpisah(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 925,
            'tanggal'           => '2026-11-25',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R7.5 Append-Only Multi Correction',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'alpa',
        ]));

        // Koreksi pertama: alpa -> sakit
        $this->actingAs($this->admin)->put(route('admin.laporan.absensi.koreksi', $jadwal), [
            'absensi_id' => $absensi->id,
            'status'     => 'sakit',
            'alasan'     => 'Surat sakit baru diterima siang hari.',
        ]);

        // Koreksi kedua: sakit -> izin
        $this->actingAs($this->admin)->put(route('admin.laporan.absensi.koreksi', $jadwal), [
            'absensi_id' => $absensi->id,
            'status'     => 'izin',
            'alasan'     => 'Revisi dari wali kelas bahwa siswa sebenarnya izin dispensasi lomba.',
        ]);

        $logs = RiwayatKoreksiAbsensi::where('absensi_id', $absensi->id)->orderBy('id')->get();
        $this->assertCount(2, $logs);

        $this->assertSame('alpa', $logs[0]->status_sebelum);
        $this->assertSame('sakit', $logs[0]->status_sesudah);

        $this->assertSame('sakit', $logs[1]->status_sebelum);
        $this->assertSame('izin', $logs[1]->status_sesudah);

        $this->assertSame('izin', $absensi->fresh()->status);
    }

    /**
     * Skenario R7.6: Kegagalan audit membatalkan perubahan status absensi (atomisitas DB transaction).
     */
    public function test_r7_6_kegagalan_audit_membatalkan_perubahan_absensi(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 926,
            'tanggal'           => '2026-11-25',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R7.6 Rollback on Failure',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'alpa',
        ]));

        // Pasang event model untuk memicu Exception saat RiwayatKoreksiAbsensi dibuat
        RiwayatKoreksiAbsensi::creating(function () {
            throw new \RuntimeException('Simulasi kegagalan penyimpanan audit log');
        });

        try {
            $this->actingAs($this->admin)->put(route('admin.laporan.absensi.koreksi', $jadwal), [
                'absensi_id' => $absensi->id,
                'status'     => 'hadir',
                'alasan'     => 'Koreksi yang seharusnya dibatalkan jika audit gagal.',
            ]);
        } catch (\RuntimeException $e) {
            // Expected simulation exception
        } finally {
            // Bersihkan listener event
            RiwayatKoreksiAbsensi::flushEventListeners();
        }

        // Status absensi di basis data harus tetap 'alpa' karena transaksi di-rollback
        $this->assertSame('alpa', $absensi->fresh()->status);
        $this->assertDatabaseMissing('riwayat_koreksi_absensi', [
            'absensi_id' => $absensi->id,
        ]);
    }

    /**
     * Skenario R7.7: Guru tidak dapat mengakses endpoint koreksi Admin (HTTP 403).
     */
    public function test_r7_7_guru_tidak_dapat_mengakses_koreksi_admin(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 927,
            'tanggal'           => '2026-11-25',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R7.7 Akses Guru Ditolak',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'alpa',
        ]));

        $response = $this->actingAs($this->guru1)->put(route('admin.laporan.absensi.koreksi', $jadwal), [
            'absensi_id' => $absensi->id,
            'status'     => 'hadir',
            'alasan'     => 'Mencoba koreksi lewat hak akses guru',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Skenario R7.8: Siswa tidak dapat mengakses endpoint koreksi Admin (HTTP 403).
     */
    public function test_r7_8_siswa_tidak_dapat_mengakses_koreksi_admin(): void
    {
        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 928,
            'tanggal'           => '2026-11-25',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R7.8 Akses Siswa Ditolak',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'alpa',
        ]));

        $response = $this->actingAs($this->siswa1)->put(route('admin.laporan.absensi.koreksi', $jadwal), [
            'absensi_id' => $absensi->id,
            'status'     => 'hadir',
            'alasan'     => 'Mencoba koreksi lewat hak akses siswa',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Skenario R7.9: ID absensi yang tidak sesuai dengan pertemuan ditolak (Mismatch Prevention).
     */
    public function test_r7_9_id_absensi_tidak_sesuai_pertemuan_ditolak(): void
    {
        $jadwalA = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 929,
            'tanggal'           => '2026-11-25',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R7.9 Jadwal A',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $jadwalB = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 930,
            'tanggal'           => '2026-11-26',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R7.9 Jadwal B',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        // Absensi milik Jadwal B
        $absensiB = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwalB->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'alpa',
        ]));

        // Admin mencoba submit absensi Jadwal B pada route Jadwal A
        $response = $this->actingAs($this->admin)->put(route('admin.laporan.absensi.koreksi', $jadwalA), [
            'absensi_id' => $absensiB->id,
            'status'     => 'hadir',
            'alasan'     => 'Koreksi dengan mismatch jadwal pertemuan',
        ]);

        $response->assertSessionHas('error');
        $this->assertSame('alpa', $absensiB->fresh()->status);
    }

    /**
     * Skenario R7.10: Laporan dan ekspor mencerminkan status terbaru pasca-koreksi.
     */
    public function test_r7_10_laporan_dan_ekspor_mencerminkan_status_terbaru(): void
    {
        $testDate = '2024-10-15';
        Carbon::setTestNow(Carbon::parse("{$testDate} 15:00:00", 'Asia/Jakarta'));

        $jadwal = $this->trackJadwal(JadwalPertemuan::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'pertemuan_ke'      => 931,
            'tanggal'           => $testDate,
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '10:00:00',
            'topik'             => 'R7.10 Laporan Sync',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]));

        $absensi = $this->trackAbsensi(Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $this->siswa1->id,
            'status'              => 'alpa',
        ]));

        // Cek laporan sebelum koreksi via LaporanService
        $service = app(LaporanService::class);
        $rekapAwal = $service->getRekapAbsensi(
            $this->ta->id,
            $this->pengajaran1->kelas_id,
            $this->pengajaran1->mata_pelajaran_id
        );

        $rowSiswaAwal = collect($rekapAwal['rekap'])->firstWhere('siswa.id', $this->siswa1->id);
        $alpaAwal = $rowSiswaAwal['alpa'] ?? 0;
        $hadirAwal = $rowSiswaAwal['hadir'] ?? 0;

        // Lakukan koreksi Admin: alpa -> hadir
        $this->actingAs($this->admin)->put(route('admin.laporan.absensi.koreksi', $jadwal), [
            'absensi_id' => $absensi->id,
            'status'     => 'hadir',
            'alasan'     => 'Perubahan langsung tercermin pada laporan rekapitulasi.',
        ]);

        // Cek laporan setelah koreksi
        $rekapAkhir = $service->getRekapAbsensi(
            $this->ta->id,
            $this->pengajaran1->kelas_id,
            $this->pengajaran1->mata_pelajaran_id
        );

        $rowSiswaAkhir = collect($rekapAkhir['rekap'])->firstWhere('siswa.id', $this->siswa1->id);
        $this->assertSame($alpaAwal - 1, $rowSiswaAkhir['alpa']);
        $this->assertSame($hadirAwal + 1, $rowSiswaAkhir['hadir']);
    }
}
