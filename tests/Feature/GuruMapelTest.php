<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use App\Models\VideoPembelajaran;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GuruMapelTest extends TestCase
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

        $admin = User::create([
            'nip_nis'   => 'ADMIN_GM',
            'name'      => 'Admin GM',
            'password'  => Hash::make('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $guruA = User::create([
            'nip_nis'   => 'GURU_GM_A',
            'name'      => 'Guru GM A',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $guruB = User::create([
            'nip_nis'   => 'GURU_GM_B',
            'name'      => 'Guru GM B',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $siswa1 = User::create([
            'nip_nis'   => 'SISWA_GM_1',
            'name'      => 'Siswa GM 1',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $siswa2 = User::create([
            'nip_nis'   => 'SISWA_GM_2',
            'name'      => 'Siswa GM 2',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $kelasA = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-GMA', 'tahun_ajaran_id' => $taAktif->id]);
        $kelasLama = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-GMA', 'tahun_ajaran_id' => $taLama->id]);

        SiswaKelas::create(['tahun_ajaran_id' => $taAktif->id, 'kelas_id' => $kelasA->id, 'siswa_id' => $siswa1->id]);
        SiswaKelas::create(['tahun_ajaran_id' => $taAktif->id, 'kelas_id' => $kelasA->id, 'siswa_id' => $siswa2->id]);

        $mapelA = MataPelajaran::create(['tahun_ajaran_id' => $taAktif->id, 'kode' => 'GMA', 'nama' => 'Matematika Guru']);
        $mapelB = MataPelajaran::create(['tahun_ajaran_id' => $taAktif->id, 'kode' => 'GMB', 'nama' => 'Fisika Guru Lain']);
        $mapelLama = MataPelajaran::create(['tahun_ajaran_id' => $taLama->id, 'kode' => 'GML', 'nama' => 'Mapel Tahun Lama']);

        $pengajaranA = Pengajaran::create([
            'tahun_ajaran_id'   => $taAktif->id,
            'kelas_id'          => $kelasA->id,
            'guru_id'           => $guruA->id,
            'mata_pelajaran_id' => $mapelA->id,
        ]);

        $pengajaranB = Pengajaran::create([
            'tahun_ajaran_id'   => $taAktif->id,
            'kelas_id'          => $kelasA->id,
            'guru_id'           => $guruB->id,
            'mata_pelajaran_id' => $mapelB->id,
        ]);

        $pengajaranLama = Pengajaran::create([
            'tahun_ajaran_id'   => $taLama->id,
            'kelas_id'          => $kelasLama->id,
            'guru_id'           => $guruA->id,
            'mata_pelajaran_id' => $mapelLama->id,
        ]);

        $pertemuanSelesai = JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranA->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => now()->subDays(2)->toDateString(),
            'jam_mulai'         => '07:30:00',
            'jam_selesai'       => '09:00:00',
            'topik'             => 'Topik Selesai Guru',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        $pertemuanAkanDatang = JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranA->id,
            'pertemuan_ke'      => 2,
            'tanggal'           => now()->addDays(2)->toDateString(),
            'jam_mulai'         => '07:30:00',
            'jam_selesai'       => '09:00:00',
            'topik'             => 'Topik Akan Datang Guru',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranA->id,
            'pertemuan_ke'      => 3,
            'tanggal'           => now()->addDays(4)->toDateString(),
            'jam_mulai'         => '07:30:00',
            'jam_selesai'       => '09:00:00',
            'topik'             => 'Topik Draft Tersembunyi Guru',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]);

        Absensi::create([
            'jadwal_pertemuan_id' => $pertemuanSelesai->id,
            'siswa_id'            => $siswa1->id,
            'status'              => 'hadir',
        ]);

        Materi::create([
            'pengajaran_id'       => $pengajaranA->id,
            'jadwal_pertemuan_id' => $pertemuanAkanDatang->id,
            'judul'               => 'Materi Terbit Guru',
            'urutan'              => 1,
            'is_published'        => true,
        ]);

        Materi::create([
            'pengajaran_id'       => $pengajaranA->id,
            'jadwal_pertemuan_id' => $pertemuanAkanDatang->id,
            'judul'               => 'Materi Draft Guru',
            'urutan'              => 2,
            'is_published'        => false,
        ]);

        VideoPembelajaran::create([
            'pengajaran_id'       => $pengajaranA->id,
            'jadwal_pertemuan_id' => $pertemuanAkanDatang->id,
            'judul'               => 'Video Pengantar Guru',
            'url_video'           => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'urutan'              => 1,
            'is_published'        => true,
        ]);

        $tugas = Tugas::create([
            'pengajaran_id'       => $pengajaranA->id,
            'jadwal_pertemuan_id' => $pertemuanAkanDatang->id,
            'judul'               => 'Tugas Pertemuan 2 Guru',
            'deskripsi'           => 'Kerjakan soal',
            'tipe_pengumpulan'    => 'teks',
            'batas_pengumpulan'   => now()->addDays(3),
            'is_nilai_published'  => false,
        ]);

        PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $siswa1->id,
            'teks_jawaban' => 'Jawaban siswa 1',
            'submitted_at' => now(),
            'nilai'        => null,
        ]);

        Kuis::create([
            'pengajaran_id'       => $pengajaranA->id,
            'jadwal_pertemuan_id' => $pertemuanAkanDatang->id,
            'judul'               => 'Kuis Aktif Guru',
            'durasi_menit'        => 30,
            'max_percobaan'       => 1,
            'waktu_mulai'         => now()->subHour(),
            'waktu_selesai'       => now()->addHours(2),
            'is_nilai_published'  => false,
        ]);

        return compact('admin', 'guruA', 'guruB', 'siswa1', 'pengajaranA', 'pengajaranB', 'pengajaranLama');
    }

    public function test_guru_jadwal_index_shows_own_active_subjects_summary_and_bounded_queries(): void
    {
        $f = $this->createFixture();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($f['guruA'])->get(route('guru.jadwal.index'));
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk();
        $response->assertSee('Kelas & Mata Pelajaran Saya');
        $response->assertSee('Matematika Guru');
        $response->assertSee('2 Siswa');
        $response->assertSee('1/2');
        $response->assertSee('1 Perlu Dinilai');
        $response->assertDontSee('Fisika Guru Lain');
        $response->assertDontSee('Mapel Tahun Lama');

        $this->assertLessThanOrEqual(30, $queryCount, "Query count terlalu tinggi pada guru.jadwal.index: {$queryCount}");
    }

    public function test_legacy_guru_mapel_index_url_redirects_to_merged_schedule_page(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['guruA'])->get(route('guru.mapel.index'))->assertRedirect(route('guru.jadwal.index'));
    }

    public function test_guru_mapel_show_displays_confirmed_meetings_summary_and_bounded_queries(): void
    {
        $f = $this->createFixture();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->actingAs($f['guruA'])->get(route('guru.mapel.show', $f['pengajaranA']));
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk();
        $response->assertSee('Matematika Guru');
        $response->assertSee('2 Siswa');
        $response->assertSee('1 Pengumpulan');
        $response->assertSee('1 Kuis');
        $response->assertSee('Topik Selesai Guru');
        $response->assertSee('Topik Akan Datang Guru');
        $response->assertDontSee('Topik Draft Tersembunyi Guru');
        $response->assertSee('Materi Terbit Guru');
        $response->assertSee('Materi Draft Guru');
        $response->assertSee('Video Pengantar Guru');
        $response->assertSee('Tugas Pertemuan 2 Guru');
        $response->assertSee('1/2');
        $response->assertSee('Kuis Aktif Guru');
        $response->assertSee('Isi Absensi');
        $response->assertSee('Penilaian');

        $this->assertLessThanOrEqual(20, $queryCount, "Query count terlalu tinggi pada guru.mapel.show: {$queryCount}");
    }

    public function test_authorization_blocks_other_guru_inactive_year_siswa_and_admin(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['guruB'])->get(route('guru.mapel.show', $f['pengajaranA']))->assertStatus(403);
        $this->actingAs($f['guruA'])->get(route('guru.mapel.show', $f['pengajaranLama']))->assertStatus(403);

        $this->actingAs($f['siswa1'])->get(route('guru.mapel.index'))->assertStatus(403);
        $this->actingAs($f['siswa1'])->get(route('guru.mapel.show', $f['pengajaranA']))->assertStatus(403);

        $this->actingAs($f['admin'])->get(route('guru.mapel.index'))->assertStatus(403);
        $this->actingAs($f['admin'])->get(route('guru.mapel.show', $f['pengajaranA']))->assertStatus(403);
    }
}
