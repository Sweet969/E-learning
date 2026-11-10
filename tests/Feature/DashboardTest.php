<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    /**
     * Test admin dashboard dapat diakses dan menampilkan konten.
     */
    public function test_admin_dashboard_can_be_accessed(): void
    {
        $admin = User::where('nip_nis', 'ADMIN001')->first();

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Administrator');
        $response->assertSee('Total Guru');
        $response->assertSee('Total Siswa');
    }

    /**
     * Test guru dashboard dapat diakses dan menampilkan konten.
     */
    public function test_guru_dashboard_can_be_accessed(): void
    {
        $guru = User::where('nip_nis', '197501012000031001')->first();

        $response = $this->actingAs($guru)->get('/guru/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Guru');
        $response->assertSee('Kelas Diampu');
    }

    /**
     * Test siswa dashboard dapat diakses dan menampilkan konten.
     */
    public function test_siswa_dashboard_can_be_accessed(): void
    {
        $siswa = User::where('nip_nis', '20240001')->first();

        $response = $this->actingAs($siswa)->get('/siswa/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard Siswa');
        $response->assertSee('HADIR');
    }

    /**
     * Test guru tidak bisa akses admin dashboard.
     */
    public function test_guru_cannot_access_admin_dashboard(): void
    {
        $guru = User::where('nip_nis', '197501012000031001')->first();

        $response = $this->actingAs($guru)->get('/admin/dashboard');

        $response->assertStatus(403);
    }

    /**
     * Test siswa tidak bisa akses guru dashboard.
     */
    public function test_siswa_cannot_access_guru_dashboard(): void
    {
        $siswa = User::where('nip_nis', '20240001')->first();

        $response = $this->actingAs($siswa)->get('/guru/dashboard');

        $response->assertStatus(403);
    }
}
