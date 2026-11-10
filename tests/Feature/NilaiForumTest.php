<?php

namespace Tests\Feature;

use App\Models\ForumDiskusi;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use App\Models\User;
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

    // --- TEST NILAI ---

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
            $response = $this->actingAs($this->guru)->get(route('guru.nilai.input', $pengajaranLain));
            $response->assertStatus(403);
        } else {
            $this->assertTrue(true);
        }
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
