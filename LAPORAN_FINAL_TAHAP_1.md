# LAPORAN FINAL PELAKSANAAN TAHAP 1 & PENYEMPURNAAN
## Perbaikan Keamanan, Perlindungan Data, dan Pengujian E-Learning MH YASIN

**Tanggal Pelaksanaan:** 10 November 2026  
**Status Eksekusi:** SELESAI & TERVERIFIKASI (100% Passed)  
**Lingkungan:** PHP 8.1.10 | Laravel 10.x | MySQL 8.0.30 (Laragon)  
**Branch Git:** `main` (Last commit: `39a1095`) — *Tidak ada commit atau push baru sesuai instruksi*

---

### 1. RINGKASAN PEKERJAAN

Sesuai instruksi audit dan penyempurnaan Tahap 1, pekerjaan difokuskan secara presisi pada tiga pilar utama:
1. **Isolasi Database Testing (Fail-Safe & Kebal Override Eksternal):** Memastikan proses pengujian otomatis tidak akan pernah menyentuh atau merusak database utama `elearning`.
2. **Penutupan Celah Keamanan IDOR Tugas Siswa:** Memastikan siswa hanya dapat melihat dan mengumpulkan tugas dari kelas tempat ia terdaftar aktif; siswa lintas kelas maupun tanpa kelas aktif ditolak dengan HTTP 403.
3. **Koreksi Urutan Sesi Aktif Kuis Multi-Attempt:** Memastikan siswa pada percobaan terakhir tetap dapat melanjutkan sesi kuis aktif yang belum selesai tanpa terblokir batas kuota percobaan.

---

### 2. DETAIL PERUBAHAN SUMBER DAYA & KODE

#### A. `phpunit.xml`
- Menambahkan konfigurasi database testing khusus:
  ```xml
  <env name="DB_CONNECTION" value="mysql" force="true"/>
  <env name="DB_DATABASE" value="elearning_test" force="true"/>
  ```

#### B. `tests/CreatesApplication.php`
- Menambahkan lapisan proteksi ganda (*defense-in-depth*) pada proses bootstrap testing aplikasi:
  - Memaksa konfigurasi `database.connections.mysql.database` bernilai `elearning_test`.
  - Melakukan `DB::purge('mysql')` untuk membuang koneksi lama yang mungkin terbentuk sebelum konfigurasi diaplikasikan.
  - Memasang *Safety Guard*: melempar exception fatal (`RuntimeException`) seketika jika database terdeteksi bernilai `elearning`, sehingga seluruh proses pengujian dibatalkan secara otomatis sebelum sempat mengeksekusi query apa pun ke database utama.

#### C. `app/Http/Controllers/Siswa/TugasController.php`
- Pada method `submit()`, menambahkan validasi server-side identik dengan method `show()`:
  ```php
  $siswa = auth()->user();
  $kelas = $siswa->kelasAktif;

  if (!$kelas || $tugas->pengajaran->kelas_id !== $kelas->id) {
      abort(403, 'Anda tidak terdaftar di kelas tugas ini.');
  }
  ```
- Mencegah manipulasi form IDOR melalui pengiriman HTTP POST langsung ke ID tugas kelas lain.

#### D. `app/Http/Controllers/Siswa/KuisController.php`
- Pada method `mulai()`, memperbaiki urutan logika pengecekan:
  - **Sebelumnya:** `canAttempt()` dipanggil terlebih dahulu. Pada attempt terakhir (misal max_percobaan = 1), `canAttempt()` mengembalikan `false` sehingga siswa yang sedang mengerjakan sesi aktif dan ter-refresh halamannya tidak bisa kembali ke sesi pengerjaannya.
  - **Perbaikan:** Pengecekan sesi aktif (`$existingSession`) diprioritaskan di awal. Jika sesi aktif ditemukan dan belum selesai, sistem langsung me-redirect siswa ke halaman `siswa.kuis.kerjakan`. Validasi `canAttempt()` hanya dieksekusi saat siswa akan membuat sesi baru.

#### E. `tests/Feature/ExampleTest.php`
- Menambahkan unit pengujian assert isolasi database:
  - `test_database_is_isolated_to_elearning_test()`: Memastikan koneksi database aktif adalah `elearning_test` dan bukan `elearning`.

