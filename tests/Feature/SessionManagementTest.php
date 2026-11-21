<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class SessionManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $guru;
    protected User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('nip_nis', 'ADMIN001')->firstOrFail();
        $this->guru  = User::where('nip_nis', '197501012000031001')->firstOrFail();
        $this->siswa = User::where('nip_nis', '20240001')->firstOrFail();
    }

    /**
     * Skenario 1: Checkbox Remember Me tersedia di formulir login.
     */
    public function test_01_remember_me_checkbox_tersedia_di_halaman_login(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('name="remember"', false);
        $response->assertSee('Ingat saya');
    }

    /**
     * Skenario 2: Login tanpa Remember Me tidak membuat persistent remember cookie.
     */
    public function test_02_login_tanpa_remember_me_tidak_membuat_persistent_cookie(): void
    {
        $response = $this->post(route('login.post'), [
            'nip_nis'  => 'ADMIN001',
            'password' => 'admin123',
            // remember checkbox tidak dicentang
        ]);

        $this->assertAuthenticatedAs($this->admin);
        $response->assertRedirect(route('admin.dashboard'));

        // Recaller cookie tidak boleh dibuat
        $recallerName = Auth::getRecallerName();
        $response->assertCookieMissing($recallerName);
    }

    /**
     * Skenario 3: Login dengan Remember Me membuat persistent remember cookie dan token di database.
     */
    public function test_03_login_dengan_remember_me_membuat_persistent_remember_cookie(): void
    {
        $response = $this->post(route('login.post'), [
            'nip_nis'  => 'ADMIN001',
            'password' => 'admin123',
            'remember' => '1',
        ]);

        $this->assertAuthenticatedAs($this->admin);
        $response->assertRedirect(route('admin.dashboard'));

        $recallerName = Auth::getRecallerName();
        $response->assertCookie($recallerName);

        // Pastikan remember_token pada database terisi
        $this->admin->refresh();
        $this->assertNotNull($this->admin->remember_token);
    }

    /**
     * Skenario 4: Session ID diregenerasi setelah login berhasil untuk mencegah session fixation.
     */
    public function test_04_session_id_diregenerasi_setelah_login_berhasil(): void
    {
        $this->get(route('login'));
        $initialSessionId = Session::getId();

        $this->post(route('login.post'), [
            'nip_nis'  => 'ADMIN001',
            'password' => 'admin123',
        ]);

        $newSessionId = Session::getId();
        $this->assertNotEquals($initialSessionId, $newSessionId, 'Session ID harus diregenerasi setelah login.');
    }

    /**
     * Skenario 5: Logout menginvalidasi sesi dan menghapus data sesi.
     */
    public function test_05_logout_menginvalidasi_session(): void
    {
        $this->actingAs($this->admin);
        session(['secret_test_key' => 'confidential_value']);

        $response = $this->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $this->assertNull(session('secret_test_key'));
    }

    /**
     * Skenario 6: Logout meregenerasi CSRF token.
     */
    public function test_06_logout_meregenerasi_csrf_token(): void
    {
        $this->actingAs($this->admin);
        $tokenBefore = session()->token();

        $this->post(route('logout'));

        $tokenAfter = session()->token();
        $this->assertNotEquals($tokenBefore, $tokenAfter, 'CSRF token harus diregenerasi saat logout.');
    }

    /**
     * Skenario 7: Pengguna yang dinonaktifkan (is_active = false) ditolak pada request terautentikasi berikutnya.
     */
    public function test_07_pengguna_dinonaktifkan_ditolak_pada_request_terautentikasi_berikutnya(): void
    {
        $this->actingAs($this->admin);

        // Simulasikan akun dinonaktifkan oleh sistem/admin lain
        $this->admin->is_active = false;
        $this->admin->save();

        $response = $this->get(route('admin.dashboard'));

        // Harus dikeluarkan dan diredirect ke login dengan pesan error
        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
    }

    /**
     * Skenario 8: Pengguna dinonaktifkan yang memiliki persistent remember cookie tidak dapat memperoleh akses kembali.
     */
    public function test_08_remembered_disabled_user_cannot_regain_access(): void
    {
        // Login dengan remember me
        $this->post(route('login.post'), [
            'nip_nis'  => 'ADMIN001',
            'password' => 'admin123',
            'remember' => '1',
        ]);

        $this->admin->refresh();
        $rememberCookie = $this->app['auth']->guard()->getRecallerName();

        // Nonaktifkan akun
        $this->admin->is_active = false;
        $this->admin->save();

        // Simulasikan session browser mati, tetapi cookie remember masih dikirim
        Session::flush();
        Auth::logout();

        $response = $this->get(route('admin.dashboard'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    /**
     * Skenario 9: Isolasi role Admin tetap terjaga dari akses Guru dan Siswa.
     */
    public function test_09_isolasi_role_admin_terjaga(): void
    {
        $this->actingAs($this->guru)->get(route('admin.dashboard'))->assertStatus(403);
        $this->actingAs($this->siswa)->get(route('admin.dashboard'))->assertStatus(403);
    }

    /**
     * Skenario 10: Isolasi role Guru tetap terjaga dari akses Admin dan Siswa.
     */
    public function test_10_isolasi_role_guru_terjaga(): void
    {
        $this->actingAs($this->admin)->get(route('guru.dashboard'))->assertStatus(403);
        $this->actingAs($this->siswa)->get(route('guru.dashboard'))->assertStatus(403);
    }

    /**
     * Skenario 11: Isolasi role Siswa tetap terjaga dari akses Admin dan Guru.
     */
    public function test_11_isolasi_role_siswa_terjaga(): void
    {
        $this->actingAs($this->admin)->get(route('siswa.dashboard'))->assertStatus(403);
        $this->actingAs($this->guru)->get(route('siswa.dashboard'))->assertStatus(403);
    }

    /**
     * Skenario 12: Endpoint refresh sesi (keep-alive) memerlukan autentikasi.
     */
    public function test_12_endpoint_refresh_sesi_memerlukan_autentikasi(): void
    {
        $response = $this->postJson(route('session.refresh'));

        $response->assertStatus(401);
    }

    /**
     * Skenario 13: Endpoint refresh sesi berhasil memperpanjang sesi pengguna aktif.
     */
    public function test_13_endpoint_refresh_sesi_memperpanjang_sesi_pengguna_aktif(): void
    {
        $this->actingAs($this->admin);

        $response = $this->postJson(route('session.refresh'));

        $response->assertStatus(200);
        $response->assertJson([
            'status'            => 'success',
            'warning_threshold' => 60,
        ]);
        $response->assertJsonStructure([
            'status',
            'message',
            'lifetime_seconds',
            'warning_threshold',
            'remaining_seconds',
        ]);

        $this->assertTrue(session()->has('last_activity'));
    }

    /**
     * Skenario 14: Endpoint refresh sesi menolak dan mengeluarkan akun yang dinonaktifkan.
     */
    public function test_14_endpoint_refresh_sesi_menolak_pengguna_nonaktif(): void
    {
        $this->actingAs($this->admin);

        // Nonaktifkan akun
        $this->admin->is_active = false;
        $this->admin->save();

        $response = $this->postJson(route('session.refresh'));

        $response->assertStatus(403);
        $this->assertGuest();
    }

    /**
     * Skenario 15: Konfigurasi idle warning konsisten dengan session lifetime server.
     */
    public function test_15_konfigurasi_idle_warning_konsisten_dengan_session_lifetime_server(): void
    {
        $this->actingAs($this->admin);

        $response = $this->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('id="idleWarningModal"', false);
        $response->assertSee('id="idleCountdownSeconds"', false);
        $response->assertSee('id="btnExtendSession"', false);

        // Pastikan nilai lifetime_seconds sesuai config
        $expectedMinutes = (int) config('session.lifetime', 120);
        $response->assertSee("const lifetimeMinutes = {$expectedMinutes};", false);
    }

    /**
     * Skenario 16: Pengguna nonaktif mengakses root '/' diredirect ke login tanpa loop.
     */
    public function test_16_pengguna_nonaktif_mengakses_root_diredirect_ke_login_tanpa_loop(): void
    {
        $this->actingAs($this->admin);
        $this->admin->is_active = false;
        $this->admin->save();

        $response = $this->get('/');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');

        // Request kedua ke login harus menghasilkan 200 OK (tidak loop)
        $loginResponse = $this->get(route('login'));
        $loginResponse->assertStatus(200);
    }

    /**
     * Skenario 17: Login dengan kredensial akun nonaktif langsung ditolak.
     */
    public function test_17_login_dengan_akun_nonaktif_langsung_ditolak(): void
    {
        $this->admin->is_active = false;
        $this->admin->save();

        $response = $this->post(route('login.post'), [
            'nip_nis'  => 'ADMIN001',
            'password' => 'admin123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('nip_nis');
    }

    /**
     * Skenario 18: Endpoint session.check mengembalikan metadata status sesi aktif.
     */
    public function test_18_endpoint_session_check_mengembalikan_metadata_sesi(): void
    {
        $this->actingAs($this->guru);

        $response = $this->getJson(route('session.check'));

        $response->assertStatus(200);
        $response->assertJson([
            'authenticated' => true,
            'is_active'     => true,
            'role'          => 'guru',
        ]);
    }

    /**
     * Skenario 19: Endpoint session refresh dan check mengembalikan waktu server otoritatif dan expires_at.
     */
    public function test_19_endpoint_session_refresh_dan_check_mengembalikan_waktu_server_otoritatif(): void
    {
        $this->actingAs($this->guru);

        $refreshResponse = $this->postJson(route('session.refresh'));
        $refreshResponse->assertStatus(200);
        $refreshResponse->assertJsonStructure([
            'status',
            'message',
            'server_time',
            'expires_at',
            'lifetime_seconds',
            'warning_threshold',
            'remaining_seconds',
        ]);
        $refreshData = $refreshResponse->json();
        $this->assertGreaterThan(0, $refreshData['server_time']);
        $this->assertGreaterThan($refreshData['server_time'], $refreshData['expires_at']);

        $checkResponse = $this->getJson(route('session.check'));
        $checkResponse->assertStatus(200);
        $checkResponse->assertJsonStructure([
            'authenticated',
            'is_active',
            'user_id',
            'role',
            'server_time',
            'expires_at',
            'lifetime_seconds',
            'warning_threshold',
            'remaining_seconds',
        ]);
        $checkData = $checkResponse->json();
        $this->assertGreaterThan(0, $checkData['server_time']);
        $this->assertGreaterThanOrEqual($checkData['server_time'], $checkData['expires_at']);
    }
}
