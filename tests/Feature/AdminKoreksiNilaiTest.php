<?php

namespace Tests\Feature;

use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kuis;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\RiwayatPenilaianKuisIsian;
use App\Models\RiwayatPenilaianTugas;
use App\Models\SoalKuis;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminKoreksiNilaiTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $guru;
    protected User $siswa;
    protected PengumpulanTugas $pengumpulan;
    protected JawabanKuis $jawabanEsai;
    protected HasilKuis $hasilKuis;
    protected Tugas $tugas;
    protected Kuis $kuis;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('nip_nis', 'ADMIN001')->firstOrFail();
        $this->guru = User::where('nip_nis', '197501012000031001')->firstOrFail();
        $this->siswa = User::where('nip_nis', '20240001')->firstOrFail();

        $pengajaran = Pengajaran::where('guru_id', $this->guru->id)->firstOrFail();

        $this->tugas = Tugas::create([
            'pengajaran_id' => $pengajaran->id,
            'judul' => 'Tugas Koreksi Admin ' . Str::random(5),
            'deskripsi' => 'Deskripsi tugas',
            'tipe_pengumpulan' => 'teks',
            'batas_pengumpulan' => now()->addDays(7),
        ]);

        $this->pengumpulan = PengumpulanTugas::create([
            'tugas_id' => $this->tugas->id,
            'siswa_id' => $this->siswa->id,
            'nilai' => 70.00,
            'catatan_guru' => 'Catatan awal guru',
            'submitted_at' => now(),
        ]);

        $this->kuis = Kuis::create([
            'pengajaran_id' => $pengajaran->id,
            'judul' => 'Kuis Koreksi Admin ' . Str::random(5),
            'deskripsi' => 'Deskripsi kuis',
            'durasi_menit' => 60,
            'max_percobaan' => 1,
        ]);

        $soal = SoalKuis::create([
            'kuis_id' => $this->kuis->id,
            'pertanyaan' => 'Pertanyaan esai untuk koreksi admin',
            'tipe' => 'isian',
            'urutan' => 1,
            'poin' => 100,
        ]);

        $this->hasilKuis = HasilKuis::create([
            'kuis_id' => $this->kuis->id,
            'siswa_id' => $this->siswa->id,
            'nilai' => 60.00,
            'mulai_at' => now()->subMinutes(15),
            'selesai_at' => now(),
        ]);

        $this->jawabanEsai = JawabanKuis::create([
            'hasil_kuis_id' => $this->hasilKuis->id,
            'kuis_id' => $this->kuis->id,
            'siswa_id' => $this->siswa->id,
            'soal_id' => $soal->id,
            'teks_jawaban' => 'Jawaban esai siswa',
            'is_benar' => null,
            'poin_diperoleh' => 60.00,
        ]);
    }

    /**
     * Admin dapat membuka halaman utama koreksi nilai dan pencarian siswa berfungsi.
     */
    public function test_admin_can_access_koreksi_index_page_and_search()
    {
        $response = $this->actingAs($this->admin)->get(route('admin.koreksi.index'));
        $response->assertStatus(200);

        // Uji pencarian siswa via nama / nip_nis pada tab tugas
        $responseSearchTugas = $this->actingAs($this->admin)->get(route('admin.koreksi.index', [
            'tab' => 'tugas',
            'q' => '20240001',
        ]));
        $responseSearchTugas->assertStatus(200);

        // Uji pencarian siswa via nama / nip_nis pada tab kuis
        $responseSearchKuis = $this->actingAs($this->admin)->get(route('admin.koreksi.index', [
            'tab' => 'kuis',
            'q' => 'Muhammad',
        ]));
        $responseSearchKuis->assertStatus(200);
    }

    /**
     * Non-admin (Guru atau Siswa) diblokir dari endpoint koreksi nilai admin (403).
     */
    public function test_non_admin_cannot_access_admin_correction_endpoints()
    {
        $response = $this->actingAs($this->guru)->get(route('admin.koreksi.index'));
        $response->assertStatus(403);

        $responsePost = $this->actingAs($this->guru)
            ->post(route('admin.koreksi.tugas.update', $this->pengumpulan), [
                'nilai' => '90.00',
                'alasan_koreksi' => 'Percobaan koreksi oleh guru.',
                'idempotency_key' => (string) Str::uuid(),
            ]);

        $responsePost->assertStatus(403);
    }

    /**
     * AC-15 & Kebijakan 4: Admin dapat mengoreksi nilai tugas dengan justifikasi alasan.
     */
    public function test_admin_can_correct_task_grade_with_valid_reason()
    {
        $uuid = (string) Str::uuid();

        $response = $this->actingAs($this->admin)
            ->post(route('admin.koreksi.tugas.update', $this->pengumpulan), [
                'nilai' => '85.00',
                'catatan_guru' => 'Disetujui penambahan nilai pembuktian rumus.',
                'alasan_koreksi' => 'Hasil verifikasi ulang berkas fisik oleh tim akademik yayasan.',
                'idempotency_key' => $uuid,
            ]);

        $response->assertSessionHasNoErrors();
        $this->pengumpulan->refresh();

        $this->assertEquals('85.00', number_format((float)$this->pengumpulan->nilai, 2, '.', ''));

        $this->assertDatabaseHas('riwayat_penilaian_tugas', [
            'pengumpulan_tugas_id' => $this->pengumpulan->id,
            'actor_id' => $this->admin->id,
            'actor_role_at_action' => 'admin',
            'nilai_sebelum' => 70.00,
            'nilai_sesudah' => 85.00,
            'alasan_koreksi' => 'Hasil verifikasi ulang berkas fisik oleh tim akademik yayasan.',
            'jenis_operasi' => 'admin_correction',
            'tipe_aksi' => 'koreksi_admin',
            'idempotency_key' => $uuid,
        ]);
    }

    /**
     * AC-17 & Kebijakan 5: Alasan koreksi Admin yang kurang dari 10 karakter ditolak oleh validator (422).
     */
    public function test_admin_correction_with_reason_under_10_chars_is_rejected()
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.koreksi.tugas.update', $this->pengumpulan), [
                'nilai' => '80.00',
                'alasan_koreksi' => 'Koreksi', // Hanya 7 karakter (< 10)
                'idempotency_key' => (string) Str::uuid(),
            ]);

        $response->assertSessionHasErrors(['alasan_koreksi']);
        $this->pengumpulan->refresh();
        $this->assertEquals('70.00', number_format((float)$this->pengumpulan->nilai, 2, '.', ''));
    }

    /**
     * AC-16: Admin dapat mengoreksi poin kuis esai dan memicu rekalkulasi atomik.
     */
    public function test_admin_can_correct_quiz_essay_point_and_triggers_atomic_recalculation()
    {
        $uuid = (string) Str::uuid();

        $response = $this->actingAs($this->admin)
            ->post(route('admin.koreksi.kuis.update', $this->jawabanEsai), [
                'poin' => '90.00',
                'alasan_koreksi' => 'Penyesuaian rubrik penilaian esai pasca-sidang dewan guru.',
                'idempotency_key' => $uuid,
            ]);

        $response->assertSessionHasNoErrors();
        $this->jawabanEsai->refresh();
        $this->hasilKuis->refresh();

        $this->assertEquals('90.00', number_format((float)$this->jawabanEsai->poin_diperoleh, 2, '.', ''));
        $this->assertNull($this->jawabanEsai->is_benar); // Tetap NULL
        $this->assertEquals('90.00', number_format((float)$this->hasilKuis->nilai, 2, '.', '')); // Rekalkulasi akurat
    }

    /**
     * Koreksi Admin tanpa bergantung pada penugasan Guru aktif (Kebijakan 4).
     */
    public function test_admin_can_correct_without_active_assigned_guru()
    {
        $guruLain = User::where('nip_nis', '198205122005012003')->firstOrFail();
        $this->tugas->pengajaran->update(['guru_id' => $guruLain->id]);

        $uuid = (string) Str::uuid();
        $response = $this->actingAs($this->admin)
            ->post(route('admin.koreksi.tugas.update', $this->pengumpulan), [
                'nilai' => '95.00',
                'alasan_koreksi' => 'Koreksi otoritas admin independen dari penugasan guru aktif.',
                'idempotency_key' => $uuid,
            ]);

        $response->assertSessionHasNoErrors();
        $this->pengumpulan->refresh();
        $this->assertEquals('95.00', number_format((float)$this->pengumpulan->nilai, 2, '.', ''));
    }

    /**
     * Timeline riwayat terpadu menampilkan aksi Guru dan Admin untuk Tugas dan Kuis.
     */
    public function test_timeline_displays_guru_and_admin_actions_unified()
    {
        // 1. Koreksi Tugas oleh Admin
        $uuidTugas = (string) Str::uuid();
        $this->actingAs($this->admin)->post(route('admin.koreksi.tugas.update', $this->pengumpulan), [
            'nilai' => '88.00',
            'alasan_koreksi' => 'Koreksi administratif awal oleh yayasan.',
            'idempotency_key' => $uuidTugas,
        ]);

        $responseTugas = $this->actingAs($this->admin)
            ->getJson(route('admin.koreksi.tugas.riwayat', $this->pengumpulan));

        $responseTugas->assertStatus(200);
        $responseTugas->assertJsonPath('success', true);
        $this->assertEquals('admin', $responseTugas->json('riwayat.0.actor_role_at_action'));

        // 2. Koreksi Kuis oleh Admin
        $uuidKuis = (string) Str::uuid();
        $this->actingAs($this->admin)->post(route('admin.koreksi.kuis.update', $this->jawabanEsai), [
            'poin' => '85.00',
            'alasan_koreksi' => 'Koreksi administratif kuis oleh yayasan.',
            'idempotency_key' => $uuidKuis,
        ]);

        $responseKuis = $this->actingAs($this->admin)
            ->getJson(route('admin.koreksi.kuis.riwayat', $this->jawabanEsai));

        $responseKuis->assertStatus(200);
        $responseKuis->assertJsonPath('success', true);
        $this->assertEquals('admin', $responseKuis->json('riwayat.0.actor_role_at_action'));
    }

    /**
     * Idempotency Suite Admin Koreksi Tugas: Replay UUID identik tanpa duplikasi baris.
     */
    public function test_admin_koreksi_tugas_idempotent_replay()
    {
        $uuid = (string) Str::uuid();

        // Request 1
        $this->actingAs($this->admin)->post(route('admin.koreksi.tugas.update', $this->pengumpulan), [
            'nilai' => '80.00',
            'alasan_koreksi' => 'Alasan verifikasi fisik dewan guru yayasan.',
            'idempotency_key' => $uuid,
        ]);

        $countBefore = RiwayatPenilaianTugas::where('idempotency_key', $uuid)->count();
        $this->assertEquals(1, $countBefore);

        // Request 2 (Replay network retry)
        $response = $this->actingAs($this->admin)->post(route('admin.koreksi.tugas.update', $this->pengumpulan), [
            'nilai' => '80.00',
            'alasan_koreksi' => 'Alasan verifikasi fisik dewan guru yayasan.',
            'idempotency_key' => $uuid,
        ]);

        $response->assertSessionHasNoErrors();
        $countAfter = RiwayatPenilaianTugas::where('idempotency_key', $uuid)->count();
        $this->assertEquals(1, $countAfter); // Zero duplicate rows
    }

    /**
     * Idempotency Suite Admin Koreksi Tugas: Konflik payload, target, dan aktor ditolak 409.
     */
    public function test_admin_koreksi_tugas_idempotency_conflicts()
    {
        $uuid = (string) Str::uuid();

        // Simpan transaksi awal
        $this->actingAs($this->admin)->post(route('admin.koreksi.tugas.update', $this->pengumpulan), [
            'nilai' => '75.00',
            'alasan_koreksi' => 'Alasan valid koreksi awal.',
            'idempotency_key' => $uuid,
        ]);

        // 1. Payload Conflict (Nilai beda)
        $resPayload = $this->actingAs($this->admin)->post(route('admin.koreksi.tugas.update', $this->pengumpulan), [
            'nilai' => '90.00',
            'alasan_koreksi' => 'Alasan valid koreksi awal.',
            'idempotency_key' => $uuid,
        ]);
        $resPayload->assertStatus(409);

        // 2. Target Conflict (Target pengumpulan beda)
        $pengumpulanLain = PengumpulanTugas::create([
            'tugas_id' => $this->tugas->id,
            'siswa_id' => User::where('nip_nis', '20240002')->firstOrFail()->id,
            'teks_jawaban' => 'Jawaban siswa 2',
            'submitted_at' => now(),
        ]);
        $resTarget = $this->actingAs($this->admin)->post(route('admin.koreksi.tugas.update', $pengumpulanLain), [
            'nilai' => '75.00',
            'alasan_koreksi' => 'Alasan valid koreksi awal.',
            'idempotency_key' => $uuid,
        ]);
        $resTarget->assertStatus(409);

        // 3. Actor Conflict (Admin 2 memakai UUID yang sudah dipakai Admin 1)
        $admin2 = User::create([
            'name' => 'Admin Kedua',
            'nip_nis' => 'ADMIN002',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
        $resActor = $this->actingAs($admin2)->post(route('admin.koreksi.tugas.update', $this->pengumpulan), [
            'nilai' => '75.00',
            'alasan_koreksi' => 'Alasan valid koreksi awal.',
            'idempotency_key' => $uuid,
        ]);
        $resActor->assertStatus(409);
    }

    /**
     * Idempotency Suite Admin Koreksi Kuis: Replay UUID identik tanpa duplikasi baris.
     */
    public function test_admin_koreksi_kuis_idempotent_replay()
    {
        $uuid = (string) Str::uuid();

        // Request 1
        $this->actingAs($this->admin)->post(route('admin.koreksi.kuis.update', $this->jawabanEsai), [
            'poin' => '75.00',
            'alasan_koreksi' => 'Alasan koreksi kuis dewan akademik.',
            'idempotency_key' => $uuid,
        ]);

        $countBefore = RiwayatPenilaianKuisIsian::where('idempotency_key', $uuid)->count();
        $this->assertEquals(1, $countBefore);

        // Request 2 (Replay network retry)
        $response = $this->actingAs($this->admin)->post(route('admin.koreksi.kuis.update', $this->jawabanEsai), [
            'poin' => '75.00',
            'alasan_koreksi' => 'Alasan koreksi kuis dewan akademik.',
            'idempotency_key' => $uuid,
        ]);

        $response->assertSessionHasNoErrors();
        $countAfter = RiwayatPenilaianKuisIsian::where('idempotency_key', $uuid)->count();
        $this->assertEquals(1, $countAfter); // Zero duplicate rows
    }

    /**
     * Idempotency Suite Admin Koreksi Kuis: Konflik payload, target, dan aktor ditolak 409.
     */
    public function test_admin_koreksi_kuis_idempotency_conflicts()
    {
        $uuid = (string) Str::uuid();

        // Simpan transaksi awal
        $this->actingAs($this->admin)->post(route('admin.koreksi.kuis.update', $this->jawabanEsai), [
            'poin' => '80.00',
            'alasan_koreksi' => 'Alasan valid koreksi kuis.',
            'idempotency_key' => $uuid,
        ]);

        // 1. Payload Conflict (Poin beda)
        $resPayload = $this->actingAs($this->admin)->post(route('admin.koreksi.kuis.update', $this->jawabanEsai), [
            'poin' => '95.00',
            'alasan_koreksi' => 'Alasan valid koreksi kuis.',
            'idempotency_key' => $uuid,
        ]);
        $resPayload->assertStatus(409);

        // 2. Target Conflict (Target jawaban beda)
        $siswa2 = User::where('nip_nis', '20240002')->firstOrFail();
        $hasilKuis2 = HasilKuis::create([
            'kuis_id' => $this->kuis->id,
            'siswa_id' => $siswa2->id,
            'nilai' => 50.00,
            'mulai_at' => now()->subMinutes(15),
            'selesai_at' => now(),
        ]);
        $jawabanLain = JawabanKuis::create([
            'hasil_kuis_id' => $hasilKuis2->id,
            'kuis_id' => $this->kuis->id,
            'siswa_id' => $siswa2->id,
            'soal_id' => $this->jawabanEsai->soal_id,
            'teks_jawaban' => 'Jawaban esai siswa lain',
            'is_benar' => null,
            'poin_diperoleh' => 50.00,
        ]);
        $resTarget = $this->actingAs($this->admin)->post(route('admin.koreksi.kuis.update', $jawabanLain), [
            'poin' => '80.00',
            'alasan_koreksi' => 'Alasan valid koreksi kuis.',
            'idempotency_key' => $uuid,
        ]);
        $resTarget->assertStatus(409);

        // 3. Actor Conflict (Admin 2 memakai UUID yang sudah dipakai Admin 1)
        $admin2 = User::create([
            'name' => 'Admin Kedua Kuis',
            'nip_nis' => 'ADMIN003',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
        $resActor = $this->actingAs($admin2)->post(route('admin.koreksi.kuis.update', $this->jawabanEsai), [
            'poin' => '80.00',
            'alasan_koreksi' => 'Alasan valid koreksi kuis.',
            'idempotency_key' => $uuid,
        ]);
        $resActor->assertStatus(409);
    }
}
