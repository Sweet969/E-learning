<?php

namespace Tests\Feature;

use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\PilihanJawaban;
use App\Models\RiwayatPenilaianKuisIsian;
use App\Models\RiwayatPenilaianTugas;
use App\Models\SiswaKelas;
use App\Models\SoalKuis;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use App\Services\KuisService;
use App\Services\NilaiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TugasKuisTest extends TestCase
{
    use DatabaseTransactions;

    private User $guru;
    private User $guruLain;
    private User $siswa1;
    private User $siswa2;
    private TahunAjaran $ta;
    private Kelas $kelas;
    private MataPelajaran $mapel;
    private Pengajaran $pengajaran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru     = User::where('nip_nis', '197501012000031001')->first();
        $this->guruLain = User::where('nip_nis', '198205122005012003')->first();
        $this->siswa1   = User::where('nip_nis', '20240001')->first();
        $this->siswa2   = User::where('nip_nis', '20240002')->first();
        $this->ta       = TahunAjaran::where('is_aktif', true)->first();

        $this->pengajaran = Pengajaran::where('guru_id', $this->guru->id)->first();
        $this->kelas      = $this->pengajaran->kelas;
        $this->mapel      = $this->pengajaran->mataPelajaran;

        // Bersihkan data tes tugas dan kuis
        RiwayatPenilaianKuisIsian::query()->delete();
        RiwayatPenilaianTugas::query()->delete();
        JawabanKuis::query()->delete();
        HasilKuis::query()->delete();
        PilihanJawaban::query()->delete();
        SoalKuis::query()->delete();
        Kuis::query()->delete();

        PengumpulanTugas::query()->delete();
        Tugas::query()->delete();
        User::withTrashed()->whereIn('nip_nis', ['20249999', '20248888'])->forceDelete();
        Kelas::withTrashed()->where('nama', 'B_TEST')->forceDelete();
    }

    protected function tearDown(): void
    {
        RiwayatPenilaianKuisIsian::query()->delete();
        RiwayatPenilaianTugas::query()->delete();
        JawabanKuis::query()->delete();
        HasilKuis::query()->delete();
        PilihanJawaban::query()->delete();
        SoalKuis::query()->delete();
        Kuis::query()->delete();

        PengumpulanTugas::query()->delete();
        Tugas::query()->delete();
        User::withTrashed()->whereIn('nip_nis', ['20249999', '20248888'])->forceDelete();
        Kelas::withTrashed()->where('nama', 'B_TEST')->forceDelete();

        parent::tearDown();
    }

    // ==========================================
    // 1. TUGAS TESTS
    // ==========================================

    public function test_guru_can_create_tugas_with_various_types(): void
    {
        Storage::fake('private');
        Storage::fake('public');
        $fileSoal = UploadedFile::fake()->create('soal-latihan.pdf', 300, 'application/pdf');

        // 1. Tipe File
        $response1 = $this->actingAs($this->guru)->post(route('guru.tugas.store'), [
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Tugas 1: Analisis Numerik',
            'deskripsi' => 'Kerjakan soal dan unggah dalam bentuk PDF.',
            'tipe_pengumpulan' => 'file',
            'batas_pengumpulan' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'file_soal' => $fileSoal,
        ]);
        $response1->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran->id]));
        $this->assertDatabaseHas('tugas', [
            'judul' => 'Tugas 1: Analisis Numerik',
            'tipe_pengumpulan' => 'file',
        ]);

        // 2. Tipe Teks
        $response2 = $this->actingAs($this->guru)->post(route('guru.tugas.store'), [
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Tugas 2: Esai Pemahaman Konsep',
            'deskripsi' => 'Ketikkan esai minimal 200 kata.',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(3)->format('Y-m-d H:i:s'),
        ]);
        $this->assertDatabaseHas('tugas', [
            'judul' => 'Tugas 2: Esai Pemahaman Konsep',
            'tipe_pengumpulan' => 'teks',
        ]);

        // 3. Tipe Link YouTube
        $response3 = $this->actingAs($this->guru)->post(route('guru.tugas.store'), [
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Tugas 3: Video Presentasi Praktik',
            'deskripsi' => 'Upload video presentasi ke YouTube dan kirimkan tautannya.',
            'tipe_pengumpulan' => 'link_youtube',
            'batas_pengumpulan' => now()->addDays(4)->format('Y-m-d H:i:s'),
        ]);
        $this->assertDatabaseHas('tugas', [
            'judul' => 'Tugas 3: Video Presentasi Praktik',
            'tipe_pengumpulan' => 'link_youtube',
        ]);
    }

    public function test_guru_can_edit_and_delete_tugas(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Tugas Lama',
            'deskripsi' => 'Deskripsi lama.',
            'tipe_pengumpulan' => 'file',
            'batas_pengumpulan' => now()->addDays(3),
        ]);

        $responseEdit = $this->actingAs($this->guru)->put(route('guru.tugas.update', $tugas), [
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Tugas Diperbarui',
            'deskripsi' => 'Deskripsi baru.',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(7)->format('Y-m-d H:i:s'),
        ]);

        $responseEdit->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran->id]));
        $this->assertDatabaseHas('tugas', ['id' => $tugas->id, 'judul' => 'Tugas Diperbarui', 'tipe_pengumpulan' => 'teks']);

        // Delete
        $responseDelete = $this->actingAs($this->guru)->delete(route('guru.tugas.destroy', $tugas));
        $responseDelete->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran->id]));
        $this->assertSoftDeleted('tugas', ['id' => $tugas->id]);
    }

    public function test_siswa_can_submit_tugas_and_view(): void
    {
        Storage::fake('private');
        Storage::fake('public');

        // 1. Submit Tipe File
        $tugasFile = Tugas::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Tugas File Siswa',
            'deskripsi' => 'Upload jawaban tugas.',
            'tipe_pengumpulan' => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);

        $fileJawaban = UploadedFile::fake()->create('jawaban-siswa.pdf', 200, 'application/pdf');

        $responseSubmit1 = $this->actingAs($this->siswa1)->post(route('siswa.tugas.submit', $tugasFile), [
            'file_jawaban' => $fileJawaban,
        ]);
        $responseSubmit1->assertRedirect(route('siswa.tugas.show', $tugasFile));
        $this->assertDatabaseHas('pengumpulan_tugas', [
            'tugas_id' => $tugasFile->id,
            'siswa_id' => $this->siswa1->id,
        ]);

        // 2. Submit Tipe Teks
        $tugasTeks = Tugas::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Tugas Teks Siswa',
            'deskripsi' => 'Ketikkan esai.',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(2),
        ]);

        $responseSubmit2 = $this->actingAs($this->siswa1)->post(route('siswa.tugas.submit', $tugasTeks), [
            'teks_jawaban' => 'Ini adalah jawaban esai lengkap siswa mengenai materi bab 1.',
        ]);
        $responseSubmit2->assertRedirect(route('siswa.tugas.show', $tugasTeks));
        $this->assertDatabaseHas('pengumpulan_tugas', [
            'tugas_id' => $tugasTeks->id,
            'siswa_id' => $this->siswa1->id,
            'teks_jawaban' => 'Ini adalah jawaban esai lengkap siswa mengenai materi bab 1.',
        ]);

        // 3. Submit Tipe YouTube
        $tugasYt = Tugas::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Tugas Video YouTube',
            'deskripsi' => 'Kirim URL video.',
            'tipe_pengumpulan' => 'link_youtube',
            'batas_pengumpulan' => now()->addDays(2),
        ]);

        $responseSubmit3 = $this->actingAs($this->siswa1)->post(route('siswa.tugas.submit', $tugasYt), [
            'link_youtube' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
        $responseSubmit3->assertRedirect(route('siswa.tugas.show', $tugasYt));
        $this->assertDatabaseHas('pengumpulan_tugas', [
            'tugas_id' => $tugasYt->id,
            'siswa_id' => $this->siswa1->id,
            'link_youtube' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
    }

    public function test_guru_grading_and_publish_rule(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Tugas Uji Publikasi Nilai',
            'deskripsi' => 'Petunjuk tugas.',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(2),
            'is_nilai_published' => false,
        ]);

        // Dua siswa mengumpulkan
        $p1 = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'siswa_id' => $this->siswa1->id,
            'teks_jawaban' => 'Jawaban Siswa 1',
            'submitted_at' => now(),
        ]);

        $p2 = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'siswa_id' => $this->siswa2->id,
            'teks_jawaban' => 'Jawaban Siswa 2',
            'submitted_at' => now(),
        ]);

        // Coba publish saat p1 dan p2 belum dinilai -> harus gagal sesuai aturan bisnis!
        $nilaiService = app(NilaiService::class);
        $this->assertFalse($nilaiService->canPublishNilaiTugas($tugas));

        $resPublishGagal = $this->actingAs($this->guru)->post(route('guru.tugas.publish', $tugas));
        $resPublishGagal->assertSessionHas('error');
        $this->assertFalse($tugas->fresh()->is_nilai_published);

        // Guru menilai siswa 1
        $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$tugas, $p1]), [
            'nilai' => 90,
            'catatan_guru' => 'Sangat bagus!',
        ]);
        $this->assertEquals(90, $p1->fresh()->nilai);

        // Masih ada siswa 2 yang belum dinilai -> belum bisa publish!
        $this->assertFalse($nilaiService->canPublishNilaiTugas($tugas));

        // Guru menilai siswa 2
        $this->actingAs($this->guru)->post(route('guru.tugas.nilai', [$tugas, $p2]), [
            'nilai' => 85,
            'catatan_guru' => 'Bagus, perbaiki kerapian esai.',
        ]);
        $this->assertEquals(85, $p2->fresh()->nilai);

        // Sekarang semua kiriman telah dinilai -> publish berhasil!
        $this->assertTrue($nilaiService->canPublishNilaiTugas($tugas));
        $resPublishSukses = $this->actingAs($this->guru)->post(route('guru.tugas.publish', $tugas));
        $resPublishSukses->assertSessionHas('success');
        $this->assertTrue($tugas->fresh()->is_nilai_published);

        // Siswa 1 dapat melihat nilainya pada halaman detail tugas
        $resSiswa = $this->actingAs($this->siswa1)->get(route('siswa.tugas.show', $tugas));
        $resSiswa->assertStatus(200);
        $resSiswa->assertSee('90');
        $resSiswa->assertSee('Sangat bagus!');
    }

    // ==========================================
    // 2. KUIS TESTS
    // ==========================================

    public function test_guru_can_create_kuis_and_manage_bank_soal(): void
    {
        // 1. Buat Kuis
        $responseKuis = $this->actingAs($this->guru)->post(route('guru.kuis.store'), [
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Kuis Bab 1: Aljabar',
            'durasi_menit' => 30,
            'max_percobaan' => 2,
            'waktu_mulai' => now()->format('Y-m-d H:i:s'),
            'waktu_selesai' => now()->addDays(2)->format('Y-m-d H:i:s'),
        ]);

        $kuis = Kuis::first();
        $this->assertNotNull($kuis);
        $responseKuis->assertRedirect(route('guru.kuis.soal', $kuis));

        // 2. Tambah Soal Pilihan Ganda (PG)
        $resSoalPg = $this->actingAs($this->guru)->post(route('guru.kuis.soal.store', $kuis), [
            'pertanyaan' => 'Berapakah 2 + 2 * 2?',
            'tipe' => 'pilihan_ganda',
            'poin' => 10,
            'urutan' => 1,
            'pilihan' => ['6', '8', '4', '10'],
            'jawaban_benar' => 0, // 6 adalah benar
        ]);
        $resSoalPg->assertRedirect(route('guru.kuis.soal', $kuis));
        $this->assertDatabaseHas('soal_kuis', ['kuis_id' => $kuis->id, 'tipe' => 'pilihan_ganda', 'poin' => 10]);

        $soalPg = SoalKuis::where('kuis_id', $kuis->id)->first();
        $this->assertEquals(4, $soalPg->pilihanJawaban()->count());
        $this->assertTrue($soalPg->pilihanJawaban()->first()->is_benar);

        // 3. Tambah Soal Isian
        $resSoalIsian = $this->actingAs($this->guru)->post(route('guru.kuis.soal.store', $kuis), [
            'pertanyaan' => 'Jelaskan apa yang dimaksud dengan variabel dalam aljabar!',
            'tipe' => 'isian',
            'poin' => 10,
            'urutan' => 2,
        ]);
        $this->assertDatabaseHas('soal_kuis', ['kuis_id' => $kuis->id, 'tipe' => 'isian', 'poin' => 10]);
    }

    public function test_siswa_can_attempt_kuis_and_auto_score_pg(): void
    {
        $kuis = Kuis::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Kuis Evaluasi Singkat',
            'durasi_menit' => 45,
            'max_percobaan' => 2,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
        ]);

        $soal1 = SoalKuis::create([
            'kuis_id' => $kuis->id,
            'pertanyaan' => 'Ibukota Indonesia?',
            'tipe' => 'pilihan_ganda',
            'poin' => 50,
            'urutan' => 1,
        ]);

        $p1Benar = PilihanJawaban::create(['soal_id' => $soal1->id, 'teks' => 'Jakarta', 'is_benar' => true]);
        $p1Salah = PilihanJawaban::create(['soal_id' => $soal1->id, 'teks' => 'Bandung', 'is_benar' => false]);

        $soal2 = SoalKuis::create([
            'kuis_id' => $kuis->id,
            'pertanyaan' => '2 ^ 3 = ?',
            'tipe' => 'pilihan_ganda',
            'poin' => 50,
            'urutan' => 2,
        ]);

        $p2Benar = PilihanJawaban::create(['soal_id' => $soal2->id, 'teks' => '8', 'is_benar' => true]);
        $p2Salah = PilihanJawaban::create(['soal_id' => $soal2->id, 'teks' => '6', 'is_benar' => false]);

        // Siswa mulai kuis
        $responseMulai = $this->actingAs($this->siswa1)->post(route('siswa.kuis.mulai', $kuis));
        $hasil = HasilKuis::where('kuis_id', $kuis->id)->where('siswa_id', $this->siswa1->id)->first();
        $this->assertNotNull($hasil);
        $responseMulai->assertRedirect(route('siswa.kuis.kerjakan', [$kuis, $hasil]));

        // Siswa menjawab: soal 1 benar, soal 2 salah
        $responseSubmit = $this->actingAs($this->siswa1)->post(route('siswa.kuis.submit', [$kuis, $hasil]), [
            'jawaban' => [
                $soal1->id => $p1Benar->id,
                $soal2->id => $p1Salah->id,
            ],
        ]);

        $responseSubmit->assertRedirect(route('siswa.kuis.selesai', [$kuis, $hasil]));

        $hasil->refresh();
        $this->assertNotNull($hasil->selesai_at);
        // Karena soal 1 benar (50 poin) dan soal 2 salah (0 poin) dari total 100 poin -> nilai 50.00
        $this->assertEquals(50.00, (float) $hasil->nilai);
    }

    public function test_guru_can_grade_isian_and_finalize_kuis_score(): void
    {
        $kuis = Kuis::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Kuis dengan Soal Isian',
            'durasi_menit' => 30,
            'max_percobaan' => 1,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
        ]);

        $soalPg = SoalKuis::create([
            'kuis_id' => $kuis->id,
            'pertanyaan' => 'Soal PG',
            'tipe' => 'pilihan_ganda',
            'poin' => 50,
            'urutan' => 1,
        ]);
        $pBenar = PilihanJawaban::create(['soal_id' => $soalPg->id, 'teks' => 'Opsi Benar', 'is_benar' => true]);

        $soalIsian = SoalKuis::create([
            'kuis_id' => $kuis->id,
            'pertanyaan' => 'Soal Isian',
            'tipe' => 'isian',
            'poin' => 50,
            'urutan' => 2,
        ]);

        $hasil = HasilKuis::create([
            'kuis_id' => $kuis->id,
            'siswa_id' => $this->siswa1->id,
            'percobaan_ke' => 1,
            'mulai_at' => now(),
        ]);

        // Siswa submit kuis
        $kuisService = app(KuisService::class);
        $kuisService->autoScore($hasil, [
            $soalPg->id => $pBenar->id,
            $soalIsian->id => 'Jawaban esai siswa',
        ]);

        // Karena ada soal isian yang belum dinilai guru, nilai akhir masih null!
        $this->assertNull($hasil->fresh()->nilai);

        $jawabanIsian = JawabanKuis::where('hasil_kuis_id', $hasil->id)
            ->where('soal_id', $soalIsian->id)
            ->first();

        // Guru menilai soal isian dengan poin 40 dari 50
        $resNilaiIsian = $this->actingAs($this->guru)->post(route('guru.kuis.nilai.isian', [$kuis, $jawabanIsian]), [
            'poin' => 40,
        ]);
        $resNilaiIsian->assertSessionHas('success');

        // Total didapat = 50 (PG) + 40 (Isian) = 90 dari total 100 poin -> nilai akhir 90.00!
        $this->assertEquals(90.00, (float) $hasil->fresh()->nilai);
    }

    /**
     * TAHAP 1 — VERIFIKASI IDOR: Siswa dari kelas lain tidak boleh mengumpulkan tugas.
     */
    public function test_siswa_cannot_submit_tugas_of_another_class_idor(): void
    {
        // 1. Tugas milik Kelas Pertama (Kelas VII A)
        $tugasKelas1 = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas Khusus Kelas VII A',
            'deskripsi'         => 'Hanya untuk siswa kelas VII A',
            'tipe_pengumpulan'  => 'teks',
            'batas_pengumpulan' => now()->addDays(2),
        ]);

        // 2. Buat Kelas Kedua (Kelas VII B) pada Tahun Ajaran yang sama
        $kelas2 = Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'wali_kelas_id'   => null,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'B_TEST',
        ]);

        // 3. Buat Pengajaran untuk Kelas Kedua
        $pengajaran2 = Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelas2->id,
            'guru_id'           => $this->guruLain->id,
            'mata_pelajaran_id' => $this->mapel->id,
        ]);

        // 4. Daftarkan siswa uji ke Kelas Kedua via relasi SiswaKelas
        $siswaKelas2 = User::create([
            'nip_nis'   => '20248888',
            'name'      => 'Siswa Kelas VII B',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        SiswaKelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelas2->id,
            'siswa_id'        => $siswaKelas2->id,
        ]);

        // Verifikasi relasi kelas aktif siswa kedua adalah Kelas 2 dan bukan Kelas 1
        $this->assertEquals($kelas2->id, $siswaKelas2->kelasAktif->id);
        $this->assertNotEquals($this->kelas->id, $siswaKelas2->kelasAktif->id);

        // 5. Login sebagai Siswa Kelas Kedua dan coba submit tugas milik Kelas Pertama (IDOR attack)
        $responseSiswaKelas2 = $this->actingAs($siswaKelas2)->post(route('siswa.tugas.submit', $tugasKelas1), [
            'teks_jawaban' => 'Percobaan submit tugas kelas lain secara tidak sah',
        ]);
        $responseSiswaKelas2->assertStatus(403);

        // Pastikan tidak ada data yang tersimpan di pengumpulan_tugas untuk siswa kelas 2
        $this->assertDatabaseMissing('pengumpulan_tugas', [
            'tugas_id' => $tugasKelas1->id,
            'siswa_id' => $siswaKelas2->id,
        ]);

        // 6. Buat juga siswa tanpa kelas aktif (belum terdaftar di rombel manapun)
        $siswaTanpaKelas = User::create([
            'nip_nis'   => '20249999',
            'name'      => 'Siswa Tanpa Kelas',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $responseTanpaKelas = $this->actingAs($siswaTanpaKelas)->post(route('siswa.tugas.submit', $tugasKelas1), [
            'teks_jawaban' => 'Jawaban tanpa kelas',
        ]);
        $responseTanpaKelas->assertStatus(403);
        $this->assertDatabaseMissing('pengumpulan_tugas', [
            'tugas_id' => $tugasKelas1->id,
            'siswa_id' => $siswaTanpaKelas->id,
        ]);

        // 7. Pastikan siswa dari kelas yang benar (Kelas Pertama) tetap sukses mengumpulkan tugas
        $responseSiswaSah = $this->actingAs($this->siswa1)->post(route('siswa.tugas.submit', $tugasKelas1), [
            'teks_jawaban' => 'Jawaban siswa sah di kelas VII A',
        ]);
        $responseSiswaSah->assertRedirect(route('siswa.tugas.show', $tugasKelas1));
        $this->assertDatabaseHas('pengumpulan_tugas', [
            'tugas_id' => $tugasKelas1->id,
            'siswa_id' => $this->siswa1->id,
        ]);

        // Cleanup
        SiswaKelas::where('siswa_id', $siswaKelas2->id)->delete();
        $pengajaran2->delete();
        $kelas2->forceDelete();
        $siswaKelas2->forceDelete();
        $siswaTanpaKelas->forceDelete();
    }

    /**
     * TAHAP 1 — VERIFIKASI SESI AKTIF KUIS: Siswa dapat melanjutkan sesi aktif meskipun percobaan terakhir.
     */
    public function test_siswa_can_continue_existing_active_session_even_on_last_attempt(): void
    {
        // Kuis dengan batas 1 kali percobaan saja
        $kuis = Kuis::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul'         => 'Kuis Uji Sesi Tunggal',
            'durasi_menit'  => 30,
            'max_percobaan' => 1,
            'waktu_mulai'   => now()->subMinutes(10),
            'waktu_selesai' => now()->addHours(2),
        ]);

        // 1. Siswa memulai percobaan pertama
        $mulaiResponse = $this->actingAs($this->siswa1)->post(route('siswa.kuis.mulai', $kuis));
        $this->assertEquals(1, $kuis->getJumlahPercobaanSiswa($this->siswa1->id));

        $sessionAktif = HasilKuis::where('kuis_id', $kuis->id)
            ->where('siswa_id', $this->siswa1->id)
            ->whereNull('selesai_at')
            ->first();
        $this->assertNotNull($sessionAktif);
        $mulaiResponse->assertRedirect(route('siswa.kuis.kerjakan', [$kuis, $sessionAktif]));

        // 2. Sekarang attempt count sudah 1 (batas maksimal tercapai).
        // Siswa kembali ke index dan mengklik Mulai lagi:
        // Sistem HARUS mendeteksi sesi aktif dan me-redirect kembali ke halaman pengerjaan sesi tersebut
        $lanjutResponse = $this->actingAs($this->siswa1)->post(route('siswa.kuis.mulai', $kuis));
        $lanjutResponse->assertRedirect(route('siswa.kuis.kerjakan', [$kuis, $sessionAktif]));

        // Tetap hanya 1 record hasil kuis (tidak menduplikasi atau menimpa)
        $this->assertEquals(1, HasilKuis::where('kuis_id', $kuis->id)->where('siswa_id', $this->siswa1->id)->count());

        // 3. Siswa menyelesaikan kuis
        $sessionAktif->update(['selesai_at' => now(), 'nilai' => 85.00]);

        // 4. Setelah sesi selesai dan kuota habis, siswa tidak dapat membuat sesi baru lagi
        $tolakResponse = $this->actingAs($this->siswa1)->post(route('siswa.kuis.mulai', $kuis));
        $tolakResponse->assertSessionHas('error');
        $this->assertEquals(1, HasilKuis::where('kuis_id', $kuis->id)->where('siswa_id', $this->siswa1->id)->count());
    }
}
