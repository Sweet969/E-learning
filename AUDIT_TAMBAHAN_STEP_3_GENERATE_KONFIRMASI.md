# LAPORAN AUDIT TAMBAHAN STEP 3 — GENERATE DAN KONFIRMASI PERTEMUAN
## E-Learning MTs M. Hasyim Asy'ari (MH YASIN)

**Tanggal Pemeriksaan:** 10 November 2026  
**Status Audit:** Selesai (Read-Only Audit)  
**Lingkup Pemeriksaan:** Evaluasi mendalam mekanisme pembuatan pola jadwal, algoritma generate otomatis pertemuan, status peninjauan (*review*) dan konfirmasi (*confirmation*), perlindungan data absensi, serta otorisasi akses Guru.  
**Basis Git:** Branch `main`, commit terakhir `c65d6b2`.  
**Lingkungan Database:** `elearning` (Database Utama - Steril), `elearning_test` (Database Testing - 88 Test Berhasil).

---

## 1. KONDISI IMPLEMENTASI SAAT INI

Berdasarkan pemeriksaan langsung terhadap kode sumber hasil commit `c65d6b2`, sistem absensi dan jadwal pertemuan saat ini memiliki kondisi faktual sebagai berikut:

1. **Ketiadaan Status Konfirmasi:**
   Tabel `jadwal_pertemuan` **hanya memiliki kolom flag `is_generated` (boolean)**. Kolom ini hanya mencatat apakah suatu baris dibuat melalui tombol generator otomatis atau melalui form manual Admin. **Tidak ada kolom status konfirmasi** (`status_konfirmasi`, `is_confirmed`, dsb.) yang membedakan apakah pertemuan masih berupa rancangan (*draft*) atau sudah disahkan (*confirmed*) oleh Administrator.
2. **Pertemuan Auto-Generate Langsung Bersifat Aktif (*Directly Live*):**
   Ketika Administrator mengeksekusi generate pola jadwal mingguan (`JadwalService::generateFromPola()`), puluhan sesi pertemuan (misalnya 16 pertemuan satu semester) langsung di-insert ke dalam tabel `jadwal_pertemuan` dengan status aktif penuh.
3. **Guru Langsung Memperoleh Akses ke Seluruh Pertemuan Hasil Generate:**
   Pada `App\Http\Controllers\Guru\AbsensiController`, query pengambilan daftar jadwal dan validasi form pengisian absensi **sama sekali tidak memeriksa status konfirmasi**. Akibatnya, seluruh pertemuan yang baru digenerate oleh algoritma langsung muncul di antarmuka Guru dan dapat langsung diakses/diisi absensinya.
4. **Ketiadaan Ruang Peninjauan (*Review Step*) untuk Administrator:**
   Antarmuka Admin saat ini langsung mengarahkan Admin kembali ke tabel jadwal utama setelah generate selesai, tanpa menyediakan antarmuka khusus untuk memeriksa tanggal yang bentrok dengan libur nasional, hari libur madrasah, atau agenda ujian sekolah sebelum pertemuan dirilis kepada Guru.
5. **Ketiadaan Proteksi Penghapusan Terhadap Riwayat Absensi:**
   Pertemuan yang telah terisi data presensi siswa dapat dihapus oleh Admin sewaktu-waktu melalui tombol hapus pada tabel, yang secara otomatis memusnahkan seluruh rekapitulasi kehadiran siswa sekelas via *foreign key cascade*.

---

## 2. FILE, CLASS, METHOD, ROUTE, DAN MIGRATION YANG DIPERIKSA

Berikut inventaris komponen yang telah diaudit secara mendalam:

### 2.1 Skema & Database Migration
- `database/migrations/2024_01_01_000004_create_pengajaran_table.php`: Foreign key `tahun_ajaran_id`, `kelas_id`, `guru_id`, `mata_pelajaran_id` dengan `cascadeOnDelete()`.
- `database/migrations/2024_01_01_000007_create_jadwal_pertemuan_table.php`: Skema tabel `jadwal_pertemuan` (memuat `pengajaran_id`, `pertemuan_ke`, `tanggal`, `jam_mulai`, `jam_selesai`, `topik`, `is_generated`).
- `database/migrations/2024_01_01_000008_create_absensi_table.php`: Skema tabel `absensi` dengan `cascadeOnDelete()` ke `jadwal_pertemuan_id` dan `siswa_id`.
- `database/migrations/2024_01_01_000009_create_pola_jadwal_table.php`: Skema tabel `pola_jadwal` (memuat hari, rentang jam, rentang tanggal mulai-selesai).

