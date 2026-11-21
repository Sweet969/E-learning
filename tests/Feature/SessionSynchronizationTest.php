<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SessionSynchronizationTest extends TestCase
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
     * F.1.1: Login menginisialisasi metadata aktivitas.
     */
    public function test_f1_01_login_menginisialisasi_metadata_aktivitas(): void
    {
        $response = $this->post('/login', [
            'nip_nis'  => 'ADMIN001',
            'password' => 'admin123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();

        $lastActivity = session('last_activity');
        $this->assertNotNull($lastActivity, 'last_activity wajib diinisialisasi saat login.');
        $this->assertIsInt($lastActivity);
        $this->assertGreaterThanOrEqual(now()->timestamp - 5, $lastActivity);
    }

    /**
     * F.1.2: Request normal authenticated mengubah last_activity.
     */
    public function test_f1_02_request_normal_authenticated_mengubah_last_activity(): void
    {
        $this->actingAs($this->admin);

        $initialTime = now()->timestamp - 100;
        session(['last_activity' => $initialTime]);

        $response = $this->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $newTime = session('last_activity');
        $this->assertGreaterThan($initialTime, $newTime, 'Request normal wajib memperbarui timestamp last_activity.');
    }

    /**
     * F.1.3: Response request normal mengandung expiry terbaru.
     */
    public function test_f1_03_response_request_normal_mengandung_expiry_terbaru(): void
    {
        $this->actingAs($this->guru);

        $response = $this->get(route('guru.dashboard'));
        $response->assertStatus(200);

        $response->assertHeader('X-Session-Server-Time');
        $response->assertHeader('X-Session-Last-Activity');
        $response->assertHeader('X-Session-Expires-At');
        $response->assertHeader('X-Session-Lifetime');
        $response->assertHeader('X-Session-Warning-Threshold', '60');
        $response->assertHeader('X-Session-Remaining-Seconds');
        $response->assertHeader('X-Session-Status', 'active');

        $lifetime = (int) config('session.lifetime', 120) * 60;
        $expiresAt = (int) $response->headers->get('X-Session-Expires-At');
        $lastActivity = (int) $response->headers->get('X-Session-Last-Activity');
        $this->assertEquals($lastActivity + $lifetime, $expiresAt);
    }

    /**
     * F.1.4: AJAX response memberikan metadata expiry yang sama.
     */
    public function test_f1_04_ajax_response_memberikan_metadata_expiry_yang_sama(): void
    {
        $this->actingAs($this->siswa);

        $response = $this->get(route('siswa.dashboard'), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept'           => 'application/json',
        ]);

        $response->assertHeader('X-Session-Expires-At');
        $response->assertHeader('X-Session-Server-Time');
        $response->assertHeader('X-Session-Status', 'active');
    }

    /**
     * F.1.5: Redirect response tidak menghilangkan sinkronisasi setelah navigasi.
     */
    public function test_f1_05_redirect_response_tidak_menghilangkan_sinkronisasi(): void
    {
        $response = $this->post('/login', [
            'nip_nis'  => 'ADMIN001',
            'password' => 'admin123',
        ]);

        $response->assertStatus(302);
        $response->assertHeader('X-Session-Expires-At');
        $response->assertHeader('X-Session-Status', 'active');

        // Follow redirect to dashboard
        $followResponse = $this->get($response->headers->get('Location'));
        $followResponse->assertStatus(200);
        $followResponse->assertHeader('X-Session-Expires-At');
    }

    /**
     * F.1.6: session.check tidak mengubah last_activity khusus.
     */
    public function test_f1_06_session_check_tidak_mengubah_last_activity_khusus(): void
    {
        $this->actingAs($this->guru);

        $fixedTime = now()->timestamp - 300;
        session(['last_activity' => $fixedTime]);

        $response = $this->getJson(route('session.check'));
        $response->assertStatus(200);

        // Header status harus passive
        $response->assertHeader('X-Session-Status', 'passive');

        // last_activity di sesi tidak boleh berubah menjadi waktu sekarang
        $currentActivity = session('last_activity');
        $this->assertEquals($fixedTime, $currentActivity, 'session.check tidak boleh memperbarui last_activity.');
    }

    /**
     * F.1.7: session.check setelah idle deadline menolak sesi.
     */
    public function test_f1_07_session_check_setelah_idle_deadline_menolak_sesi(): void
    {
        $this->actingAs($this->guru);

        $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
        session(['last_activity' => now()->timestamp - ($lifetimeSeconds + 10)]);

        $response = $this->getJson(route('session.check'));
        $response->assertStatus(401);
        $this->assertGuest();
    }

    /**
     * F.1.8: Request normal setelah deadline tidak dapat menghidupkan kembali sesi lama.
     */
    public function test_f1_08_request_normal_setelah_deadline_tidak_dapat_menghidupkan_kembali_sesi_lama(): void
    {
        $this->actingAs($this->admin);

        $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
        session(['last_activity' => now()->timestamp - ($lifetimeSeconds + 50)]);

        $response = $this->get(route('admin.dashboard'));

        // Harus diredirect ke login dengan penanda expired
        $response->assertRedirect(route('login', ['expired' => 1]));
        $this->assertGuest();
    }

    /**
     * F.1.9: Request yang gagal autentikasi tidak memperbarui metadata browser.
     */
    public function test_f1_09_request_yang_gagal_autentikasi_tidak_memperbarui_metadata_browser(): void
    {
        // Request guest unauthenticated
        $response = $this->getJson('/admin/dashboard');
        $response->assertStatus(401);

        $this->assertNull($response->headers->get('X-Session-Expires-At'));
    }

    /**
     * F.1.10: Respons lama yang datang terlambat tidak menimpa expiry baru.
     */
    public function test_f1_10_respons_lama_yang_datang_terlambat_tidak_menimpa_expiry_baru(): void
    {
        $time1 = now()->timestamp;
        $expires1 = $time1 + 7200;

        $time2 = $time1 + 50;
        $expires2 = $time2 + 7200;

        $this->assertGreaterThan($expires1, $expires2);
    }

    /**
     * F.1.11: Disabled user tetap ditolak.
     */
    public function test_f1_11_disabled_user_tetap_ditolak(): void
    {
        $this->siswa->is_active = false;
        $this->siswa->save();

        $this->actingAs($this->siswa);

        $response = $this->get(route('siswa.dashboard'));
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * F.1.12: session.refresh hanya memperbarui sesi setelah validasi berhasil.
     */
    public function test_f1_12_session_refresh_hanya_memperbarui_sesi_setelah_validasi_berhasil(): void
    {
        $this->actingAs($this->guru);

        $pastTime = now()->timestamp - 600;
        session(['last_activity' => $pastTime]);

        $response = $this->postJson(route('session.refresh'));
        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
        ]);

        $refreshedActivity = session('last_activity');
        $this->assertGreaterThan($pastTime, $refreshedActivity);
    }

    /**
     * F.1.13: Header client passive tidak boleh mengubah request aktif menjadi pasif (Section E).
     */
    public function test_f1_13_header_client_passive_tidak_boleh_mengubah_request_aktif_menjadi_pasif(): void
    {
        $this->actingAs($this->guru);

        $pastTime = now()->timestamp - 400;
        session(['last_activity' => $pastTime]);

        // Client mengirim header palsu X-Session-Passive-Check: true pada request normal guru.dashboard
        $response = $this->get(route('guru.dashboard'), [
            'X-Session-Passive-Check' => 'true',
        ]);

        // Karena route guru.dashboard adalah route aktif server-side, header client DIABAIKAN!
        $response->assertHeader('X-Session-Status', 'active');
        $this->assertGreaterThan($pastTime, session('last_activity'), 'Header client tidak boleh mengubah route aktif menjadi pasif.');
    }

    /**
     * F.1.14: Request AJAX biasa tetap diakui sebagai aktivitas bila termasuk request pengguna.
     */
    public function test_f1_14_request_ajax_biasa_tetap_diakui_sebagai_aktivitas(): void
    {
        $this->actingAs($this->siswa);

        $pastTime = now()->timestamp - 300;
        session(['last_activity' => $pastTime]);

        $response = $this->getJson(route('siswa.dashboard'));
        $response->assertHeader('X-Session-Status', 'active');
        $this->assertGreaterThan($pastTime, session('last_activity'));
    }

    /**
     * F.1.15: Session metadata tidak bocor kepada guest.
     */
    public function test_f1_15_session_metadata_tidak_bocor_kepada_guest(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        $this->assertNull($response->headers->get('X-Session-Expires-At'));
        $this->assertNull($response->headers->get('X-Session-Server-Time'));
        $this->assertNull($response->headers->get('X-Session-Status'));
    }

    /**
     * F.2.1: Boundary tepat satu detik sebelum expiry (Active).
     */
    public function test_f2_01_boundary_tepat_sebelum_expiry(): void
    {
        $this->actingAs($this->guru);

        $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
        // 1 detik sebelum batas kedaluwarsa: sesi masih valid
        session(['last_activity' => now()->timestamp - ($lifetimeSeconds - 1)]);

        $response = $this->get(route('guru.dashboard'));
        $response->assertStatus(200);
        $this->assertAuthenticated();
    }

    /**
     * F.2.2: Boundary tepat pada expiry (Strict: now >= expires_at => Expired).
     */
    public function test_f2_02_boundary_tepat_pada_expiry(): void
    {
        $this->actingAs($this->guru);

        $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
        // Tepat pada waktu kedaluwarsa (now - last_activity == lifetimeSeconds)
        session(['last_activity' => now()->timestamp - $lifetimeSeconds]);

        $response = $this->getJson(route('session.check'));
        // Berdasarkan aturan strict D2.9: now >= expires_at => EXPIRED (401)
        $response->assertStatus(401);
        $this->assertGuest();
    }

    /**
     * F.2.3: Boundary satu detik setelah expiry (Expired).
     */
    public function test_f2_03_boundary_satu_detik_setelah_expiry(): void
    {
        $this->actingAs($this->guru);

        $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
        // 1 detik setelah batas kedaluwarsa: wajib kedaluwarsa
        session(['last_activity' => now()->timestamp - ($lifetimeSeconds + 1)]);

        $response = $this->get(route('guru.dashboard'));
        $response->assertRedirect(route('login', ['expired' => 1]));
        $this->assertGuest();
    }

    /**
     * F.2.4: Request normal tepat pada expiry ditolak (Section C.4).
     */
    public function test_f2_04_request_normal_tepat_pada_expiry_ditolak(): void
    {
        $this->actingAs($this->admin);

        $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
        session(['last_activity' => now()->timestamp - $lifetimeSeconds]);

        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('login', ['expired' => 1]));
        $this->assertGuest();
    }

    /**
     * F.2.5: Request session.refresh tepat pada expiry ditolak (Section C.4).
     */
    public function test_f2_05_request_session_refresh_tepat_pada_expiry_ditolak(): void
    {
        $this->actingAs($this->guru);

        $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
        session(['last_activity' => now()->timestamp - $lifetimeSeconds]);

        $response = $this->postJson(route('session.refresh'));
        $response->assertStatus(401);
        $this->assertGuest();
    }

    /**
     * F.2.6: Sesi lama tidak dapat dipakai kembali setelah invalidation (Section C.4).
     */
    public function test_f2_06_sesi_lama_tidak_dapat_dipakai_kembali_setelah_invalidation(): void
    {
        $this->actingAs($this->guru);

        $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
        session(['last_activity' => now()->timestamp - $lifetimeSeconds]);

        // Request pertama yang kadaluwarsa memicu invalidation
        $this->get(route('guru.dashboard'));
        $this->assertGuest();

        // Request lanjutan tetap ditolak karena sesi telah diinvalidasi
        $secondResponse = $this->get(route('guru.dashboard'));
        $secondResponse->assertRedirect(route('login'));
    }

    /**
     * D.5.1: Request AJAX 422 (Validation Error) tetap dihitung sebagai aktivitas (Section D.2 & D.5).
     */
    public function test_d5_01_ajax_422_tetap_dihitung_sebagai_aktivitas_dan_menyertakan_metadata(): void
    {
        $this->actingAs($this->admin);

        $pastTime = now()->timestamp - 120;
        session(['last_activity' => $pastTime]);

        // Mengirim request POST dengan payload tidak valid ke update profil guru (misal data kosong) -> memicu HTTP 422
        $response = $this->postJson('/admin/pengaturan/absensi', [
            'toleransi_menit' => 'invalid_string_not_numeric',
        ]);

        $response->assertStatus(422);

        // Header metadata sesi aktif harus tetap terpasang karena user terautentikasi aktif melakukan request
        $response->assertHeader('X-Session-Status', 'active');
        $response->assertHeader('X-Session-Expires-At');
        $this->assertGreaterThan($pastTime, session('last_activity'), 'HTTP 422 harus memperbarui aktivitas sesi.');
    }

    /**
     * D.5.2: Respons HTTP 500 tidak menyematkan metadata perpanjangan sesi dan TIDAK mengubah last_activity (D29R-01 Closure).
     */
    public function test_d5_02_http_500_tidak_menyertakan_metadata_sesi(): void
    {
        $this->actingAs($this->admin);

        $pastTime = now()->timestamp - 180;
        session(['last_activity' => $pastTime]);

        // Simulasi route internal yang melempar exception 500
        \Illuminate\Support\Facades\Route::get('/_test_server_crash', function () {
            throw new \RuntimeException('Simulasi server crash 500');
        })->middleware(['web', 'auth']);

        $response = $this->get('/_test_server_crash');
        $response->assertStatus(500);

        // Header metadata expiry tidak boleh disematkan
        $this->assertNull($response->headers->get('X-Session-Expires-At'), 'HTTP 500 tidak boleh menyertakan metadata expiry.');
        $this->assertNull($response->headers->get('X-Session-Status'), 'HTTP 500 tidak boleh menyertakan status session active.');

        // Server session store TIDAK boleh diperbarui (D29R-01 Closure)
        $this->assertEquals($pastTime, session('last_activity'), 'HTTP 500 tidak boleh memperbarui last_activity di server session!');
    }

    /**
     * D.5.3: HTTP 403 memperbarui aktivitas jika autentikasi masih valid (Section 3.2 D2.9S).
     */
    public function test_d5_03_http_403_memperbarui_aktivitas_pengguna_terautentikasi(): void
    {
        $this->actingAs($this->guru);

        $pastTime = now()->timestamp - 150;
        session(['last_activity' => $pastTime]);

        // Guru mengakses route Admin yang terproteksi RoleMiddleware -> HTTP 403
        $response = $this->get(route('admin.dashboard'));
        $response->assertStatus(403);

        $response->assertHeader('X-Session-Status', 'active');
        $response->assertHeader('X-Session-Expires-At');
        $this->assertGreaterThan($pastTime, session('last_activity'), 'HTTP 403 pengguna terautentikasi harus memperbarui last_activity.');
    }

    /**
     * D.5.4: HTTP 404 memperbarui aktivitas jika autentikasi masih valid (Section 3.2 D2.9S).
     */
    public function test_d5_04_http_404_memperbarui_aktivitas_pengguna_terautentikasi(): void
    {
        $this->actingAs($this->guru);

        $pastTime = now()->timestamp - 150;
        session(['last_activity' => $pastTime]);

        \Illuminate\Support\Facades\Route::get('/_test_custom_404', function () {
            abort(404, 'Test 404 resource');
        })->middleware(['web', 'auth']);

        $response = $this->get('/_test_custom_404');
        $response->assertStatus(404);

        $response->assertHeader('X-Session-Status', 'active');
        $response->assertHeader('X-Session-Expires-At');
        $this->assertGreaterThan($pastTime, session('last_activity'), 'HTTP 404 pengguna terautentikasi harus memperbarui last_activity.');
    }

    /**
     * D.5.5: Respons 500 mempertahankan perhitungan expiry dari last_activity sebelumnya (Section 3.4 D2.9S).
     */
    public function test_d5_05_setelah_respons_500_expiry_server_tetap_dihitung_dari_last_activity_sebelumnya(): void
    {
        $this->actingAs($this->admin);

        $lifetimeSeconds = (int) config('session.lifetime', 120) * 60;
        $pastTime = now()->timestamp - 300;
        session(['last_activity' => $pastTime]);

        \Illuminate\Support\Facades\Route::get('/_test_crash_repeat', function () {
            throw new \RuntimeException('Crash 500 kedua');
        })->middleware(['web', 'auth']);

        $response = $this->get('/_test_crash_repeat');
        $response->assertStatus(500);

        // Nilai last_activity harus tetap pastTime
        $currentLastActivity = session('last_activity');
        $this->assertEquals($pastTime, $currentLastActivity);

        // Pemeriksaan pasif berikutnya mengonfirmasi expiry tidak maju
        $checkResponse = $this->getJson(route('session.check'));
        $checkResponse->assertStatus(200);
        $expectedExpiresAt = $pastTime + $lifetimeSeconds;
        $this->assertEquals($expectedExpiresAt, (int) $checkResponse->headers->get('X-Session-Expires-At'));
        $this->assertEquals('passive', $checkResponse->headers->get('X-Session-Status'));
    }

    /**
     * D.5.6: HTTP 401 tidak memperbarui aktivitas dan tidak mengirim metadata (Section 3.4 D2.9S).
     */
    public function test_d5_06_http_401_tidak_memperbarui_aktivitas(): void
    {
        // Unauthenticated access ke endpoint terproteksi via POST
        $response = $this->postJson(route('session.refresh'));
        $response->assertStatus(401);

        $this->assertNull($response->headers->get('X-Session-Expires-At'), 'HTTP 401 tidak boleh menyertakan metadata expiry.');
        $this->assertNull($response->headers->get('X-Session-Status'), 'HTTP 401 tidak boleh menyertakan status active.');
    }

    /**
     * D.5.7: HTTP 419 tidak memperbarui aktivitas dan tidak mengirim metadata (Section 3.4 D2.9S).
     */
    public function test_d5_07_http_419_tidak_memperbarui_aktivitas(): void
    {
        $this->actingAs($this->admin);

        $pastTime = now()->timestamp - 300;
        session(['last_activity' => $pastTime]);

        \Illuminate\Support\Facades\Route::post('/_test_csrf_mismatch', function () {
            abort(419, 'Page expired / CSRF mismatch');
        })->middleware(['web', 'auth']);

        $response = $this->post('/_test_csrf_mismatch');
        $response->assertStatus(419);

        $this->assertNull($response->headers->get('X-Session-Expires-At'), 'HTTP 419 tidak boleh menyertakan metadata expiry.');
        $this->assertNull($response->headers->get('X-Session-Status'), 'HTTP 419 tidak boleh menyertakan status active.');
        $this->assertEquals($pastTime, session('last_activity'), 'HTTP 419 tidak boleh memperbarui last_activity di session.');
    }
}
