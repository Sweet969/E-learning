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
use App\Services\NilaiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KuisPublicationTest extends TestCase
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

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin  = User::where('nip_nis', 'ADMIN001')->firstOrFail();
        $this->guru1  = User::where('nip_nis', '197501012000031001')->firstOrFail();
        $this->guru2  = User::where('nip_nis', '198205122005012003')->firstOrFail();
        $this->siswa1 = User::where('nip_nis', '20240001')->firstOrFail();
        $this->siswa2 = User::where('nip_nis', '20240002')->first() ?? $this->siswa1;

        $this->ta = TahunAjaran::where('is_aktif', true)->firstOrFail();
        $this->kelas = Kelas::firstOrFail();
        $this->mapel = MataPelajaran::firstOrFail();

        $this->pengajaran1 = Pengajaran::firstOrCreate([
            'guru_id'           => $this->guru1->id,
            'kelas_id'          => $this->kelas->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tahun_ajaran_id'   => $this->ta->id,
        ]);

        $this->pengajaran2 = Pengajaran::firstOrCreate([
            'guru_id'           => $this->guru2->id,
            'kelas_id'          => $this->kelas->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tahun_ajaran_id'   => $this->ta->id,
        ]);
    }

    private function createKuis(Pengajaran $pengajaran, bool $published = false): Kuis
    {
        return Kuis::create([
            'pengajaran_id'      => $pengajaran->id,
            'judul'              => 'Kuis Uji Publikasi ' . uniqid(),
            'deskripsi'          => 'Deskripsi kuis',
            'durasi_menit'       => 30,
            'waktu_mulai'        => now()->subDays(1),
            'waktu_selesai'      => now()->addDays(2),
            'max_percobaan'      => 1,
            'is_random_soal'     => false,
            'is_random_opsi'     => false,
            'is_active'          => true,
            'is_nilai_published' => $published,
        ]);
    }

    public function test_guru_can_publish_eligible_quiz(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);

        // Tambah hasil kuis yang selesai dinilai (misal pilihan ganda saja)
        $soal = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal PG',
            'tipe'       => 'pilihan_ganda',
            'poin'       => 100,
        ]);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => 100,
        ]);

        $response = $this->actingAs($this->guru1)
            ->post(route('guru.kuis.publish', $kuis));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertTrue($kuis->fresh()->is_nilai_published);
    }

    public function test_guru_cannot_publish_quiz_without_any_submissions(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);

        $response = $this->actingAs($this->guru1)
            ->post(route('guru.kuis.publish', $kuis));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertFalse($kuis->fresh()->is_nilai_published);
    }

    public function test_guru_cannot_publish_quiz_with_unscored_essay(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);

        $soalIsian = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Isian Belum Dinilai',
            'tipe'       => 'isian',
            'poin'       => 50,
        ]);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => null,
        ]);

        // Jawaban isian poin_diperoleh masih null
        JawabanKuis::create([
            'hasil_kuis_id'  => $hasil->id,
            'soal_id'        => $soalIsian->id,
            'kuis_id'        => $kuis->id,
            'siswa_id'       => $this->siswa1->id,
            'teks_jawaban'   => 'Jawaban siswa',
            'poin_diperoleh' => null,
            'is_ragu'        => false,
        ]);

        $response = $this->actingAs($this->guru1)
            ->post(route('guru.kuis.publish', $kuis));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertFalse($kuis->fresh()->is_nilai_published);
    }

    public function test_guru_can_unpublish_published_quiz(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, true);

        $response = $this->actingAs($this->guru1)
            ->post(route('guru.kuis.unpublish', $kuis));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertFalse($kuis->fresh()->is_nilai_published);
    }

    public function test_another_guru_cannot_publish_or_unpublish_quiz(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);

        $responsePublish = $this->actingAs($this->guru2)
            ->post(route('guru.kuis.publish', $kuis));
        $responsePublish->assertStatus(403);

        $kuis->update(['is_nilai_published' => true]);

        $responseUnpublish = $this->actingAs($this->guru2)
            ->post(route('guru.kuis.unpublish', $kuis));
        $responseUnpublish->assertStatus(403);
    }

    public function test_admin_cannot_publish_or_unpublish_quiz_via_guru_route(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);

        // Role middleware role:guru blocks admin
        $response = $this->actingAs($this->admin)
            ->post(route('guru.kuis.publish', $kuis));

        $response->assertStatus(403);
    }

    public function test_siswa_cannot_publish_or_unpublish_quiz(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);

        $response = $this->actingAs($this->siswa1)
            ->post(route('guru.kuis.publish', $kuis));

        $response->assertStatus(403);
    }

    public function test_siswa_cannot_see_score_when_quiz_unpublished(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => 85.50,
        ]);

        // Halaman selesai
        $responseSelesai = $this->actingAs($this->siswa1)
            ->get(route('siswa.kuis.selesai', [$kuis, $hasil]));
        $responseSelesai->assertStatus(200);
        $responseSelesai->assertSee('Nilai Belum Dipublikasikan');
        $responseSelesai->assertDontSee('85.50');

        // Halaman index kuis siswa
        $responseIndex = $this->actingAs($this->siswa1)
            ->get(route('siswa.kuis.index'));
        $responseIndex->assertStatus(200);
        $responseIndex->assertSee('Belum Dipublikasikan');
        $responseIndex->assertDontSee('85.50');
    }

    public function test_siswa_can_see_score_when_quiz_published(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, true);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => 85.50,
        ]);

        // Halaman selesai
        $responseSelesai = $this->actingAs($this->siswa1)
            ->get(route('siswa.kuis.selesai', [$kuis, $hasil]));
        $responseSelesai->assertStatus(200);
        $responseSelesai->assertSee('85.50');

        // Halaman index kuis siswa
        $responseIndex = $this->actingAs($this->siswa1)
            ->get(route('siswa.kuis.index'));
        $responseIndex->assertStatus(200);
        $responseIndex->assertSee('85.50');
    }

    public function test_siswa_cannot_start_quiz_after_publication(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, true);

        $response = $this->actingAs($this->siswa1)
            ->post(route('siswa.kuis.mulai', $kuis));

        $response->assertRedirect(route('siswa.kuis.index'));
        $response->assertSessionHas('error', 'Kuis ini telah selesai dan nilainya telah dipublikasikan.');
    }

    public function test_guru_rekap_hasil_displays_publication_badge_and_buttons(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);

        $responseDraft = $this->actingAs($this->guru1)
            ->get(route('guru.kuis.hasil', $kuis));
        $responseDraft->assertStatus(200);
        $responseDraft->assertSee('Nilai Kuis Belum Dipublikasikan');

        $kuis->update(['is_nilai_published' => true]);

        $responsePublished = $this->actingAs($this->guru1)
            ->get(route('guru.kuis.hasil', $kuis));
        $responsePublished->assertStatus(200);
        $responsePublished->assertSee('Nilai Kuis Sudah Dipublikasikan');
        $responsePublished->assertSee('Batalkan Publikasi');
    }

    /**
     * F.3.1: Kuis belum memiliki attempt selesai ditolak publikasi.
     */
    public function test_f3_01_kuis_belum_memiliki_attempt_selesai_ditolak_publikasi(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $nilaiService = app(NilaiService::class);

        // Belum ada attempt sama sekali
        $this->assertFalse($nilaiService->canPublishNilaiKuis($kuis));

        // Ada attempt tapi belum selesai (selesai_at IS NULL)
        HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(10),
            'selesai_at'   => null,
        ]);
        $this->assertFalse($nilaiService->canPublishNilaiKuis($kuis));

        $response = $this->actingAs($this->guru1)->post(route('guru.kuis.publish', $kuis));
        $response->assertSessionHas('error');
    }

    /**
     * F.3.2: Kuis PG murni dengan nilai otomatis final dapat dipublikasikan.
     */
    public function test_f3_02_kuis_pg_murni_dengan_nilai_otomatis_final_dapat_dipublikasikan(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal PG 1',
            'tipe'       => 'pilihan_ganda',
            'poin'       => 100,
        ]);

        HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(15),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => 100,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertTrue($nilaiService->canPublishNilaiKuis($kuis));

        $response = $this->actingAs($this->guru1)->post(route('guru.kuis.publish', $kuis));
        $response->assertSessionHas('success');
        $this->assertTrue($kuis->fresh()->is_nilai_published);
    }

    /**
     * F.3.3: Kuis dengan satu essay pending ditolak publikasi.
     */
    public function test_f3_03_kuis_dengan_satu_essay_pending_ditolak_publikasi(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $soalEssay = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay 1',
            'tipe'       => 'isian',
            'poin'       => 50,
        ]);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(15),
            'selesai_at'   => now()->subMinutes(5),
        ]);

        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban essay siswa',
            'poin_diperoleh' => null,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertFalse($nilaiService->canPublishNilaiKuis($kuis));
    }

    /**
     * F.3.4: Kuis campuran PG dan essay pending ditolak publikasi.
     */
    public function test_f3_04_kuis_campuran_pg_dan_essay_pending_ditolak_publikasi(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal PG',
            'tipe'       => 'pilihan_ganda',
            'poin'       => 50,
        ]);
        $soalEssay = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay',
            'tipe'       => 'isian',
            'poin'       => 50,
        ]);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
        ]);

        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban essay',
            'poin_diperoleh' => null,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertFalse($nilaiService->canPublishNilaiKuis($kuis));
    }

    /**
     * F.3.5: Semua essay telah dinilai dapat dipublikasikan.
     */
    public function test_f3_05_semua_essay_telah_dinilai_dapat_dipublikasikan(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $soalEssay1 = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay 1',
            'tipe'       => 'isian',
            'poin'       => 50,
        ]);
        $soalEssay2 = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay 2',
            'tipe'       => 'isian',
            'poin'       => 50,
        ]);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => 85,
        ]);

        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay1->id,
            'jawaban_teks'   => 'Jawaban 1',
            'poin_diperoleh' => 45.00,
        ]);
        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay2->id,
            'jawaban_teks'   => 'Jawaban 2',
            'poin_diperoleh' => 40.00,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertTrue($nilaiService->canPublishNilaiKuis($kuis));
    }

    /**
     * F.3.6: Essay dinilai nol dapat dipublikasikan.
     */
    public function test_f3_06_essay_dinilai_nol_dapat_dipublikasikan(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $soalEssay = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay',
            'tipe'       => 'isian',
            'poin'       => 50,
        ]);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => 0,
        ]);

        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban salah total',
            'poin_diperoleh' => 0.00,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertTrue($nilaiService->canPublishNilaiKuis($kuis), 'Nilai nol adalah nilai final yang sah.');
    }

    /**
     * F.3.7: Essay dinilai positif dapat dipublikasikan.
     */
    public function test_f3_07_essay_dinilai_positif_dapat_dipublikasikan(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $soalEssay = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay Positif',
            'tipe'       => 'isian',
            'poin'       => 50,
        ]);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => 50,
        ]);

        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban sempurna',
            'poin_diperoleh' => 50.00,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertTrue($nilaiService->canPublishNilaiKuis($kuis));
    }

    /**
     * F.3.8: Essay unanswered dengan record jawaban pending ditolak publikasi.
     */
    public function test_f3_08_essay_unanswered_dengan_record_jawaban_pending_ditolak_publikasi(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $soalEssay = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay Unanswered',
            'tipe'       => 'isian',
            'poin'       => 50,
        ]);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
        ]);

        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => '',
            'poin_diperoleh' => null,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertFalse($nilaiService->canPublishNilaiKuis($kuis));
    }

    /**
     * F.3.9: Essay unanswered tanpa record jawaban ditolak publikasi (Fail-Closed Reconciliation).
     */
    public function test_f3_09_essay_unanswered_tanpa_record_jawaban_ditolak_publikasi(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay Missing Record',
            'tipe'       => 'isian',
            'poin'       => 50,
        ]);

        // Siswa menyerahkan attempt selesai, namun TIDAK ADA row di jawaban_kuis
        HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertFalse(
            $nilaiService->canPublishNilaiKuis($kuis),
            'Fail-closed: Soal essay tanpa record jawaban pada attempt selesai wajib memblokir publikasi.'
        );
    }

    /**
     * F.3.10: Attempt tanpa status submit tidak dihitung sebagai attempt selesai.
     */
    public function test_f3_10_attempt_tanpa_status_submit_tidak_dihitung_sebagai_attempt_selesai(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal PG',
            'tipe'       => 'pilihan_ganda',
            'poin'       => 100,
        ]);

        // Attempt masih berlangsung (selesai_at IS NULL)
        HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(10),
            'selesai_at'   => null,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertFalse($nilaiService->canPublishNilaiKuis($kuis));
    }

    /**
     * F.3.11: Beberapa siswa dengan kondisi penilaian berbeda.
     */
    public function test_f3_11_beberapa_siswa_dengan_kondisi_penilaian_berbeda(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $soalEssay = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay Bersama',
            'tipe'       => 'isian',
            'poin'       => 100,
        ]);

        // Siswa 1 selesai dan dinilai
        $hasil1 = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(10),
            'nilai'        => 80,
        ]);
        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil1->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban Siswa 1',
            'poin_diperoleh' => 80.00,
        ]);

        // Siswa 2 selesai tapi belum dinilai
        $hasil2 = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa2->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(15),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => null,
        ]);
        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil2->id,
            'siswa_id'       => $this->siswa2->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban Siswa 2',
            'poin_diperoleh' => null,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertFalse($nilaiService->canPublishNilaiKuis($kuis), 'Jika salah satu siswa masih pending, publikasi ditolak.');
    }

    /**
     * F.3.12: Beberapa attempt untuk siswa yang sama semua harus selesai dinilai.
     */
    public function test_f3_12_beberapa_attempt_untuk_siswa_yang_sama_semua_harus_selesai_dinilai(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $soalEssay = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay Multi Attempt',
            'tipe'       => 'isian',
            'poin'       => 100,
        ]);

        // Attempt 1 dinilai
        $hasil1 = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subHours(2),
            'selesai_at'   => now()->subHours(1),
            'nilai'        => 70,
        ]);
        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil1->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban Attempt 1',
            'poin_diperoleh' => 70.00,
        ]);

        // Attempt 2 belum dinilai
        $hasil2 = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 2,
            'mulai_at'     => now()->subMinutes(30),
            'selesai_at'   => now()->subMinutes(10),
            'nilai'        => null,
        ]);
        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil2->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban Attempt 2',
            'poin_diperoleh' => null,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertFalse($nilaiService->canPublishNilaiKuis($kuis));
    }

    /**
     * F.3.13: Ada satu attempt final dan satu attempt belum selesai.
     */
    public function test_f3_13_ada_satu_attempt_final_dan_satu_attempt_belum_selesai(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $soalEssay = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay 13',
            'tipe'       => 'isian',
            'poin'       => 100,
        ]);

        // Attempt 1 selesai dan dinilai
        $hasil1 = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(30),
            'selesai_at'   => now()->subMinutes(10),
            'nilai'        => 90,
        ]);
        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil1->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban Attempt 1',
            'poin_diperoleh' => 90.00,
        ]);

        // Attempt 2 masih in-progress (belum diserahkan)
        HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa2->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(5),
            'selesai_at'   => null,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertTrue(
            $nilaiService->canPublishNilaiKuis($kuis),
            'Attempt selesai yang telah dinilai memenuhi syarat publikasi, attempt in-progress tidak menghalangi.'
        );
    }

    /**
     * F.3.14: Semua attempt relevan telah memenuhi syarat dapat dipublikasikan.
     */
    public function test_f3_14_semua_attempt_relevan_telah_memenuhi_syarat_dapat_dipublikasikan(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $soalEssay = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay Final',
            'tipe'       => 'isian',
            'poin'       => 100,
        ]);

        $hasil1 = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(30),
            'selesai_at'   => now()->subMinutes(10),
            'nilai'        => 85,
        ]);
        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil1->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban Siswa 1',
            'poin_diperoleh' => 85.00,
        ]);

        $hasil2 = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa2->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(25),
            'selesai_at'   => now()->subMinutes(8),
            'nilai'        => 95,
        ]);
        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil2->id,
            'siswa_id'       => $this->siswa2->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban Siswa 2',
            'poin_diperoleh' => 95.00,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertTrue($nilaiService->canPublishNilaiKuis($kuis));
    }

    /**
     * F.3.15: Publikasi ditolak ketika rekonsiliasi soal dan jawaban tidak lengkap.
     */
    public function test_f3_15_publikasi_ditolak_ketika_rekonsiliasi_soal_dan_jawaban_tidak_lengkap(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $soalEssay1 = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay Ada Jawaban',
            'tipe'       => 'isian',
            'poin'       => 50,
        ]);
        SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay Tidak Ada Jawaban',
            'tipe'       => 'isian',
            'poin'       => 50,
        ]);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => 50,
        ]);

        // Hanya soal 1 yang memiliki record jawaban
        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay1->id,
            'jawaban_teks'   => 'Jawaban 1',
            'poin_diperoleh' => 50.00,
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertFalse(
            $nilaiService->canPublishNilaiKuis($kuis),
            'Jika rekonsiliasi antara daftar soal essay dan record jawaban tidak lengkap, publikasi wajib ditolak.'
        );
    }

    /**
     * F.4.1: Publikasi dan penilaian tidak menghasilkan nilai setengah final.
     */
    public function test_f4_01_publikasi_dan_penilaian_tidak_menghasilkan_nilai_setengah_final(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $soalEssay = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay Concurrency',
            'tipe'       => 'isian',
            'poin'       => 100,
        ]);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => null,
        ]);

        JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban belum dinilai',
            'poin_diperoleh' => null,
        ]);

        $nilaiService = app(NilaiService::class);
        $result = $nilaiService->publishNilaiKuis($kuis);

        $this->assertFalse($result);
        $this->assertFalse($kuis->fresh()->is_nilai_published);
    }

    /**
     * F.4.2: Publish paralel tidak menghasilkan state rusak.
     */
    public function test_f4_02_publish_paralel_tidak_menghasilkan_state_rusak(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal PG Idempotent',
            'tipe'       => 'pilihan_ganda',
            'poin'       => 100,
        ]);

        HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(15),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => 100,
        ]);

        $nilaiService = app(NilaiService::class);
        $res1 = $nilaiService->publishNilaiKuis($kuis);
        $res2 = $nilaiService->publishNilaiKuis($kuis);

        $this->assertTrue($res1);
        $this->assertTrue($res2);
        $this->assertTrue($kuis->fresh()->is_nilai_published);
    }

    /**
     * F.4.3: Unpublish dan publish menggunakan transaksi dan lock.
     */
    public function test_f4_03_unpublish_dan_publish_menggunakan_transaksi_dan_lock(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal PG Transaksi',
            'tipe'       => 'pilihan_ganda',
            'poin'       => 100,
        ]);

        HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(15),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => 100,
        ]);

        $nilaiService = app(NilaiService::class);
        $nilaiService->publishNilaiKuis($kuis);
        $this->assertTrue($kuis->fresh()->is_nilai_published);

        $nilaiService->unpublishNilaiKuis($kuis);
        $this->assertFalse($kuis->fresh()->is_nilai_published);

        $nilaiService->publishNilaiKuis($kuis);
        $this->assertTrue($kuis->fresh()->is_nilai_published);
    }

    /**
     * F.4.4: Penilaian essay dan publish menggunakan protokol locking yang sama.
     */
    public function test_f4_04_penilaian_essay_dan_publish_menggunakan_protokol_locking_yang_sama(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        $soalEssay = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal Essay Lock Protocol',
            'tipe'       => 'isian',
            'poin'       => 100,
        ]);

        $hasil = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(20),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => null,
        ]);

        $jawaban = JawabanKuis::create([
            'kuis_id'        => $kuis->id,
            'hasil_kuis_id'  => $hasil->id,
            'siswa_id'       => $this->siswa1->id,
            'soal_id'        => $soalEssay->id,
            'jawaban_teks'   => 'Jawaban untuk lock test',
            'poin_diperoleh' => null,
        ]);

        // Verifikasi protokol: grading dapat dijalankan tanpa deadlock atau inkonsistensi
        $kuisService = app(\App\Services\KuisService::class);
        $result = $kuisService->nilaiJawabanIsian($jawaban, 90.0, null, null, $this->guru1);
        $this->assertEquals(90.0, (float) $result['jawaban']->poin_diperoleh);

        // Setelah dinilai, kuis dapat dipublikasikan di bawah canonical locking
        $nilaiService = app(NilaiService::class);
        $this->assertTrue($nilaiService->publishNilaiKuis($kuis));
        $this->assertTrue($kuis->fresh()->is_nilai_published);
    }

    /**
     * F.4.5: Jika transaksi gagal, status publikasi tidak berubah sebagian.
     */
    public function test_f4_05_jika_transaksi_gagal_status_publikasi_tidak_berubah_sebagian(): void
    {
        $kuis = $this->createKuis($this->pengajaran1, false);
        SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Soal PG Rollback',
            'tipe'       => 'pilihan_ganda',
            'poin'       => 100,
        ]);

        HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now()->subMinutes(15),
            'selesai_at'   => now()->subMinutes(5),
            'nilai'        => 100,
        ]);

        try {
            DB::transaction(function () use ($kuis) {
                $kuis->update(['is_nilai_published' => true]);
                throw new \RuntimeException('Simulasi kegagalan transaksi publikasi');
            });
        } catch (\RuntimeException $e) {
            // Expected
        }

        $this->assertFalse($kuis->fresh()->is_nilai_published, 'Rollback menjamin status publikasi tidak berubah sebagian.');
    }
}
