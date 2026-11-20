<?php

namespace Tests\Feature;

use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SafeFileReplacementMateriTest extends TestCase
{
    use DatabaseTransactions;

    private User $guru1;
    private User $guru2;
    private Pengajaran $pengajaran1;
    private Pengajaran $pengajaran2;
    private array $createdMateriIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');

        $this->guru1 = User::where('nip_nis', '197501012000031001')->first();
        $this->guru2 = User::where('nip_nis', '198205122005012003')->first();

        $this->pengajaran1 = Pengajaran::where('guru_id', $this->guru1->id)->first();
        $this->pengajaran2 = Pengajaran::where('guru_id', $this->guru2->id)->first();

        $this->createdMateriIds = [];
    }

    protected function tearDown(): void
    {
        if (!empty($this->createdMateriIds)) {
            Materi::whereIn('id', $this->createdMateriIds)->forceDelete();
        }

        Mockery::close();
        parent::tearDown();
    }

    /**
     * Skenario 1: Penggantian berkas sukses; berkas baru tersimpan di private disk,
     * berkas lama terhapus dari private disk setelah transaksi database commit.
     */
    public function test_replacement_success_stores_new_file_and_deletes_old_file_after_commit(): void
    {
        $oldFile = UploadedFile::fake()->create('old_materi.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('materi', 'private');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Awal',
            'deskripsi'     => 'Deskripsi materi awal',
            'file_path'     => $oldPath,
            'urutan'        => 1,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $this->assertTrue(Storage::disk('private')->exists($oldPath));

        $newFile = UploadedFile::fake()->create('new_materi.pdf', 200, 'application/pdf');

        $response = $this->actingAs($this->guru1)->put(
            route('guru.materi.update', $materi),
            [
                'pengajaran_id' => $this->pengajaran1->id,
                'judul'         => 'Materi Berhasil Diperbarui',
                'deskripsi'     => 'Deskripsi materi baru',
                'file_materi'   => $newFile,
                'urutan'        => 2,
            ]
        );

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Materi pembelajaran berhasil diperbarui.');

        $materi->refresh();
        $this->assertSame('Materi Berhasil Diperbarui', $materi->judul);
        $this->assertSame('Deskripsi materi baru', $materi->deskripsi);
        $this->assertSame(2, (int) $materi->urutan);
        $this->assertNotEquals($oldPath, $materi->file_path);

        // Berkas baru ada di private disk
        $this->assertTrue(Storage::disk('private')->exists($materi->file_path));

        // Berkas lama telah terhapus dari private disk
        $this->assertFalse(Storage::disk('private')->exists($oldPath));
    }

    /**
     * Skenario 2: Pembaruan metadata tanpa mengunggah berkas baru mempertahankan
     * file_path di database dan berkas fisik di disk private tetap utuh.
     */
    public function test_metadata_update_without_new_file_preserves_old_file_and_path(): void
    {
        $oldFile = UploadedFile::fake()->create('existing_materi.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('materi', 'private');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Judul Sebelum Update',
            'deskripsi'     => 'Deskripsi sebelum update',
            'file_path'     => $oldPath,
            'urutan'        => 1,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $response = $this->actingAs($this->guru1)->put(
            route('guru.materi.update', $materi),
            [
                'pengajaran_id' => $this->pengajaran1->id,
                'judul'         => 'Judul Sesudah Update',
                'deskripsi'     => 'Deskripsi sesudah update',
                'urutan'        => 3,
            ]
        );

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Materi pembelajaran berhasil diperbarui.');

        $materi->refresh();
        $this->assertSame('Judul Sesudah Update', $materi->judul);
        $this->assertSame('Deskripsi sesudah update', $materi->deskripsi);
        $this->assertSame(3, (int) $materi->urutan);
        $this->assertSame($oldPath, $materi->file_path);

        // Berkas fisik di private disk tetap ada
        $this->assertTrue(Storage::disk('private')->exists($oldPath));
    }

    /**
     * Skenario 3: Penggantian berkas legacy di public disk berhasil membersihkan
     * berkas lama dari public disk dan menyimpan berkas baru di private disk.
     */
    public function test_legacy_public_file_replacement_cleans_up_from_public_disk(): void
    {
        $legacyPath = 'materi/legacy_public_materi.pdf';
        Storage::disk('public')->put($legacyPath, 'legacy public content');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Public Legacy',
            'deskripsi'     => 'Deskripsi materi legacy',
            'file_path'     => $legacyPath,
            'urutan'        => 1,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $this->assertTrue(Storage::disk('public')->exists($legacyPath));

        $newFile = UploadedFile::fake()->create('migrated_materi.pdf', 150, 'application/pdf');

        $response = $this->actingAs($this->guru1)->put(
            route('guru.materi.update', $materi),
            [
                'pengajaran_id' => $this->pengajaran1->id,
                'judul'         => 'Materi Migrated to Private',
                'file_materi'   => $newFile,
            ]
        );

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));

        $materi->refresh();
        $this->assertNotEquals($legacyPath, $materi->file_path);

        // Berkas baru berada di private disk
        $this->assertTrue(Storage::disk('private')->exists($materi->file_path));

        // Berkas lama di public disk telah dibersihkan
        $this->assertFalse(Storage::disk('public')->exists($legacyPath));
    }

    /**
     * Skenario 4: Penggantian berkas tetap berhasil meskipun berkas lama secara fisik
     * sudah hilang dari storage (tidak ada di private maupun public disk).
     */
    public function test_replacement_succeeds_even_if_old_file_is_physically_missing(): void
    {
        $missingPath = 'materi/non_existent_ghost.pdf';

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Ghost File',
            'file_path'     => $missingPath,
            'urutan'        => 1,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $this->assertFalse(Storage::disk('private')->exists($missingPath));
        $this->assertFalse(Storage::disk('public')->exists($missingPath));

        $newFile = UploadedFile::fake()->create('recovery_materi.pdf', 120, 'application/pdf');

        $response = $this->actingAs($this->guru1)->put(
            route('guru.materi.update', $materi),
            [
                'pengajaran_id' => $this->pengajaran1->id,
                'judul'         => 'Materi Recovered Successfully',
                'file_materi'   => $newFile,
            ]
        );

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Materi pembelajaran berhasil diperbarui.');

        $materi->refresh();
        $this->assertSame('Materi Recovered Successfully', $materi->judul);
        $this->assertNotEquals($missingPath, $materi->file_path);
        $this->assertTrue(Storage::disk('private')->exists($materi->file_path));
    }

    /**
     * Skenario 5: Kegagalan transaksi database memicu compensating rollback yang menghapus
     * berkas baru dari private disk dan mempertahankan berkas lama di private disk serta database.
     */
    public function test_database_failure_triggers_compensating_rollback_deleting_new_file(): void
    {
        $oldFile = UploadedFile::fake()->create('stable_materi.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('materi', 'private');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Sebelum DB Error',
            'file_path'     => $oldPath,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $uploadedNewPath = null;
        $simulateFailure = true;

        Materi::updating(function ($model) use (&$uploadedNewPath, &$simulateFailure) {
            if ($simulateFailure && $model->isDirty('file_path')) {
                $uploadedNewPath = $model->file_path;
                throw new \RuntimeException('Simulasi kegagalan query database saat update materi');
            }
        });

        $newFile = UploadedFile::fake()->create('doomed_upload.pdf', 250, 'application/pdf');

        try {
            $this->withoutExceptionHandling()->actingAs($this->guru1)->put(
                route('guru.materi.update', $materi),
                [
                    'pengajaran_id' => $this->pengajaran1->id,
                    'judul'         => 'Judul Yang Seharusnya Gagal',
                    'file_materi'   => $newFile,
                ]
            );
            $this->fail('Harus melempar exception saat transaksi DB gagal.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Simulasi kegagalan query database', $e->getMessage());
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
        $materi->refresh();
        $this->assertSame('Materi Sebelum DB Error', $materi->judul);
        $this->assertSame($oldPath, $materi->file_path);
    }

    /**
     * Skenario 6: Kegagalan penghapusan berkas lama pasca-commit karena exception (misal error I/O storage)
     * dicatat ke log peringatan dan tidak membatalkan respons sukses pengguna maupun pembaruan database.
     */
    public function test_old_file_deletion_failure_does_not_abort_database_or_response(): void
    {
        $oldFile = UploadedFile::fake()->create('stubborn_file.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('materi', 'private');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Old Deletion Failure',
            'file_path'     => $oldPath,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        $mockDisk->shouldReceive('delete')
            ->with($oldPath)
            ->andThrow(new \RuntimeException('Simulasi disk I/O error saat menghapus file lama'));
        Storage::set('private', $mockDisk);

        $newFile = UploadedFile::fake()->create('replacement_success.pdf', 150, 'application/pdf');

        $response = $this->actingAs($this->guru1)->put(
            route('guru.materi.update', $materi),
            [
                'pengajaran_id' => $this->pengajaran1->id,
                'judul'         => 'Materi Baru Tetap Berhasil',
                'file_materi'   => $newFile,
            ]
        );

        // Pengguna tetap diarahkan dengan pesan sukses
        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Materi pembelajaran berhasil diperbarui.');

        // Database tetap terupdate
        $materi->refresh();
        $this->assertSame('Materi Baru Tetap Berhasil', $materi->judul);
        $this->assertNotEquals($oldPath, $materi->file_path);
        $this->assertTrue(Storage::disk('private')->exists($materi->file_path));
    }

    /**
     * Skenario 7: Guru yang tidak berwenang tidak dapat mengganti berkas materi milik guru lain
     * (baik dengan pengajaran_id pemilik maupun pengajaran_id miliknya sendiri).
     */
    public function test_unauthorized_teacher_cannot_replace_materi_file(): void
    {
        $oldFile = UploadedFile::fake()->create('owner_materi.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('materi', 'private');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Asli Guru 1',
            'file_path'     => $oldPath,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $maliciousFile = UploadedFile::fake()->create('hacked_materi.pdf', 100, 'application/pdf');

        // Subkasus A: Guru 2 mengirim form dengan pengajaran_id Guru 1 -> 403 (ditolak FormRequest authorize)
        $responseA = $this->actingAs($this->guru2)->put(
            route('guru.materi.update', $materi),
            [
                'pengajaran_id' => $this->pengajaran1->id,
                'judul'         => 'Percobaan Bajak A',
                'file_materi'   => $maliciousFile,
            ]
        );
        $responseA->assertStatus(403);

        // Subkasus B: Guru 2 mengirim form dengan pengajaran_id miliknya sendiri (Guru 2) -> 403 (ditolak Controller abort)
        $responseB = $this->actingAs($this->guru2)->put(
            route('guru.materi.update', $materi),
            [
                'pengajaran_id' => $this->pengajaran2->id,
                'judul'         => 'Percobaan Bajak B',
                'file_materi'   => $maliciousFile,
            ]
        );
        $responseB->assertStatus(403);

        // Verifikasi materi tidak berubah sama sekali
        $materi->refresh();
        $this->assertSame('Materi Asli Guru 1', $materi->judul);
        $this->assertSame($oldPath, $materi->file_path);
        $this->assertTrue(Storage::disk('private')->exists($oldPath));
    }

    /**
     * Skenario 8: Kompensasi rollback mengembalikan false saat menghapus file baru;
     * kegagalan dicatat dengan Log::error, konteks new_path dan materi_id tercatat,
     * dan database tetap mengacu pada file lama.
     */
    public function test_compensating_rollback_delete_returns_false_logs_error_and_identifies_leftover_file(): void
    {
        Log::spy();

        $oldFile = UploadedFile::fake()->create('stable_materi.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('materi', 'private');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Asli Sebelum Error',
            'file_path'     => $oldPath,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        // Ketika delete dipanggil untuk file baru pada rollback compensation, kembalikan false
        $mockDisk->shouldReceive('delete')
            ->with(Mockery::on(function ($path) use ($oldPath) {
                return $path !== $oldPath && str_starts_with($path, 'materi/');
            }))
            ->andReturn(false);
        Storage::set('private', $mockDisk);

        $uploadedNewPath = null;
        $simulateFailure = true;

        Materi::updating(function ($model) use (&$uploadedNewPath, &$simulateFailure) {
            if ($simulateFailure && $model->isDirty('file_path')) {
                $uploadedNewPath = $model->file_path;
                throw new \RuntimeException('Simulasi kegagalan query database saat update materi');
            }
        });

        $newFile = UploadedFile::fake()->create('doomed_upload.pdf', 250, 'application/pdf');

        try {
            $this->withoutExceptionHandling()->actingAs($this->guru1)->put(
                route('guru.materi.update', $materi),
                [
                    'pengajaran_id' => $this->pengajaran1->id,
                    'judul'         => 'Judul Gagal',
                    'file_materi'   => $newFile,
                ]
            );
            $this->fail('Harus melempar exception saat transaksi DB gagal.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Simulasi kegagalan query database', $e->getMessage());
        } finally {
            $simulateFailure = false;
        }

        // Database tetap menunjuk ke file lama
        $materi->refresh();
        $this->assertSame($oldPath, $materi->file_path);
        $this->assertSame('Materi Asli Sebelum Error', $materi->judul);

        // File lama tetap ada di disk
        $this->assertTrue(Storage::disk('private')->exists($oldPath));

        // File baru yang tertinggal dapat diidentifikasi
        $this->assertNotNull($uploadedNewPath);

        // Verifikasi Log::error mencatat kegagalan kompensasi dengan materi_id dan new_path
        Log::shouldHaveReceived('error')->with(
            'Gagal membersihkan berkas materi baru setelah rollback database',
            Mockery::on(function ($context) use ($materi, $uploadedNewPath) {
                return isset($context['materi_id']) && $context['materi_id'] === $materi->id
                    && isset($context['new_path']) && $context['new_path'] === $uploadedNewPath
                    && ($context['error'] ?? '') === 'Storage delete returned false';
            })
        );

        // Verifikasi log transaksi gagal juga menyertakan new_path untuk audit tracing
        Log::shouldHaveReceived('error')->with(
            'Pembaruan materi gagal dalam transaksi database',
            Mockery::on(function ($context) use ($materi, $uploadedNewPath) {
                return isset($context['materi_id']) && $context['materi_id'] === $materi->id
                    && isset($context['new_path']) && $context['new_path'] === $uploadedNewPath;
            })
        );
    }

    /**
     * Skenario 9: Pembersihan berkas lama pasca-commit mengembalikan false saat menghapus;
     * berkas lama masih tersisa di disk, berkas baru tetap ada, database menunjuk berkas baru,
     * dan Log::warning tercatat dengan materi_id dan old_path.
     */
    public function test_old_file_cleanup_delete_returns_false_logs_warning_and_keeps_database_updated(): void
    {
        Log::spy();

        $oldFile = UploadedFile::fake()->create('stubborn_old_file.pdf', 100, 'application/pdf');
        $oldPath = $oldFile->store('materi', 'private');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Lama',
            'file_path'     => $oldPath,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        // Ketika delete dipanggil untuk file lama pasca-commit, kembalikan false tanpa exception
        $mockDisk->shouldReceive('delete')
            ->with($oldPath)
            ->andReturn(false);
        Storage::set('private', $mockDisk);

        $newFile = UploadedFile::fake()->create('clean_replacement.pdf', 150, 'application/pdf');

        $response = $this->actingAs($this->guru1)->put(
            route('guru.materi.update', $materi),
            [
                'pengajaran_id' => $this->pengajaran1->id,
                'judul'         => 'Materi Terupdate dengan File Baru',
                'file_materi'   => $newFile,
            ]
        );

        // Pengguna tetap diarahkan dengan pesan sukses
        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Materi pembelajaran berhasil diperbarui.');

        // Database menunjuk file baru
        $materi->refresh();
        $this->assertSame('Materi Terupdate dengan File Baru', $materi->judul);
        $this->assertNotEquals($oldPath, $materi->file_path);

        // File baru tetap ada
        $this->assertTrue(Storage::disk('private')->exists($materi->file_path));

        // File lama masih ada di disk fisik (karena delete mengembalikan false)
        $this->assertTrue(Storage::disk('private')->exists($oldPath));

        // Verifikasi Log::warning tercatat
        Log::shouldHaveReceived('warning')->with(
            'Gagal menghapus berkas materi lama setelah pembaruan database berhasil',
            Mockery::on(function ($context) use ($materi, $oldPath) {
                return isset($context['materi_id']) && $context['materi_id'] === $materi->id
                    && isset($context['old_path']) && $context['old_path'] === $oldPath
                    && ($context['error'] ?? '') === 'Storage delete returned false';
            })
        );
    }
}