### 2.2 Model Eloquent
- `app/Models/JadwalPertemuan.php`: Casts, helper `isAbsensiTerbuka()`, accessor `status`, relasi `pengajaran()`, `absensi()`.
- `app/Models/PolaJadwal.php`: Relasi `pengajaran()`. *(Catatan: Tidak memiliki relasi langsung ke jadwal_pertemuan yang dihasilkannya)*.
- `app/Models/Pengajaran.php`: Relasi `jadwalPertemuan()`, `polaJadwal()`.
- `app/Models/Absensi.php`: Relasi `jadwalPertemuan()`, `siswa()`.

### 2.3 Service Layer
- `app/Services/JadwalService.php`:
  - `generateFromPola(PolaJadwal $pola): int`: Algoritma perulangan mingguan, penentuan tanggal, pembacaan nomor pertemuan terakhir (`max('pertemuan_ke')`), pengecekan tanggal eksis, dan pembuatan record `JadwalPertemuan`.

### 2.4 Controller & Request Handlers
- `app/Http/Controllers/Admin/JadwalPertemuanController.php`:
  - `index(Request $request)`: Filter & daftar jadwal pertemuan.
  - `destroy(JadwalPertemuan $jadwal)`: Eksekusi hapus pertemuan.
  - `polaStore(PolaJadwalRequest $request, JadwalService $jadwalService)`: Simpan pola & trigger auto-generate.
  - `polaGenerate(PolaJadwal $pola, JadwalService $jadwalService)`: Tombol generate ulang manual.
  - `polaDestroy(PolaJadwal $pola)`: Hapus konfigurasi pola mingguan.
- `app/Http/Controllers/Guru/AbsensiController.php`:
  - `index(Request $request)`: Pengambilan daftar pertemuan guru.
  - `isi(JadwalPertemuan $jadwal)`: Otorisasi & render form pengisian absensi.
  - `simpan(Request $request, JadwalPertemuan $jadwal)`: Validasi & commit absensi ke database.
- `app/Http/Requests/Admin/PolaJadwalRequest.php`: Validasi form pola jadwal.
- `app/Http/Requests/Admin/JadwalPertemuanRequest.php`: Validasi form pertemuan manual.

### 2.5 Rute Terkait (`routes/web.php`)
- `Route::post('admin/jadwal/pola/{pola}/generate', [JadwalPertemuanController::class, 'polaGenerate'])`
- `Route::resource('admin/jadwal', JadwalPertemuanController::class)`
- `Route::get('guru/absensi', [GuruAbsensiController::class, 'index'])`
- `Route::get('guru/absensi/{jadwal}', [GuruAbsensiController::class, 'isi'])`
- `Route::post('guru/absensi/{jadwal}', [GuruAbsensiController::class, 'simpan'])`

---

## 3. TEMUAN AUDIT

### [TEMUAN 1 - CRITICAL] Ketiadaan Status Konfirmasi Pertemuan & Paparan Langsung ke Guru
- **File Terkait:** 
  - `database/migrations/2024_01_01_000007_create_jadwal_pertemuan_table.php` (Line 19)
  - `app/Http/Controllers/Guru/AbsensiController.php` (Lines 35-45)
- **Potongan Kode:**
  ```php
  // Migration jadwal_pertemuan
  $table->boolean('is_generated')->default(false)->comment('Dibuat via generate otomatis');
  // Tidak ada kolom status_konfirmasi!
  ```
  ```php
  // Guru/AbsensiController.php lines 35-45
  $jadwalList = JadwalPertemuan::with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
      ->withCount('absensi')
      ->whereHas('pengajaran', function ($q) use ($guru, $selectedPengajaranId, $tahunAjaranAktif) {
          $q->where('guru_id', $guru->id);
          // TIDAK ADA FILTER STATUS KONFIRMASI!
      })
  ```
- **Uraian Masalah:**
  Aturan bisnis mewajibkan: *"Sistem menghasilkan tanggal pertemuan -> Admin memeriksa -> Admin mengonfirmasi -> Guru HANYA boleh mengisi absensi pada pertemuan yang sudah dikonfirmasi Admin."*
  Saat ini, kolom status konfirmasi belum ada, sehingga pertemuan hasil generate langsung berstatus operasional dan dapat diakses Guru tanpa persetujuan Admin.

---

