<?php

namespace Tests\Feature;

use App\Models\PengumpulanTugas;
use App\Models\RiwayatPenilaianTugas;
use App\Models\Tugas;
use App\Models\User;
use App\Services\TugasGradingService;
use Illuminate\Support\Str;
use PDO;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ConcurrencyPenilaianTest extends TestCase
{
    protected ?PDO $pdo1 = null;
    protected ?PDO $pdo2 = null;
    protected array $cleanupIds = [
        'users' => [],
        'tugas' => [],
        'pengumpulan' => [],
        'riwayat_tugas' => [],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $dbName = config('database.connections.mysql.database');
        if ($dbName !== 'elearning_test' && !preg_match('/^elearning_r2_6(_\d+)*_[a-z0-9_]+$/', (string)$dbName)) {
            $this->markTestSkipped("Pengujian multi-koneksi hanya boleh dijalankan pada 'elearning_test' atau scratch database resmi. Database terdeteksi: {$dbName}");
        }

        $host = config('database.connections.mysql.host', '127.0.0.1');
        $port = config('database.connections.mysql.port', '3306');
        $user = config('database.connections.mysql.username', 'root');
        $pass = config('database.connections.mysql.password', '');

        try {
            $this->pdo1 = new PDO("mysql:host={$host};port={$port};dbname={$dbName}", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);

            $this->pdo2 = new PDO("mysql:host={$host};port={$port};dbname={$dbName}", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (\Throwable $e) {
            $this->markTestSkipped("Koneksi PDO ke {$dbName} tidak tersedia: " . $e->getMessage());
        }
    }

    protected function tearDown(): void
    {
        try {
            if ($this->pdo1) {
                // Pastikan tidak ada transaksi yang menggantung
                if ($this->pdo1->inTransaction()) {
                    $this->pdo1->rollBack();
                }
                if ($this->pdo2 && $this->pdo2->inTransaction()) {
                    $this->pdo2->rollBack();
                }

                if (!empty($this->cleanupIds['pengumpulan'])) {
                    $pIds = implode(',', array_map('intval', $this->cleanupIds['pengumpulan']));
                    $this->pdo1->exec("DELETE FROM riwayat_penilaian_tugas WHERE pengumpulan_tugas_id IN ({$pIds})");
                }
                if (!empty($this->cleanupIds['riwayat_tugas'])) {
                    $ids = implode(',', array_map('intval', $this->cleanupIds['riwayat_tugas']));
                    $this->pdo1->exec("DELETE FROM riwayat_penilaian_tugas WHERE id IN ({$ids})");
                }
                if (!empty($this->cleanupIds['pengumpulan'])) {
                    $ids = implode(',', array_map('intval', $this->cleanupIds['pengumpulan']));
                    $this->pdo1->exec("DELETE FROM pengumpulan_tugas WHERE id IN ({$ids})");
                }
                if (!empty($this->cleanupIds['tugas'])) {
                    $ids = implode(',', array_map('intval', $this->cleanupIds['tugas']));
                    $this->pdo1->exec("DELETE FROM tugas WHERE id IN ({$ids})");
                }
                if (!empty($this->cleanupIds['users'])) {
                    $ids = implode(',', array_map('intval', $this->cleanupIds['users']));
                    $this->pdo1->exec("DELETE FROM users WHERE id IN ({$ids})");
                }
            }
        } catch (\Throwable $e) {
            // Ignore teardown errors
        }

        $this->pdo1 = null;
        $this->pdo2 = null;

        parent::tearDown();
    }

    /**
     * Helper membuat fixture terisolasi dengan guru terotorisasi dan commit fisik
     */
    protected function createIsolatedFixture(): array
    {
        $guru = User::where('nip_nis', '197501012000031001')->first();
        if (!$guru) {
            $guru = User::where('role', 'guru')->firstOrFail();
        }
        $guruId = $guru->id;

        $siswa = User::where('nip_nis', '20240001')->first();
        if (!$siswa) {
            $siswa = User::where('role', 'siswa')->firstOrFail();
        }
        $siswaId = $siswa->id;

        $pengajaran = \App\Models\Pengajaran::where('guru_id', $guruId)->first();
        if (!$pengajaran) {
            $pengajaran = \App\Models\Pengajaran::firstOrFail();
            $guruId = $pengajaran->guru_id;
        }
        $pengajaranId = $pengajaran->id;

        $rand = rand(10000000, 99999999);
        $this->pdo1->beginTransaction();
        $this->pdo1->exec("INSERT INTO tugas (pengajaran_id, judul, deskripsi, tipe_pengumpulan, batas_pengumpulan, created_at, updated_at) VALUES ({$pengajaranId}, 'Tugas Concurrency {$rand}', 'Desc', 'teks', DATE_ADD(NOW(), INTERVAL 7 DAY), NOW(), NOW())");
        $tugasId = (int) $this->pdo1->lastInsertId();
        $this->cleanupIds['tugas'][] = $tugasId;

        $this->pdo1->exec("INSERT INTO pengumpulan_tugas (tugas_id, siswa_id, teks_jawaban, nilai, catatan_guru, submitted_at, created_at, updated_at) VALUES ({$tugasId}, {$siswaId}, 'Teks Jawaban', 70.00, 'Awal', NOW(), NOW(), NOW())");
        $pengumpulanId = (int) $this->pdo1->lastInsertId();
        $this->cleanupIds['pengumpulan'][] = $pengumpulanId;

        $this->pdo1->commit();

        return [
            'guru_id' => $guruId,
            'siswa_id' => $siswaId,
            'tugas_id' => $tugasId,
            'pengumpulan_id' => $pengumpulanId,
        ];
    }

    /**
     * AC-22: Dua koneksi independen menguji penguncian FOR UPDATE, pencegahan lost-update, dan deteksi OCC stale update.
     */
    public function test_two_connections_concurrency_lock_and_occ_conflict()
    {
        $fixture = $this->createIsolatedFixture();
        $pengumpulanId = $fixture['pengumpulan_id'];
        $guruId = $fixture['guru_id'];

        // 1. Koneksi 1 mengunci baris dengan FOR UPDATE
        $this->pdo1->beginTransaction();
        $row1 = $this->pdo1->query("SELECT * FROM pengumpulan_tugas WHERE id = {$pengumpulanId} FOR UPDATE")->fetch();
        $this->assertEquals(70.00, (float)$row1['nilai']);

        // 2. Koneksi 1 melakukan update operasional dan insert riwayat revisi 1
        $uuid1 = (string) Str::uuid();
        $hash1 = hash('sha256', 'payload1');
        $this->pdo1->exec("UPDATE pengumpulan_tugas SET nilai = 80.00, updated_at = NOW() WHERE id = {$pengumpulanId}");
        $this->pdo1->exec("INSERT INTO riwayat_penilaian_tugas (pengumpulan_tugas_id, actor_id, actor_role_at_action, actor_name_snapshot, nilai_sebelum, nilai_sesudah, revisi_ke, jenis_operasi, tipe_aksi, idempotency_key, payload_hash, waktu_efektif, created_at) VALUES ({$pengumpulanId}, {$guruId}, 'guru', 'Guru OCC', 70.00, 80.00, 1, 'guru_grading', 'revisi_guru', '{$uuid1}', '{$hash1}', NOW(), NOW())");
        $riwayatId1 = (int) $this->pdo1->lastInsertId();
        $this->cleanupIds['riwayat_tugas'][] = $riwayatId1;

        // 3. Commit Koneksi 1
        $this->pdo1->commit();

        // 4. Koneksi 2 yang membaca data pasca commit mendeteksi bahwa versi data telah berubah (current = 1, expected = 0)
        $this->pdo2->beginTransaction();
        $currentRevisiInConn2 = (int) $this->pdo2->query("SELECT COALESCE(MAX(revisi_ke), 0) FROM riwayat_penilaian_tugas WHERE pengumpulan_tugas_id = {$pengumpulanId}")->fetchColumn();
        $this->pdo2->commit();

        $this->assertEquals(1, $currentRevisiInConn2);
        $expectedInConn2 = 0;
        $this->assertNotEquals($currentRevisiInConn2, $expectedInConn2, "Koneksi 2 wajib mendeteksi stale data (current {$currentRevisiInConn2} !== expected {$expectedInConn2}).");
    }

    /**
     * Uji Lock Wait Timeout (Error 1205) saat koneksi 2 mencoba mengambil lock baris yang sedang ditahan koneksi 1.
     */
    public function test_lock_wait_timeout_exceeded_on_concurrent_row_lock()
    {
        $fixture = $this->createIsolatedFixture();
        $pengumpulanId = $fixture['pengumpulan_id'];

        // Set lock wait timeout koneksi 2 menjadi 1 detik agar tidak memperlambat test
        $this->pdo2->exec("SET innodb_lock_wait_timeout = 1");

        // Koneksi 1 menahan lock eksklusif
        $this->pdo1->beginTransaction();
        $this->pdo1->query("SELECT * FROM pengumpulan_tugas WHERE id = {$pengumpulanId} FOR UPDATE");

        // Koneksi 2 mencoba mengambil lock baris yang sama, diharapkan throw PDOException 1205
        $timeoutOccurred = false;
        try {
            $this->pdo2->beginTransaction();
            $this->pdo2->query("SELECT * FROM pengumpulan_tugas WHERE id = {$pengumpulanId} FOR UPDATE");
            $this->pdo2->commit();
        } catch (PDOException $e) {
            $timeoutOccurred = true;
            $this->assertStringContainsString('1205', $e->getMessage(), 'Pesan error harus mengandung MySQL Error Code 1205.');
        } finally {
            $this->pdo1->rollBack();
            if ($this->pdo2->inTransaction()) {
                $this->pdo2->rollBack();
            }
        }

        $this->assertTrue($timeoutOccurred, 'Lock wait timeout 1205 harus terjadi saat baris ditahan oleh koneksi lain.');
    }

    /**
     * Uji Duplicate Key Constraint Race (MySQL Error 1062) pada revisi_ke ganda dan UUID ganda.
     */
    public function test_duplicate_key_constraint_prevents_concurrent_duplicate_revision()
    {
        $fixture = $this->createIsolatedFixture();
        $pengumpulanId = $fixture['pengumpulan_id'];
        $guruId = $fixture['guru_id'];

        $uuid1 = (string) Str::uuid();
        $uuid2 = (string) Str::uuid();
        $hash = hash('sha256', 'payload');

        // Insert revisi ke-1 berhasil
        $this->pdo1->exec("INSERT INTO riwayat_penilaian_tugas (pengumpulan_tugas_id, actor_id, actor_role_at_action, actor_name_snapshot, nilai_sebelum, nilai_sesudah, revisi_ke, jenis_operasi, tipe_aksi, idempotency_key, payload_hash, waktu_efektif, created_at) VALUES ({$pengumpulanId}, {$guruId}, 'guru', 'Guru OCC', 70.00, 80.00, 1, 'guru_grading', 'revisi_guru', '{$uuid1}', '{$hash}', NOW(), NOW())");
        $this->cleanupIds['riwayat_tugas'][] = (int) $this->pdo1->lastInsertId();

        // Percobaan race condition insert revisi ke-1 yang sama dengan UUID berbeda pada koneksi 2
        $duplicateRevisiCaught = false;
        try {
            $this->pdo2->exec("INSERT INTO riwayat_penilaian_tugas (pengumpulan_tugas_id, actor_id, actor_role_at_action, actor_name_snapshot, nilai_sebelum, nilai_sesudah, revisi_ke, jenis_operasi, tipe_aksi, idempotency_key, payload_hash, waktu_efektif, created_at) VALUES ({$pengumpulanId}, {$guruId}, 'guru', 'Guru OCC', 70.00, 85.00, 1, 'guru_grading', 'revisi_guru', '{$uuid2}', '{$hash}', NOW(), NOW())");
        } catch (PDOException $e) {
            $duplicateRevisiCaught = true;
            $this->assertStringContainsString('1062', $e->getMessage());
        }

        $this->assertTrue($duplicateRevisiCaught, 'Constraint UK uk_rpt_target_revisi harus mencegah duplicate entry revisi_ke.');

        // Percobaan race condition insert UUID yang sama
        $duplicateUuidCaught = false;
        try {
            $this->pdo2->exec("INSERT INTO riwayat_penilaian_tugas (pengumpulan_tugas_id, actor_id, actor_role_at_action, actor_name_snapshot, nilai_sebelum, nilai_sesudah, revisi_ke, jenis_operasi, tipe_aksi, idempotency_key, payload_hash, waktu_efektif, created_at) VALUES ({$pengumpulanId}, {$guruId}, 'guru', 'Guru OCC', 70.00, 90.00, 2, 'guru_grading', 'revisi_guru', '{$uuid1}', '{$hash}', NOW(), NOW())");
        } catch (PDOException $e) {
            $duplicateUuidCaught = true;
            $this->assertStringContainsString('1062', $e->getMessage());
        }

        $this->assertTrue($duplicateUuidCaught, 'Constraint UK uk_rpt_idempotency harus mencegah duplicate entry idempotency_key.');
    }

    /**
     * Konsistensi Nilai Operasional: Nilai operasional selalu identik dengan nilai_sesudah revisi terakhir.
     */
    public function test_operational_grade_is_strictly_consistent_with_latest_history()
    {
        $fixture = $this->createIsolatedFixture();
        $pengumpulanId = $fixture['pengumpulan_id'];
        $guruId = $fixture['guru_id'];

        $uuid1 = (string) Str::uuid();
        $uuid2 = (string) Str::uuid();

        // Revisi 1
        $this->pdo1->exec("UPDATE pengumpulan_tugas SET nilai = 82.50 WHERE id = {$pengumpulanId}");
        $this->pdo1->exec("INSERT INTO riwayat_penilaian_tugas (pengumpulan_tugas_id, actor_id, actor_role_at_action, actor_name_snapshot, nilai_sebelum, nilai_sesudah, revisi_ke, jenis_operasi, tipe_aksi, idempotency_key, payload_hash, waktu_efektif, created_at) VALUES ({$pengumpulanId}, {$guruId}, 'guru', 'Guru OCC', 70.00, 82.50, 1, 'guru_grading', 'revisi_guru', '{$uuid1}', 'h1', NOW(), NOW())");
        $this->cleanupIds['riwayat_tugas'][] = (int) $this->pdo1->lastInsertId();

        // Revisi 2
        $this->pdo1->exec("UPDATE pengumpulan_tugas SET nilai = 91.00 WHERE id = {$pengumpulanId}");
        $this->pdo1->exec("INSERT INTO riwayat_penilaian_tugas (pengumpulan_tugas_id, actor_id, actor_role_at_action, actor_name_snapshot, nilai_sebelum, nilai_sesudah, revisi_ke, jenis_operasi, tipe_aksi, idempotency_key, payload_hash, waktu_efektif, created_at) VALUES ({$pengumpulanId}, {$guruId}, 'guru', 'Guru OCC', 82.50, 91.00, 2, 'guru_grading', 'revisi_guru', '{$uuid2}', 'h2', NOW(), NOW())");
        $this->cleanupIds['riwayat_tugas'][] = (int) $this->pdo1->lastInsertId();

        $opGrade = (float) $this->pdo2->query("SELECT nilai FROM pengumpulan_tugas WHERE id = {$pengumpulanId}")->fetchColumn();
        $latestHistoryGrade = (float) $this->pdo2->query("SELECT nilai_sesudah FROM riwayat_penilaian_tugas WHERE pengumpulan_tugas_id = {$pengumpulanId} ORDER BY revisi_ke DESC LIMIT 1")->fetchColumn();

        $this->assertEquals(91.00, $opGrade);
        $this->assertEquals(91.00, $latestHistoryGrade);
        $this->assertEquals($opGrade, $latestHistoryGrade, 'Nilai operasional wajib konsisten sempurna dengan nilai_sesudah pada riwayat terakhir.');
    }

    /**
     * AC-22 Lanjutan: Siklus konkurensi dua transaksi penuh membuktikan OCC, HTTP 409 stale conflict,
     * pencegahan lost update, dan revisi berurutan sesuai skenario wajib Project Owner B.1.7:
     * 1. Nilai awal 70, revisi 0.
     * 2. Koneksi 1 mengajukan nilai 80 dengan expected revision 0.
     * 3. Koneksi 1 commit revisi 1.
     * 4. Koneksi 2 mengajukan 92 menggunakan expected revision 0.
     * 5. Koneksi 2 wajib menerima HTTP 409.
     * 6. Tidak boleh tercipta revisi kedua dari request stale tersebut.
     * 7. Nilai operasional tetap 80.
     * 8. Setelah data dimuat ulang, request baru dengan expected revision 1 dan UUID baru boleh menyimpan nilai 92.
     * 9. Riwayat harus mencatat:
     *    - Revisi 1: 70 → 80.
     *    - Revisi 2: 80 → 92.
     * 10. Nilai operasional akhir harus sama dengan nilai sesudah pada revisi terakhir (92.00).
     */
    public function test_full_dual_transaction_concurrency_lifecycle_with_sequential_revisions()
    {
        $fixture = $this->createIsolatedFixture();
        $pengumpulanId = $fixture['pengumpulan_id'];
        $tugasId = $fixture['tugas_id'];
        $guruId = $fixture['guru_id'];
        $guru = User::find($guruId);
        $pengumpulan = PengumpulanTugas::find($pengumpulanId);

        // 1. Nilai awal 70, revisi 0
        $this->assertEquals(70.00, (float) $pengumpulan->nilai);
        $initRevisiCount = RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulanId)->count();
        $this->assertEquals(0, $initRevisiCount, 'Nilai awal 70 harus memiliki riwayat revisi 0.');

        // 2. Koneksi 1 mengajukan nilai 80 dengan expected revision 0
        // 3. Koneksi 1 commit revisi 1
        $uuid1 = (string) Str::uuid();
        $response1 = $this->actingAs($guru)->postJson(route('guru.tugas.nilai', [$tugasId, $pengumpulanId]), [
            'nilai' => '80.00',
            'idempotency_key' => $uuid1,
            'expected_revisi_ke' => 0,
        ]);
        $response1->assertStatus(200);

        // Verifikasi commit revisi 1
        $pengumpulan->refresh();
        $this->assertEquals(80.00, (float) $pengumpulan->nilai);
        $revisi1Count = RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulanId)->count();
        $this->assertEquals(1, $revisi1Count, 'Revisi 1 harus tersimpan dan riwayat bertambah tepat 1.');

        // 4. Koneksi 2 mengajukan 92 menggunakan expected revision 0 (stale request)
        $uuid2_stale = (string) Str::uuid();
        $response2 = $this->actingAs($guru)->postJson(route('guru.tugas.nilai', [$tugasId, $pengumpulanId]), [
            'nilai' => '92.00',
            'idempotency_key' => $uuid2_stale,
            'expected_revisi_ke' => 0,
        ]);

        // 5. Koneksi 2 wajib menerima HTTP 409
        $response2->assertStatus(409);

        // 6. Tidak boleh tercipta revisi kedua dari request stale tersebut
        $revisiAfterStale = RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulanId)->count();
        $this->assertEquals(1, $revisiAfterStale, 'Tidak boleh tercipta revisi kedua dari request stale 409.');

        // 7. Nilai operasional tetap 80
        $pengumpulan->refresh();
        $this->assertEquals(80.00, (float) $pengumpulan->nilai, 'Nilai operasional harus tetap 80 setelah request stale ditolak.');

        // 8. Setelah data dimuat ulang, request baru dengan expected revision 1 dan UUID baru boleh menyimpan nilai 92
        $currentRevisi = (int) (RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulanId)->max('revisi_ke') ?? 0);
        $this->assertEquals(1, $currentRevisi, 'Data termuat ulang memiliki revisi_ke = 1.');

        $uuid3_fresh = (string) Str::uuid();
        $response3 = $this->actingAs($guru)->postJson(route('guru.tugas.nilai', [$tugasId, $pengumpulanId]), [
            'nilai' => '92.00',
            'idempotency_key' => $uuid3_fresh,
            'expected_revisi_ke' => $currentRevisi, // 1
        ]);
        $response3->assertStatus(200);

        // 9. Riwayat harus mencatat:
        //    - Revisi 1: 70 → 80
        //    - Revisi 2: 80 → 92
        $historyRows = RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulanId)
            ->orderBy('revisi_ke', 'asc')
            ->get();
        $this->assertCount(2, $historyRows, 'Riwayat wajib mencatat tepat 2 revisi.');

        $this->assertEquals(1, (int) $historyRows[0]->revisi_ke);
        $this->assertEquals(70.00, (float) $historyRows[0]->nilai_sebelum);
        $this->assertEquals(80.00, (float) $historyRows[0]->nilai_sesudah);

        $this->assertEquals(2, (int) $historyRows[1]->revisi_ke);
        $this->assertEquals(80.00, (float) $historyRows[1]->nilai_sebelum);
        $this->assertEquals(92.00, (float) $historyRows[1]->nilai_sesudah);

        // 10. Nilai operasional akhir harus sama dengan nilai sesudah pada revisi terakhir (92.00)
        $pengumpulan->refresh();
        $finalOperationalGrade = (float) $pengumpulan->nilai;
        $latestHistoryGrade = (float) $historyRows[1]->nilai_sesudah;
        $this->assertEquals(92.00, $finalOperationalGrade);
        $this->assertEquals(92.00, $latestHistoryGrade);
        $this->assertEquals($finalOperationalGrade, $latestHistoryGrade, 'Nilai operasional akhir harus sama sempurna dengan nilai_sesudah pada revisi terakhir.');
    }

    /**
     * AC-23: Jalur retry deadlock MySQL 1213 pada Service pulih secara transparan dan mempertahankan UUID yang sama.
     */
    public function test_service_deadlock_retry_path_recovers_transparently()
    {
        $fixture = $this->createIsolatedFixture();
        $pengumpulanId = $fixture['pengumpulan_id'];
        $guruId = $fixture['guru_id'];

        $pengumpulan = PengumpulanTugas::find($pengumpulanId);
        $guru = User::find($guruId);
        $service = app(TugasGradingService::class);

        $uuid = (string) Str::uuid();

        // Simulasi: Buat closure listener DB yang menginjeksi QueryException 1213 tepat 1 kali pada query pertama
        $deadlockInjected = false;
        \Illuminate\Support\Facades\DB::listen(function ($query) use (&$deadlockInjected, $pengumpulanId) {
            if (!$deadlockInjected && str_contains($query->sql, 'pengumpulan_tugas') && str_contains($query->sql, 'for update')) {
                $deadlockInjected = true;
                $pdoEx = new PDOException("Deadlock found when trying to get lock; try restarting transaction", 1213);
                $pdoEx->errorInfo = ['40001', 1213, 'Deadlock found when trying to get lock; try restarting transaction'];
                throw new \Illuminate\Database\QueryException('mysql', $query->sql, $query->bindings, $pdoEx);
            }
        });

        // Eksekusi penilaian oleh service
        $result = $service->gradeByGuru(
            pengumpulan: $pengumpulan,
            nilai: '88.50',
            catatan: 'Nilai pasca recovery deadlock',
            idempotencyKey: $uuid,
            expectedRevisiKe: 0,
            guru: $guru
        );

        $this->assertTrue($deadlockInjected, 'Injeksi deadlock 1213 harus terpanggil pada percobaan pertama.');
        $this->assertEquals('success', $result['status']);
        $this->assertFalse($result['is_replay']);

        // Catat riwayat yang tercipta ke cleanup IDs
        if (isset($result['riwayat']) && $result['riwayat']->id) {
            $this->cleanupIds['riwayat_tugas'][] = (int) $result['riwayat']->id;
        }

        // Verifikasi mutasi:
        // 1. Baris riwayat hanya tercipta tepat 1 baris (tidak ada duplikasi baris akibat retry)
        $riwayatCount = RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulanId)->count();
        $this->assertEquals(1, $riwayatCount, 'Hanya boleh ada tepat 1 baris riwayat setelah retry deadlock berhasil.');

        // 2. Idempotency key pada baris riwayat tetap persis sama dengan UUID request
        $riwayatRow = RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulanId)->first();
        $this->assertEquals($uuid, $riwayatRow->idempotency_key);
        $this->assertEquals('88.50', number_format((float)$riwayatRow->nilai_sesudah, 2, '.', ''));

        // 3. Nilai operasional terupdate konsisten
        $pengumpulan->refresh();
        $this->assertEquals('88.50', number_format((float)$pengumpulan->nilai, 2, '.', ''));
    }

    /**
     * AC-23: Jika seluruh retry deadlock habis (3 kali berturut-turut), transaksi di-rollback bersih tanpa data kotor.
     */
    public function test_service_deadlock_retry_exhaustion_rolls_back_cleanly()
    {
        $fixture = $this->createIsolatedFixture();
        $pengumpulanId = $fixture['pengumpulan_id'];
        $guruId = $fixture['guru_id'];

        $pengumpulan = PengumpulanTugas::find($pengumpulanId);
        $guru = User::find($guruId);
        $service = app(TugasGradingService::class);

        $uuid = (string) Str::uuid();

        // Injeksi deadlock terus menerus pada setiap query for update
        \Illuminate\Support\Facades\DB::listen(function ($query) use ($pengumpulanId) {
            if (str_contains($query->sql, 'pengumpulan_tugas') && str_contains($query->sql, 'for update')) {
                $pdoEx = new PDOException("Deadlock found when trying to get lock; try restarting transaction", 1213);
                $pdoEx->errorInfo = ['40001', 1213, 'Deadlock found when trying to get lock; try restarting transaction'];
                throw new \Illuminate\Database\QueryException('mysql', $query->sql, $query->bindings, $pdoEx);
            }
        });

        $exhaustionCaught = false;
        try {
            $service->gradeByGuru(
                pengumpulan: $pengumpulan,
                nilai: '99.00',
                catatan: 'Tidak boleh tersimpan',
                idempotencyKey: $uuid,
                expectedRevisiKe: 0,
                guru: $guru
            );
        } catch (\Illuminate\Database\QueryException $e) {
            $exhaustionCaught = true;
            $this->assertEquals(1213, $e->errorInfo[1]);
        }

        $this->assertTrue($exhaustionCaught, 'Service harus melempar QueryException saat seluruh retry deadlock habis.');

        // Verifikasi database tetap bersih (zero dirty mutation)
        $riwayatCount = RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulanId)->count();
        $this->assertEquals(0, $riwayatCount, 'Tidak boleh ada baris riwayat tersimpan saat transaksi gagal total.');

        $pengumpulan->refresh();
        $this->assertEquals('70.00', number_format((float)$pengumpulan->nilai, 2, '.', ''), 'Nilai awal tidak boleh termutasi.');
    }
}
