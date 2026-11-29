<?php

namespace Tests\Feature;

use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\PilihanJawaban;
use App\Models\SiswaKelas;
use App\Models\SoalKuis;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\KuisService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KuisCbt3ATest extends TestCase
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

        $guru = User::create([
            'nip_nis'   => 'GURU_3A',
            'name'      => 'Guru CBT 3A',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $siswa1 = User::create([
            'nip_nis'   => 'SISWA_3A_1',
            'name'      => 'Siswa CBT 1',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $siswa2 = User::create([
            'nip_nis'   => 'SISWA_3A_2',
            'name'      => 'Siswa CBT 2',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $kelas = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-3A', 'tahun_ajaran_id' => $ta->id]);
        SiswaKelas::create(['tahun_ajaran_id' => $ta->id, 'kelas_id' => $kelas->id, 'siswa_id' => $siswa1->id]);
        SiswaKelas::create(['tahun_ajaran_id' => $ta->id, 'kelas_id' => $kelas->id, 'siswa_id' => $siswa2->id]);

        $mapel = MataPelajaran::create(['tahun_ajaran_id' => $ta->id, 'kode' => 'CBT-3A', 'nama' => 'Ujian CBT 3A']);
        $pengajaran = Pengajaran::create([
            'tahun_ajaran_id'   => $ta->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        $kuis = Kuis::create([
            'pengajaran_id'      => $pengajaran->id,
            'judul'              => 'Kuis Stabilitas 3A',
            'durasi_menit'       => 10,
            'max_percobaan'      => 1,
            'waktu_mulai'        => now()->subMinutes(5),
            'waktu_selesai'      => now()->addMinutes(30),
            'is_nilai_published' => false,
        ]);

        $soalPg = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Berapa 2 + 2?',
            'tipe'       => 'pilihan_ganda',
            'urutan'     => 1,
            'poin'       => 50,
        ]);

        $pilihanBenar = PilihanJawaban::create(['soal_id' => $soalPg->id, 'teks' => '4', 'is_benar' => true]);
        $pilihanSalah = PilihanJawaban::create(['soal_id' => $soalPg->id, 'teks' => '5', 'is_benar' => false]);

        $soalIsian = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => 'Jelaskan singkat hukum Newton 1',
            'tipe'       => 'isian',
            'urutan'     => 2,
            'poin'       => 50,
        ]);

        return compact('guru', 'siswa1', 'siswa2', 'kuis', 'soalPg', 'pilihanBenar', 'pilihanSalah', 'soalIsian');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_submit_after_deadline_rejects_browser_answers_and_uses_autosaved_answers(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-01 10:00:00', 'Asia/Jakarta'));
        $f = $this->createFixture();

        $hasil = HasilKuis::create([
            'kuis_id'      => $f['kuis']->id,
            'siswa_id'     => $f['siswa1']->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now(),
        ]);

        // Autosave pilihan SALAH sebelum waktu habis
        $this->actingAs($f['siswa1'])->postJson(route('siswa.kuis.autosave', [$f['kuis'], $hasil]), [
            'soal_id'    => $f['soalPg']->id,
            'pilihan_id' => $f['pilihanSalah']->id,
        ])->assertOk();

        // Lompat ke 20 detik setelah batas 10 menit (melewati toleransi 15 detik)
        Carbon::setTestNow(Carbon::parse('2026-10-01 10:10:20', 'Asia/Jakarta'));

        // Browser mencoba mengirim jawaban BENAR setelah lewat batas -> harus DITOLAK, pakai autosave SALAH
        $res = $this->actingAs($f['siswa1'])->post(route('siswa.kuis.submit', [$f['kuis'], $hasil]), [
            'jawaban' => [
                $f['soalPg']->id => $f['pilihanBenar']->id,
            ],
        ]);

        $res->assertRedirect(route('siswa.kuis.selesai', [$f['kuis'], $hasil]));
        $res->assertSessionHas('warning');

        $hasil->refresh();
        $this->assertNotNull($hasil->selesai_at);
        $savedPg = JawabanKuis::where('hasil_kuis_id', $hasil->id)->where('soal_id', $f['soalPg']->id)->firstOrFail();
        $this->assertSame($f['pilihanSalah']->id, $savedPg->pilihan_id);
        $this->assertFalse($savedPg->is_benar);
    }

    public function test_submit_within_15_second_grace_period_is_accepted(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-01 10:00:00', 'Asia/Jakarta'));
        $f = $this->createFixture();

        $hasil = HasilKuis::create([
            'kuis_id'      => $f['kuis']->id,
            'siswa_id'     => $f['siswa1']->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now(),
        ]);

        // 10 detik setelah durasi 10 menit (masih dalam toleransi 15 detik)
        Carbon::setTestNow(Carbon::parse('2026-10-01 10:10:10', 'Asia/Jakarta'));

        $res = $this->actingAs($f['siswa1'])->post(route('siswa.kuis.submit', [$f['kuis'], $hasil]), [
            'jawaban' => [
                $f['soalPg']->id => $f['pilihanBenar']->id,
            ],
        ]);

        $res->assertRedirect(route('siswa.kuis.selesai', [$f['kuis'], $hasil]));
        $res->assertSessionHas('success');

        $savedPg = JawabanKuis::where('hasil_kuis_id', $hasil->id)->where('soal_id', $f['soalPg']->id)->firstOrFail();
        $this->assertSame($f['pilihanBenar']->id, $savedPg->pilihan_id);
        $this->assertTrue($savedPg->is_benar);
    }

    public function test_autosave_authorization_expiry_finished_and_refresh_recovery(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-01 10:00:00', 'Asia/Jakarta'));
        $f = $this->createFixture();

        $hasil = HasilKuis::create([
            'kuis_id'      => $f['kuis']->id,
            'siswa_id'     => $f['siswa1']->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now(),
        ]);

        // Siswa lain ditolak (403)
        $this->actingAs($f['siswa2'])->postJson(route('siswa.kuis.autosave', [$f['kuis'], $hasil]), [
            'soal_id'    => $f['soalPg']->id,
            'pilihan_id' => $f['pilihanBenar']->id,
        ])->assertStatus(403);

        // Autosave PG & Isian oleh pemilik sesi
        $resPg = $this->actingAs($f['siswa1'])->postJson(route('siswa.kuis.autosave', [$f['kuis'], $hasil]), [
            'soal_id'    => $f['soalPg']->id,
            'pilihan_id' => $f['pilihanBenar']->id,
        ]);
        $resPg->assertOk()->assertJson(['ok' => true, 'soal_id' => $f['soalPg']->id]);
        $resPg->assertDontSee('is_benar');
        $resPg->assertDontSee('poin_diperoleh');

        $this->actingAs($f['siswa1'])->postJson(route('siswa.kuis.autosave', [$f['kuis'], $hasil]), [
            'soal_id'      => $f['soalIsian']->id,
            'teks_jawaban' => 'Benda diam tetap diam',
        ])->assertOk();

        // Refresh halaman kerjakan: jawaban tersimpan dipulihkan & kunci jawaban tidak bocor
        $resKerjakan = $this->actingAs($f['siswa1'])->get(route('siswa.kuis.kerjakan', [$f['kuis'], $hasil]));
        $resKerjakan->assertOk();
        $resKerjakan->assertSee('Benda diam tetap diam');
        $resKerjakan->assertSee('checked', false);
        $resKerjakan->assertDontSee('is_benar');

        // Lewat waktu -> autosave ditolak (422)
        Carbon::setTestNow(Carbon::parse('2026-10-01 10:10:20', 'Asia/Jakarta'));
        $this->actingAs($f['siswa1'])->postJson(route('siswa.kuis.autosave', [$f['kuis'], $hasil]), [
            'soal_id'    => $f['soalPg']->id,
            'pilihan_id' => $f['pilihanSalah']->id,
        ])->assertStatus(422);

        // Sesi selesai -> autosave ditolak (409)
        $hasil->update(['selesai_at' => now()]);
        $this->actingAs($f['siswa1'])->postJson(route('siswa.kuis.autosave', [$f['kuis'], $hasil]), [
            'soal_id'    => $f['soalPg']->id,
            'pilihan_id' => $f['pilihanSalah']->id,
        ])->assertStatus(409);
    }

    public function test_pilihan_jawaban_hides_is_benar_in_json_and_prevents_double_submit(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-01 10:00:00', 'Asia/Jakarta'));
        $f = $this->createFixture();

        // PilihanJawaban JSON serialization menyembunyikan is_benar
        $jsonArr = $f['pilihanBenar']->toArray();
        $this->assertArrayNotHasKey('is_benar', $jsonArr);

        $hasil = HasilKuis::create([
            'kuis_id'      => $f['kuis']->id,
            'siswa_id'     => $f['siswa1']->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now(),
        ]);

        // Submit pertama dengan jawaban benar
        $this->actingAs($f['siswa1'])->post(route('siswa.kuis.submit', [$f['kuis'], $hasil]), [
            'jawaban' => [$f['soalPg']->id => $f['pilihanBenar']->id],
        ])->assertRedirect();

        $firstFinishedAt = $hasil->fresh()->selesai_at;

        // Simulasi submit ganda / race request kedua dengan jawaban salah -> harus diabaikan (idempoten)
        Carbon::setTestNow(Carbon::parse('2026-10-01 10:01:00', 'Asia/Jakarta'));
        app(KuisService::class)->autoScore($hasil, [
            $f['soalPg']->id => $f['pilihanSalah']->id,
        ]);

        $savedPg = JawabanKuis::where('hasil_kuis_id', $hasil->id)->where('soal_id', $f['soalPg']->id)->firstOrFail();
        $this->assertSame($f['pilihanBenar']->id, $savedPg->pilihan_id);
        $this->assertEquals($firstFinishedAt->timestamp, $hasil->fresh()->selesai_at->timestamp);

        // Tidak bisa mulai percobaan ke-2 (max_percobaan = 1)
        $this->actingAs($f['siswa1'])->post(route('siswa.kuis.mulai', $f['kuis']))
            ->assertRedirect(route('siswa.kuis.index'))
            ->assertSessionHas('error');
    }
}