#### F. `tests/Feature/TugasKuisTest.php`
- **Penyempurnaan Pengujian IDOR Tugas (`test_siswa_cannot_submit_tugas_of_another_class_idor`):**
  - Membuat kelas kedua (`Kelas VII B_TEST`) pada tahun ajaran aktif.
  - Membuat pengajaran kedua dengan guru lain.
  - Mendaftarkan siswa uji kedua melalui relasi resmi `SiswaKelas`.
  - Memverifikasi relasi `kelasAktif` siswa kedua merujuk ke kelas kedua dan bukan kelas pertama.
  - Login sebagai siswa kedua dan mencoba mengirim tugas kelas pertama -> memverifikasi status **HTTP 403**.
  - Memverifikasi tabel `pengumpulan_tugas` bersih dari submisi siswa kedua (`assertDatabaseMissing`).
  - Menguji siswa tanpa rombel kelas -> memverifikasi status **HTTP 403** dan data tidak tersimpan.
  - Memverifikasi siswa sah dari kelas pertama tetap berhasil mengumpulkan tugas.
- **Pengujian Sesi Kuis (`test_siswa_can_continue_existing_active_session_even_on_last_attempt`):**
  - Memvalidasi bahwa siswa pada kuis `max_percobaan = 1` dapat masuk kembali ke pengerjaan tanpa error dan tanpa menduplikasi data `hasil_kuis`.
  - Memvalidasi bahwa setelah sesi diselesaikan, siswa ditolak membuat sesi baru.
- **Pembersihan Uji (`setUp` dan `tearDown`):**
  - Menghapus record siswa uji (`20249999`, `20248888`) menggunakan `forceDelete()` agar tidak terbentur *unique constraint* soft delete.

---

### 3. BUKTI & HASIL PENGUJIAN

#### A. Verifikasi Isolasi Database terhadap Environment Variable Eksternal
Pengujian dijalankan dengan mensimulasikan injeksi variabel lingkungan OS luar `DB_DATABASE=elearning`:
```powershell
cmd /c "set DB_DATABASE=elearning&& php vendor/phpunit/phpunit/phpunit tests/Feature/ExampleTest.php --testdox"
```
**Hasil:**
```text
PHPUnit 10.5.66 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.1.10
Configuration: R:\laragon\www\E-Learning\phpunit.xml

Example (Tests\Feature\Example)
 ✔ The application redirects guest to login
 ✔ Database is isolated to elearning test

OK (2 tests, 4 assertions)
```
*Terbukti koneksi pengujian kebal dan tetap terisolasi di `elearning_test`.*

#### B. Pengujian Skenario IDOR Lengkap
```powershell
php vendor/phpunit/phpunit/phpunit --filter test_siswa_cannot_submit_tugas_of_another_class_idor tests/Feature/TugasKuisTest.php
```
**Hasil:**
```text
OK (1 test, 9 assertions)
```

#### C. Pengujian Seluruh TugasKuisTest
```powershell
php vendor/phpunit/phpunit/phpunit tests/Feature/TugasKuisTest.php
```
**Hasil:**
```text
OK (9 tests, 69 assertions)
```

#### D. Pengujian Keseluruhan Feature Test Suite
```powershell
php vendor/phpunit/phpunit/phpunit tests/Feature/
```
**Hasil Aktual:**
```text
................................................................. 65 / 73 ( 89%)
........                                                          73 / 73 (100%)

Time: 00:05.520, Memory: 80.00 MB

OK (73 tests, 280 assertions)
```
*Seluruh 73 Feature Tests berjalan sukses dengan 280 assertions.*

---

### 4. VERIFIKASI KEAMANAN DATABASE UTAMA (`elearning`)

Pemeriksaan status database utama `elearning` setelah seluruh pengujian selesai dieksekusi:
- **Database `elearning`:**
  - Total users: 8 (seeder data awal, tidak berubah)
  - Total pengumpulan_tugas: 0 (tidak ada data uji yang masuk)
  - Total hasil_kuis: 0 (tidak ada data uji yang masuk)
- **Database `elearning_test`:**
  - Total users: 8
  - Total pengumpulan_tugas: 0
  - Total hasil_kuis: 0

---

### 5. STATUS GIT & KEPATUHAN BATASAN

- `git status --short`:
  ```text
   M app/Http/Controllers/Siswa/KuisController.php
   M app/Http/Controllers/Siswa/TugasController.php
   M phpunit.xml
   M tests/CreatesApplication.php
   M tests/Feature/ExampleTest.php
   M tests/Feature/TugasKuisTest.php
  ?? LAPORAN_AUDIT_SPRINT_8.md
  ?? LAPORAN_FINAL_TAHAP_1.md
  ?? LAPORAN_PERBAIKAN_TAHAP_1.md
  ```
- **Kepatuhan Terhadap Batasan:**
  1. Tidak melakukan Git commit ataupun push.
  2. Tidak menjalankan migration ataupun manipulasi data pada database utama `elearning`.
  3. Konsep Multi-Attempt kuis dan kebijakan nilai tertinggi tetap dipertahankan utuh.
  4. Fitur tugas (file, teks, YouTube) berfungsi normal tanpa regresi.
  5. Pekerjaan Tahap 2 belum disentuh sama sekali.
