<?php

namespace Tests\Feature;

use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kuis;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\RiwayatPenilaianKuisIsian;
use App\Models\RiwayatPenilaianTugas;
use App\Models\SoalKuis;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class DefectFixVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $guru;
    protected User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('nip_nis', 'ADMIN001')->firstOrFail();
        $this->guru = User::where('nip_nis', '197501012000031001')->firstOrFail();
        $this->siswa = User::where('nip_nis', '20240001')->firstOrFail();
    }

    /**
     * DEFECT-B1-01 (Tugas): Halaman admin tidak boleh crash 500 jika tugas di-soft-delete.
     */
    public function test_admin_koreksi_nilai_renders_gracefully_when_tugas_is_soft_deleted(): void
    {
        $pengajaran = Pengajaran::where('guru_id', $this->guru->id)->firstOrFail();

        $siswaKhusus = User::factory()->create([
            'role' => 'siswa',
            'name' => 'Siswa Uji Softdelete Tugas',
            'nip_nis' => 'SDTUGAS' . rand(1000, 9999),
        ]);

        $tugas = Tugas::create([
            'pengajaran_id' => $pengajaran->id,
            'judul' => 'Tugas Uji Soft Delete ' . Str::random(5),
            'deskripsi' => 'Deskripsi tugas uji soft delete',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(7),
        ]);

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'siswa_id' => $siswaKhusus->id,
            'teks_jawaban' => 'Jawaban teks uji soft delete',
            'submitted_at' => now(),
            'nilai' => 75.00,
            'catatan_guru' => 'Catatan awal',
        ]);

        RiwayatPenilaianTugas::create([
            'pengumpulan_tugas_id' => $pengumpulan->id,
            'actor_id' => $this->guru->id,
            'actor_name_snapshot' => $this->guru->name,
            'actor_role_at_action' => 'guru',
            'revisi_ke' => 1,
            'nilai_sebelum' => null,
            'nilai_sesudah' => 75.00,
            'catatan_sebelum' => null,
            'catatan_sesudah' => 'Catatan awal',
            'alasan_koreksi' => null,
            'jenis_operasi' => 'guru_grading',
            'tipe_aksi' => 'penilaian_awal',
            'idempotency_key' => (string) Str::uuid(),
            'payload_hash' => hash('sha256', 'test-tugas-' . $pengumpulan->id),
            'waktu_efektif' => now(),
        ]);

        // Lakukan soft delete pada tugas
        $tugas->delete();
        $this->assertSoftDeleted('tugas', ['id' => $tugas->id]);

        // Request ke halaman koreksi admin tab tugas dengan pencarian siswa khusus
        $response = $this->actingAs($this->admin)->get(route('admin.koreksi.index', [
            'tab' => 'tugas',
            'q' => $siswaKhusus->nip_nis,
        ]));

        $response->assertStatus(200);
        $response->assertSee($tugas->judul);
        $response->assertSee('modalKoreksiTugas' . $pengumpulan->id);
        $response->assertSee('modalRiwayattugas_' . $pengumpulan->id);
    }

    /**
     * DEFECT-B1-01 (Kuis): Halaman admin tidak boleh crash 500 jika kuis di-soft-delete.
     */
    public function test_admin_koreksi_nilai_renders_gracefully_when_kuis_is_soft_deleted(): void
    {
        $pengajaran = Pengajaran::where('guru_id', $this->guru->id)->firstOrFail();

        $siswaKhusus = User::factory()->create([
            'role' => 'siswa',
            'name' => 'Siswa Uji Softdelete Kuis',
            'nip_nis' => 'SDKUIS' . rand(1000, 9999),
        ]);

        $kuis = Kuis::create([
            'pengajaran_id' => $pengajaran->id,
            'judul' => 'Kuis Uji Soft Delete ' . Str::random(5),
            'deskripsi' => 'Deskripsi kuis uji soft delete',
            'durasi_menit' => 45,
            'max_percobaan' => 1,
        ]);

        $soal = SoalKuis::create([
            'kuis_id' => $kuis->id,
            'pertanyaan' => 'Pertanyaan esai uji soft delete',
            'tipe' => 'isian',
            'poin' => 50,
            'urutan' => 1,
        ]);

        $hasilKuis = HasilKuis::create([
            'kuis_id' => $kuis->id,
            'siswa_id' => $siswaKhusus->id,
            'mulai_at' => now()->subHour(),
            'selesai_at' => now()->subMinutes(30),
            'nilai' => 80.00,
        ]);

        $jawaban = JawabanKuis::create([
            'hasil_kuis_id' => $hasilKuis->id,
            'kuis_id' => $kuis->id,
            'siswa_id' => $siswaKhusus->id,
            'soal_id' => $soal->id,
            'teks_jawaban' => 'Jawaban esai uji soft delete',
            'poin_diperoleh' => 40.00,
            'is_benar' => null,
        ]);

        RiwayatPenilaianKuisIsian::create([
            'jawaban_kuis_id' => $jawaban->id,
            'actor_id' => $this->guru->id,
            'actor_name_snapshot' => $this->guru->name,
            'actor_role_at_action' => 'guru',
            'revisi_ke' => 1,
            'poin_sebelum' => null,
            'poin_sesudah' => 40.00,
            'alasan_koreksi' => null,
            'jenis_operasi' => 'guru_grading',
            'tipe_aksi' => 'penilaian_awal',
            'idempotency_key' => (string) Str::uuid(),
            'payload_hash' => hash('sha256', 'test-kuis-' . $jawaban->id),
            'waktu_efektif' => now(),
        ]);

        // Lakukan soft delete pada kuis
        $kuis->delete();
        $this->assertSoftDeleted('kuis', ['id' => $kuis->id]);

        // Request ke halaman koreksi admin tab kuis dengan pencarian siswa khusus
        $response = $this->actingAs($this->admin)->get(route('admin.koreksi.index', [
            'tab' => 'kuis',
            'q' => $siswaKhusus->nip_nis,
        ]));

        $response->assertStatus(200);
        $response->assertSee($kuis->judul);
        $response->assertSee('modalKoreksiKuis' . $jawaban->id);
        $response->assertSee('modalRiwayatkuis_isian_' . $jawaban->id);
    }

    /**
     * DEFECT-B1-02: Modal riwayat tugas pada halaman Guru harus dirender lengkap dengan markup targetnya.
     */
    public function test_guru_penilaian_tugas_renders_riwayat_modal_outside_table(): void
    {
        $pengajaran = Pengajaran::where('guru_id', $this->guru->id)->firstOrFail();

        $tugas = Tugas::create([
            'pengajaran_id' => $pengajaran->id,
            'judul' => 'Tugas Guru Modal Uji ' . Str::random(5),
            'deskripsi' => 'Deskripsi pengujian modal',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(7),
        ]);

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'siswa_id' => $this->siswa->id,
            'teks_jawaban' => 'Jawaban siswa untuk uji modal riwayat',
            'submitted_at' => now(),
            'nilai' => 85.00,
            'catatan_guru' => 'Nilai pertama guru',
        ]);

        RiwayatPenilaianTugas::create([
            'pengumpulan_tugas_id' => $pengumpulan->id,
            'actor_id' => $this->guru->id,
            'actor_name_snapshot' => $this->guru->name,
            'actor_role_at_action' => 'guru',
            'revisi_ke' => 1,
            'nilai_sebelum' => null,
            'nilai_sesudah' => 85.00,
            'catatan_sebelum' => null,
            'catatan_sesudah' => 'Nilai pertama guru',
            'alasan_koreksi' => null,
            'jenis_operasi' => 'guru_grading',
            'tipe_aksi' => 'penilaian_awal',
            'idempotency_key' => (string) Str::uuid(),
            'payload_hash' => hash('sha256', 'test-guru-modal-' . $pengumpulan->id),
            'waktu_efektif' => now(),
        ]);

        $response = $this->actingAs($this->guru)->get(route('guru.tugas.penilaian', $tugas));

        $response->assertStatus(200);

        // Pastikan trigger button ada
        $response->assertSee('data-bs-target="#modalRiwayatTugas_' . $pengumpulan->id . '"', false);

        // Pastikan modal container ada di DOM dan dirender dengan komponen riwayat
        $response->assertSee('id="modalRiwayatTugas_' . $pengumpulan->id . '"', false);
        $response->assertSee('Riwayat Penilaian: ' . $this->siswa->name);
        $response->assertSee('Nilai pertama guru');
    }

    /**
     * FINAL CHECK B (E5 Contract): Verifikasi runtime bahwa replay idempotensi mengembalikan
     * is_replay=true tanpa duplikasi riwayat, dan penolakan 409 pada payload/target conflict.
     */
    public function test_e5_idempotent_replay_and_conflict_response_contracts(): void
    {
        $pengajaran = Pengajaran::where('guru_id', $this->guru->id)->firstOrFail();

        $siswa1 = User::factory()->create([
            'role' => 'siswa',
            'name' => 'Siswa E5 Kontrak Satu',
            'nip_nis' => 'E5SISWA1_' . rand(1000, 9999),
        ]);

        $siswa2 = User::factory()->create([
            'role' => 'siswa',
            'name' => 'Siswa E5 Kontrak Dua',
            'nip_nis' => 'E5SISWA2_' . rand(1000, 9999),
        ]);

        $tugas = Tugas::create([
            'pengajaran_id' => $pengajaran->id,
            'judul' => 'Tugas Uji E5 Kontrak ' . Str::random(5),
            'deskripsi' => 'Deskripsi tugas kontrak idempotensi',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(7),
        ]);

        $pengumpulan1 = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'siswa_id' => $siswa1->id,
            'teks_jawaban' => 'Jawaban siswa 1 untuk kontrak E5',
            'submitted_at' => now(),
        ]);

        $pengumpulan2 = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'siswa_id' => $siswa2->id,
            'teks_jawaban' => 'Jawaban siswa 2 untuk kontrak E5 target beda',
            'submitted_at' => now(),
        ]);

        $idempotencyKey = (string) Str::uuid();

        // 1. First grading request (original execution)
        $response1 = $this->actingAs($this->guru)->postJson(
            route('guru.tugas.nilai', [$tugas, $pengumpulan1]),
            [
                'nilai' => 88.00,
                'catatan_guru' => 'Catatan awal E5',
                'idempotency_key' => $idempotencyKey,
                'expected_revisi_ke' => 0,
            ]
        );

        $response1->assertStatus(200);
        $response1->assertJsonPath('success', true);
        $response1->assertJsonPath('data.is_replay', false);
        $response1->assertJsonPath('correlation.is_replay', false);
        $response1->assertJsonPath('correlation.idempotency_key', $idempotencyKey);
        $this->assertEquals(1, RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulan1->id)->count());

        // 2. Replay request (identical key and identical payload)
        $responseReplay = $this->actingAs($this->guru)->postJson(
            route('guru.tugas.nilai', [$tugas, $pengumpulan1]),
            [
                'nilai' => 88.00,
                'catatan_guru' => 'Catatan awal E5',
                'idempotency_key' => $idempotencyKey,
                'expected_revisi_ke' => 0,
            ]
        );

        $responseReplay->assertStatus(200);
        $responseReplay->assertJsonPath('success', true);
        $responseReplay->assertJsonPath('data.is_replay', true);
        $responseReplay->assertJsonPath('correlation.is_replay', true);
        $responseReplay->assertJsonPath('correlation.idempotency_key', $idempotencyKey);
        // Verify 0 duplicate rows created
        $this->assertEquals(1, RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulan1->id)->count());

        // 3. Conflict request: Same key with different payload (nilai berbeda)
        $responseConflictPayload = $this->actingAs($this->guru)->postJson(
            route('guru.tugas.nilai', [$tugas, $pengumpulan1]),
            [
                'nilai' => 95.00,
                'catatan_guru' => 'Catatan E5 payload sengaja diubah',
                'idempotency_key' => $idempotencyKey,
                'expected_revisi_ke' => 0,
            ]
        );

        $responseConflictPayload->assertStatus(409);
        $this->assertStringContainsString(
            'Idempotency conflict',
            $responseConflictPayload->json('message') ?? (string) $responseConflictPayload->getContent()
        );
        $this->assertEquals(1, RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulan1->id)->count());

        // 4. Conflict request: Same key with different target ($pengumpulan2)
        $responseConflictTarget = $this->actingAs($this->guru)->postJson(
            route('guru.tugas.nilai', [$tugas, $pengumpulan2]),
            [
                'nilai' => 88.00,
                'catatan_guru' => 'Catatan awal E5',
                'idempotency_key' => $idempotencyKey,
                'expected_revisi_ke' => 0,
            ]
        );

        $responseConflictTarget->assertStatus(409);
        $this->assertStringContainsString(
            'Idempotency conflict',
            $responseConflictTarget->json('message') ?? (string) $responseConflictTarget->getContent()
        );
        $this->assertEquals(0, RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulan2->id)->count());
        $this->assertEquals(1, RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $pengumpulan1->id)->count());
    }
}
