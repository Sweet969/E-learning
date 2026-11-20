<?php

namespace Tests\Feature;

use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SafeFileReplacementSiswaTugasTest extends TestCase
{
    use DatabaseTransactions;

    private User $guru;
    private User $siswa1;
    private User $siswa2;
    private Pengajaran $pengajaran;
    private array $createdTugasIds = [];
    private array $createdPengumpulanIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');

        $this->guru = User::where('nip_nis', '197501012000031001')->first();
        $this->pengajaran = Pengajaran::where('guru_id', $this->guru->id)->first();
        $this->siswa1 = User::where('nip_nis', '20240001')->first();
        $this->siswa2 = User::where('nip_nis', '20240002')->first();

        $this->createdTugasIds = [];
        $this->createdPengumpulanIds = [];
    }

    protected function tearDown(): void
    {
        if (!empty($this->createdPengumpulanIds)) {
            PengumpulanTugas::whereIn('id', $this->createdPengumpulanIds)->forceDelete();
        }

        if (!empty($this->createdTugasIds)) {
            PengumpulanTugas::whereIn('tugas_id', $this->createdTugasIds)->forceDelete();
            Tugas::whereIn('id', $this->createdTugasIds)->forceDelete();
        }

        Mockery::close();
        parent::tearDown();
    }

    /**
     * Skenario 1: Submit pertama berhasil dan file jawaban tersimpan di disk private.
     */
    public function test_first_submission_success_stores_file_in_private_disk(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 1',
            'deskripsi'         => 'Instruksi tugas 1',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $fileJawaban = UploadedFile::fake()->create('jawaban_siswa_1.pdf', 200, 'application/pdf');

        $response = $this->actingAs($this->siswa1)->post(
            route('siswa.tugas.submit', $tugas),
            ['file_jawaban' => $fileJawaban]
        );

        $response->assertRedirect(route('siswa.tugas.show', $tugas));
        $response->assertSessionHas('success', 'Jawaban tugas Anda berhasil dikumpulkan.');

        $pengumpulan = PengumpulanTugas::where('tugas_id', $tugas->id)
            ->where('siswa_id', $this->siswa1->id)
            ->first();

        $this->assertNotNull($pengumpulan);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $this->assertNotNull($pengumpulan->file_jawaban);
        $this->assertTrue(Storage::disk('private')->exists($pengumpulan->file_jawaban));
    }

    /**
     * Skenario 2: Penggantian jawaban berhasil; database menunjuk file baru
     * dan file lama dibersihkan dari disk setelah commit.
     */
    public function test_replacement_success_stores_new_file_and_deletes_old_file_after_commit(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 2',
            'deskripsi'         => 'Instruksi tugas 2',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $oldFile = UploadedFile::fake()->create('old_jawaban.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas/jawaban', 'private');

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa1->id,
            'file_jawaban' => $oldPath,
            'submitted_at' => now()->subDay(),
        ]);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $this->assertTrue(Storage::disk('private')->exists($oldPath));

        $newFile = UploadedFile::fake()->create('new_jawaban.pdf', 250, 'application/pdf');

        $response = $this->actingAs($this->siswa1)->post(
            route('siswa.tugas.submit', $tugas),
            ['file_jawaban' => $newFile]
        );

        $response->assertRedirect(route('siswa.tugas.show', $tugas));
        $response->assertSessionHas('success', 'Jawaban tugas Anda berhasil dikumpulkan.');

        $pengumpulan->refresh();
        $this->assertNotEquals($oldPath, $pengumpulan->file_jawaban);

        // File baru ada di private disk
        $this->assertTrue(Storage::disk('private')->exists($pengumpulan->file_jawaban));

        // File lama terhapus dari private disk
        $this->assertFalse(Storage::disk('private')->exists($oldPath));
    }

    /**
     * Skenario 3: Update tanpa file baru (misal tipe tugas teks) mempertahankan
     * file lama dan path database yang ada.
     */
    public function test_update_without_new_file_preserves_old_file_and_database_path(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas Teks 3',
            'deskripsi'         => 'Instruksi tugas 3',
            'tipe_pengumpulan'  => 'teks',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $oldFile = UploadedFile::fake()->create('existing_file.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas/jawaban', 'private');

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa1->id,
            'file_jawaban' => $oldPath,
            'teks_jawaban' => 'Jawaban teks lama',
            'submitted_at' => now()->subDay(),
        ]);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $response = $this->actingAs($this->siswa1)->post(
            route('siswa.tugas.submit', $tugas),
            ['teks_jawaban' => 'Jawaban teks baru yang diperbarui']
        );

        $response->assertRedirect(route('siswa.tugas.show', $tugas));

        $pengumpulan->refresh();
        $this->assertSame('Jawaban teks baru yang diperbarui', $pengumpulan->teks_jawaban);
        $this->assertSame($oldPath, $pengumpulan->file_jawaban);
        $this->assertTrue(Storage::disk('private')->exists($oldPath));
    }

    /**
     * Skenario 4: File legacy pada disk public dapat diganti dan dibersihkan dari disk public.
     */
    public function test_legacy_public_file_replacement_cleans_up_from_public_disk(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 4',
            'deskripsi'         => 'Instruksi tugas 4',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $legacyPath = 'tugas/jawaban/legacy_public_jawaban.pdf';
        Storage::disk('public')->put($legacyPath, 'legacy answer content');

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa1->id,
            'file_jawaban' => $legacyPath,
            'submitted_at' => now()->subDay(),
        ]);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $this->assertTrue(Storage::disk('public')->exists($legacyPath));

        $newFile = UploadedFile::fake()->create('replacement_file.pdf', 150, 'application/pdf');

        $response = $this->actingAs($this->siswa1)->post(
            route('siswa.tugas.submit', $tugas),
            ['file_jawaban' => $newFile]
        );

        $response->assertRedirect(route('siswa.tugas.show', $tugas));

        $pengumpulan->refresh();
        $this->assertNotEquals($legacyPath, $pengumpulan->file_jawaban);
        $this->assertTrue(Storage::disk('private')->exists($pengumpulan->file_jawaban));
        $this->assertFalse(Storage::disk('public')->exists($legacyPath));
    }

    /**
     * Skenario 5: File lama yang sudah tidak ada secara fisik tidak menghalangi penggantian.
     */
    public function test_replacement_succeeds_even_if_old_file_is_physically_missing(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 5',
            'deskripsi'         => 'Instruksi tugas 5',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $ghostPath = 'tugas/jawaban/non_existent_answer.pdf';

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa1->id,
            'file_jawaban' => $ghostPath,
            'submitted_at' => now()->subDay(),
        ]);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $this->assertFalse(Storage::disk('private')->exists($ghostPath));
        $this->assertFalse(Storage::disk('public')->exists($ghostPath));

        $newFile = UploadedFile::fake()->create('recovery_answer.pdf', 120, 'application/pdf');

        $response = $this->actingAs($this->siswa1)->post(
            route('siswa.tugas.submit', $tugas),
            ['file_jawaban' => $newFile]
        );

        $response->assertRedirect(route('siswa.tugas.show', $tugas));
        $response->assertSessionHas('success', 'Jawaban tugas Anda berhasil dikumpulkan.');

        $pengumpulan->refresh();
        $this->assertNotEquals($ghostPath, $pengumpulan->file_jawaban);
        $this->assertTrue(Storage::disk('private')->exists($pengumpulan->file_jawaban));
    }

    /**
     * Skenario 6: Kegagalan transaksi saat mengganti jawaban mempertahankan file dan path lama.
     */
    public function test_database_failure_during_replacement_preserves_old_file_and_path(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 6',
            'deskripsi'         => 'Instruksi tugas 6',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $oldFile = UploadedFile::fake()->create('stable_jawaban.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas/jawaban', 'private');

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa1->id,
            'file_jawaban' => $oldPath,
            'submitted_at' => now()->subDay(),
        ]);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $uploadedNewPath = null;
        $simulateFailure = true;

        PengumpulanTugas::updating(function ($model) use (&$uploadedNewPath, &$simulateFailure) {
            if ($simulateFailure && $model->isDirty('file_jawaban')) {
                $uploadedNewPath = $model->file_jawaban;
                throw new \RuntimeException('Simulasi error DB saat update pengumpulan 6');
            }
        });

        $newFile = UploadedFile::fake()->create('doomed_jawaban.pdf', 250, 'application/pdf');

        try {
            $this->withoutExceptionHandling()->actingAs($this->siswa1)->post(
                route('siswa.tugas.submit', $tugas),
                ['file_jawaban' => $newFile]
            );
            $this->fail('Harus melempar exception saat transaksi DB gagal.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Simulasi error DB saat update pengumpulan 6', $e->getMessage());
        } finally {
            $simulateFailure = false;
        }

        // File baru dihapus via compensating rollback
        $this->assertNotNull($uploadedNewPath);
        $this->assertFalse(Storage::disk('private')->exists($uploadedNewPath));

        // File lama tetap ada di disk
        $this->assertTrue(Storage::disk('private')->exists($oldPath));

        // Record database tetap menunjuk ke file lama
        $pengumpulan->refresh();
        $this->assertSame($oldPath, $pengumpulan->file_jawaban);
    }

    /**
     * Skenario 7: Kegagalan transaksi saat submit pertama membersihkan file baru
     * dan tidak meninggalkan record pengumpulan yang tidak valid.
     */
    public function test_database_failure_on_first_submission_cleans_up_new_file_and_leaves_no_invalid_record(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 7',
            'deskripsi'         => 'Instruksi tugas 7',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $uploadedNewPath = null;
        $simulateFailure = true;

        PengumpulanTugas::creating(function ($model) use (&$uploadedNewPath, &$simulateFailure) {
            if ($simulateFailure) {
                $uploadedNewPath = $model->file_jawaban;
                throw new \RuntimeException('Simulasi error DB saat creating pengumpulan 7');
            }
        });

        $newFile = UploadedFile::fake()->create('first_doomed_jawaban.pdf', 200, 'application/pdf');

        try {
            $this->withoutExceptionHandling()->actingAs($this->siswa1)->post(
                route('siswa.tugas.submit', $tugas),
                ['file_jawaban' => $newFile]
            );
            $this->fail('Harus melempar exception saat transaksi DB gagal.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Simulasi error DB saat creating pengumpulan 7', $e->getMessage());
        } finally {
            $simulateFailure = false;
        }

        // Berkas baru dihapus via kompensasi rollback
        $this->assertNotNull($uploadedNewPath);
        $this->assertFalse(Storage::disk('private')->exists($uploadedNewPath));

        // Tidak ada record pengumpulan yang tertinggal
        $this->assertDatabaseMissing('pengumpulan_tugas', [
            'tugas_id' => $tugas->id,
            'siswa_id' => $this->siswa1->id,
        ]);
    }

    /**
     * Skenario 8: Siswa tidak dapat mengganti jawaban siswa lain;
     * submit oleh siswa lain membuat record terpisah dan tidak menyentuh jawaban siswa pertama.
     */
    public function test_student_cannot_replace_another_student_submission(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 8',
            'deskripsi'         => 'Instruksi tugas 8',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $fileSiswa1 = UploadedFile::fake()->create('jawaban_siswa1.pdf', 100, 'application/pdf');
        $pathSiswa1 = $fileSiswa1->store('tugas/jawaban', 'private');

        $pengumpulan1 = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa1->id,
            'file_jawaban' => $pathSiswa1,
            'submitted_at' => now(),
        ]);
        $this->createdPengumpulanIds[] = $pengumpulan1->id;

        // Siswa 2 mengumpulkan tugas yang sama
        $fileSiswa2 = UploadedFile::fake()->create('jawaban_siswa2.pdf', 150, 'application/pdf');

        $response = $this->actingAs($this->siswa2)->post(
            route('siswa.tugas.submit', $tugas),
            ['file_jawaban' => $fileSiswa2]
        );
        $response->assertRedirect(route('siswa.tugas.show', $tugas));

        $pengumpulan2 = PengumpulanTugas::where('tugas_id', $tugas->id)
            ->where('siswa_id', $this->siswa2->id)
            ->first();

        $this->assertNotNull($pengumpulan2);
        $this->createdPengumpulanIds[] = $pengumpulan2->id;

        // Jawaban siswa 1 tetap utuh dan tidak tersentuh
        $pengumpulan1->refresh();
        $this->assertSame($pathSiswa1, $pengumpulan1->file_jawaban);
        $this->assertTrue(Storage::disk('private')->exists($pathSiswa1));

        // Jawaban siswa 2 tersimpan di jalurnya sendiri
        $this->assertNotEquals($pathSiswa1, $pengumpulan2->file_jawaban);
        $this->assertTrue(Storage::disk('private')->exists($pengumpulan2->file_jawaban));
    }

    /**
     * Skenario 9: Siswa tidak dapat mengganti jawaban setelah dinilai oleh guru.
     */
    public function test_student_cannot_replace_submission_after_graded(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 9',
            'deskripsi'         => 'Instruksi tugas 9',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $fileJawaban = UploadedFile::fake()->create('jawaban_dinilai.pdf', 100, 'application/pdf');
        $filePath = $fileJawaban->store('tugas/jawaban', 'private');

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa1->id,
            'file_jawaban' => $filePath,
            'nilai'        => 90,
            'catatan_guru' => 'Sangat baik',
            'submitted_at' => now()->subDay(),
        ]);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $this->assertTrue($pengumpulan->sudahDinilai());

        $newFile = UploadedFile::fake()->create('percobaan_ganti.pdf', 120, 'application/pdf');

        $response = $this->actingAs($this->siswa1)->post(
            route('siswa.tugas.submit', $tugas),
            ['file_jawaban' => $newFile]
        );

        $response->assertSessionHas('error', 'Tugas Anda sudah dinilai oleh guru dan tidak dapat diubah.');

        // Record tetap utuh
        $pengumpulan->refresh();
        $this->assertSame($filePath, $pengumpulan->file_jawaban);
        $this->assertSame(90, (int) $pengumpulan->nilai);
        $this->assertTrue(Storage::disk('private')->exists($filePath));
    }

    /**
     * Skenario 10: Batas waktu pengumpulan tetap dihormati; submit ditolak jika terlambat.
     */
    public function test_submission_deadline_is_respected(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas Kadaluarsa 10',
            'deskripsi'         => 'Instruksi tugas kadaluarsa',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->subHour(),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $this->assertTrue($tugas->isTerlambat());

        $fileJawaban = UploadedFile::fake()->create('terlambat.pdf', 100, 'application/pdf');

        $response = $this->actingAs($this->siswa1)->post(
            route('siswa.tugas.submit', $tugas),
            ['file_jawaban' => $fileJawaban]
        );

        $response->assertSessionHas('error', 'Batas waktu pengumpulan tugas telah berakhir.');

        $this->assertDatabaseMissing('pengumpulan_tugas', [
            'tugas_id' => $tugas->id,
            'siswa_id' => $this->siswa1->id,
        ]);
    }

    /**
     * Skenario 11: Kegagalan penghapusan file lama akibat exception tidak membatalkan submit
     * dan database tetap berhasil diperbarui dengan file baru.
     */
    public function test_old_file_deletion_failure_due_to_exception_does_not_abort_submit(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 11',
            'deskripsi'         => 'Instruksi tugas 11',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $oldFile = UploadedFile::fake()->create('old_jawaban_11.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas/jawaban', 'private');

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa1->id,
            'file_jawaban' => $oldPath,
            'submitted_at' => now()->subDay(),
        ]);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        $mockDisk->shouldReceive('delete')
            ->with($oldPath)
            ->andThrow(new \RuntimeException('Simulasi disk I/O error saat cleanup jawaban lama'));
        Storage::set('private', $mockDisk);

        $newFile = UploadedFile::fake()->create('new_jawaban_11.pdf', 180, 'application/pdf');

        $response = $this->actingAs($this->siswa1)->post(
            route('siswa.tugas.submit', $tugas),
            ['file_jawaban' => $newFile]
        );

        $response->assertRedirect(route('siswa.tugas.show', $tugas));
        $response->assertSessionHas('success', 'Jawaban tugas Anda berhasil dikumpulkan.');

        $pengumpulan->refresh();
        $this->assertNotEquals($oldPath, $pengumpulan->file_jawaban);
        $this->assertTrue(Storage::disk('private')->exists($pengumpulan->file_jawaban));
    }

    /**
     * Skenario 12: Kegagalan kompensasi karena delete() mengembalikan false dicatat ke log
     * dan file baru yang tertinggal dapat diidentifikasi.
     */
    public function test_compensating_rollback_delete_returns_false_logs_error(): void
    {
        Log::spy();

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 12',
            'deskripsi'         => 'Instruksi tugas 12',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $oldFile = UploadedFile::fake()->create('stable_12.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas/jawaban', 'private');

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa1->id,
            'file_jawaban' => $oldPath,
            'submitted_at' => now()->subDay(),
        ]);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        $mockDisk->shouldReceive('delete')
            ->with(Mockery::on(function ($path) use ($oldPath) {
                return $path !== $oldPath && str_starts_with($path, 'tugas/jawaban/');
            }))
            ->andReturn(false);
        Storage::set('private', $mockDisk);

        $uploadedNewPath = null;
        $simulateFailure = true;

        PengumpulanTugas::updating(function ($model) use (&$uploadedNewPath, &$simulateFailure) {
            if ($simulateFailure && $model->isDirty('file_jawaban')) {
                $uploadedNewPath = $model->file_jawaban;
                throw new \RuntimeException('Simulasi error DB saat update pengumpulan 12');
            }
        });

        $newFile = UploadedFile::fake()->create('doomed_12.pdf', 250, 'application/pdf');

        try {
            $this->withoutExceptionHandling()->actingAs($this->siswa1)->post(
                route('siswa.tugas.submit', $tugas),
                ['file_jawaban' => $newFile]
            );
            $this->fail('Harus melempar exception saat transaksi DB gagal.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Simulasi error DB saat update pengumpulan 12', $e->getMessage());
        } finally {
            $simulateFailure = false;
        }

        $this->assertNotNull($uploadedNewPath);

        // Verifikasi Log::error mencatat kegagalan kompensasi dengan context
        Log::shouldHaveReceived('error')->with(
            'Gagal membersihkan berkas jawaban tugas baru setelah rollback database',
            Mockery::on(function ($context) use ($tugas, $uploadedNewPath) {
                return isset($context['tugas_id']) && $context['tugas_id'] === $tugas->id
                    && isset($context['new_path']) && $context['new_path'] === $uploadedNewPath
                    && ($context['error'] ?? '') === 'Storage delete returned false';
            })
        );
    }

    /**
     * Skenario 13: Kegagalan cleanup file lama karena delete() mengembalikan false dicatat ke log warning,
     * file baru tetap direferensikan database, dan respons update tetap sukses.
     */
    public function test_old_file_cleanup_delete_returns_false_logs_warning(): void
    {
        Log::spy();

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 13',
            'deskripsi'         => 'Instruksi tugas 13',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $oldFile = UploadedFile::fake()->create('old_stubborn_13.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas/jawaban', 'private');

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa1->id,
            'file_jawaban' => $oldPath,
            'submitted_at' => now()->subDay(),
        ]);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        $mockDisk->shouldReceive('delete')
            ->with($oldPath)
            ->andReturn(false);
        Storage::set('private', $mockDisk);

        $newFile = UploadedFile::fake()->create('clean_replacement_13.pdf', 150, 'application/pdf');

        $response = $this->actingAs($this->siswa1)->post(
            route('siswa.tugas.submit', $tugas),
            ['file_jawaban' => $newFile]
        );

        $response->assertRedirect(route('siswa.tugas.show', $tugas));
        $response->assertSessionHas('success', 'Jawaban tugas Anda berhasil dikumpulkan.');

        $pengumpulan->refresh();
        $this->assertNotEquals($oldPath, $pengumpulan->file_jawaban);
        $this->assertTrue(Storage::disk('private')->exists($pengumpulan->file_jawaban));
        $this->assertTrue(Storage::disk('private')->exists($oldPath));

        Log::shouldHaveReceived('warning')->with(
            'Gagal menghapus berkas jawaban tugas lama setelah pembaruan database berhasil',
            Mockery::on(function ($context) use ($tugas, $oldPath) {
                return isset($context['tugas_id']) && $context['tugas_id'] === $tugas->id
                    && isset($context['old_path']) && $context['old_path'] === $oldPath
                    && ($context['error'] ?? '') === 'Storage delete returned false';
            })
        );
    }

    /**
     * Skenario 14: Kegagalan kompensasi karena exception dicatat tanpa menutupi exception utama.
     */
    public function test_compensating_rollback_delete_throws_exception_logs_error_without_swallowing_main_exception(): void
    {
        Log::spy();

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 14',
            'deskripsi'         => 'Instruksi tugas 14',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $oldFile = UploadedFile::fake()->create('stable_14.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas/jawaban', 'private');

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa1->id,
            'file_jawaban' => $oldPath,
            'submitted_at' => now()->subDay(),
        ]);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        $mockDisk->shouldReceive('delete')
            ->with(Mockery::on(function ($path) use ($oldPath) {
                return $path !== $oldPath && str_starts_with($path, 'tugas/jawaban/');
            }))
            ->andThrow(new \RuntimeException('Storage fatal disk error on compensating rollback 14'));
        Storage::set('private', $mockDisk);

        $uploadedNewPath = null;
        $simulateFailure = true;

        PengumpulanTugas::updating(function ($model) use (&$uploadedNewPath, &$simulateFailure) {
            if ($simulateFailure && $model->isDirty('file_jawaban')) {
                $uploadedNewPath = $model->file_jawaban;
                throw new \RuntimeException('DB transaction main error 14');
            }
        });

        $newFile = UploadedFile::fake()->create('doomed_14.pdf', 250, 'application/pdf');

        try {
            $this->withoutExceptionHandling()->actingAs($this->siswa1)->post(
                route('siswa.tugas.submit', $tugas),
                ['file_jawaban' => $newFile]
            );
            $this->fail('Harus melempar exception utama transaksi DB.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('DB transaction main error 14', $e->getMessage());
        } finally {
            $simulateFailure = false;
        }

        $this->assertNotNull($uploadedNewPath);

        Log::shouldHaveReceived('error')->with(
            'Gagal membersihkan berkas jawaban tugas baru setelah rollback database',
            Mockery::on(function ($context) use ($tugas, $uploadedNewPath) {
                return isset($context['tugas_id']) && $context['tugas_id'] === $tugas->id
                    && isset($context['new_path']) && $context['new_path'] === $uploadedNewPath
                    && str_contains($context['error'] ?? '', 'Storage fatal disk error on compensating rollback 14');
            })
        );

        Log::shouldHaveReceived('error')->with(
            'Pengumpulan tugas siswa gagal dalam transaksi database',
            Mockery::on(function ($context) use ($tugas, $uploadedNewPath) {
                return isset($context['tugas_id']) && $context['tugas_id'] === $tugas->id
                    && isset($context['new_path']) && $context['new_path'] === $uploadedNewPath
                    && str_contains($context['error'] ?? '', 'DB transaction main error 14');
            })
        );
    }

    /**
     * Skenario 15: File jawaban tidak terhapus ketika tugas di-soft-delete.
     */
    public function test_submission_file_not_deleted_when_tugas_is_soft_deleted(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran->id,
            'judul'             => 'Tugas File 15',
            'deskripsi'         => 'Instruksi tugas 15',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $fileJawaban = UploadedFile::fake()->create('jawaban_siswa_15.pdf', 200, 'application/pdf');

        $response = $this->actingAs($this->siswa1)->post(
            route('siswa.tugas.submit', $tugas),
            ['file_jawaban' => $fileJawaban]
        );
        $response->assertRedirect(route('siswa.tugas.show', $tugas));

        $pengumpulan = PengumpulanTugas::where('tugas_id', $tugas->id)
            ->where('siswa_id', $this->siswa1->id)
            ->first();

        $this->assertNotNull($pengumpulan);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $savedPath = $pengumpulan->file_jawaban;
        $this->assertTrue(Storage::disk('private')->exists($savedPath));

        // Soft-delete tugas
        $tugas->delete();
        $this->assertTrue($tugas->trashed());

        // Pengumpulan tugas tetap ada
        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id'       => $pengumpulan->id,
            'tugas_id' => $tugas->id,
            'siswa_id' => $this->siswa1->id,
        ]);

        // File jawaban di storage private TETAP ADA (tidak terhapus)
        $this->assertTrue(Storage::disk('private')->exists($savedPath));
    }
}
