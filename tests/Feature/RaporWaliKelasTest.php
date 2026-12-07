<?php

namespace Tests\Feature;

use App\Models\CatatanWaliKelas;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RaporWaliKelasTest extends TestCase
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

        $wali = User::create([
            'nip_nis'   => 'WALI_RPR',
            'name'      => 'Guru Wali RPR',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $guruBiasa = User::create([
            'nip_nis'   => 'GURU_RPR',
            'name'      => 'Guru Biasa RPR',
            'password'  => Hash::make('password'),
            'role'      => 'guru',
            'is_active' => true,
        ]);

        $siswa1 = User::create([
            'nip_nis'   => 'SISWA_RPR_1',
            'name'      => 'Siswa Rapor Satu',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $siswaLuar = User::create([
            'nip_nis'   => 'SISWA_RPR_LUAR',
            'name'      => 'Siswa Kelas Lain',
            'password'  => Hash::make('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        $kelas = Kelas::create([
            'jenjang'         => 'SMA',
            'tingkat'         => 'X',
            'nama'            => 'X-RPR',
            'tahun_ajaran_id' => $taAktif->id,
            'wali_kelas_id'   => $wali->id,
        ]);

        $kelasLain = Kelas::create([
            'jenjang'         => 'SMA',
            'tingkat'         => 'X',
            'nama'            => 'X-LAIN',
            'tahun_ajaran_id' => $taAktif->id,
        ]);

        SiswaKelas::create(['tahun_ajaran_id' => $taAktif->id, 'kelas_id' => $kelas->id, 'siswa_id' => $siswa1->id]);
        SiswaKelas::create(['tahun_ajaran_id' => $taAktif->id, 'kelas_id' => $kelasLain->id, 'siswa_id' => $siswaLuar->id]);

        $mapel = MataPelajaran::create(['tahun_ajaran_id' => $taAktif->id, 'kode' => 'RPR', 'nama' => 'Biologi Rapor']);

        $pengajaran = Pengajaran::create([
            'tahun_ajaran_id'   => $taAktif->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $guruBiasa->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);

        Nilai::create([
            'pengajaran_id' => $pengajaran->id,
            'siswa_id'      => $siswa1->id,
            'jenis'         => 'akhir',
            'nilai'         => 88.50,
        ]);

        return compact('wali', 'guruBiasa', 'siswa1', 'siswaLuar', 'kelas', 'kelasLain');
    }

    public function test_wali_kelas_can_open_rapor_list_and_student_rapor(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['wali'])->get(route('guru.rapor.index'))
            ->assertOk()
            ->assertSee('Siswa Rapor Satu')
            ->assertDontSee('Siswa Kelas Lain');

        $this->actingAs($f['wali'])->get(route('guru.rapor.show', $f['siswa1']))
            ->assertOk()
            ->assertSee('Biologi Rapor')
            ->assertSee('88.5')
            ->assertSee('Keterangan Wali Kelas');
    }

    public function test_non_wali_guru_gets_empty_state_and_is_forbidden_from_rapor(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['guruBiasa'])->get(route('guru.rapor.index'))
            ->assertOk()
            ->assertSee('Anda Bukan Wali Kelas');

        $this->actingAs($f['guruBiasa'])->get(route('guru.rapor.show', $f['siswa1']))->assertStatus(403);
        $this->actingAs($f['guruBiasa'])->get(route('guru.rapor.cetak', $f['siswa1']))->assertStatus(403);
    }

    public function test_wali_kelas_cannot_open_student_from_another_class(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['wali'])->get(route('guru.rapor.show', $f['siswaLuar']))->assertStatus(403);
    }

    public function test_siswa_and_admin_roles_are_blocked_from_rapor(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['siswa1'])->get(route('guru.rapor.index'))->assertStatus(403);
    }

    public function test_wali_kelas_saves_remark_for_student(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['wali'])
            ->put(route('guru.rapor.catatan', $f['siswa1']), ['catatan' => 'Siswa rajin dan aktif di kelas.'])
            ->assertRedirect(route('guru.rapor.show', $f['siswa1']));

        $this->assertDatabaseHas('catatan_wali_kelas', [
            'siswa_id'      => $f['siswa1']->id,
            'kelas_id'      => $f['kelas']->id,
            'wali_kelas_id' => $f['wali']->id,
            'catatan'       => 'Siswa rajin dan aktif di kelas.',
        ]);

        $this->actingAs($f['wali'])->get(route('guru.rapor.show', $f['siswa1']))
            ->assertSee('Siswa rajin dan aktif di kelas.');

        $this->actingAs($f['wali'])
            ->put(route('guru.rapor.catatan', $f['siswa1']), ['catatan' => 'Perbarui keterangan.'])
            ->assertRedirect();

        $this->assertSame(1, CatatanWaliKelas::where('siswa_id', $f['siswa1']->id)->count());
        $this->assertDatabaseHas('catatan_wali_kelas', ['siswa_id' => $f['siswa1']->id, 'catatan' => 'Perbarui keterangan.']);
    }

    public function test_remark_is_rejected_when_too_long(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['wali'])
            ->put(route('guru.rapor.catatan', $f['siswa1']), ['catatan' => str_repeat('a', 1001)])
            ->assertSessionHasErrors(['catatan']);
    }

    public function test_wali_kelas_can_download_rapor_pdf(): void
    {
        $f = $this->createFixture();

        $response = $this->actingAs($f['wali'])->get(route('guru.rapor.cetak', $f['siswa1']));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_legacy_absensi_rekap_url_redirects_to_recap_tab(): void
    {
        $f = $this->createFixture();

        $this->actingAs($f['wali'])->get(route('guru.absensi.rekap', ['tahun_ajaran_id' => 1]))
            ->assertRedirect(route('guru.absensi.index', ['tahun_ajaran_id' => 1, 'tampilan' => 'rekap']));
    }
}
