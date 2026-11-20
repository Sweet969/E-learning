<?php

namespace Tests\Feature;

use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SafeDeletionTugasTest extends TestCase
{
    use DatabaseTransactions;

    private User $guru1;
    private User $guru2;
    private User $siswa;
    private Pengajaran $pengajaran1;
    private Pengajaran $pengajaran2;
    private array $createdTugasIds = [];
    private array $createdPengumpulanIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');

        $this->guru1 = User::where('nip_nis', '197501012000031001')->first();
        $this->guru2 = User::where('nip_nis', '198205122005012003')->first();
        $this->siswa = User::where('nip_nis', '20240001')->first();

        $this->pengajaran1 = Pengajaran::where('guru_id', $this->guru1->id)->first();
        $this->pengajaran2 = Pengajaran::where('guru_id', $this->guru2->id)->first();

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
            Tugas::withTrashed()->whereIn('id', $this->createdTugasIds)->forceDelete();
        }

        parent::tearDown();
    }

    /**
     * Kriteria A: Soft delete mempertahankan file soal pada disk private.
     */
    public function test_soft_delete_preserves_question_file_on_private_disk(): void
    {
        $filePath = 'tugas/soal_private_test.pdf';
        Storage::disk('private')->put($filePath, 'konten soal privat');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Soal Privat',
            'deskripsi'         => 'Deskripsi tugas privat',
            'file_soal'         => $filePath,
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $response = $this->actingAs($this->guru1)->delete(route('guru.tugas.destroy', $tugas));

        $response->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Tugas berhasil dihapus.');

        // Pastikan record mengalami soft delete
        $this->assertSoftDeleted('tugas', ['id' => $tugas->id]);
        $this->assertNotNull($tugas->fresh()->deleted_at);

        // Pastikan berkas soal TETAP ADA di disk private
        Storage::disk('private')->assertExists($filePath);
    }

    /**
     * Kriteria B: Soft delete mempertahankan file soal legacy pada disk public.
     */
    public function test_soft_delete_preserves_legacy_question_file_on_public_disk(): void
    {
        $legacyFilePath = 'tugas/soal_legacy_public.pdf';
        Storage::disk('public')->put($legacyFilePath, 'konten soal legacy public');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Soal Legacy Public',
            'deskripsi'         => 'Deskripsi tugas legacy public',
            'file_soal'         => $legacyFilePath,
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $response = $this->actingAs($this->guru1)->delete(route('guru.tugas.destroy', $tugas));

        $response->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $response->assertSessionHas('success', 'Tugas berhasil dihapus.');

        // Pastikan record mengalami soft delete
        $this->assertSoftDeleted('tugas', ['id' => $tugas->id]);

        // Pastikan berkas soal TETAP ADA di disk public
        Storage::disk('public')->assertExists($legacyFilePath);
    }

    /**
     * Kriteria C: Data pengumpulan siswa dan file jawaban tetap tersedia saat tugas di-soft-delete.
     */
    public function test_soft_delete_preserves_student_submission_records_and_answer_files(): void
    {
        $soalPath = 'tugas/soal_dengan_pengumpulan.pdf';
        Storage::disk('private')->put($soalPath, 'konten soal');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Dengan Pengumpulan Siswa',
            'deskripsi'         => 'Deskripsi tugas',
            'file_soal'         => $soalPath,
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(3),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $jawabanPath = 'pengumpulan_tugas/jawaban_siswa_test.pdf';
        Storage::disk('private')->put($jawabanPath, 'konten jawaban siswa');

        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa->id,
            'file_jawaban' => $jawabanPath,
            'nilai'        => 88.50,
            'catatan_guru' => 'Bagus sekali',
            'submitted_at' => now(),
        ]);
        $this->createdPengumpulanIds[] = $pengumpulan->id;

        $response = $this->actingAs($this->guru1)->delete(route('guru.tugas.destroy', $tugas));

        $response->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $this->assertSoftDeleted('tugas', ['id' => $tugas->id]);

        // Verifikasi record pengumpulan tugas di database TETAP UTUH
        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id'           => $pengumpulan->id,
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $this->siswa->id,
            'file_jawaban' => $jawabanPath,
            'nilai'        => 88.50,
        ]);

        // Verifikasi berkas fisik jawaban siswa TETAP ADA di storage
        Storage::disk('private')->assertExists($jawabanPath);

        // Verifikasi berkas fisik soal tugas juga TETAP ADA di storage
        Storage::disk('private')->assertExists($soalPath);
    }

    /**
     * Kriteria D: Otorisasi tetap berlaku; guru yang tidak berwenang ditolak dan berkas tidak berubah.
     */
    public function test_unauthorized_teacher_cannot_delete_task_and_file_remains_intact(): void
    {
        $soalPath = 'tugas/soal_guru1_terlindungi.pdf';
        Storage::disk('private')->put($soalPath, 'konten soal privat guru 1');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id, // Milik guru 1
            'judul'             => 'Tugas Guru 1',
            'deskripsi'         => 'Hanya boleh dihapus guru 1',
            'file_soal'         => $soalPath,
            'tipe_pengumpulan'  => 'teks',
            'batas_pengumpulan' => now()->addDays(5),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        // Guru 2 mencoba menghapus tugas guru 1
        $response = $this->actingAs($this->guru2)->delete(route('guru.tugas.destroy', $tugas));

        $response->assertStatus(403);

        // Record tidak di-soft-delete
        $this->assertDatabaseHas('tugas', [
            'id'         => $tugas->id,
            'deleted_at' => null,
        ]);

        // Berkas soal tetap utuh
        Storage::disk('private')->assertExists($soalPath);
    }

    /**
     * Kriteria E: Tugas yang di-soft-delete dapat dipulihkan (restore) dan file soal tetap ada.
     */
    public function test_soft_deleted_task_can_be_restored_and_question_file_is_accessible(): void
    {
        $soalPath = 'tugas/soal_akan_di_restore.pdf';
        Storage::disk('private')->put($soalPath, 'konten soal untuk test restore');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Untuk Di-Restore',
            'deskripsi'         => 'Test integritas restore',
            'file_soal'         => $soalPath,
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(4),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        // 1. Soft delete tugas via HTTP endpoint
        $response = $this->actingAs($this->guru1)->delete(route('guru.tugas.destroy', $tugas));
        $response->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran1->id]));
        $this->assertSoftDeleted('tugas', ['id' => $tugas->id]);

        // Berkas fisik tetap ada saat soft deleted
        Storage::disk('private')->assertExists($soalPath);

        // 2. Pulihkan (restore) record tugas via Eloquent
        $tugas->restore();

        // 3. Verifikasi record aktif kembali di database
        $this->assertDatabaseHas('tugas', [
            'id'         => $tugas->id,
            'deleted_at' => null,
        ]);
        $this->assertNull($tugas->fresh()->deleted_at);

        // 4. Verifikasi berkas soal masih ada dan dapat diakses
        Storage::disk('private')->assertExists($tugas->fresh()->file_soal);
        $this->assertEquals($soalPath, $tugas->fresh()->file_soal);
    }

    /**
     * Skenario tambahan: Tamu tidak terautentikasi (guest) tidak dapat menghapus tugas.
     */
    public function test_guest_cannot_delete_task(): void
    {
        $soalPath = 'tugas/soal_guest_protect.pdf';
        Storage::disk('private')->put($soalPath, 'konten guest protect');

        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Proteksi Guest',
            'deskripsi'         => 'Deskripsi',
            'file_soal'         => $soalPath,
            'tipe_pengumpulan'  => 'teks',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $this->createdTugasIds[] = $tugas->id;

        $response = $this->delete(route('guru.tugas.destroy', $tugas));

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('tugas', [
            'id'         => $tugas->id,
            'deleted_at' => null,
        ]);
        Storage::disk('private')->assertExists($soalPath);
    }
}
