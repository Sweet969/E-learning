# LAPORAN KOREKSI LOGIKA SAFETY GUARD — TAHAP 1
## Pengamanan Isolasi Database Pengujian E-Learning MH YASIN

**Tanggal:** 10 November 2026  
**Status:** SELESAI, TERUJI, & TERVERIFIKASI (100% Passed)  
**Lingkungan:** PHP 8.1.10 | Laravel 10.x | MySQL 8.0.30 (Laragon)  
**Branch Git:** `main` (Last commit: `39a1095`) — *Tidak ada commit/push baru*

---

### 1. TEMUAN & ANALISIS MASALAH

Pada peninjauan sebelumnya, ditemukan dua celah teknis penting:

1. **Urutan Pengecekan Safety Guard pada `tests/CreatesApplication.php`:**
   Pada implementasi awal, fungsi `config(['database.connections.mysql.database' => 'elearning_test'])` dieksekusi **sebelum** pemeriksaan kondisi `if ($currentDb === 'elearning')`. Akibatnya, nilai `$currentDb` selalu bernilai `'elearning_test'` dan kondisi pemeriksaan database utama tidak pernah dapat terpanggil.
2. **Precedensi Variabel Lingkungan di Laravel 10 (`$_SERVER` vs `$_ENV`):**
   Fungsi pembantu `env()` pada Laravel memprioritaskan array `$_SERVER` sebelum `$_ENV` dan `getenv()`. Ketika variabel lingkungan eksternal diset pada sistem operasi (misal via `set DB_DATABASE=elearning`), jika `phpunit.xml` hanya mendefinisikan tag `<env>`, variabel `$_SERVER['DB_DATABASE']` tetap mewarisi nilai dari shell induk sehingga koneksi alternatif seperti `sqlite` atau `pgsql` berpotensi membaca nilai `'elearning'`.

---

### 2. SOLUSI & IMPLEMENTASI KOREKSI

#### A. Koreksi Logika pada `tests/CreatesApplication.php`
Menerapkan 6 tahap pengamanan berurutan:
1. **Deteksi Config Cache (`$app->configurationIsCached()`):**
   Memeriksa apakah terdapat file cache konfigurasi (`bootstrap/cache/config.php`). Jika ada dan mengarah ke database produksi `'elearning'`, pengujian langsung dihentikan dengan `RuntimeException`. File cache produksi **tidak dihapus atau dimodifikasi secara otomatis** demi mematuhi integritas lingkungan produksi.
2. **Validasi Koneksi Default:**
   Memastikan koneksi default yang digunakan adalah `'mysql'`. Jika bukan, eksekusi dihentikan.
3. **Pemeriksaan Awal Seluruh Koneksi Database (*Pre-Override Audit*):**
   Melakukan iterasi terhadap seluruh koneksi di `config('database.connections')`. Jika ditemukan satu saja koneksi yang terkonfigurasi ke database utama `'elearning'`, sistem seketika melempar `RuntimeException` dan membatalkan pengujian sebelum query pertama sempat dieksekusi.
4. **Override Eksplisit ke Database Testing:**
   Menetapkan `config(['database.connections.mysql.database' => 'elearning_test'])`.
5. **Purge Koneksi Aktif:**
   Mengeksekusi `\Illuminate\Support\Facades\DB::purge('mysql')` segera setelah konfigurasi diubah untuk membuang instance PDO lama.
6. **Validasi Pasca-Override (*Post-Override Verification*):**
   Memeriksa kembali seluruh koneksi dan memastikan koneksi `mysql` telah terkunci pada `'elearning_test'`.

#### B. Penguatan Konfigurasi `phpunit.xml`
Menambahkan tag `<server>` berdampingan dengan `<env>` dengan atribut `force="true"`:
```xml
<env name="DB_CONNECTION" value="mysql" force="true"/>
<env name="DB_DATABASE" value="elearning_test" force="true"/>
<server name="DB_CONNECTION" value="mysql" force="true"/>
<server name="DB_DATABASE" value="elearning_test" force="true"/>
```
Hal ini memastikan baik `$_ENV`, `$_SERVER`, maupun `getenv()` di level proses PHPUnit dipaksa bernilai `'elearning_test'`.

---

### 3. GIT DIFF LENGKAP

