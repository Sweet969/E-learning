<?php

namespace Tests\Feature;

use App\Models\Pengajaran;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SafeFileReplacementTugasTest extends TestCase
{
    use DatabaseTransactions;

    private User $guru1;
    private User $guru2;
    private Pengajaran $pengajaran1;
    private Pengajaran $pengajaran2;
    private array $createdTugasIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');

        $this->guru1 = User::where('nip_nis', '197501012000031001')->first();
        $this->guru2 = User::where('nip_nis', '198205122005012003')->first();

        $this->pengajaran1 = Pengajaran::where('guru_id', $this->guru1->id)->first();
        $this->pengajaran2 = Pengajaran::where('guru_id', $this->guru2->id)->first();

        $this->createdTugasIds = [];
    }

    protected function tearDown(): void
    {
        if (!empty($this->createdTugasIds)) {
            Tugas::whereIn('id', $this->createdTugasIds)->forceDelete();
        }

        Mockery::close();
        parent::tearDown();
    }

    /**
     * Skenario 1: Penggantian file soal berhasil; file baru tersimpan di private disk
     * dan file soal lama dibersihkan dari disk setelah transaksi database commit.
     */
    public function test_replacement_success_stores_new_file_and_deletes_old_file_after_commit(): void
    {
        $oldFile = UploadedFile::fake()->create('soal_lama.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas', 'private');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Awal',
            'deskripsi'         => 'Instruksi tugas awal',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
            'file_soal'         => $oldPath,
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $this->assertTrue(Storage::disk('private')->exists($oldPath));

        $newFile = UploadedFile::fake()->create('soal_baru.pdf', 200, 'application/pdf');

        $response = $this->actingAs($this->guru1)->put(
            route('guru.tugas.update', $tugas),
            [
                'pengajaran_id'     => $this->pengajaran1->id,
                'judul'             => 'Tugas Berhasil Diperbarui',
                'deskripsi'         => 'Instruksi tugas diperbarui',
                'tipe_pengumpulan'  => 'file',
                'batas_pengumpulan' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'file_soal'         => $newFile,
            ]
        );

        $response->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Data tugas berhasil diperbarui.');

        $tugas->refresh();
        $this->assertSame('Tugas Berhasil Diperbarui', $tugas->judul);
        $this->assertSame('Instruksi tugas diperbarui', $tugas->deskripsi);
        $this->assertNotEquals($oldPath, $tugas->file_soal);

        // Berkas soal baru ada di private disk
        $this->assertTrue(Storage::disk('private')->exists($tugas->file_soal));

        // Berkas soal lama telah terhapus dari private disk
        $this->assertFalse(Storage::disk('private')->exists($oldPath));
    }

    /**
     * Skenario 2: Update metadata tanpa file baru mempertahankan path file_soal lama
     * di database dan file fisik lama di storage tetap utuh.
     */
    public function test_metadata_update_without_new_file_preserves_old_file_and_path(): void
    {
        $oldFile = UploadedFile::fake()->create('existing_soal.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas', 'private');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Sebelum Update',
            'deskripsi'         => 'Deskripsi sebelum update',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(4),
            'file_soal'         => $oldPath,
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $response = $this->actingAs($this->guru1)->put(
            route('guru.tugas.update', $tugas),
            [
                'pengajaran_id'     => $this->pengajaran1->id,
                'judul'             => 'Tugas Sesudah Update Metadata',
                'deskripsi'         => 'Deskripsi sesudah update metadata',
                'tipe_pengumpulan'  => 'teks',
                'batas_pengumpulan' => now()->addDays(6)->format('Y-m-d H:i:s'),
            ]
        );

        $response->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Data tugas berhasil diperbarui.');

        $tugas->refresh();
        $this->assertSame('Tugas Sesudah Update Metadata', $tugas->judul);
        $this->assertSame('Deskripsi sesudah update metadata', $tugas->deskripsi);
        $this->assertSame('teks', $tugas->tipe_pengumpulan);
        $this->assertSame($oldPath, $tugas->file_soal);

        // Berkas lama di private disk tetap ada
        $this->assertTrue(Storage::disk('private')->exists($oldPath));
    }

    /**
     * Skenario 3: Penggantian file legacy pada disk public berhasil membersihkan
     * file lama dari public disk dan menyimpan file baru di private disk.
     */
    public function test_legacy_public_file_replacement_cleans_up_from_public_disk(): void
    {
        $legacyPath = 'tugas/legacy_public_soal.pdf';
        Storage::disk('public')->put($legacyPath, 'legacy public soal content');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Public Legacy',
            'deskripsi'         => 'Deskripsi tugas legacy',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
            'file_soal'         => $legacyPath,
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $this->assertTrue(Storage::disk('public')->exists($legacyPath));

        $newFile = UploadedFile::fake()->create('migrated_soal.pdf', 150, 'application/pdf');

        $response = $this->actingAs($this->guru1)->put(
            route('guru.tugas.update', $tugas),
            [
                'pengajaran_id'     => $this->pengajaran1->id,
                'judul'             => 'Tugas Migrated to Private',
                'deskripsi'         => 'Deskripsi tugas baru',
                'tipe_pengumpulan'  => 'file',
                'batas_pengumpulan' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'file_soal'         => $newFile,
            ]
        );

        $response->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran1->id]));

        $tugas->refresh();
        $this->assertNotEquals($legacyPath, $tugas->file_soal);

        // Berkas baru ada di private disk
        $this->assertTrue(Storage::disk('private')->exists($tugas->file_soal));

        // Berkas lama di public disk telah terhapus
        $this->assertFalse(Storage::disk('public')->exists($legacyPath));
    }

    /**
     * Skenario 4: File lama secara fisik tidak ditemukan di storage; update dengan file baru
     * tetap berhasil tanpa error.
     */
    public function test_replacement_succeeds_even_if_old_file_is_physically_missing(): void
    {
        $missingPath = 'tugas/ghost_soal_file.pdf';

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Ghost Soal',
            'deskripsi'         => 'Deskripsi tugas ghost',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
            'file_soal'         => $missingPath,
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $this->assertFalse(Storage::disk('private')->exists($missingPath));
        $this->assertFalse(Storage::disk('public')->exists($missingPath));

        $newFile = UploadedFile::fake()->create('recovery_soal.pdf', 120, 'application/pdf');

        $response = $this->actingAs($this->guru1)->put(
            route('guru.tugas.update', $tugas),
            [
                'pengajaran_id'     => $this->pengajaran1->id,
                'judul'             => 'Tugas Recovered Successfully',
                'deskripsi'         => 'Deskripsi tugas recovery',
                'tipe_pengumpulan'  => 'file',
                'batas_pengumpulan' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'file_soal'         => $newFile,
            ]
        );

        $response->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Data tugas berhasil diperbarui.');

        $tugas->refresh();
        $this->assertSame('Tugas Recovered Successfully', $tugas->judul);
        $this->assertNotEquals($missingPath, $tugas->file_soal);
        $this->assertTrue(Storage::disk('private')->exists($tugas->file_soal));
    }

    /**
     * Skenario 5: Kegagalan transaksi database memicu compensating rollback yang menghapus file baru
     * dari disk private; path lama tetap tersimpan di database dan file lama tetap utuh di disk.
     */
    public function test_database_failure_triggers_compensating_rollback_deleting_new_file(): void
    {
        $oldFile = UploadedFile::fake()->create('stable_soal.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas', 'private');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Sebelum DB Error',
            'deskripsi'         => 'Deskripsi tugas asli',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
            'file_soal'         => $oldPath,
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $uploadedNewPath = null;
        $simulateFailure = true;

        Tugas::updating(function ($model) use (&$uploadedNewPath, &$simulateFailure) {
            if ($simulateFailure && $model->isDirty('file_soal')) {
                $uploadedNewPath = $model->file_soal;
                throw new \RuntimeException('Simulasi kegagalan query database saat update tugas');
            }
        });

        $newFile = UploadedFile::fake()->create('doomed_soal.pdf', 250, 'application/pdf');

        try {
            $this->withoutExceptionHandling()->actingAs($this->guru1)->put(
                route('guru.tugas.update', $tugas),
                [
                    'pengajaran_id'     => $this->pengajaran1->id,
                    'judul'             => 'Judul Yang Seharusnya Gagal',
                    'deskripsi'         => 'Deskripsi tugas gagal',
                    'tipe_pengumpulan'  => 'file',
                    'batas_pengumpulan' => now()->addDays(4)->format('Y-m-d H:i:s'),
                    'file_soal'         => $newFile,
                ]
            );
            $this->fail('Harus melempar exception saat transaksi DB gagal.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Simulasi kegagalan query database saat update tugas', $e->getMessage());
        } finally {
            $simulateFailure = false;
        }

        // Kompensasi rollback: berkas baru yang sempat terunggah harus dihapus
        $this->assertNotNull($uploadedNewPath);
        $this->assertFalse(
            Storage::disk('private')->exists($uploadedNewPath),
            'Berkas baru yang sempat diunggah harus dihapus via compensating rollback.'
        );

        // Berkas lama di private storage harus tetap utuh
        $this->assertTrue(
            Storage::disk('private')->exists($oldPath),
            'Berkas lama harus tetap tersimpan utuh di storage.'
        );

        // Record database harus tetap menunjuk ke berkas lama
        $tugas->refresh();
        $this->assertSame('Tugas Sebelum DB Error', $tugas->judul);
        $this->assertSame($oldPath, $tugas->file_soal);
    }

    /**
     * Skenario 6: Kegagalan penghapusan file lama karena exception pasca-commit dicatat ke log
     * dan tidak membatalkan pembaruan database maupun respons sukses pengguna.
     */
    public function test_old_file_deletion_failure_does_not_abort_database_or_response(): void
    {
        $oldFile = UploadedFile::fake()->create('stubborn_soal.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas', 'private');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Old Deletion Failure',
            'deskripsi'         => 'Deskripsi lama',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
            'file_soal'         => $oldPath,
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        $mockDisk->shouldReceive('delete')
            ->with($oldPath)
            ->andThrow(new \RuntimeException('Simulasi disk I/O error saat menghapus file soal lama'));
        Storage::set('private', $mockDisk);

        $newFile = UploadedFile::fake()->create('replacement_soal_success.pdf', 150, 'application/pdf');

        $response = $this->actingAs($this->guru1)->put(
            route('guru.tugas.update', $tugas),
            [
                'pengajaran_id'     => $this->pengajaran1->id,
                'judul'             => 'Tugas Baru Tetap Berhasil',
                'deskripsi'         => 'Deskripsi baru',
                'tipe_pengumpulan'  => 'file',
                'batas_pengumpulan' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'file_soal'         => $newFile,
            ]
        );

        // Pengguna tetap diarahkan dengan pesan sukses
        $response->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Data tugas berhasil diperbarui.');

        // Database tetap terupdate
        $tugas->refresh();
        $this->assertSame('Tugas Baru Tetap Berhasil', $tugas->judul);
        $this->assertNotEquals($oldPath, $tugas->file_soal);
        $this->assertTrue(Storage::disk('private')->exists($tugas->file_soal));
    }

    /**
     * Skenario 7: Guru yang tidak berwenang tidak dapat mengganti file tugas milik guru lain
     * (baik dengan pengajaran_id pemilik maupun pengajaran_id miliknya sendiri).
     */
    public function test_unauthorized_teacher_cannot_replace_tugas_file(): void
    {
        $oldFile = UploadedFile::fake()->create('owner_soal.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas', 'private');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Asli Guru 1',
            'deskripsi'         => 'Deskripsi asli',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
            'file_soal'         => $oldPath,
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $maliciousFile = UploadedFile::fake()->create('hacked_soal.pdf', 100, 'application/pdf');

        // Subkasus A: Guru 2 mengirim form dengan pengajaran_id Guru 1 -> 403 (ditolak FormRequest authorize)
        $responseA = $this->actingAs($this->guru2)->put(
            route('guru.tugas.update', $tugas),
            [
                'pengajaran_id'     => $this->pengajaran1->id,
                'judul'             => 'Percobaan Bajak A',
                'deskripsi'         => 'Deskripsi bajak A',
                'tipe_pengumpulan'  => 'file',
                'batas_pengumpulan' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'file_soal'         => $maliciousFile,
            ]
        );
        $responseA->assertStatus(403);

        // Subkasus B: Guru 2 mengirim form dengan pengajaran_id miliknya sendiri (Guru 2) -> 403 (ditolak Controller abort)
        $responseB = $this->actingAs($this->guru2)->put(
            route('guru.tugas.update', $tugas),
            [
                'pengajaran_id'     => $this->pengajaran2->id,
                'judul'             => 'Percobaan Bajak B',
                'deskripsi'         => 'Deskripsi bajak B',
                'tipe_pengumpulan'  => 'file',
                'batas_pengumpulan' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'file_soal'         => $maliciousFile,
            ]
        );
        $responseB->assertStatus(403);

        // Verifikasi tugas tidak berubah sama sekali
        $tugas->refresh();
        $this->assertSame('Tugas Asli Guru 1', $tugas->judul);
        $this->assertSame($oldPath, $tugas->file_soal);
        $this->assertTrue(Storage::disk('private')->exists($oldPath));
    }

    /**
     * Skenario 8: Kompensasi rollback ketika delete() mengembalikan false;
     * error tercatat di log dan file baru yang tertinggal dapat diidentifikasi.
     */
    public function test_compensating_rollback_delete_returns_false_logs_error_and_identifies_leftover_file(): void
    {
        Log::spy();

        $oldFile = UploadedFile::fake()->create('stable_soal_8.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas', 'private');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Asli Sebelum Error 8',
            'deskripsi'         => 'Deskripsi tugas 8',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
            'file_soal'         => $oldPath,
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        // Ketika delete dipanggil untuk file baru pada rollback compensation, kembalikan false
        $mockDisk->shouldReceive('delete')
            ->with(Mockery::on(function ($path) use ($oldPath) {
                return $path !== $oldPath && str_starts_with($path, 'tugas/');
            }))
            ->andReturn(false);
        Storage::set('private', $mockDisk);

        $uploadedNewPath = null;
        $simulateFailure = true;

        Tugas::updating(function ($model) use (&$uploadedNewPath, &$simulateFailure) {
            if ($simulateFailure && $model->isDirty('file_soal')) {
                $uploadedNewPath = $model->file_soal;
                throw new \RuntimeException('Simulasi kegagalan query database saat update tugas 8');
            }
        });

        $newFile = UploadedFile::fake()->create('doomed_soal_8.pdf', 250, 'application/pdf');

        try {
            $this->withoutExceptionHandling()->actingAs($this->guru1)->put(
                route('guru.tugas.update', $tugas),
                [
                    'pengajaran_id'     => $this->pengajaran1->id,
                    'judul'             => 'Judul Gagal 8',
                    'deskripsi'         => 'Deskripsi gagal 8',
                    'tipe_pengumpulan'  => 'file',
                    'batas_pengumpulan' => now()->addDays(4)->format('Y-m-d H:i:s'),
                    'file_soal'         => $newFile,
                ]
            );
            $this->fail('Harus melempar exception saat transaksi DB gagal.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Simulasi kegagalan query database saat update tugas 8', $e->getMessage());
        } finally {
            $simulateFailure = false;
        }

        // Database tetap menunjuk ke file lama
        $tugas->refresh();
        $this->assertSame($oldPath, $tugas->file_soal);
        $this->assertSame('Tugas Asli Sebelum Error 8', $tugas->judul);

        // File lama tetap ada di disk
        $this->assertTrue(Storage::disk('private')->exists($oldPath));

        // File baru yang tertinggal dapat diidentifikasi
        $this->assertNotNull($uploadedNewPath);

        // Verifikasi Log::error mencatat kegagalan kompensasi dengan tugas_id dan new_path
        Log::shouldHaveReceived('error')->with(
            'Gagal membersihkan berkas soal baru setelah rollback database',
            Mockery::on(function ($context) use ($tugas, $uploadedNewPath) {
                return isset($context['tugas_id']) && $context['tugas_id'] === $tugas->id
                    && isset($context['new_path']) && $context['new_path'] === $uploadedNewPath
                    && ($context['error'] ?? '') === 'Storage delete returned false';
            })
        );

        // Verifikasi log transaksi gagal juga menyertakan new_path untuk audit tracing
        Log::shouldHaveReceived('error')->with(
            'Pembaruan tugas gagal dalam transaksi database',
            Mockery::on(function ($context) use ($tugas, $uploadedNewPath) {
                return isset($context['tugas_id']) && $context['tugas_id'] === $tugas->id
                    && isset($context['new_path']) && $context['new_path'] === $uploadedNewPath;
            })
        );
    }

    /**
     * Skenario 9: Pembersihan file lama ketika delete() mengembalikan false;
     * warning tercatat, file baru tetap direferensikan database, dan respons update tetap sukses.
     */
    public function test_old_file_cleanup_delete_returns_false_logs_warning_and_keeps_database_updated(): void
    {
        Log::spy();

        $oldFile = UploadedFile::fake()->create('stubborn_old_soal.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas', 'private');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Soal Lama',
            'deskripsi'         => 'Deskripsi soal lama',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
            'file_soal'         => $oldPath,
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        // Ketika delete dipanggil untuk file lama pasca-commit, kembalikan false tanpa exception
        $mockDisk->shouldReceive('delete')
            ->with($oldPath)
            ->andReturn(false);
        Storage::set('private', $mockDisk);

        $newFile = UploadedFile::fake()->create('clean_replacement_soal.pdf', 150, 'application/pdf');

        $response = $this->actingAs($this->guru1)->put(
            route('guru.tugas.update', $tugas),
            [
                'pengajaran_id'     => $this->pengajaran1->id,
                'judul'             => 'Tugas Terupdate dengan File Baru',
                'deskripsi'         => 'Deskripsi soal terupdate',
                'tipe_pengumpulan'  => 'file',
                'batas_pengumpulan' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'file_soal'         => $newFile,
            ]
        );

        // Pengguna tetap diarahkan dengan pesan sukses
        $response->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Data tugas berhasil diperbarui.');

        // Database menunjuk file baru
        $tugas->refresh();
        $this->assertSame('Tugas Terupdate dengan File Baru', $tugas->judul);
        $this->assertNotEquals($oldPath, $tugas->file_soal);

        // File baru tetap ada
        $this->assertTrue(Storage::disk('private')->exists($tugas->file_soal));

        // File lama masih ada di disk fisik (karena delete mengembalikan false)
        $this->assertTrue(Storage::disk('private')->exists($oldPath));

        // Verifikasi Log::warning tercatat
        Log::shouldHaveReceived('warning')->with(
            'Gagal menghapus berkas soal lama setelah pembaruan database berhasil',
            Mockery::on(function ($context) use ($tugas, $oldPath) {
                return isset($context['tugas_id']) && $context['tugas_id'] === $tugas->id
                    && isset($context['old_path']) && $context['old_path'] === $oldPath
                    && ($context['error'] ?? '') === 'Storage delete returned false';
            })
        );
    }

    /**
     * Skenario 10: Kompensasi rollback ketika penghapusan melempar exception;
     * exception tercatat dan exception utama transaksi tetap dilempar ulang dengan benar.
     */
    public function test_compensating_rollback_delete_throws_exception_logs_error_and_rethrows_main_exception(): void
    {
        Log::spy();

        $oldFile = UploadedFile::fake()->create('stable_soal_10.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('tugas', 'private');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Asli Sebelum Error 10',
            'deskripsi'         => 'Deskripsi tugas 10',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
            'file_soal'         => $oldPath,
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        // Ketika delete dipanggil untuk file baru pada rollback compensation, lempar exception
        $mockDisk->shouldReceive('delete')
            ->with(Mockery::on(function ($path) use ($oldPath) {
                return $path !== $oldPath && str_starts_with($path, 'tugas/');
            }))
            ->andThrow(new \RuntimeException('Storage hardware I/O error during rollback compensation'));
        Storage::set('private', $mockDisk);

        $uploadedNewPath = null;
        $simulateFailure = true;

        Tugas::updating(function ($model) use (&$uploadedNewPath, &$simulateFailure) {
            if ($simulateFailure && $model->isDirty('file_soal')) {
                $uploadedNewPath = $model->file_soal;
                throw new \RuntimeException('DB transaction failure 10');
            }
        });

        $newFile = UploadedFile::fake()->create('doomed_soal_10.pdf', 250, 'application/pdf');

        try {
            $this->withoutExceptionHandling()->actingAs($this->guru1)->put(
                route('guru.tugas.update', $tugas),
                [
                    'pengajaran_id'     => $this->pengajaran1->id,
                    'judul'             => 'Judul Gagal 10',
                    'deskripsi'         => 'Deskripsi gagal 10',
                    'tipe_pengumpulan'  => 'file',
                    'batas_pengumpulan' => now()->addDays(4)->format('Y-m-d H:i:s'),
                    'file_soal'         => $newFile,
                ]
            );
            $this->fail('Harus melempar exception utama transaksi DB.');
        } catch (\Throwable $e) {
            // Pastikan exception utama transaksi tidak tertutup oleh exception kompensasi
            $this->assertStringContainsString('DB transaction failure 10', $e->getMessage());
        } finally {
            $simulateFailure = false;
        }

        // Database tetap menunjuk ke file lama
        $tugas->refresh();
        $this->assertSame($oldPath, $tugas->file_soal);
        $this->assertSame('Tugas Asli Sebelum Error 10', $tugas->judul);

        // File lama tetap ada di disk
        $this->assertTrue(Storage::disk('private')->exists($oldPath));

        // File baru yang tertinggal dapat diidentifikasi
        $this->assertNotNull($uploadedNewPath);

        // Verifikasi Log::error mencatat exception kompensasi
        Log::shouldHaveReceived('error')->with(
            'Gagal membersihkan berkas soal baru setelah rollback database',
            Mockery::on(function ($context) use ($tugas, $uploadedNewPath) {
                return isset($context['tugas_id']) && $context['tugas_id'] === $tugas->id
                    && isset($context['new_path']) && $context['new_path'] === $uploadedNewPath
                    && str_contains($context['error'] ?? '', 'Storage hardware I/O error during rollback compensation');
            })
        );

        // Verifikasi log transaksi gagal juga menyertakan new_path untuk audit tracing
        Log::shouldHaveReceived('error')->with(
            'Pembaruan tugas gagal dalam transaksi database',
            Mockery::on(function ($context) use ($tugas, $uploadedNewPath) {
                return isset($context['tugas_id']) && $context['tugas_id'] === $tugas->id
                    && isset($context['new_path']) && $context['new_path'] === $uploadedNewPath
                    && str_contains($context['error'] ?? '', 'DB transaction failure 10');
            })
        );
    }
}
