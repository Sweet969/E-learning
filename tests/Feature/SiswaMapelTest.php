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
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SiswaMapelTest extends TestCase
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

        $guruA = User::create([
            'nip_nis'   => 'GURU_MAPEL_A',
            'name'      => 'Guru Mapel A',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $siswaA = User::create([
            'nip_nis'   => 'SISWA_MAPEL_A',
            'name'      => 'Siswa Mapel A',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $kelasA = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-A', 'tahun_ajaran_id' => $ta->id]);
        $kelasB = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-B', 'tahun_ajaran_id' => $ta->id]);

        SiswaKelas::create(['tahun_ajaran_id' => $ta->id, 'kelas_id' => $kelasA->id, 'siswa_id' => $siswaA->id]);

        $mapelA = MataPelajaran::create(['tahun_ajaran_id' => $ta->id, 'kode' => 'MPL-A', 'nama' => 'Matematika Ruang']);
        $mapelB = MataPelajaran::create(['tahun_ajaran_id' => $ta->id, 'kode' => 'MPL-B', 'nama' => 'Fisika Kelas Sebelah']);

        $pengajaranA = Pengajaran::create([
            'tahun_ajaran_id'   => $ta->id,
            'kelas_id'          => $kelasA->id,
            'guru_id'           => $guruA->id,
            'mata_pelajaran_id' => $mapelA->id,
        ]);

        $pengajaranB = Pengajaran::create([
            'tahun_ajaran_id'   => $ta->id,
            'kelas_id'          => $kelasB->id,
            'guru_id'           => $guruA->id,
            'mata_pelajaran_id' => $mapelB->id,
        ]);

        $pertemuanSelesai = JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranA->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => now()->subDays(2)->toDateString(),
            'jam_mulai'         => '07:30:00',
            'jam_selesai'       => '09:00:00',
            'topik'             => 'Pertemuan Lampau Terkonfirmasi',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        $pertemuanAkanDatang = JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranA->id,
            'pertemuan_ke'      => 2,
            'tanggal'           => now()->addDays(2)->toDateString(),
            'jam_mulai'         => '07:30:00',
            'jam_selesai'       => '09:00:00',
            'topik'             => 'Pertemuan Mendatang Terkonfirmasi',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaranA->id,
            'pertemuan_ke'      => 3,
            'tanggal'           => now()->addDays(5)->toDateString(),
            'jam_mulai'         => '07:30:00',
            'jam_selesai'       => '09:00:00',
            'topik'             => 'Pertemuan Draft Tersembunyi',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DRAFT,
        ]);

        Absensi::create([
            'jadwal_pertemuan_id' => $pertemuanSelesai->id,
            'siswa_id'            => $siswaA->id,
            'status'              => Absensi::STATUS_HADIR,
        ]);

        Materi::create([
            'pengajaran_id' => $pengajaranA->id,
            'judul'         => 'Materi Umum Eksponen',
            'deskripsi'     => 'Konten umum tanpa pertemuan',
            'urutan'        => 1,
        ]);

        Tugas::create([
            'pengajaran_id'      => $pengajaranA->id,
            'judul'              => 'Tugas Aktif Ruang Mapel',
            'deskripsi'          => 'Deskripsi tugas',
            'tipe_pengumpulan'   => 'teks',
            'batas_pengumpulan'  => now()->addDays(3),
            'is_nilai_published' => false,
        ]);

        Kuis::create([
            'pengajaran_id'      => $pengajaranA->id,
            'judul'              => 'Kuis Ruang Mapel',
            'durasi_menit'       => 20,
            'max_percobaan'      => 1,
            'waktu_mulai'        => now()->subHour(),
            'waktu_selesai'      => now()->addDays(2),
            'is_nilai_published' => false,
        ]);

        return compact('guruA', 'siswaA', 'pengajaranA', 'pengajaranB', 'pertemuanSelesai', 'pertemuanAkanDatang');
    }

    public function test_siswa_mapel_index_shows_own_subjects_progress_and_pending_tasks(): void
    {
        $f = $this->createFixture();

        $response = $this->actingAs($f['siswaA'])->get(route('siswa.mapel.index'));

        $response->assertOk();
        $response->assertSee('Mapel Saya');
        $response->assertSee('Matematika Ruang');
        $response->assertSee('Guru Mapel A');
        $response->assertSee('1/2');
        $response->assertSee('1 Tugas');
        $response->assertDontSee('Fisika Kelas Sebelah');
    }

    public function test_siswa_mapel_show_displays_confirmed_meetings_and_hides_draft_meetings(): void
    {
        $f = $this->createFixture();

        if (Schema::hasColumn('materi', 'jadwal_pertemuan_id') && Schema::hasColumn('materi', 'is_published')) {
            Materi::create([
                'pengajaran_id'       => $f['pengajaranA']->id,
                'jadwal_pertemuan_id' => $f['pertemuanAkanDatang']->id,
                'judul'               => 'Materi Draft Tersembunyi',
                'urutan'              => 2,
                'is_published'        => false,
            ]);
            Materi::create([
                'pengajaran_id'       => $f['pengajaranA']->id,
                'jadwal_pertemuan_id' => $f['pertemuanAkanDatang']->id,
                'judul'               => 'Materi Terbit Pertemuan 2',
                'urutan'              => 1,
                'is_published'        => true,
            ]);
        }

        $response = $this->actingAs($f['siswaA'])->get(route('siswa.mapel.show', $f['pengajaranA']));

        $response->assertOk();
        $response->assertSee('Matematika Ruang');
        $response->assertSee('Materi Umum Eksponen');
        $response->assertSee('Tugas Aktif Ruang Mapel');
        $response->assertSee('Kuis Ruang Mapel');
        $response->assertSee('Pertemuan Lampau Terkonfirmasi');
        $response->assertSee('Pertemuan Mendatang Terkonfirmasi');
        $response->assertDontSee('Pertemuan Draft Tersembunyi');

        if (Schema::hasColumn('materi', 'is_published')) {
            $response->assertSee('Materi Terbit Pertemuan 2');
            $response->assertDontSee('Materi Draft Tersembunyi');
        }
    }

    public function test_siswa_cannot_access_other_class_mapel_room(): void
    {
        $f = $this->createFixture();

        $response = $this->actingAs($f['siswaA'])->get(route('siswa.mapel.show', $f['pengajaranB']));

        $response->assertStatus(403);
    }

    public function test_guru_cannot_access_siswa_mapel_routes(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['guruA'])->get(route('siswa.mapel.index'))->assertStatus(403);
        $this->actingAs($f['guruA'])->get(route('siswa.mapel.show', $f['pengajaranA']))->assertStatus(403);
    }

    public function test_siswa_mapel_show_hides_unpublished_task_grade_and_feedback(): void
    {
        $f = $this->createFixture();
        $tugas = Tugas::where('pengajaran_id', $f['pengajaranA']->id)->firstOrFail();

        PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $f['siswaA']->id,
            'teks_jawaban' => 'Jawaban saya',
            'nilai'        => 85,
            'catatan_guru' => 'Catatan rahasia belum terbit',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($f['siswaA'])->get(route('siswa.mapel.show', $f['pengajaranA']));

        $response->assertOk();
        $response->assertSee('Dikumpulkan, menunggu penilaian');
        $response->assertSee('Belum ada nilai dipublikasikan');
        $response->assertDontSee('Catatan rahasia belum terbit');
        $response->assertDontSee('Nilai: 85');
    }

    public function test_siswa_mapel_show_displays_published_task_grade_feedback_and_average(): void
    {
        $f = $this->createFixture();
        $tugas = Tugas::where('pengajaran_id', $f['pengajaranA']->id)->firstOrFail();
        $tugas->update(['is_nilai_published' => true]);

        PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $f['siswaA']->id,
            'teks_jawaban' => 'Jawaban rapi',
            'nilai'        => 92,
            'catatan_guru' => 'Pekerjaan sangat rapi',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($f['siswaA'])->get(route('siswa.mapel.show', $f['pengajaranA']));

        $response->assertOk();
        $response->assertSee('Dinilai');
        $response->assertSee('Nilai: 92');
        $response->assertSee('Pekerjaan sangat rapi');
        $response->assertSee('1 dinilai');
    }

    public function test_siswa_mapel_show_only_shows_own_submission_and_grade(): void
    {
        $f = $this->createFixture();
        $tugas = Tugas::where('pengajaran_id', $f['pengajaranA']->id)->firstOrFail();
        $tugas->update(['is_nilai_published' => true]);

        $siswaLain = User::create([
            'nip_nis'   => 'SISWA_MAPEL_B',
            'name'      => 'Siswa Sekelas Lain',
            'password'  => Hash::make('password123'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        SiswaKelas::create([
            'siswa_id'        => $siswaLain->id,
            'kelas_id'        => $f['pengajaranA']->kelas_id,
            'tahun_ajaran_id' => $f['pengajaranA']->tahun_ajaran_id,
        ]);

        PengumpulanTugas::create([
            'tugas_id'     => $tugas->id,
            'siswa_id'     => $siswaLain->id,
            'teks_jawaban' => 'Jawaban siswa lain',
            'nilai'        => 99,
            'catatan_guru' => 'Milik siswa lain',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($f['siswaA'])->get(route('siswa.mapel.show', $f['pengajaranA']));

        $response->assertOk();
        $response->assertSee('Belum dikumpulkan');
        $response->assertDontSee('Nilai: 99');
        $response->assertDontSee('Milik siswa lain');
    }
}
