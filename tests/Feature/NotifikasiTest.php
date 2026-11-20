<?php

namespace Tests\Feature;

use App\Models\ForumDiskusi;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Notifikasi;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use App\Services\NilaiService;
use App\Services\NotifikasiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $guru;
    private User $siswa1;
    private User $siswa2;
    private TahunAjaran $ta;
    private Kelas $kelas;
    private MataPelajaran $mapel;
    private Pengajaran $pengajaran;
    private NotifikasiService $notifikasiService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin    = User::where('nip_nis', 'ADMIN001')->first();
        $this->guru     = User::where('nip_nis', '197501012000031001')->first();
        $this->siswa1   = User::where('nip_nis', '20240001')->first();
        $this->siswa2   = User::where('nip_nis', '20240002')->first();
        $this->ta       = TahunAjaran::where('is_aktif', true)->first();

        $this->pengajaran = Pengajaran::where('guru_id', $this->guru->id)->first();
        $this->kelas      = $this->pengajaran->kelas;
        $this->mapel      = $this->pengajaran->mataPelajaran;

        $this->notifikasiService = app(NotifikasiService::class);

        // Bersihkan data tes
        Notifikasi::query()->delete();
        PengumpulanTugas::query()->delete();
        Tugas::query()->delete();
        Kuis::query()->delete();
        ForumDiskusi::query()->forceDelete();
    }

    protected function tearDown(): void
    {
        Notifikasi::query()->delete();
        PengumpulanTugas::query()->delete();
        Tugas::query()->delete();
        Kuis::query()->delete();
        ForumDiskusi::query()->forceDelete();

        parent::tearDown();
    }

    public function test_notifikasi_service_kirim_dan_hitung_belum_dibaca(): void
    {
        $this->assertEquals(0, $this->notifikasiService->hitungBelumDibaca($this->siswa1->id));

        $notif = $this->notifikasiService->kirim(
            $this->siswa1,
            'Pengumuman Ujian',
            'Ujian dilaksanakan pekan depan.',
            'jadwal',
            route('siswa.dashboard')
        );

        $this->assertDatabaseHas('notifikasi', [
            'id'      => $notif->id,
            'user_id' => $this->siswa1->id,
            'judul'   => 'Pengumuman Ujian',
            'is_read' => false,
        ]);

        $this->assertEquals(1, $this->notifikasiService->hitungBelumDibaca($this->siswa1->id));
    }

    public function test_user_can_view_notifikasi_index_and_filter_belum_dibaca(): void
    {
        $this->notifikasiService->kirim($this->siswa1, 'Notifikasi A', 'Pesan A', 'tugas');
        $this->notifikasiService->kirim($this->siswa1, 'Notifikasi B', 'Pesan B', 'kuis');

        $response = $this->actingAs($this->siswa1)->get(route('notifikasi.index'));
        $response->assertStatus(200);
        $response->assertSeeText('Pusat Notifikasi');
        $response->assertSeeText('Notifikasi A');
        $response->assertSeeText('Notifikasi B');

        $filterResponse = $this->actingAs($this->siswa1)->get(route('notifikasi.index', ['filter' => 'belum_dibaca']));
        $filterResponse->assertStatus(200);
        $filterResponse->assertSeeText('Notifikasi A');
    }

    public function test_user_can_read_notifikasi_and_redirect_to_target_url(): void
    {
        $notif = $this->notifikasiService->kirim(
            $this->siswa1,
            'Tugas Baru Aljabar',
            'Batas waktu besok',
            'tugas',
            route('siswa.dashboard')
        );

        $response = $this->actingAs($this->siswa1)->get(route('notifikasi.baca', $notif));
        $response->assertRedirect(route('siswa.dashboard'));

        $this->assertDatabaseHas('notifikasi', [
            'id'      => $notif->id,
            'is_read' => true,
        ]);
        $this->assertEquals(0, $this->notifikasiService->hitungBelumDibaca($this->siswa1->id));
    }

    public function test_user_cannot_read_another_user_notifikasi(): void
    {
        $notif = $this->notifikasiService->kirim($this->siswa1, 'Rahasia Siswa 1', 'Pesan rahasia', 'tugas');

        $response = $this->actingAs($this->siswa2)->get(route('notifikasi.baca', $notif));
        $response->assertStatus(403);
    }

    public function test_user_can_mark_all_notifikasi_as_read(): void
    {
        $this->notifikasiService->kirim($this->siswa1, 'Notif 1', 'Pesan 1', 'tugas');
        $this->notifikasiService->kirim($this->siswa1, 'Notif 2', 'Pesan 2', 'kuis');

        $this->assertEquals(2, $this->notifikasiService->hitungBelumDibaca($this->siswa1->id));

        $response = $this->actingAs($this->siswa1)->post(route('notifikasi.tandai-semua'));
        $response->assertStatus(302);

        $this->assertEquals(0, $this->notifikasiService->hitungBelumDibaca($this->siswa1->id));
    }

    public function test_tugas_observer_triggers_notification_to_students(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'      => $this->pengajaran->id,
            'judul'              => 'Latihan Soal Observer',
            'deskripsi'          => 'Kerjakan dengan teliti',
            'tipe_pengumpulan'   => 'teks',
            'batas_pengumpulan'  => now()->addDays(2),
            'is_nilai_published' => false,
        ]);

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->siswa1->id,
            'tipe'    => 'tugas',
            'judul'   => 'Tugas Baru: Latihan Soal Observer',
        ]);
    }

    public function test_kuis_observer_triggers_notification_to_students(): void
    {
        $kuis = Kuis::create([
            'pengajaran_id' => $this->pengajaran->id,
            'judul'         => 'Kuis Bab Observer',
            'deskripsi'     => 'Kuis online 30 menit',
            'durasi_menit'  => 30,
            'waktu_mulai'   => now()->subMinute(),
            'waktu_selesai' => now()->addDay(),
            'max_percobaan' => 2,
        ]);

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->siswa1->id,
            'tipe'    => 'kuis',
            'judul'   => 'Kuis Baru: Kuis Bab Observer',
        ]);
    }

    public function test_forum_observer_triggers_notification_on_topic_and_reply(): void
    {
        // 1. Siswa membuat topik
        $topik = ForumDiskusi::create([
            'pengajaran_id' => $this->pengajaran->id,
            'user_id'       => $this->siswa1->id,
            'judul'         => 'Pertanyaan Tentang Observer',
            'isi'           => 'Apakah observer otomatis terdaftar?',
        ]);

        // Guru mendapat notifikasi topik baru dari siswa
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->guru->id,
            'tipe'    => 'forum',
            'judul'   => 'Topik Diskusi Baru: Pertanyaan Tentang Observer',
        ]);

        // Rekan siswa mendapat notifikasi
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->siswa2->id,
            'tipe'    => 'forum',
            'judul'   => 'Topik Diskusi Baru: Pertanyaan Tentang Observer',
        ]);

        // 2. Guru membalas topik
        $reply = ForumDiskusi::create([
            'pengajaran_id' => $this->pengajaran->id,
            'user_id'       => $this->guru->id,
            'parent_id'     => $topik->id,
            'isi'           => 'Ya, observer terdaftar di EventServiceProvider.',
        ]);

        // Siswa pembuat topik mendapat notifikasi tanggapan baru
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->siswa1->id,
            'tipe'    => 'forum',
            'judul'   => 'Tanggapan Baru di Diskusi',
        ]);
    }

    public function test_publish_nilai_tugas_triggers_notification_to_students(): void
    {
        $tugas = Tugas::create([
            'pengajaran_id'      => $this->pengajaran->id,
            'judul'              => 'Tugas Finalisasi Rapor',
            'deskripsi'          => 'Tugas penilaian akhir',
            'tipe_pengumpulan'   => 'teks',
            'batas_pengumpulan'  => now()->addDays(1),
            'is_nilai_published' => false,
        ]);

        // Siswa mengumpulkan tugas
        $pengumpulan = PengumpulanTugas::create([
            'tugas_id'           => $tugas->id,
            'siswa_id'           => $this->siswa1->id,
            'konten_teks'        => 'Jawaban tugas saya',
            'tanggal_kumpul'     => now(),
            'nilai'              => 95.00,
            'catatan_guru'       => 'Sangat baik',
            'status_pengumpulan' => 'tepat_waktu',
        ]);

        $nilaiService = app(NilaiService::class);
        $this->assertTrue($nilaiService->canPublishNilaiTugas($tugas));
        $this->assertTrue($nilaiService->publishNilaiTugas($tugas));

        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->siswa1->id,
            'tipe'    => 'nilai',
            'judul'   => 'Nilai Tugas Telah Diumumkan: Tugas Finalisasi Rapor',
        ]);
    }

    public function test_navbar_renders_notifikasi_dropdown_with_unread_badge(): void
    {
        $this->notifikasiService->kirim($this->guru, 'Jadwal Baru', 'Ada jadwal besok', 'jadwal');

        $response = $this->actingAs($this->guru)->get(route('guru.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('id="notifDropdown"', false);
        $response->assertSeeText('Jadwal Baru');
    }
}
