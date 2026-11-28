<?php

namespace Tests\Feature;

use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RuangMapel2BTest extends TestCase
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
            'nip_nis'   => 'GURU_2B_1',
            'name'      => 'Guru 2B Satu',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $guru2 = User::create([
            'nip_nis'   => 'GURU_2B_2',
            'name'      => 'Guru 2B Dua',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $kelas = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-2B', 'tahun_ajaran_id' => $ta->id]);
        $mapel1 = MataPelajaran::create(['tahun_ajaran_id' => $ta->id, 'kode' => '2B-1', 'nama' => 'Matematika 2B']);
        $mapel2 = MataPelajaran::create(['tahun_ajaran_id' => $ta->id, 'kode' => '2B-2', 'nama' => 'Fisika 2B']);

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

        $pertemuanSelesai = JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaran1->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => now()->subDays(2)->toDateString(),
            'jam_mulai'         => '07:30:00',
            'jam_selesai'       => '09:00:00',
            'topik'             => 'Pertemuan Selesai 2B',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        $pertemuanAkanDatang = JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaran1->id,
            'pertemuan_ke'      => 2,
            'tanggal'           => now()->addDays(2)->toDateString(),
            'jam_mulai'         => '07:30:00',
            'jam_selesai'       => '09:00:00',
            'topik'             => 'Pertemuan Akan Datang 2B',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        $pertemuanGuru2 = JadwalPertemuan::create([
            'pengajaran_id'     => $pengajaran2->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => now()->addDays(1)->toDateString(),
            'jam_mulai'         => '09:30:00',
            'jam_selesai'       => '11:00:00',
            'topik'             => 'Pertemuan Guru 2',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        return compact('guru1', 'guru2', 'pengajaran1', 'pengajaran2', 'pertemuanSelesai', 'pertemuanAkanDatang', 'pertemuanGuru2');
    }

    public function test_create_forms_prefill_pertemuan_and_reject_foreign_pengajaran_or_bad_return_param(): void
    {
        $f = $this->createFixture();

        // Prefill pertemuan spesifik dari Ruang Mapel
        $resPrefill = $this->actingAs($f['guru1'])->get(route('guru.materi.create', [
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $f['pertemuanAkanDatang']->id,
            'dari_mapel'          => $f['pengajaran1']->id,
        ]));
        $resPrefill->assertOk();
        $resPrefill->assertSee('Pertemuan 2');
        $resPrefill->assertSee('name="dari_mapel"', false);

        // Prefill Umum (tanpa jadwal_pertemuan_id)
        $resUmum = $this->actingAs($f['guru1'])->get(route('guru.tugas.create', [
            'pengajaran_id' => $f['pengajaran1']->id,
            'dari_mapel'    => $f['pengajaran1']->id,
        ]));
        $resUmum->assertOk();
        $resUmum->assertSee('Umum (Tanpa Pertemuan)');

        // Guru lain membuka form dengan pengajaran milik guru1 ditolak (403)
        $this->actingAs($f['guru2'])->get(route('guru.materi.create', [
            'pengajaran_id' => $f['pengajaran1']->id,
        ]))->assertStatus(403);

        // Parameter dari_mapel berisi URL bebas atau id guru lain ditolak (403)
        $this->actingAs($f['guru1'])->get(route('guru.materi.create', [
            'pengajaran_id' => $f['pengajaran1']->id,
            'dari_mapel'    => 'https://evil.example.com',
        ]))->assertStatus(403);

        $this->actingAs($f['guru1'])->get(route('guru.materi.create', [
            'pengajaran_id' => $f['pengajaran1']->id,
            'dari_mapel'    => $f['pengajaran2']->id,
        ]))->assertStatus(403);
    }

    public function test_foreign_pertemuan_is_rejected_on_materi_tugas_and_kuis(): void
    {
        Storage::fake('private');
        $f = $this->createFixture();

        $this->actingAs($f['guru1'])->post(route('guru.materi.store'), [
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $f['pertemuanGuru2']->id,
            'judul'               => 'Materi Pertemuan Asing',
            'file_materi'         => UploadedFile::fake()->create('modul.pdf', 50, 'application/pdf'),
        ])->assertSessionHasErrors('jadwal_pertemuan_id');

        $this->actingAs($f['guru1'])->post(route('guru.tugas.store'), [
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $f['pertemuanGuru2']->id,
            'judul'               => 'Tugas Pertemuan Asing',
            'deskripsi'           => 'Instruksi',
            'tipe_pengumpulan'    => 'teks',
            'batas_pengumpulan'   => now()->addDays(2)->format('Y-m-d H:i'),
        ])->assertSessionHasErrors('jadwal_pertemuan_id');

        $this->actingAs($f['guru1'])->post(route('guru.kuis.store'), [
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $f['pertemuanGuru2']->id,
            'judul'               => 'Kuis Pertemuan Asing',
            'durasi_menit'        => 30,
            'max_percobaan'       => 1,
            'waktu_mulai'         => now()->format('Y-m-d H:i'),
            'waktu_selesai'       => now()->addHours(2)->format('Y-m-d H:i'),
        ])->assertSessionHasErrors('jadwal_pertemuan_id');
    }

    public function test_crud_with_dari_mapel_redirects_to_mapel_and_without_param_keeps_old_behavior(): void
    {
        Storage::fake('private');
        $f = $this->createFixture();

        // 1. Materi dengan dari_mapel -> redirect ke guru.mapel.show
        $resMateri = $this->actingAs($f['guru1'])->post(route('guru.materi.store'), [
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $f['pertemuanAkanDatang']->id,
            'dari_mapel'          => $f['pengajaran1']->id,
            'judul'               => 'Materi 2B Kembali Mapel',
            'urutan'              => 1,
            'is_published'        => '0',
            'file_materi'         => UploadedFile::fake()->create('bab1.pdf', 50, 'application/pdf'),
        ]);
        $resMateri->assertRedirect(route('guru.mapel.show', $f['pengajaran1']));
        $resMateri->assertSessionHas('success');

        $materi = Materi::where('judul', 'Materi 2B Kembali Mapel')->firstOrFail();
        $this->assertSame($f['pertemuanAkanDatang']->id, $materi->jadwal_pertemuan_id);
        $this->assertFalse($materi->is_published);

        // Materi tanpa dari_mapel -> tetap redirect ke guru.materi.index
        $this->actingAs($f['guru1'])->post(route('guru.materi.store'), [
            'pengajaran_id' => $f['pengajaran1']->id,
            'judul'         => 'Materi Lama Tanpa Param',
            'file_materi'   => UploadedFile::fake()->create('lama.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('guru.materi.index', ['pengajaran_id' => $f['pengajaran1']->id]));

        // 2. Kuis dengan dari_mapel -> redirect ke guru.kuis.soal dengan dari_mapel & tampil "Kembali ke Ruang Mapel"
        $resKuis = $this->actingAs($f['guru1'])->post(route('guru.kuis.store'), [
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $f['pertemuanAkanDatang']->id,
            'dari_mapel'          => $f['pengajaran1']->id,
            'judul'               => 'Kuis 2B Mapel',
            'durasi_menit'        => 20,
            'max_percobaan'       => 1,
            'waktu_mulai'         => now()->format('Y-m-d H:i'),
            'waktu_selesai'       => now()->addDays(1)->format('Y-m-d H:i'),
        ]);
        $kuis = Kuis::where('judul', 'Kuis 2B Mapel')->firstOrFail();
        $resKuis->assertRedirect(route('guru.kuis.soal', ['kuis' => $kuis, 'dari_mapel' => $f['pengajaran1']->id]));

        $this->actingAs($f['guru1'])
            ->get(route('guru.kuis.soal', ['kuis' => $kuis, 'dari_mapel' => $f['pengajaran1']->id]))
            ->assertOk()
            ->assertSee('Kembali ke Ruang Mapel');

        // 3. Tugas dengan dari_mapel: store, update, destroy semuanya kembali ke guru.mapel.show
        $this->actingAs($f['guru1'])->post(route('guru.tugas.store'), [
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $f['pertemuanAkanDatang']->id,
            'dari_mapel'          => $f['pengajaran1']->id,
            'judul'               => 'Tugas 2B Mapel',
            'deskripsi'           => 'Kerjakan',
            'tipe_pengumpulan'    => 'teks',
            'batas_pengumpulan'   => now()->addDays(2)->format('Y-m-d H:i'),
        ])->assertRedirect(route('guru.mapel.show', $f['pengajaran1']));

        $tugas = Tugas::where('judul', 'Tugas 2B Mapel')->firstOrFail();

        // Guru lain tidak boleh mengubah/menghapus
        $this->actingAs($f['guru2'])->delete(route('guru.tugas.destroy', $tugas))->assertStatus(403);

        $this->actingAs($f['guru1'])->delete(route('guru.tugas.destroy', $tugas), [
            'dari_mapel' => $f['pengajaran1']->id,
        ])->assertRedirect(route('guru.mapel.show', $f['pengajaran1']));
    }

    public function test_belum_diabsen_badge_only_appears_for_selesai_or_berlangsung_not_akan_datang(): void
    {
        $f = $this->createFixture();

        $res = $this->actingAs($f['guru1'])->get(route('guru.mapel.show', $f['pengajaran1']));
        $res->assertOk();

        // Pertemuan 1 (Selesai, tanpa absensi) harus menampilkan 1x "Belum diabsen", Pertemuan 2 (Akan Datang) tidak.
        $this->assertSame(1, substr_count($res->getContent(), 'Belum diabsen'));
    }
}
