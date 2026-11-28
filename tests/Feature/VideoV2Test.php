<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\VideoPembelajaran;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoV2Test extends TestCase
{
    use DatabaseTransactions;

    private function createFixture(): array
    {
        TahunAjaran::query()->update(['is_aktif' => false]);

        $taAktif = TahunAjaran::create([
            'nama'            => '2026/2027',
            'semester'        => 'ganjil',
            'tanggal_mulai'   => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_aktif'        => true,
        ]);

        $taLama = TahunAjaran::create([
            'nama'            => '2025/2026',
            'semester'        => 'genap',
            'tanggal_mulai'   => '2026-01-01',
            'tanggal_selesai' => '2026-06-30',
            'is_aktif'        => false,
        ]);

        $guru = User::create([
            'nip_nis'   => 'GURU_V2_1',
            'name'      => 'Guru V2',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $guruLain = User::create([
            'nip_nis'   => 'GURU_V2_2',
            'name'      => 'Guru V2 Lain',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $siswaA = User::create([
            'nip_nis'   => 'SISWA_V2_A',
            'name'      => 'Siswa V2 A',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $siswaB = User::create([
            'nip_nis'   => 'SISWA_V2_B',
            'name'      => 'Siswa V2 B',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $kelasA = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-V2A', 'tahun_ajaran_id' => $taAktif->id]);
        $kelasB = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-V2B', 'tahun_ajaran_id' => $taAktif->id]);
        $kelasLama = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-V2A', 'tahun_ajaran_id' => $taLama->id]);

        SiswaKelas::create(['tahun_ajaran_id' => $taAktif->id, 'kelas_id' => $kelasA->id, 'siswa_id' => $siswaA->id]);
        SiswaKelas::create(['tahun_ajaran_id' => $taAktif->id, 'kelas_id' => $kelasB->id, 'siswa_id' => $siswaB->id]);

        $mapel = MataPelajaran::create(['tahun_ajaran_id' => $taAktif->id, 'kode' => 'V2-1', 'nama' => 'Biologi V2']);
        $mapelLama = MataPelajaran::create(['tahun_ajaran_id' => $taLama->id, 'kode' => 'V2-L', 'nama' => 'Biologi Lama']);

        $pengajaranA = Pengajaran::create([
            'tahun_ajaran_id'   => $taAktif->id,
            'kelas_id'          => $kelasA->id,
            'guru_id'           => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        $pengajaranB = Pengajaran::create([
            'tahun_ajaran_id'   => $taAktif->id,
            'kelas_id'          => $kelasB->id,
            'guru_id'           => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        $pengajaranTaLama = Pengajaran::create([
            'tahun_ajaran_id'   => $taLama->id,
            'kelas_id'          => $kelasLama->id,
            'guru_id'           => $guru->id,
            'mata_pelajaran_id' => $mapelLama->id,
        ]);

        return compact('guru', 'guruLain', 'siswaA', 'siswaB', 'pengajaranA', 'pengajaranB', 'pengajaranTaLama');
    }

    public function test_siswa_index_only_shows_published_videos_from_own_class_and_active_year(): void
    {
        $f = $this->createFixture();

        VideoPembelajaran::create([
            'pengajaran_id' => $f['pengajaranA']->id,
            'judul'         => 'Video Kelas A Terbit',
            'url_video'     => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_published'  => true,
            'urutan'        => 1,
        ]);

        VideoPembelajaran::create([
            'pengajaran_id' => $f['pengajaranA']->id,
            'judul'         => 'Video Kelas A Draft',
            'url_video'     => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_published'  => false,
            'urutan'        => 2,
        ]);

        VideoPembelajaran::create([
            'pengajaran_id' => $f['pengajaranB']->id,
            'judul'         => 'Video Kelas B Terbit',
            'url_video'     => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_published'  => true,
            'urutan'        => 1,
        ]);

        VideoPembelajaran::create([
            'pengajaran_id' => $f['pengajaranTaLama']->id,
            'judul'         => 'Video Tahun Lama',
            'url_video'     => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_published'  => true,
            'urutan'        => 1,
        ]);

        $response = $this->actingAs($f['siswaA'])->get(route('siswa.video.index'));

        $response->assertOk();
        $response->assertSee('Video Kelas A Terbit');
        $response->assertDontSee('Video Kelas A Draft');
        $response->assertDontSee('Video Kelas B Terbit');
        $response->assertDontSee('Video Tahun Lama');
    }

    public function test_non_whitelisted_url_is_not_rendered_as_iframe(): void
    {
        $f = $this->createFixture();

        VideoPembelajaran::create([
            'pengajaran_id' => $f['pengajaranA']->id,
            'judul'         => 'Video Domain Asing',
            'url_video'     => 'https://evil.example.com/embed/abc',
            'is_published'  => true,
            'urutan'        => 1,
        ]);

        $response = $this->actingAs($f['siswaA'])->get(route('siswa.video.index'));

        $response->assertOk();
        $response->assertSee('Video Domain Asing');
        $response->assertSee('Sumber video tidak valid atau belum tersedia.');
        $response->assertDontSee('evil.example.com', false);
    }

    public function test_stream_mp4_authorization_and_http_range_206(): void
    {
        Storage::fake('private');
        $f = $this->createFixture();

        $path = 'video_pembelajaran/sample_range_test.mp4';
        Storage::disk('private')->put($path, str_repeat('0123456789', 50)); // 500 bytes

        $videoPublished = VideoPembelajaran::create([
            'pengajaran_id'     => $f['pengajaranA']->id,
            'judul'             => 'Video MP4 Terbit',
            'file_path'         => $path,
            'original_filename' => 'sample.mp4',
            'is_published'      => true,
            'urutan'            => 1,
        ]);

        $videoUnpublished = VideoPembelajaran::create([
            'pengajaran_id'     => $f['pengajaranA']->id,
            'judul'             => 'Video MP4 Belum Terbit',
            'file_path'         => $path,
            'original_filename' => 'draft.mp4',
            'is_published'      => false,
            'urutan'            => 2,
        ]);

        // Siswa kelas lain ditolak (403)
        $this->actingAs($f['siswaB'])
            ->get(route('siswa.video.stream', $videoPublished))
            ->assertStatus(403);

        // Video belum terbit ditolak (403)
        $this->actingAs($f['siswaA'])
            ->get(route('siswa.video.stream', $videoUnpublished))
            ->assertStatus(403);

        // Siswa berhak mendapat 200 beserta header keamanan
        $resFull = $this->actingAs($f['siswaA'])
            ->get(route('siswa.video.stream', $videoPublished));
        $resFull->assertStatus(200);
        $this->assertSame('video/mp4', $resFull->headers->get('Content-Type'));
        $this->assertSame('nosniff', $resFull->headers->get('X-Content-Type-Options'));

        // Request HTTP Range menghasilkan 206 Partial Content
        $resRange = $this->actingAs($f['siswaA'])
            ->withHeaders(['Range' => 'bytes=0-99'])
            ->get(route('siswa.video.stream', $videoPublished));
        $resRange->assertStatus(206);
        $this->assertSame('bytes 0-99/500', $resRange->headers->get('Content-Range'));

        // Guru pemilik boleh preview (reset Range header agar tidak terbawa dari request sebelumnya), guru lain ditolak
        $this->flushHeaders();
        $this->actingAs($f['guru'])
            ->get(route('guru.video.stream', $videoPublished))
            ->assertStatus(200);
        $this->actingAs($f['guruLain'])
            ->get(route('guru.video.stream', $videoPublished))
            ->assertStatus(403);
    }
}
