# LAPORAN AUDIT STEP 3 — SISTEM ABSENSI SISWA
## E-Learning MTs M. Hasyim Asy'ari (MH YASIN)

**Tanggal Pemeriksaan:** 10 November 2026  
**Status Audit:** Selesai (Read-Only Audit)  
**Lingkup Kerja:** Audit menyeluruh arsitektur, database, controller, model, request, service, views, dan test suite terkait fitur Absensi Siswa.  
**Basis Git:** Branch `main`, commit terakhir `c65d6b2` (*feat: complete security fixes and schedule management*).  
**Lingkungan Database:** `elearning` (Database Utama - Bersih & Steril), `elearning_test` (Database Testing - 88 Test Berhasil).

---

## 1. RINGKASAN KONDISI FITUR ABSENSI SAAT INI

Fitur Absensi Siswa pada aplikasi E-Learning MH YASIN telah memiliki fondasi dasar yang terbagi ke dalam tiga peran utama:
1. **Administrator:** Memegang kendali penuh atas pembuatan jadwal pertemuan (`jadwal_pertemuan`), baik secara manual maupun otomatis via pola jadwal mingguan (`pola_jadwal`), serta dapat memantau dan mengekspor rekap absensi ke format PDF dan Excel.
2. **Guru:** Memiliki hak akses untuk mengisi dan memperbarui data absensi siswa (`absensi`) pada pertemuan yang terdaftar atas pengajaran yang diampunya, selama sesi absensi masih terbuka.
3. **Siswa:** Memiliki akses baca (read-only) untuk memantau ringkasan kehadiran pribadi (jumlah Hadir, Izin, Sakit, Alpa, dan persentase kehadiran) serta tabel riwayat absensi dari mata pelajaran yang diikutinya.

### Status Pengujian Saat Ini
Seluruh suite pengujian fitur (`php artisan test --testsuite=Feature`) saat ini mencatat **88 passed** (354 assertions). Fitur-fitur hasil perbaikan Tahap 1 (Multi-Attempt Kuis, Isolasi DB Pengujian, IDOR Tugas) dan Tahap 2 (Jadwal Pelajaran & Mengajar) berada dalam kondisi aman dan stabil.

### Ringkasan Temuan Kritis
Meskipun alur umum telah berjalan, audit mendalam menemukan celah keamanan dan inkonsistensi data yang signifikan:
- **Celah IDOR / Injeksi Siswa:** Guru dapat memanipulasi payload HTTP untuk menyisipkan data absensi siswa dari kelas atau rombel lain ke dalam pertemuan yang diampunya karena tidak ada validasi keanggotaan kelas pada `Guru\AbsensiController::simpan()`.
- **Kebocoran Statistik Antar-Tahun Ajaran:** Halaman siswa menghitung statistik kehadiran dari seluruh data historis (tanpa filter `tahun_ajaran_id`).
- **Logika Penguncian Waktu Absensi Kaku dan Cacat:** Fungsi `isAbsensiTerbuka()` mengunci absensi tepat pada menit `jam_selesai`. Guru yang terlambat mengisi beberapa menit setelah kelas bubar akan terkunci total. Sebaliknya, pertemuan yang dijadwalkan bulan depan dapat diabsen hari ini sebelum kelas dimulai.
- **Bahaya Penghapusan Beruntun (*Cascade Delete*) Tanpa Peringatan:** Admin yang menghapus record `jadwal_pertemuan` akan secara permanen melenyapkan seluruh record absensi satu kelas secara diam-diam.
- **Masalah Performa Rekap Laporan ($N+1$ Query):** `LaporanService::getRekapAbsensi()` menjalankan 4 query terpisah untuk setiap siswa, menimbulkan ratusan hingga ribuan query saat memproses satu jenjang kelas.

---

## 2. ARSITEKTUR DAN ALUR KERJA ABSENSI

### 2.1 Alur Kerja Utama (*Workflow Diagram*)

```mermaid
flowchart TD
    subgraph AdminRole [Peran Administrator]
        A1[Kelola Tahun Ajaran & Rombel Kelas] --> A2[Atur Penugasan Pengajaran Guru]
        A2 --> A3[Buat Pertemuan Manual / Generate via Pola Jadwal]
        A3 --> A4[Pantau Laporan Rekap & Ekspor PDF / Excel]
    end

    subgraph GuruRole [Peran Guru]
        G1[Masuk ke Menu Absensi Siswa] --> G2[Pilih Pertemuan Berdasarkan Kelas & Mapel]
        G2 --> G3{Pertemuan Milik Sendiri?}
        G3 -- Tidak --> G4[Tolak 403 Forbidden]
        G3 -- Ya --> G5{Status Waktu Absensi}
        G5 -- Terkunci --> G6[Mode Read-Only / Lihat Rekap]
        G5 -- Terbuka --> G7[Isi / Edit Hadir, Izin, Sakit, Alpa + Catatan]
        G7 --> G8[Middleware CheckAbsensiLock]
        G8 --> G9[Simpan ke Tabel absensi via DB Transaction]
    end

    subgraph SiswaRole [Peran Siswa]
        S1[Masuk ke Menu Riwayat Absensi] --> S2[Sistem Membaca Tahun Ajaran Aktif]
        S2 --> S3[Tampilkan Ringkasan Hadir, Izin, Sakit, Alpa & %]
        S3 --> S4[Tampilkan Tabel Riwayat Presensi Kronologis]
    end

    A3 -. Menghasilkan .-> G2
    G9 -. Menjadi data .-> S3
    G9 -. Menjadi data .-> A4
```

### 2.2 Batasan Hak Akses (*Access Control Matrix*)