### [TEMUAN 2 - CRITICAL] Guru Dapat Membuka Form dan Menyimpan Absensi pada Pertemuan yang Belum Dikonfirmasi
- **File Terkait:** `app/Http/Controllers/Guru/AbsensiController.php` (Method `isi` Line 64-92, Method `simpan` Line 97-131)
- **Potongan Kode:**
  ```php
  // Guru/AbsensiController.php: Method isi() line 69-71
  if ($jadwal->pengajaran->guru_id !== $guru->id) {
      abort(403, 'Anda tidak memiliki hak akses untuk mengelola absensi jadwal ini.');
  }
  // Tidak ada pengecekan status konfirmasi admin!
  ```
- **Uraian Masalah:**
  Guru dapat melakukan injeksi atau langsung menavigasi ke URL `guru/absensi/{jadwal}` untuk pertemuan apa pun yang di-generate sistem selama penugasan pengajaran tersebut atas namanya. Pertemuan yang sejatinya jatuh pada tanggal libur atau belum diverifikasi oleh Admin dapat langsung diisi dan disimpan ke basis data.

---

### [TEMUAN 3 - HIGH] Ketidaksinkronan Nomor Pertemuan (`pertemuan_ke`) Saat Re-Generate atau Penghapusan Hari Libur
- **File Terkait:** `app/Services/JadwalService.php` (Lines 47-68)
- **Potongan Kode:**
  ```php
  // Cari nomor pertemuan terakhir untuk pengajaran ini
  $lastPertemuan = JadwalPertemuan::where('pengajaran_id', $pola->pengajaran_id)->max('pertemuan_ke') ?? 0;
  $counter = $lastPertemuan;
  ...
  if (!$exists) {
      $counter++;
      JadwalPertemuan::create([
          'pengajaran_id' => $pola->pengajaran_id,
          'pertemuan_ke'  => $counter,
          'tanggal'       => $tanggalStr,
          ...
      ]);
  }
  ```
- **Uraian Masalah:**
  1. Misalkan pola mingguan men-generate 14 pertemuan (Pertemuan 1 s/d 14).
  2. Ternyata pada minggu ke-3 adalah hari libur nasional (tanggal merah), sehingga Admin menghapus pertemuan ke-3 dari tabel.
  3. Jika Admin mengklik tombol "Generate" kembali pada pola jadwal:
     - Tanggal minggu ke-3 terdeteksi kosong (`!$exists`), lalu sistem membuat pertemuan baru pada tanggal tersebut.
     - Namun karena pembacaan nomor menggunakan `max('pertemuan_ke')`, nilai `$counter` dimulai dari 14, sehingga tanggal minggu ke-3 tersebut justru diberi nomor **`pertemuan_ke = 15`**!
     - Urutan kronologis tanggal menjadi rusak: Pertemuan 1, Pertemuan 2, **Pertemuan 15 (di minggu ke-3)**, Pertemuan 4, Pertemuan 5, dst.

---

### [TEMUAN 4 - HIGH] Kerentanan Duplikasi & *Race Condition* pada `generateFromPola()`
- **File Terkait:** `app/Services/JadwalService.php` (Lines 47-59) & `database/migrations/2024_01_01_000007_create_jadwal_pertemuan_table.php`
- **Uraian Masalah:**
  1. Tabel `jadwal_pertemuan` **tidak memiliki unique constraint** pada kombinasi `('pengajaran_id', 'tanggal')` maupun `('pengajaran_id', 'pertemuan_ke')`.
  2. Pengecekan duplikasi hanya dilakukan via query `whereDate('tanggal', $tanggalStr)->exists()` di dalam aplikasi tanpa adanya *lock for update* atau database level constraint.
  3. Jika dua admin secara bersamaan atau satu admin melakukan klik ganda (*double click*) pada tombol "Generate", dua proses paralel akan mengeksekusi block yang sama, mengakibatkan terciptanya baris pertemuan duplikat pada tanggal dan jam yang identik.

---

### [TEMUAN 5 - HIGH] Perubahan Pola Jadwal Mengakibatkan Pertemuan Terdahulu Menjadi *Orphan* dan Rawan Bentrok
- **File Terkait:** `app/Http/Controllers/Admin/JadwalPertemuanController.php` (Lines 173-180)
- **Uraian Masalah:**
  1. Pada tabel `jadwal_pertemuan`, tidak ada foreign key `pola_jadwal_id`.
  2. Jika Admin menyadari jadwal salah hari (misal seharusnya hari Selasa, bukan hari Senin), lalu menghapus pola hari Senin dan membuat pola hari Selasa:
     - Seluruh pertemuan hari Senin yang sudah ter-generate **tetap tertinggal di database** (*orphaned*).
     - Saat pola hari Selasa digenerate, kelas tersebut kini memiliki 2 jadwal pertemuan dalam seminggu (Senin dan Selasa).
     - Tidak ada fasilitas untuk membatalkan (*rollback*) atau menghapus massal jadwal yang digenerate oleh pola tertentu yang telah usang.

