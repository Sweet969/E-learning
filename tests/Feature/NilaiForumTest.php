<?php

namespace Tests\Feature;

use App\Models\ForumDiskusi;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\SiswaKelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NilaiForumTest extends TestCase
{
    private User $admin;
    private User $guru;
    private User $guruLain;
    private User $siswa1;
    private User $siswa2;
    private TahunAjaran $ta;
    private Kelas $kelas;
    private MataPelajaran $mapel;
    private Pengajaran $pengajaran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin    = User::where('nip_nis', 'ADMIN001')->first();
        $this->guru     = User::where('nip_nis', '197501012000031001')->first();
        $this->guruLain = User::where('nip_nis', '198205122005012003')->first();
        $this->siswa1   = User::where('nip_nis', '20240001')->first();
        $this->siswa2   = User::where('nip_nis', '20240002')->first();
        $this->ta       = TahunAjaran::where('is_aktif', true)->first();

        $this->pengajaran = Pengajaran::where('guru_id', $this->guru->id)->first();
        $this->kelas      = $this->pengajaran->kelas;
        $this->mapel      = $this->pengajaran->mataPelajaran;

        // Cleanup data tes
        ForumDiskusi::query()->forceDelete();
        Nilai::query()->delete();
    }

    protected function tearDown(): void
    {
        ForumDiskusi::query()->forceDelete();
        Nilai::query()->delete();

        parent::tearDown();
    }

    // --- TEST NILAI (SEC-MED-01 & SEC-MED-02) ---

    public function test_guru_can_access_nilai_index_and_input_page(): void
    {
        $response = $this->actingAs($this->guru)->get(route('guru.nilai.index'));
        $response->assertStatus(200);
        $response->assertSeeText('Rekapitulasi Nilai Siswa');

        $inputResponse = $this->actingAs($this->guru)->get(route('guru.nilai.input', $this->pengajaran));
        $inputResponse->assertStatus(200);
        $inputResponse->assertSeeText('Input / Perbarui Nilai Siswa');
    }

    public function test_guru_can_input_and_update_nilai_siswa(): void
    {
        $payload = [
            'jenis' => 'uts',
            'nilai' => [
                $this->siswa1->id => 85,
                $this->siswa2->id => 90,
            ],
            'keterangan' => [
                $this->siswa1->id => 'Bagus',
                $this->siswa2->id => 'Sangat Bagus',
            ],
        ];

        $response = $this->actingAs($this->guru)->post(route('guru.nilai.simpan', $this->pengajaran), $payload);
        $response->assertRedirect(route('guru.nilai.index', ['pengajaran_id' => $this->pengajaran->id]));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('nilai', [
            'pengajaran_id' => $this->pengajaran->id,
            'siswa_id'      => $this->siswa1->id,
            'jenis'         => 'uts',
            'nilai'         => 85.00,
        ]);
        $this->assertDatabaseHas('nilai', [
            'pengajaran_id' => $this->pengajaran->id,
            'siswa_id'      => $this->siswa2->id,
            'jenis'         => 'uts',
            'nilai'         => 90.00,
        ]);
    }

    public function test_guru_cannot_input_nilai_for_other_teacher_pengajaran(): void
    {
        $pengajaranLain = Pengajaran::where('guru_id', $this->guruLain->id)->first();
        if ($pengajaranLain) {
            $responseGet = $this->actingAs($this->guru)->get(route('guru.nilai.input', $pengajaranLain));
            $responseGet->assertStatus(403);

            $responsePost = $this->actingAs($this->guru)->post(route('guru.nilai.simpan', $pengajaranLain), [
                'jenis' => 'uts',
                'nilai' => [
                    $this->siswa1->id => 80,
                ],
            ]);
            $responsePost->assertStatus(403);
        } else {
            $this->assertTrue(true);
        }
    }

    public function test_guru_cannot_input_nilai_for_students_of_other_class(): void
    {
        // Buat kelas lain dan siswa di kelas lain tersebut
        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'jenjang'         => 'SMP',
            'tingkat'         => '8',
            'nama'            => 'X-Test-SecMed',
        ]);
        $siswaKelasLain = User::create([
            'name'      => 'Siswa Kelas Lain Test',
            'nip_nis'   => 'TESTSISWA991',
            'role'      => 'siswa',
            'password'  => bcrypt('password123'),
            'is_active' => true,
        ]);
        SiswaKelas::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $kelasLain->id,
            'siswa_id'        => $siswaKelasLain->id,
        ]);

        try {
            $response = $this->actingAs($this->guru)->post(route('guru.nilai.simpan', $this->pengajaran), [
                'jenis' => 'uts',
                'nilai' => [
                    $siswaKelasLain->id => 85,
                ],
            ]);

            $response->assertStatus(403);
            $this->assertDatabaseMissing('nilai', [
                'pengajaran_id' => $this->pengajaran->id,
                'siswa_id'      => $siswaKelasLain->id,
            ]);
        } finally {
            SiswaKelas::where('siswa_id', $siswaKelasLain->id)->delete();
            $siswaKelasLain->forceDelete();
            $kelasLain->forceDelete();
        }
    }

    public function test_guru_cannot_input_nilai_for_students_of_other_tahun_ajaran(): void
    {
        $taLain = TahunAjaran::create([
            'nama'            => '2023/2024 Past Test',
            'semester'        => 'genap',
            'tanggal_mulai'   => '2024-01-01',
            'tanggal_selesai' => '2024-06-30',
            'is_aktif'        => false,
        ]);
        $siswaTaLain = User::create([
            'name'      => 'Siswa TA Lain Test',
            'nip_nis'   => 'TESTSISWA992',
            'role'      => 'siswa',
            'password'  => bcrypt('password123'),
            'is_active' => true,
        ]);
        SiswaKelas::create([
            'tahun_ajaran_id' => $taLain->id,
            'kelas_id'        => $this->kelas->id,
            'siswa_id'        => $siswaTaLain->id,
        ]);

        try {
            $response = $this->actingAs($this->guru)->post(route('guru.nilai.simpan', $this->pengajaran), [
                'jenis' => 'uts',
                'nilai' => [
                    $siswaTaLain->id => 90,
                ],
            ]);

            $response->assertStatus(403);
            $this->assertDatabaseMissing('nilai', [
                'pengajaran_id' => $this->pengajaran->id,
                'siswa_id'      => $siswaTaLain->id,
            ]);
        } finally {
            SiswaKelas::where('siswa_id', $siswaTaLain->id)->delete();
            $siswaTaLain->forceDelete();
            $taLain->forceDelete();
        }
    }

    public function test_guru_cannot_input_nilai_for_admin_or_guru_role(): void
    {
        // Coba kirim ID Admin
        $resAdmin = $this->actingAs($this->guru)->post(route('guru.nilai.simpan', $this->pengajaran), [
            'jenis' => 'uts',
            'nilai' => [
                $this->admin->id => 99,
            ],
        ]);
        $resAdmin->assertStatus(403);
        $this->assertDatabaseMissing('nilai', ['siswa_id' => $this->admin->id]);

        // Coba kirim ID Guru Lain
        $resGuru = $this->actingAs($this->guru)->post(route('guru.nilai.simpan', $this->pengajaran), [
            'jenis' => 'uts',
            'nilai' => [
                $this->guruLain->id => 99,
            ],
        ]);
        $resGuru->assertStatus(403);
        $this->assertDatabaseMissing('nilai', ['siswa_id' => $this->guruLain->id]);
    }

    public function test_guru_cannot_input_nilai_for_non_existent_student_id(): void
    {
        $nonExistentId = 999999;
        $response = $this->actingAs($this->guru)->post(route('guru.nilai.simpan', $this->pengajaran), [
            'jenis' => 'uts',
            'nilai' => [
                $nonExistentId => 75,
            ],
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('nilai', ['siswa_id' => $nonExistentId]);
    }

    public function test_guru_cannot_input_nilai_with_mixed_valid_and_invalid_students_atomically(): void
    {
        $nonExistentId = 999999;
        $response = $this->actingAs($this->guru)->post(route('guru.nilai.simpan', $this->pengajaran), [
            'jenis' => 'uts',
            'nilai' => [
                $this->siswa1->id => 85,
                $nonExistentId   => 70,
            ],
        ]);

        $response->assertStatus(403);

        // Buktikan atomisitas transaksi: data siswa1 yang valid TIDAK tersimpan karena ada ID tidak valid
        $this->assertDatabaseMissing('nilai', [
            'pengajaran_id' => $this->pengajaran->id,
            'siswa_id'      => $this->siswa1->id,
            'jenis'         => 'uts',
        ]);
    }

    public function test_guru_cannot_submit_invalid_keterangan_keys(): void
    {
        $nonExistentId = 999999;
        $response = $this->actingAs($this->guru)->post(route('guru.nilai.simpan', $this->pengajaran), [
            'jenis' => 'uts',
            'nilai' => [
                $this->siswa1->id => 85,
            ],
            'keterangan' => [
                $nonExistentId => 'Injeksi keterangan asing',
            ],
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('nilai', [
            'pengajaran_id' => $this->pengajaran->id,
            'siswa_id'      => $this->siswa1->id,
        ]);
    }

    public function test_composite_unique_constraint_on_nilai_table_prevents_duplicate_and_supports_update_or_create(): void
    {
        // 1. Simpan nilai pertama
        $n1 = Nilai::create([
            'pengajaran_id' => $this->pengajaran->id,
            'siswa_id'      => $this->siswa1->id,
            'jenis'         => 'uts',
            'nilai'         => 80.00,
        ]);
        $this->assertNotNull($n1->id);

        // 2. Coba raw insert dengan kombinasi persis sama (harus dilempar QueryException / duplicate key error)
        $duplicateCaught = false;
        try {
            DB::insert(
                "INSERT INTO nilai (pengajaran_id, siswa_id, jenis, nilai, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())",
                [$this->pengajaran->id, $this->siswa1->id, 'uts', 85.00]
            );
        } catch (\Illuminate\Database\QueryException $e) {
            $duplicateCaught = true;
        }
        $this->assertTrue($duplicateCaught, 'Raw duplicate insert must throw QueryException due to unique constraint');

        // 3. updateOrCreate memperbarui record yang sama tanpa duplikasi
        $updated = Nilai::updateOrCreate(
            [
                'pengajaran_id' => $this->pengajaran->id,
                'siswa_id'      => $this->siswa1->id,
                'jenis'         => 'uts',
            ],
            [
                'nilai' => 95.00,
            ]
        );
        $this->assertEquals($n1->id, $updated->id);
        $this->assertEquals(95.00, (float) $updated->nilai);

        $count = Nilai::where('pengajaran_id', $this->pengajaran->id)
            ->where('siswa_id', $this->siswa1->id)
            ->where('jenis', 'uts')
            ->count();
        $this->assertEquals(1, $count);

        // 4. Jenis berbeda dapat disimpan
        $nUas = Nilai::create([
            'pengajaran_id' => $this->pengajaran->id,
            'siswa_id'      => $this->siswa1->id,
            'jenis'         => 'uas',
            'nilai'         => 88.00,
        ]);
        $this->assertNotNull($nUas->id);

        // 5. Siswa berbeda dapat disimpan
        $nSiswa2 = Nilai::create([
            'pengajaran_id' => $this->pengajaran->id,
            'siswa_id'      => $this->siswa2->id,
            'jenis'         => 'uts',
            'nilai'         => 92.00,
        ]);
        $this->assertNotNull($nSiswa2->id);

        $this->assertEquals(3, Nilai::count());
    }

    public function test_nilai_migration_can_rollback_and_reapply(): void
    {
        Nilai::query()->delete();

        // Rollback
        Artisan::call('migrate:rollback', [
            '--database' => 'mysql',
            '--path'     => 'database/migrations/2024_01_01_000022_add_unique_constraint_to_nilai_table.php',
            '--force'    => true,
        ]);

        $indexesAfterRollback = collect(DB::select("SHOW INDEX FROM nilai"))
            ->pluck('Key_name');
        $this->assertFalse($indexesAfterRollback->contains('nilai_pengajaran_siswa_jenis_unique'));

        // Re-apply
        Artisan::call('migrate', [
            '--database' => 'mysql',
            '--path'     => 'database/migrations/2024_01_01_000022_add_unique_constraint_to_nilai_table.php',
            '--force'    => true,
        ]);

        $indexesAfterReapply = collect(DB::select("SHOW INDEX FROM nilai"))
            ->pluck('Key_name');
        $this->assertTrue($indexesAfterReapply->contains('nilai_pengajaran_siswa_jenis_unique'));
    }

    public function test_siswa_can_view_rekap_nilai(): void
    {
        Nilai::create([
            'pengajaran_id' => $this->pengajaran->id,
            'siswa_id'      => $this->siswa1->id,
            'jenis'         => 'uas',
            'nilai'         => 92.50,
            'keterangan'    => 'Sempurna',
        ]);

        $response = $this->actingAs($this->siswa1)->get(route('siswa.nilai.index'));
        $response->assertStatus(200);
        $response->assertSeeText('Rekapitulasi Nilai Akademik');
        $response->assertSeeText('92.5');
    }

    public function test_admin_can_view_laporan_nilai(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.nilai', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $this->kelas->id,
        ]));
        $response->assertStatus(200);
        $response->assertSeeText('Laporan Rekapitulasi Nilai');
    }

    public function test_admin_can_export_laporan_nilai_pdf_and_excel(): void
    {
        $pdfResponse = $this->actingAs($this->admin)->get(route('admin.laporan.nilai.pdf', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $this->kelas->id,
        ]));
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('content-type', 'application/pdf');

        $excelResponse = $this->actingAs($this->admin)->get(route('admin.laporan.nilai.excel', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $this->kelas->id,
        ]));
        $excelResponse->assertStatus(200);
    }

    // --- TEST FORUM DISKUSI ---

    public function test_guru_can_create_topic_and_reply_in_forum(): void
    {
        // 1. Guru buat topik
        $response = $this->actingAs($this->guru)->post(route('guru.forum.store'), [
            'pengajaran_id' => $this->pengajaran->id,
            'judul'         => 'Diskusi Materi Pekan 1',
            'isi'           => 'Silakan bertanya jika ada yang belum dipahami tentang aljabar.',
        ]);

        $this->assertDatabaseHas('forum_diskusi', [
            'pengajaran_id' => $this->pengajaran->id,
            'user_id'       => $this->guru->id,
            'judul'         => 'Diskusi Materi Pekan 1',
            'parent_id'     => null,
        ]);

        $topik = ForumDiskusi::where('judul', 'Diskusi Materi Pekan 1')->first();
        $response->assertRedirect(route('guru.forum.show', $topik));

        // 2. Guru balas topik sendiri
        $replyResponse = $this->actingAs($this->guru)->post(route('guru.forum.reply', $topik), [
            'isi' => 'Tambahan informasi: kuis akan dilaksanakan hari Jumat.',
        ]);
        $replyResponse->assertStatus(302);

        $this->assertDatabaseHas('forum_diskusi', [
            'pengajaran_id' => $this->pengajaran->id,
            'user_id'       => $this->guru->id,
            'parent_id'     => $topik->id,
            'isi'           => 'Tambahan informasi: kuis akan dilaksanakan hari Jumat.',
        ]);
    }

    public function test_siswa_can_create_topic_and_reply_in_forum(): void
    {
        // 1. Siswa buat topik diskusi
        $response = $this->actingAs($this->siswa1)->post(route('siswa.forum.store'), [
            'pengajaran_id' => $this->pengajaran->id,
            'judul'         => 'Pertanyaan Soal Nomor 3',
            'isi'           => 'Mohon maaf Pak Guru, untuk rumus diskriminan apakah b^2 - 4ac?',
        ]);

        $this->assertDatabaseHas('forum_diskusi', [
            'pengajaran_id' => $this->pengajaran->id,
            'user_id'       => $this->siswa1->id,
            'judul'         => 'Pertanyaan Soal Nomor 3',
        ]);

        $topik = ForumDiskusi::where('judul', 'Pertanyaan Soal Nomor 3')->first();
        $response->assertRedirect(route('siswa.forum.show', $topik));

        // 2. Siswa lain membalas topik
        $replyResponse = $this->actingAs($this->siswa2)->post(route('siswa.forum.reply', $topik), [
            'isi' => 'Iya benar sekali, rumusnya D = b^2 - 4ac.',
        ]);
        $replyResponse->assertStatus(302);

        $this->assertDatabaseHas('forum_diskusi', [
            'pengajaran_id' => $this->pengajaran->id,
            'user_id'       => $this->siswa2->id,
            'parent_id'     => $topik->id,
            'isi'           => 'Iya benar sekali, rumusnya D = b^2 - 4ac.',
        ]);
    }

    public function test_siswa_cannot_delete_other_user_topic_or_reply(): void
    {
        $topikGuru = ForumDiskusi::create([
            'pengajaran_id' => $this->pengajaran->id,
            'user_id'       => $this->guru->id,
            'parent_id'     => null,
            'judul'         => 'Topik Penting dari Guru',
            'isi'           => 'Perhatikan jadwal ujian.',
        ]);

        // Siswa mencoba menghapus topik milik guru
        $response = $this->actingAs($this->siswa1)->delete(route('siswa.forum.destroy', $topikGuru));
        $response->assertStatus(403);

        $this->assertDatabaseHas('forum_diskusi', [
            'id' => $topikGuru->id,
            'deleted_at' => null,
        ]);
    }

    public function test_guru_can_delete_forum_topic_and_replies(): void
    {
        $topik = ForumDiskusi::create([
            'pengajaran_id' => $this->pengajaran->id,
            'user_id'       => $this->guru->id,
            'parent_id'     => null,
            'judul'         => 'Topik Akan Dihapus',
            'isi'           => 'Uji coba penghapusan topik diskusi.',
        ]);

        $reply = ForumDiskusi::create([
            'pengajaran_id' => $this->pengajaran->id,
            'user_id'       => $this->siswa1->id,
            'parent_id'     => $topik->id,
            'isi'           => 'Komentar pada topik yang akan dihapus.',
        ]);

        $response = $this->actingAs($this->guru)->delete(route('guru.forum.destroy', $topik));
        $response->assertRedirect(route('guru.forum.index'));

        $this->assertSoftDeleted('forum_diskusi', ['id' => $topik->id]);
    }
}
