<?php

namespace Tests\Feature;

use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SafeDeletionMateriTest extends TestCase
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
            Materi::whereIn('id', $this->createdMateriIds)->delete();
        }

        Mockery::close();
        parent::tearDown();
    }

    /**
     * Skenario A: Penghapusan materi dengan berkas pada disk private
     * - Record database terhapus.
     * - Berkas fisik pada disk private dibersihkan setelah transaksi berhasil.
     */
    public function test_deletion_of_materi_with_private_file_removes_record_and_cleans_file(): void
    {
        $filePath = 'materi/materi_private_test.pdf';
        Storage::disk('private')->put($filePath, 'konten berkas materi privat');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Privat Untuk Dihapus',
            'deskripsi'     => 'Deskripsi materi',
            'file_path'     => $filePath,
            'urutan'        => 1,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $response = $this->actingAs($this->guru1)->delete(route('guru.materi.destroy', $materi));

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Materi pembelajaran berhasil dihapus.');

        // Record database terhapus
        $this->assertDatabaseMissing('materi', ['id' => $materi->id]);

        // Berkas fisik di private disk dibersihkan
        Storage::disk('private')->assertMissing($filePath);
    }

    /**
     * Skenario B: Penghapusan materi legacy dengan berkas pada disk public
     * - Record database terhapus.
     * - Berkas legacy pada disk public dibersihkan setelah transaksi berhasil.
     */
    public function test_deletion_of_legacy_public_materi_removes_record_and_cleans_file(): void
    {
        $legacyPath = 'materi/legacy_public_test.pdf';
        Storage::disk('public')->put($legacyPath, 'konten berkas legacy public');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Legacy Public Untuk Dihapus',
            'deskripsi'     => 'Deskripsi materi legacy',
            'file_path'     => $legacyPath,
            'urutan'        => 2,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $response = $this->actingAs($this->guru1)->delete(route('guru.materi.destroy', $materi));

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Materi pembelajaran berhasil dihapus.');

        // Record database terhapus
        $this->assertDatabaseMissing('materi', ['id' => $materi->id]);

        // Berkas legacy di public disk dibersihkan
        Storage::disk('public')->assertMissing($legacyPath);
    }

    /**
     * Skenario C: Kegagalan transaksi database saat penghapusan
     * - Transaksi rollback.
     * - Record materi tetap ada di database.
     * - Berkas fisik tetap utuh di storage (tidak terhapus prematur).
     * - Kegagalan dicatat dalam Log::error.
     */
    public function test_database_failure_rolls_back_and_preserves_record_and_physical_file(): void
    {
        Log::spy();

        $filePath = 'materi/materi_terlindungi_db_error.pdf';
        Storage::disk('private')->put($filePath, 'konten materi aman dari db error');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Gagal Hapus DB Error',
            'deskripsi'     => 'Deskripsi materi',
            'file_path'     => $filePath,
            'urutan'        => 3,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $simulateFailure = true;
        Materi::deleting(function ($model) use (&$simulateFailure) {
            if ($simulateFailure) {
                throw new \RuntimeException('Simulasi kegagalan query database saat delete materi');
            }
        });

        try {
            $this->withoutExceptionHandling()->actingAs($this->guru1)->delete(route('guru.materi.destroy', $materi));
            $this->fail('Harus melempar exception saat transaksi DB gagal.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Simulasi kegagalan query database saat delete materi', $e->getMessage());
        } finally {
            $simulateFailure = false;
        }

        // Record database TETAP ADA (rollback)
        $this->assertDatabaseHas('materi', ['id' => $materi->id]);

        // Berkas fisik TETAP ADA di storage (tidak terhapus secara prematur)
        Storage::disk('private')->assertExists($filePath);

        // Verifikasi Log::error mencatat kegagalan transaksi
        Log::shouldHaveReceived('error')->with(
            'Penghapusan materi gagal dalam transaksi database',
            Mockery::on(function ($context) use ($materi, $filePath) {
                return isset($context['materi_id']) && $context['materi_id'] === $materi->id
                    && isset($context['file_path']) && $context['file_path'] === $filePath;
            })
        );
    }

    /**
     * Skenario D: Cleanup mengembalikan false saat penghapusan berkas fisik
     * - Record database sudah terhapus.
     * - Request tetap mengikuti respons sukses ke pengguna.
     * - Kegagalan cleanup dicatat sebagai Log::warning.
     */
    public function test_cleanup_returning_false_keeps_database_deleted_and_logs_warning(): void
    {
        Log::spy();

        $filePath = 'materi/stubborn_materi_file.pdf';
        Storage::disk('private')->put($filePath, 'konten file stubborn');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Stubborn Cleanup',
            'deskripsi'     => 'Deskripsi',
            'file_path'     => $filePath,
            'urutan'        => 4,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        $mockDisk->shouldReceive('delete')
            ->with($filePath)
            ->andReturn(false);
        Storage::set('private', $mockDisk);

        $response = $this->actingAs($this->guru1)->delete(route('guru.materi.destroy', $materi));

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Materi pembelajaran berhasil dihapus.');

        // Record database tetap terhapus
        $this->assertDatabaseMissing('materi', ['id' => $materi->id]);

        // File masih ada di disk fisik karena delete mengembalikan false
        $this->assertTrue(Storage::disk('private')->exists($filePath));

        // Verifikasi Log::warning tercatat dengan info lengkap
        Log::shouldHaveReceived('warning')->with(
            'Gagal menghapus berkas materi setelah penghapusan database berhasil',
            Mockery::on(function ($context) use ($materi, $filePath) {
                return isset($context['materi_id']) && $context['materi_id'] === $materi->id
                    && isset($context['file_path']) && $context['file_path'] === $filePath
                    && ($context['error'] ?? '') === 'Storage delete returned false';
            })
        );
    }

    /**
     * Skenario E: Cleanup melempar exception saat penghapusan berkas fisik
     * - Record database sudah terhapus.
     * - Exception cleanup ditangani dan tidak membatalkan respons sukses pengguna.
     * - Warning tercatat di log.
     */
    public function test_cleanup_throwing_exception_keeps_database_deleted_and_logs_warning(): void
    {
        Log::spy();

        $filePath = 'materi/exception_materi_file.pdf';
        Storage::disk('private')->put($filePath, 'konten file exception');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Exception Cleanup',
            'deskripsi'     => 'Deskripsi',
            'file_path'     => $filePath,
            'urutan'        => 5,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $realDisk = Storage::disk('private');
        $mockDisk = Mockery::mock($realDisk)->makePartial();
        $mockDisk->shouldReceive('delete')
            ->with($filePath)
            ->andThrow(new \RuntimeException('Simulasi disk IO exception saat delete'));
        Storage::set('private', $mockDisk);

        $response = $this->actingAs($this->guru1)->delete(route('guru.materi.destroy', $materi));

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Materi pembelajaran berhasil dihapus.');

        // Record database tetap terhapus
        $this->assertDatabaseMissing('materi', ['id' => $materi->id]);

        // Verifikasi Log::warning tercatat dengan pesan exception
        Log::shouldHaveReceived('warning')->with(
            'Gagal menghapus berkas materi setelah penghapusan database berhasil',
            Mockery::on(function ($context) use ($materi, $filePath) {
                return isset($context['materi_id']) && $context['materi_id'] === $materi->id
                    && isset($context['file_path']) && $context['file_path'] === $filePath
                    && str_contains($context['error'] ?? '', 'Simulasi disk IO exception');
            })
        );
    }

    /**
     * Skenario F: Berkas fisik tidak ditemukan (ghost file)
     * - Record materi tetap berhasil dihapus dari database.
     * - Tidak terjadi exception atau kegagalan yang tidak perlu.
     */
    public function test_deletion_succeeds_even_if_physical_file_is_missing(): void
    {
        $missingPath = 'materi/non_existent_ghost.pdf';

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi Ghost File',
            'deskripsi'     => 'Deskripsi ghost file',
            'file_path'     => $missingPath,
            'urutan'        => 6,
        ]);
        $this->createdMateriIds[] = $materi->id;

        $this->assertFalse(Storage::disk('private')->exists($missingPath));
        $this->assertFalse(Storage::disk('public')->exists($missingPath));

        $response = $this->actingAs($this->guru1)->delete(route('guru.materi.destroy', $materi));

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Materi pembelajaran berhasil dihapus.');

        $this->assertDatabaseMissing('materi', ['id' => $materi->id]);
    }

    /**
     * Skenario G: Otorisasi
     * - Guru yang tidak berwenang tidak boleh menghapus materi.
     * - Record dan berkas tidak berubah jika request ditolak.
     * - Guest diarahkan ke login.
     */
    public function test_authorization_prevents_unauthorized_teacher_and_guest_from_deleting_materi(): void
    {
        $filePath = 'materi/materi_milik_guru1.pdf';
        Storage::disk('private')->put($filePath, 'konten aman guru 1');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id, // Milik guru 1
            'judul'         => 'Materi Khusus Guru 1',
            'deskripsi'     => 'Deskripsi',
            'file_path'     => $filePath,
            'urutan'        => 7,
        ]);
        $this->createdMateriIds[] = $materi->id;

        // 1. Guru 2 mencoba menghapus materi guru 1 -> 403 Forbidden
        $responseGuru2 = $this->actingAs($this->guru2)->delete(route('guru.materi.destroy', $materi));
        $responseGuru2->assertStatus(403);

        $this->assertDatabaseHas('materi', ['id' => $materi->id]);
        Storage::disk('private')->assertExists($filePath);

        // 2. Guest mencoba menghapus -> redirect ke login
        $this->app['auth']->logout();
        $responseGuest = $this->delete(route('guru.materi.destroy', $materi));
        $responseGuest->assertRedirect(route('login'));

        $this->assertDatabaseHas('materi', ['id' => $materi->id]);
        Storage::disk('private')->assertExists($filePath);
    }

    /**
     * Skenario H: Tidak menghapus berkas materi milik record lain
     * - Dua materi dengan berkas berbeda.
     * - Hapus materi 1.
     * - Berkas materi 2 tetap aman di disk.
     */
    public function test_deletion_does_not_delete_files_of_other_materi(): void
    {
        $path1 = 'materi/materi_record_1.pdf';
        $path2 = 'materi/materi_record_2.pdf';

        Storage::disk('private')->put($path1, 'konten materi 1');
        Storage::disk('private')->put($path2, 'konten materi 2');

        $materi1 = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi 1',
            'file_path'     => $path1,
            'urutan'        => 8,
        ]);
        $this->createdMateriIds[] = $materi1->id;

        $materi2 = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul'         => 'Materi 2',
            'file_path'     => $path2,
            'urutan'        => 9,
        ]);
        $this->createdMateriIds[] = $materi2->id;

        // Hapus materi 1
        $response = $this->actingAs($this->guru1)->delete(route('guru.materi.destroy', $materi1));
        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));

        // Materi 1 terhapus di database dan disk
        $this->assertDatabaseMissing('materi', ['id' => $materi1->id]);
        Storage::disk('private')->assertMissing($path1);

        // Materi 2 TETAP ADA di database dan disk
        $this->assertDatabaseHas('materi', ['id' => $materi2->id]);
        Storage::disk('private')->assertExists($path2);
    }
}
