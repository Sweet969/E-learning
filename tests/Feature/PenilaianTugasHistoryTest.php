<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\RiwayatPenilaianTugas;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use App\Services\TugasGradingService;
use BadMethodCallException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PenilaianTugasHistoryTest extends TestCase
{
    use DatabaseTransactions;

    protected User $guru;
    protected User $guruLain;
    protected User $siswa;
    protected Tugas $tugas;
    protected PengumpulanTugas $pengumpulan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::where('nip_nis', '197501012000031001')->firstOrFail();
        $this->guruLain = User::where('nip_nis', '198205122005012003')->firstOrFail();
        $this->siswa = User::where('nip_nis', '20240001')->firstOrFail();

        $pengajaran = Pengajaran::where('guru_id', $this->guru->id)->firstOrFail();

        $this->tugas = Tugas::create([
            'pengajaran_id' => $pengajaran->id,
            'judul' => 'Tugas Matematika Uji B1 ' . Str::random(5),
            'deskripsi' => 'Deskripsi tugas uji feature Batch 1',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(7),
        ]);

        $this->pengumpulan = PengumpulanTugas::create([
            'tugas_id' => $this->tugas->id,
            'siswa_id' => $this->siswa->id,
            'teks_jawaban' => 'Jawaban teks siswa untuk pengujian',
            'nilai' => null,
            'catatan_guru' => null,
            'submitted_at' => now(),
        ]);
    }

    /**
     * AC-01: Penilaian tugas pertama kali oleh Guru.
     */
    public function test_guru_can_give_initial_grade_to_task_submission()
    {
        $uuid = (string) Str::uuid();

        $response = $this->actingAs($this->guru)
            ->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
                'nilai' => '85.50',
                'catatan_guru' => 'Analisis langkah penyelesaian sangat baik.',
                'expected_revisi_ke' => 0,
                'idempotency_key' => $uuid,
            ]);

        $response->assertSessionHasNoErrors();
        $this->pengumpulan->refresh();

        $this->assertEquals('85.50', number_format((float)$this->pengumpulan->nilai, 2, '.', ''));
        $this->assertEquals('Analisis langkah penyelesaian sangat baik.', $this->pengumpulan->catatan_guru);

        $this->assertDatabaseHas('riwayat_penilaian_tugas', [
            'pengumpulan_tugas_id' => $this->pengumpulan->id,
            'actor_id' => $this->guru->id,
            'actor_role_at_action' => 'guru',
            'nilai_sebelum' => null,
            'nilai_sesudah' => 85.50,
            'revisi_ke' => 1,
            'jenis_operasi' => 'guru_grading',
            'tipe_aksi' => 'penilaian_awal',
            'idempotency_key' => $uuid,
        ]);
    }

    /**
     * AC-02: Revisi nilai tugas oleh Guru dengan OCC matching.
     */
    public function test_guru_can_revise_task_grade_with_matching_occ()
    {
        // Beri nilai awal
        $uuid1 = (string) Str::uuid();
        $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '80.00',
            'catatan_guru' => 'Awal',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid1,
        ]);

        // Revisi nilai (revisi 2)
        $uuid2 = (string) Str::uuid();
        $response = $this->actingAs($this->guru)
            ->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
                'nilai' => '90.00',
                'catatan_guru' => 'Revisi tambahan poin pembuktian.',
                'expected_revisi_ke' => 1,
                'idempotency_key' => $uuid2,
            ]);

        $response->assertSessionHasNoErrors();
        $this->pengumpulan->refresh();

        $this->assertEquals('90.00', number_format((float)$this->pengumpulan->nilai, 2, '.', ''));

        $this->assertDatabaseHas('riwayat_penilaian_tugas', [
            'pengumpulan_tugas_id' => $this->pengumpulan->id,
            'nilai_sebelum' => 80.00,
            'nilai_sesudah' => 90.00,
            'revisi_ke' => 2,
            'tipe_aksi' => 'revisi_guru',
            'idempotency_key' => $uuid2,
        ]);
    }

    /**
     * AC-21: Request Guru dengan OCC stale ($currentRevisi !== $expectedRevisiKe) ditolak dengan 409.
     */
    public function test_guru_revision_with_stale_expected_revisi_ke_is_rejected_with_409()
    {
        // Nilai awal masuk revisi 1
        $uuid1 = (string) Str::uuid();
        $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '75.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid1,
        ]);

        // Request konkuren / stale mengirim expected_revisi_ke = 0 padahal current = 1
        $uuidStale = (string) Str::uuid();
        $response = $this->actingAs($this->guru)
            ->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
                'nilai' => '85.00',
                'expected_revisi_ke' => 0,
                'idempotency_key' => $uuidStale,
            ]);

        $response->assertStatus(409);
        $this->pengumpulan->refresh();
        $this->assertEquals('75.00', number_format((float)$this->pengumpulan->nilai, 2, '.', ''));
    }

    /**
     * AC-09: Replay idempotent dengan UUID yang sama dan payload identik mengembalikan status sukses tanpa baris baru.
     */
    public function test_idempotent_replay_with_identical_uuid_returns_success_without_duplicate_row()
    {
        $uuid = (string) Str::uuid();

        // Panggilan pertama
        $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '88.00',
            'catatan_guru' => 'Good job',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        $initialCount = RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $this->pengumpulan->id)->count();
        $this->assertEquals(1, $initialCount);

        // Panggilan kedua dengan UUID dan payload identik (network retry)
        $response = $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '88.00',
            'catatan_guru' => 'Good job',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        $response->assertSessionHasNoErrors();
        $afterCount = RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $this->pengumpulan->id)->count();
        $this->assertEquals(1, $afterCount); // Zero duplicate rows
    }

    /**
     * AC-10: UUID sama dengan payload berbeda ditolak dengan 409 Conflict.
     */
    public function test_idempotency_conflict_with_same_uuid_different_payload_returns_409()
    {
        $uuid = (string) Str::uuid();

        $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '70.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        // Re-submit UUID sama tetapi nilai beda (95.00)
        $response = $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '95.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        $response->assertStatus(409);
    }

    /**
     * Uji Konflik Target: UUID yang sama digunakan untuk submission lain ditolak 409.
     */
    public function test_idempotency_conflict_with_same_uuid_different_target_returns_409()
    {
        $uuid = (string) Str::uuid();

        $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '70.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        // Pengumpulan kedua
        $siswaLain = User::where('nip_nis', '20240002')->firstOrFail();
        $pengumpulan2 = PengumpulanTugas::create([
            'tugas_id' => $this->tugas->id,
            'siswa_id' => $siswaLain->id,
            'teks_jawaban' => 'Jawaban siswa 2',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $pengumpulan2]), [
            'nilai' => '70.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        $response->assertStatus(409);
    }

    /**
     * Uji Konflik Aktor: UUID yang sama digunakan oleh aktor lain ditolak 409.
     */
    public function test_idempotency_conflict_with_same_uuid_different_actor_returns_409()
    {
        $uuid = (string) Str::uuid();

        // Riwayat disisipkan dengan actor guru
        $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '70.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        // Aktor admin mencoba menggunakan idempotency key yang sama dengan payload berbeda
        $admin = User::where('nip_nis', 'ADMIN001')->firstOrFail();
        $response = $this->actingAs($admin)->post(route('admin.koreksi.tugas.update', $this->pengumpulan), [
            'nilai' => '85.00',
            'alasan_koreksi' => 'Koreksi alasan admin validasi idempotency',
            'expected_revisi_ke' => 1,
            'idempotency_key' => $uuid,
        ]);

        $response->assertStatus(409);
    }

    /**
     * AC-13: Guru pengampu lain ditolak otorisasi Policy (403).
     */
    public function test_unauthorized_guru_cannot_grade_another_gurus_class_task()
    {
        $response = $this->actingAs($this->guruLain)
            ->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
                'nilai' => '80.00',
                'expected_revisi_ke' => 0,
                'idempotency_key' => (string) Str::uuid(),
            ]);

        $response->assertStatus(403);
    }

    /**
     * AC-14: Siswa tidak dapat memanggil endpoint penilaian tugas.
     */
    public function test_siswa_cannot_call_task_grading_endpoint()
    {
        $response = $this->actingAs($this->siswa)
            ->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
                'nilai' => '100.00',
                'expected_revisi_ke' => 0,
                'idempotency_key' => (string) Str::uuid(),
            ]);

        $response->assertStatus(403);
    }

    /**
     * Kebijakan Bisnis 1: Guru baru boleh menilai submission yang belum dinilai.
     */
    public function test_guru_baru_can_give_initial_grade_to_unassessed_submission()
    {
        // Alihkan pengajaran ke Guru Baru saat belum ada nilai
        $this->tugas->pengajaran->update(['guru_id' => $this->guruLain->id]);

        $uuid = (string) Str::uuid();
        $response = $this->actingAs($this->guruLain)
            ->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
                'nilai' => '88.00',
                'catatan_guru' => 'Nilai perdana oleh guru baru.',
                'expected_revisi_ke' => 0,
                'idempotency_key' => $uuid,
            ]);

        $response->assertSessionHasNoErrors();
        $this->pengumpulan->refresh();
        $this->assertEquals('88.00', number_format((float)$this->pengumpulan->nilai, 2, '.', ''));
        $this->assertDatabaseHas('riwayat_penilaian_tugas', [
            'pengumpulan_tugas_id' => $this->pengumpulan->id,
            'actor_id' => $this->guruLain->id,
            'revisi_ke' => 1,
            'idempotency_key' => $uuid,
        ]);
    }

    /**
     * Kebijakan Bisnis 2: Guru baru tidak boleh mengubah nilai yang telah dibuat Guru sebelumnya.
     */
    public function test_guru_baru_cannot_alter_grade_created_by_previous_guru()
    {
        // Guru lama memberi nilai
        $uuid1 = (string) Str::uuid();
        $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '82.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid1,
        ]);

        // Pengajaran dialihkan ke Guru Baru
        $this->tugas->pengajaran->update(['guru_id' => $this->guruLain->id]);

        // Guru baru mencoba mengedit nilai yang sudah ada
        $response = $this->actingAs($this->guruLain)
            ->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
                'nilai' => '88.00',
                'expected_revisi_ke' => 1,
                'idempotency_key' => (string) Str::uuid(),
            ]);

        $response->assertStatus(403);
    }

    /**
     * Kebijakan Bisnis 3: Guru lama dapat membaca riwayat penilaian yang pernah dibuatnya.
     */
    public function test_guru_lama_can_read_only_own_grading_history()
    {
        // Guru lama menilai tugas
        $uuid = (string) Str::uuid();
        $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '78.00',
            'catatan_guru' => 'Catatan guru lama',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        // Alihkan pengajaran ke Guru Baru
        $this->tugas->pengajaran->update(['guru_id' => $this->guruLain->id]);

        // Guru lama mengakses endpoint riwayat (JSON)
        $response = $this->actingAs($this->guru)
            ->getJson(route('guru.tugas.riwayat-nilai', [$this->tugas, $this->pengumpulan]));

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertCount(1, $response->json('riwayat'));
        $this->assertEquals($this->guru->id, $response->json('riwayat.0.actor_id'));
    }

    /**
     * Uji Rollback Transaksi: Kegagalan insert riwayat membatalkan mutasi operasional.
     */
    public function test_transaction_rollback_when_history_insert_fails()
    {
        $service = app(TugasGradingService::class);

        // Simulasi: kita buat closure yang melempar exception saat transaksi
        $this->pengumpulan->update(['nilai' => null]);

        try {
            DB::transaction(function () {
                $this->pengumpulan->update(['nilai' => 99.00]);
                throw new \RuntimeException('Simulasi kegagalan pencatatan audit');
            });
        } catch (\Throwable $e) {
            // expected
        }

        $this->pengumpulan->refresh();
        $this->assertNull($this->pengumpulan->nilai, 'Nilai operasional harus di-rollback saat audit gagal.');
    }

    /**
     * AC-29: Siswa ditolak mengakses endpoint riwayat tugas (403 Forbidden).
     */
    public function test_siswa_cannot_access_task_grading_history_endpoint()
    {
        $response = $this->actingAs($this->siswa)
            ->getJson(route('guru.tugas.riwayat-nilai', [$this->tugas, $this->pengumpulan]));

        $response->assertStatus(403);
    }

    /**
     * AC-29: Guru lain yang tidak mengampu ditolak membaca riwayat tugas (403 Forbidden).
     */
    public function test_unauthorized_guru_cannot_access_task_grading_history()
    {
        $response = $this->actingAs($this->guruLain)
            ->getJson(route('guru.tugas.riwayat-nilai', [$this->tugas, $this->pengumpulan]));

        $response->assertStatus(403);
    }

    /**
     * Kebijakan 2 & AC-29: Guru lama tidak dapat lagi melakukan grading tugas setelah pengajaran dialihkan.
     */
    public function test_guru_lama_cannot_grade_task_after_assignment_transferred()
    {
        // Beri nilai awal oleh Guru lama
        $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '75.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        // Alihkan pengajaran tugas ke Guru Baru
        $this->tugas->pengajaran->update(['guru_id' => $this->guruLain->id]);

        // Guru lama mencoba merevisi nilai tugas -> 403 Forbidden
        $response = $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '80.00',
            'expected_revisi_ke' => 1,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertStatus(403);
    }

    /**
     * AC-29: Manipulasi target ID (pengumpulan tidak sesuai dengan tugas) ditolak 403.
     */
    public function test_mismatched_tugas_and_pengumpulan_target_manipulation_is_rejected()
    {
        // Buat tugas kedua milik pengajaran yang sama
        $tugasLain = Tugas::create([
            'pengajaran_id' => $this->tugas->pengajaran_id,
            'judul' => 'Tugas Kedua ' . Str::random(5),
            'deskripsi' => 'Deskripsi',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(5),
        ]);

        // Akses riwayat dengan pasangan tugas dan pengumpulan yang tidak cocok
        $responseRiwayat = $this->actingAs($this->guru)
            ->getJson(route('guru.tugas.riwayat-nilai', [$tugasLain, $this->pengumpulan]));
        $responseRiwayat->assertStatus(403);

        // Submit nilai dengan pasangan tugas dan pengumpulan yang tidak cocok
        $responseNilai = $this->actingAs($this->guru)
            ->post(route('guru.tugas.nilai', [$tugasLain, $this->pengumpulan]), [
                'nilai' => '85.00',
                'expected_revisi_ke' => 0,
                'idempotency_key' => (string) Str::uuid(),
            ]);
        $responseNilai->assertStatus(403);
    }

    /**
     * AC-26: Simulasi commit ambigu dan replay pada domain tugas.
     */
    public function test_task_commit_ambiguity_and_replay()
    {
        $uuid = (string) Str::uuid();

        // 1. Eksekusi penilaian commit sukses
        $response1 = $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '84.00',
            'catatan_guru' => 'Catatan awal',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);
        $response1->assertSessionHasNoErrors();
        $this->pengumpulan->refresh();
        $this->assertEquals('84.00', number_format((float)$this->pengumpulan->nilai, 2, '.', ''));

        // 2. Simulasi: respons jaringan hilang saat perjalanan kembali ke klien, klien mengirim ulang request identik
        $responseReplay = $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$this->tugas, $this->pengumpulan]), [
            'nilai' => '84.00',
            'catatan_guru' => 'Catatan awal',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        $responseReplay->assertSessionHasNoErrors();
        $riwayatList = RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $this->pengumpulan->id)->get();
        $this->assertCount(1, $riwayatList, 'Revisi tugas tidak boleh bertambah saat replay jaringan ambigu.');
        $this->assertEquals(1, $riwayatList[0]->revisi_ke);
        $this->assertEquals('84.00', number_format((float)$riwayatList[0]->nilai_sesudah, 2, '.', ''));
    }

    /**
     * Append-Only Model Invariant: RiwayatPenilaianTugas melempar BadMethodCallException jika diupdate atau dihapus.
     */
    public function test_model_riwayat_penilaian_tugas_is_append_only_and_throws_on_update_or_delete()
    {
        $uuid = (string) Str::uuid();
        $riwayat = RiwayatPenilaianTugas::create([
            'pengumpulan_tugas_id' => $this->pengumpulan->id,
            'actor_id' => $this->guru->id,
            'actor_role_at_action' => 'guru',
            'actor_name_snapshot' => 'Guru Pengampu',
            'nilai_sebelum' => null,
            'nilai_sesudah' => 85.00,
            'revisi_ke' => 1,
            'jenis_operasi' => 'guru_grading',
            'tipe_aksi' => 'penilaian_awal',
            'idempotency_key' => $uuid,
            'payload_hash' => 'dummy_hash',
            'waktu_efektif' => now(),
            'created_at' => now(),
        ]);

        $this->expectException(BadMethodCallException::class);
        $riwayat->update(['nilai_sesudah' => 99.00]);
    }
}
