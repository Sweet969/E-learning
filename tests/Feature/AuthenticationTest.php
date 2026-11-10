<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    /**
     * Test halaman login dapat diakses oleh guest.
     */
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('E-Learning M. HYASIN');
        $response->assertSee('NIP / NIS');
    }

    /**
     * Test login admin dan redirect ke admin dashboard.
     */
    public function test_admin_can_login_and_redirect_to_admin_dashboard(): void
    {
        $response = $this->post('/login', [
            'nip_nis'  => 'ADMIN001',
            'password' => 'admin123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('admin.dashboard'));
    }

    /**
     * Test login guru dan redirect ke guru dashboard.
     */
    public function test_guru_can_login_and_redirect_to_guru_dashboard(): void
    {
        $response = $this->post('/login', [
            'nip_nis'  => '197501012000031001',
            'password' => 'guru123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('guru.dashboard'));
    }

    /**
     * Test login siswa dan redirect ke siswa dashboard.
     */
    public function test_siswa_can_login_and_redirect_to_siswa_dashboard(): void
    {
        $response = $this->post('/login', [
            'nip_nis'  => '20240001',
            'password' => 'siswa123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('siswa.dashboard'));
    }

    /**
     * Test login gagal dengan password salah.
     */
    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $response = $this->post('/login', [
            'nip_nis'  => 'ADMIN001',
            'password' => 'wrongpassword',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('nip_nis');
    }

    /**
     * Test siswa tidak dapat mengakses dashboard admin (403 Forbidden).
     */
    public function test_siswa_cannot_access_admin_dashboard(): void
    {
        $siswa = User::where('nip_nis', '20240001')->first();

        $response = $this->actingAs($siswa)->get('/admin/dashboard');

        $response->assertStatus(403);
    }

    /**
     * Test guest di-redirect ke login saat mengakses dashboard.
     */
    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect(route('login'));
    }

    /**
     * Test logout.
     */
    public function test_user_can_logout(): void
    {
        $admin = User::where('nip_nis', 'ADMIN001')->first();

        $response = $this->actingAs($admin)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }
}
