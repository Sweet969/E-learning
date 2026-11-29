<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Materi;
use App\Models\Pengajaran;
use App\Models\PolaJadwal;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PolaJadwalSyncTest extends TestCase
{
    use DatabaseTransactions;

    private function createFixture(): array
    {
        Carbon::setTestNow(Carbon::parse('2026-08-10 08:00:00', 'Asia/Jakarta'));
        TahunAjaran::query()->update(['is_aktif' => false]);

        $ta = TahunAjaran::create([
            'nama'            => '2026/2027',
            'semester'        => 'ganjil',
            'tanggal_mulai'   => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_aktif'        => true,
        ]);

        $admin = User::create([
            'nip_nis'   => 'ADMIN_2C',
            'name'      => 'Admin 2C',
            'password'  => Hash::make('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        $guru = User::create([
            'nip_nis'   => 'GURU_2C',
            'name'      => 'Guru 2C',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $siswa = User::create([
            'nip_nis'   => 'SISWA_2C',
            'name'      => 'Siswa 2C',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $kelas = Kelas::create(['jenjang' => 'SMA', 'tingkat' => 'X', 'nama' => 'X-2C', 'tahun_ajaran_id' => $ta->id]);
        SiswaKelas::create(['tahun_ajaran_id' => $ta->id, 'kelas_id' => $kelas->id, 'siswa_id' => $siswa->id]);

        $mapel1 = MataPelajaran::create(['tahun_ajaran_id' => $ta->id, 'kode' => '2C-1', 'nama' => 'Matematika 2C']);
        $mapel2 = MataPelajaran::create(['tahun_ajaran_id' => $ta->id, 'kode' => '2C-2', 'nama' => 'Fisika 2C']);

        $pengajaran1 = Pengajaran::create([
            'tahun_ajaran_id'   => $ta->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $guru->id,
            'mata_pelajaran_id' => $mapel1->id,
        ]);

        $pengajaran2 = Pengajaran::create([
            'tahun_ajaran_id'   => $ta->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $guru->id,
            'mata_pelajaran_id' => $mapel2->id,
        ]);

        return compact('ta', 'admin', 'guru', 'siswa', 'kelas', 'pengajaran1', 'pengajaran2');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_langsung_konfirmasi_active_and_inactive_and_visibility_in_ruang_mapel(): void
    {
        $f = $this->createFixture();

        // 1. langsung_konfirmasi = 1 -> langsung Dikonfirmasi dan tampil di guru & siswa
        $this->actingAs($f['admin'])->post(route('admin.jadwal.pola.store'), [
            'pengajaran_id'       => $f['pengajaran1']->id,
            'hari'                => 'senin',
            'jam_mulai'           => '08:00',
            'jam_selesai'         => '09:30',
            'tanggal_mulai'       => '2026-08-17',
            'tanggal_selesai'     => '2026-08-24',
            'auto_generate'       => '1',
            'langsung_konfirmasi' => '1',
        ])->assertRedirect();

        $confirmedMeetings = JadwalPertemuan::where('pengajaran_id', $f['pengajaran1']->id)->get();
        $this->assertCount(2, $confirmedMeetings);
        $this->assertTrue($confirmedMeetings->every(fn($j) => $j->isDikonfirmasi()));

        $this->actingAs($f['guru'])->get(route('guru.mapel.show', $f['pengajaran1']))
            ->assertOk()
            ->assertSee('2 Pertemuan');
        $this->actingAs($f['siswa'])->get(route('siswa.mapel.show', $f['pengajaran1']))
            ->assertOk()
            ->assertSee('2 Pertemuan');

        // 2. langsung_konfirmasi = 0 -> tetap Draft dan TIDAK tampil di guru & siswa
        $this->actingAs($f['admin'])->post(route('admin.jadwal.pola.store'), [
            'pengajaran_id'       => $f['pengajaran2']->id,
            'hari'                => 'selasa',
            'jam_mulai'           => '08:00',
            'jam_selesai'         => '09:30',
            'tanggal_mulai'       => '2026-08-18',
            'tanggal_selesai'     => '2026-08-25',
            'auto_generate'       => '1',
            'langsung_konfirmasi' => '0',
        ])->assertRedirect();

        $draftMeetings = JadwalPertemuan::where('pengajaran_id', $f['pengajaran2']->id)->get();
        $this->assertCount(2, $draftMeetings);
        $this->assertTrue($draftMeetings->every(fn($j) => $j->isDraft()));

        $this->actingAs($f['guru'])->get(route('guru.mapel.show', $f['pengajaran2']))
            ->assertOk()
            ->assertSee('Belum ada pertemuan terkonfirmasi');
        $this->actingAs($f['siswa'])->get(route('siswa.mapel.show', $f['pengajaran2']))
            ->assertOk()
            ->assertSee('Belum ada pertemuan terkonfirmasi');
    }

    public function test_sync_from_pola_only_updates_upcoming_empty_meetings_and_reports_conflicts(): void
    {
        $f = $this->createFixture();

        // Pola Senin 07:30-09:00 dari 2026-08-03 (lampau) sampai 2026-08-31 (mendatang)
        $pola = PolaJadwal::create([
            'pengajaran_id'   => $f['pengajaran1']->id,
            'hari'            => 'senin',
            'jam_mulai'       => '07:30:00',
            'jam_selesai'     => '09:00:00',
            'tanggal_mulai'   => '2026-08-03',
            'tanggal_selesai' => '2026-08-31',
        ]);

        // Generate langsung konfirmasi (3 Aug, 10 Aug 07:30 [lampau krn now 08:00], 17 Aug, 24 Aug, 31 Aug)
        $this->actingAs($f['admin'])->post(route('admin.jadwal.pola.generate', $pola), [
            'langsung_konfirmasi' => '1',
        ])->assertRedirect();

        $meetings = JadwalPertemuan::where('pola_jadwal_id', $pola->id)->orderBy('tanggal')->get()->keyBy(fn($m) => $m->tanggal->format('Y-m-d'));

        // Beri absensi pada 17 Aug
        Absensi::create([
            'jadwal_pertemuan_id' => $meetings['2026-08-17']->id,
            'siswa_id'            => $f['siswa']->id,
            'status'              => 'hadir',
        ]);

        // Beri materi pada 24 Aug
        Materi::create([
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $meetings['2026-08-24']->id,
            'judul'               => 'Materi Terikat 24 Aug',
            'urutan'              => 1,
            'is_published'        => true,
        ]);

        // Buat jadwal bentrok di pengajaran2 pada 31 Aug jam 10:00-11:30
        JadwalPertemuan::create([
            'pengajaran_id'     => $f['pengajaran2']->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => '2026-08-31',
            'jam_mulai'         => '10:00:00',
            'jam_selesai'       => '11:30:00',
            'topik'             => 'Bentrok 31 Aug',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        // Ubah pola jam menjadi 10:00-11:30 dan perpanjang sampai 2026-09-07 (kosong mendatang baru)
        $this->actingAs($f['admin'])->put(route('admin.jadwal.pola.update', $pola), [
            'pengajaran_id'   => $f['pengajaran1']->id,
            'hari'            => 'senin',
            'jam_mulai'       => '10:00',
            'jam_selesai'     => '11:30',
            'tanggal_mulai'   => '2026-08-03',
            'tanggal_selesai' => '2026-09-07',
        ])->assertRedirect();

        // Sinkronkan!
        $resSync = $this->actingAs($f['admin'])->post(route('admin.jadwal.pola.sync', $pola));
        $resSync->assertRedirect();
        $resSync->assertSessionHas('success', fn($msg) => str_contains($msg, '1 dibuat') && str_contains($msg, '1 dilewati karena bentrok'));

        // Lampau (03 Aug) tetap 07:30
        $this->assertSame('07:30:00', $meetings['2026-08-03']->fresh()->jam_mulai);
        // Ber-absensi (17 Aug) tetap 07:30
        $this->assertSame('07:30:00', $meetings['2026-08-17']->fresh()->jam_mulai);
        // Ber-konten (24 Aug) tetap 07:30
        $this->assertSame('07:30:00', $meetings['2026-08-24']->fresh()->jam_mulai);
        // Bentrok (31 Aug) tetap 07:30
        $this->assertSame('07:30:00', $meetings['2026-08-31']->fresh()->jam_mulai);
        // Tanggal baru 2026-09-07 terbuat pada jam baru 10:00
        $this->assertDatabaseHas('jadwal_pertemuan', [
            'pola_jadwal_id'    => $pola->id,
            'tanggal'           => '2026-09-07',
            'jam_mulai'         => '10:00:00',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);
    }

    public function test_batalkan_detaches_content_to_umum_and_destroy_with_content_is_blocked(): void
    {
        $f = $this->createFixture();

        $pertemuan = JadwalPertemuan::create([
            'pengajaran_id'     => $f['pengajaran1']->id,
            'pertemuan_ke'      => 1,
            'tanggal'           => '2026-08-17',
            'jam_mulai'         => '08:00:00',
            'jam_selesai'       => '09:30:00',
            'topik'             => 'Pertemuan Libur',
            'status_konfirmasi' => JadwalPertemuan::STATUS_DIKONFIRMASI,
        ]);

        $materi = Materi::create([
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $pertemuan->id,
            'judul'               => 'Materi Pindah Umum',
            'urutan'              => 1,
            'is_published'        => true,
        ]);

        $tugas = Tugas::create([
            'pengajaran_id'       => $f['pengajaran1']->id,
            'jadwal_pertemuan_id' => $pertemuan->id,
            'judul'               => 'Tugas Pindah Umum',
            'deskripsi'           => 'Deskripsi',
            'tipe_pengumpulan'    => 'teks',
            'batas_pengumpulan'   => now()->addDays(10),
        ]);

        // Destroy pertemuan yang masih memiliki konten harus ditolak
        $resDestroy = $this->actingAs($f['admin'])->delete(route('admin.jadwal.destroy', $pertemuan));
        $resDestroy->assertRedirect();
        $resDestroy->assertSessionHas('error', fn($msg) => str_contains($msg, 'Batalkan'));
        $this->assertDatabaseHas('jadwal_pertemuan', ['id' => $pertemuan->id]);

        // Batalkan memindahkan 2 konten ke Umum dan status menjadi dibatalkan
        $resBatalkan = $this->actingAs($f['admin'])->post(route('admin.jadwal.batalkan', $pertemuan));
        $resBatalkan->assertRedirect();
        $resBatalkan->assertSessionHas('success', fn($msg) => str_contains($msg, '2 konten dipindahkan ke Materi & Tugas Umum'));

        $this->assertTrue($pertemuan->fresh()->isDibatalkan());
        $this->assertNull($materi->fresh()->jadwal_pertemuan_id);
        $this->assertNull($tugas->fresh()->jadwal_pertemuan_id);

        // Konten tetap tampil di bagian Umum Ruang Mapel siswa
        $this->actingAs($f['siswa'])->get(route('siswa.mapel.show', $f['pengajaran1']))
            ->assertOk()
            ->assertSee('Materi & Tugas Umum')
            ->assertSee('Materi Pindah Umum')
            ->assertSee('Tugas Pindah Umum');
    }

    public function test_non_admin_is_rejected_on_pola_and_sync_routes(): void
    {
        $f = $this->createFixture();

        $pola = PolaJadwal::create([
            'pengajaran_id'   => $f['pengajaran1']->id,
            'hari'            => 'senin',
            'jam_mulai'       => '08:00:00',
            'jam_selesai'     => '09:30:00',
            'tanggal_mulai'   => '2026-08-17',
            'tanggal_selesai' => '2026-08-24',
        ]);

        foreach ([$f['guru'], $f['siswa']] as $user) {
            $this->actingAs($user)->post(route('admin.jadwal.pola.store'), [])->assertStatus(403);
            $this->actingAs($user)->get(route('admin.jadwal.pola.edit', $pola))->assertStatus(403);
            $this->actingAs($user)->put(route('admin.jadwal.pola.update', $pola), [])->assertStatus(403);
            $this->actingAs($user)->post(route('admin.jadwal.pola.generate', $pola))->assertStatus(403);
            $this->actingAs($user)->post(route('admin.jadwal.pola.sync', $pola))->assertStatus(403);
        }
    }
}
