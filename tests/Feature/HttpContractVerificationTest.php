<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HttpContractVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $guru;
    protected TahunAjaran $taAktif;
    protected TahunAjaran $taLain;
    protected MataPelajaran $mapel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('nip_nis', 'ADMIN001')->firstOrFail();
        $this->guru  = User::where('nip_nis', '197501012000031001')->firstOrFail();

        $this->taAktif = TahunAjaran::where('is_aktif', true)->first()
            ?? TahunAjaran::firstOrCreate(
                ['nama' => '2024/2025', 'semester' => 'ganjil'],
                ['tanggal_mulai' => '2024-07-15', 'tanggal_selesai' => '2024-12-20', 'is_aktif' => true]
            );

        $this->taLain = TahunAjaran::create([
            'nama'            => '2029/2030',
            'semester'        => 'genap',
            'tanggal_mulai'   => '2030-01-01',
            'tanggal_selesai' => '2030-06-30',
            'is_aktif'        => false,
        ]);

        $this->mapel = MataPelajaran::create([
            'tahun_ajaran_id' => $this->taAktif->id,
            'kode'            => 'TEST_HTTP_' . rand(100, 999),
            'nama'            => 'Subject With Assignment',
        ]);

        $kelas = Kelas::create([
            'tahun_ajaran_id' => $this->taAktif->id,
            'jenjang'         => 'SMP',
            'tingkat'         => 'VII',
            'nama'            => 'VII-HTTP-' . rand(100, 999),
        ]);

        Pengajaran::create([
            'tahun_ajaran_id'   => $this->taAktif->id,
            'kelas_id'          => $kelas->id,
            'guru_id'           => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
        ]);
    }

    /**
     * TEST A: Standard Browser HTML Form Request.
     * Expectation: HTTP 302 Found redirect back, session validation errors, DB record unchanged.
     */
    public function test_html_form_request_returns_302_redirect_and_session_error(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.mapel.update', $this->mapel), [
            'tahun_ajaran_id' => $this->taLain->id, // Mismatched / changed TA
            'kode'            => $this->mapel->kode,
            'nama'            => 'Attempted HTML Update',
        ]);

        // 1. Verify HTTP 302 redirect
        $response->assertStatus(302);

        // 2. Verify validation errors in session
        $response->assertSessionHasErrors(['tahun_ajaran_id']);
        $this->assertEquals(
            'Tahun ajaran tidak dapat diubah karena mata pelajaran sudah digunakan dalam penugasan pengajaran.',
            session('errors')->first('tahun_ajaran_id')
        );

        // 3. Verify database record is unchanged
        $this->mapel->refresh();
        $this->assertEquals($this->taAktif->id, $this->mapel->tahun_ajaran_id);
        $this->assertEquals('Subject With Assignment', $this->mapel->nama);
    }

    /**
     * TEST B: API / AJAX JSON Request (Accept: application/json).
     * Expectation: HTTP 422 Unprocessable Entity, application/json Content-Type, JSON error payload, DB record unchanged.
     */
    public function test_json_request_returns_422_unprocessable_entity_and_json_error(): void
    {
        $response = $this->actingAs($this->admin)->putJson(route('admin.mapel.update', $this->mapel), [
            'tahun_ajaran_id' => $this->taLain->id, // Mismatched / changed TA
            'kode'            => $this->mapel->kode,
            'nama'            => 'Attempted JSON Update',
        ]);

        // 1. Verify HTTP 422 status
        $response->assertStatus(422);

        // 2. Verify Content-Type is JSON
        $this->assertStringContainsString('application/json', (string) $response->headers->get('Content-Type'));

        // 3. Verify JSON error structure
        $response->assertJsonValidationErrors(['tahun_ajaran_id']);
        $jsonErrors = $response->json('errors.tahun_ajaran_id');
        $this->assertIsArray($jsonErrors);
        $this->assertContains(
            'Tahun ajaran tidak dapat diubah karena mata pelajaran sudah digunakan dalam penugasan pengajaran.',
            $jsonErrors
        );

        // 4. Verify database record is unchanged
        $this->mapel->refresh();
        $this->assertEquals($this->taAktif->id, $this->mapel->tahun_ajaran_id);
        $this->assertEquals('Subject With Assignment', $this->mapel->nama);
    }
}