#### A. Git Diff: `tests/CreatesApplication.php`
```diff
diff --git a/tests/CreatesApplication.php b/tests/CreatesApplication.php
index cc68301..444633b 100644
--- a/tests/CreatesApplication.php
+++ b/tests/CreatesApplication.php
@@ -16,6 +16,66 @@ public function createApplication(): Application
 
         $app->make(Kernel::class)->bootstrap();
 
+        // -------------------------------------------------------------
+        // SAFETY GUARD ISOLASI DATABASE TESTING (MH YASIN)
+        // -------------------------------------------------------------
+
+        // 1. Periksa apakah konfigurasi cache Laravel aktif (bootstrap/cache/config.php).
+        // Jangan menghapus atau mengubah cache produksi secara otomatis; batalkan pengujian jika mengarah ke 'elearning'.
+        if ($app->configurationIsCached()) {
+            $cachedDb = config('database.connections.mysql.database');
+            if (strtolower(trim((string)$cachedDb)) === 'elearning') {
+                throw new \RuntimeException(
+                    "PERINGATAN KEAMANAN: Terdeteksi cache konfigurasi Laravel (bootstrap/cache/config.php) " .
+                    "yang mengarah ke database utama 'elearning'. Pengujian dibatalkan otomatis demi melindungi data produksi!"
+                );
+            }
+        }
+
+        // 2. Pastikan koneksi default yang digunakan adalah 'mysql'
+        $defaultConn = config('database.default');
+        if ($defaultConn !== 'mysql') {
+            throw new \RuntimeException(
+                "PERINGATAN KEAMANAN: Koneksi default pengujian harus 'mysql', tetapi terdeteksi '{$defaultConn}'. Eksekusi dihentikan!"
+            );
+        }
+
+        // 3, 6, & 7. Periksa konfigurasi database awal dan seluruh koneksi yang tersedia SEBELUM override.
+        // Jika ditemukan koneksi apapun yang mengarah ke database utama 'elearning', hentikan pengujian seketika.
+        $connections = config('database.connections', []);
+        foreach ($connections as $name => $conn) {
+            if (isset($conn['database']) && strtolower(trim((string)$conn['database'])) === 'elearning') {
+                throw new \RuntimeException(
+                    "PERINGATAN KEAMANAN: Koneksi '{$name}' terkonfigurasi ke database utama 'elearning'. " .
+                    "Pengujian dibatalkan demi keselamatan data produksi!"
+                );
+            }
+        }
+
+        // 4. Setelah pemeriksaan awal lolos, paksa koneksi testing menggunakan 'elearning_test'
+        config(['database.connections.mysql.database' => 'elearning_test']);
+
+        // 5. Jalankan DB::purge('mysql') segera setelah perubahan konfigurasi
+        \Illuminate\Support\Facades\DB::purge('mysql');
+
+        // Verifikasi akhir pasca-override: pastikan tidak ada koneksi yang mengarah ke 'elearning'
+        // dan koneksi mysql benar-benar bernilai 'elearning_test'
+        $postConnections = config('database.connections', []);
+        foreach ($postConnections as $name => $conn) {
+            if (isset($conn['database']) && strtolower(trim((string)$conn['database'])) === 'elearning') {
+                throw new \RuntimeException(
+                    "PERINGATAN KEAMANAN: Koneksi '{$name}' pasca-konfigurasi masih mengarah ke database utama 'elearning'. " .
+                    "Eksekusi dihentikan!"
+                );
+            }
+        }
+
+        if (config('database.connections.mysql.database') !== 'elearning_test') {
+            throw new \RuntimeException(
+                "PERINGATAN KEAMANAN: Gagal menetapkan database pengujian ke 'elearning_test'. Eksekusi dihentikan!"
+            );
+        }
+
         return $app;
     }
 }
```

#### B. Git Diff: `phpunit.xml`
```diff
diff --git a/phpunit.xml b/phpunit.xml
index 8c9735d..9230554 100644
--- a/phpunit.xml
+++ b/phpunit.xml
@@ -24,4 +24,6 @@
         <env name="DB_CONNECTION" value="mysql" force="true"/>
         <env name="DB_DATABASE" value="elearning_test" force="true"/>
+        <server name="DB_CONNECTION" value="mysql" force="true"/>
+        <server name="DB_DATABASE" value="elearning_test" force="true"/>
         <env name="MAIL_MAILER" value="array"/>
```

---

### 4. BUKTI SKENARIO PENGUJIAN & HASIL AKTUAL

