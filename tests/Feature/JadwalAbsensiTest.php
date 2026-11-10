<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\PolaJadwal;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class JadwalAbsensiTest extends TestCase
{
    protected User $admin;
    protected User $guru1;
    protected User $guru2;
    protected User $siswa1;
    protected TahunAjaran $ta;
    protected Pengajaran $pengajaran1;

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

    // ==========================================
    // 1. JADWAL PERTEMUAN TESTS (ADMIN)
    // ==========================================

    public function test_admin_can_create_manual_jadwal(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.jadwal.store'), [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 10,
            'tanggal'       => Carbon::now()->addDays(2)->format('Y-m-d'),
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '09:30',
            'topik'         => 'Uji Coba Pertemuan',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('jadwal_pertemuan', [
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 10,
            'topik'         => 'Uji Coba Pertemuan',
        ]);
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

        // Verifikasi jadwal pertemuan otomatis terbentuk
        $generatedCount = JadwalPertemuan::where('pengajaran_id', $this->pengajaran1->id)
            ->where('is_generated', true)
            ->count();

        $this->assertGreaterThan(0, $generatedCount);
    }

    // ==========================================
    // 2. GURU ABSENSI TESTS
    // ==========================================

    public function test_guru_can_view_absensi_index_and_form(): void
    {
        // Jadwal pertemuan hari ini di masa depan (belum lewat jam_selesai)
        $jadwal = JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 99,
            'tanggal'       => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '12:00',
            'topik'         => 'Pertemuan Masa Depan',
        ]);

        // Guru 1 dapat melihat halaman absensi jadwal miliknya
        $response = $this->actingAs($this->guru1)->get(route('guru.absensi.isi', $jadwal));
        $response->assertStatus(200);
        $response->assertSee('Pertemuan Ke-99');
        $response->assertSee('Tandai Semua Hadir');

        // Guru 2 (yang bukan pengampu) dilarang mengakses form absensi ini (403)
        $responseOtherGuru = $this->actingAs($this->guru2)->get(route('guru.absensi.isi', $jadwal));
        $responseOtherGuru->assertStatus(403);

        $jadwal->delete();
    }

    public function test_guru_can_save_absensi_siswa(): void
    {
        $jadwal = JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 55,
            'tanggal'       => Carbon::now()->addDays(1)->format('Y-m-d'),
            'jam_mulai'     => '10:00',
            'jam_selesai'   => '12:00',
            'topik'         => 'Pertemuan Test Save Absensi',
        ]);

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

        $jadwal->delete();
    }

    // ==========================================
    // 3. CHECK ABSENSI LOCK TEST
    // ==========================================

    public function test_absensi_lock_prevents_submitting_after_jam_selesai(): void
    {
        // Buat jadwal yang sudah lampau (kemarin)
        $jadwalLampau = JadwalPertemuan::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'pertemuan_ke'  => 88,
            'tanggal'       => Carbon::now()->subDays(2)->format('Y-m-d'),
            'jam_mulai'     => '07:30',
            'jam_selesai'   => '09:00',
            'topik'         => 'Jadwal Lampau Terkunci',
        ]);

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

        $jadwalLampau->delete();
    }

    // ==========================================
    // 4. SISWA ABSENSI TEST
    // ==========================================

    public function test_siswa_can_view_riwayat_absensi(): void
    {
        $response = $this->actingAs($this->siswa1)->get(route('siswa.absensi.index'));
        $response->assertStatus(200);
        $response->assertSee('Riwayat Kehadiran Siswa');
        $response->assertSee('Tingkat Kehadiran');
    }

    // ==========================================
    // 5. LAPORAN ABSENSI (ADMIN) TESTS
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
}
