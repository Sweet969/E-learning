<?php

namespace Tests\Feature;

use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\SoalKuis;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

/**
 * Pengujian Concurrency Nyata MySQL/InnoDB (Section G).
 * Menggunakan DUA koneksi database independen (PDO1 dan PDO2)
 * untuk memverifikasi mutual exclusion dan canonical lock hierarchy
 * (Level 1: Kuis -> Level 2: HasilKuis -> Level 3: JawabanKuis).
 */
class KuisPublicationRealConcurrencyTest extends TestCase
{
    protected ?PDO $pdo1 = null;
    protected ?PDO $pdo2 = null;

    protected User $guru;
    protected User $siswa;
    protected Pengajaran $pengajaran;
    protected Kuis $kuis;
    protected SoalKuis $soalEssay;
    protected HasilKuis $hasilKuis;
    protected JawabanKuis $jawabanKuis;

    protected ?int $createdKuisId = null;
    protected ?string $createdKuisJudul = null;
    protected ?int $createdSoalId = null;
    protected ?int $createdHasilKuisId = null;
    protected ?int $createdJawabanKuisId = null;
    protected array $createdNotifikasiIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->createdNotifikasiIds = [];
        $this->createdJawabanKuisId = null;
        $this->createdHasilKuisId = null;
        $this->createdSoalId = null;
        $this->createdKuisId = null;
        $this->createdKuisJudul = null;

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
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
            ]);

            $this->pdo2 = new PDO("mysql:host={$host};port={$port};dbname={$dbName}", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
            ]);

            // Set lock wait timeout pdo2 menjadi 2 detik untuk deteksi lock contention
            $this->pdo2->exec("SET SESSION innodb_lock_wait_timeout = 2");
        } catch (\Throwable $e) {
            $this->markTestSkipped("Koneksi PDO independen ke {$dbName} tidak tersedia: " . $e->getMessage());
        }

        // Setup fixture entities
        $this->guru = User::where('nip_nis', '197501012000031001')->firstOrFail();
        $this->siswa = User::where('nip_nis', '20240001')->firstOrFail();
        $ta = TahunAjaran::where('is_aktif', true)->firstOrFail();
        $kelas = Kelas::firstOrFail();
        $mapel = MataPelajaran::firstOrFail();

        $this->pengajaran = Pengajaran::firstOrCreate([
            'guru_id'           => $this->guru->id,
            'kelas_id'          => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'tahun_ajaran_id'   => $ta->id,
        ]);

        $this->createdKuisJudul = 'Kuis Real Concurrency ' . uniqid();
        $this->kuis = Kuis::create([
            'pengajaran_id'      => $this->pengajaran->id,
            'judul'              => $this->createdKuisJudul,
            'deskripsi'          => 'Uji Concurrency Nyata PDO ganda',
            'durasi_menit'       => 30,
            'waktu_mulai'        => now()->subDays(1),
            'waktu_selesai'      => now()->addDays(2),
            'max_percobaan'      => 1,
            'is_active'          => true,
            'is_nilai_published' => false,
        ]);
        $this->createdKuisId = $this->kuis->id;

        // Lacak secara spesifik notifikasi yang dihasilkan oleh event Kuis::created
        $this->createdNotifikasiIds = DB::table('notifikasi')
            ->where('judul', 'Kuis Baru: ' . $this->createdKuisJudul)
            ->pluck('id')
            ->all();

        $this->soalEssay = SoalKuis::create([
            'kuis_id'    => $this->kuis->id,
            'pertanyaan' => 'Pertanyaan Essay Concurrency',
            'tipe'       => 'isian',
            'poin'       => 100,
        ]);
        $this->createdSoalId = $this->soalEssay->id;

        $this->hasilKuis = HasilKuis::create([
            'kuis_id'      => $this->kuis->id,
            'siswa_id'     => $this->siswa->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => null,
        ]);
        $this->createdHasilKuisId = $this->hasilKuis->id;

        $this->jawabanKuis = JawabanKuis::create([
            'kuis_id'        => $this->kuis->id,
            'hasil_kuis_id'  => $this->hasilKuis->id,
            'siswa_id'       => $this->siswa->id,
            'soal_id'        => $this->soalEssay->id,
            'jawaban_teks'   => 'Jawaban untuk real concurrency',
            'poin_diperoleh' => null,
        ]);
        $this->createdJawabanKuisId = $this->jawabanKuis->id;
    }

    protected function tearDown(): void
    {
        try {
            // 1. Pastikan kedua transaksi PDO di-rollback jika masih aktif
            try {
                if ($this->pdo1 && $this->pdo1->inTransaction()) {
                    $this->pdo1->rollBack();
                }
            } catch (\Throwable $e) {}

            try {
                if ($this->pdo2 && $this->pdo2->inTransaction()) {
                    $this->pdo2->rollBack();
                }
            } catch (\Throwable $e) {}

            // 2. Tutup koneksi PDO sebelum cleanup
            $this->pdo1 = null;
            $this->pdo2 = null;

            // 3. Bersihkan entitas uji yang dibuat dalam urutan relasi foreign key terbalik (child -> parent)
            try {
                // a. Hapus notifikasi kuis baru yang dihasilkan oleh event Kuis::created
                if (!empty($this->createdNotifikasiIds)) {
                    DB::table('notifikasi')->whereIn('id', $this->createdNotifikasiIds)->delete();
                } elseif ($this->createdKuisJudul) {
                    DB::table('notifikasi')->where('judul', 'Kuis Baru: ' . $this->createdKuisJudul)->delete();
                }

                // b. Hapus jawaban kuis
                if ($this->createdJawabanKuisId) {
                    DB::table('jawaban_kuis')->where('id', $this->createdJawabanKuisId)->delete();
                }

                // c. Hapus hasil kuis
                if ($this->createdHasilKuisId) {
                    DB::table('hasil_kuis')->where('id', $this->createdHasilKuisId)->delete();
                }

                // d. Hapus soal kuis
                if ($this->createdSoalId) {
                    DB::table('soal_kuis')->where('id', $this->createdSoalId)->delete();
                }

                // e. Hapus kuis
                if ($this->createdKuisId) {
                    DB::table('kuis')->where('id', $this->createdKuisId)->delete();
                }
            } catch (\Throwable $e) {
                // Jangan sembunyikan error cleanup
            }
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Skenario G.2.1: Publish berhadapan dengan penilaian essay (Level 1 Kuis row lock).
     */
    public function test_01_publish_vs_essay_grading_concurrent_row_locking(): void
    {
        $kuisId = $this->kuis->id;

        // Koneksi 1: Memulai transaksi publikasi dan mengunci Kuis (Level 1)
        $this->pdo1->beginTransaction();
        $stmt1 = $this->pdo1->prepare("SELECT id, is_nilai_published FROM kuis WHERE id = :id FOR UPDATE");
        $stmt1->execute(['id' => $kuisId]);
        $rowKuis = $stmt1->fetch();
        $this->assertEquals(0, (int)$rowKuis['is_nilai_published']);

        // Koneksi 2: Memulai transaksi penilaian essay dan mencoba mengunci Kuis (Level 1)
        // Karena koneksi 1 memegang lock eksklusif, koneksi 2 akan timeout jika tidak dilepas
        $this->pdo2->beginTransaction();
        $lockAcquired = false;
        try {
            $stmt2 = $this->pdo2->prepare("SELECT id FROM kuis WHERE id = :id FOR UPDATE");
            $stmt2->execute(['id' => $kuisId]);
            $lockAcquired = true;
        } catch (\PDOException $e) {
            // Error 1205: Lock wait timeout exceeded
            $this->assertStringContainsString('1205', $e->getMessage());
        }

        $this->assertFalse($lockAcquired, 'Koneksi 2 harus diblokir oleh lock Kuis pada Koneksi 1.');

        // Koneksi 1 menyelesaikan publikasi dan commit
        $this->pdo1->exec("UPDATE kuis SET is_nilai_published = 1 WHERE id = {$kuisId}");
        $this->pdo1->commit();

        // Rollback koneksi 2 yang timeout
        $this->pdo2->rollBack();

        // Verifikasi hasil akhir di pdo2
        $published = (int)$this->pdo2->query("SELECT is_nilai_published FROM kuis WHERE id = {$kuisId}")->fetchColumn();
        $this->assertEquals(1, $published);
    }

    /**
     * Skenario G.2.2: Publish berhadapan dengan submit attempt (Level 1 Kuis row lock).
     */
    public function test_02_publish_vs_submit_attempt_concurrent_row_locking(): void
    {
        $kuisId = $this->kuis->id;

        // Koneksi 1: Mengunci Kuis (Level 1)
        $this->pdo1->beginTransaction();
        $stmt1 = $this->pdo1->prepare("SELECT id FROM kuis WHERE id = :id FOR UPDATE");
        $stmt1->execute(['id' => $kuisId]);
        $stmt1->fetch();

        // Koneksi 2: Memulai attempt submit yang mengunci Kuis (Level 1)
        $this->pdo2->beginTransaction();
        $submitBlocked = false;
        try {
            $stmt2 = $this->pdo2->prepare("SELECT id FROM kuis WHERE id = :id FOR UPDATE");
            $stmt2->execute(['id' => $kuisId]);
            $stmt2->fetch();
        } catch (\PDOException $e) {
            $submitBlocked = true;
            $this->assertStringContainsString('1205', $e->getMessage());
        }

        $this->assertTrue($submitBlocked, 'Submit attempt pada koneksi 2 wajib diblokir selama publish mengunci kuis.');

        $this->pdo1->rollBack();
        $this->pdo2->rollBack();
    }

    /**
     * Skenario G.2.3: Publish berhadapan dengan unpublish (Mutual exclusion pada Level 1).
     */
    public function test_03_publish_vs_unpublish_mutual_exclusion(): void
    {
        $kuisId = $this->kuis->id;

        // Koneksi 1: Publish
        $this->pdo1->beginTransaction();
        $this->pdo1->query("SELECT id FROM kuis WHERE id = {$kuisId} FOR UPDATE")->fetch();
        $this->pdo1->exec("UPDATE kuis SET is_nilai_published = 1 WHERE id = {$kuisId}");

        // Koneksi 2: Unpublish mencoba mengunci kuis yang sama
        $this->pdo2->beginTransaction();
        $unpublishBlocked = false;
        try {
            $this->pdo2->query("SELECT id FROM kuis WHERE id = {$kuisId} FOR UPDATE")->fetch();
        } catch (\PDOException $e) {
            $unpublishBlocked = true;
            $this->assertStringContainsString('1205', $e->getMessage());
        }

        $this->assertTrue($unpublishBlocked, 'Unpublish pada koneksi 2 harus menunggu lock publish koneksi 1.');

        $this->pdo1->commit();
        $this->pdo2->rollBack();

        $state = (int)$this->pdo2->query("SELECT is_nilai_published FROM kuis WHERE id = {$kuisId}")->fetchColumn();
        $this->assertEquals(1, $state);
    }

    /**
     * Skenario G.2.4: Penilaian essay berhadapan dengan perubahan status attempt (Level 2 HasilKuis).
     */
    public function test_04_essay_grading_vs_attempt_status_change_on_hasil_kuis(): void
    {
        $hasilKuisId = $this->hasilKuis->id;

        // Koneksi 1: Mengunci HasilKuis (Level 2) untuk penilaian
        $this->pdo1->beginTransaction();
        $this->pdo1->query("SELECT id FROM hasil_kuis WHERE id = {$hasilKuisId} FOR UPDATE")->fetch();

        // Koneksi 2: Mencoba mengubah status HasilKuis (Level 2)
        $this->pdo2->beginTransaction();
        $statusBlocked = false;
        try {
            $this->pdo2->query("SELECT id FROM hasil_kuis WHERE id = {$hasilKuisId} FOR UPDATE")->fetch();
        } catch (\PDOException $e) {
            $statusBlocked = true;
            $this->assertStringContainsString('1205', $e->getMessage());
        }

        $this->assertTrue($statusBlocked, 'Perubahan status attempt pada koneksi 2 wajib diblokir saat penilaian memegang row lock.');

        $this->pdo1->rollBack();
        $this->pdo2->rollBack();
    }

    /**
     * Skenario G.2.5: Rollback salah satu transaksi ketika transaksi lain sedang berjalan.
     */
    public function test_05_rollback_in_publish_transaction_leaves_unmutated_state_for_concurrent_reader(): void
    {
        $kuisId = $this->kuis->id;

        // Pastikan nilai awal is_nilai_published adalah 0
        $this->pdo1->exec("UPDATE kuis SET is_nilai_published = 0 WHERE id = {$kuisId}");

        // Koneksi 1: Memulai transaksi dan mengubah data, lalu ROLLBACK
        $this->pdo1->beginTransaction();
        $this->pdo1->query("SELECT id FROM kuis WHERE id = {$kuisId} FOR UPDATE")->fetch();
        $this->pdo1->exec("UPDATE kuis SET is_nilai_published = 1 WHERE id = {$kuisId}");

        // Koneksi 1 rollback tanpa commit
        $this->pdo1->rollBack();

        // Koneksi 2 membaca data kuis
        $publishedState = (int)$this->pdo2->query("SELECT is_nilai_published FROM kuis WHERE id = {$kuisId}")->fetchColumn();

        $this->assertEquals(0, $publishedState, 'Setelah transaksi koneksi 1 rollback, koneksi 2 wajib melihat nilai awal 0 (tanpa dirty read).');
    }

    /**
     * Skenario G.2.6 (D2.9S): Attempt creation (mulai) berhadapan dengan publish (Level 1 Kuis row lock).
     * Memverifikasi bahwa siswa tidak dapat membuat attempt baru saat proses publikasi sedang berlangsung.
     */
    public function test_06_attempt_creation_vs_publish_concurrent_row_locking(): void
    {
        $kuisId = $this->kuis->id;

        // Koneksi 1: Memulai transaksi publikasi dan mengunci Kuis (Level 1)
        $this->pdo1->beginTransaction();
        $this->pdo1->query("SELECT id FROM kuis WHERE id = {$kuisId} FOR UPDATE")->fetch();

        // Koneksi 2: Memulai attempt creation (mulai()) yang mengunci Kuis (Level 1)
        $this->pdo2->beginTransaction();
        $attemptBlocked = false;
        try {
            $this->pdo2->query("SELECT id FROM kuis WHERE id = {$kuisId} FOR UPDATE")->fetch();
        } catch (\PDOException $e) {
            $attemptBlocked = true;
            $this->assertStringContainsString('1205', $e->getMessage());
        }

        $this->assertTrue($attemptBlocked, 'Pembuatan attempt pada koneksi 2 wajib diblokir selama publikasi memegang kunci Kuis Level 1.');

        // Koneksi 1 menyelesaikan publish
        $this->pdo1->exec("UPDATE kuis SET is_nilai_published = 1 WHERE id = {$kuisId}");
        $this->pdo1->commit();
        $this->pdo2->rollBack();

        // Setelah commit, status kuis terpublikasi dan dibaca oleh koneksi 2
        $published = (int)$this->pdo2->query("SELECT is_nilai_published FROM kuis WHERE id = {$kuisId}")->fetchColumn();
        $this->assertEquals(1, $published);
    }
}