#### Skenario 1: Pengujian Normal (Memastikan Koneksi Menggunakan `elearning_test`)
```powershell
php vendor/phpunit/phpunit/phpunit tests/Feature/ExampleTest.php --testdox
```
**Hasil Aktual:**
```text
PHPUnit 10.5.66 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.1.10
Configuration: R:\laragon\www\E-Learning\phpunit.xml

Example (Tests\Feature\Example)
 ✔ The application redirects guest to login
 ✔ Database is isolated to elearning test

OK (2 tests, 4 assertions)
```
*Status: PASSED*

---

#### Skenario 2: Simulasi Konfigurasi Awal Mengarah ke `elearning` (Membuktikan Safety Guard Menghentikan Proses)
Disimulasikan konfigurasi yang menetapkan database ke `'elearning'`:
```powershell
php vendor/phpunit/phpunit/phpunit -c .../scratch/phpunit_elearning.xml tests/Feature/ExampleTest.php
```
**Hasil Aktual:**
```text
PHPUnit 10.5.66 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.1.10
Configuration: .../scratch/phpunit_elearning.xml

EE                                                                  2 / 2 (100%)

There were 2 errors:

1) Tests\Feature\ExampleTest::test_the_application_redirects_guest_to_login
RuntimeException: PERINGATAN KEAMANAN: Koneksi 'sqlite' terkonfigurasi ke database utama 'elearning'. Pengujian dibatalkan demi keselamatan data produksi!

R:\laragon\www\E-Learning\tests\CreatesApplication.php:48
...

ERRORS!
Tests: 2, Assertions: 0, Errors: 2.
```
*Status: TERBUKTI EFEKTIF. Safety Guard seketika melempar `RuntimeException` dan membatalkan pengujian sebelum query dijalankan.*

---

#### Skenario 3: Simulasi Environment Variable Eksternal `DB_DATABASE=elearning`
Disimulasikan injeksi variabel lingkungan luar di level command prompt / shell OS:
```powershell
cmd /c "set DB_DATABASE=elearning&& php vendor/phpunit/phpunit/phpunit tests/Feature/ExampleTest.php --testdox"
```
**Hasil Aktual:**
```text
PHPUnit 10.5.66 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.1.10
Configuration: R:\laragon\www\E-Learning\phpunit.xml

Example (Tests\Feature\Example)
 ✔ The application redirects guest to login
 ✔ Database is isolated to elearning test

OK (2 tests, 4 assertions)
```
*Status: PASSED. PHPUnit tetap menggunakan `elearning_test` berkat penegasan `<env>` dan `<server>` pada `phpunit.xml` serta validasi Safety Guard.*

---

#### Skenario 4: Pengujian Keseluruhan Feature Test Suite
```powershell
php vendor/phpunit/phpunit/phpunit tests/Feature/
```
**Hasil Aktual:**
```text
PHPUnit 10.5.66 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.1.10
Configuration: R:\laragon\www\E-Learning\phpunit.xml

................................................................. 65 / 73 ( 89%)
........                                                          73 / 73 (100%)

Time: 00:07.100, Memory: 80.00 MB

OK (73 tests, 280 assertions)
```
*Status: 100% PASSED (Seluruh 73 Feature Tests berhasil tanpa kegagalan).*

---

### 5. BUKTI DATABASE UTAMA (`elearning`) TIDAK DIGUNAKAN

Pemeriksaan status database utama `elearning` via koneksi PDO langsung setelah seluruh siklus pengujian:
```text
Database 'elearning':
- Total users: 8 (tetap data seeder awal)
- Total pengumpulan_tugas: 0 (bersih)
- Total hasil_kuis: 0 (bersih)

Database 'elearning_test':
- Total users: 8
- Total pengumpulan_tugas: 0
- Total hasil_kuis: 0
```
*Database utama `elearning` terbukti 100% steril, tidak tersentuh query pengujian.*

---

### 6. STATUS KEPATUHAN BATASAN
- [x] Tidak ada data atau tabel yang diubah pada database utama `elearning`.
- [x] Tidak ada migration yang dijalankan pada database utama `elearning`.
- [x] Tidak ada perubahan pada Controller Tugas maupun Kuis.
- [x] Logika Multi-Attempt kuis dan aturan nilai tertinggi tetap utuh.
- [x] Tidak ada file cache produksi yang diubah atau dihapus secara otomatis.
- [x] Tidak ada Git commit maupun push.
- [x] Pekerjaan Tahap 2 belum dimulai.