| Aksi / Fungsionalitas | Administrator | Guru Pengampu | Guru Lain | Siswa |
| :--- | :---: | :---: | :---: | :---: |
| Buat Jadwal Pertemuan Manual | **Boleh** | Ditolak (403) | Ditolak (403) | Ditolak (403) |
| Buat & Generate Pola Jadwal | **Boleh** | Ditolak (403) | Ditolak (403) | Ditolak (403) |
| Ubah / Hapus Jadwal Pertemuan | **Boleh** | Ditolak (403) | Ditolak (403) | Ditolak (403) |
| Buka Form Absensi Pertemuan | Ditolak (Khusus Guru) | **Boleh** | Ditolak (403) | Ditolak (403) |
| Simpan / Edit Status Absensi | Ditolak (Khusus Guru) | **Boleh** (Jika Terbuka) | Ditolak (403) | Ditolak (403) |
| Buka Form Saat Terkunci | Ditolak | Read-Only | Ditolak (403) | Ditolak (403) |
| Lihat Riwayat Absensi Siswa | Via Laporan | Via Pertemuan | Ditolak | **Boleh** (Milik Sendiri) |
| Ekspor PDF / Excel Laporan | **Boleh** | Ditolak | Ditolak | Ditolak |

---

## 3. STRUKTUR DATABASE DAN RELASI

### 3.1 Skema Tabel `jadwal_pertemuan`
Migration: `database/migrations/2024_01_01_000007_create_jadwal_pertemuan_table.php`

```sql
CREATE TABLE `jadwal_pertemuan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pengajaran_id` bigint unsigned NOT NULL,
  `pertemuan_ke` int unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `topik` varchar(200) DEFAULT NULL,
  `is_generated` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `jadwal_pertemuan_pengajaran_id_foreign` (`pengajaran_id`),
  CONSTRAINT `jadwal_pertemuan_pengajaran_id_foreign` FOREIGN KEY (`pengajaran_id`) REFERENCES `pengajaran` (`id`) ON DELETE CASCADE
);
```

**Analisis Struktur:**
1. Foreign key ke `pengajaran` berstatus `ON DELETE CASCADE`.
2. **Ketiadaan Unique Constraint:** Tidak ada constraint unik pada pasangan `('pengajaran_id', 'pertemuan_ke')`. Ini membuka kemungkinan terciptanya nomor pertemuan ganda (misal terdapat dua buah "Pertemuan ke-1" untuk mata pelajaran dan kelas yang sama).

---

### 3.2 Skema Tabel `absensi`
Migration: `database/migrations/2024_01_01_000008_create_absensi_table.php`

