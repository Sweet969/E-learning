<?php

namespace Tests\Feature;

use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\Materi;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\HasilKuis;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardSecurityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guru_dashboard_isolates_other_guru_data_and_avoids_n_plus_1(): void
    {
        TahunAjaran::query()->update(['is_aktif' => false]);

        $ta = TahunAjaran::create([
            'nama' => '2026/2027',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_aktif' => true,
        ]);

        $guruA = User::create([
            'nip_nis' => 'GURU_SEC_A',
            'name' => 'Guru Sec A',
            'password' => Hash::make('password123'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $guruB = User::create([
            'nip_nis' => 'GURU_SEC_B',
            'name' => 'Guru Sec B',
            'password' => Hash::make('password123'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $siswa = User::create([
            'nip_nis' => 'SISWA_SEC_1',
            'name' => 'Siswa Sec 1',
            'password' => Hash::make('password123'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $kelasA = Kelas::create(['jenjang' => 'SMP', 'tingkat' => 7, 'nama' => 'A', 'tahun_ajaran_id' => $ta->id]);
        $kelasB = Kelas::create(['jenjang' => 'SMP', 'tingkat' => 8, 'nama' => 'B', 'tahun_ajaran_id' => $ta->id]);

        $mapelA = MataPelajaran::create(['kode' => 'SEC-MTK', 'nama' => 'Matematika Sec', 'tahun_ajaran_id' => $ta->id]);
        $mapelB = MataPelajaran::create(['kode' => 'SEC-IPA', 'nama' => 'IPA Sec Rahasia', 'tahun_ajaran_id' => $ta->id]);

        $pengajaranA = Pengajaran::create([
            'guru_id' => $guruA->id,
            'kelas_id' => $kelasA->id,
            'mata_pelajaran_id' => $mapelA->id,
            'tahun_ajaran_id' => $ta->id,
        ]);

        $pengajaranB = Pengajaran::create([
            'guru_id' => $guruB->id,
            'kelas_id' => $kelasB->id,
            'mata_pelajaran_id' => $mapelB->id,
            'tahun_ajaran_id' => $ta->id,
        ]);

        Materi::create(['pengajaran_id' => $pengajaranA->id, 'judul' => 'Materi Milik Guru A', 'urutan' => 1]);
        Materi::create(['pengajaran_id' => $pengajaranB->id, 'judul' => 'Materi Rahasia Guru B', 'urutan' => 1]);

        $tugasA = Tugas::create([
            'pengajaran_id' => $pengajaranA->id,
            'judul' => 'Tugas Milik Guru A',
            'deskripsi' => 'Deskripsi A',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(2),
        ]);
        $tugasB = Tugas::create([
            'pengajaran_id' => $pengajaranB->id,
            'judul' => 'Tugas Rahasia Guru B',
            'deskripsi' => 'Deskripsi B',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(2),
        ]);

        PengumpulanTugas::create([
            'tugas_id' => $tugasA->id,
            'siswa_id' => $siswa->id,
            'teks_jawaban' => 'Jawaban A',
            'submitted_at' => now(),
        ]);
        PengumpulanTugas::create([
            'tugas_id' => $tugasB->id,
            'siswa_id' => $siswa->id,
            'teks_jawaban' => 'Jawaban B',
            'submitted_at' => now(),
        ]);

        Kuis::create([
            'pengajaran_id' => $pengajaranA->id,
            'judul' => 'Kuis Milik Guru A',
            'durasi_menit' => 30,
            'max_percobaan' => 1,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
        ]);
        Kuis::create([
            'pengajaran_id' => $pengajaranB->id,
            'judul' => 'Kuis Rahasia Guru B',
            'durasi_menit' => 30,
            'max_percobaan' => 1,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
        ]);

        JadwalPertemuan::create([
            'pengajaran_id' => $pengajaranA->id,
            'pertemuan_ke' => 1,
            'tanggal' => today()->toDateString(),
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:30:00',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        DB::enableQueryLog();
        $response = $this->actingAs($guruA)->get(route('guru.dashboard'));
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk();
        $response->assertSee('Materi Milik Guru A');
        $response->assertSee('Tugas Milik Guru A');
        $response->assertSee('Kuis Milik Guru A');
        $response->assertDontSee('IPA Sec Rahasia');
        $response->assertDontSee('Materi Rahasia Guru B');
        $response->assertDontSee('Tugas Rahasia Guru B');
        $response->assertDontSee('Kuis Rahasia Guru B');
        $this->assertLessThanOrEqual(30, $queryCount);
    }

    public function test_siswa_dashboard_isolates_other_class_and_hides_unpublished_grades(): void
    {
        TahunAjaran::query()->update(['is_aktif' => false]);

        $ta = TahunAjaran::create([
            'nama' => '2026/2027',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_aktif' => true,
        ]);

        $guru = User::create([
            'nip_nis' => 'GURU_SEC_2',
            'name' => 'Guru Sec 2',
            'password' => Hash::make('password123'),
            'role' => 'guru',
            'is_active' => true,
        ]);

        $siswaA = User::create([
            'nip_nis' => 'SISWA_SEC_A',
            'name' => 'Siswa A',
            'password' => Hash::make('password123'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $siswaOther = User::create([
            'nip_nis' => 'SISWA_SEC_C',
            'name' => 'Siswa C Sebelah',
            'password' => Hash::make('password123'),
            'role' => 'siswa',
            'is_active' => true,
        ]);

        $kelasA = Kelas::create(['jenjang' => 'SMP', 'tingkat' => 7, 'nama' => 'A', 'tahun_ajaran_id' => $ta->id]);
        $kelasB = Kelas::create(['jenjang' => 'SMP', 'tingkat' => 9, 'nama' => 'Z', 'tahun_ajaran_id' => $ta->id]);

        SiswaKelas::create(['siswa_id' => $siswaA->id, 'kelas_id' => $kelasA->id, 'tahun_ajaran_id' => $ta->id]);
        SiswaKelas::create(['siswa_id' => $siswaOther->id, 'kelas_id' => $kelasB->id, 'tahun_ajaran_id' => $ta->id]);

        $mapel = MataPelajaran::create(['kode' => 'SEC-BIN', 'nama' => 'Bahasa Indonesia', 'tahun_ajaran_id' => $ta->id]);
        $pengajaranA = Pengajaran::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelasA->id,
            'mata_pelajaran_id' => $mapel->id,
            'tahun_ajaran_id' => $ta->id,
        ]);
        $pengajaranB = Pengajaran::create([
            'guru_id' => $guru->id,
            'kelas_id' => $kelasB->id,
            'mata_pelajaran_id' => $mapel->id,
            'tahun_ajaran_id' => $ta->id,
        ]);

        Materi::create(['pengajaran_id' => $pengajaranA->id, 'judul' => 'Materi Kelas A', 'urutan' => 1]);
        Materi::create(['pengajaran_id' => $pengajaranB->id, 'judul' => 'Materi Kelas Z Bocor', 'urutan' => 1]);

        $tugasPub = Tugas::create([
            'pengajaran_id' => $pengajaranA->id,
            'judul' => 'Tugas Nilai Terpublikasi',
            'deskripsi' => 'Deskripsi pub',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(3),
            'is_nilai_published' => true,
        ]);
        PengumpulanTugas::create([
            'tugas_id' => $tugasPub->id,
            'siswa_id' => $siswaA->id,
            'teks_jawaban' => 'OK',
            'nilai' => 88,
            'submitted_at' => now(),
        ]);

        $tugasDraft = Tugas::create([
            'pengajaran_id' => $pengajaranA->id,
            'judul' => 'Tugas Nilai Belum Publish',
            'deskripsi' => 'Deskripsi draft',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(3),
            'is_nilai_published' => false,
        ]);
        PengumpulanTugas::create([
            'tugas_id' => $tugasDraft->id,
            'siswa_id' => $siswaA->id,
            'teks_jawaban' => 'OK',
            'nilai' => 77.5,
            'submitted_at' => now(),
        ]);

        $kuisDraft = Kuis::create([
            'pengajaran_id' => $pengajaranA->id,
            'judul' => 'Kuis Nilai Draft',
            'durasi_menit' => 20,
            'max_percobaan' => 1,
            'waktu_mulai' => now()->subDay(),
            'waktu_selesai' => now()->subHour(),
            'is_nilai_published' => false,
        ]);
        HasilKuis::create([
            'kuis_id' => $kuisDraft->id,
            'siswa_id' => $siswaA->id,
            'percobaan_ke' => 1,
            'nilai' => 64.25,
            'mulai_at' => now()->subHours(2),
            'selesai_at' => now()->subHours(2)->addMinutes(10),
        ]);

        $kuisPub = Kuis::create([
            'pengajaran_id' => $pengajaranA->id,
            'judul' => 'Kuis Nilai Publik',
            'durasi_menit' => 20,
            'max_percobaan' => 1,
            'waktu_mulai' => now()->subDay(),
            'waktu_selesai' => now()->subHour(),
            'is_nilai_published' => true,
        ]);
        HasilKuis::create([
            'kuis_id' => $kuisPub->id,
            'siswa_id' => $siswaA->id,
            'percobaan_ke' => 1,
            'nilai' => 92,
            'mulai_at' => now()->subHours(3),
            'selesai_at' => now()->subHours(3)->addMinutes(10),
        ]);

        $response = $this->actingAs($siswaA)->get(route('siswa.dashboard'));

        $response->assertOk();
        $response->assertSee('Materi Kelas A');
        $response->assertSee('Nilai: 88');
        $response->assertSee('Nilai: 92');
        $response->assertDontSee('Materi Kelas Z Bocor');
        $response->assertDontSee('Nilai: 77.5');
        $response->assertDontSee('Nilai: 64.25');
        $response->assertViewHas('nilaiTerbaru', fn ($col) =>
            $col->pluck('judul')->contains('Tugas Nilai Terpublikasi')
            && $col->pluck('judul')->contains('Kuis Nilai Publik')
            && $col->pluck('judul')->doesntContain('Tugas Nilai Belum Publish')
            && $col->pluck('judul')->doesntContain('Kuis Nilai Draft')
        );
    }
}
