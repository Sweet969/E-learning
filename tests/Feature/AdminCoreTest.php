<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCoreTest extends TestCase
{
    use DatabaseTransactions;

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
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'SBK',
            'nama'            => 'Seni Budaya dan Keterampilan',
            'deskripsi'       => 'Pelajaran seni dan budaya',
        ]);

        $response->assertRedirect(route('admin.mapel.index', ['tahun_ajaran_id' => $this->ta->id]));
        $mapel = MataPelajaran::where('kode', 'SBK')->first();
        $this->assertNotNull($mapel);
        $this->assertEquals('Seni Budaya dan Keterampilan', $mapel->nama);

        // Update
        $responseUpdate = $this->actingAs($this->admin)->put(route('admin.mapel.update', $mapel), [
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'SBK',
            'nama'            => 'Seni Budaya & Prakarya',
            'deskripsi'       => 'Pembaruan deskripsi',
        ]);

        $responseUpdate->assertRedirect(route('admin.mapel.index', ['tahun_ajaran_id' => $this->ta->id]));
        $mapel->refresh();
        $this->assertEquals('Seni Budaya & Prakarya', $mapel->nama);

        // Delete
        $responseDelete = $this->actingAs($this->admin)->delete(route('admin.mapel.destroy', $mapel));
        $responseDelete->assertRedirect(route('admin.mapel.index', ['tahun_ajaran_id' => $this->ta->id]));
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

    // ==========================================
    // 6. PROTEKSI ADMIN (SEC-LOW-01)
    // ==========================================

    public function test_admin_cannot_demote_self_via_update(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
            'name'      => $this->admin->name,
            'nip_nis'   => $this->admin->nip_nis,
            'role'      => 'guru',
            'is_active' => '1',
        ]);

        $response->assertSessionHas('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        $this->admin->refresh();
        $this->assertEquals('admin', $this->admin->role);
    }

    public function test_admin_cannot_deactivate_self_via_update(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
            'name'      => $this->admin->name,
            'nip_nis'   => $this->admin->nip_nis,
            'role'      => 'admin',
            'is_active' => '0',
        ]);

        $response->assertSessionHas('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        $this->admin->refresh();
        $this->assertTrue($this->admin->is_active);
    }

    public function test_admin_can_update_own_profile_info(): void
    {
        $originalName = $this->admin->name;

        try {
            $response = $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
                'name'      => 'Administrator MH YASIN Updated',
                'nip_nis'   => $this->admin->nip_nis,
                'role'      => 'admin',
                'is_active' => '1',
            ]);

            $response->assertRedirect(route('admin.users.index', ['role' => 'admin']));
            $response->assertSessionHas('success');

            $this->admin->refresh();
            $this->assertEquals('Administrator MH YASIN Updated', $this->admin->name);
        } finally {
            $this->admin->update(['name' => $originalName]);
        }
    }

    public function test_admin_can_change_own_password(): void
    {
        try {
            $response = $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
                'name'      => $this->admin->name,
                'nip_nis'   => $this->admin->nip_nis,
                'role'      => 'admin',
                'password'  => 'newadminsecret999',
                'is_active' => '1',
            ]);

            $response->assertRedirect(route('admin.users.index', ['role' => 'admin']));
            $response->assertSessionHas('success');

            $this->admin->refresh();
            $this->assertTrue(Hash::check('newadminsecret999', $this->admin->password));
        } finally {
            $this->admin->update(['password' => Hash::make('admin123')]);
        }
    }

    public function test_admin_cannot_deactivate_or_demote_last_active_admin(): void
    {
        // Cleanup sisa data tes jika ada
        User::whereIn('nip_nis', ['ADMINTEST003', 'ADMINCALLER99'])->forceDelete();

        // 1. Buat admin kedua yang berstatus AKTIF
        $admin2 = User::create([
            'name'      => 'Admin Kedua Aktif',
            'nip_nis'   => 'ADMINTEST003',
            'role'      => 'admin',
            'password'  => Hash::make('password123'),
            'is_active' => true,
        ]);

        try {
            // Nonaktifkan admin utama sehingga admin2 menjadi SATU-SATUNYA admin aktif
            $this->admin->update(['is_active' => false]);
            $this->assertEquals(1, User::admin()->aktif()->count());

            // 2. Coba demote admin2 (admin aktif terakhir) via update
            $resDemote = $this->actingAs($admin2)->put(route('admin.users.update', $admin2), [
                'name'      => $admin2->name,
                'nip_nis'   => $admin2->nip_nis,
                'role'      => 'siswa',
                'is_active' => '1',
            ]);
            $resDemote->assertSessionHas('error');
            $admin2->refresh();
            $this->assertEquals('admin', $admin2->role);

            // 3. Coba nonaktifkan admin2 (admin aktif terakhir) via update
            $resDeact = $this->actingAs($admin2)->put(route('admin.users.update', $admin2), [
                'name'      => $admin2->name,
                'nip_nis'   => $admin2->nip_nis,
                'role'      => 'admin',
                'is_active' => '0',
            ]);
            $resDeact->assertSessionHas('error');
            $admin2->refresh();
            $this->assertTrue($admin2->is_active);

            // 4. Coba toggleActive admin2 dari user admin lain (setelah reaktifkan admin 1 lalu nonaktifkan kembali)
            // Coba toggleActive pada admin2 saat admin2 adalah admin aktif terakhir
            $resToggleLast = $this->actingAs($admin2)->post(route('admin.users.toggle-active', $admin2));
            // Karena self-toggle, dicegah oleh error self
            $resToggleLast->assertSessionHas('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');

            // Aktifkan admin 1 kembali, lalu ubah role admin 1 menjadi non-admin sementara agar admin2 jadi admin aktif tunggal
            $this->admin->update(['is_active' => true, 'role' => 'guru']);
            $this->assertEquals(1, User::admin()->aktif()->count());

            // Buat admin caller yang disimulasikan (role admin, tetapi sudah dinonaktifkan di DB / sesi konkurensi)
            $adminCaller = User::create([
                'name'      => 'Admin Caller Sim',
                'nip_nis'   => 'ADMINCALLER99',
                'role'      => 'admin',
                'password'  => Hash::make('password123'),
                'is_active' => false,
            ]);

            // 5. Coba demote admin aktif terakhir oleh admin lain dalam situasi konkurensi
            $resDemoteLast = $this->withoutMiddleware(\App\Http\Middleware\RoleMiddleware::class)
                ->actingAs($adminCaller)
                ->put(route('admin.users.update', $admin2), [
                    'name'      => $admin2->name,
                    'nip_nis'   => $admin2->nip_nis,
                    'role'      => 'siswa',
                    'is_active' => '1',
                ]);
            $resDemoteLast->assertSessionHas('error', 'Tidak dapat mengubah role administrator aktif terakhir.');
            $admin2->refresh();
            $this->assertEquals('admin', $admin2->role);

            // 6. Coba deactive admin aktif terakhir oleh admin lain dalam situasi konkurensi
            $resDeactLast = $this->withoutMiddleware(\App\Http\Middleware\RoleMiddleware::class)
                ->actingAs($adminCaller)
                ->put(route('admin.users.update', $admin2), [
                    'name'      => $admin2->name,
                    'nip_nis'   => $admin2->nip_nis,
                    'role'      => 'admin',
                    'is_active' => '0',
                ]);
            $resDeactLast->assertSessionHas('error', 'Tidak dapat menonaktifkan administrator aktif terakhir.');
            $admin2->refresh();
            $this->assertTrue($admin2->is_active);

            // 7. Coba toggleActive admin aktif terakhir
            $resToggle = $this->withoutMiddleware(\App\Http\Middleware\RoleMiddleware::class)
                ->actingAs($adminCaller)
                ->post(route('admin.users.toggle-active', $admin2));
            $resToggle->assertSessionHas('error', 'Tidak dapat menonaktifkan administrator aktif terakhir.');
            $admin2->refresh();
            $this->assertTrue($admin2->is_active);

            // 8. Coba destroy admin2 (admin aktif terakhir)
            $resDestroy = $this->withoutMiddleware(\App\Http\Middleware\RoleMiddleware::class)
                ->actingAs($adminCaller)
                ->delete(route('admin.users.destroy', $admin2));
            $resDestroy->assertSessionHas('error', 'Tidak dapat menghapus administrator aktif terakhir.');
            $this->assertDatabaseHas('users', ['id' => $admin2->id]);

            $adminCaller->forceDelete();
        } finally {
            $this->admin->update(['is_active' => true, 'role' => 'admin']);
            User::whereIn('nip_nis', ['ADMINTEST003', 'ADMINCALLER99'])->forceDelete();
        }
    }

    public function test_admin_can_manage_other_admin_when_multiple_active_admins_exist(): void
    {
        $admin2 = User::create([
            'name'      => 'Admin Kedua Test',
            'nip_nis'   => 'ADMINTEST004',
            'role'      => 'admin',
            'password'  => Hash::make('password123'),
            'is_active' => true,
        ]);

        try {
            // Karena $this->admin tetap aktif, $this->admin dapat menonaktifkan $admin2 via update
            $response = $this->actingAs($this->admin)->put(route('admin.users.update', $admin2), [
                'name'      => $admin2->name,
                'nip_nis'   => $admin2->nip_nis,
                'role'      => 'admin',
                'is_active' => '0',
            ]);
            $response->assertSessionHas('success');
            $admin2->refresh();
            $this->assertFalse($admin2->is_active);

            // Aktifkan kembali via toggleActive
            $resToggle = $this->actingAs($this->admin)->post(route('admin.users.toggle-active', $admin2));
            $resToggle->assertSessionHas('success');
            $admin2->refresh();
            $this->assertTrue($admin2->is_active);

            // Ubah role $admin2 menjadi guru via update (diizinkan karena $this->admin tetap admin aktif)
            $resDemote = $this->actingAs($this->admin)->put(route('admin.users.update', $admin2), [
                'name'      => $admin2->name,
                'nip_nis'   => $admin2->nip_nis,
                'role'      => 'guru',
                'is_active' => '1',
            ]);
            $resDemote->assertSessionHas('success');
            $admin2->refresh();
            $this->assertEquals('guru', $admin2->role);
        } finally {
            $admin2->forceDelete();
        }
    }

    public function test_normal_user_update_works_normally(): void
    {
        $guru = $this->guru1;
        $originalName = $guru->name;

        try {
            $response = $this->actingAs($this->admin)->put(route('admin.users.update', $guru), [
                'name'      => 'Guru 1 Name Updated',
                'nip_nis'   => $guru->nip_nis,
                'role'      => 'guru',
                'is_active' => '1',
            ]);

            $response->assertRedirect(route('admin.users.index', ['role' => 'guru']));
            $response->assertSessionHas('success');

            $guru->refresh();
            $this->assertEquals('Guru 1 Name Updated', $guru->name);
        } finally {
            $guru->update(['name' => $originalName]);
        }
    }
}
