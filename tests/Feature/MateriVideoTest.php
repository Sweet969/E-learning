<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\VideoPembelajaran;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MateriVideoTest extends TestCase
{
    use DatabaseTransactions;

    private User $guru;
    private User $guruLain;
    private User $siswa;
    private TahunAjaran $ta;
    private Kelas $kelas;
    private MataPelajaran $mapel;
    private Pengajaran $pengajaran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru     = User::where('nip_nis', '197501012000031001')->first();
        $this->guruLain = User::where('nip_nis', '198205122005012003')->first();
        $this->siswa    = User::where('nip_nis', '20240001')->first();
        $this->ta       = TahunAjaran::where('is_aktif', true)->first();

        // Ambil pengajaran guru 1
        $this->pengajaran = Pengajaran::where('guru_id', $this->guru->id)->first();
        $this->kelas      = $this->pengajaran->kelas;
        $this->mapel      = $this->pengajaran->mataPelajaran;

        // Bersihkan materi dan video test sebelumnya jika ada
        Materi::query()->delete();
        VideoPembelajaran::query()->delete();
    }

    protected function tearDown(): void
    {
        Materi::query()->delete();
        VideoPembelajaran::query()->delete();

        parent::tearDown();
    }

    public function test_guru_can_access_materi_index_and_create(): void
    {
        $response = $this->actingAs($this->guru)->get(route('guru.materi.index'));
        $response->assertStatus(200);
        $response->assertSee('Materi Pembelajaran');

        $responseCreate = $this->actingAs($this->guru)->get(route('guru.materi.create'));
        $responseCreate->assertStatus(200);
        $responseCreate->assertSee('Form Unggah Materi Pembelajaran');
    }

    public function test_guru_can_upload_materi_with_file(): void
    {
        Storage::fake('private');

        $file = UploadedFile::fake()->create('bab1-aljabar.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->guru)->post(route('guru.materi.store'), [
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Bab 1: Konsep Dasar Aljabar',
            'urutan' => 1,
            'deskripsi' => 'Pelajari halaman 1 sampai 15 sebelum kuis dimulai.',
            'file_materi' => $file,
        ]);

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran->id]));
        $this->assertDatabaseHas('materi', [
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Bab 1: Konsep Dasar Aljabar',
            'urutan' => 1,
        ]);

        $materi = Materi::first();
        $this->assertNotNull($materi->file_path);
        Storage::disk('private')->assertExists($materi->file_path);
    }

    public function test_guru_can_edit_materi_and_replace_file(): void
    {
        Storage::fake('private');
        Storage::fake('public');

        $oldFile = UploadedFile::fake()->create('old.pdf', 300, 'application/pdf');
        $oldPath = $oldFile->store('materi', 'private');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Materi Awal',
            'urutan' => 1,
            'file_path' => $oldPath,
        ]);

        $newFile = UploadedFile::fake()->create('new.pdf', 400, 'application/pdf');

        $response = $this->actingAs($this->guru)->put(route('guru.materi.update', $materi), [
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Materi Sudah Direvisi',
            'urutan' => 2,
            'deskripsi' => 'Revisi bab 1.',
            'file_materi' => $newFile,
        ]);

        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran->id]));

        $materi->refresh();
        $this->assertEquals('Materi Sudah Direvisi', $materi->judul);
        $this->assertEquals(2, $materi->urutan);

        // Old file deleted, new file exists in private
        Storage::disk('private')->assertMissing($oldPath);
        Storage::disk('private')->assertExists($materi->file_path);
    }

    public function test_guru_can_delete_materi_and_file_is_removed(): void
    {
        Storage::fake('private');
        Storage::fake('public');

        $file = UploadedFile::fake()->create('delete-me.pdf', 200, 'application/pdf');
        $path = $file->store('materi', 'private');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Materi Hapus',
            'file_path' => $path,
        ]);

        $response = $this->actingAs($this->guru)->delete(route('guru.materi.destroy', $materi));
        $response->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $this->pengajaran->id]));

        $this->assertDatabaseMissing('materi', ['id' => $materi->id]);
        Storage::disk('private')->assertMissing($path);
    }

    public function test_guru_cannot_manage_materi_of_another_guru(): void
    {
        // Pengajaran milik guru 2
        $pengajaranGuru2 = Pengajaran::where('guru_id', $this->guruLain->id)->first();

        $materi = Materi::create([
            'pengajaran_id' => $pengajaranGuru2->id,
            'judul' => 'Materi Milik Guru 2',
        ]);

        // Guru pertama mencoba mengedit materi guru kedua
        $responseEdit = $this->actingAs($this->guru)->get(route('guru.materi.edit', $materi));
        $responseEdit->assertStatus(403);

        $responseDelete = $this->actingAs($this->guru)->delete(route('guru.materi.destroy', $materi));
        $responseDelete->assertStatus(403);
    }

    public function test_guru_can_create_and_manage_video_pembelajaran(): void
    {
        // Store
        $responseStore = $this->actingAs($this->guru)->post(route('guru.video.store'), [
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Pengenalan Bilangan Bulat',
            'urutan' => 1,
            'url_video' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'deskripsi' => 'Simak video ini dengan seksama.',
        ]);

        $responseStore->assertRedirect(route('guru.video.index', ['pengajaran_id' => $this->pengajaran->id]));
        $this->assertDatabaseHas('video_pembelajaran', [
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Pengenalan Bilangan Bulat',
        ]);

        $video = VideoPembelajaran::first();

        // Edit
        $responseEdit = $this->actingAs($this->guru)->get(route('guru.video.edit', $video));
        $responseEdit->assertStatus(200);

        // Update
        $responseUpdate = $this->actingAs($this->guru)->put(route('guru.video.update', $video), [
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Video Diperbarui',
            'urutan' => 2,
            'url_video' => 'https://youtu.be/dQw4w9WgXcQ',
            'deskripsi' => 'Update deskripsi video.',
        ]);

        $responseUpdate->assertRedirect(route('guru.video.index', ['pengajaran_id' => $this->pengajaran->id]));
        $this->assertDatabaseHas('video_pembelajaran', [
            'id' => $video->id,
            'judul' => 'Video Diperbarui',
            'urutan' => 2,
        ]);

        // Destroy
        $responseDestroy = $this->actingAs($this->guru)->delete(route('guru.video.destroy', $video));
        $responseDestroy->assertRedirect(route('guru.video.index', ['pengajaran_id' => $this->pengajaran->id]));
        $this->assertDatabaseMissing('video_pembelajaran', ['id' => $video->id]);
    }

    public function test_siswa_can_view_materi_and_video(): void
    {
        Materi::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Materi Siswa Kelas 7',
            'urutan' => 1,
        ]);

        VideoPembelajaran::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Video Siswa Kelas 7',
            'url_video' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'urutan' => 1,
        ]);

        $resMateri = $this->actingAs($this->siswa)->get(route('siswa.materi.index'));
        $resMateri->assertStatus(200);
        $resMateri->assertSee('Materi Siswa Kelas 7');

        $resVideo = $this->actingAs($this->siswa)->get(route('siswa.video.index'));
        $resVideo->assertStatus(200);
        $resVideo->assertSee('Video Siswa Kelas 7');
    }

    public function test_siswa_can_download_materi_file(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('modul-resmi.pdf', 300, 'application/pdf');
        $path = $file->store('materi', 'public');

        $materi = Materi::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul' => 'Modul Resmi Aljabar',
            'file_path' => $path,
        ]);

        $response = $this->actingAs($this->siswa)->get(route('siswa.materi.download', $materi));
        $response->assertStatus(200);
    }

    public function test_siswa_cannot_download_materi_of_another_class(): void
    {
        Storage::fake('public');

        // Buat kelas lain dan pengajaran lain
        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'wali_kelas_id' => null,
            'jenjang' => 'SMP',
            'tingkat' => 8,
            'nama' => 'VIII-B',
        ]);

        $pengajaranLain = Pengajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id' => $kelasLain->id,
            'guru_id' => $this->guruLain->id,
            'mata_pelajaran_id' => $this->mapel->id,
        ]);

        $file = UploadedFile::fake()->create('rahasia-kelas-8.pdf', 100, 'application/pdf');
        $path = $file->store('materi', 'public');

        $materiLain = Materi::create([
            'pengajaran_id' => $pengajaranLain->id,
            'judul' => 'Materi Khusus Kelas 8',
            'file_path' => $path,
        ]);

        // Siswa kelas 7 mencoba mengunduh materi kelas 8
        $response = $this->actingAs($this->siswa)->get(route('siswa.materi.download', $materiLain));
        $response->assertStatus(403);
    }

    public function test_video_model_extracts_youtube_id_and_embed_url(): void
    {
        $video1 = new VideoPembelajaran(['url_video' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);
        $this->assertEquals('dQw4w9WgXcQ', $video1->youtube_id);
        $this->assertEquals('https://www.youtube.com/embed/dQw4w9WgXcQ', $video1->embed_url);
        $this->assertEquals('https://img.youtube.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $video1->thumbnail_url);

        $video2 = new VideoPembelajaran(['url_video' => 'https://youtu.be/dQw4w9WgXcQ?t=43']);
        $this->assertEquals('dQw4w9WgXcQ', $video2->youtube_id);
        $this->assertEquals('https://www.youtube.com/embed/dQw4w9WgXcQ', $video2->embed_url);

        $video3 = new VideoPembelajaran(['url_video' => 'https://www.youtube.com/shorts/dQw4w9WgXcQ']);
        $this->assertEquals('dQw4w9WgXcQ', $video3->youtube_id);
        $this->assertEquals('https://www.youtube.com/embed/dQw4w9WgXcQ', $video3->embed_url);
    }
}