---

### [TEMUAN 6 - MEDIUM] Ketiadaan Validasi Batas Tanggal Pola Terhadap Periode Tahun Ajaran
- **File Terkait:** `app/Http/Requests/Admin/PolaJadwalRequest.php` (Lines 16-24)
- **Uraian Masalah:**
  Aturan validasi hanya memeriksa `'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai']`.
  Sistem tidak memvalidasi apakah rentang tanggal tersebut berada di dalam rentang kalender akademik tahun ajaran pengajaran (`TahunAjaran::tanggal_mulai` s/d `TahunAjaran::tanggal_selesai`). Admin dapat menginput tanggal di luar semester aktif secara tidak sengaja.

---

### [TEMUAN 7 - MEDIUM] Ketiadaan Kalender Hari Libur / Agenda Sekolah
- **File Terkait:** `app/Services/JadwalService.php`
- **Uraian Masalah:**
  Algoritma perulangan `while ($currentDate->lessThanOrEqualTo($endDate))` berjalan secara buta (*blind stepping*) setiap 7 hari sekali. Tidak ada pengecekan hari libur nasional, libur semester, atau agenda sekolah.
  Hal inilah yang menjadikan fase **Review & Konfirmasi oleh Admin** menjadi sangat penting sebelum pertemuan disahkan ke Guru.

---

### [TEMUAN 8 - LOW] Ketiadaan Aksi Konfirmasi Massal (*Bulk Confirmation*)
- **File Terkait:** `resources/views/admin/jadwal-pertemuan/index.blade.php`
- **Uraian Masalah:**
  Jika Admin harus mengonfirmasi satu per satu dari total 16 s/d 20 pertemuan untuk setiap rombel dan setiap mata pelajaran, beban kerja operasional Admin menjadi sangat tinggi. Diperlukan aksi "Konfirmasi Semua Pertemuan Terpilih / Per Rombel" setelah peninjauan selesai.

---

## 4. RISIKO TERHADAP RIWAYAT ABSENSI

Berikut skenario nyata risiko kehilangan atau kerusakan data absensi pada implementasi saat ini:

```mermaid
sequenceDiagram
    autonumber
    actor Admin
    actor Guru
    participant DB as Basis Data (MySQL)

    Note over Admin,DB: Skenario 1: Bencana Cascade Delete Absensi
    Admin->>DB: Generate Pola Jadwal (16 Pertemuan Otomatis)
    Note over DB: Pertemuan 3 jatuh di Libur Nasional (17 Agustus)
    Guru->>DB: Guru mengisi absensi Pertemuan 3 (karena status belum terkunci)
    Note over DB: Tabel absensi terisi 30 siswa untuk Pertemuan 3
    Admin->>DB: Admin baru sadar Pertemuan 3 libur -> Klik Hapus Jadwal
    DB-->>DB: Foreign key ON DELETE CASCADE terpicu!
    Note over DB: 30 data absensi siswa TERHAPUS PERMANEN tanpa jejak!

    Note over Admin,DB: Skenario 2: Bentrok Generate Ulang
    Admin->>DB: Pola diubah dari Senin ke Selasa & Generate lagi
    Note over DB: Pertemuan Senin & Selasa aktif bersamaan
    Guru->>DB: Sebagian guru absen di hari Senin, sebagian di hari Selasa
    Note over DB: Laporan rekapitulasi kehadiran siswa menjadi kacau & tidak valid
```

---

## 5. REKOMENDASI PERUBAHAN DATABASE (SKEMA)

Untuk memenuhi alur bisnis wajib tanpa merusak data eksisting, perubahan skema berikut sangat direkomendasikan pada tabel `jadwal_pertemuan`:

### 5.1 Penambahan Kolom Status Konfirmasi
Tambahkan kolom `status_konfirmasi` pada tabel `jadwal_pertemuan`:
```php
$table->enum('status_konfirmasi', ['draft', 'dikonfirmasi', 'dibatalkan'])
    ->default('dikonfirmasi') // Nilai default untuk backward compatibility data eksisting
    ->after('is_generated');
```
- **Aturan Nilai:**
  - Pertemuan hasil **Generate Otomatis (`is_generated = true`)** dibuat dengan status **`draft`**.
  - Pertemuan yang dibuat **Manual oleh Admin** langsung berstatus **`dikonfirmasi`** (atau Admin dapat memilih).
  - Hanya pertemuan dengan status **`dikonfirmasi`** yang dikirimkan ke dan dapat diisi oleh Guru.