```sql
CREATE TABLE `absensi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `jadwal_pertemuan_id` bigint unsigned NOT NULL,
  `siswa_id` bigint unsigned NOT NULL,
  `status` enum('hadir','izin','sakit','alpa') NOT NULL DEFAULT 'alpa',
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `absensi_unique` (`jadwal_pertemuan_id`,`siswa_id`),
  KEY `absensi_siswa_id_foreign` (`siswa_id`),
  CONSTRAINT `absensi_jadwal_pertemuan_id_foreign` FOREIGN KEY (`jadwal_pertemuan_id`) REFERENCES `jadwal_pertemuan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `absensi_siswa_id_foreign` FOREIGN KEY (`siswa_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
);
```

**Analisis Struktur:**
1. `UNIQUE KEY absensi_unique (jadwal_pertemuan_id, siswa_id)`: Sangat baik, mencegah duplikasi absensi seorang siswa pada satu pertemuan yang sama.
2. Kolom status menggunakan ENUM (`hadir`, `izin`, `sakit`, `alpa`) dengan default `alpa`.
3. Kolom `keterangan` bertipe text (nullable) dapat memuat alasan izin/sakit atau catatan guru.
4. **Bahaya `ON DELETE CASCADE` pada `jadwal_pertemuan_id`:** Jika record pertemuan dihapus oleh admin, riwayat presensi siswa pada pertemuan tersebut langsung terhapus permanen dari basis data tanpa peringatan.
5. **Dukungan Rekapitulasi Bulanan & Semester:**
   - Tabel `absensi` tidak memiliki kolom tanggal atau tahun ajaran tersendiri.
   - Rekap bulanan bergantung pada relasi ke `jadwal_pertemuan.tanggal`.
   - Rekap semester bergantung pada relasi `jadwal_pertemuan.pengajaran.tahun_ajaran_id`.
   - Hal ini memenuhi kaidah normalisasi 3NF, tetapi membutuhkan optimasi query agregat (join/group by) agar efisien saat data membesar.

---

### 3.3 Pemetaan Relasi Antar Model

```mermaid
erDiagram
    TAHUN_AJARAN ||--o{ PENGAJARAN : "memiliki"
    TAHUN_AJARAN ||--o{ KELAS : "memiliki"
    KELAS ||--o{ SISWA_KELAS : "ditempatkan"
    USERS ||--o{ SISWA_KELAS : "sebagai siswa"
    USERS ||--o{ PENGAJARAN : "sebagai guru"
    KELAS ||--o{ PENGAJARAN : "diajar pada"
    PENGAJARAN ||--o{ JADWAL_PERTEMUAN : "memiliki sesi"
    PENGAJARAN ||--o{ POLA_JADWAL : "memiliki jadwal rutin"
    JADWAL_PERTEMUAN ||--o{ ABSENSI : "mencatat presensi"
    USERS ||--o{ ABSENSI : "presensi milik siswa"
```

---

## 4. DAFTAR FILE TERKAIT FITUR ABSENSI

Berikut inventaris lengkap file yang menyusun sistem absensi siswa:

### 4.1 Migration
- `database/migrations/2024_01_01_000007_create_jadwal_pertemuan_table.php`: Skema tabel jadwal pertemuan.
- `database/migrations/2024_01_01_000008_create_absensi_table.php`: Skema tabel absensi siswa.

### 4.2 Model
- `app/Models/Absensi.php`: Model absensi, konstanta `STATUS_*`, method `statusOptions()`, relasi `jadwalPertemuan()`, `siswa()`.
- `app/Models/JadwalPertemuan.php`: Model jadwal pertemuan, casts tanggal, helper `isAbsensiTerbuka()`, accessor `status`, relasi `pengajaran()`, `absensi()`.
- `app/Models/Pengajaran.php`: Model penugasan guru-mapel-kelas, relasi `jadwalPertemuan()`, `polaJadwal()`.
- `app/Models/User.php`: Model pengguna dengan scope `guru()`, `siswa()`, dan relasi penempatan `siswaKelas()`. *(Catatan: belum ada relasi `absensi()` langsung di User)*.
- `app/Models/Kelas.php`: Model rombel kelas, relasi `siswaKelas()`, `siswa()`, `pengajaran()`.
- `app/Models/SiswaKelas.php`: Pivot penempatan siswa pada rombel kelas per tahun ajaran.
- `app/Models/TahunAjaran.php`: Model periode kalender akademik.

### 4.3 Controller & Form Request
- `app/Http/Controllers/Admin/JadwalPertemuanController.php`: CRUD pertemuan dan pengelolaan pola jadwal otomatis.
- `app/Http/Controllers/Admin/LaporanController.php`: Menampilkan dan mengekspor rekapitulasi presensi.
- `app/Http/Controllers/Guru/AbsensiController.php`: Menampilkan daftar pertemuan guru (`index`), form pengisian absensi (`isi`), dan eksekusi penyimpanan (`simpan`).
- `app/Http/Controllers/Siswa/AbsensiController.php`: Menampilkan statistik dan riwayat absensi siswa.
- `app/Http/Requests/Admin/JadwalPertemuanRequest.php`: Validasi form pembuatan/pembaruan pertemuan admin.
- `app/Http/Requests/Admin/PolaJadwalRequest.php`: Validasi form pola jadwal mingguan.

### 4.4 Middleware
- `app/Http/Middleware/CheckAbsensiLock.php`: Memvalidasi apakah pertemuan masih berstatus terbuka sebelum mengizinkan penyimpanan absensi.

### 4.5 Service & Export
- `app/Services/LaporanService.php`: Logika agregasi rekapitulasi kehadiran siswa (`getRekapAbsensi()`).
- `app/Services/JadwalService.php`: Logika pembuatan massal pertemuan dari pola jadwal (`generateFromPola()`).
- `app/Exports/AbsensiExport.php`: Pengolah ekspor format Excel (Laravel-Excel).

### 4.6 Views (Blade)
- `resources/views/guru/absensi/index.blade.php`: Halaman daftar jadwal pertemuan yang harus diabsen guru.
- `resources/views/guru/absensi/isi.blade.php`: Form presensi per siswa (radio button Hadir, Izin, Sakit, Alpa + catatan + tombol Tandai Semua Hadir).
- `resources/views/siswa/absensi/index.blade.php`: Dasbor riwayat kehadiran siswa dengan kartu statistik dan tabel log presensi.
- `resources/views/admin/jadwal-pertemuan/index.blade.php`: Tabel manajemen jadwal pertemuan oleh Administrator.
- `resources/views/admin/laporan/absensi.blade.php`: Halaman filter dan preview rekap presensi.
- `resources/views/admin/laporan/absensi-pdf.blade.php`: Templating cetak rekap PDF (DomPDF).
- `resources/views/admin/laporan/absensi-excel.blade.php`: Templating ekspor sheet Excel.
- `resources/views/components/badge-status-absensi.blade.php`: Komponen UI badge status kehadiran.

### 4.7 Rute (`routes/web.php`)
- `admin/jadwal` (Resource Admin)
- `admin/jadwal/pola/*` (Pola Jadwal Admin)
- `admin/laporan/absensi*` (Laporan & Ekspor Admin)
- `guru/absensi` (`index`)
- `guru/absensi/{jadwal}` (`isi`)
- `guru/absensi/{jadwal}` (`simpan` diproteksi `absensi.lock`)
- `siswa/absensi` (`index`)

### 4.8 Pengujian Fitur
- `tests/Feature/JadwalAbsensiTest.php`: 9 test skenario absensi dan jadwal pertemuan.
- `tests/Feature/JadwalPelajaranTest.php`: 10 test skenario jadwal dan otorisasi absensi.

---

## 5. FITUR YANG SUDAH TERSEDIA

1. **Pembuatan Jadwal Sesi Pertemuan oleh Admin:**
   - Admin dapat membuat sesi pertemuan tunggal secara manual dengan mengisi nomor pertemuan, tanggal, jam mulai, jam selesai, dan topik.
   - Admin dapat membuat pola jadwal mingguan dan men-generate otomatis jadwal pertemuan sepanjang rentang tanggal tertentu.
2. **Penyaringan Pertemuan Berdasarkan Guru:**
   - Halaman Guru (`guru/absensi`) secara otomatis hanya memuat sesi pertemuan dari kelas dan mata pelajaran yang ditugaskan kepada guru yang sedang login.
3. **Pemberian Hak Akses Terisolasi:**
   - Guru tidak dapat membuka atau mengedit form absensi pertemuan milik guru lain (menghasilkan status HTTP 403).
   - Siswa dilarang keras mengakses endpoint pengisian maupun penyimpanan absensi (menghasilkan status HTTP 403).
4. **Fitur Pengisian Massal Cepat (*Tandai Semua Hadir*):**
   - Halaman pengisian guru dilengkapi skrip JavaScript `btnSetAllHadir` untuk mencentang seluruh siswa menjadi "Hadir" dengan satu kali klik.
5. **Pencegahan Data Duplikat Tingkat Basis Data:**
   - Diterapkannya unique index pada `(jadwal_pertemuan_id, siswa_id)` menjamin tidak akan ada data ganda untuk siswa yang sama pada pertemuan yang sama.
6. **Mekanisme Penguncian Jadwal Lampau (*Lock Mechanism*):**
   - Middleware `CheckAbsensiLock` mencegah pengiriman form absensi untuk pertemuan yang waktunya telah kedaluwarsa.
   - Halaman `isi.blade.php` otomatis beralih menjadi mode read-only (input di-disable) saat terkunci.
7. **Pusat Laporan & Ekspor:**
   - Administrator dapat menyaring rekap kehadiran berdasarkan tahun ajaran, kelas, mata pelajaran, dan rentang tanggal, lalu mengunduhnya dalam bentuk PDF resmi maupun lembar kerja Excel.

---

## 6. TEMUAN BUG DAN CELAH KEAMANAN

Setiap temuan di bawah ini telah diverifikasi langsung pada kode sumber dengan melampirkan lokasi baris dan potongan kode aktual.

---

### [TEMUAN 1 - CRITICAL] Celah IDOR: Tidak Ada Validasi Kepemilikan Siswa pada Rombel Kelas Saat Simpan Absensi

- **Lokasi File:** [AbsensiController.php](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Guru/AbsensiController.php#L105-L126)
- **Method:** `App\Http\Controllers\Guru\AbsensiController::simpan()`
- **Bukti Kode:**
  ```php
  // Lines 105-111
  $request->validate([
      'absensi'               => ['required', 'array'],
      'absensi.*.status'      => ['required', 'in:hadir,izin,sakit,alpa'],
      'absensi.*.keterangan'  => ['nullable', 'string', 'max:255'],
  ], [
      'absensi.required'      => 'Data absensi siswa tidak boleh kosong.',
  ]);

  // Lines 113-126
  DB::transaction(function () use ($request, $jadwal) {
      foreach ($request->input('absensi') as $siswaId => $data) {
          Absensi::updateOrCreate(
              [
                  'jadwal_pertemuan_id' => $jadwal->id,
                  'siswa_id'            => $siswaId,
              ],
              [
                  'status'     => $data['status'],
                  'keterangan' => $data['keterangan'] ?? null,
              ]
          );
      }
  });
  ```
- **Analisis Dampak:**
  Variabel `$siswaId` diambil langsung dari key array input pengguna (`$request->input('absensi')`). Sistem **sama sekali tidak memeriksa** apakah `$siswaId` tersebut adalah siswa yang sah terdaftar pada rombel kelas (`$jadwal->pengajaran->kelas_id`) pada tahun ajaran terkait!
  Seorang pengguna dengan role Guru dapat mengirim payload HTTP POST yang telah dimodifikasi (misal: `absensi[9999][status]=hadir`) untuk menyisipkan absensi siswa dari kelas lain, siswa yang telah nonaktif, bahkan ID milik user dengan role Admin atau Guru.

---

### [TEMUAN 2 - HIGH] Kebocoran Statistik Kehadiran Siswa Antar-Tahun Ajaran

- **Lokasi File:** [AbsensiController.php](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/AbsensiController.php#L42-L50)
- **Method:** `App\Http\Controllers\Siswa\AbsensiController::index()`
- **Bukti Kode:**
  ```php
  // Lines 42-49
  // Statistik Kehadiran
  $hadir = Absensi::where('siswa_id', $siswa->id)->where('status', 'hadir')->count();
  $izin  = Absensi::where('siswa_id', $siswa->id)->where('status', 'izin')->count();
  $sakit = Absensi::where('siswa_id', $siswa->id)->where('status', 'sakit')->count();
  $alpa  = Absensi::where('siswa_id', $siswa->id)->where('status', 'alpa')->count();
  $total = $hadir + $izin + $sakit + $alpa;
  $persenKehadiran = $total > 0 ? round(($hadir / $total) * 100, 1) : 0;
  ```
- **Analisis Dampak:**
  Penghitungan statistik kehadiran siswa (`$hadir`, `$izin`, `$sakit`, `$alpa`) dieksekusi secara global pada tabel `absensi` tanpa filter tahun ajaran aktif sama sekali!
  Jika seorang siswa di tahun ajaran lalu (misal kelas VII) memiliki 4 alpa dan 2 sakit, data tersebut akan tetap terbawa dan merusak persentase kehadiran siswa saat ia naik ke kelas VIII di tahun ajaran baru. Padahal, teks pada halaman view dengan jelas menyatakan: *"Rekap catatan presensi Anda pada seluruh mata pelajaran semester aktif."*

---

### [TEMUAN 3 - HIGH] Logika Waktu `isAbsensiTerbuka()` Terlalu Kaku dan Mengandung Cacat Bisnis

- **Lokasi File:** [JadwalPertemuan.php](file:///r:/laragon/www/E-Learning/app/Models/JadwalPertemuan.php#L32-L37)
- **Method:** `App\Models\JadwalPertemuan::isAbsensiTerbuka()`
- **Bukti Kode:**
  ```php
  // Lines 32-37
  public function isAbsensiTerbuka(): bool
  {
      $sekarang = now();
      $selesai  = Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . $this->jam_selesai);
      return $sekarang->lessThanOrEqualTo($selesai);
  }
  ```
- **Analisis Dampak:**
  1. **Terkunci Terlalu Cepat:** Jika jam pelajaran dijadwalkan pukul 07:30 - 09:00, tepat pada pukul 09:01 sistem sudah menyatakan sesi terkunci. Di dunia nyata, guru sering kali mengajar hingga bel berbunyi dan baru sempat memasukkan absensi ke sistem pada waktu istirahat, siang hari, atau sore hari pada hari yang sama. Kebijakan kaku ini menyebabkan guru kehilangan akses untuk menginput absensi.
  2. **Dapat Diabsen Jauh Sebelum Hari H:** Kondisi `$sekarang->lessThanOrEqualTo($selesai)` bernilai `true` untuk semua tanggal di masa depan. Artinya, pertemuan yang dijadwalkan 2 minggu ke depan sudah berstatus "Terbuka" dan dapat diisi oleh guru hari ini. Seharusnya absensi baru boleh diisi pada hari pertemuan tersebut berlangsung (`$sekarang->isSameDay($this->tanggal)` atau rentang toleransi hari yang wajar).

---

### [TEMUAN 4 - HIGH] Penghapusan Beruntun (*Cascade Delete*) Pertemuan Memusnahkan Data Absensi Tanpa Peringatan

- **Lokasi File:** [JadwalPertemuanController.php](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Admin/JadwalPertemuanController.php#L104-L113) & [2024_01_01_000008_create_absensi_table.php](file:///r:/laragon/www/E-Learning/database/migrations/2024_01_01_000008_create_absensi_table.php#L13)
- **Method:** `App\Http\Controllers\Admin\JadwalPertemuanController::destroy()`
- **Bukti Kode:**
  ```php
  // Controller: Lines 104-108
  public function destroy(JadwalPertemuan $jadwal): RedirectResponse
  {
      $pengajaran = $jadwal->pengajaran;
      $jadwal->delete(); // Langsung delete tanpa cek apakah absensi sudah terisi!
  ```
  ```php
  // Migration absensi: Line 13
  $table->foreignId('jadwal_pertemuan_id')->constrained('jadwal_pertemuan')->cascadeOnDelete();
  ```
- **Analisis Dampak:**
  Jika Admin secara tidak sengaja mengklik tombol hapus pada suatu jadwal pertemuan yang sudah pernah diabsen oleh guru, MySQL secara otomatis menghapus seluruh record absensi siswa yang terkait via `cascadeOnDelete`. Sistem tidak memberikan validasi pencegahan seperti: *"Jadwal ini telah memiliki data absensi siswa dan tidak dapat dihapus."*

---

### [TEMUAN 5 - HIGH] Kebocoran Data Ketika Tidak Ada Tahun Ajaran Aktif pada Controller Guru dan Siswa

- **Lokasi File:** [AbsensiController.php](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Guru/AbsensiController.php#L29-L45) & [AbsensiController.php (Siswa)](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/AbsensiController.php#L32-L40)
- **Bukti Kode:**
  ```php
  // Guru/AbsensiController.php lines 30-33
  $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran'])
      ->where('guru_id', $guru->id)
      ->when($tahunAjaranAktif, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
      ->get();
  ```
  ```php
  // Siswa/AbsensiController.php lines 32-38
  $absensiList = Absensi::with(['jadwalPertemuan.pengajaran.mataPelajaran', 'jadwalPertemuan.pengajaran.guru'])
      ->where('siswa_id', $siswa->id)
      ->whereHas('jadwalPertemuan.pengajaran', function ($q) use ($tahunAjaranAktif) {
          if ($tahunAjaranAktif) {
              $q->where('tahun_ajaran_id', $tahunAjaranAktif->id);
          }
      })
  ```
- **Analisis Dampak:**
  Serupa dengan temuan yang kita benahi pada Jadwal Pelajaran di Tahap 2, penggunaan klausul `when($tahunAjaranAktif, ...)` menyebabkan jika tidak ada tahun ajaran yang berstatus aktif di database (`$tahunAjaranAktif == null`), query akan **lolos tanpa filter**, sehingga seluruh pengajaran dan riwayat absensi dari tahun-tahun ajaran masa lampau akan bocor dan ditampilkan di layar!

---

### [TEMUAN 6 - MEDIUM] Nomor Pertemuan Ganda (*Duplicate `pertemuan_ke`*)

- **Lokasi File:** [JadwalPertemuanRequest.php](file:///r:/laragon/www/E-Learning/app/Http/Requests/Admin/JadwalPertemuanRequest.php#L16-L24) & [2024_01_01_000007_create_jadwal_pertemuan_table.php](file:///r:/laragon/www/E-Learning/database/migrations/2024_01_01_000007_create_jadwal_pertemuan_table.php#L13-L20)
- **Bukti Kode:**
  ```php
  public function rules(): array
  {
      return [
          'pengajaran_id' => ['required', 'exists:pengajaran,id'],
          'pertemuan_ke'  => ['required', 'integer', 'min:1'],
          'tanggal'       => ['required', 'date'],
          'jam_mulai'     => ['required', 'date_format:H:i'],
          'jam_selesai'   => ['required', 'date_format:H:i', 'after:jam_mulai'],
          'topik'         => ['nullable', 'string', 'max:200'],
      ];
  }
  ```
- **Analisis Dampak:**
  Tidak terdapat validasi `Rule::unique('jadwal_pertemuan')->where('pengajaran_id', ...)` maupun unique index pada database. Admin dapat secara tidak sengaja membuat dua atau lebih pertemuan dengan nomor yang sama (misal "Pertemuan ke-1" diinput dua kali untuk kelas yang sama), membingungkan guru dan merusak urutan kurikulum.

---

### [TEMUAN 7 - MEDIUM] Permasalahan Kinerja $N+1$ Query pada Laporan Rekapitulasi Presensi

- **Lokasi File:** [LaporanService.php](file:///r:/laragon/www/E-Learning/app/Services/LaporanService.php#L65-L85)
- **Method:** `App\Services\LaporanService::getRekapAbsensi()`
- **Bukti Kode:**
  ```php
  // Lines 65-85
  foreach ($siswaList as $siswa) {
      $hadir = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
          ->where('siswa_id', $siswa->id)
          ->where('status', 'hadir')
          ->count();

      $izin = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
          ->where('siswa_id', $siswa->id)
          ->where('status', 'izin')
          ->count();

      $sakit = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
          ->where('siswa_id', $siswa->id)
          ->where('status', 'sakit')
          ->count();

      $alpa = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
          ->where('siswa_id', $siswa->id)
          ->where('status', 'alpa')
          ->count();
  ```
- **Analisis Dampak:**
  Di dalam loop daftar siswa, dieksekusi 4 query `COUNT(*)` terpisah per siswa.
  Jika suatu angkatan memiliki 200 siswa, method ini mengeksekusi **800 query ke basis data** hanya untuk merender tabel laporan! Hal ini dapat menyebabkan lonjakan waktu respon (*time-out*) atau kehabisan memori server saat mencetak PDF / Excel.
  Metode ini dapat digantikan dengan 1 kali query agregat `groupBy('siswa_id', 'status')`.

---

### [TEMUAN 8 - LOW] Pengurutan Riwayat Absensi Siswa Berdasarkan ID, Bukan Tanggal Kronologis

- **Lokasi File:** [AbsensiController.php (Siswa)](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/AbsensiController.php#L39)
- **Bukti Kode:**
  ```php
  // Line 39
  ->orderByDesc('jadwal_pertemuan_id')
  ```
- **Analisis Dampak:**
  Riwayat absensi diurutkan berdasarkan primary key `jadwal_pertemuan_id` secara descending. Jika Admin membuat jadwal susulan atau menyunting tanggal suatu pertemuan, urutan riwayat yang tampil pada siswa menjadi tidak kronologis secara tanggal/waktu riil. Pengurutan yang benar adalah melalui relasi jadwal: `orderBy('jadwal_pertemuan.tanggal', 'desc')` dan `orderBy('jadwal_pertemuan.jam_mulai', 'desc')`.

---

## 7. KEKURANGAN TAMPILAN DAN PENGALAMAN PENGGUNA (UI/UX)

1. **Halaman Pengisian Absensi Guru (`resources/views/guru/absensi/isi.blade.php`):**
   - **Tombol Radio Terlalu Lebar / Rawan Terpotong di Layar Kecil:** Pilihan status (Hadir, Izin, Sakit, Alpa) disusun dalam satu baris `btn-group` dengan lebar 320px yang menyebabkan tabel melebar horizontal di layar tablet/ponsel pintar.
   - **Tidak Ada Konfirmasi Perubahan yang Belum Disimpan:** Jika seorang guru telah mencentang 30 siswa lalu tidak sengaja menekan tombol back atau tautan lain, seluruh isian hilang tanpa dialog konfirmasi (*unsaved changes warning*).
   - **Ketiadaan Ringkasan Kehadiran Sementara di Halaman Form:** Guru tidak dapat melihat langsung berapa total Hadir, Izin, Sakit, atau Alpa yang sudah mereka centang sebelum menekan tombol simpan.
2. **Halaman Riwayat Absensi Siswa (`resources/views/siswa/absensi/index.blade.php`):**
   - **Tidak Ada Filter Berdasarkan Mata Pelajaran:** Siswa hanya disajikan satu daftar panjang paginasi 15 item. Siswa tidak dapat memfilter hanya ingin melihat rekap presensi mata pelajaran Matematika atau Bahasa Arab saja.
   - **Tidak Ada Penanda Peringatan Batas Kehadiran (*Attendance Threshold Alert*):** Siswa yang persentase kehadirannya berada di bawah batas ketuntasan minimum (misal di bawah 75% atau memiliki Alpa $\ge 3$) tidak diberikan tanda peringatan visual khusus.
3. **Halaman Jadwal Pertemuan Admin (`resources/views/admin/jadwal-pertemuan/index.blade.php`):**
   - **Kolom Aksi Tidak Menampilkan Status Keterisian Absensi:** Admin tidak dapat langsung mengetahui apakah sesi pertemuan tersebut sudah diabsen oleh guru atau belum tanpa melihat detail, dan tombol hapus tetap aktif tanpa peringatan adanya relasi data absensi.

---

## 8. DAFTAR TEST YANG SUDAH TERSEDIA

Berikut pemetaan pengujian fitur yang sudah ada di dalam test suite proyek:

### 8.1 Di dalam `tests/Feature/JadwalAbsensiTest.php`:
1. `test_admin_can_create_manual_jadwal()`: Memverifikasi Admin berhasil membuat sesi pertemuan manual.
2. `test_admin_can_create_pola_and_generate_jadwal_mingguan()`: Memverifikasi pembuatan pola mingguan dan generate otomatis sesi pertemuan.
3. `test_guru_can_view_absensi_index_and_form()`: Memverifikasi guru pengampu dapat melihat form absensi dan guru lain ditolak (403).
4. `test_guru_can_save_absensi_siswa()`: Memverifikasi penyimpanan data absensi ke tabel `absensi`.
5. `test_absensi_lock_prevents_submitting_after_jam_selesai()`: Memverifikasi proteksi middleware `CheckAbsensiLock` menolak submit form pertemuan lampau.
6. `test_siswa_can_view_riwayat_absensi()`: Memverifikasi siswa dapat melihat halaman riwayat presensi.
7. `test_admin_can_view_laporan_absensi()`: Memverifikasi halaman rekap presensi admin dapat diakses.
8. `test_admin_can_export_laporan_absensi_pdf()`: Memverifikasi ekspor PDF rekap presensi menghasilkan respon application/pdf (200).
9. `test_admin_can_export_laporan_absensi_excel()`: Memverifikasi ekspor Excel menghasilkan download respon (200).

### 8.2 Di dalam `tests/Feature/JadwalPelajaranTest.php`:
1. `test_pertemuan_absensi_can_only_be_created_by_admin()`: Memverifikasi Guru dan Siswa dilarang keras membuat pertemuan absensi (403).
2. `test_guru_can_only_fill_absensi_for_own_teaching_and_siswa_forbidden()`: Memverifikasi isolasi form dan simpan absensi hanya untuk guru pengampu yang sah, serta penolakan 403 untuk guru lain dan siswa.

---

## 9. DAFTAR TEST YANG PERLU DITAMBAHKAN

Berdasarkan audit temuan di atas, pengujian berikut wajib ditambahkan pada Step 3:

1. **Test Keamanan IDOR Siswa pada Penyimpanan Absensi:**
   - Memastikan request simpan absensi dengan `siswa_id` yang bukan anggota rombel kelas pertemuan tersebut ditolak (validasi gagal / 422 atau tidak tersimpan ke database).
2. **Test Isolasi Statistik Absensi Siswa Antar-Tahun Ajaran:**
   - Memastikan record absensi siswa dari tahun ajaran lama tidak dihitung ke dalam kartu statistik Hadir/Izin/Sakit/Alpa tahun ajaran aktif.
3. **Test Perilaku Ketika Tidak Ada Tahun Ajaran Aktif:**
   - Memastikan Guru dan Siswa menerima empty state yang bersih tanpa membocorkan absensi/pengajaran lama saat semua tahun ajaran tidak aktif.
4. **Test Pencegahan Penghapusan Pertemuan yang Sudah Memiliki Data Absensi:**
   - Memastikan Admin ditolak atau diperingatkan ketika mencoba menghapus `jadwal_pertemuan` yang `absensi_count > 0`.
5. **Test Pencegahan Nomor Pertemuan Ganda:**
   - Memastikan Admin tidak dapat membuat dua pertemuan dengan nomor `pertemuan_ke` yang sama untuk satu pengajaran yang sama.
6. **Test Validasi Rentang Waktu Pengisian Absensi:**
   - Memastikan pengisian absensi untuk tanggal yang masih di masa depan ditolak / belum terbuka.
   - Memastikan toleransi pengisian pada hari yang sama (misal hingga akhir hari pertemuan) berjalan dengan benar sesuai kebijakan yang disepakati.
7. **Test Filter Tambahan Siswa (Filter Mapel pada Riwayat Absensi):**
   - Memastikan siswa dapat memfilter riwayat kehadiran berdasarkan mata pelajaran tertentu.

---

## 10. REKOMENDASI PERBAIKAN BERDASARKAN PRIORITAS

### Prioritas 1: CRITICAL (Wajib Segera Diperbaiki)
1. **Validasi Rombel Siswa pada `Guru\AbsensiController::simpan()`:**
   - Ambil daftar seluruh ID siswa yang sah terdaftar pada rombel kelas dan tahun ajaran jadwal tersebut via `SiswaKelas`.
   - Lakukan validasi bahwa key dari array `absensi` harus merupakan subset dari daftar ID siswa yang valid. Abaikan atau tolak ID yang tidak cocok.

### Prioritas 2: HIGH (Integritas Data & Logika Bisnis Utama)
2. **Filter Tahun Ajaran pada Statistik Siswa (`Siswa\AbsensiController::index()`):**
   - Batasi query statistik kehadiran (`hadir`, `izin`, `sakit`, `alpa`) dengan klausa `whereHas('jadwalPertemuan.pengajaran', fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))`.
3. **Penyempurnaan Kebijakan Penguncian Absensi:**
   - Perbaiki method `isAbsensiTerbuka()` agar tidak mengizinkan pengisian untuk tanggal di masa depan (`tanggal > today`).
   - Berikan toleransi waktu yang manusiawi untuk pengisian absensi hari ini (misalnya: absensi dibuka mulai jam pelajaran dan tetap dapat diisi hingga pukul 23:59:59 pada hari tanggal pertemuan tersebut, atau toleransi $N$ jam setelah kelas selesai).
4. **Proteksi Integritas Data pada Penghapusan Jadwal Pertemuan Admin:**
   - Pada `Admin\JadwalPertemuanController::destroy()`, tambahkan pengecekan `if ($jadwal->absensi()->exists())` dan kembalikan pesan peringatan bahwa jadwal telah memiliki catatan presensi siswa sehingga tidak boleh dihapus sembarangan.
5. **Penanganan Kasus Tanpa Tahun Ajaran Aktif:**
   - Samakan penanganan dengan Tahap 2: jika `$tahunAjaranAktif` null, tampilkan empty state informatif dan jangan jalankan query data historis tanpa filter.

### Prioritas 3: MEDIUM (Kinerja & Kerapian Basis Data)
6. **Optimasi Query Rekapitulasi Presensi ($N+1$ Query Fix):**
   - Ubah logika `LaporanService::getRekapAbsensi()` agar menggunakan 1 query agregat `DB::raw('count(*)')` dengan `groupBy('siswa_id', 'status')`, lalu petakan hasilnya ke masing-masing siswa dalam memori.
7. **Validasi Unik `pertemuan_ke` per `pengajaran_id`:**
   - Tambahkan aturan validasi unik pada `JadwalPertemuanRequest` dan berikan pesan kesalahan berbahasa Indonesia yang jelas.
8. **Tambahkan Relasi `absensi()` pada Model `User`:**
   - Definisikan `public function absensi() { return $this->hasMany(Absensi::class, 'siswa_id'); }` pada `app/Models/User.php`.

### Prioritas 4: LOW (Penyempurnaan UI/UX & Detail Tampilan)
9. **Koreksi Pengurutan Riwayat Presensi Siswa:**
   - Ubah pengurutan dari `orderByDesc('jadwal_pertemuan_id')` menjadi pengurutan join kronologis berdasarkan tanggal dan waktu mulai pertemuan.
10. **Peningkatan Tampilan Form dan Riwayat:**
    - Tambahkan counter dinamis (Hadir: X, Izin: Y, Sakit: Z, Alpa: W) pada header form guru saat mencentang radio button.
    - Sediakan filter mata pelajaran pada halaman riwayat absensi siswa.

---

## 11. RENCANA IMPLEMENTASI BERTAHAP (STEP 3 IMPLEMENTATION ROADMAP)

Implementasi Step 3 direncanakan berlangsung dalam 4 sub-tahap terukur:

```mermaid
flowchart LR
    Sub1["Tahap 3.1: Keamanan & Integritas Data (IDOR, Filter TA, Proteksi Delete)"] --> Sub2["Tahap 3.2: Logika Penguncian Waktu & Validasi Pertemuan"]
    Sub2 --> Sub3["Tahap 3.3: Optimasi Performa Laporan & Penyempurnaan UI/UX"]
    Sub3 --> Sub4["Tahap 3.4: Pengujian Komprehensif & Verifikasi Bebas Regresi"]
```

### Tahap 3.1: Keamanan & Integritas Data (Core Security & Data Integrity)
- Memperbaiki `Guru\AbsensiController::simpan()` dengan validasi keanggotaan rombel siswa kelas.
- Memperbaiki `Siswa\AbsensiController::index()` agar statistik kehadiran terisolasi pada tahun ajaran aktif.
- Menangani kondisi jika tidak ada tahun ajaran aktif pada controller Guru dan Siswa.
- Menambahkan proteksi pencegahan penghapusan jadwal pertemuan yang sudah terisi data presensi pada `Admin\JadwalPertemuanController::destroy()`.

### Tahap 3.2: Logika Penguncian Waktu & Validasi Pertemuan
- Memperbarui helper `isAbsensiTerbuka()` pada `JadwalPertemuan` dan middleware `CheckAbsensiLock` untuk mencegah pengisian jadwal masa depan serta memberikan toleransi waktu pengisian yang realistis pada hari yang sama.
- Menambahkan validasi unik untuk nomor pertemuan (`pertemuan_ke`) pada `JadwalPertemuanRequest`.
- Menambahkan relasi `absensi()` pada model `User`.

### Tahap 3.3: Optimasi Performa Laporan & Penyempurnaan UI/UX
- Memperbaiki $N+1$ query pada `LaporanService::getRekapAbsensi()` menggunakan query agregat tunggal.
- Memperbaiki pengurutan riwayat absensi siswa secara kronologis (`tanggal desc, jam_mulai desc`).
- Menambahkan filter dropdown mata pelajaran pada halaman riwayat siswa.
- Mempercantik antarmuka form absensi guru (tata letak responsif, counter kehadiran interaktif).

### Tahap 3.4: Pengujian Komprehensif & Verifikasi Bebas Regresi
- Menulis test suite baru pada `tests/Feature/JadwalAbsensiTest.php` untuk menguji IDOR, filter tahun ajaran, batas penguncian, pencegahan duplikasi pertemuan, dan proteksi hapus.
- Menjalankan seluruh test suite (`php artisan test --testsuite=Feature`) untuk menjamin tidak ada regresi pada fitur kuis, tugas, jadwal, dan nilai.

---

## 12. RISIKO PERUBAHAN TERHADAP FITUR LAIN

| Modul Terkait | Potensi Risiko Dampak | Mitigasi yang Ditetapkan |
| :--- | :--- | :--- |
| **Kuis & Multi-Attempt (Tahap 1)** | **NOL (Tidak Ada Risiko).** Fitur kuis tidak berelasi langsung dengan tabel `absensi` atau `jadwal_pertemuan`. | Menjaga agar controller, model, migration, dan service kuis sama sekali tidak disentuh pada Step 3. |
| **Pengumpulan Tugas (Tahap 1)** | **NOL (Tidak Ada Risiko).** Validasi tugas terisolasi pada model `PengumpulanTugas`. | Tidak mengubah kode model tugas atau tabel users. |
| **Jadwal Pelajaran & Mengajar (Tahap 2)** | **RENDAH.** Jadwal pelajaran mingguan membaca tabel `pola_jadwal`, sedangkan absensi menggunakan `jadwal_pertemuan`. | Perubahan hanya dilakukan pada pengelolaan sesi pertemuan (`jadwal_pertemuan`), bukan pola mingguan (`pola_jadwal`). |
| **Laporan Nilai Siswa** | **RENDAH.** Laporan nilai dan raport membaca nilai kuis dan tugas. | Pengerjaan rekap presensi hanya terisolasi pada method `getRekapAbsensi()`, tidak mengutak-atik method rekap nilai atau rekap kuis pada `LaporanService`. |
| **Database `elearning_test`** | **RENDAH.** Penambahan data absensi dalam test dapat mempengaruhi database pengujian jika tidak dibersihkan. | Wajib menggunakan pola isolasi transaksi atau tracking cleanup manual (`trackJadwal`, `trackAbsensi`) yang terbukti sukses pada Tahap 1 dan Tahap 2. |

---

> [!IMPORTANT]
> **STATUS: AUDIT SELESAI (READ-ONLY).**  
> Sesuai batasan instruksi kerja, **tidak ada modifikasi kode, database, atau pengujian yang dilakukan selama proses audit ini**. Seluruh perbaikan pada bab rekomendasi menunggu konfirmasi dan persetujuan Pengguna sebelum implementasi Step 3 dimulai.
