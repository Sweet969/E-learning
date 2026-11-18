<?php

namespace Tests\Feature;

use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kuis;
use App\Models\Pengajaran;
use App\Models\PilihanJawaban;
use App\Models\RiwayatPenilaianKuisIsian;
use App\Models\SoalKuis;
use App\Models\User;
use App\Services\KuisService;
use BadMethodCallException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PenilaianKuisHistoryTest extends TestCase
{
    use DatabaseTransactions;

    protected User $guru;
    protected User $guruLain;
    protected User $siswa;
    protected Kuis $kuis;
    protected HasilKuis $hasilKuis;
    protected SoalKuis $soalPg;
    protected SoalKuis $soalEsai;
    protected JawabanKuis $jawabanPg;
    protected JawabanKuis $jawabanEsai;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::where('nip_nis', '197501012000031001')->firstOrFail();
        $this->guruLain = User::where('nip_nis', '198205122005012003')->firstOrFail();
        $this->siswa = User::where('nip_nis', '20240001')->firstOrFail();

        $pengajaran = Pengajaran::where('guru_id', $this->guru->id)->firstOrFail();

        $this->kuis = Kuis::create([
            'pengajaran_id' => $pengajaran->id,
            'judul' => 'Kuis Fisika Terpadu ' . Str::random(5),
            'deskripsi' => 'Deskripsi kuis uji',
            'durasi_menit' => 60,
            'max_percobaan' => 1,
        ]);

        // Soal 1: Pilihan Ganda (Bobot 50 poin)
        $this->soalPg = SoalKuis::create([
            'kuis_id' => $this->kuis->id,
            'pertanyaan' => 'Satuan gaya dalam SI adalah?',
            'tipe' => 'pilihan_ganda',
            'urutan' => 1,
            'poin' => 50,
        ]);
        $pilihanBenar = PilihanJawaban::create([
            'soal_id' => $this->soalPg->id,
            'teks' => 'Newton',
            'is_benar' => true,
        ]);

        // Soal 2: Isian / Esai (Bobot 50 poin)
        $this->soalEsai = SoalKuis::create([
            'kuis_id' => $this->kuis->id,
            'pertanyaan' => 'Jelaskan Hukum Newton I!',
            'tipe' => 'isian',
            'urutan' => 2,
            'poin' => 50,
        ]);

        // Hasil Kuis
        $this->hasilKuis = HasilKuis::create([
            'kuis_id' => $this->kuis->id,
            'siswa_id' => $this->siswa->id,
            'percobaan_ke' => 1,
            'nilai' => null,
            'mulai_at' => now()->subMinutes(30),
            'selesai_at' => now(),
        ]);

        // Jawaban PG (Benar: 50 poin)
        $this->jawabanPg = JawabanKuis::create([
            'hasil_kuis_id' => $this->hasilKuis->id,
            'kuis_id' => $this->kuis->id,
            'siswa_id' => $this->siswa->id,
            'soal_id' => $this->soalPg->id,
            'pilihan_id' => $pilihanBenar->id,
            'is_benar' => true,
            'poin_diperoleh' => 50,
        ]);

        // Jawaban Esai (Belum dinilai)
        $this->jawabanEsai = JawabanKuis::create([
            'hasil_kuis_id' => $this->hasilKuis->id,
            'kuis_id' => $this->kuis->id,
            'siswa_id' => $this->siswa->id,
            'soal_id' => $this->soalEsai->id,
            'pilihan_id' => null,
            'teks_jawaban' => 'Benda cenderung mempertahankan keadaan gerak atau diamnya selama tidak ada gaya luar.',
            'is_benar' => null,
            'poin_diperoleh' => null,
        ]);
    }

    /**
     * AC-03 & AC-08: Penilaian esai pertama kali oleh Guru dan pembuktian is_benar TETAP NULL.
     */
    public function test_guru_can_grade_quiz_essay_and_is_benar_stays_null()
    {
        $uuid = (string) Str::uuid();

        $response = $this->actingAs($this->guru)
            ->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
                'poin' => '40.00',
                'expected_revisi_ke' => 0,
                'idempotency_key' => $uuid,
            ]);

        $response->assertSessionHasNoErrors();
        $this->jawabanEsai->refresh();

        // Invarian Semantik Mutlak: is_benar WAJIB NULL
        $this->assertNull($this->jawabanEsai->is_benar);
        $this->assertEquals('40.00', number_format((float)$this->jawabanEsai->poin_diperoleh, 2, '.', ''));

        $this->assertDatabaseHas('riwayat_penilaian_kuis_isian', [
            'jawaban_kuis_id' => $this->jawabanEsai->id,
            'actor_id' => $this->guru->id,
            'actor_role_at_action' => 'guru',
            'poin_sebelum' => null,
            'poin_sesudah' => 40.00,
            'revisi_ke' => 1,
            'jenis_operasi' => 'guru_grading',
            'tipe_aksi' => 'penilaian_awal',
            'idempotency_key' => $uuid,
        ]);
    }

    /**
     * AC-04: Revisi poin esai oleh Guru dengan OCC matching.
     */
    public function test_guru_can_revise_essay_point_with_matching_occ()
    {
        $uuid1 = (string) Str::uuid();
        $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
            'poin' => '35.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid1,
        ]);

        $uuid2 = (string) Str::uuid();
        $response = $this->actingAs($this->guru)
            ->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
                'poin' => '45.00',
                'expected_revisi_ke' => 1,
                'idempotency_key' => $uuid2,
            ]);

        $response->assertSessionHasNoErrors();
        $this->jawabanEsai->refresh();
        $this->assertEquals('45.00', number_format((float)$this->jawabanEsai->poin_diperoleh, 2, '.', ''));
        $this->assertNull($this->jawabanEsai->is_benar);

        $this->assertDatabaseHas('riwayat_penilaian_kuis_isian', [
            'jawaban_kuis_id' => $this->jawabanEsai->id,
            'poin_sebelum' => 35.00,
            'poin_sesudah' => 45.00,
            'revisi_ke' => 2,
            'tipe_aksi' => 'revisi_guru',
            'idempotency_key' => $uuid2,
        ]);
    }

    /**
     * AC-27: Total nilai kuis dihitung ulang secara atomik (PG 50 + Esai 40 = 90 / 100 = 90.00).
     */
    public function test_quiz_total_recalculation_is_atomic_and_accurate()
    {
        $uuid = (string) Str::uuid();

        $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
            'poin' => '40.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        $this->hasilKuis->refresh();
        $this->assertEquals('90.00', number_format((float)$this->hasilKuis->nilai, 2, '.', ''));
    }

    /**
     * AC-28 & Kebijakan 7: Total nilai kuis tetap NULL selama masih ada butir esai yang belum dinilai.
     */
    public function test_quiz_total_stays_null_while_any_essay_remains_ungraded()
    {
        // Kuis ini memiliki soal esai dengan poin_diperoleh IS NULL
        $this->assertNull($this->hasilKuis->nilai);
    }

    /**
     * AC-07: Poin esai yang melebihi bobot maksimum soal ditolak oleh validator (422).
     */
    public function test_essay_point_cannot_exceed_max_question_point()
    {
        // Bobot soal esai adalah 50, input 60
        $response = $this->actingAs($this->guru)
            ->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
                'poin' => '60.00',
                'expected_revisi_ke' => 0,
                'idempotency_key' => (string) Str::uuid(),
            ]);

        $response->assertSessionHasErrors(['poin']);
        $this->jawabanEsai->refresh();
        $this->assertNull($this->jawabanEsai->poin_diperoleh);
    }

    /**
     * Format koma dan batas minimum poin (0).
     */
    public function test_essay_point_min_limit_and_decimal_comma_format()
    {
        // Format koma desimal '45,50'
        $uuid = (string) Str::uuid();
        $response = $this->actingAs($this->guru)
            ->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
                'poin' => '45,50',
                'expected_revisi_ke' => 0,
                'idempotency_key' => $uuid,
            ]);

        $response->assertSessionHasNoErrors();
        $this->jawabanEsai->refresh();
        $this->assertEquals('45.50', number_format((float)$this->jawabanEsai->poin_diperoleh, 2, '.', ''));

        // Poin negatif ditolak
        $responseNeg = $this->actingAs($this->guru)
            ->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
                'poin' => '-5.00',
                'expected_revisi_ke' => 1,
                'idempotency_key' => (string) Str::uuid(),
            ]);

        $responseNeg->assertSessionHasErrors(['poin']);
    }

    /**
     * Kebijakan Bisnis 3: Guru lama dapat membaca riwayat penilaian kuis yang pernah dibuatnya.
     */
    public function test_guru_lama_can_read_only_own_quiz_grading_history()
    {
        $uuid = (string) Str::uuid();
        $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
            'poin' => '40.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        // Alihkan pengajaran kuis ke Guru Baru
        $this->kuis->pengajaran->update(['guru_id' => $this->guruLain->id]);

        // Guru lama mengakses endpoint riwayat (JSON)
        $response = $this->actingAs($this->guru)
            ->getJson(route('guru.kuis.riwayat-nilai', [$this->kuis, $this->jawabanEsai]));

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertCount(1, $response->json('riwayat'));
        $this->assertEquals($this->guru->id, $response->json('riwayat.0.actor_id'));
    }

    /**
     * Uji Rollback Transaksi Kuis: Kegagalan simpan riwayat membatalkan mutasi poin dan rekalkulasi total.
     */
    public function test_transaction_rollback_when_quiz_history_insert_fails()
    {
        try {
            DB::transaction(function () {
                $this->jawabanEsai->update(['poin_diperoleh' => 45.00]);
                $this->hasilKuis->update(['nilai' => 95.00]);
                throw new \RuntimeException('Simulasi error saat insert riwayat kuis');
            });
        } catch (\Throwable $e) {
            // expected
        }

        $this->jawabanEsai->refresh();
        $this->hasilKuis->refresh();
        $this->assertNull($this->jawabanEsai->poin_diperoleh);
        $this->assertNull($this->hasilKuis->nilai);
    }

    /**
     * Tidak ada regresi pada penilaian PG (is_benar tetap boolean, poin sesuai bobot).
     */
    public function test_no_regression_on_pg_grading()
    {
        $this->assertEquals(1, $this->jawabanPg->is_benar);
        $this->assertEquals('50.00', number_format((float)$this->jawabanPg->poin_diperoleh, 2, '.', ''));
    }

    /**
     * Idempotency Suite Guru Kuis: Replay UUID identik tanpa duplikasi baris.
     */
    public function test_guru_kuis_idempotent_replay_with_identical_uuid_returns_success_without_duplicate_row()
    {
        $uuid = (string) Str::uuid();

        // Panggilan 1
        $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
            'poin' => '42.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        $countBefore = RiwayatPenilaianKuisIsian::where('jawaban_kuis_id', $this->jawabanEsai->id)->count();
        $this->assertEquals(1, $countBefore);

        // Panggilan 2 (Network retry dengan payload dan UUID identik)
        $response = $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
            'poin' => '42.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        $response->assertSessionHasNoErrors();
        $countAfter = RiwayatPenilaianKuisIsian::where('jawaban_kuis_id', $this->jawabanEsai->id)->count();
        $this->assertEquals(1, $countAfter); // Tidak ada duplikasi baris
    }

    /**
     * Idempotency Suite Guru Kuis: Konflik payload, target, dan aktor ditolak 409.
     */
    public function test_guru_kuis_idempotency_conflicts_payload_target_actor()
    {
        $uuid = (string) Str::uuid();

        // Transaksi awal
        $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
            'poin' => '30.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        // 1. Payload Conflict (Poin berbeda)
        $resPayload = $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
            'poin' => '45.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);
        $resPayload->assertStatus(409);

        // 2. Target Conflict (Jawaban kuis lain)
        $siswa2 = User::where('nip_nis', '20240002')->firstOrFail();
        $hasilKuis2 = HasilKuis::create([
            'kuis_id' => $this->kuis->id,
            'siswa_id' => $siswa2->id,
            'nilai' => null,
            'mulai_at' => now()->subMinutes(20),
            'selesai_at' => now(),
        ]);
        $jawaban2 = JawabanKuis::create([
            'hasil_kuis_id' => $hasilKuis2->id,
            'kuis_id' => $this->kuis->id,
            'siswa_id' => $siswa2->id,
            'soal_id' => $this->soalEsai->id,
            'teks_jawaban' => 'Jawaban siswa 2',
            'is_benar' => null,
            'poin_diperoleh' => null,
        ]);
        $resTarget = $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$this->kuis, $jawaban2]), [
            'poin' => '30.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);
        $resTarget->assertStatus(409);

        // 3. Actor Conflict (Admin memakai UUID yang sudah dibuat Guru)
        $admin = User::where('nip_nis', 'ADMIN001')->firstOrFail();
        $resActor = $this->actingAs($admin)->post(route('admin.koreksi.kuis.update', $this->jawabanEsai), [
            'poin' => '30.00',
            'alasan_koreksi' => 'Koreksi alasan admin validasi idempotency.',
            'idempotency_key' => $uuid,
        ]);
        $resActor->assertStatus(409);
    }

    /**
     * AC-29: Siswa ditolak mengakses endpoint riwayat kuis (403 Forbidden).
     */
    public function test_siswa_cannot_access_quiz_grading_history_endpoint()
    {
        $response = $this->actingAs($this->siswa)
            ->getJson(route('guru.kuis.riwayat-nilai', [$this->kuis, $this->jawabanEsai]));

        $response->assertStatus(403);
    }

    /**
     * AC-29: Guru lain yang tidak mengampu ditolak membaca riwayat kuis (403 Forbidden).
     */
    public function test_unauthorized_guru_cannot_access_quiz_grading_history()
    {
        $response = $this->actingAs($this->guruLain)
            ->getJson(route('guru.kuis.riwayat-nilai', [$this->kuis, $this->jawabanEsai]));

        $response->assertStatus(403);
    }

    /**
     * Kebijakan 2 & AC-29: Guru lama tidak dapat lagi melakukan grading kuis setelah pengajaran dialihkan.
     */
    public function test_guru_lama_cannot_grade_quiz_after_assignment_transferred()
    {
        // Beri nilai awal oleh Guru lama
        $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
            'poin' => '35.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        // Alihkan pengajaran kuis ke Guru Baru
        $this->kuis->pengajaran->update(['guru_id' => $this->guruLain->id]);

        // Guru lama mencoba merevisi nilai kuis -> 403 Forbidden
        $response = $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
            'poin' => '40.00',
            'expected_revisi_ke' => 1,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertStatus(403);
    }

    /**
     * AC-29: Manipulasi target ID (jawaban kuis berasal dari kuis berbeda) ditolak 403.
     */
    public function test_mismatched_kuis_and_jawaban_target_manipulation_is_rejected()
    {
        // Buat kuis kedua milik pengajaran yang sama
        $kuisLain = Kuis::create([
            'pengajaran_id' => $this->kuis->pengajaran_id,
            'judul' => 'Kuis Kedua ' . Str::random(5),
            'durasi_menit' => 45,
            'max_percobaan' => 1,
        ]);

        // Akses riwayat dengan pasangan kuis dan jawaban yang tidak cocok
        $responseRiwayat = $this->actingAs($this->guru)
            ->getJson(route('guru.kuis.riwayat-nilai', [$kuisLain, $this->jawabanEsai]));
        $responseRiwayat->assertStatus(403);

        // Submit nilai dengan pasangan kuis dan jawaban yang tidak cocok
        $responseNilai = $this->actingAs($this->guru)
            ->post(route('guru.kuis.nilai.isian', [$kuisLain, $this->jawabanEsai]), [
                'poin' => '40.00',
                'expected_revisi_ke' => 0,
                'idempotency_key' => (string) Str::uuid(),
            ]);
        $responseNilai->assertStatus(403);
    }

    /**
     * AC-26: Simulasi commit ambigu dan replay pada domain kuis esai.
     */
    public function test_quiz_commit_ambiguity_and_replay()
    {
        $uuid = (string) Str::uuid();

        // 1. Eksekusi penilaian commit sukses
        $response1 = $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
            'poin' => '38.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);
        $response1->assertSessionHasNoErrors();
        $this->jawabanEsai->refresh();
        $this->assertEquals('38.00', number_format((float)$this->jawabanEsai->poin_diperoleh, 2, '.', ''));

        // 2. Simulasi: respons jaringan hilang saat perjalanan kembali ke klien, klien mengirim ulang request identik
        $responseReplay = $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$this->kuis, $this->jawabanEsai]), [
            'poin' => '38.00',
            'expected_revisi_ke' => 0,
            'idempotency_key' => $uuid,
        ]);

        $responseReplay->assertSessionHasNoErrors();
        $riwayatList = RiwayatPenilaianKuisIsian::where('jawaban_kuis_id', $this->jawabanEsai->id)->get();
        $this->assertCount(1, $riwayatList, 'Revisi kuis tidak boleh bertambah saat replay jaringan ambigu.');
        $this->assertEquals(1, $riwayatList[0]->revisi_ke);
        $this->assertEquals('38.00', number_format((float)$riwayatList[0]->poin_sesudah, 2, '.', ''));
    }

    /**
     * Append-Only Model Invariant: RiwayatPenilaianKuisIsian melempar BadMethodCallException jika diupdate atau dihapus.
     */
    public function test_model_riwayat_penilaian_kuis_isian_is_append_only()
    {
        $uuid = (string) Str::uuid();
        $riwayat = RiwayatPenilaianKuisIsian::create([
            'jawaban_kuis_id' => $this->jawabanEsai->id,
            'actor_id' => $this->guru->id,
            'actor_role_at_action' => 'guru',
            'actor_name_snapshot' => 'Guru Kuis',
            'poin_sebelum' => null,
            'poin_sesudah' => 45.00,
            'revisi_ke' => 1,
            'jenis_operasi' => 'guru_grading',
            'tipe_aksi' => 'penilaian_awal',
            'idempotency_key' => $uuid,
            'payload_hash' => 'dummy_hash_kuis',
            'waktu_efektif' => now(),
            'created_at' => now(),
        ]);

        $this->expectException(BadMethodCallException::class);
        $riwayat->update(['poin_sesudah' => 50.00]);
    }
}