### 5.2 Penambahan Kolom Relasi Sumber Pola (Opsional tapi Sangat Disarankan)
```php
$table->foreignId('pola_jadwal_id')
    ->nullable()
    ->after('pengajaran_id')
    ->constrained('pola_jadwal')
    ->nullOnDelete();
```
- Memungkinkan fitur "Hapus Semua Pertemuan Draft dari Pola Ini" jika Admin ingin mengubah pola sebelum melakukan konfirmasi.

### 5.3 Penambahan Database Unique Constraint
```php
$table->unique(['pengajaran_id', 'tanggal'], 'unique_pengajaran_tanggal');
$table->unique(['pengajaran_id', 'pertemuan_ke'], 'unique_pengajaran_pertemuan');
```
- Mencegah *race condition* dan menjamin tidak ada duplikasi nomor pertemuan atau jam tanggal pada pengajaran yang sama di level engine MySQL.

---

## 6. RANCANGAN ALUR: GENERATE, REVIEW, KONFIRMASI, DAN ABSENSI

Berikut rancangan alur bisnis terpadu yang mematuhi seluruh aturan kerja yang ditetapkan:

```mermaid
flowchart TD
    subgraph Fase1 [Fase 1: Konfigurasi Pola Jadwal]
        P1[Admin tentukan Hari, Jam, dan Periode Pola]
        P1 --> P2[Validasi tanggal berada dalam semester aktif]
        P2 --> P3[Simpan ke tabel pola_jadwal]
    end

    subgraph Fase2 [Fase 2: Generate Draft Pertemuan]
        P3 --> G1[Admin klik tombol Generate Jadwal]
        G1 --> G2[Sistem hitung tanggal mingguan]
        G2 --> G3[Sistem buat record jadwal_pertemuan dengan status: DRAFT]
        G3 --> G4[Pertemuan TIDAK MUNCUL di akun Guru]
    end

    subgraph Fase3 [Fase 3: Review & Penyesuaian oleh Admin]
        G4 --> R1[Admin buka Halaman Peninjauan Hasil Generate]
        R1 --> R2{Apakah ada tanggal libur / bentrok?}
        R2 -- Ya --> R3[Admin sesuaikan tanggal / hapus sesi draft tersebut]
        R3 --> R4[Sistem urutkan ulang nomor pertemuan secara rapi]
        R2 -- Tidak --> R4
    end

    subgraph Fase4 [Fase 4: Konfirmasi Pertemuan]
        R4 --> K1[Admin klik Konfirmasi Pertemuan 'Single atau Massal']
        K1 --> K2[Status jadwal_pertemuan berubah menjadi: DIKONFIRMASI]
    end

    subgraph Fase5 [Fase 5: Pelaksanaan KBM & Absensi Guru]
        K2 --> A1[Pertemuan muncul di Dashboard Absensi Guru]
        A1 --> A2{Apakah pertemuan DIKONFIRMASI dan waktu buka valid?}
        A2 -- Ya --> A3[Guru isi & simpan absensi siswa]
        A2 -- Tidak / Draft --> A4[Tolak akses 403 Forbidden]
        A3 --> A5[Siswa melihat riwayat presensi pribadi]
    end
```

---

## 7. DAFTAR TEST YANG PERLU DITAMBAHKAN

Audit menetapkan 10 skenario pengujian baru yang wajib disertakan pada suite pengujian:

1. **`test_generated_jadwal_defaults_to_draft_status()`**
   Memastikan pertemuan hasil `generateFromPola()` tersimpan dengan `status_konfirmasi = 'draft'`.
2. **`test_guru_cannot_see_draft_jadwal_in_absensi_index()`**
   Memastikan daftar absensi guru (`guru.absensi.index`) hanya menampilkan pertemuan berstatus `dikonfirmasi` dan tidak menampilkan pertemuan `draft`.
3. **`test_guru_forbidden_from_accessing_isi_form_for_draft_jadwal()`**
   Memastikan Guru yang mencoba membuka `guru.absensi.isi` untuk jadwal draft ditolak dengan HTTP 403.
