<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileSecurityTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $guru;
    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('role', 'admin')->firstOrFail();
        $this->guru  = User::where('role', 'guru')->firstOrFail();
        $this->siswa = User::where('role', 'siswa')->firstOrFail();
    }

    /**
     * 1. Pengguna tamu (guest) tidak boleh dapat mengakses rute profil.
     */
    public function test_guest_cannot_access_profile_routes(): void
    {
        $this->get(route('profil.show'))->assertRedirect(route('login'));
        $this->put(route('profil.update'), ['name' => 'Hacker'])->assertRedirect(route('login'));
        $this->put(route('profil.password.update'), ['password' => 'secret123'])->assertRedirect(route('login'));
        $this->get(route('profil.avatar'))->assertRedirect(route('login'));
    }

    /**
     * 2. Admin, Guru, dan Siswa dapat melihat halaman profil akun masing-masing.
     */
    public function test_admin_guru_and_siswa_can_view_own_profile(): void
    {
        // Admin
        $resAdmin = $this->actingAs($this->admin)->get(route('profil.show'));
        $resAdmin->assertOk();
        $resAdmin->assertSee($this->admin->name);
        $resAdmin->assertSee($this->admin->nip_nis);
        $resAdmin->assertSee('Administrator');

        // Guru
        $resGuru = $this->actingAs($this->guru)->get(route('profil.show'));
        $resGuru->assertOk();
        $resGuru->assertSee($this->guru->name);
        $resGuru->assertSee($this->guru->nip_nis);
        $resGuru->assertSee('Guru Pengampu');

        // Siswa
        $resSiswa = $this->actingAs($this->siswa)->get(route('profil.show'));
        $resSiswa->assertOk();
        $resSiswa->assertSee($this->siswa->name);
        $resSiswa->assertSee($this->siswa->nip_nis);
        $resSiswa->assertSee('Siswa');
    }

    /**
     * 3. Pengguna dapat memperbarui nama lengkap profil.
     */
    public function test_user_can_update_name(): void
    {
        $newName = 'Nama Baru Terverifikasi';

        $res = $this->actingAs($this->guru)->put(route('profil.update'), [
            'name' => $newName,
        ]);

        $res->assertRedirect(route('profil.show'));
        $res->assertSessionHas('success');
        $this->assertEquals($newName, $this->guru->fresh()->name);
    }

    /**
     * 4. Upaya manipulasi NIP/NIS, role, atau status akun ditolak / diabaikan (Fail-Closed).
     */
    public function test_user_cannot_tamper_nip_nis_role_or_active_status(): void
    {
        $originalNipNis = $this->siswa->nip_nis;
        $originalRole   = $this->siswa->role;
        $originalActive = $this->siswa->is_active;

        $res = $this->actingAs($this->siswa)->put(route('profil.update'), [
            'name'      => 'Siswa Tetap Aman',
            'nip_nis'   => '9999999999',
            'role'      => 'admin',
            'is_active' => false,
        ]);

        $res->assertRedirect(route('profil.show'));
        $refreshed = $this->siswa->fresh();

        $this->assertEquals('Siswa Tetap Aman', $refreshed->name);
        $this->assertEquals($originalNipNis, $refreshed->nip_nis, 'NIP/NIS tidak boleh dapat diubah oleh form profil!');
        $this->assertEquals($originalRole, $refreshed->role, 'Role pengguna tidak boleh dapat diubah oleh form profil!');
        $this->assertEquals($originalActive, $refreshed->is_active, 'Status aktif akun tidak boleh dapat diubah oleh form profil!');
    }

    /**
     * 5. Ganti password gagal jika password saat ini salah.
     */
    public function test_update_password_requires_correct_current_password(): void
    {
        $this->guru->update(['password' => Hash::make('password_lama_sah_123')]);
        $oldHash = $this->guru->fresh()->password;

        $res = $this->actingAs($this->guru)->put(route('profil.password.update'), [
            'current_password'      => 'password_salah_total',
            'password'              => 'password_baru_456',
            'password_confirmation' => 'password_baru_456',
        ]);

        $res->assertRedirect();
        $res->assertSessionHasErrors('current_password');
        $this->assertEquals($oldHash, $this->guru->fresh()->password, 'Password DB tidak boleh berubah jika password lama salah.');
    }

    /**
     * 6. Ganti password gagal jika konfirmasi tidak cocok atau panjang kurang dari 6 karakter.
     */
    public function test_update_password_requires_confirmation_and_min_length(): void
    {
        $this->guru->update(['password' => Hash::make('password_lama_sah_123')]);

        // Konfirmasi tidak cocok
        $res1 = $this->actingAs($this->guru)->put(route('profil.password.update'), [
            'current_password'      => 'password_lama_sah_123',
            'password'              => 'password_baru_123',
            'password_confirmation' => 'password_berbeda_456',
        ]);
        $res1->assertSessionHasErrors('password');

        // Kurang dari 6 karakter
        $res2 = $this->actingAs($this->guru)->put(route('profil.password.update'), [
            'current_password'      => 'password_lama_sah_123',
            'password'              => '12345',
            'password_confirmation' => '12345',
        ]);
        $res2->assertSessionHasErrors('password');
    }

    /**
     * 7. Ganti password gagal jika password baru sama dengan password lama.
     */
    public function test_update_password_requires_different_from_current(): void
    {
        $this->guru->update(['password' => Hash::make('password_lama_sah_123')]);

        $res = $this->actingAs($this->guru)->put(route('profil.password.update'), [
            'current_password'      => 'password_lama_sah_123',
            'password'              => 'password_lama_sah_123',
            'password_confirmation' => 'password_lama_sah_123',
        ]);

        $res->assertSessionHasErrors('password');
    }

    /**
     * 8. Ganti password berhasil dengan data valid dan tersimpan dalam bentuk Bcrypt Hash.
     */
    public function test_update_password_succeeds_and_hashes_new_password(): void
    {
        $this->siswa->update(['password' => Hash::make('password_awal_123')]);

        $res = $this->actingAs($this->siswa)->put(route('profil.password.update'), [
            'current_password'      => 'password_awal_123',
            'password'              => 'password_sukses_789',
            'password_confirmation' => 'password_sukses_789',
        ]);

        $res->assertRedirect(route('profil.show'));
        $res->assertSessionHas('success');

        $refreshed = $this->siswa->fresh();
        $this->assertTrue(Hash::check('password_sukses_789', $refreshed->password), 'Password baru harus tersimpan dalam bentuk hash yang valid.');
    }

    /**
     * 9. Unggah foto profil valid (JPG/PNG) tersimpan secara aman di private storage.
     */
    public function test_user_can_upload_valid_avatar_stored_in_private_storage(): void
    {
        Storage::fake('private');

        $image = UploadedFile::fake()->image('foto_profil.jpg', 300, 300);

        $res = $this->actingAs($this->guru)->put(route('profil.update'), [
            'name'   => $this->guru->name,
            'avatar' => $image,
        ]);

        $res->assertRedirect(route('profil.show'));
        $res->assertSessionHas('success');

        $refreshed = $this->guru->fresh();
        $this->assertNotNull($refreshed->avatar);
        $this->assertStringStartsWith('avatars/', $refreshed->avatar);
        $this->assertTrue(Storage::disk('private')->exists($refreshed->avatar), 'Berkas foto profil harus tersimpan di disk private.');
    }

    /**
     * 10. Unggah berkas bukan gambar atau berkas berukuran lebih dari 2 MB ditolak.
     */
    public function test_avatar_upload_validations(): void
    {
        Storage::fake('private');

        // Bukan gambar (PDF)
        $pdfFile = UploadedFile::fake()->create('dokumen.pdf', 500, 'application/pdf');
        $res1 = $this->actingAs($this->guru)->put(route('profil.update'), [
            'name'   => $this->guru->name,
            'avatar' => $pdfFile,
        ]);
        $res1->assertSessionHasErrors('avatar');

        // Berkas lebih dari 2 MB (2049 KB)
        $largeImage = UploadedFile::fake()->image('gambar_besar.jpg', 2000, 2000)->size(2049);
        $res2 = $this->actingAs($this->guru)->put(route('profil.update'), [
            'name'   => $this->guru->name,
            'avatar' => $largeImage,
        ]);
        $res2->assertSessionHasErrors('avatar');
    }

    /**
     * 11. Penggantian foto profil menghapus berkas lama secara aman dari private storage.
     */
    public function test_safe_avatar_replacement_cleans_up_old_avatar(): void
    {
        Storage::fake('private');

        $oldPath = 'avatars/avatar_lama_terhapus.jpg';
        Storage::disk('private')->put($oldPath, 'dummy image content');
        $this->guru->update(['avatar' => $oldPath]);
        $this->assertTrue(Storage::disk('private')->exists($oldPath));

        $newImage = UploadedFile::fake()->image('avatar_baru.png', 200, 200);

        $res = $this->actingAs($this->guru)->put(route('profil.update'), [
            'name'   => $this->guru->name,
            'avatar' => $newImage,
        ]);

        $res->assertRedirect(route('profil.show'));
        $res->assertSessionHas('success');

        $refreshed = $this->guru->fresh();
        $this->assertNotEquals($oldPath, $refreshed->avatar);
        $this->assertFalse(Storage::disk('private')->exists($oldPath), 'Foto profil lama harus dihapus dari storage private!');
        $this->assertTrue(Storage::disk('private')->exists($refreshed->avatar), 'Foto profil baru harus tersimpan di storage private.');
    }

    /**
     * 12. Endpoint /profil/avatar menyajikan foto pengguna aktif dan melindungi dari IDOR.
     */
    public function test_avatar_endpoint_serves_authenticated_user_avatar(): void
    {
        Storage::fake('private');

        // Pengguna tanpa foto disajikan avatar SVG default
        $this->siswa->update(['avatar' => null]);
        $resSvg = $this->actingAs($this->siswa)->get(route('profil.avatar'));
        $resSvg->assertOk();
        $resSvg->assertHeader('Content-Type', 'image/svg+xml');

        // Pengguna dengan foto privat disajikan foto miliknya
        $avatarPath = 'avatars/foto_siswa.png';
        Storage::disk('private')->put($avatarPath, 'binary-image-data-siswa');
        $this->siswa->update(['avatar' => $avatarPath]);

        $resImg = $this->actingAs($this->siswa)->get(route('profil.avatar'));
        $resImg->assertOk();
        $this->assertEquals('binary-image-data-siswa', file_get_contents($resImg->getFile()->getPathname()));

        // Pengguna lain (Admin) mengakses /profil/avatar hanya disajikan avatar Admin sendiri (bukan siswa)
        $this->admin->update(['avatar' => null]);
        $resAdmin = $this->actingAs($this->admin)->get(route('profil.avatar'));
        $resAdmin->assertOk();
        $resAdmin->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertNotEquals('binary-image-data-siswa', $resAdmin->getContent(), 'Admin tidak boleh menerima avatar pengguna lain melalui /profil/avatar!');
    }

    /**
     * 13. Fitur reset password oleh Admin tetap berfungsi tanpa regresi.
     */
    public function test_admin_reset_password_regression_check(): void
    {
        $targetUser = $this->siswa;

        $res = $this->actingAs($this->admin)->post(route('admin.users.reset-password', $targetUser), [
            'password'              => 'admin_reset_pass_999',
            'password_confirmation' => 'admin_reset_pass_999',
        ]);

        $res->assertRedirect();
        $res->assertSessionHas('success');
        $this->assertTrue(Hash::check('admin_reset_pass_999', $targetUser->fresh()->password), 'Admin harus tetap dapat mereset password pengguna tanpa meminta password lama.');
    }

    /**
     * 14. Path confinement mencegah penghapusan berkas di luar folder avatars (misal materi/ atau traversal).
     */
    public function test_avatar_replacement_path_confinement_protects_other_private_files(): void
    {
        Storage::fake('private');

        $sensitiveMateriPath = 'materi/modul_rahasia.pdf';
        Storage::disk('private')->put($sensitiveMateriPath, 'sensitive curriculum data');
        $this->assertTrue(Storage::disk('private')->exists($sensitiveMateriPath));

        // Pengguna memiliki path avatar yang menunjuk ke luar avatars/ (misal direct path atau traversal)
        $this->guru->update(['avatar' => $sensitiveMateriPath]);

        $newImage = UploadedFile::fake()->image('avatar_pengganti.jpg', 200, 200);

        $res = $this->actingAs($this->guru)->put(route('profil.update'), [
            'name'   => $this->guru->name,
            'avatar' => $newImage,
        ]);

        $res->assertRedirect(route('profil.show'));
        $res->assertSessionHas('success');

        // Pastikan file sensitif di luar avatars/ TIDAK terhapus
        $this->assertTrue(
            Storage::disk('private')->exists($sensitiveMateriPath),
            'Berkas di luar direktori avatars tidak boleh dihapus saat pembaruan avatar!'
        );
    }

    /**
     * 15. Sanitasi XML SVG fallback mencegah injeksi markup jika nama diawali karakter khusus.
     */
    public function test_avatar_svg_escapes_xml_special_characters(): void
    {
        // Ubah nama pengguna diawali karakter khusus XML (<)
        $this->siswa->update([
            'name'   => '<HackerName>',
            'avatar' => null,
        ]);

        $res = $this->actingAs($this->siswa)->get(route('profil.avatar'));
        $res->assertOk();
        $res->assertHeader('Content-Type', 'image/svg+xml');

        $content = $res->getContent();
        $this->assertStringContainsString('&lt;', $content, 'Karakter < harus di-escape menjadi &lt; dalam markup SVG.');
        $this->assertStringNotContainsString('<text x="50%" y="54%" font-family="Arial, sans-serif" font-size="56" font-weight="bold" fill="#ffffff" dominant-baseline="middle" text-anchor="middle"><', $content);
    }
}
