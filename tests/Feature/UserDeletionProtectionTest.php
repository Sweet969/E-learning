<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\HasilKuis;
use App\Models\JadwalPertemuan;
use App\Models\JawabanKuis;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Materi;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\SiswaKelas;
use App\Models\SoalKuis;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UserDeletionProtectionTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $guruWithPengajaran;
    private User $siswaWithRecords;
    private TahunAjaran $ta;
    private Kelas $kelas;
    private Pengajaran $pengajaran;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');

        $this->admin = User::where('role', 'admin')->first();
        $this->guruWithPengajaran = User::where('nip_nis', '197501012000031001')->first();
        $this->siswaWithRecords = User::where('nip_nis', '20240001')->first();
        $this->ta = TahunAjaran::where('is_aktif', true)->first();

        $this->pengajaran = Pengajaran::where('guru_id', $this->guruWithPengajaran->id)->first();
        $this->kelas = $this->pengajaran->kelas;
    }

    protected function tearDown(): void
    {
        // Cleanup test users created during tests
        User::withTrashed()->whereIn('nip_nis', [
            'GURU_TEST_CLEAN_01',
            'GURU_TEST_WALI_01',
            'SISWA_TEST_CLEAN_01',
            'SISWA_TEST_HIST_01',
            'SISWA_TEST_SUB_01',
            'SISWA_TEST_NILAI_01',
            'SISWA_TEST_ABS_01',
            'SISWA_TEST_HKUIS_01',
            'SISWA_TEST_JKUIS_01',
            'SISWA_TEST_SKELAS_01',
            'ADMINCALLER88',
        ])->forceDelete();

        parent::tearDown();
    }

    // =========================================================================
    // 1. GURU DELETION PROTECTIONS
    // =========================================================================

    public function test_guru_with_pengajaran_cannot_be_deleted(): void
    {
        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->guruWithPengajaran));

        $response->assertSessionHas('error');
        $this->assertStringContainsString('pengajaran', session('error'));
        $this->assertDatabaseHas('users', [
            'id' => $this->guruWithPengajaran->id,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('pengajaran', ['id' => $this->pengajaran->id]);
    }

    public function test_guru_with_materi_cannot_be_deleted(): void
    {
        $file = UploadedFile::fake()->create('materi_guru.pdf', 500, 'application/pdf');
        $filePath = $file->store('materi', 'private');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul'         => 'Materi Uji Proteksi Hapus Guru',
            'file_path'     => $filePath,
            'urutan'        => 99,
        ]);

        try {
            $response = $this->actingAs($this->admin)
                ->delete(route('admin.users.destroy', $this->guruWithPengajaran));

            $response->assertSessionHas('error');
            $this->assertDatabaseHas('users', ['id' => $this->guruWithPengajaran->id, 'deleted_at' => null]);
            $this->assertDatabaseHas('materi', ['id' => $materi->id]);
            Storage::disk('private')->assertExists($filePath);
        } finally {
            $materi->forceDelete();
        }
    }

    public function test_guru_with_tugas_and_submissions_cannot_be_deleted(): void
    {
        $fileSoal = UploadedFile::fake()->create('soal_tugas.pdf', 300, 'application/pdf');
        $soalPath = $fileSoal->store('tugas', 'private');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas Uji Proteksi Guru',
            'deskripsi'         => 'Deskripsi uji',
            'file_soal'         => $soalPath,
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(5),
        ]);

        $fileJawaban = UploadedFile::fake()->create('jawaban_siswa.pdf', 400, 'application/pdf');
        $jawabanPath = $fileJawaban->store('tugas/jawaban', 'private');

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswaWithRecords->id,
            'file_jawaban' => $jawabanPath,
            'submitted_at' => now(),
        ]);

        try {
            $response = $this->actingAs($this->admin)
                ->delete(route('admin.users.destroy', $this->guruWithPengajaran));

            $response->assertSessionHas('error');
            $this->assertDatabaseHas('users', ['id' => $this->guruWithPengajaran->id, 'deleted_at' => null]);
            $this->assertDatabaseHas('tugas', ['id' => $tugas->id]);
            $this->assertDatabaseHas('pengumpulan_tugas', ['id' => $pengumpulan->id]);
            Storage::disk('private')->assertExists($soalPath);
            Storage::disk('private')->assertExists($jawabanPath);
        } finally {
            $pengumpulan->forceDelete();
            $tugas->forceDelete();
        }
    }

    public function test_guru_as_wali_kelas_cannot_be_deleted(): void
    {
        $guruWali = User::create([
            'name'      => 'Guru Wali Kelas Test',
            'nip_nis'   => 'GURU_TEST_WALI_01',
            'password'  => bcrypt('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $kelasWali = Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'KELAS-WALI-TEST',
            'wali_kelas_id'   => $guruWali->id,
        ]);

        try {
            $response = $this->actingAs($this->admin)
                ->delete(route('admin.users.destroy', $guruWali));

            $response->assertSessionHas('error');
            $this->assertStringContainsString('wali kelas', session('error'));
            $this->assertDatabaseHas('users', ['id' => $guruWali->id, 'deleted_at' => null]);
        } finally {
            $kelasWali->forceDelete();
        }
    }

    public function test_guru_without_academic_ties_can_be_deleted(): void
    {
        $guruClean = User::create([
            'name'      => 'Guru Standalone Tanpa Keterkaitan',
            'nip_nis'   => 'GURU_TEST_CLEAN_01',
            'password'  => bcrypt('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $guruClean));

        $response->assertRedirect(route('admin.users.index', ['role' => 'guru']));
        $response->assertSessionHas('success');
        $this->assertSoftDeleted('users', ['id' => $guruClean->id]);
    }

    // =========================================================================
    // 2. SISWA DELETION PROTECTIONS
    // =========================================================================

    public function test_siswa_with_pengumpulan_tugas_cannot_be_deleted(): void
    {
        $siswa = User::create([
            'name'      => 'Siswa Dengan Tugas',
            'nip_nis'   => 'SISWA_TEST_SUB_01',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas Sub Test',
            'deskripsi'         => 'Deskripsi uji',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
        ]);

        $fileJawaban = UploadedFile::fake()->create('jawaban_siswa_sub.pdf', 350, 'application/pdf');
        $jawabanPath = $fileJawaban->store('tugas/jawaban', 'private');

        $sub = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $siswa->id,
            'file_jawaban' => $jawabanPath,
            'submitted_at' => now(),
        ]);

        try {
            $response = $this->actingAs($this->admin)
                ->delete(route('admin.users.destroy', $siswa));

            $response->assertSessionHas('error');
            $this->assertStringContainsString('pengumpulan tugas', session('error'));
            $this->assertDatabaseHas('users', ['id' => $siswa->id, 'deleted_at' => null]);
            Storage::disk('private')->assertExists($jawabanPath);
        } finally {
            $sub->forceDelete();
            $tugas->forceDelete();
        }
    }

    public function test_siswa_with_nilai_cannot_be_deleted(): void
    {
        $siswa = User::create([
            'name'      => 'Siswa Dengan Nilai',
            'nip_nis'   => 'SISWA_TEST_NILAI_01',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $nilai = Nilai::create([
            'pengajaran_id' => $this->pengajaran->id,
            'siswa_id'      => $siswa->id,
            'jenis'         => 'harian',
            'nilai'         => 88.50,
        ]);

        try {
            $response = $this->actingAs($this->admin)
                ->delete(route('admin.users.destroy', $siswa));

            $response->assertSessionHas('error');
            $this->assertStringContainsString('nilai akademik', session('error'));
            $this->assertDatabaseHas('users', ['id' => $siswa->id, 'deleted_at' => null]);
        } finally {
            $nilai->forceDelete();
        }
    }

    public function test_siswa_with_absensi_cannot_be_deleted(): void
    {
        $siswa = User::create([
            'name'      => 'Siswa Dengan Absensi',
            'nip_nis'   => 'SISWA_TEST_ABS_01',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $jadwal = JadwalPertemuan::first();
        $createdJadwal = false;

        if (!$jadwal) {
            $ta = TahunAjaran::where('is_aktif', true)->first() ?? TahunAjaran::first();
            $guru = User::where('role', 'guru')->first();
            $kelas = Kelas::first();
            $mapel = MataPelajaran::first();

            $pengajaran = Pengajaran::firstOrCreate([
                'guru_id'           => $guru->id,
                'kelas_id'          => $kelas->id,
                'mata_pelajaran_id' => $mapel->id,
                'tahun_ajaran_id'   => $ta->id,
            ]);

            $jadwal = JadwalPertemuan::create([
                'pengajaran_id'     => $pengajaran->id,
                'pertemuan_ke'      => 1,
                'tanggal'           => now()->toDateString(),
                'jam_mulai'         => '08:00',
                'jam_selesai'       => '09:30',
                'topik'             => 'Topik Uji Deletion',
                'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
            ]);
            $createdJadwal = true;
        }

        $absensi = Absensi::create([
            'jadwal_pertemuan_id' => $jadwal->id,
            'siswa_id'            => $siswa->id,
            'status'              => Absensi::STATUS_HADIR,
        ]);

        try {
            $response = $this->actingAs($this->admin)
                ->delete(route('admin.users.destroy', $siswa));

            $response->assertSessionHas('error');
            $this->assertStringContainsString('absensi', session('error'));
            $this->assertDatabaseHas('users', ['id' => $siswa->id, 'deleted_at' => null]);
        } finally {
            $absensi->forceDelete();
            if ($createdJadwal && $jadwal) {
                $jadwal->forceDelete();
            }
        }
    }

    public function test_siswa_with_academic_history_protected_even_without_active_class(): void
    {
        $siswaHistori = User::create([
            'name'      => 'Siswa Histori Non Aktif',
            'nip_nis'   => 'SISWA_TEST_HIST_01',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => false,
        ]);

        // Beri riwayat nilai tanpa menghubungkan ke kelas aktif saat ini
        $nilai = Nilai::create([
            'pengajaran_id' => $this->pengajaran->id,
            'siswa_id'      => $siswaHistori->id,
            'jenis'         => 'uts',
            'nilai'         => 75.00,
        ]);

        $this->assertNull($siswaHistori->kelasAktif);

        try {
            $response = $this->actingAs($this->admin)
                ->delete(route('admin.users.destroy', $siswaHistori));

            $response->assertSessionHas('error');
            $this->assertDatabaseHas('users', ['id' => $siswaHistori->id, 'deleted_at' => null]);
        } finally {
            $nilai->forceDelete();
        }
    }

    public function test_siswa_with_hasil_kuis_cannot_be_deleted(): void
    {
        $siswa = User::create([
            'name'      => 'Siswa Dengan Hasil Kuis',
            'nip_nis'   => 'SISWA_TEST_HKUIS_01',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $kuis = Kuis::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Kuis Uji Proteksi Hasil Kuis',
            'durasi_menit'      => 30,
            'max_percobaan'     => 1,
            'waktu_mulai'       => now()->subHour(),
            'waktu_selesai'     => now()->addHour(),
        ]);

        $hasilKuis = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $siswa->id,
            'percobaan_ke' => 1,
            'nilai'        => 85.00,
            'mulai_at'     => now()->subMinutes(25),
            'selesai_at'   => now()->subMinutes(5),
        ]);

        try {
            $response = $this->actingAs($this->admin)
                ->delete(route('admin.users.destroy', $siswa));

            $response->assertSessionHas('error');
            $this->assertStringContainsString('pengerjaan kuis', session('error'));
            $this->assertDatabaseHas('users', ['id' => $siswa->id, 'deleted_at' => null]);
            $this->assertDatabaseHas('hasil_kuis', ['id' => $hasilKuis->id]);
        } finally {
            $hasilKuis->forceDelete();
            $kuis->forceDelete();
        }
    }

    public function test_siswa_with_jawaban_kuis_cannot_be_deleted(): void
    {
        $siswa = User::create([
            'name'      => 'Siswa Dengan Jawaban Kuis',
            'nip_nis'   => 'SISWA_TEST_JKUIS_01',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $kuis = Kuis::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Kuis Uji Jawaban Kuis',
            'durasi_menit'      => 30,
            'max_percobaan'     => 1,
            'waktu_mulai'       => now()->subHour(),
            'waktu_selesai'     => now()->addHour(),
        ]);

        $soal = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Pertanyaan uji?',
            'tipe'       => 'isian',
            'urutan'     => 1,
            'poin'       => 10,
        ]);

        $hasilKuis = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $siswa->id,
            'percobaan_ke' => 1,
            'nilai'        => 10.00,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
        ]);

        $jawaban = JawabanKuis::create([
            'hasil_kuis_id'  => $hasilKuis->id,
            'kuis_id'        => $kuis->id,
            'siswa_id'       => $siswa->id,
            'soal_id'        => $soal->id,
            'teks_jawaban'   => 'Jawaban siswa uji',
            'is_benar'       => true,
            'poin_diperoleh' => 10.00,
        ]);

        try {
            $response = $this->actingAs($this->admin)
                ->delete(route('admin.users.destroy', $siswa));

            $response->assertSessionHas('error');
            $this->assertStringContainsString('jawaban kuis', session('error'));
            $this->assertDatabaseHas('users', ['id' => $siswa->id, 'deleted_at' => null]);
            $this->assertDatabaseHas('hasil_kuis', ['id' => $hasilKuis->id]);
            $this->assertDatabaseHas('jawaban_kuis', ['id' => $jawaban->id]);
        } finally {
            $jawaban->forceDelete();
            $hasilKuis->forceDelete();
            $soal->forceDelete();
            $kuis->forceDelete();
        }
    }

    public function test_siswa_with_siswa_kelas_cannot_be_deleted(): void
    {
        $siswa = User::create([
            'name'      => 'Siswa Dalam Rombel',
            'nip_nis'   => 'SISWA_TEST_SKELAS_01',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $siswaKelas = SiswaKelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $this->kelas->id,
            'siswa_id'        => $siswa->id,
        ]);

        try {
            $response = $this->actingAs($this->admin)
                ->delete(route('admin.users.destroy', $siswa));

            $response->assertSessionHas('error');
            $this->assertStringContainsString('terdaftar dalam rombel kelas', session('error'));
            $this->assertDatabaseHas('users', ['id' => $siswa->id, 'deleted_at' => null]);
            $this->assertDatabaseHas('siswa_kelas', ['id' => $siswaKelas->id]);
        } finally {
            $siswaKelas->forceDelete();
        }
    }

    public function test_siswa_without_academic_ties_can_be_deleted(): void
    {
        $siswaClean = User::create([
            'name'      => 'Siswa Standalone Tanpa Keterkaitan',
            'nip_nis'   => 'SISWA_TEST_CLEAN_01',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $siswaClean));

        $response->assertRedirect(route('admin.users.index', ['role' => 'siswa']));
        $response->assertSessionHas('success');
        $this->assertSoftDeleted('users', ['id' => $siswaClean->id]);
    }

    // =========================================================================
    // 3. ADMIN & REGRESSION TESTS
    // =========================================================================

    public function test_admin_cannot_delete_self_and_last_active_admin_protected(): void
    {
        // 1. Delete self
        $responseSelf = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->admin));

        $responseSelf->assertSessionHas('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'deleted_at' => null]);

        // 2. Last active admin cannot be deleted
        $adminCaller = User::create([
            'name'      => 'Admin Pengeksekusi',
            'nip_nis'   => 'ADMINCALLER88',
            'password'  => bcrypt('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $this->admin->update(['is_active' => false]); // Admin 1 dinonaktifkan sementara

        try {
            // Sekarang $adminCaller adalah satu-satunya admin aktif
            $responseLast = $this->actingAs($adminCaller)
                ->delete(route('admin.users.destroy', $adminCaller));

            $responseLast->assertSessionHas('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        } finally {
            $this->admin->update(['is_active' => true]);
            $adminCaller->forceDelete();
        }
    }

    public function test_deactivate_guru_and_siswa_works_as_alternative(): void
    {
        // Toggle nonaktif guru dengan pengajaran
        $resGuru = $this->actingAs($this->admin)
            ->post(route('admin.users.toggle-active', $this->guruWithPengajaran));

        $resGuru->assertSessionHas('success');
        $this->guruWithPengajaran->refresh();
        $this->assertFalse($this->guruWithPengajaran->is_active);
        $this->assertDatabaseHas('pengajaran', ['id' => $this->pengajaran->id]);

        // Kembalikan aktif
        $this->actingAs($this->admin)->post(route('admin.users.toggle-active', $this->guruWithPengajaran));
        $this->guruWithPengajaran->refresh();
        $this->assertTrue($this->guruWithPengajaran->is_active);

        // Toggle nonaktif siswa dengan riwayat
        $resSiswa = $this->actingAs($this->admin)
            ->post(route('admin.users.toggle-active', $this->siswaWithRecords));

        $resSiswa->assertSessionHas('success');
        $this->siswaWithRecords->refresh();
        $this->assertFalse($this->siswaWithRecords->is_active);

        // Kembalikan aktif
        $this->actingAs($this->admin)->post(route('admin.users.toggle-active', $this->siswaWithRecords));
        $this->siswaWithRecords->refresh();
        $this->assertTrue($this->siswaWithRecords->is_active);
    }
}
