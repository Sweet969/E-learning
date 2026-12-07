<?php

namespace Tests\Feature;

use App\Models\HasilKuis;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\PilihanJawaban;
use App\Models\SiswaKelas;
use App\Models\SoalKuis;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UjianInti3C1Test extends TestCase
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
            'nip_nis'   => 'GURU_3C1_1',
            'name'      => 'Guru 3C1 Satu',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $guru2 = User::create([
            'nip_nis'   => 'GURU_3C1_2',
            'name'      => 'Guru 3C1 Dua',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $siswa1 = User::create([
            'nip_nis'   => 'SISWA_3C1_1',
            'name'      => 'Siswa 3C1 Satu',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $siswa2 = User::create([
            'nip_nis'   => 'SISWA_3C1_2',
            'name'      => 'Siswa 3C1 Dua',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $kelas = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-3C1', 'tahun_ajaran_id' => $ta->id]);
        SiswaKelas::create(['tahun_ajaran_id' => $ta->id, 'kelas_id' => $kelas->id, 'siswa_id' => $siswa1->id]);
        SiswaKelas::create(['tahun_ajaran_id' => $ta->id, 'kelas_id' => $kelas->id, 'siswa_id' => $siswa2->id]);

        $mapel = MataPelajaran::create(['tahun_ajaran_id' => $ta->id, 'kode' => '3C1', 'nama' => 'Biologi 3C1']);
        $pengajaran = Pengajaran::create([
            'tahun_ajaran_id'   => $ta->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $guru1->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        return compact('guru1', 'guru2', 'siswa1', 'siswa2', 'pengajaran');
    }

    public function test_ujian_baru_tidak_tampil_sebelum_terbit_dan_terbit_ditolak_jika_soal_kosong(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['guru1'])->post(route('guru.kuis.store'), [
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Biologi 3C1',
            'durasi_menit'  => 60,
            'max_percobaan' => 5,
            'waktu_mulai'   => now()->subMinutes(10)->format('Y-m-d H:i'),
            'waktu_selesai' => now()->addHours(2)->format('Y-m-d H:i'),
            'pakai_token'   => '1',
            'acak_soal'     => '1',
            'acak_opsi'     => '1',
        ])->assertRedirect();

        $uts = Kuis::where('judul', 'UTS Biologi 3C1')->firstOrFail();
        $this->assertSame(Kuis::JENIS_UTS, $uts->jenis);
        $this->assertSame(5, $uts->max_percobaan, 'Batas percobaan UTS mengikuti nilai yang dikonfigurasi, tidak dipaksa menjadi satu kali.');
        $this->assertFalse($uts->is_published);
        $this->assertMatchesRegularExpression('/^[' . Kuis::TOKEN_ALPHABET . ']{' . Kuis::TOKEN_LENGTH . '}$/', $uts->token_akses);

        // Tidak terlihat di siswa sebelum terbit
        $this->actingAs($f['siswa1'])->get(route('siswa.kuis.index'))->assertOk()->assertDontSee('UTS Biologi 3C1');
        $this->actingAs($f['siswa1'])->get(route('siswa.mapel.show', $f['pengajaran']))->assertOk()->assertDontSee('UTS Biologi 3C1');
        $this->actingAs($f['siswa1'])->get(route('siswa.dashboard'))->assertOk()->assertDontSee('UTS Biologi 3C1');

        // Terbit ditolak bila soal kosong
        $this->actingAs($f['guru1'])->post(route('guru.kuis.terbitkan', $uts))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertFalse($uts->fresh()->is_published);

        // Tambah soal lalu terbit
        $soal = SoalKuis::create([
            'kuis_id'    => $uts->id,
            'pertanyaan' => 'Soal UTS 1',
            'tipe'       => 'pilihan_ganda',
            'urutan'     => 1,
            'poin'       => 100,
        ]);
        PilihanJawaban::create(['soal_id' => $soal->id, 'teks' => 'Benar', 'is_benar' => true]);

        $this->actingAs($f['guru1'])->post(route('guru.kuis.terbitkan', $uts))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertTrue($uts->fresh()->is_published);

        // Tampil di semua halaman siswa tanpa membocorkan token
        foreach ([
            route('siswa.kuis.index'),
            route('siswa.mapel.show', $f['pengajaran']),
            route('siswa.dashboard'),
        ] as $url) {
            $res = $this->actingAs($f['siswa1'])->get($url);
            $res->assertOk();
            $res->assertSee('UTS Biologi 3C1');
            $res->assertDontSee($uts->token_akses);
        }
    }

    public function test_token_kosong_salah_benar_throttle_dan_tidak_bocor_ke_html_atau_json(): void
    {
        $f = $this->createFixture();

        $uts = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Token 3C1',
            'durasi_menit'  => 60,
            'max_percobaan' => 1,
            'waktu_mulai'   => now()->subMinutes(5),
            'waktu_selesai' => now()->addHours(2),
            'is_published'  => true,
            'token_akses'   => 'ABCD23',
            'acak_soal'     => false,
            'acak_opsi'     => false,
        ]);

        $soal = SoalKuis::create([
            'kuis_id'    => $uts->id,
            'pertanyaan' => 'Soal Token 1',
            'tipe'       => 'pilihan_ganda',
            'urutan'     => 1,
            'poin'       => 100,
        ]);
        $opsi = PilihanJawaban::create(['soal_id' => $soal->id, 'teks' => 'Opsi A', 'is_benar' => true]);

        // Percobaan 1: token kosong ditolak
        $this->actingAs($f['siswa1'])->post(route('siswa.kuis.mulai', $uts), [
            'token' => '',
        ])->assertRedirect(route('siswa.kuis.index'))->assertSessionHas('error');

        // Percobaan 2-5: token salah ditolak
        for ($attempt = 2; $attempt <= 5; $attempt++) {
            $this->actingAs($f['siswa1'])->post(route('siswa.kuis.mulai', $uts), [
                'token' => 'SALAH1',
            ])->assertRedirect(route('siswa.kuis.index'))->assertSessionHas('error');
        }

        // Percobaan ke-6 dalam 1 menit ditolak 429
        $this->actingAs($f['siswa1'])->post(route('siswa.kuis.mulai', $uts), [
            'token' => 'ABCD23',
        ])->assertStatus(429);

        // Siswa 2 dengan token benar (case-insensitive) berhasil masuk
        $start2 = $this->actingAs($f['siswa2'])->post(route('siswa.kuis.mulai', $uts), [
            'token' => 'abcd23',
        ]);
        $start2->assertRedirect();

        $hasil2 = HasilKuis::where('kuis_id', $uts->id)->where('siswa_id', $f['siswa2']->id)->firstOrFail();
        $cookieName2 = $hasil2->getSessionCookieName();
        $cookieVal2 = $start2->getCookie($cookieName2)?->getValue() ?? '';

        $kerjakanRes = $this->actingAs($f['siswa2'])
            ->withCookie($cookieName2, $cookieVal2)
            ->get(route('siswa.kuis.kerjakan', [$uts, $hasil2]));
        $kerjakanRes->assertOk()->assertDontSee('ABCD23');

        $autosaveRes = $this->actingAs($f['siswa2'])
            ->withCredentials()
            ->withCookie($cookieName2, $cookieVal2)
            ->postJson(route('siswa.kuis.autosave', [$uts, $hasil2]), [
                'soal_id'    => $soal->id,
                'pilihan_id' => $opsi->id,
            ]);
        $autosaveRes->assertOk();
        $this->assertStringNotContainsString('ABCD23', $autosaveRes->getContent());
    }

    public function test_format_token_tidak_valid_ditolak_dan_generate_token_server_valid(): void
    {
        $f = $this->createFixture();

        // Endpoint generate-token server menghasilkan 6 karakter dari TOKEN_ALPHABET
        $genRes = $this->actingAs($f['guru1'])->postJson(route('guru.kuis.generate-token'));
        $genRes->assertOk();
        $generated = (string) $genRes->json('token');
        $this->assertMatchesRegularExpression('/^[' . Kuis::TOKEN_ALPHABET . ']{' . Kuis::TOKEN_LENGTH . '}$/', $generated);

        // Format token tidak valid saat store ditolak
        foreach (['ABC', 'AB12CD', 'O0I1L2', 'AB!234', 'ABCDEFGH'] as $badToken) {
            $this->actingAs($f['guru1'])->post(route('guru.kuis.store'), [
                'pengajaran_id' => $f['pengajaran']->id,
                'jenis'         => Kuis::JENIS_UTS,
                'judul'         => 'UTS Bad Token',
                'durasi_menit'  => 60,
                'max_percobaan' => 1,
                'waktu_mulai'   => now()->subMinutes(5)->format('Y-m-d H:i'),
                'waktu_selesai' => now()->addHours(2)->format('Y-m-d H:i'),
                'pakai_token'   => '1',
                'token_akses'   => $badToken,
            ])->assertSessionHasErrors('token_akses');
        }

        // Format token tidak valid saat update ditolak
        $uts = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Token Valid',
            'durasi_menit'  => 60,
            'max_percobaan' => 1,
            'waktu_mulai'   => now()->subMinutes(5),
            'waktu_selesai' => now()->addHours(2),
            'is_published'  => false,
            'token_akses'   => 'ABCD23',
        ]);

        $this->actingAs($f['guru1'])->put(route('guru.kuis.update', $uts), [
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Token Valid',
            'durasi_menit'  => 60,
            'max_percobaan' => 1,
            'waktu_mulai'   => $uts->waktu_mulai->format('Y-m-d H:i'),
            'waktu_selesai' => $uts->waktu_selesai->format('Y-m-d H:i'),
            'pakai_token'   => '1',
            'token_akses'   => 'BAD01I',
        ])->assertSessionHasErrors('token_akses');
    }

    public function test_pengacakan_konsisten_setelah_refresh_dan_berbeda_antar_siswa(): void
    {
        $f = $this->createFixture();

        $uts = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Acak Konsisten',
            'durasi_menit'  => 60,
            'max_percobaan' => 1,
            'waktu_mulai'   => now()->subMinutes(5),
            'waktu_selesai' => now()->addHours(2),
            'is_published'  => true,
            'token_akses'   => null,
            'acak_soal'     => true,
            'acak_opsi'     => true,
        ]);

        for ($i = 1; $i <= 10; $i++) {
            $soal = SoalKuis::create([
                'kuis_id'    => $uts->id,
                'pertanyaan' => "PertanyaanAcak_{$i}_",
                'tipe'       => 'pilihan_ganda',
                'urutan'     => $i,
                'poin'       => 10,
            ]);
            for ($j = 1; $j <= 4; $j++) {
                PilihanJawaban::create([
                    'soal_id'  => $soal->id,
                    'teks'     => "OpsiAcak_{$i}_{$j}_",
                    'is_benar' => $j === 1,
                ]);
            }
        }

        $start1 = $this->actingAs($f['siswa1'])->post(route('siswa.kuis.mulai', $uts));
        $start1->assertRedirect();
        $this->actingAs($f['siswa2'])->post(route('siswa.kuis.mulai', $uts))->assertRedirect();

        $hasil1 = HasilKuis::where('kuis_id', $uts->id)->where('siswa_id', $f['siswa1']->id)->firstOrFail();
        $hasil2 = HasilKuis::where('kuis_id', $uts->id)->where('siswa_id', $f['siswa2']->id)->firstOrFail();

        $this->assertCount(10, $hasil1->urutan_soal_json);
        $this->assertCount(10, $hasil2->urutan_soal_json);
        $this->assertNotSame($hasil1->urutan_soal_json, $hasil2->urutan_soal_json);

        $cookieName1 = $hasil1->getSessionCookieName();
        $cookieVal1 = $start1->getCookie($cookieName1)?->getValue() ?? '';

        // Refresh berulang menghasilkan urutan HTML soal & opsi yang identik untuk siswa1
        $html1 = $this->actingAs($f['siswa1'])->withCookie($cookieName1, $cookieVal1)->get(route('siswa.kuis.kerjakan', [$uts, $hasil1]))->assertOk()->getContent();
        $html2 = $this->actingAs($f['siswa1'])->withCookie($cookieName1, $cookieVal1)->get(route('siswa.kuis.kerjakan', [$uts, $hasil1]))->assertOk()->getContent();

        preg_match_all('/PertanyaanAcak_\d+_/', $html1, $mSoal1);
        preg_match_all('/PertanyaanAcak_\d+_/', $html2, $mSoal2);
        preg_match_all('/OpsiAcak_\d+_\d+_/', $html1, $mOpsi1);
        preg_match_all('/OpsiAcak_\d+_\d+_/', $html2, $mOpsi2);

        $this->assertCount(10, $mSoal1[0]);
        $this->assertSame($mSoal1[0], $mSoal2[0]);
        $this->assertCount(40, $mOpsi1[0]);
        $this->assertSame($mOpsi1[0], $mOpsi2[0]);
    }

    public function test_hasil_lama_tanpa_urutan_tersimpan_tetap_berjalan(): void
    {
        $f = $this->createFixture();

        $uts = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Legacy Order',
            'durasi_menit'  => 45,
            'max_percobaan' => 1,
            'waktu_mulai'   => now()->subMinutes(5),
            'waktu_selesai' => now()->addHours(2),
            'is_published'  => true,
            'token_akses'   => 'XYZ789',
            'acak_soal'     => true,
            'acak_opsi'     => true,
        ]);

        $soal = SoalKuis::create([
            'kuis_id'    => $uts->id,
            'pertanyaan' => 'Soal Lama Tanpa Urutan',
            'tipe'       => 'pilihan_ganda',
            'urutan'     => 1,
            'poin'       => 100,
        ]);
        $opsi = PilihanJawaban::create(['soal_id' => $soal->id, 'teks' => 'Opsi Lama', 'is_benar' => true]);

        $hasil = HasilKuis::create([
            'kuis_id'          => $uts->id,
            'siswa_id'         => $f['siswa1']->id,
            'percobaan_ke'     => 1,
            'mulai_at'         => now(),
            'urutan_soal_json' => null,
            'urutan_opsi_json' => null,
        ]);

        $kerjakanRes = $this->actingAs($f['siswa1'])->get(route('siswa.kuis.kerjakan', [$uts, $hasil]));
        $kerjakanRes->assertOk()
            ->assertSee('Soal Lama Tanpa Urutan')
            ->assertSee('Opsi Lama');

        $cookieName = $hasil->getSessionCookieName();
        $cookieVal = $kerjakanRes->getCookie($cookieName)?->getValue() ?? '';

        $this->actingAs($f['siswa1'])
            ->withCookie($cookieName, $cookieVal)
            ->post(route('siswa.kuis.submit', [$uts, $hasil]), [
                'jawaban' => [$soal->id => $opsi->id],
            ])->assertRedirect();

        $this->assertNotNull($hasil->fresh()->selesai_at);
    }

    public function test_kunci_edit_setelah_siswa_mulai_dan_perpanjangan_waktu_selesai(): void
    {
        $f = $this->createFixture();

        $waktuMulai = now()->subMinutes(10)->startOfMinute();
        $waktuSelesai = now()->addHours(2)->startOfMinute();

        $uts = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Terkunci',
            'durasi_menit'  => 45,
            'max_percobaan' => 1,
            'waktu_mulai'   => $waktuMulai,
            'waktu_selesai' => $waktuSelesai,
            'is_published'  => true,
            'token_akses'   => 'XYZ789',
            'acak_soal'     => false,
            'acak_opsi'     => false,
        ]);

        $soal = SoalKuis::create([
            'kuis_id'    => $uts->id,
            'pertanyaan' => 'Soal Terkunci 1',
            'tipe'       => 'isian',
            'urutan'     => 1,
            'poin'       => 100,
        ]);

        HasilKuis::create([
            'kuis_id'      => $uts->id,
            'siswa_id'     => $f['siswa1']->id,
            'percobaan_ke' => 1,
            'mulai_at'     => now(),
        ]);

        // Tambah & hapus soal ditolak
        $this->actingAs($f['guru1'])->post(route('guru.kuis.soal.store', $uts), [
            'pertanyaan' => 'Soal Baru Ditolak',
            'tipe'       => 'isian',
            'poin'       => 10,
        ])->assertStatus(403);
        $this->actingAs($f['guru1'])->delete(route('guru.kuis.soal.destroy', [$uts, $soal]))->assertStatus(403);

        // Regenerate token & tarik ditolak
        $this->actingAs($f['guru1'])->postJson(route('guru.kuis.regenerate-token', $uts))->assertStatus(403);
        $this->actingAs($f['guru1'])->post(route('guru.kuis.tarik', $uts))->assertSessionHas('error');
        $this->assertTrue($uts->fresh()->is_published);
        $this->assertSame('XYZ789', $uts->fresh()->token_akses);

        // Mempersingkat waktu_selesai ditolak
        $this->actingAs($f['guru1'])->put(route('guru.kuis.update', $uts), [
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UAS,
            'judul'         => 'UTS Terkunci',
            'durasi_menit'  => 90,
            'max_percobaan' => 1,
            'waktu_mulai'   => now()->addMinutes(5)->format('Y-m-d H:i'),
            'waktu_selesai' => now()->addMinutes(30)->format('Y-m-d H:i'),
        ])->assertSessionHasErrors('waktu_selesai');

        // Memperpanjang waktu_selesai diterima, tetapi jenis, durasi, waktu_mulai, token, acak tetap terkunci
        $extendedEnd = $waktuSelesai->copy()->addHours(2);
        $this->actingAs($f['guru1'])->put(route('guru.kuis.update', $uts), [
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UAS,
            'judul'         => 'UTS Terkunci Diperpanjang',
            'durasi_menit'  => 90,
            'max_percobaan' => 3,
            'waktu_mulai'   => now()->addMinutes(5)->format('Y-m-d H:i'),
            'waktu_selesai' => $extendedEnd->format('Y-m-d H:i'),
            'pakai_token'   => '0',
            'token_akses'   => 'ABCDEF',
            'acak_soal'     => '1',
            'acak_opsi'     => '1',
        ])->assertRedirect();

        $uts->refresh();
        $this->assertSame('UTS Terkunci Diperpanjang', $uts->judul);
        $this->assertSame(Kuis::JENIS_UTS, $uts->jenis);
        $this->assertSame(45, $uts->durasi_menit);
        $this->assertSame($waktuMulai->format('Y-m-d H:i'), $uts->waktu_mulai->format('Y-m-d H:i'));
        $this->assertSame($extendedEnd->format('Y-m-d H:i'), $uts->waktu_selesai->format('Y-m-d H:i'));
        $this->assertSame('XYZ789', $uts->token_akses);
        $this->assertFalse($uts->acak_soal);
        $this->assertFalse($uts->acak_opsi);
    }

    public function test_guru_lain_ditolak_mengakses_dan_mengubah_ujian(): void
    {
        $f = $this->createFixture();

        $uts = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Guru 1',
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

        $this->actingAs($f['guru2'])->get(route('guru.kuis.edit', $uts))->assertStatus(403);
        $this->actingAs($f['guru2'])->put(route('guru.kuis.update', $uts), ['judul' => 'Hack'])->assertStatus(403);
        $this->actingAs($f['guru2'])->delete(route('guru.kuis.destroy', $uts))->assertStatus(403);
        $this->actingAs($f['guru2'])->get(route('guru.kuis.soal', $uts))->assertStatus(403);
        $this->actingAs($f['guru2'])->post(route('guru.kuis.soal.store', $uts), [
            'pertanyaan' => 'Hack',
            'tipe'       => 'isian',
            'poin'       => 10,
        ])->assertStatus(403);
        $this->actingAs($f['guru2'])->delete(route('guru.kuis.soal.destroy', [$uts, $soal]))->assertStatus(403);
        $this->actingAs($f['guru2'])->post(route('guru.kuis.terbitkan', $uts))->assertStatus(403);
        $this->actingAs($f['guru2'])->post(route('guru.kuis.tarik', $uts))->assertStatus(403);
        $this->actingAs($f['guru2'])->post(route('guru.kuis.regenerate-token', $uts))->assertStatus(403);
    }

    public function test_kuis_harian_lama_tetap_dapat_dikerjakan_seperti_biasa(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['guru1'])->post(route('guru.kuis.store'), [
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_KUIS,
            'judul'         => 'Kuis Harian Normal',
            'durasi_menit'  => 20,
            'max_percobaan' => 2,
            'waktu_mulai'   => now()->subMinutes(5)->format('Y-m-d H:i'),
            'waktu_selesai' => now()->addHours(2)->format('Y-m-d H:i'),
        ])->assertRedirect();

        $kuis = Kuis::where('judul', 'Kuis Harian Normal')->firstOrFail();
        $this->assertSame(Kuis::JENIS_KUIS, $kuis->jenis);
        $this->assertTrue($kuis->is_published);
        $this->assertNull($kuis->token_akses);
        $this->assertFalse($kuis->acak_soal);
        $this->assertFalse($kuis->acak_opsi);
        $this->assertSame(2, $kuis->max_percobaan);

        $soal = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'pertanyaan' => '2 + 2 = ?',
            'tipe'       => 'pilihan_ganda',
            'urutan'     => 1,
            'poin'       => 100,
        ]);
        $benar = PilihanJawaban::create(['soal_id' => $soal->id, 'teks' => '4', 'is_benar' => true]);

        // Langsung tampil & dapat dikerjakan tanpa token
        $this->actingAs($f['siswa1'])->get(route('siswa.kuis.index'))->assertOk()->assertSee('Kuis Harian Normal');
        $this->actingAs($f['siswa1'])->post(route('siswa.kuis.mulai', $kuis))->assertRedirect();

        $hasil = HasilKuis::where('kuis_id', $kuis->id)->where('siswa_id', $f['siswa1']->id)->firstOrFail();
        $this->actingAs($f['siswa1'])->get(route('siswa.kuis.kerjakan', [$kuis, $hasil]))->assertOk()->assertSee('2 + 2 = ?');

        $this->actingAs($f['siswa1'])->post(route('siswa.kuis.submit', [$kuis, $hasil]), [
            'jawaban' => [$soal->id => $benar->id],
        ])->assertRedirect(route('siswa.kuis.selesai', [$kuis, $hasil]));

        $this->assertEquals(100.0, (float) $hasil->fresh()->nilai);
        $this->assertTrue($kuis->canAttempt($f['siswa1']->id));
    }
}
