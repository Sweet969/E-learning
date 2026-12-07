<?php

namespace Tests\Feature;

use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Notifikasi;
use App\Models\Pengaturan;
use App\Models\Pengajaran;
use App\Models\PilihanJawaban;
use App\Models\SiswaKelas;
use App\Models\SoalKuis;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UjianSesi3C2Test extends TestCase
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
            'nip_nis'   => 'GURU_3C2_1',
            'name'      => 'Guru 3C2 Satu',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $guru2 = User::create([
            'nip_nis'   => 'GURU_3C2_2',
            'name'      => 'Guru 3C2 Dua',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $siswa1 = User::create([
            'nip_nis'   => 'SISWA_3C2_1',
            'name'      => 'Siswa 3C2 Satu',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $kelas = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-3C2', 'tahun_ajaran_id' => $ta->id]);
        SiswaKelas::create(['tahun_ajaran_id' => $ta->id, 'kelas_id' => $kelas->id, 'siswa_id' => $siswa1->id]);

        $mapel = MataPelajaran::create(['tahun_ajaran_id' => $ta->id, 'kode' => '3C2', 'nama' => 'Fisika 3C2']);
        $pengajaran = Pengajaran::create([
            'tahun_ajaran_id'   => $ta->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $guru1->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        return compact('guru1', 'guru2', 'siswa1', 'pengajaran');
    }

    public function test_tarik_lalu_terbitkan_ulang_tidak_mengirim_notifikasi_ganda(): void
    {
        $f = $this->createFixture();

        $uts = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Anti Duplikat Notif',
            'durasi_menit'  => 60,
            'max_percobaan' => 1,
            'waktu_mulai'   => now()->subMinutes(5),
            'waktu_selesai' => now()->addHours(2),
            'is_published'  => false,
            'token_akses'   => 'ABCD23',
        ]);
        $soal = SoalKuis::create([
            'kuis_id'    => $uts->id,
            'pertanyaan' => 'Soal 1',
            'tipe'       => 'isian',
            'urutan'     => 1,
            'poin'       => 100,
        ]);

        // Terbit pertama -> 1 notifikasi
        $this->actingAs($f['guru1'])->post(route('guru.kuis.terbitkan', $uts))->assertRedirect();
        $this->assertSame(1, Notifikasi::where('user_id', $f['siswa1']->id)->where('judul', 'Kuis Baru: UTS Anti Duplikat Notif')->count());

        // Tarik lalu terbit ulang -> tetap 1 notifikasi (tidak ganda)
        $this->actingAs($f['guru1'])->post(route('guru.kuis.tarik', $uts))->assertRedirect();
        $this->actingAs($f['guru1'])->post(route('guru.kuis.terbitkan', $uts))->assertRedirect();
        $this->assertSame(1, Notifikasi::where('user_id', $f['siswa1']->id)->where('judul', 'Kuis Baru: UTS Anti Duplikat Notif')->count());
    }

    public function test_cookie_sesi_tunggal_ujian_resmi_dan_logout_login_kembali(): void
    {
        if (!Schema::hasColumn('hasil_kuis', 'session_token')) {
            $this->markTestSkipped('Migration 3C-2 belum dijalankan pada database test.');
        }

        $f = $this->createFixture();
        $uts = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Sesi Tunggal',
            'durasi_menit'  => 60,
            'max_percobaan' => 1,
            'waktu_mulai'   => now()->subMinutes(5),
            'waktu_selesai' => now()->addHours(2),
            'is_published'  => true,
            'token_akses'   => 'ABCD23',
        ]);
        $soal = SoalKuis::create([
            'kuis_id'    => $uts->id,
            'pertanyaan' => 'Soal Sesi 1',
            'tipe'       => 'pilihan_ganda',
            'urutan'     => 1,
            'poin'       => 100,
        ]);
        $opsi = PilihanJawaban::create(['soal_id' => $soal->id, 'teks' => 'Benar', 'is_benar' => true]);

        // Mulai ujian -> dapat cookie
        $startRes = $this->actingAs($f['siswa1'])->post(route('siswa.kuis.mulai', $uts), ['token' => 'ABCD23']);
        $startRes->assertRedirect();
        $hasil = HasilKuis::where('kuis_id', $uts->id)->where('siswa_id', $f['siswa1']->id)->firstOrFail();
        $this->assertNotEmpty($hasil->session_token);
        $cookieName = $hasil->getSessionCookieName();
        $startRes->assertCookie($cookieName);
        $cookieVal = $startRes->getCookie($cookieName)?->getValue();

        // Dengan cookie cocok -> kerjakan & autosave sukses, dan session_token tidak bocor
        $kerjakanOk = $this->actingAs($f['siswa1'])
            ->withCookie($cookieName, $cookieVal)
            ->get(route('siswa.kuis.kerjakan', [$uts, $hasil]));
        $kerjakanOk->assertOk()->assertDontSee($hasil->session_token);

        $autosaveOk = $this->actingAs($f['siswa1'])
            ->withCredentials()
            ->withCookie($cookieName, $cookieVal)
            ->postJson(route('siswa.kuis.autosave', [$uts, $hasil]), [
                'soal_id'    => $soal->id,
                'pilihan_id' => $opsi->id,
            ]);
        $autosaveOk->assertOk();
        $this->assertStringNotContainsString($hasil->session_token, $autosaveOk->getContent());

        // Tanpa cookie atau cookie berbeda -> kerjakan, autosave (409), dan submit ditolak
        $this->actingAs($f['siswa1'])
            ->withCookie($cookieName, '')
            ->get(route('siswa.kuis.kerjakan', [$uts, $hasil]))
            ->assertRedirect(route('siswa.kuis.index'))
            ->assertSessionHas('error');

        $this->actingAs($f['siswa1'])
            ->withCredentials()
            ->withCookie($cookieName, 'token_palsu')
            ->postJson(route('siswa.kuis.autosave', [$uts, $hasil]), [
                'soal_id'    => $soal->id,
                'pilihan_id' => $opsi->id,
            ])->assertStatus(409);

        $this->actingAs($f['siswa1'])
            ->withCookie($cookieName, 'token_palsu')
            ->post(route('siswa.kuis.submit', [$uts, $hasil]), ['jawaban' => [$soal->id => $opsi->id]])
            ->assertRedirect(route('siswa.kuis.index'))
            ->assertSessionHas('error');

        // Logout lalu login ulang dengan cookie yang sama tetap bisa melanjutkan & submit
        $this->actingAs($f['siswa1'])->post(route('logout'));
        $this->actingAs($f['siswa1'])
            ->withCookie($cookieName, $cookieVal)
            ->get(route('siswa.kuis.kerjakan', [$uts, $hasil]))
            ->assertOk();

        $this->actingAs($f['siswa1'])
            ->withCookie($cookieName, $cookieVal)
            ->post(route('siswa.kuis.submit', [$uts, $hasil]), ['jawaban' => [$soal->id => $opsi->id]])
            ->assertRedirect(route('siswa.kuis.selesai', [$uts, $hasil]));
    }

    public function test_configured_auto_submit_on_exam_exit_scores_answers_sent_by_beacon(): void
    {
        if (!Schema::hasColumn('hasil_kuis', 'session_token')) {
            $this->markTestSkipped('Migration 3C-2 belum dijalankan pada database test.');
        }

        Pengaturan::set('kebijakan_keluar_ujian', 'auto_submit');
        $f = $this->createFixture();
        $uts = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis' => Kuis::JENIS_UTS,
            'judul' => 'UTS Auto Submit On Exit',
            'durasi_menit' => 60,
            'max_percobaan' => 1,
            'waktu_mulai' => now()->subMinutes(5),
            'waktu_selesai' => now()->addHours(2),
            'is_published' => true,
            'token_akses' => 'ABCD23',
        ]);
        $soal = SoalKuis::create([
            'kuis_id' => $uts->id,
            'pertanyaan' => 'Soal beacon',
            'tipe' => 'pilihan_ganda',
            'urutan' => 1,
            'poin' => 100,
        ]);
        $opsiBenar = PilihanJawaban::create(['soal_id' => $soal->id, 'teks' => 'Benar', 'is_benar' => true]);

        $start = $this->actingAs($f['siswa1'])->post(route('siswa.kuis.mulai', $uts), ['token' => 'ABCD23']);
        $hasil = HasilKuis::where('kuis_id', $uts->id)->where('siswa_id', $f['siswa1']->id)->firstOrFail();
        $cookieName = $hasil->getSessionCookieName();
        $cookieValue = $start->getCookie($cookieName)?->getValue();

        $response = $this->actingAs($f['siswa1'])
            ->withCookie($cookieName, $cookieValue)
            ->post(route('siswa.kuis.abandon', [$uts, $hasil]), [
                'jawaban' => [$soal->id => $opsiBenar->id],
            ]);

        $response->assertOk()->assertJson(['ok' => true]);
        $this->assertNotNull($hasil->fresh()->selesai_at);
        $this->assertEquals(100.0, (float) $hasil->fresh()->nilai);
    }

    public function test_reset_sesi_oleh_guru_otorisasi_dan_kuis_harian_bebas_sesi(): void
    {
        if (!Schema::hasColumn('hasil_kuis', 'session_token')) {
            $this->markTestSkipped('Migration 3C-2 belum dijalankan pada database test.');
        }

        $f = $this->createFixture();
        $uts = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Reset Sesi',
            'durasi_menit'  => 60,
            'max_percobaan' => 1,
            'waktu_mulai'   => now()->subMinutes(5),
            'waktu_selesai' => now()->addHours(2),
            'is_published'  => true,
            'token_akses'   => 'ABCD23',
        ]);
        $soal = SoalKuis::create([
            'kuis_id'    => $uts->id,
            'pertanyaan' => 'Soal Reset 1',
            'tipe'       => 'pilihan_ganda',
            'urutan'     => 1,
            'poin'       => 100,
        ]);
        $opsi = PilihanJawaban::create(['soal_id' => $soal->id, 'teks' => 'Benar', 'is_benar' => true]);

        $startRes = $this->actingAs($f['siswa1'])->post(route('siswa.kuis.mulai', $uts), ['token' => 'ABCD23']);
        $hasil = HasilKuis::where('kuis_id', $uts->id)->where('siswa_id', $f['siswa1']->id)->firstOrFail();
        $oldMulaiAt = $hasil->mulai_at->format('Y-m-d H:i:s');
        $cookieName = $hasil->getSessionCookieName();
        $oldCookie = $startRes->getCookie($cookieName)?->getValue();

        // Simpan jawaban sebelum reset
        $this->actingAs($f['siswa1'])
            ->withCredentials()
            ->withCookie($cookieName, $oldCookie)
            ->postJson(route('siswa.kuis.autosave', [$uts, $hasil]), [
                'soal_id'    => $soal->id,
                'pilihan_id' => $opsi->id,
            ])->assertOk();

        // Guru lain ditolak 403
        $this->actingAs($f['guru2'])->post(route('guru.kuis.reset-sesi', [$uts, $hasil]))->assertStatus(403);

        // Guru pemilik reset sesi -> session_token null, mulai_at & jawaban tetap utuh
        $this->actingAs($f['guru1'])->post(route('guru.kuis.reset-sesi', [$uts, $hasil]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $hasil->refresh();
        $this->assertNull($hasil->session_token);
        $this->assertSame($oldMulaiAt, $hasil->mulai_at->format('Y-m-d H:i:s'));
        $this->assertSame(1, JawabanKuis::where('hasil_kuis_id', $hasil->id)->count());

        // Perangkat baru (tanpa cookie) mengakses -> mengikat sesi baru
        $newBind = $this->actingAs($f['siswa1'])->get(route('siswa.kuis.kerjakan', [$uts, $hasil]));
        $newBind->assertOk();
        $newBind->assertCookie($cookieName);
        $newCookie = $newBind->getCookie($cookieName)?->getValue();
        $this->assertNotSame($oldCookie, $newCookie);

        // Perangkat lama ditolak
        $this->actingAs($f['siswa1'])
            ->withCookie($cookieName, $oldCookie)
            ->get(route('siswa.kuis.kerjakan', [$uts, $hasil]))
            ->assertRedirect(route('siswa.kuis.index'))
            ->assertSessionHas('error');

        // Selesaikan ujian dengan cookie baru -> setelah selesai, reset ditolak
        $this->actingAs($f['siswa1'])
            ->withCookie($cookieName, $newCookie)
            ->post(route('siswa.kuis.submit', [$uts, $hasil]), [])
            ->assertRedirect();

        $this->actingAs($f['guru1'])->post(route('guru.kuis.reset-sesi', [$uts, $hasil]))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Kuis harian lama tidak terkena pembatasan cookie
        $kuisHarian = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_KUIS,
            'judul'         => 'Kuis Harian Tanpa Cookie',
            'durasi_menit'  => 20,
            'max_percobaan' => 2,
            'waktu_mulai'   => now()->subMinutes(5),
            'waktu_selesai' => now()->addHours(2),
            'is_published'  => true,
        ]);
        $soalH = SoalKuis::create([
            'kuis_id'    => $kuisHarian->id,
            'pertanyaan' => 'Soal Harian',
            'tipe'       => 'isian',
            'urutan'     => 1,
            'poin'       => 100,
        ]);
        $this->actingAs($f['siswa1'])->post(route('siswa.kuis.mulai', $kuisHarian))->assertRedirect();
        $hasilH = HasilKuis::where('kuis_id', $kuisHarian->id)->where('siswa_id', $f['siswa1']->id)->firstOrFail();
        $this->assertNull($hasilH->session_token);
        $this->actingAs($f['siswa1'])->get(route('siswa.kuis.kerjakan', [$kuisHarian, $hasilH]))->assertOk();
    }
}
