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
use App\Services\FileStorageService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OriginalFilenamePreservationTest extends TestCase
{
    use DatabaseTransactions;

    private User $guru1;
    private User $guru2;
    private User $siswa1;
    private User $siswa2;
    private User $siswaLain;
    private Pengajaran $pengajaran1;
    private Kelas $kelas1;
    private TahunAjaran $ta;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
        Storage::fake('public');

        $this->guru1 = User::where('nip_nis', '197501012000031001')->first();
        $this->guru2 = User::where('nip_nis', '198205122005012003')->first();
        $this->siswa1 = User::where('nip_nis', '20240001')->first();
        $this->siswa2 = User::where('nip_nis', '20240002')->first();
        $this->ta = TahunAjaran::where('is_aktif', true)->first();

        $this->pengajaran1 = Pengajaran::where('guru_id', $this->guru1->id)->first();
        $this->kelas1 = $this->pengajaran1->kelas;

        // Pastikan siswa1 ada di kelas1
        SiswaKelas::firstOrCreate([
            'siswa_id' => $this->siswa1->id,
            'kelas_id' => $this->kelas1->id,
            'tahun_ajaran_id' => $this->ta->id,
        ], [
            'status' => 'aktif',
        ]);

        // Pastikan siswa2 ada di kelas1
        SiswaKelas::firstOrCreate([
            'siswa_id' => $this->siswa2->id,
            'kelas_id' => $this->kelas1->id,
            'tahun_ajaran_id' => $this->ta->id,
        ], [
            'status' => 'aktif',
        ]);

        // Buat kelas lain dan siswa di luar kelas1 untuk uji otorisasi
        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'wali_kelas_id'   => null,
            'jenjang'         => 'SMP',
            'tingkat'         => 9,
            'nama'            => 'IX-UNAUTH-TEST',
        ]);

        $this->siswaLain = User::create([
            'name'      => 'Siswa Unauth Test',
            'nip_nis'   => '99999901',
            'role'      => 'siswa',
            'is_active' => true,
            'password'  => bcrypt('password'),
        ]);

        SiswaKelas::create([
            'siswa_id'        => $this->siswaLain->id,
            'kelas_id'        => $kelasLain->id,
            'tahun_ajaran_id' => $this->ta->id,
            'status'          => 'aktif',
        ]);
    }

    public function test_guru_upload_materi_preserves_original_filename_in_db_views_and_download(): void
    {
        $originalName = 'Modul Operasi Aljabar Kelas VII (Lengkap).pdf';
        $file = UploadedFile::fake()->create($originalName, 150, 'application/pdf');

        $response = $this->actingAs($this->guru1)
            ->post(route('guru.materi.store'), [
                'pengajaran_id' => $this->pengajaran1->id,
                'judul'         => 'Materi Aljabar Fundamental',
                'deskripsi'     => 'Pelajari modul berikut dengan cermat.',
                'file_materi'   => $file,
            ]);

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));

        $materi = Materi::where('judul', 'Materi Aljabar Fundamental')->first();
        $this->assertNotNull($materi);
        $this->assertEquals($originalName, $materi->original_filename);
        $this->assertEquals($originalName, $materi->file_name);
        $this->assertNotEquals($originalName, $materi->file_path);
        $this->assertTrue(Storage::disk('private')->exists($materi->file_path));

        // Verifikasi pada tampilan Guru Edit
        $editView = $this->actingAs($this->guru1)->get(route('guru.materi.edit', $materi));
        $editView->assertStatus(200);
        $editView->assertSee($originalName);

        // Verifikasi pada tampilan Siswa Index
        $siswaIndex = $this->actingAs($this->siswa1)->get(route('siswa.materi.index'));
        $siswaIndex->assertStatus(200);
        $siswaIndex->assertSee($originalName);

        // Verifikasi Download Guru
        $guruDownload = $this->actingAs($this->guru1)->get(route('guru.materi.download', $materi));
        $guruDownload->assertStatus(200);
        $this->assertStringContainsString($originalName, (string)$guruDownload->headers->get('content-disposition'));

        // Verifikasi Download Siswa
        $siswaDownload = $this->actingAs($this->siswa1)->get(route('siswa.materi.download', $materi));
        $siswaDownload->assertStatus(200);
        $this->assertStringContainsString($originalName, (string)$siswaDownload->headers->get('content-disposition'));
    }

    public function test_guru_replace_materi_file_updates_original_filename(): void
    {
        $file1 = UploadedFile::fake()->create('Dokumen_Awal_v1.pdf', 100, 'application/pdf');
        $materi = Materi::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Materi Update Test',
            'deskripsi'         => 'Deskripsi',
            'file_path'         => $file1->store('materi', 'private'),
            'original_filename' => 'Dokumen_Awal_v1.pdf',
            'urutan'            => 1,
        ]);

        $newOriginalName = 'Dokumen_Revisi_Final_v2.pdf';
        $newFile = UploadedFile::fake()->create($newOriginalName, 200, 'application/pdf');

        $response = $this->actingAs($this->guru1)
            ->put(route('guru.materi.update', $materi), [
                'pengajaran_id' => $this->pengajaran1->id,
                'judul'         => 'Materi Update Test (Updated)',
                'deskripsi'     => 'Deskripsi baru',
                'file_materi'   => $newFile,
            ]);

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran1->id]));

        $materi->refresh();
        $this->assertEquals($newOriginalName, $materi->original_filename);
        $this->assertEquals($newOriginalName, $materi->file_name);

        $download = $this->actingAs($this->guru1)->get(route('guru.materi.download', $materi));
        $download->assertStatus(200);
        $this->assertStringContainsString($newOriginalName, (string)$download->headers->get('content-disposition'));
    }

    public function test_guru_upload_tugas_file_soal_preserves_original_name(): void
    {
        $soalName = 'Lembar Soal Latihan Aljabar UTS.docx';
        $fileSoal = UploadedFile::fake()->create($soalName, 120, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $response = $this->actingAs($this->guru1)
            ->post(route('guru.tugas.store'), [
                'pengajaran_id'     => $this->pengajaran1->id,
                'judul'             => 'Tugas Aljabar 01',
                'deskripsi'         => 'Kerjakan soal pada berkas terlampir.',
                'tipe_pengumpulan'  => 'file',
                'batas_pengumpulan' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'file_soal'         => $fileSoal,
            ]);

        $response->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran1->id]));

        $tugas = Tugas::where('judul', 'Tugas Aljabar 01')->first();
        $this->assertNotNull($tugas);
        $this->assertEquals($soalName, $tugas->file_soal_original_name);
        $this->assertEquals($soalName, $tugas->file_soal_name);
        $this->assertNotEquals($soalName, $tugas->file_soal);
        $this->assertTrue(Storage::disk('private')->exists($tugas->file_soal));

        // Verifikasi pada Guru edit
        $edit = $this->actingAs($this->guru1)->get(route('guru.tugas.edit', $tugas));
        $edit->assertStatus(200);
        $edit->assertSee($soalName);

        // Verifikasi pada Siswa show
        $show = $this->actingAs($this->siswa1)->get(route('siswa.tugas.show', $tugas));
        $show->assertStatus(200);
        $show->assertSee($soalName);

        // Verifikasi Guru download soal
        $guruDownload = $this->actingAs($this->guru1)->get(route('guru.tugas.download-soal', $tugas));
        $guruDownload->assertStatus(200);
        $this->assertStringContainsString($soalName, (string)$guruDownload->headers->get('content-disposition'));

        // Verifikasi Siswa download soal
        $siswaDownload = $this->actingAs($this->siswa1)->get(route('siswa.tugas.download-soal', $tugas));
        $siswaDownload->assertStatus(200);
        $this->assertStringContainsString($soalName, (string)$siswaDownload->headers->get('content-disposition'));
    }

    public function test_guru_replace_tugas_file_soal_updates_original_name(): void
    {
        $file1 = UploadedFile::fake()->create('Soal_Awal.pdf', 100, 'application/pdf');
        $tugas = Tugas::create([
            'pengajaran_id'          => $this->pengajaran1->id,
            'judul'                  => 'Tugas Replace Soal Test',
            'deskripsi'              => 'Deskripsi',
            'tipe_pengumpulan'       => 'file',
            'batas_pengumpulan'      => now()->addDays(5),
            'file_soal'              => $file1->store('tugas/soal', 'private'),
            'file_soal_original_name'=> 'Soal_Awal.pdf',
        ]);

        $newOriginalName = 'Soal_Revisi_Final.pdf';
        $newFile = UploadedFile::fake()->create($newOriginalName, 150, 'application/pdf');

        $response = $this->actingAs($this->guru1)
            ->put(route('guru.tugas.update', $tugas), [
                'pengajaran_id'     => $this->pengajaran1->id,
                'judul'             => 'Tugas Replace Soal Test (Updated)',
                'deskripsi'         => 'Deskripsi baru',
                'tipe_pengumpulan'  => 'file',
                'batas_pengumpulan' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'file_soal'         => $newFile,
            ]);

        $response->assertRedirect(route('guru.tugas.index', ['pengajaran_id' => $this->pengajaran1->id]));

        $tugas->refresh();
        $this->assertEquals($newOriginalName, $tugas->file_soal_original_name);
        $this->assertEquals($newOriginalName, $tugas->file_soal_name);

        $download = $this->actingAs($this->guru1)->get(route('guru.tugas.download-soal', $tugas));
        $download->assertStatus(200);
        $this->assertStringContainsString($newOriginalName, (string)$download->headers->get('content-disposition'));
    }

    public function test_siswa_submit_tugas_preserves_original_name(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Pengumpulan Siswa Test',
            'deskripsi'         => 'Kumpulkan jawaban Anda.',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);

        $jawabanOriginalName = 'Jawaban Tugas Matematika - ' . $this->siswa1->name . '.pdf';
        $fileJawaban = UploadedFile::fake()->create($jawabanOriginalName, 250, 'application/pdf');

        $response = $this->actingAs($this->siswa1)
            ->post(route('siswa.tugas.submit', $tugas), [
                'file_jawaban' => $fileJawaban,
            ]);

        $response->assertRedirect(route('siswa.tugas.show', $tugas));

        $pengumpulan = PengumpulanTugas::where('tugas_id', $tugas->id)
            ->where('siswa_id', $this->siswa1->id)
            ->first();

        $this->assertNotNull($pengumpulan);
        $this->assertEquals($jawabanOriginalName, $pengumpulan->file_jawaban_original_name);
        $this->assertEquals($jawabanOriginalName, $pengumpulan->file_jawaban_name);
        $this->assertNotEquals($jawabanOriginalName, $pengumpulan->file_jawaban);
        $this->assertTrue(Storage::disk('private')->exists($pengumpulan->file_jawaban));

        // Verifikasi pada halaman Siswa Show
        $show = $this->actingAs($this->siswa1)->get(route('siswa.tugas.show', $tugas));
        $show->assertStatus(200);
        $show->assertSee($jawabanOriginalName);

        // Verifikasi pada halaman Guru Penilaian
        $penilaian = $this->actingAs($this->guru1)->get(route('guru.tugas.penilaian', $tugas));
        $penilaian->assertStatus(200);
        $penilaian->assertSee($jawabanOriginalName);

        // Verifikasi download oleh Siswa
        $siswaDownload = $this->actingAs($this->siswa1)->get(route('siswa.tugas.download-jawaban', $tugas));
        $siswaDownload->assertStatus(200);
        $this->assertStringContainsString($jawabanOriginalName, (string)$siswaDownload->headers->get('content-disposition'));

        // Verifikasi download oleh Guru
        $guruDownload = $this->actingAs($this->guru1)->get(route('guru.tugas.download-jawaban', [$tugas, $pengumpulan]));
        $guruDownload->assertStatus(200);
        $this->assertStringContainsString($jawabanOriginalName, (string)$guruDownload->headers->get('content-disposition'));
    }

    public function test_duplicate_original_filenames_stored_in_distinct_paths(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Tugas Duplikat Name Test',
            'deskripsi'         => 'Test nama berkas sama.',
            'tipe_pengumpulan'  => 'file',
            'batas_pengumpulan' => now()->addDays(2),
        ]);

        $sharedName = 'Dokumen Jawaban Siswa.pdf';

        $file1 = UploadedFile::fake()->create($sharedName, 100, 'application/pdf');
        $this->actingAs($this->siswa1)->post(route('siswa.tugas.submit', $tugas), ['file_jawaban' => $file1]);

        $file2 = UploadedFile::fake()->create($sharedName, 200, 'application/pdf');
        $this->actingAs($this->siswa2)->post(route('siswa.tugas.submit', $tugas), ['file_jawaban' => $file2]);

        $p1 = PengumpulanTugas::where('tugas_id', $tugas->id)->where('siswa_id', $this->siswa1->id)->first();
        $p2 = PengumpulanTugas::where('tugas_id', $tugas->id)->where('siswa_id', $this->siswa2->id)->first();

        $this->assertEquals($sharedName, $p1->file_jawaban_original_name);
        $this->assertEquals($sharedName, $p2->file_jawaban_original_name);

        // Lokasi fisik pada disk harus berbeda dan tidak saling menimpa
        $this->assertNotEquals($p1->file_jawaban, $p2->file_jawaban);
        $this->assertTrue(Storage::disk('private')->exists($p1->file_jawaban));
        $this->assertTrue(Storage::disk('private')->exists($p2->file_jawaban));
    }

    public function test_unauthorized_user_cannot_download_files(): void
    {
        $file = UploadedFile::fake()->create('Materi_Rahasia.pdf', 100, 'application/pdf');
        $materi = Materi::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Materi Rahasia',
            'deskripsi'         => 'Rahasia',
            'file_path'         => $file->store('materi', 'private'),
            'original_filename' => 'Materi_Rahasia.pdf',
            'urutan'            => 1,
        ]);

        $tugas = Tugas::create([
            'pengajaran_id'          => $this->pengajaran1->id,
            'judul'                  => 'Tugas Rahasia',
            'deskripsi'              => 'Deskripsi',
            'tipe_pengumpulan'       => 'file',
            'batas_pengumpulan'      => now()->addDays(2),
            'file_soal'              => $file->store('tugas/soal', 'private'),
            'file_soal_original_name'=> 'Soal_Rahasia.pdf',
        ]);

        $p1 = PengumpulanTugas::create([
            'tugas_id'                   => $tugas->id,
            'siswa_id'                   => $this->siswa1->id,
            'file_jawaban'               => $file->store('tugas/jawaban', 'private'),
            'file_jawaban_original_name' => 'Jawaban_Rahasia.pdf',
            'submitted_at'               => now(),
        ]);

        // Siswa dari kelas lain mencoba download materi
        $this->actingAs($this->siswaLain)
            ->get(route('siswa.materi.download', $materi))
            ->assertStatus(403);

        // Siswa dari kelas lain mencoba download lembar soal
        $this->actingAs($this->siswaLain)
            ->get(route('siswa.tugas.download-soal', $tugas))
            ->assertStatus(403);

        // Guru lain mencoba download lembar soal
        $this->actingAs($this->guru2)
            ->get(route('guru.tugas.download-soal', $tugas))
            ->assertStatus(403);

        // Guru lain mencoba download berkas jawaban siswa
        $this->actingAs($this->guru2)
            ->get(route('guru.tugas.download-jawaban', [$tugas, $p1]))
            ->assertStatus(403);

        // Siswa 2 mencoba download jawaban siswa 1 (siswa 2 belum mengumpulkan, dialihkan dengan pesan error)
        $this->actingAs($this->siswa2)
            ->get(route('siswa.tugas.download-jawaban', $tugas))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_legacy_record_fallback_to_basename(): void
    {
        $fakeHashPath = 'materi/abc123randomhash.pdf';
        Storage::disk('private')->put($fakeHashPath, 'dummy content');

        $legacyMateri = Materi::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Materi Legacy',
            'deskripsi'         => 'Tanpa kolom original_filename',
            'file_path'         => $fakeHashPath,
            'original_filename' => null, // Simulasi data lama
            'urutan'            => 1,
        ]);

        $this->assertEquals('abc123randomhash.pdf', $legacyMateri->file_name);

        $download = $this->actingAs($this->guru1)->get(route('guru.materi.download', $legacyMateri));
        $download->assertStatus(200);
        $this->assertStringContainsString('abc123randomhash.pdf', (string)$download->headers->get('content-disposition'));
    }

    public function test_file_storage_service_sanitization(): void
    {
        // Traversal attempt
        $clean = FileStorageService::sanitizeOriginalFilename('../../etc/passwd.pdf');
        $this->assertEquals('passwd.pdf', $clean);

        // Backslash traversal attempt
        $clean2 = FileStorageService::sanitizeOriginalFilename('..\\..\\windows\\win.ini');
        $this->assertEquals('win.ini', $clean2);

        // Null byte attempt
        $clean3 = FileStorageService::sanitizeOriginalFilename("malicious\0file.pdf");
        $this->assertEquals('maliciousfile.pdf', $clean3);

        // Normal filename with accents and special characters
        $clean4 = FileStorageService::sanitizeOriginalFilename('Tugas Biologi (Sel & Jaringan) #1 [2024].pdf');
        $this->assertEquals('Tugas Biologi (Sel & Jaringan) #1 [2024].pdf', $clean4);

        // Empty/dot fallback
        $clean5 = FileStorageService::sanitizeOriginalFilename('....');
        $this->assertEquals('file_upload', $clean5);
    }

    public function test_mass_assignment_spoofing_prevented_across_all_file_controllers(): void
    {
        // 1. Guru Materi Update Spoof Attempt
        $file1 = UploadedFile::fake()->create('Materi_Sah.pdf', 100, 'application/pdf');
        $materi = Materi::create([
            'pengajaran_id'     => $this->pengajaran1->id,
            'judul'             => 'Materi Asli',
            'deskripsi'         => 'Deskripsi asli',
            'file_path'         => $file1->store('materi', 'private'),
            'original_filename' => 'Materi_Sah.pdf',
            'urutan'            => 1,
        ]);

        // Kirim update TANPA upload berkas baru tapi menyertakan input original_filename palsu
        $response = $this->actingAs($this->guru1)
            ->put(route('guru.materi.update', $materi), [
                'pengajaran_id'     => $this->pengajaran1->id,
                'judul'             => 'Materi Asli (Ganti Judul Saja)',
                'deskripsi'         => 'Deskripsi baru',
                'original_filename' => 'SPOOFED_HACKED_NAME.pdf',
            ]);

        $response->assertRedirect();
        $materi->refresh();
        $this->assertEquals('Materi_Sah.pdf', $materi->original_filename, 'original_filename materi tidak boleh berubah jika berkas tidak diunggah');

        // 2. Guru Tugas Update Spoof Attempt
        $fileSoal = UploadedFile::fake()->create('Soal_Sah.pdf', 100, 'application/pdf');
        $tugas = Tugas::create([
            'pengajaran_id'           => $this->pengajaran1->id,
            'judul'                   => 'Tugas Asli',
            'deskripsi'               => 'Deskripsi tugas',
            'tipe_pengumpulan'        => 'file',
            'batas_pengumpulan'       => now()->addDays(5),
            'file_soal'               => $fileSoal->store('tugas/soal', 'private'),
            'file_soal_original_name' => 'Soal_Sah.pdf',
        ]);

        $responseTugas = $this->actingAs($this->guru1)
            ->put(route('guru.tugas.update', $tugas), [
                'pengajaran_id'           => $this->pengajaran1->id,
                'judul'                   => 'Tugas Asli (Update Judul)',
                'deskripsi'               => 'Deskripsi baru',
                'tipe_pengumpulan'        => 'file',
                'batas_pengumpulan'       => now()->addDays(5)->format('Y-m-d H:i:s'),
                'file_soal_original_name' => 'SPOOFED_HACKED_SOAL.pdf',
            ]);

        $responseTugas->assertRedirect();
        $tugas->refresh();
        $this->assertEquals('Soal_Sah.pdf', $tugas->file_soal_original_name, 'file_soal_original_name tidak boleh berubah jika berkas tidak diunggah');

        // 3. Siswa Tugas Spoof Attempt
        $fileJawaban = UploadedFile::fake()->create('Jawaban_Awal_Sah.pdf', 150, 'application/pdf');
        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'                   => $tugas->id,
            'siswa_id'                   => $this->siswa1->id,
            'file_jawaban'               => $fileJawaban->store('tugas/jawaban', 'private'),
            'file_jawaban_original_name' => 'Jawaban_Awal_Sah.pdf',
            'submitted_at'               => now(),
        ]);

        // Siswa submit teks/kosong dengan payload file_jawaban_original_name palsu
        $responseSiswa = $this->actingAs($this->siswa1)
            ->post(route('siswa.tugas.submit', $tugas), [
                'file_jawaban_original_name' => 'SPOOFED_HACKED_JAWABAN.pdf',
            ]);

        $pengumpulan->refresh();
        $this->assertEquals('Jawaban_Awal_Sah.pdf', $pengumpulan->file_jawaban_original_name, 'file_jawaban_original_name tidak boleh berubah melalui manipulasi payload');
    }

    public function test_unicode_and_special_character_filenames(): void
    {
        $unicodeName = 'Modul Bab Ⅰ (Āl-jabr) [2026] — Ringkasan.pdf';
        $file = UploadedFile::fake()->create($unicodeName, 100, 'application/pdf');

        $response = $this->actingAs($this->guru1)
            ->post(route('guru.materi.store'), [
                'pengajaran_id' => $this->pengajaran1->id,
                'judul'         => 'Materi Unicode Test',
                'deskripsi'     => 'Uji coba nama berkas unicode dan karakter spesial.',
                'file_materi'   => $file,
            ]);

        $response->assertRedirect();
        $materi = Materi::where('judul', 'Materi Unicode Test')->first();
        $this->assertNotNull($materi);
        $this->assertEquals($unicodeName, $materi->original_filename);

        // Download response header harus aman dan menyertakan nama berkas
        $download = $this->actingAs($this->siswa1)->get(route('siswa.materi.download', $materi));
        $download->assertStatus(200);
        $this->assertNotEmpty($download->headers->get('content-disposition'));
    }

    public function test_header_injection_and_control_char_prevention(): void
    {
        // Karakter CRLF yang biasa digunakan dalam serangan HTTP Header Injection
        $injectedName = "Modul\r\nSet-Cookie: evil=1\r\nAljabar.pdf";
        $clean = FileStorageService::sanitizeOriginalFilename($injectedName);

        $this->assertStringNotContainsString("\r", $clean);
        $this->assertStringNotContainsString("\n", $clean);
        $this->assertEquals('ModulSet-Cookie: evil=1Aljabar.pdf', $clean);
    }

    public function test_long_filename_truncation_preserves_extension(): void
    {
        $longBase = str_repeat('a', 300);
        $fullName = $longBase . '.pdf';

        $clean = FileStorageService::sanitizeOriginalFilename($fullName);

        $this->assertLessThanOrEqual(250, mb_strlen($clean));
        $this->assertStringEndsWith('.pdf', $clean);
    }
}
