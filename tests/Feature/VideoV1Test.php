<?php

namespace Tests\Feature;

use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\VideoPembelajaran;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoV1Test extends TestCase
{
    use DatabaseTransactions;

    private function createFixture(): array
    {
        TahunAjaran::query()->update(['is_aktif' => false]);

        $ta = TahunAjaran::create([
            'nama'            => '2026/2027',
            'semester'        => 'ganjil',
            'tanggal_mulai'   => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_aktif'        => true,
        ]);

        $guru1 = User::create([
            'nip_nis'   => 'GURU_VID_1',
            'name'      => 'Guru Video Satu',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $guru2 = User::create([
            'nip_nis'   => 'GURU_VID_2',
            'name'      => 'Guru Video Dua',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $kelas = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-V1', 'tahun_ajaran_id' => $ta->id]);
        $mapel1 = MataPelajaran::create(['tahun_ajaran_id' => $ta->id, 'kode' => 'VID-1', 'nama' => 'Fisika Video']);
        $mapel2 = MataPelajaran::create(['tahun_ajaran_id' => $ta->id, 'kode' => 'VID-2', 'nama' => 'Kimia Video']);

        $pengajaran1 = Pengajaran::create([
            'tahun_ajaran_id'   => $ta->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $guru1->id,
            'mata_pelajaran_id' => $mapel1->id,
        ]);

        $pengajaran2 = Pengajaran::create([
            'tahun_ajaran_id'   => $ta->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $guru2->id,
            'mata_pelajaran_id' => $mapel2->id,
        ]);

        $pertemuan1 = JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaran1->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => now()->toDateString(),
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '09:30:00',
            'topik'             => 'Pertemuan Video 1',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        $pertemuan2 = JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaran2->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => now()->toDateString(),
            'jam_mulai'         => '10:00:00',
            'jam_selesai'       => '11:30:00',
            'topik'             => 'Pertemuan Pengajaran Lain',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        return compact('guru1', 'guru2', 'pengajaran1', 'pengajaran2', 'pertemuan1', 'pertemuan2');
    }

    public function test_embed_url_returns_safe_urls_for_youtube_and_vimeo_and_null_for_unknown(): void
    {
        $cases = [
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ'    => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'https://m.youtube.com/shorts/dQw4w9WgXcQ'       => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ'                   => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'https://www.youtube.com/embed/dQw4w9WgXcQ'      => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'https://vimeo.com/123456789'                    => 'https://player.vimeo.com/video/123456789',
            'https://player.vimeo.com/video/987654321'       => 'https://player.vimeo.com/video/987654321',
            'https://evil.example.com/watch?v=dQw4w9WgXcQ'   => null,
            'javascript:alert(1)'                            => null,
            'ftp://youtube.com/watch?v=dQw4w9WgXcQ'          => null,
        ];

        foreach ($cases as $url => $expectedEmbed) {
            $video = new VideoPembelajaran(['url_video' => $url]);
            $this->assertSame($expectedEmbed, $video->embed_url, "Failed embed_url for {$url}");
        }
    }

    public function test_store_accepts_youtube_and_vimeo_links_and_rejects_disallowed_urls(): void
    {
        $f = $this->createFixture();

        $resYt = $this->actingAs($f['guru1'])->post(route('guru.video.store'), [
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $f['pertemuan1']->id,
            'judul'               => 'Video YouTube Valid',
            'sumber'              => 'link',
            'url_video'           => 'https://youtu.be/dQw4w9WgXcQ',
            'is_published'        => '1',
        ]);
        $resYt->assertRedirect(route('guru.video.index', ['pengajaran_id' => $f['pengajaran1']->id]));

        $resVimeo = $this->actingAs($f['guru1'])->post(route('guru.video.store'), [
            'pengajaran_id' => $f['pengajaran1']->id,
            'judul'         => 'Video Vimeo Valid',
            'sumber'        => 'link',
            'url_video'     => 'https://vimeo.com/123456789',
            'is_published'  => '1',
        ]);
        $resVimeo->assertRedirect(route('guru.video.index', ['pengajaran_id' => $f['pengajaran1']->id]));

        foreach (['https://evil.example.com/video.mp4', 'javascript:alert(1)', 'ftp://youtu.be/dQw4w9WgXcQ'] as $badUrl) {
            $resBad = $this->actingAs($f['guru1'])->post(route('guru.video.store'), [
                'pengajaran_id' => $f['pengajaran1']->id,
                'judul'         => 'Video Tidak Valid',
                'sumber'        => 'link',
                'url_video'     => $badUrl,
            ]);
            $resBad->assertSessionHasErrors('url_video');
        }
    }

    public function test_store_mp4_saves_to_private_disk_and_switch_source_and_destroy_clean_old_file(): void
    {
        if (!Schema::hasColumn('video_pembelajaran', 'file_path')) {
            $this->markTestSkipped('Migration video_pembelajaran file_path belum dijalankan pada database test.');
        }

        Storage::fake('private');
        $f = $this->createFixture();

        $file1 = UploadedFile::fake()->create('materi_awal.mp4', 256, 'video/mp4');
        $resStore = $this->actingAs($f['guru1'])->post(route('guru.video.store'), [
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $f['pertemuan1']->id,
            'judul'               => 'Video MP4 Pertama',
            'sumber'              => 'file',
            'file_video'          => $file1,
            'is_published'        => '1',
        ]);
        $resStore->assertRedirect(route('guru.video.index', ['pengajaran_id' => $f['pengajaran1']->id]));

        $video = VideoPembelajaran::where('judul', 'Video MP4 Pertama')->firstOrFail();
        $this->assertSame('file', $video->source_type);
        $this->assertNull($video->embed_url);
        $this->assertNotNull($video->file_path);
        $this->assertStringStartsWith('video_pembelajaran/', $video->file_path);
        Storage::disk('private')->assertExists($video->file_path);

        $oldPath = $video->file_path;

        // Ganti sumber dari file ke link -> file lama harus terhapus
        $resToLink = $this->actingAs($f['guru1'])->put(route('guru.video.update', $video), [
            'pengajaran_id' => $f['pengajaran1']->id,
            'judul'         => 'Video Diubah Ke Link',
            'sumber'        => 'link',
            'url_video'     => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_published'  => '1',
        ]);
        $resToLink->assertRedirect(route('guru.video.index', ['pengajaran_id' => $f['pengajaran1']->id]));

        $video->refresh();
        $this->assertSame('link', $video->source_type);
        $this->assertNull($video->file_path);
        Storage::disk('private')->assertMissing($oldPath);

        // Ganti kembali ke file MP4 baru, lalu destroy -> file baru terhapus
        $file2 = UploadedFile::fake()->create('materi_kedua.mp4', 256, 'video/mp4');
        $this->actingAs($f['guru1'])->put(route('guru.video.update', $video), [
            'pengajaran_id' => $f['pengajaran1']->id,
            'judul'         => 'Video MP4 Kedua',
            'sumber'        => 'file',
            'file_video'    => $file2,
            'is_published'  => '1',
        ])->assertRedirect();

        $video->refresh();
        $secondPath = $video->file_path;
        Storage::disk('private')->assertExists($secondPath);

        $this->actingAs($f['guru1'])->delete(route('guru.video.destroy', $video))->assertRedirect();
        $this->assertDatabaseMissing('video_pembelajaran', ['id' => $video->id]);
        Storage::disk('private')->assertMissing($secondPath);
    }

    public function test_other_guru_cannot_modify_or_delete_video_and_foreign_pertemuan_is_rejected(): void
    {
        $f = $this->createFixture();

        $video = VideoPembelajaran::create([
            'pengajaran_id' => $f['pengajaran1']->id,
            'judul'         => 'Video Milik Guru 1',
            'url_video'     => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'urutan'        => 1,
        ]);

        // Guru 2 tidak bisa edit, update, atau hapus video milik Guru 1
        $this->actingAs($f['guru2'])->get(route('guru.video.edit', $video))->assertStatus(403);
        $this->actingAs($f['guru2'])->put(route('guru.video.update', $video), [
            'pengajaran_id' => $f['pengajaran2']->id,
            'judul'         => 'Pembajakan Video',
            'sumber'        => 'link',
            'url_video'     => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertStatus(403);
        $this->actingAs($f['guru2'])->delete(route('guru.video.destroy', $video))->assertStatus(403);

        // Guru 1 tidak bisa mengaitkan pertemuan milik pengajaran lain
        $resForeignPertemuan = $this->actingAs($f['guru1'])->post(route('guru.video.store'), [
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $f['pertemuan2']->id,
            'judul'               => 'Video Salah Pertemuan',
            'sumber'              => 'link',
            'url_video'           => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
        $resForeignPertemuan->assertSessionHasErrors('jadwal_pertemuan_id');
    }
}
