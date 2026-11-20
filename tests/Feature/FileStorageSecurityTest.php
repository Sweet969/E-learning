<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FileStorageSecurityTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $guru1;
    private User $guru2;
    private User $siswa1;
    private User $siswa2;
    private User $siswaKelasLain;
    private TahunAjaran $ta;
    private Kelas $kelasA;
    private Kelas $kelasB;
    private Pengajaran $pengajaran1;
    private Pengajaran $pengajaran2;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');

        $this->admin  = User::where('role', 'admin')->first();
        $this->guru1  = User::where('nip_nis', '197501012000031001')->first();
        $this->guru2  = User::where('nip_nis', '198205122005012003')->first();
        $this->siswa1 = User::where('nip_nis', '20240001')->first();
        $this->siswa2 = User::where('nip_nis', '20240002')->first();
        $this->ta     = TahunAjaran::where('is_aktif', true)->first();

        // Pengajaran 1 (Guru 1) di Kelas A
        $this->pengajaran1 = Pengajaran::where('guru_id', $this->guru1->id)->first();
        $this->kelasA      = $this->pengajaran1->kelas;

        // Buat Kelas B (kelas yang berbeda dari Kelas A)
        Kelas::withTrashed()->where('nama', 'VIII-B-SEC-TEST')->forceDelete();
        $this->kelasB = Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'wali_kelas_id'   => null,
            'jenjang'         => 'SMP',
            'tingkat'         => 8,
            'nama'            => 'VIII-B-SEC-TEST',
        ]);

        // Pengajaran 2 (Guru 2) khusus di Kelas B
        $this->pengajaran2 = Pengajaran::create([
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $this->kelasB->id,
            'guru_id'           => $this->guru2->id,
            'mata_pelajaran_id' => $this->pengajaran1->mata_pelajaran_id,
        ]);

        // Buat siswa khusus yang terdaftar di Kelas B
        User::withTrashed()->where('nip_nis', '99990001')->forceDelete();
        $this->siswaKelasLain = User::create([
            'name'      => 'Siswa Kelas Lain Testing',
            'nip_nis'   => '99990001',
            'password'  => bcrypt('password123'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        SiswaKelas::create([
            'siswa_id'        => $this->siswaKelasLain->id,
            'kelas_id'        => $this->kelasB->id,
            'tahun_ajaran_id' => $this->ta->id,
        ]);

        // Bersihkan data tes
        PengumpulanTugas::query()->delete();
        Tugas::query()->delete();
        Materi::query()->delete();
    }

    protected function tearDown(): void
    {
        PengumpulanTugas::query()->delete();
        Tugas::query()->delete();
        Materi::query()->delete();

        if (isset($this->siswaKelasLain)) {
            SiswaKelas::where('siswa_id', $this->siswaKelasLain->id)->delete();
            $this->siswaKelasLain->forceDelete();
        }

        if (isset($this->pengajaran2)) {
            $this->pengajaran2->forceDelete();
        }

        if (isset($this->kelasB)) {
            $this->kelasB->forceDelete();
        }

        parent::tearDown();
    }

    // ==========================================
    // 1. PENGUJIAN MATERI PEMBELAJARAN
    // ==========================================

    public function test_materi_download_authorization_matrix(): void
    {
        $file = UploadedFile::fake()->create('modul-aljabar.pdf', 300, 'application/pdf');
        $path = $file->store('materi', 'private');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul' => 'Modul Aljabar Private',
            'file_path' => $path,
        ]);

        // A. Guru pengampu dapat mengunduh materi
        $resGuruPengampu = $this->actingAs($this->guru1)->get(route('guru.materi.download', $materi));
        $resGuruPengampu->assertStatus(200);

        // B. Guru lain ditolak 403
        $resGuruLain = $this->actingAs($this->guru2)->get(route('guru.materi.download', $materi));
        $resGuruLain->assertStatus(403);

        // C. Siswa kelas terkait dapat mengunduh materi
        $resSiswaTerkait = $this->actingAs($this->siswa1)->get(route('siswa.materi.download', $materi));
        $resSiswaTerkait->assertStatus(200);

        // D. Siswa kelas lain ditolak 403
        $resSiswaLain = $this->actingAs($this->siswaKelasLain)->get(route('siswa.materi.download', $materi));
        $resSiswaLain->assertStatus(403);

        // E. Admin ditolak 403
        $resAdmin = $this->actingAs($this->admin)->get(route('guru.materi.download', $materi));
        $resAdmin->assertStatus(403);
        $resAdminSiswaRoute = $this->actingAs($this->admin)->get(route('siswa.materi.download', $materi));
        $resAdminSiswaRoute->assertStatus(403);

        // F. Guest dialihkan ke login (302)
        $this->app['auth']->forgetGuards();
        $resGuest = $this->get(route('guru.materi.download', $materi));
        $resGuest->assertRedirect(route('login'));
    }

    // ==========================================
    // 2. PENGUJIAN LEMBAR SOAL TUGAS
    // ==========================================

    public function test_tugas_soal_download_authorization_matrix(): void
    {
        $file = UploadedFile::fake()->create('soal-uts.pdf', 250, 'application/pdf');
        $path = $file->store('tugas', 'private');

        $tugas = Tugas::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul' => 'UTS Matematika',
            'deskripsi' => 'Kerjakan lembar soal UTS.',
            'tipe_pengumpulan' => 'file',
            'batas_pengumpulan' => now()->addDays(3),
            'file_soal' => $path,
        ]);

        // A. Guru pengampu dapat mengunduh lembar soal
        $resGuruPengampu = $this->actingAs($this->guru1)->get(route('guru.tugas.download-soal', $tugas));
        $resGuruPengampu->assertStatus(200);

        // B. Guru lain ditolak 403
        $resGuruLain = $this->actingAs($this->guru2)->get(route('guru.tugas.download-soal', $tugas));
        $resGuruLain->assertStatus(403);

        // C. Siswa kelas terkait dapat mengunduh soal
        $resSiswaTerkait = $this->actingAs($this->siswa1)->get(route('siswa.tugas.download-soal', $tugas));
        $resSiswaTerkait->assertStatus(200);

        // D. Siswa kelas lain ditolak 403
        $resSiswaLain = $this->actingAs($this->siswaKelasLain)->get(route('siswa.tugas.download-soal', $tugas));
        $resSiswaLain->assertStatus(403);

        // E. Admin ditolak 403
        $resAdmin = $this->actingAs($this->admin)->get(route('guru.tugas.download-soal', $tugas));
        $resAdmin->assertStatus(403);
        $resAdminSiswa = $this->actingAs($this->admin)->get(route('siswa.tugas.download-soal', $tugas));
        $resAdminSiswa->assertStatus(403);

        // F. Guest dialihkan ke login (302)
        $this->app['auth']->forgetGuards();
        $resGuest = $this->get(route('siswa.tugas.download-soal', $tugas));
        $resGuest->assertRedirect(route('login'));
    }

    // ==========================================
    // 3. PENGUJIAN FILE JAWABAN TUGAS SISWA
    // ==========================================

    public function test_tugas_jawaban_download_authorization_matrix(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul' => 'Tugas Aljabar 1',
            'deskripsi' => 'Unggah jawaban.',
            'tipe_pengumpulan' => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);

        $fileSiswa1 = UploadedFile::fake()->create('jawaban-siswa-1.pdf', 150, 'application/pdf');
        $pathSiswa1 = $fileSiswa1->store('tugas/jawaban', 'private');

        $pengumpulan1 = PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'siswa_id' => $this->siswa1->id,
            'file_jawaban' => $pathSiswa1,
            'submitted_at' => now(),
        ]);

        // A. Guru pengampu dapat mengunduh jawaban siswa
        $resGuruPengampu = $this->actingAs($this->guru1)->get(route('guru.tugas.download-jawaban', [$tugas, $pengumpulan1]));
        $resGuruPengampu->assertStatus(200);

        // B. Guru lain ditolak 403
        $resGuruLain = $this->actingAs($this->guru2)->get(route('guru.tugas.download-jawaban', [$tugas, $pengumpulan1]));
        $resGuruLain->assertStatus(403);

        // C. Siswa pemilik dapat mengunduh jawabannya sendiri
        $resSiswaPemilik = $this->actingAs($this->siswa1)->get(route('siswa.tugas.download-jawaban', $tugas));
        $resSiswaPemilik->assertStatus(200);

        // D. Siswa lain (Siswa 2 di kelas yang sama) mencoba mengunduh jawaban
        // Siswa 2 belum mengumpulkan jawaban, sehingga mendapat redirect back with error
        $resSiswa2 = $this->actingAs($this->siswa2)->get(route('siswa.tugas.download-jawaban', $tugas));
        $resSiswa2->assertSessionHas('error');

        // Siswa 2 tidak bisa memanggil route download-jawaban milik guru (RoleMiddleware 403)
        $resSiswa2GuruRoute = $this->actingAs($this->siswa2)->get(route('guru.tugas.download-jawaban', [$tugas, $pengumpulan1]));
        $resSiswa2GuruRoute->assertStatus(403);

        // E. Siswa kelas lain ditolak 403
        $resSiswaKelasLain = $this->actingAs($this->siswaKelasLain)->get(route('siswa.tugas.download-jawaban', $tugas));
        $resSiswaKelasLain->assertStatus(403);

        // F. Admin ditolak 403
        $resAdminGuru = $this->actingAs($this->admin)->get(route('guru.tugas.download-jawaban', [$tugas, $pengumpulan1]));
        $resAdminGuru->assertStatus(403);
        $resAdminSiswa = $this->actingAs($this->admin)->get(route('siswa.tugas.download-jawaban', $tugas));
        $resAdminSiswa->assertStatus(403);

        // G. Guest dialihkan ke login (302)
        $this->app['auth']->forgetGuards();
        $resGuest = $this->get(route('siswa.tugas.download-jawaban', $tugas));
        $resGuest->assertRedirect(route('login'));
    }

    // ==========================================
    // 4. PENGUJIAN FALLBACK KOMPATIBILITAS FILE PUBLIK
    // ==========================================

    public function test_download_routes_fallback_to_public_disk_for_legacy_files(): void
    {
        // Simulasikan file lama yang tersimpan di disk public
        $legacyFile = UploadedFile::fake()->create('legacy-modul.pdf', 200, 'application/pdf');
        $legacyPath = $legacyFile->store('materi', 'public');

        $materiLegacy = Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul' => 'Materi Lama di Public',
            'file_path' => $legacyPath,
        ]);

        // Verifikasi file belum ada di private
        Storage::disk('private')->assertMissing($legacyPath);
        Storage::disk('public')->assertExists($legacyPath);

        // Guru dan Siswa tetap dapat mengunduh berkas melalui fallback
        $resGuru = $this->actingAs($this->guru1)->get(route('guru.materi.download', $materiLegacy));
        $resGuru->assertStatus(200);

        $resSiswa = $this->actingAs($this->siswa1)->get(route('siswa.materi.download', $materiLegacy));
        $resSiswa->assertStatus(200);
    }

    // ==========================================
    // 5. PENGUJIAN COMMAND MIGRASI & ORPHAN SCAN
    // ==========================================

    public function test_artisan_migrate_to_private_and_scan_orphans(): void
    {
        // Siapkan file di disk public
        $publicFile = UploadedFile::fake()->create('dokumen-migrasi.pdf', 100, 'application/pdf');
        $path = $publicFile->store('materi', 'public');

        Materi::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul' => 'Materi Test Migrasi',
            'file_path' => $path,
        ]);

        // 1. Dry run tidak menyalin file
        $this->artisan('files:migrate-to-private', ['--dry-run' => true])
            ->assertSuccessful();

        Storage::disk('private')->assertMissing($path);

        // 2. Force migrasi menyalin dan memverifikasi checksum
        $this->artisan('files:migrate-to-private', ['--force' => true])
            ->assertSuccessful();

        Storage::disk('private')->assertExists($path);
        $this->assertEquals(
            hash('sha256', Storage::disk('public')->get($path)),
            hash('sha256', Storage::disk('private')->get($path))
        );

        // 3. Eksekusi ulang bersifat idempotent
        $this->artisan('files:migrate-to-private', ['--force' => true])
            ->assertSuccessful();

        // 4. Orphan scan command
        // Buat file yatim di private
        Storage::disk('private')->put('materi/file-yatim-test.pdf', 'konten tanpa database');
        $this->artisan('files:scan-orphans', ['--disk' => 'private'])
            ->assertSuccessful();
    }
}
