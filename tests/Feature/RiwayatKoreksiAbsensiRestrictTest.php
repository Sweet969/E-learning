<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\RiwayatKoreksiAbsensi;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pengujian Penegakan Kebijakan ON DELETE RESTRICT pada riwayat_koreksi_absensi (Tahap 3 FINAL.3).
 * Memverifikasi bahwa penghapusan entitas parent (absensi, jadwal_pertemuan, siswa, admin)
 * mutlak ditolak pada tingkat basis data (MySQL/InnoDB Foreign Key Constraint)
 * demi menjamin akuntabilitas audit trail append-only.
 */
class RiwayatKoreksiAbsensiRestrictTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $guru;
    protected User $siswa;
    protected JadwalPertemuan $jadwal;
    protected Absensi $absensi;
    protected RiwayatKoreksiAbsensi $riwayat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('role', 'admin')->firstOrFail();
        $this->guru = User::where('role', 'guru')->firstOrFail();
        $this->siswa = User::where('role', 'siswa')->firstOrFail();

        $ta = TahunAjaran::where('is_aktif', true)->firstOrFail();
        $kelas = Kelas::firstOrFail();
        $mapel = MataPelajaran::firstOrFail();

        $pengajaran = Pengajaran::firstOrCreate([
            'guru_id'           => $this->guru->id,
            'kelas_id'          => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'tahun_ajaran_id'   => $ta->id,
        ]);

        $this->jadwal = JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaran->id,
            'pertemuan_ke'      => 999,
            'tanggal'           => now()->toDateString(),
            'jam_mulai'         => '08:00',
            'jam_selesai'       => '09:30',
            'topik'             => 'Topik Uji FK Restrict',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        $this->absensi = Absensi::create([
            'jadwal_pertemuan_id' => $this->jadwal->id,
            'siswa_id'            => $this->siswa->id,
            'status'              => Absensi::STATUS_HADIR,
        ]);

        $this->riwayat = RiwayatKoreksiAbsensi::create([
            'absensi_id'          => $this->absensi->id,
            'jadwal_pertemuan_id' => $this->jadwal->id,
            'siswa_id'            => $this->siswa->id,
            'admin_id'            => $this->admin->id,
            'status_sebelum'      => 'hadir',
            'status_sesudah'      => 'izin',
            'alasan'              => 'Uji coba penegakan FK RESTRICT audit trail.',
            'created_at'          => now(),
        ]);
    }

    /**
     * 1. Penghapusan parent absensi wajib ditolak oleh basis data saat riwayat koreksi ada.
     */
    public function test_absensi_deletion_blocked_by_database_fk_restrict(): void
    {
        $this->expectException(QueryException::class);
        // Error code 1451: Cannot delete or update a parent row: a foreign key constraint fails
        DB::table('absensi')->where('id', $this->absensi->id)->delete();

        // Pastikan record riwayat tetap ada
        $this->assertDatabaseHas('riwayat_koreksi_absensi', ['id' => $this->riwayat->id]);
    }

    /**
     * 2. Penghapusan parent jadwal_pertemuan wajib ditolak oleh basis data saat riwayat koreksi ada.
     */
    public function test_jadwal_pertemuan_deletion_blocked_by_database_fk_restrict(): void
    {
        $this->expectException(QueryException::class);
        DB::table('jadwal_pertemuan')->where('id', $this->jadwal->id)->delete();

        $this->assertDatabaseHas('riwayat_koreksi_absensi', ['id' => $this->riwayat->id]);
    }

    /**
     * 3. Penghapusan parent siswa (users) wajib ditolak oleh basis data saat riwayat koreksi ada.
     */
    public function test_siswa_deletion_blocked_by_database_fk_restrict(): void
    {
        $this->expectException(QueryException::class);
        DB::table('users')->where('id', $this->siswa->id)->delete();

        $this->assertDatabaseHas('riwayat_koreksi_absensi', ['id' => $this->riwayat->id]);
    }

    /**
     * 4. Penghapusan parent admin (users) yang mencatat koreksi wajib ditolak oleh basis data.
     */
    public function test_admin_deletion_blocked_by_database_fk_restrict(): void
    {
        $this->expectException(QueryException::class);
        DB::table('users')->where('id', $this->admin->id)->delete();

        $this->assertDatabaseHas('riwayat_koreksi_absensi', ['id' => $this->riwayat->id]);
    }
}
