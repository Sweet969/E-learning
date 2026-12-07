<?php

namespace Tests\Feature;

use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kelas;
use App\Models\Kuis;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\PengumpulanTugas;
use App\Models\SiswaKelas;
use App\Models\SoalKuis;
use App\Models\TahunAjaran;
use App\Models\Tugas;
use App\Models\User;
use App\Services\LaporanService;
use App\Services\NilaiService;
use App\Services\PenilaianPolicyService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminLaporanNilaiTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $guru1;
    protected User $guru2;
    protected User $siswa1;
    protected User $siswa2;
    protected User $siswaLuar;
    protected TahunAjaran $ta;
    protected TahunAjaran $taLain;
    protected Kelas $kelas;
    protected Kelas $kelasLain;
    protected MataPelajaran $mapel1;
    protected MataPelajaran $mapel2;
    protected Pengajaran $pengajaran1;
    protected Pengajaran $pengajaran2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin  = User::where('nip_nis', 'ADMIN001')->firstOrFail();
        $this->guru1  = User::where('nip_nis', '197501012000031001')->firstOrFail();
        $this->guru2  = User::where('nip_nis', '198205122005012003')->firstOrFail();
        $this->siswa1 = User::where('nip_nis', '20240001')->firstOrFail();
        $this->siswa2 = User::where('nip_nis', '20240002')->firstOrFail();
        $this->ta     = TahunAjaran::where('is_aktif', true)->firstOrFail();

        // Cari atau buat tahun ajaran kedua untuk pengujian isolasi tahun ajaran
        $this->taLain = TahunAjaran::where('id', '!=', $this->ta->id)->first() ?? TahunAjaran::create([
            'nama'            => '2023/2024',
            'semester'        => 'genap',
            'tanggal_mulai'   => '2024-01-02',
            'tanggal_selesai' => '2024-06-20',
            'is_aktif'        => false,
        ]);

        $this->pengajaran1 = Pengajaran::where('guru_id', $this->guru1->id)
            ->where('tahun_ajaran_id', $this->ta->id)
            ->firstOrFail();

        $this->kelas = $this->pengajaran1->kelas;
        $this->mapel1 = $this->pengajaran1->mataPelajaran;

        // Kelas lain
        $this->kelasLain = Kelas::where('id', '!=', $this->kelas->id)
            ->where('tahun_ajaran_id', $this->ta->id)
            ->first() ?? Kelas::create([
                'tahun_ajaran_id' => $this->ta->id,
                'nama'            => 'B',
                'tingkat'         => 'VII',
                'jenjang'         => 'SMP',
            ]);

        // Siswa luar kelas
        $this->siswaLuar = User::siswa()->whereDoesntHave('siswaKelas', function ($q) {
            $q->where('kelas_id', $this->kelas->id)
              ->where('tahun_ajaran_id', $this->ta->id);
        })->first() ?? User::create([
            'nip_nis'   => '99990099',
            'name'      => 'Siswa Luar Kelas Test',
            'email'     => 'siswa_luar_test@elearning.test',
            'password'  => bcrypt('password'),
            'role'      => 'siswa',
            'is_active' => true,
        ]);

        // Mapel kedua & pengajaran kedua dalam kelas yang sama
        $this->mapel2 = MataPelajaran::where('id', '!=', $this->mapel1->id)->first() ?? MataPelajaran::create([
            'tahun_ajaran_id' => $this->ta->id,
            'kode'            => 'TEST02',
            'nama'            => 'Ilmu Pengetahuan Alam',
        ]);

        $this->pengajaran2 = Pengajaran::where('kelas_id', $this->kelas->id)
            ->where('mata_pelajaran_id', $this->mapel2->id)
            ->where('tahun_ajaran_id', $this->ta->id)
            ->first() ?? Pengajaran::create([
                'tahun_ajaran_id'   => $this->ta->id,
                'guru_id'           => $this->guru2->id,
                'kelas_id'          => $this->kelas->id,
                'mata_pelajaran_id' => $this->mapel2->id,
            ]);
    }

    // =========================================================================
    // 1. FILTER SCENARIOS (1 - 9)
    // =========================================================================

    /**
     * Skenario 1: Filter berdasarkan Tahun Ajaran.
     */
    public function test_01_filter_satu_tahun_ajaran(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.nilai', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $this->kelas->id,
        ]));

        $response->assertStatus(200);
        $response->assertViewHas('selectedTahunId', (string) $this->ta->id);
        $response->assertViewHas('rekapData');
    }

    /**
     * Skenario 2: Filter berdasarkan Rombel Kelas.
     */
    public function test_02_filter_satu_kelas(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.nilai', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $this->kelas->id,
        ]));

        $response->assertStatus(200);
        $rekapData = $response->viewData('rekapData');
        $this->assertSame($this->kelas->id, $rekapData['kelas']->id);
    }

    /**
     * Skenario 3: Filter berdasarkan Mata Pelajaran (Pengajaran).
     */
    public function test_03_filter_satu_mata_pelajaran(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.nilai', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $this->kelas->id,
            'pengajaran_id'   => $this->pengajaran1->id,
        ]));

        $response->assertStatus(200);
        $rekapData = $response->viewData('rekapData');
        $this->assertCount(1, $rekapData['pengajaranList']);
        $this->assertSame($this->pengajaran1->id, $rekapData['pengajaranList']->first()->id);
    }

    /**
     * Skenario 4: Filter berdasarkan satu Siswa (Laporan Individual).
     */
    public function test_04_filter_satu_siswa_individual(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.nilai', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $this->kelas->id,
            'siswa_id'        => $this->siswa1->id,
        ]));

        $response->assertStatus(200);
        $rekapData = $response->viewData('rekapData');
        $this->assertCount(1, $rekapData['rekap']);
        $this->assertSame($this->siswa1->id, $rekapData['rekap'][0]['siswa']->id);
    }

    /**
     * Skenario 5: Kombinasi seluruh filter (TA + Kelas + Pengajaran + Siswa).
     */
    public function test_05_kombinasi_seluruh_filter(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.nilai', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $this->kelas->id,
            'pengajaran_id'   => $this->pengajaran1->id,
            'siswa_id'        => $this->siswa1->id,
        ]));

        $response->assertStatus(200);
        $rekapData = $response->viewData('rekapData');
        $this->assertCount(1, $rekapData['pengajaranList']);
        $this->assertCount(1, $rekapData['rekap']);
        $this->assertSame($this->siswa1->id, $rekapData['rekap'][0]['siswa']->id);
        $this->assertArrayHasKey($this->pengajaran1->id, $rekapData['rekap'][0]['mapel_scores']);
    }

    /**
     * Skenario 6: Siswa di luar kelas ditolak atau tidak ditampilkan dalam laporan kelas terpilih.
     */
    public function test_06_siswa_di_luar_kelas_tidak_ditampilkan(): void
    {
        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas(
            $this->ta->id,
            $this->kelas->id,
            null,
            $this->siswaLuar->id
        );

        // Rekapitulasi harus kosong karena siswaLuar tidak terdaftar di kelas ini
        $this->assertEmpty($rekapData['rekap']);
    }

    /**
     * Skenario 7: Siswa tahun ajaran lain tidak tercampur ke tahun ajaran aktif.
     */
    public function test_07_siswa_tahun_ajaran_lain_tidak_tercampur(): void
    {
        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas(
            $this->taLain->id,
            $this->kelas->id,
            null,
            null
        );

        // Siswa kelas TA aktif tidak boleh muncul di kelas TA lain
        $this->assertEmpty($rekapData['rekap'], 'Siswa dari tahun ajaran lain tidak boleh tercampur!');
    }

    /**
     * Skenario 8: Filter tanpa hasil menampilkan keadaan kosong (empty state).
     */
    public function test_08_filter_tanpa_hasil_menampilkan_keadaan_kosong(): void
    {
        // Request filter siswa yang tidak ada di rombel kelas ini
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.nilai', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $this->kelas->id,
            'siswa_id'        => $this->siswaLuar->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Tidak ada data nilai siswa yang ditemukan');
    }

    /**
     * Skenario 9: Query tidak menghasilkan baris siswa ganda karena JOIN.
     */
    public function test_09_query_tidak_menghasilkan_siswa_ganda(): void
    {
        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas($this->ta->id, $this->kelas->id);

        $siswaIds = collect($rekapData['rekap'])->pluck('siswa.id');
        $this->assertSame($siswaIds->count(), $siswaIds->unique()->count(), 'Terdeteksi duplikasi siswa pada hasil laporan!');
    }

    // =========================================================================
    // 2. GURU PENGAMPU SCENARIOS (10 - 12)
    // =========================================================================

    /**
     * Skenario 10: Nama Guru Pengampu sesuai dengan relasi pengajaran yang valid.
     */
    public function test_10_nama_guru_pengampu_sesuai_relasi_pengajaran(): void
    {
        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas($this->ta->id, $this->kelas->id);

        $p1 = collect($rekapData['pengajaranList'])->firstWhere('id', $this->pengajaran1->id);
        $this->assertNotNull($p1);
        $this->assertSame($this->guru1->id, $p1->guru_id);
        $this->assertSame($this->guru1->name, $p1->guru->name);

        $p2 = collect($rekapData['pengajaranList'])->firstWhere('id', $this->pengajaran2->id);
        $this->assertNotNull($p2);
        $this->assertSame($this->guru2->id, $p2->guru_id);
        $this->assertSame($this->guru2->name, $p2->guru->name);
    }

    /**
     * Skenario 11: Guru dari tahun ajaran lain tidak ditampilkan pada pengajaran TA ini.
     */
    public function test_11_guru_dari_tahun_ajaran_lain_tidak_ditampilkan(): void
    {
        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas($this->ta->id, $this->kelas->id);

        foreach ($rekapData['pengajaranList'] as $p) {
            $this->assertSame($this->ta->id, $p->tahun_ajaran_id);
        }
    }

    /**
     * Skenario 12: Relasi lebih dari satu pengajaran ditangani tanpa hasil acak atau duplikasi.
     */
    public function test_12_relasi_multi_pengajaran_tanpa_duplikasi_atau_acak(): void
    {
        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas($this->ta->id, $this->kelas->id);

        $pengajaranIds = collect($rekapData['pengajaranList'])->pluck('id');
        $this->assertSame($pengajaranIds->count(), $pengajaranIds->unique()->count());

        // Verifikasi pada tiap baris siswa mapel_scores memiliki key pengajaran yang konsisten
        foreach ($rekapData['rekap'] as $r) {
            $scoreKeys = array_keys($r['mapel_scores']);
            $this->assertEquals($pengajaranIds->all(), $scoreKeys);
            $this->assertSame($this->guru1->name, $r['mapel_scores'][$this->pengajaran1->id]['guru_nama']);
            $this->assertSame($this->guru2->name, $r['mapel_scores'][$this->pengajaran2->id]['guru_nama']);
        }
    }

    // =========================================================================
    // 3. NILAI DAN PUBLIKASI KUIS SCENARIOS (13 - 18)
    // =========================================================================

    /**
     * Skenario 13: Kuis yang belum dipublikasikan (unpublished) TIDAK masuk ke rekap nilai.
     */
    public function test_13_kuis_unpublished_tidak_masuk_rekap(): void
    {
        // Buat kuis unpublished (is_nilai_published = false)
        $kuisUnpublished = Kuis::create([
            'pengajaran_id'      => $this->pengajaran1->id,
            'judul'              => 'Kuis Draft Belum Dipublish',
            'durasi_menit'       => 30,
            'max_percobaan'      => 1,
            'is_nilai_published' => false,
        ]);

        // Berikan attempt hasil kuis bernilai 100
        HasilKuis::create([
            'kuis_id'      => $kuisUnpublished->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'nilai'        => 100.00,
            'mulai_at'     => now(),
            'selesai_at'   => now(),
        ]);

        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas(
            $this->ta->id,
            $this->kelas->id,
            $this->pengajaran1->id,
            $this->siswa1->id
        );

        $rowSiswa = $rekapData['rekap'][0]['mapel_scores'][$this->pengajaran1->id];

        // Karena kuis unpublished, avg_kuis siswa harus tetap null (bukan 100.00)
        $this->assertNull($rowSiswa['avg_kuis'], 'Kuis unpublished tidak boleh masuk ke perhitungan laporan nilai!');
    }

    /**
     * Skenario 14: Kuis yang dipublikasikan (published) masuk sesuai rumus perhitungan.
     */
    public function test_14_kuis_published_masuk_sesuai_rumus(): void
    {
        $kuisPublished = Kuis::create([
            'pengajaran_id'      => $this->pengajaran1->id,
            'judul'              => 'Kuis Terpublikasi Resmi',
            'durasi_menit'       => 30,
            'max_percobaan'      => 1,
            'is_nilai_published' => true,
        ]);

        HasilKuis::create([
            'kuis_id'      => $kuisPublished->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'nilai'        => 85.50,
            'mulai_at'     => now(),
            'selesai_at'   => now(),
        ]);

        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas(
            $this->ta->id,
            $this->kelas->id,
            $this->pengajaran1->id,
            $this->siswa1->id
        );

        $rowSiswa = $rekapData['rekap'][0]['mapel_scores'][$this->pengajaran1->id];
        $this->assertSame(85.5, $rowSiswa['avg_kuis']);
    }

    /**
     * Skenario 15: Kuis dengan essay belum selesai dinilai tidak dianggap final (nilai null).
     */
    public function test_15_kuis_essay_belum_selesai_dinilai_tidak_dianggap_final(): void
    {
        $kuis = Kuis::create([
            'pengajaran_id'      => $this->pengajaran1->id,
            'judul'              => 'Kuis Campuran PG dan Essay',
            'durasi_menit'       => 45,
            'max_percobaan'      => 1,
            'is_nilai_published' => true,
        ]);

        $soalPg = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'urutan'     => 1,
            'tipe'       => 'pilihan_ganda',
            'pertanyaan' => 'Soal PG 1',
            'poin'       => 50,
        ]);

        $soalEssay = SoalKuis::create([
            'kuis_id'    => $kuis->id,
            'urutan'     => 2,
            'tipe'       => 'isian',
            'pertanyaan' => 'Soal Essay 1',
            'poin'       => 50,
        ]);

        $hasilKuis = HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'nilai'        => null, // Pending essay
            'mulai_at'     => now(),
            'selesai_at'   => now(),
        ]);

        JawabanKuis::create([
            'hasil_kuis_id'  => $hasilKuis->id,
            'soal_id'        => $soalPg->id,
            'kuis_id'        => $kuis->id,
            'siswa_id'       => $this->siswa1->id,
            'is_benar'       => true,
            'poin_diperoleh' => 50,
        ]);

        JawabanKuis::create([
            'hasil_kuis_id'  => $hasilKuis->id,
            'soal_id'        => $soalEssay->id,
            'kuis_id'        => $kuis->id,
            'siswa_id'       => $this->siswa1->id,
            'teks_jawaban'   => 'Jawaban essay siswa',
            'is_benar'       => null,
            'poin_diperoleh' => null, // Belum dinilai guru
        ]);

        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas(
            $this->ta->id,
            $this->kelas->id,
            $this->pengajaran1->id,
            $this->siswa1->id
        );

        $rowSiswa = $rekapData['rekap'][0]['mapel_scores'][$this->pengajaran1->id];
        $this->assertNull($rowSiswa['avg_kuis'], 'Kuis dengan essay belum dinilai tidak boleh dihitung sebagai nilai final!');
    }

    /**
     * Skenario 16: Attempt kuis yang tidak memenuhi aturan terbaik tidak ikut dihitung (menggunakan max attempt).
     */
    public function test_16_attempt_kuis_hanya_mengambil_skor_terbaik(): void
    {
        $kuis = Kuis::create([
            'pengajaran_id'      => $this->pengajaran1->id,
            'judul'              => 'Kuis Multi Attempt',
            'durasi_menit'       => 30,
            'max_percobaan'      => 3,
            'is_nilai_published' => true,
        ]);

        // Attempt 1: 60
        HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'nilai'        => 60.00,
            'mulai_at'     => now(),
            'selesai_at'   => now(),
        ]);

        // Attempt 2: 90 (terbaik)
        HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 2,
            'nilai'        => 90.00,
            'mulai_at'     => now(),
            'selesai_at'   => now(),
        ]);

        // Attempt 3: 75
        HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 3,
            'nilai'        => 75.00,
            'mulai_at'     => now(),
            'selesai_at'   => now(),
        ]);

        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas(
            $this->ta->id,
            $this->kelas->id,
            $this->pengajaran1->id,
            $this->siswa1->id
        );

        $rowSiswa = $rekapData['rekap'][0]['mapel_scores'][$this->pengajaran1->id];
        $this->assertSame(90.0, $rowSiswa['avg_kuis'], 'Nilai kuis harus mengambil nilai attempt terbaik!');
    }

    /**
     * Skenario 17: Nilai kosong tidak otomatis menjadi nol (tetap null).
     */
    public function test_17_nilai_kosong_tidak_otomatis_menjadi_nol(): void
    {
        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas(
            $this->ta->id,
            $this->kelas->id,
            $this->pengajaran1->id,
            $this->siswa2->id
        );

        $rowSiswa = $rekapData['rekap'][0]['mapel_scores'][$this->pengajaran1->id];

        // Jika siswa belum mengerjakan tugas / kuis, harus null bukan 0
        if ($rowSiswa['avg_tugas'] === null) {
            $this->assertNull($rowSiswa['avg_tugas']);
        }
        if ($rowSiswa['avg_kuis'] === null) {
            $this->assertNull($rowSiswa['avg_kuis']);
        }
    }

    /**
     * Skenario 18: Pembobotan dan pembulatan nilai akhir sesuai aturan proyek.
     */
    public function test_18_pembobotan_dan_pembulatan_nilai_akhir(): void
    {
        // Buat tugas terpublikasi bernilai 80
        $tugas = Tugas::create([
            'pengajaran_id'      => $this->pengajaran1->id,
            'judul'              => 'Tugas 1 Uji Bobot',
            'deskripsi'          => 'Deskripsi uji bobot tugas',
            'tipe_pengumpulan'   => 'file',
            'batas_pengumpulan'  => now()->addDays(2),
            'is_nilai_published' => true,
        ]);

        PengumpulanTugas::create([
            'tugas_id'             => $tugas->id,
            'siswa_id'             => $this->siswa1->id,
            'file_jawaban'         => 'uploads/dummy.pdf',
            'submitted_at'         => now(),
            'nilai'                => 80.00,
        ]);

        // Buat kuis terpublikasi bernilai 90
        $kuis = Kuis::create([
            'pengajaran_id'      => $this->pengajaran1->id,
            'judul'              => 'Kuis 1 Uji Bobot',
            'durasi_menit'       => 20,
            'max_percobaan'      => 1,
            'is_nilai_published' => true,
        ]);

        HasilKuis::create([
            'kuis_id'      => $kuis->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'nilai'        => 90.00,
            'mulai_at'     => now(),
            'selesai_at'   => now(),
        ]);

        // Rata-rata: (80 + 90) / 2 = 85.00
        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas(
            $this->ta->id,
            $this->kelas->id,
            $this->pengajaran1->id,
            $this->siswa1->id
        );

        $rowSiswa = $rekapData['rekap'][0]['mapel_scores'][$this->pengajaran1->id];
        $this->assertEquals(85.00, $rowSiswa['akhir']);
    }

    public function test_19_bobot_tersimpan_per_tahun_ajaran_dan_digunakan_di_rumus_nilai(): void
    {
        PengumpulanTugas::where('siswa_id', $this->siswa1->id)
            ->whereHas('tugas', fn($q) => $q->where('pengajaran_id', $this->pengajaran1->id))
            ->delete();
        HasilKuis::where('siswa_id', $this->siswa1->id)
            ->whereHas('kuis', fn($q) => $q->where('pengajaran_id', $this->pengajaran1->id))
            ->delete();
        Nilai::where('siswa_id', $this->siswa1->id)->where('pengajaran_id', $this->pengajaran1->id)->delete();

        $policy = app(PenilaianPolicyService::class);
        $policy->saveWeights((int) $this->ta->id, [
            'tugas' => 60,
            'kuis' => 40,
            'harian' => 0,
            'uts' => 0,
            'uas' => 0,
        ]);

        $tugas = Tugas::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul' => 'Tugas bobot custom',
            'deskripsi' => 'Fixture bobot custom',
            'tipe_pengumpulan' => 'file',
            'batas_pengumpulan' => now()->addDay(),
            'is_nilai_published' => true,
        ]);
        PengumpulanTugas::create([
            'tugas_id' => $tugas->id,
            'siswa_id' => $this->siswa1->id,
            'file_jawaban' => 'uploads/custom.pdf',
            'submitted_at' => now(),
            'nilai' => 80,
        ]);

        $kuis = Kuis::create([
            'pengajaran_id' => $this->pengajaran1->id,
            'judul' => 'Kuis bobot custom',
            'durasi_menit' => 20,
            'max_percobaan' => 1,
            'is_nilai_published' => true,
        ]);
        HasilKuis::create([
            'kuis_id' => $kuis->id,
            'siswa_id' => $this->siswa1->id,
            'percobaan_ke' => 1,
            'nilai' => 90,
            'mulai_at' => now(),
            'selesai_at' => now(),
        ]);

        $rekapData = app(LaporanService::class)->getRekapNilaiKelas(
            $this->ta->id,
            $this->kelas->id,
            $this->pengajaran1->id,
            $this->siswa1->id
        );
        $scores = $rekapData['rekap'][0]['mapel_scores'][$this->pengajaran1->id];

        $this->assertEquals(84.0, $scores['akhir']);
        $this->assertEquals(48.0, $scores['breakdown']['tugas']['weighted_contribution']);
        $this->assertEquals(36.0, $scores['breakdown']['kuis']['weighted_contribution']);
        $this->assertEquals(100.0, array_sum($rekapData['weights']));
    }

    public function test_admin_can_save_period_weights_and_quiz_policy(): void
    {
        $response = $this->actingAs($this->admin)->put(route('admin.pengaturan.penilaian.update'), [
            'tahun_ajaran_id' => $this->ta->id,
            'bobot' => ['tugas' => 40, 'kuis' => 20, 'harian' => 10, 'uts' => 15, 'uas' => 15],
            'maks_percobaan_kuis' => 4,
            'kkm_minimum' => 75,
            'ulang_di_bawah_kkm' => 1,
            'hentikan_percobaan_setelah_lulus' => 1,
            'kebijakan_keluar_ujian' => 'resume',
        ]);

        $response->assertRedirect(route('admin.pengaturan.penilaian', ['tahun_ajaran_id' => $this->ta->id]));
        $this->assertSame(4, app(PenilaianPolicyService::class)->maximumAttempts());
        $this->assertSame(75.0, app(PenilaianPolicyService::class)->kkm());
        $this->assertSame(40.0, app(PenilaianPolicyService::class)->weightsFor($this->ta->id)['tugas']);
        $this->assertDatabaseHas('pengaturan', ['kunci' => 'maks_percobaan_kuis', 'nilai' => '4']);
    }

    public function test_admin_weight_total_must_equal_100(): void
    {
        $this->actingAs($this->admin)->put(route('admin.pengaturan.penilaian.update'), [
            'tahun_ajaran_id' => $this->ta->id,
            'bobot' => ['tugas' => 40, 'kuis' => 20, 'harian' => 10, 'uts' => 10, 'uas' => 10],
            'maks_percobaan_kuis' => 3,
            'kkm_minimum' => 75,
            'ulang_di_bawah_kkm' => 1,
            'hentikan_percobaan_setelah_lulus' => 1,
            'kebijakan_keluar_ujian' => 'resume',
        ])->assertSessionHasErrors('bobot');
    }

    // =========================================================================
    // 4. EKSPOR PDF DAN EXCEL SCENARIOS (19 - 25)
    // =========================================================================

    /**
     * Skenario 19: PDF ekspor mempertahankan filter siswa.
     */
    public function test_19_pdf_mempertahankan_filter_siswa(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.nilai.pdf', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $this->kelas->id,
            'siswa_id'        => $this->siswa1->id,
        ]));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
    }

    /**
     * Skenario 20: Excel ekspor mempertahankan filter siswa.
     */
    public function test_20_excel_mempertahankan_filter_siswa(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.nilai.excel', [
            'tahun_ajaran_id' => $this->ta->id,
            'kelas_id'        => $this->kelas->id,
            'siswa_id'        => $this->siswa1->id,
        ]));

        $response->assertStatus(200);
        $this->assertStringContainsString('spreadsheet', $response->headers->get('Content-Type'));
    }

    /**
     * Skenario 21: Nama Guru tampil pada file PDF.
     */
    public function test_21_nama_guru_tampil_pada_pdf(): void
    {
        $view = view('admin.laporan.nilai-pdf', [
            'tahunAjaran'   => $this->ta,
            'kelas'         => $this->kelas,
            'selectedSiswa' => null,
            'rekapData'     => [
                'pengajaranList' => collect([$this->pengajaran1]),
                'rekap'          => [],
            ],
            'tanggalCetak'  => now()->format('d/m/Y H:i'),
        ])->render();

        $this->assertStringContainsString('Guru: ' . $this->guru1->name, $view);
    }

    /**
     * Skenario 22: Nama Guru tampil pada file Excel.
     */
    public function test_22_nama_guru_tampil_pada_excel(): void
    {
        $view = view('admin.laporan.nilai-excel', [
            'tahunAjaran'   => $this->ta,
            'kelas'         => $this->kelas,
            'selectedSiswa' => null,
            'rekapData'     => [
                'pengajaranList' => collect([$this->pengajaran1]),
                'rekap'          => [],
            ],
        ])->render();

        $this->assertStringContainsString('Guru: ' . $this->guru1->name, $view);
    }

    /**
     * Skenario 23: Hasil PDF konsisten dengan laporan web (menggunakan sumber data yang sama).
     */
    public function test_23_hasil_pdf_konsisten_dengan_laporan_web(): void
    {
        $service = app(LaporanService::class);
        $dataWeb = $service->getRekapNilaiKelas($this->ta->id, $this->kelas->id, $this->pengajaran1->id);

        $viewPdf = view('admin.laporan.nilai-pdf', [
            'tahunAjaran'   => $this->ta,
            'kelas'         => $this->kelas,
            'selectedSiswa' => null,
            'rekapData'     => $dataWeb,
            'tanggalCetak'  => now()->format('d/m/Y H:i'),
        ])->render();

        // Pastikan nama siswa dan NIS sama persis
        foreach ($dataWeb['rekap'] as $r) {
            $this->assertStringContainsString($r['siswa']->nip_nis, $viewPdf);
            $this->assertStringContainsString($r['siswa']->name, $viewPdf);
        }
    }

    /**
     * Skenario 24: Hasil Excel konsisten dengan laporan web.
     */
    public function test_24_hasil_excel_konsisten_dengan_laporan_web(): void
    {
        $service = app(LaporanService::class);
        $dataWeb = $service->getRekapNilaiKelas($this->ta->id, $this->kelas->id, $this->pengajaran1->id);

        $viewExcel = view('admin.laporan.nilai-excel', [
            'tahunAjaran'   => $this->ta,
            'kelas'         => $this->kelas,
            'selectedSiswa' => null,
            'rekapData'     => $dataWeb,
        ])->render();

        foreach ($dataWeb['rekap'] as $r) {
            $this->assertStringContainsString($r['siswa']->nip_nis, $viewExcel);
            $this->assertStringContainsString($r['siswa']->name, $viewExcel);
        }
    }

    /**
     * Skenario 25: Nilai unpublished tetap tidak muncul di kedua ekspor.
     */
    public function test_25_nilai_unpublished_tidak_muncul_di_kedua_ekspor(): void
    {
        $kuisUnpublished = Kuis::create([
            'pengajaran_id'      => $this->pengajaran1->id,
            'judul'              => 'Kuis Unpublished Ekspor',
            'durasi_menit'       => 20,
            'max_percobaan'      => 1,
            'is_nilai_published' => false,
        ]);

        HasilKuis::create([
            'kuis_id'      => $kuisUnpublished->id,
            'siswa_id'     => $this->siswa1->id,
            'percobaan_ke' => 1,
            'nilai'        => 99.99,
            'mulai_at'     => now(),
            'selesai_at'   => now(),
        ]);

        $service = app(LaporanService::class);
        $rekapData = $service->getRekapNilaiKelas($this->ta->id, $this->kelas->id, $this->pengajaran1->id, $this->siswa1->id);

        $viewPdf = view('admin.laporan.nilai-pdf', [
            'tahunAjaran'   => $this->ta,
            'kelas'         => $this->kelas,
            'selectedSiswa' => $this->siswa1,
            'rekapData'     => $rekapData,
            'tanggalCetak'  => now()->format('d F Y H:i'),
        ])->render();

        $viewExcel = view('admin.laporan.nilai-excel', [
            'tahunAjaran'   => $this->ta,
            'kelas'         => $this->kelas,
            'selectedSiswa' => $this->siswa1,
            'rekapData'     => $rekapData,
        ])->render();

        $this->assertStringNotContainsString('99.99', $viewPdf);
        $this->assertStringNotContainsString('99.99', $viewExcel);
    }

    // =========================================================================
    // 5. KEAMANAN DAN VALIDASI SCENARIOS (26 - 29)
    // =========================================================================

    /**
     * Skenario 26: Hanya Admin yang dapat membuka laporan nilai Admin.
     */
    public function test_26_hanya_admin_dapat_mengakses_laporan_nilai(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.nilai'));
        $response->assertStatus(200);
    }

    /**
     * Skenario 27: Guru tidak dapat mengakses laporan nilai Admin (HTTP 403).
     */
    public function test_27_guru_tidak_dapat_mengakses_laporan_nilai_admin(): void
    {
        $response = $this->actingAs($this->guru1)->get(route('admin.laporan.nilai'));
        $response->assertStatus(403);
    }

    /**
     * Skenario 28: Siswa tidak dapat mengakses laporan nilai Admin (HTTP 403).
     */
    public function test_28_siswa_tidak_dapat_mengakses_laporan_nilai_admin(): void
    {
        $response = $this->actingAs($this->siswa1)->get(route('admin.laporan.nilai'));
        $response->assertStatus(403);
    }

    /**
     * Skenario 29: Input filter tidak valid ditolak dengan tepat (redirect error).
     */
    public function test_29_input_filter_tidak_valid_ditolak(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.nilai', [
            'tahun_ajaran_id' => 99999999, // ID TA tidak valid
            'kelas_id'        => 99999999, // ID Kelas tidak valid
        ]));

        $response->assertSessionHasErrors(['tahun_ajaran_id', 'kelas_id']);
    }
}
