<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCoreTest extends TestCase
{
    protected User $admin;
    protected User $guru1;
    protected User $guru2;
    protected User $siswa1;
    protected TahunAjaran $ta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin  = User::where('nip_nis', 'ADMIN001')->first();
        $this->guru1  = User::where('nip_nis', '197501012000031001')->first();
        $this->guru2  = User::where('nip_nis', '198205122005012003')->first();
        $this->siswa1 = User::where('nip_nis', '20240001')->first();
        $this->ta     = TahunAjaran::where('is_aktif', true)->first();
    }

    // ==========================================
    // 1. TAHUN AJARAN TESTS
    // ==========================================

    public function test_admin_can_view_tahun_ajaran_list(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.tahun-ajaran.index'));
        $response->assertStatus(200);
        $response->assertSee('Manajemen Tahun Ajaran');
    }

    public function test_admin_can_create_tahun_ajaran_and_only_one_is_active(): void
    {
        $initialActiveStatus = $this->ta->is_aktif;
        $maxIdBefore = TahunAjaran::withTrashed()->max('id') ?? 0;
        $newTa = null;

        try {
            $response = $this->actingAs($this->admin)->post(route('admin.tahun-ajaran.store'), [
                'nama'            => '2025/2026',
                'semester'        => 'ganjil',
                'tanggal_mulai'   => '2025-07-15',
                'tanggal_selesai' => '2025-12-20',
                'is_aktif'        => '1',
            ]);

            $response->assertRedirect(route('admin.tahun-ajaran.index'));

            // Cek bahwa tahun ajaran baru berstatus aktif
            $newTa = TahunAjaran::where('id', '>', $maxIdBefore)->where('nama', '2025/2026')->first();
            $this->assertNotNull($newTa);
            $this->assertTrue($newTa->is_aktif);

            // Tahun ajaran sebelumnya harus menjadi nonaktif
            $this->ta->refresh();
            $this->assertFalse($this->ta->is_aktif);
        } finally {
            // Kembalikan ke keadaan semula agar data seeder tetap konsisten
            if (isset($this->ta)) {
                $this->ta->update(['is_aktif' => $initialActiveStatus]);
            }

            // Bersihkan tahun ajaran yang dibuat oleh pengujian ini secara permanen (forceDelete)
            $targetDelete = $newTa ?? TahunAjaran::withTrashed()->where('id', '>', $maxIdBefore)->where('nama', '2025/2026')->first();
            if ($targetDelete) {
                $targetDelete->forceDelete();
            }
        }
    }

    public function test_admin_cannot_delete_tahun_ajaran_with_existing_classes(): void
    {
        $response = $this->actingAs($this->admin)->delete(route('admin.tahun-ajaran.destroy', $this->ta));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('tahun_ajaran', ['id' => $this->ta->id]);
    }

    // ==========================================
    // 2. MATA PELAJARAN TESTS
    // ==========================================

    public function test_admin_can_create_and_update_mata_pelajaran(): void
    {
        // Create
        $response = $this->actingAs($this->admin)->post(route('admin.mapel.store'), [
            'kode'      => 'SBK',
            'nama'      => 'Seni Budaya dan Keterampilan',
            'deskripsi' => 'Pelajaran seni dan budaya',
        ]);

        $response->assertRedirect(route('admin.mapel.index'));
        $mapel = MataPelajaran::where('kode', 'SBK')->first();
        $this->assertNotNull($mapel);
        $this->assertEquals('Seni Budaya dan Keterampilan', $mapel->nama);

        // Update
        $responseUpdate = $this->actingAs($this->admin)->put(route('admin.mapel.update', $mapel), [
            'kode'      => 'SBK',
            'nama'      => 'Seni Budaya & Prakarya',
            'deskripsi' => 'Pembaruan deskripsi',
        ]);

        $responseUpdate->assertRedirect(route('admin.mapel.index'));
        $mapel->refresh();
        $this->assertEquals('Seni Budaya & Prakarya', $mapel->nama);

        // Delete
        $responseDelete = $this->actingAs($this->admin)->delete(route('admin.mapel.destroy', $mapel));
        $responseDelete->assertRedirect(route('admin.mapel.index'));
        $this->assertDatabaseMissing('mata_pelajaran', ['kode' => 'SBK']);
    }

    // ==========================================
    // 3. KELAS & SISWA KELAS TESTS
    // ==========================================

    public function test_admin_can_create_kelas(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.kelas.store'), [
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VIII',
            'nama'            => 'B',
            'wali_kelas_id'   => null,
        ]);

        $response->assertRedirect();
        $kelas = Kelas::where('tingkat', 'VIII')->where('nama', 'B')->first();
        $this->assertNotNull($kelas);

        $kelas->delete();
    }

    public function test_wali_kelas_cannot_be_assigned_twice_in_same_tahun_ajaran(): void
    {
        // Guru 1 sudah menjadi wali kelas di kelas VII-A (dari seeder)
        $response = $this->actingAs($this->admin)->post(route('admin.kelas.store'), [
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VIII',
            'nama'            => 'C',
            'wali_kelas_id'   => $this->guru1->id,
        ]);

        $response->assertSessionHasErrors('wali_kelas_id');
    }

    public function test_admin_can_add_and_remove_siswa_from_kelas(): void
    {
        // Buat kelas baru sementara
        $tempKelas = Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'IX',
            'nama'            => 'Z',
        ]);

        // Siswa baru sementara yang belum terdaftar di kelas manapun
        $tempSiswa = User::create([
            'name'      => 'Siswa Uji Coba',
            'nip_nis'   => '99990001',
            'password'  => Hash::make('secret123'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        // Add siswa to temp kelas
        $responseAdd = $this->actingAs($this->admin)->post(route('admin.kelas.siswa.add', $tempKelas), [
            'siswa_id' => $tempSiswa->id,
        ]);

        $responseAdd->assertSessionHas('success');
        $this->assertDatabaseHas('siswa_kelas', [
            'kelas_id' => $tempKelas->id,
            'siswa_id' => $tempSiswa->id,
        ]);

        // Remove siswa from temp kelas
        $responseRemove = $this->actingAs($this->admin)->delete(route('admin.kelas.siswa.remove', [
            'kelas' => $tempKelas,
            'siswa' => $tempSiswa,
        ]));

        $responseRemove->assertSessionHas('success');
        $this->assertDatabaseMissing('siswa_kelas', [
            'kelas_id' => $tempKelas->id,
            'siswa_id' => $tempSiswa->id,
        ]);

        $tempKelas->delete();
        $tempSiswa->forceDelete();
    }

    // ==========================================
    // 4. PENGGUNA & RESET PASSWORD TESTS
    // ==========================================

    public function test_admin_can_create_user_and_toggle_active(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name'      => 'Guru Baru Test',
            'nip_nis'   => '199001012020011999',
            'role'      => 'guru',
            'password'  => 'password123',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.users.index', ['role' => 'guru']));

        $user = User::where('nip_nis', '199001012020011999')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('password123', $user->password));

        // Toggle active
        $this->actingAs($this->admin)->post(route('admin.users.toggle-active', $user));
        $user->refresh();
        $this->assertFalse($user->is_active);

        // Reset password oleh Admin
        $responseReset = $this->actingAs($this->admin)->post(route('admin.users.reset-password', $user), [
            'password'              => 'newadminreset123',
            'password_confirmation' => 'newadminreset123',
        ]);

        $responseReset->assertSessionHas('success');
        $user->refresh();
        $this->assertTrue(Hash::check('newadminreset123', $user->password));

        $user->forceDelete();
    }

    public function test_admin_cannot_deactivate_or_delete_self(): void
    {
        // Toggle self
        $responseToggle = $this->actingAs($this->admin)->post(route('admin.users.toggle-active', $this->admin));
        $responseToggle->assertSessionHas('error');
        $this->admin->refresh();
        $this->assertTrue($this->admin->is_active);

        // Delete self
        $responseDelete = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin));
        $responseDelete->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    // ==========================================
    // 5. PENGAJARAN TESTS
    // ==========================================

    public function test_admin_can_assign_guru_and_duplicate_is_rejected(): void
    {
        $kelas = Kelas::where('nama', 'A')->first();
        $mapelPai = MataPelajaran::where('kode', 'PAI')->first();

        // Assign PAI to Guru 2 on Kelas VII-A
        $response = $this->actingAs($this->admin)->post(route('admin.pengajaran.store'), [
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $this->guru2->id,
            'mata_pelajaran_id' => $mapelPai->id,
        ]);

        $response->assertRedirect();
        $pengajaran = Pengajaran::where('tahun_ajaran_id', $this->ta->id)
            ->where('kelas_id', $kelas->id)
            ->where('guru_id', $this->guru2->id)
            ->where('mata_pelajaran_id', $mapelPai->id)
            ->first();

        $this->assertNotNull($pengajaran);

        // Coba assign duplikat yang persis sama
        $responseDup = $this->actingAs($this->admin)->post(route('admin.pengajaran.store'), [
            'tahun_ajaran_id'   => $this->ta->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $this->guru2->id,
            'mata_pelajaran_id' => $mapelPai->id,
        ]);

        $responseDup->assertSessionHasErrors('mata_pelajaran_id');

        $pengajaran->delete();
    }
}
