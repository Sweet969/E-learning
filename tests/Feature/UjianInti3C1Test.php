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
use Illuminate\Support\Facades\Schema;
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

    public function test_ujian_unpublished_hidden_from_siswa_and_publish_requires_soal(): void
    {
        if (!Schema::hasColumn('kuis', 'jenis')) {
            $this->markTestSkipped('Migration 3C-1 belum dijalankan pada database test.');
        }

        $f = $this->createFixture();

        // Buat UTS lewat controller guru -> default is_published = false, max_percobaan = 1, token auto
        $this->actingAs($f['guru1'])->post(route('guru.kuis.store'), [
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Biologi 3C1',
            'durasi_menit'  => 60,
            'max_percobaan' => 5, // harus dipaksa jadi 1
            'waktu_mulai'   => now()->subMinutes(10)->format('Y-m-d H:i'),
            'waktu_selesai' => now()->addHours(2)->format('Y-m-d H:i'),
            'pakai_token'   => '1',
            'acak_soal'     => '1',
            'acak_opsi'     => '1',
        ])->assertRedirect();

        $uts = Kuis::where('judul', 'UTS Biologi 3C1')->firstOrFail();
        $this->assertSame(Kuis::JENIS_UTS, $uts->jenis);
        $this->assertSame(1, $uts->max_percobaan);
        $this->assertFalse($uts->is_published);
        $this->assertNotEmpty($uts->token_akses);

        // Tidak terlihat di siswa sebelum terbit
        $this->actingAs($f['siswa1'])->get(route('siswa.kuis.index'))->assertOk()->assertDontSee('UTS Biologi 3C1');
        $this->actingAs($f['siswa1'])->get(route('siswa.mapel.show', $f['pengajaran']))->assertOk()->assertDontSee('UTS Biologi 3C1');
        $this->actingAs($f['siswa1'])->get(route('siswa.dashboard'))->assertOk()->assertDontSee('UTS Biologi 3C1');

        // Terbit ditolak bila soal kosong
        $this->actingAs($f['guru1'])->post(route('guru.kuis.terbitkan', $uts))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertFalse($uts->fresh()->is_published);

        // Guru lain ditolak
        $this->actingAs($f['guru2'])->post(route('guru.kuis.terbitkan', $uts))->assertStatus(403);

        // Tambah 1 soal lalu terbitkan -> sekarang tampil ke siswa, tetapi token TIDAK bocor ke HTML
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

        $resIndex = $this->actingAs($f['siswa1'])->get(route('siswa.kuis.index'));
        $resIndex->assertOk();
        $resIndex->assertSee('UTS Biologi 3C1');
        $resIndex->assertSee('UTS');
        $resIndex->assertDontSee($uts->token_akses);
    }

    public function test_token_verification_rate_limit_and_randomization_consistency(): void
    {
        if (!Schema::hasColumn('kuis', 'jenis')) {
            $this->markTestSkipped('Migration 3C-1 belum dijalankan pada database test.');
        }

        $f = $this->createFixture();

        $uts = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Acak & Token',
            'durasi_menit'  => 60,
            'max_percobaan' => 1,
            'waktu_mulai'   => now()->subMinutes(5),
            'waktu_selesai' => now()->addHours(2),
            'is_published'  => true,
            'token_akses'   => 'ABCD23',
            'acak_soal'     => true,
            'acak_opsi'     => true,
        ]);

        // Buat 8 soal dengan 4 pilihan agar probabilitas urutan sama antar siswa sangat kecil
        for ($i = 1; $i <= 8; $i++) {
            $soal = SoalKuis::create([
                'kuis_id'    => $uts->id,
                'pertanyaan' => "Soal {$i}",
                'tipe'       => 'pilihan_ganda',
                'urutan'     => $i,
                'poin'       => 10,
            ]);
            for ($j = 1; $j <= 4; $j++) {
                PilihanJawaban::create([
                    'soal_id'  => $soal->id,
                    'teks'     => "Opsi {$i}-{$j}",
                    'is_benar' => $j === 1,
                ]);
            }
        }

        // Token kosong atau salah ditolak, dan ke-6 dalam 1 menit kena 429
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->actingAs($f['siswa1'])->post(route('siswa.kuis.mulai', $uts), [
                'token' => 'SALAH1',
            ])->assertRedirect(route('siswa.kuis.index'))->assertSessionHas('error');
        }
        $this->actingAs($f['siswa1'])->post(route('siswa.kuis.mulai', $uts), [
            'token' => 'SALAH1',
        ])->assertStatus(429);

        // Siswa 2 masuk dengan token benar (case-insensitive)
        $this->actingAs($f['siswa2'])->post(route('siswa.kuis.mulai', $uts), [
            'token' => 'abcd23',
        ])->assertRedirect();

        $hasil2 = HasilKuis::where('kuis_id', $uts->id)->where('siswa_id', $f['siswa2']->id)->firstOrFail();
        $this->assertCount(8, $hasil2->urutan_soal_json);
        $this->assertCount(8, $hasil2->urutan_opsi_json);

        // Refresh kerjakan mempertahankan urutan soal yang persis sama
        $res1 = $this->actingAs($f['siswa2'])->get(route('siswa.kuis.kerjakan', [$uts, $hasil2]));
        $res2 = $this->actingAs($f['siswa2'])->get(route('siswa.kuis.kerjakan', [$uts, $hasil2]));
        $res1->assertOk();
        $res2->assertOk();
        $this->assertSame($hasil2->urutan_soal_json, $hasil2->fresh()->urutan_soal_json);
    }

    public function test_edit_lock_after_student_starts_and_old_attempt_without_order_still_works(): void
    {
        if (!Schema::hasColumn('kuis', 'jenis')) {
            $this->markTestSkipped('Migration 3C-1 belum dijalankan pada database test.');
        }

        $f = $this->createFixture();

        $uts = Kuis::create([
            'pengajaran_id' => $f['pengajaran']->id,
            'jenis'         => Kuis::JENIS_UTS,
            'judul'         => 'UTS Terkunci',
            'durasi_menit'  => 45,
            'max_percobaan' => 1,
            'waktu_mulai'   => now()->subMinutes(5),
            'waktu_selesai' => now()->addHours(2),
            'is_published'  => true,
            'token_akses'   => 'XYZ789',
            'acak_soal'     => false,
            'acak_opsi'     => false,
        ]);

        $soal = SoalKuis::create([
            'kuis_id'    => $uts->id,
            'pertanyaan' => 'Soal Lama Tanpa Urutan',
            'tipe'       => 'isian',
            'urutan'     => 1,
            'poin'       => 100,
        ]);

        // Simulasi hasil percobaan lama (urutan_soal_json & urutan_opsi_json NULL)
        $hasil = HasilKuis::create([
            'kuis_id'          => $uts->id,
            'siswa_id'         => $f['siswa1']->id,
            'percobaan_ke'     => 1,
            'mulai_at'         => now(),
            'urutan_soal_json' => null,
            'urutan_opsi_json' => null,
        ]);

        $this->actingAs($f['siswa1'])->get(route('siswa.kuis.kerjakan', [$uts, $hasil]))
            ->assertOk()
            ->assertSee('Soal Lama Tanpa Urutan');

        // Setelah ada siswa mulai: tambah/hapus soal ditolak (403)
        $this->actingAs($f['guru1'])->post(route('guru.kuis.soal.store', $uts), [
            'pertanyaan' => 'Soal Baru Ditolak',
            'tipe'       => 'isian',
            'poin'       => 10,
        ])->assertStatus(403);
        $this->actingAs($f['guru1'])->delete(route('guru.kuis.soal.destroy', [$uts, $soal]))->assertStatus(403);

        // Mempersingkat waktu_selesai ditolak, memperpanjang diterima, durasi tetap terkunci
        $this->actingAs($f['guru1'])->put(route('guru.kuis.update', $uts), [
            'pengajaran_id' => $f['pengajaran']->id,
            'judul'         => 'UTS Terkunci',
            'durasi_menit'  => 90,
            'max_percobaan' => 1,
            'waktu_mulai'   => $uts->waktu_mulai->format('Y-m-d H:i'),
            'waktu_selesai' => now()->addMinutes(30)->format('Y-m-d H:i'), // lebih pendek!
        ])->assertSessionHasErrors('waktu_selesai');

        $extendedEnd = now()->addHours(4);
        $this->actingAs($f['guru1'])->put(route('guru.kuis.update', $uts), [
            'pengajaran_id' => $f['pengajaran']->id,
            'judul'         => 'UTS Terkunci Diperpanjang',
            'durasi_menit'  => 90, // harus tetap 45
            'max_percobaan' => 1,
            'waktu_mulai'   => $uts->waktu_mulai->format('Y-m-d H:i'),
            'waktu_selesai' => $extendedEnd->format('Y-m-d H:i'),
        ])->assertRedirect();

        $uts->refresh();
        $this->assertSame(45, $uts->durasi_menit);
        $this->assertSame('UTS Terkunci Diperpanjang', $uts->judul);
    }
}