4. **`test_guru_forbidden_from_submitting_absensi_for_draft_jadwal()`**
   Memastikan pengiriman POST ke `guru.absensi.simpan` untuk jadwal draft ditolak dengan HTTP 403.
5. **`test_admin_can_review_and_confirm_single_jadwal()`**
   Memastikan Admin dapat memperbarui status jadwal dari `draft` menjadi `dikonfirmasi`.
6. **`test_admin_can_bulk_confirm_generated_jadwal()`**
   Memastikan Admin dapat melakukan konfirmasi massal untuk seluruh jadwal draft pada suatu pengajaran/kelas.
7. **`test_re_generate_pola_does_not_create_duplicate_dates()`**
   Memastikan generate berulang tidak menghasilkan duplikasi record pada tanggal yang sama.
8. **`test_admin_cannot_delete_jadwal_that_has_attendance_records()`**
   Memastikan proteksi backend mencegah penghapusan pertemuan yang sudah memiliki relasi data absensi (`absensi_count > 0`).
9. **`test_non_admin_cannot_confirm_jadwal()`**
   Memastikan Guru dan Siswa dilarang keras mengubah status konfirmasi jadwal (HTTP 403).
10. **`test_manual_jadwal_created_by_admin_is_confirmed()`**
    Memastikan jadwal yang diinput manual secara spesifik oleh Admin langsung berstatus `dikonfirmasi` sehingga siap dipakai.

---

## 8. URUTAN IMPLEMENTASI YANG DISARANKAN

Agar implementasi berjalan teratur tanpa risiko regresi terhadap pengujian eksisting (88 test passing), disarankan urutan pekerjaan berikut:

### Langkah 1: Migrasi Skema & Model (Foundation)
- Buat migration baru: menambahkan `status_konfirmasi` enum (`draft`, `dikonfirmasi`, `dibatalkan`) dengan default `dikonfirmasi` pada tabel `jadwal_pertemuan`.
- Perbarui model `JadwalPertemuan` dengan scope:
  - `scopeDikonfirmasi($query)`
  - `scopeDraft($query)`
  - helper `isDikonfirmasi(): bool`
- Tambahkan relasi `polaJadwal()` jika kolom `pola_jadwal_id` ditambahkan.

### Langkah 2: Penyempurnaan `JadwalService` (Generation Logic)
- Modifikasi `JadwalService::generateFromPola()` agar setiap baris baru di-generate dengan `status_konfirmasi = 'draft'`.
- Tambahkan penanganan agar generate tidak menduplikasi tanggal dan menjaga urutan `pertemuan_ke` tetap rapi.

### Langkah 3: Penguatan Otorisasi Guru pada `AbsensiController` (Security Gate)
- Pada `Guru\AbsensiController::index()`, tambahkan filter `where('status_konfirmasi', 'dikonfirmasi')`.
- Pada `Guru\AbsensiController::isi()` dan `simpan()`, tambahkan validasi:
  ```php
  if ($jadwal->status_konfirmasi !== 'dikonfirmasi') {
      abort(403, 'Jadwal pertemuan ini belum dikonfirmasi oleh Administrator.');
  }
  ```

### Langkah 4: Fitur Peninjauan & Konfirmasi pada Admin (Workflow UI)
- Tambahkan filter status konfirmasi dan badge status (`Draft` vs `Dikonfirmasi`) pada tabel admin `admin/jadwal`.
- Buat method controller & route untuk aksi konfirmasi Admin:
  - `Route::patch('admin/jadwal/{jadwal}/konfirmasi', ...)` (Single konfirmasi)
  - `Route::post('admin/jadwal/konfirmasi-massal', ...)` (Bulk konfirmasi per pengajaran)
- Tambahkan proteksi pada `destroy()` agar menolak penghapusan jadwal yang sudah memiliki `absensi`.

### Langkah 5: Penyusunan Test Suite & Verifikasi Bebas Regresi
- Implementasikan 10 test case baru yang telah dirancang.
- Jalankan pengujian penuh `php artisan test --testsuite=Feature` untuk memastikan seluruh fitur Tahap 1, Tahap 2, dan Tahap 3 berjalan 100% sempurna tanpa regresi.

---

> [!IMPORTANT]
> **STATUS AUDIT SELESAI (READ-ONLY).**  
> Tidak ada file kode aplikasi, skema basis data, migration, maupun konfigurasi yang diubah selama proses audit tambahan ini. Seluruh rekomendasi menunggu persetujuan dan arahan tertulis dari Pengguna sebelum proses implementasi dimulai.
