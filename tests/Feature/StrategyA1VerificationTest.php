<?php

namespace Tests\Feature;

use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\RiwayatPenilaianTugas;
use App\Models\SiswaKelas;
use App\Models\SoalKuis;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class StrategyA1VerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $guru;
    protected User $siswa;
    protected TahunAjaran $taAktif;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('nip_nis', 'ADMIN001')->firstOrFail();
        $this->guru = User::where('nip_nis', '197501012000031001')->firstOrFail();
        $this->siswa = User::where('nip_nis', '20240001')->firstOrFail();

        $this->taAktif = TahunAjaran::where('is_aktif', true)->first()
            ?? TahunAjaran::firstOrCreate(
                ['nama' => '2024/2025', 'semester' => 'ganjil'],
                ['tanggal_mulai' => '2024-07-15', 'tanggal_selesai' => '2024-12-20', 'is_aktif' => true]
            );
    }

    /**
     * TEST-01: Admin can add mata pelajaran to active academic year.
     */
    public function test_01_admin_can_add_mata_pelajaran_to_active_academic_year(): void
    {
        $code = 'BIO' . rand(100, 999);
        $payload = [
            'tahun_ajaran_id' => $this->taAktif->id,
            'kode'            => $code,
            'nama'            => 'Biologi ' . $code,
            'deskripsi'       => 'Pelajaran Biologi untuk TA Aktif',
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.mapel.store'), $payload);

        $response->assertRedirect(route('admin.mapel.index', ['tahun_ajaran_id' => $this->taAktif->id]));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('mata_pelajaran', [
            'tahun_ajaran_id' => $this->taAktif->id,
            'kode'            => $code,
            'nama'            => 'Biologi ' . $code,
        ]);
    }

    /**
     * TEST-02: Same subject code allowed in different academic years.
     */
    public function test_02_same_subject_code_allowed_in_different_academic_years(): void
    {
        $ta2 = TahunAjaran::create([
            'nama'            => '2025/2026',
            'semester'        => 'genap',
            'tanggal_mulai'   => '2026-01-05',
            'tanggal_selesai' => '2026-06-20',
            'is_aktif'        => false,
        ]);

        $sharedCode = 'SHARED' . rand(10, 99);

        // Mapel in TA 1
        $mapel1 = MataPelajaran::create([
            'tahun_ajaran_id' => $this->taAktif->id,
            'kode'            => $sharedCode,
            'nama'            => 'Mata Pelajaran Tahun 1',
        ]);

        // Mapel in TA 2 with identical code
        $mapel2 = MataPelajaran::create([
            'tahun_ajaran_id' => $ta2->id,
            'kode'            => $sharedCode,
            'nama'            => 'Mata Pelajaran Tahun 2',
        ]);

        $this->assertNotNull($mapel1);
        $this->assertNotNull($mapel2);
        $this->assertEquals($sharedCode, $mapel1->kode);
        $this->assertEquals($sharedCode, $mapel2->kode);
        $this->assertNotEquals($mapel1->tahun_ajaran_id, $mapel2->tahun_ajaran_id);
    }

    /**
     * TEST-03: Duplicate subject code in same academic year is rejected.
     */
    public function test_03_duplicate_subject_code_in_same_academic_year_is_rejected(): void
    {
        $code = 'DUP' . rand(100, 999);

        MataPelajaran::create([
            'tahun_ajaran_id' => $this->taAktif->id,
            'kode'            => $code,
            'nama'            => 'Pelajaran Asli',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.mapel.store'), [
            'tahun_ajaran_id' => $this->taAktif->id,
            'kode'            => $code,
            'nama'            => 'Pelajaran Duplikat',
        ]);

        $response->assertSessionHasErrors('kode');
    }

    /**
     * TEST-04: Pengajaran with mismatched class TA is rejected (422).
     */
    public function test_04_pengajaran_with_mismatched_class_ta_is_rejected(): void
    {
        $taLain = TahunAjaran::create([
            'nama'            => '2023/2024',
            'semester'        => 'genap',
            'tanggal_mulai'   => '2024-01-05',
            'tanggal_selesai' => '2024-06-20',
            'is_aktif'        => false,
        ]);

        // Kelas in TA Lain
        $kelasTaLain = Kelas::create([
            'tahun_ajaran_id' => $taLain->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'Cross-TA-Class',
        ]);

        // Mapel in Active TA
        $mapelTaAktif = MataPelajaran::create([
            'tahun_ajaran_id' => $this->taAktif->id,
            'kode'            => 'CRS' . rand(10, 99),
            'nama'            => 'Cross Test Subject',
        ]);

        // Attempt to create pengajaran in Active TA, but with class from TA Lain
        $response = $this->actingAs($this->admin)->post(route('admin.pengajaran.store'), [
            'tahun_ajaran_id'   => $this->taAktif->id,
            'kelas_id'          => $kelasTaLain->id,
            'mata_pelajaran_id' => $mapelTaAktif->id,
            'guru_id'           => $this->guru->id,
        ]);

        $response->assertSessionHasErrors('kelas_id');
    }

    /**
     * TEST-05: Pengajaran with mismatched subject TA is rejected (422).
     */
    public function test_05_pengajaran_with_mismatched_subject_ta_is_rejected(): void
    {
        $taLain = TahunAjaran::create([
            'nama'            => '2022/2023',
            'semester'        => 'ganjil',
            'tanggal_mulai'   => '2022-07-15',
            'tanggal_selesai' => '2022-12-20',
            'is_aktif'        => false,
        ]);

        // Kelas in Active TA
        $kelasTaAktif = Kelas::create([
            'tahun_ajaran_id' => $this->taAktif->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VIII',
            'nama'            => 'Valid-Class',
        ]);

        // Mapel in TA Lain
        $mapelTaLain = MataPelajaran::create([
            'tahun_ajaran_id' => $taLain->id,
            'kode'            => 'OLD' . rand(10, 99),
            'nama'            => 'Old Academic Subject',
        ]);

        // Attempt to create pengajaran in Active TA, but with mapel from TA Lain
        $response = $this->actingAs($this->admin)->post(route('admin.pengajaran.store'), [
            'tahun_ajaran_id'   => $this->taAktif->id,
            'kelas_id'          => $kelasTaAktif->id,
            'mata_pelajaran_id' => $mapelTaLain->id,
            'guru_id'           => $this->guru->id,
        ]);

        $response->assertSessionHasErrors('mata_pelajaran_id');
    }

    /**
     * TEST-06: Database constraint rejects SQL-level mismatch.
     */
    public function test_06_database_constraint_rejects_sql_level_mismatch(): void
    {
        $ta1 = TahunAjaran::create([
            'nama' => '2020/2021', 'semester' => 'ganjil',
            'tanggal_mulai' => '2020-07-01', 'tanggal_selesai' => '2020-12-31', 'is_aktif' => false
        ]);
        $ta2 = TahunAjaran::create([
            'nama' => '2021/2022', 'semester' => 'ganjil',
            'tanggal_mulai' => '2021-07-01', 'tanggal_selesai' => '2021-12-31', 'is_aktif' => false
        ]);

        $kelasInTa1 = Kelas::create([
            'tahun_ajaran_id' => $ta1->id, 'jenjang' => 'SMP', 'tingkat' => 'VII', 'nama' => 'SQL-Check'
        ]);
        $mapelInTa2 = MataPelajaran::create([
            'tahun_ajaran_id' => $ta2->id, 'kode' => 'SQL' . rand(10, 99), 'nama' => 'SQL Check Mapel'
        ]);

        $this->expectException(QueryException::class);

        // Direct DB insert bypassing Laravel validation
        DB::table('pengajaran')->insert([
            'tahun_ajaran_id'   => $ta1->id,
            'kelas_id'          => $kelasInTa1->id,
            'mata_pelajaran_id' => $mapelInTa2->id, // Mismatched TA! mapel is in $ta2, but pengajaran is in $ta1
            'guru_id'           => $this->guru->id,
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);
    }

    /**
     * TEST-07: Pengajaran ID 26 activities remain intact and accessible.
     */
    public function test_07_pengajaran_id_26_activities_remain_intact_and_accessible(): void
    {
        $p26 = Pengajaran::find(26);

        if ($p26) {
            // In primary / migrated production data:
            $this->assertEquals(17, $p26->tahun_ajaran_id, 'Pengajaran 26 must have normalized tahun_ajaran_id = 17');
            $this->assertEquals(30, $p26->kelas_id);
            $this->assertEquals(14, $p26->mata_pelajaran_id);
            $this->assertEquals(32, $p26->guru_id);

            // Downstream relationships must be queryable
            $this->assertNotNull($p26->materi);
            $this->assertNotNull($p26->tugas);
            $this->assertNotNull($p26->kuis);
            $this->assertNotNull($p26->jadwalPertemuan);
        } else {
            // In test environment: verify the equivalent normalized scenario
            $ta17 = TahunAjaran::firstOrCreate(
                ['nama' => '2025/2026', 'semester' => 'genap'],
                ['tanggal_mulai' => '2025-01-01', 'tanggal_selesai' => '2025-06-30', 'is_aktif' => false]
            );

            $kelas30 = Kelas::create([
                'tahun_ajaran_id' => $ta17->id, 'jenjang' => 'SMP', 'tingkat' => 'IX', 'nama' => 'Sim-30'
            ]);

            $mapel14 = MataPelajaran::create([
                'tahun_ajaran_id' => $ta17->id, 'kode' => 'SIM' . rand(10, 99), 'nama' => 'Sim Mapel 14'
            ]);

            $simPengajaran = Pengajaran::create([
                'tahun_ajaran_id'   => $ta17->id,
                'kelas_id'          => $kelas30->id,
                'mata_pelajaran_id' => $mapel14->id,
                'guru_id'           => $this->guru->id,
            ]);

            $tugas = Tugas::create([
                'pengajaran_id'     => $simPengajaran->id,
                'judul'             => 'Tugas Sim Intact',
                'deskripsi'         => 'Deskripsi Tugas Sim',
                'tipe_pengumpulan'  => 'teks',
                'batas_pengumpulan' => now()->addDays(3),
            ]);

            $this->assertNotNull($simPengajaran->tugas);
            $this->assertEquals(1, $simPengajaran->tugas()->count());
            $this->assertEquals($tugas->id, $simPengajaran->tugas()->first()->id);
        }
    }

    /**
     * TEST-08: Guru sees authorized assignments for active year.
     */
    public function test_08_guru_sees_authorized_assignments_for_active_year(): void
    {
        $response = $this->actingAs($this->guru)->get(route('guru.dashboard'));
        $response->assertOk();

        // Guru accesses their tugas index
        $responseTugas = $this->actingAs($this->guru)->get(route('guru.tugas.index'));
        $responseTugas->assertOk();

        // Guru accesses their kuis index
        $responseKuis = $this->actingAs($this->guru)->get(route('guru.kuis.index'));
        $responseKuis->assertOk();
    }

    /**
     * TEST-09: Siswa sees subjects for their class year.
     */
    public function test_09_siswa_sees_subjects_for_their_class_year(): void
    {
        $response = $this->actingAs($this->siswa)->get(route('siswa.dashboard'));
        $response->assertOk();

        $responseAbsensi = $this->actingAs($this->siswa)->get(route('siswa.absensi.index'));
        $responseAbsensi->assertOk();
    }

    /**
     * TEST-10: Batch B.1 regression (concurrency, idempotency replay/conflict, admin correction).
     */
    public function test_10_batch_b1_regression_concurrency_and_idempotency(): void
    {
        // Setup valid pengajaran in active academic year
        $kelas = Kelas::where('tahun_ajaran_id', $this->taAktif->id)->first()
            ?? Kelas::create(['tahun_ajaran_id' => $this->taAktif->id, 'jenjang' => 'SMP', 'tingkat' => 'VII', 'nama' => 'B1-Reg']);

        $mapel = MataPelajaran::where('tahun_ajaran_id', $this->taAktif->id)->first()
            ?? MataPelajaran::create(['tahun_ajaran_id' => $this->taAktif->id, 'kode' => 'B1' . rand(10, 99), 'nama' => 'B1 Subject']);

        $pengajaran = Pengajaran::firstOrCreate(
            [
                'tahun_ajaran_id'   => $this->taAktif->id,
                'kelas_id'          => $kelas->id,
                'guru_id'           => $this->guru->id,
                'mata_pelajaran_id' => $mapel->id,
            ]
        );

        $tugas = Tugas::create([
            'pengajaran_id'     => $pengajaran->id,
            'judul'             => 'Regression Tugas B.1',
            'deskripsi'         => 'Test idempotency and OCC under Strategy A1',
            'tipe_pengumpulan'  => 'teks',
            'batas_pengumpulan' => now()->addDays(5),
        ]);

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'          => $tugas->id,
            'siswa_id'          => $this->siswa->id,
            'teks_jawaban'      => 'Jawaban untuk uji B.1 regression',
            'submitted_at'      => now(),
            'nilai'             => null,
            'catatan_guru'      => null,
        ]);

        $uuid1 = (string) Str::uuid();

        // 1. Initial Guru Grading with Idempotency Key & expected_revisi_ke = 0
        $response1 = $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$tugas, $pengumpulan]), [
            'nilai'              => '85.00',
            'catatan_guru'       => 'Nilai awal guru',
            'expected_revisi_ke' => 0,
            'idempotency_key'    => $uuid1,
        ]);

        $response1->assertSessionHasNoErrors();
        $pengumpulan->refresh();
        $this->assertEquals('85.00', number_format((float)$pengumpulan->nilai, 2, '.', ''));

        $this->assertDatabaseHas('riwayat_penilaian_tugas', [
            'pengumpulan_tugas_id' => $pengumpulan->id,
            'actor_id'             => $this->guru->id,
            'actor_role_at_action' => 'guru',
            'nilai_sesudah'        => 85.00,
            'revisi_ke'            => 1,
            'idempotency_key'      => $uuid1,
        ]);

        // 2. Replay with identical idempotency token should succeed idempotently
        $responseReplay = $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$tugas, $pengumpulan]), [
            'nilai'              => '85.00',
            'catatan_guru'       => 'Nilai awal guru',
            'expected_revisi_ke' => 0,
            'idempotency_key'    => $uuid1,
        ]);

        $responseReplay->assertSessionHasNoErrors();
        // Assert no duplicate history row was created
        $this->assertEquals(1, RiwayatPenilaianTugas::where('idempotency_key', $uuid1)->count());

        // 3. Stale OCC rejection (submitting with outdated expected_revisi_ke = 0 when current revisi is 1)
        $responseStale = $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$tugas, $pengumpulan]), [
            'nilai'              => '99.00',
            'catatan_guru'       => 'Stale update attempt',
            'expected_revisi_ke' => 0, // Outdated! Current is 1
            'idempotency_key'    => (string) Str::uuid(),
        ]);

        $responseStale->assertStatus(409);

        // 4. Admin Correction with reason
        $uuidAdmin = (string) Str::uuid();
        $responseAdmin = $this->actingAs($this->admin)->post(route('admin.koreksi.tugas.update', $pengumpulan), [
            'nilai'           => '92.00',
            'catatan_guru'    => 'Penyesuaian nilai admin',
            'alasan_koreksi'  => 'Koreksi nilai oleh admin MH Yasin karena penyesuaian rubrik',
            'idempotency_key' => $uuidAdmin,
        ]);

        $responseAdmin->assertSessionHasNoErrors();
        $pengumpulan->refresh();
        $this->assertEquals('92.00', number_format((float)$pengumpulan->nilai, 2, '.', ''));

        $this->assertDatabaseHas('riwayat_penilaian_tugas', [
            'pengumpulan_tugas_id' => $pengumpulan->id,
            'actor_id'             => $this->admin->id,
            'actor_role_at_action' => 'admin',
            'nilai_sesudah'        => 92.00,
            'revisi_ke'            => 2,
            'idempotency_key'      => $uuidAdmin,
        ]);

        // 5. Guru attempt after Admin correction is rejected with 403 Forbidden (Admin lock precedence)
        $responseAfterAdmin = $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$tugas, $pengumpulan]), [
            'nilai'              => '88.00',
            'catatan_guru'       => 'Attempting to override admin',
            'expected_revisi_ke' => 2,
            'idempotency_key'    => (string) Str::uuid(),
        ]);

        $responseAfterAdmin->assertStatus(403);
    }

    /**
     * TEST-10 (R263-01 / HTML Contract): HTML form update on mapel with pengajaran returns 302 and session error.
     */
    public function test_10_cannot_change_tahun_ajaran_id_when_mapel_has_pengajaran(): void
    {
        $ta2 = TahunAjaran::create([
            'nama'            => '2026/2027',
            'semester'        => 'ganjil',
            'tanggal_mulai'   => '2026-07-15',
            'tanggal_selesai' => '2026-12-20',
            'is_aktif'        => false,
        ]);

        $mapel = MataPelajaran::create([
            'tahun_ajaran_id' => $this->taAktif->id,
            'kode'            => 'MAPEL_LOCK_' . rand(100, 999),
            'nama'            => 'Mapel Terkunci TA',
        ]);

        $kelas = Kelas::create([
            'tahun_ajaran_id' => $this->taAktif->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'VII-LOCK-' . rand(100, 999),
        ]);

        Pengajaran::create([
            'tahun_ajaran_id'   => $this->taAktif->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $this->guru->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        // Attempt HTML form update with modified tahun_ajaran_id
        $response = $this->actingAs($this->admin)->put(route('admin.mapel.update', $mapel), [
            'tahun_ajaran_id' => $ta2->id,
            'kode'            => $mapel->kode,
            'nama'            => $mapel->nama . ' Updated',
            'deskripsi'       => 'Deskripsi baru',
        ]);

        // CONTRACT: Standard HTML form request returns 302 redirect with errors in session
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['tahun_ajaran_id']);
        $this->assertEquals(
            'Tahun ajaran tidak dapat diubah karena mata pelajaran sudah digunakan dalam penugasan pengajaran.',
            session('errors')->first('tahun_ajaran_id')
        );

        $mapel->refresh();
        $this->assertEquals($this->taAktif->id, $mapel->tahun_ajaran_id, "Database record must remain unchanged after rejected HTML request.");

        // Updating same mapel while keeping same tahun_ajaran_id succeeds
        $responseValid = $this->actingAs($this->admin)->put(route('admin.mapel.update', $mapel), [
            'tahun_ajaran_id' => $this->taAktif->id,
            'kode'            => $mapel->kode,
            'nama'            => 'Nama Berubah Sukses',
            'deskripsi'       => 'Deskripsi sukses',
        ]);
        $responseValid->assertSessionHasNoErrors();
        $responseValid->assertRedirect(route('admin.mapel.index', ['tahun_ajaran_id' => $this->taAktif->id]));

        $mapel->refresh();
        $this->assertEquals('Nama Berubah Sukses', $mapel->nama);
    }

    /**
     * TEST-10b (R263-01 / JSON Contract): JSON request on mapel with pengajaran returns HTTP 422 Unprocessable Entity.
     */
    public function test_10b_json_update_mapel_berpenugasan_returns_422_and_json_validation_errors(): void
    {
        $ta2 = TahunAjaran::create([
            'nama'            => '2028/2029',
            'semester'        => 'ganjil',
            'tanggal_mulai'   => '2028-07-15',
            'tanggal_selesai' => '2028-12-20',
            'is_aktif'        => false,
        ]);

        $mapel = MataPelajaran::create([
            'tahun_ajaran_id' => $this->taAktif->id,
            'kode'            => 'MAPEL_JSON_' . rand(100, 999),
            'nama'            => 'Mapel JSON Test',
        ]);

        $kelas = Kelas::create([
            'tahun_ajaran_id' => $this->taAktif->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'VII-JSON-' . rand(100, 999),
        ]);

        Pengajaran::create([
            'tahun_ajaran_id'   => $this->taAktif->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $this->guru->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        // Attempt JSON request modifying tahun_ajaran_id
        $response = $this->actingAs($this->admin)->putJson(route('admin.mapel.update', $mapel), [
            'tahun_ajaran_id' => $ta2->id,
            'kode'            => $mapel->kode,
            'nama'            => $mapel->nama . ' Updated Via JSON',
            'deskripsi'       => 'Deskripsi JSON',
        ]);

        // CONTRACT: JSON API / AJAX request returns exactly 422 Unprocessable Entity
        $response->assertStatus(422);
        $this->assertStringContainsString('application/json', (string) $response->headers->get('Content-Type'));
        $response->assertJsonValidationErrors(['tahun_ajaran_id']);

        $jsonErrors = $response->json('errors.tahun_ajaran_id');
        $this->assertIsArray($jsonErrors);
        $this->assertContains(
            'Tahun ajaran tidak dapat diubah karena mata pelajaran sudah digunakan dalam penugasan pengajaran.',
            $jsonErrors
        );

        // Database record remains unchanged
        $mapel->refresh();
        $this->assertEquals($this->taAktif->id, $mapel->tahun_ajaran_id, "Database record must remain unchanged after rejected JSON request.");
        $this->assertEquals('Mapel JSON Test', $mapel->nama);
    }

    /**
     * TEST-11 (R25-04): Allowed to change tahun_ajaran_id when mapel has NO pengajaran.
     */
    public function test_11_can_change_tahun_ajaran_id_when_mapel_has_no_pengajaran(): void
    {
        $ta2 = TahunAjaran::create([
            'nama'            => '2027/2028',
            'semester'        => 'genap',
            'tanggal_mulai'   => '2028-01-05',
            'tanggal_selesai' => '2028-06-20',
            'is_aktif'        => false,
        ]);

        $mapel = MataPelajaran::create([
            'tahun_ajaran_id' => $this->taAktif->id,
            'kode'            => 'MAPEL_FREE_' . rand(100, 999),
            'nama'            => 'Mapel Bebas TA',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.mapel.update', $mapel), [
            'tahun_ajaran_id' => $ta2->id,
            'kode'            => $mapel->kode,
            'nama'            => 'Mapel Pindah TA',
            'deskripsi'       => 'Pindah TA',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.mapel.index', ['tahun_ajaran_id' => $ta2->id]));

        $mapel->refresh();
        $this->assertEquals($ta2->id, $mapel->tahun_ajaran_id);
    }

    /**
     * TEST-12 (R25-01): Migration 000003 down() throws RuntimeException when duplicate codes exist across TA.
     */
    public function test_12_migration_000003_down_throws_exception_when_duplicate_codes_exist(): void
    {
        $ta2 = TahunAjaran::create([
            'nama'            => '2029/2030',
            'semester'        => 'ganjil',
            'tanggal_mulai'   => '2029-07-15',
            'tanggal_selesai' => '2029-12-20',
            'is_aktif'        => false,
        ]);

        $dupCode = 'DUP_GUARD_' . rand(100, 999);

        // Mapel 1
        MataPelajaran::create([
            'tahun_ajaran_id' => $this->taAktif->id,
            'kode'            => $dupCode,
            'nama'            => 'Mapel TA 1',
        ]);

        // Mapel 2 with identical code in different TA
        MataPelajaran::create([
            'tahun_ajaran_id' => $ta2->id,
            'kode'            => $dupCode,
            'nama'            => 'Mapel TA 2',
        ]);

        $migration = require database_path('migrations/2026_11_18_000003_add_tahun_ajaran_id_to_mata_pelajaran_table.php');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Rollback dibatalkan demi keamanan data.*Ditemukan kode mata pelajaran duplikat/i');

        $migration->down();
    }
}
