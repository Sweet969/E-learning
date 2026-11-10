<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Test root / me-redirect tamu ke login.
     */
    public function test_the_application_redirects_guest_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    /**
     * Verifikasi isolasi database: pengujian HARUS menggunakan database elearning_test.
     */
    public function test_database_is_isolated_to_elearning_test(): void
    {
        $currentDb = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();
        $this->assertEquals('elearning_test', $currentDb);
        $this->assertNotEquals('elearning', $currentDb);
    }
}
