# LAPORAN AUDIT KEAMANAN PASCA-COMMIT (STEP 3.4.2.5)
## VERIFIKASI KEAMANAN PRIVATE FILE STORAGE & PROTECTED DOWNLOAD AUTHORIZATION
### E-Learning MH Yasin

- **Workspace:** `R:\laragon\www\E-Learning`
- **Branch:** `main`
- **Baseline HEAD:** `158641441fc117f9f5563835a18d61a97d6bd2fa` (`1586414`)
- **Parent Commit:** `efe4287e189adc0f8d36b7018ec0249caac69f1e` (`efe4287`)
- **Tanggal Audit:** 12 November 2026
- **Metode Audit:** STRICTLY READ-ONLY SECURITY AUDIT & VERIFICATION
- **Status Akhir Tahap:** **PASS WITH NOTE**

---

## 1. IDENTITAS COMMIT DAN KONDISI GIT

Pemeriksaan integritas repository Git pasca-commit menghasilkan status sebagai berikut:

```bash
git branch --show-current
# Output: main

git rev-parse HEAD
# Output: 158641441fc117f9f5563835a18d61a97d6bd2fa

git rev-parse HEAD~1
# Output: efe4287e189adc0f8d36b7018ec0249caac69f1e

git log -1 --oneline
# Output: 1586414 security: implement private file storage and protected downloads (step 3.4.2.2)

git status --short
# Output:
# ?? docs/audit/STEP_3_4_1_3_COMMIT_REPORT.md
# ?? docs/audit/STEP_3_4_2_4_COMMIT_REPORT.md
```

### Konfirmasi Kondisi Git:
- **Branch:** `main` (Aktif dan sesuai).
- **HEAD:** `1586414` (Sesuai target commit Step 3.4.2.4).
- **Parent Commit:** `efe4287` (Sesuai baseline commit Step 3.4.1.2).
- **Working Tree:** Bersih dari perubahan *tracked*. Berkas laporan pasca-commit yang *untracked* diperbolehkan sesuai instruksi audit.
- **Remote Push:** Terkonfirmasi **TIDAK ADA PUSH KE REMOTE REPOSITORY**.

---

## 2. RINGKASAN EKSEKUTIF

Audit pasca-commit Step 3.4.2.5 dilakukan secara menyeluruh dan independen untuk memastikan bahwa seluruh perbaikan privasi berkas, otorisasi pengunduhan, serta mitigasi risiko IDOR yang diimplementasikan pada Step 3.4.2.2 telah terintegrasi secara aman ke dalam branch `main`.

Hasil evaluasi menyimpulkan:
1. **Pemisahan Disk Privat:** Seluruh proses upload berkas materi pembelajaran, lembar soal tugas, dan jawaban siswa telah dialihkan 100% ke disk `'private'` (`storage/app/private`), yang secara arsitektural tidak memiliki URL publik dan tidak dapat diakses langsung oleh web server.
2. **Eliminasi URL Publik Statis:** Seluruh pemanggilan `asset('storage/...')` dan `Storage::url(...)` untuk berkas pembelajaran telah dihilangkan dari antarmuka Blade (`resources/views/`) dan Eloquent Model (`Materi`, `Tugas`).
3. **Matriks Otorisasi Berlapis:** Enam endpoint download terproteksi mengimplementasikan kontrol akses ketat: autentikasi (`auth`), pembatasan role (`role:guru`, `role:siswa`), validasi keanggotaan kelas, verifikasi kepemilikan pengajaran, pencegahan IDOR berkas jawaban, serta isolasi total role Administrator dari pengunduhan berkas akademik (`403 Forbidden`).
4. **Keamanan Alur Fallback:** Alur fallback untuk berkas warisan (*legacy files*) pada disk `public` dipastikan hanya dapat dieksekusi setelah pemeriksaan otorisasi pengguna berhasil. Tidak ada jalan pintas untuk melewati otorisasi.
5. **Keamanan Command Migrasi & Scanner:** Command `files:migrate-to-private` terbukti aman dengan mode *dry-run default*, verifikasi integritas SHA-256 ganda, dan non-destruktif. Command `files:scan-orphans` terbukti murni *read-only* dan memperhitungkan *soft-deleted records*.
6. **Integritas Pengujian Otomatis:** Rangkaian test otomatis Laravel menghasilkan **192 passed (1077 assertions, 100% green)** pada database terisolasi `elearning_test`.

---

## 3. HASIL AUDIT PRIVATE STORAGE

### 3.1. Konfigurasi Filesystem (`config/filesystems.php`)
Disk `'private'` didefinisikan secara eksplisit sebagai berikut:
```php
'private' => [
    'driver' => 'local',
    'root' => storage_path('app/private'),
    'throw' => false,
],
```
- **Karakteristik Keamanan:** Tidak memiliki atribut `'url'`. File yang disimpan di sini tidak diekspos melalui Nginx, Apache, atau symlink publik.
- **Konfigurasi Git:** `storage/app/.gitignore` menjaga direktori `!private/`, sementara `storage/app/private/.gitignore` mengabaikan seluruh isi berkas (`*`, `!.gitignore`).

### 3.2. Penelusuran Upload Baru di Seluruh Controller
Pemeriksaan kode statis (`git grep`) terhadap seluruh pemanggilan upload berkas (`store`, `storeAs`, `hasFile`, `$request->file`) memastikan bahwa:
- `Guru/MateriController@store` & `@update`: Menyimpan ke disk `'private'` (`materi`).
- `Guru/TugasController@store` & `@update`: Menyimpan ke disk `'private'` (`tugas`).
- `Siswa/TugasController@submit`: Menyimpan ke disk `'private'` (`tugas/jawaban`).
- **Temuan:** Tidak ditemukan satu pun upload baru yang menggunakan disk `'public'` di seluruh aplikasi.

### 3.3. Penelusuran Accessor Model & Blade Templates
- **`app/Models/Materi.php`:** Method `getFileUrlAttribute()` mengembalikan rute privat (`guru.materi.download` atau `siswa.materi.download`) berdasarkan role login, atau `null` jika tidak terautentikasi/bukan haknya. Tidak membentuk link publik statis.
- **`app/Models/Tugas.php`:** Method `getFileSoalUrlAttribute()` mengembalikan rute privat (`guru.tugas.download-soal` atau `siswa.tugas.download-soal`) berdasarkan role login, atau `null`.
- **`app/Models/User.php`:** Method `getAvatarUrlAttribute()` berstatus *dormant* (kolom `avatar` belum digunakan oleh view aplikasi manapun).
- **`resources/views/`:** Pemeriksaan `git grep` memastikan **0 pemanggilan** `asset('storage/...')` atau tautan publik serupa untuk berkas tugas dan materi.

---

## 4. MATRIKS OTORISASI DAN EVALUASI ROUTE

### 4.1. Matriks Akses Aktual Terverifikasi

| Jenis Berkas | Guru Pengampu | Siswa Kelas Terkait | Siswa Lain | Guru Lain | Admin | Tamu (Guest) |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| **Materi Pembelajaran** | **200 (Diizinkan)** | **200 (Diizinkan)** | **403 (Ditolak)** | **403 (Ditolak)** | **403 (Ditolak)** | **302 (Ke Login)** |
| **Lembar Soal Tugas** | **200 (Diizinkan)** | **200 (Diizinkan)** | **403 (Ditolak)** | **403 (Ditolak)** | **403 (Ditolak)** | **302 (Ke Login)** |
| **Jawaban Tugas Siswa** | **200 (Diizinkan)** | **200 (Hanya Milik Sendiri)** | **403 (Ditolak)** | **403 (Ditolak)** | **403 (Ditolak)** | **302 (Ke Login)** |

### 4.2. Detail Evaluasi Route dan Pengamanan Otorisasi

1. **`guru.materi.download` (`GET guru/materi/{materi}/download`):**
   - Dilindungi middleware `auth` dan `role:guru`.
   - Diperiksa kepemilikan pengajaran: `$materi->pengajaran->guru_id === auth()->id()`. Jika tidak sesuai, ditolak dengan `abort(403)`.
2. **`guru.tugas.download-soal` (`GET guru/tugas/{tugas}/download-soal`):**
   - Dilindungi middleware `auth` dan `role:guru`.
   - Diperiksa kepemilikan pengajaran: `$tugas->pengajaran->guru_id === auth()->id()`. Jika tidak sesuai, ditolak dengan `abort(403)`.
3. **`guru.tugas.download-jawaban` (`GET guru/tugas/{tugas}/pengumpulan/{pengumpulan}/download`):**
   - Dilindungi middleware `auth` dan `role:guru`.
   - **Mitigasi IDOR Ganda:** Diperiksa kepemilikan pengajaran (`$tugas->pengajaran->guru_id === auth()->id()`) DAN relasi integritas berkas terhadap tugas (`$pengumpulan->tugas_id === $tugas->id`). Guru tidak dapat menukar parameter URL untuk mengunduh jawaban dari tugas atau kelas lain.
4. **`siswa.materi.download` (`GET siswa/materi/{materi}/download`):**
   - Dilindungi middleware `auth` dan `role:siswa`.
   - Diperiksa keanggotaan kelas aktif siswa: `$user->kelasAktif` dan `$materi->pengajaran->kelas_id === $kelas->id`. Siswa kelas lain ditolak dengan `abort(403)`.
5. **`siswa.tugas.download-soal` (`GET siswa/tugas/{tugas}/download-soal`):**
   - Dilindungi middleware `auth` dan `role:siswa`.
   - Diperiksa keanggotaan kelas aktif siswa terhadap kelas penugasan. Ditolak dengan `abort(403)` jika bukan kelasnya.
6. **`siswa.tugas.download-jawaban` (`GET siswa/tugas/{tugas}/download-jawaban`):**
   - Dilindungi middleware `auth` dan `role:siswa`.
   - **Eliminasi IDOR:** Rute tidak menerima parameter `pengumpulan_id` dari luar. Query pencarian berkas jawaban dilakukan secara internal berdasarkan `$user->id` (`where('siswa_id', $user->id)`). Siswa tidak memiliki celah untuk mengunduh berkas jawaban siswa lain.
7. **Isolasi Role Admin:**
   - Role Admin dibatasi hanya pada prefix `/admin/*`. Ketika Admin mencoba mengakses URL `/guru/*` atau `/siswa/*`, middleware `role:guru` atau `role:siswa` langsung menolak permintaan dengan `403 Forbidden`. Sesuai kebijakan tata kelola sistem, Admin tidak dapat mengunduh berkas pembelajaran.

---

## 5. AUDIT AKSES LANGSUNG DAN STATUS FILE LEGACY

### 5.1. Pemeriksaan Symlink/Junction `public/storage`
- Berkas `public/storage` berstatus direktori junction (`d----l`) yang mengarah ke target `R:\laragon\www\E-Learning\storage\app\public`.
- Pemeriksaan fisik terhadap isi direktori `storage/app/public` menunjukkan:
  - Subdirektori `materi/` dalam keadaan kosong.
  - Subdirektori `tugas/` dalam keadaan kosong.
  - Tidak ditemukan berkas fisik pembelajaran atau berkas sensitif pengguna di dalam direktori publik.

### 5.2. Sensus Berkas Basis Data Operasional (`elearning`)
Pemeriksaan data pada basis data operasional `elearning`:
- **Tabel `materi`:** 0 baris memiliki `file_path`.
- **Tabel `pengumpulan_tugas`:** 0 baris memiliki `file_jawaban`.
- **Tabel `tugas`:** Ditemukan 5 baris data warisan (*legacy records*) yang memiliki kolom `file_soal` terisi (ID: 1, 9, 17, 31, 41; contoh: `tugas/GTbFA1jx7JIjzXgRpEYxf5ye9u6JnpB2yGodUlFp.pdf`).

### 5.3. Pemilahan Status Berkas Aktual
1. **File Lama yang Terekspos Publik:** **0 Berkas** (Tidak ada berkas fisik di `storage/app/public`). Percobaan akses HTTP langsung ke URL `/storage/...` menghasilkan `404 Not Found`.
2. **File Baru Terlindungi Privat:** **100% Berkas Baru** disimpan di disk `'private'` dan hanya dapat diakses melalui rute download berotorisasi.
3. **File yang Hilang Secara Fisik (Physically Missing):** **5 Berkas Referensi Legacy** pada tabel `tugas`. Berkas fisik PDF tersebut tidak ada di disk publik maupun privat (merupakan data *dummy* hasil seeding awal).
4. **File yang Belum Dapat Diverifikasi:** **0 Berkas**.

### 5.4. Evaluasi Mekanisme Fallback Controller
Pemeriksaan kode pada seluruh controller unduhan memastikan:
- Pemeriksaan otorisasi hak akses dieksekusi **SEBELUM** controller memeriksa keberadaan berkas fisik pada disk privat maupun fallback publik.
- Jika berkas tidak ditemukan di disk `'private'`, controller mencari di disk `'public'`. Jika di kedua disk tidak ditemukan (seperti pada 5 berkas dummy legacy di atas), controller mengembalikan respon ramah pengguna: `back()->with('error', 'Berkas ... tidak ditemukan pada server.')`.
- **Kesimpulan Fallback:** Alur fallback tidak membuka celah bypass otorisasi apa pun.

---

## 6. AUDIT ARTISAN COMMAND: MIGRASI DAN SCANNER

Pemeriksaan statis terhadap kode sumber Artisan commands di `app/Console/Commands/`:

### 6.1. `app/Console/Commands/MigrateFilesToPrivate.php`
- **Safety by Default:** Opsi `--dry-run` aktif secara default kecuali flag `--force` diberikan secara eksplisit.
- **Dry-run Integrity:** Pada mode dry-run, tidak ada operasi tulis ke disk target (`put`), tidak ada penghapusan berkas, dan tidak ada modifikasi data di basis data.
- **Verifikasi Checksum SHA-256:** Perintah membandingkan ukuran berkas dan hash SHA-256 sebelum dan sesudah penyalinan (`hash('sha256', ...)`). Jika hash tidak cocok, berkas target segera dihapus dan dicatat sebagai kegagalan migrasi.
- **Idempotensi & Penanganan Konflik:** Jika berkas target sudah ada di disk privat dengan ukuran dan hash yang sama, perintah menandainya sebagai `SUDAH IDENTIK` tanpa menimpa ulang. Jika hash berbeda, ditandai sebagai `KONFLIK`.
- **Cakupan Soft-deleted:** Menggunakan `Tugas::withTrashed()` sehingga berkas soal dari tugas yang terhapus secara lunak tetap terakomodasi.
- **Non-destruktif:** Perintah tidak menghapus berkas publik secara otomatis, melainkan hanya mendata kandidat berkas aman (`$candidateCleanup`) untuk ditinjau oleh administrator di masa mendatang.

### 6.2. `app/Console/Commands/ScanOrphanFiles.php`
- **Murni Read-Only:** Tidak ada method `delete`, `put`, atau `copy`. Perintah hanya menggunakan method pembacaan (`exists`, `allFiles`, `size`).
- **Cakupan Direktori Menyeluruh:** Memindai direktori `materi` dan `tugas` (secara rekursif mencakup `tugas/jawaban`).
- **Pengecualian Berkas Khusus:** Mengabaikan berkas sistem `.gitignore` agar tidak salah teridentifikasi sebagai berkas yatim.
- **Akurasi & Pencegahan False Positive:** Mengintegrasikan referensi dari `Materi`, `Tugas::withTrashed()`, dan `PengumpulanTugas`. Berkas tugas yang di-soft-delete tidak akan dianggap sebagai berkas yatim.

---

## 7. AUDIT SIKLUS HIDUP BERKAS (FILE LIFECYCLE)

| Alur Siklus Hidup | Mekanisme & Penanganan | Penilaian Risiko |
|---|---|:---:|
| **Upload Baru** | Disimpan langsung ke disk `'private'` dengan nama acak unik (SHA-1 hash). | **AMAN (PASS)** |
| **Penggantian Berkas (Update)** | Berkas baru disimpan ke `'private'`, berkas lama dihapus dari `'private'` atau `'public'`. | **AMAN (PASS)** |
| **Penghapusan Materi (`destroy`)** | Berkas fisik dihapus dari disk, record database dihapus. | **AMAN (PASS)** |
| **Soft Delete Tugas (`destroy`)** | Berkas soal dihapus dari disk, record tugas di-soft-delete (`deleted_at`). Berkas jawaban siswa tetap tersimpan di private storage. | **AMAN (PASS)** |
| **Pengumpulan Ulang Tugas Siswa** | Berkas jawaban lama diganti dan dihapus dari storage secara otomatis sebelum berkas baru disimpan. | **AMAN (PASS)** |
| **Database Cascade Deletion** | Penghapusan induk (`pengajaran`, `kelas`, `user`) via database cascade (`cascadeOnDelete`) menghapus baris tabel tanpa memicu event Eloquent, meninggalkan berkas fisik di storage. | **TERKONTROL (PASS WITH NOTE)** — Berkas fisik yatim dapat dideteksi dan diaudit menggunakan command `files:scan-orphans`. |
| **Pemisahan Antar-Siswa** | Form submission mengunci `siswa_id` ke `auth()->id()`. Pengunduhan jawaban siswa diverifikasi ke ID siswa login. Tidak ada data jawaban yang dapat tertukar antar-siswa. | **AMAN (PASS)** |

---

## 8. HASIL PENGUJIAN REGRESI OTOMATIS

Pengujian menyeluruh dieksekusi menggunakan PHPUnit 10.5.66 dengan basis data terisolasi `elearning_test`:

```bash
php artisan test
```

### Ringkasan Hasil Uji:
- **Total Test Suites:** 17 Test Suites
- **Total Test Cases:** **192 Tests Passed**
- **Total Assertions:** **1077 Assertions**
- **Failed / Error:** **0**
- **Skipped / Incomplete:** **0**
- **Risky:** **0**
- **Durasi Eksekusi:** 17.33 Detik
- **Status Akhir:** **100% PASSING / ALL GREEN**

### Verifikasi Spesifik FileStorageSecurityTest:
- `materi download authorization matrix`: **PASS (0.14s)**
- `tugas soal download authorization matrix`: **PASS (0.13s)**
- `tugas jawaban download authorization matrix`: **PASS (0.15s)**
- `download routes fallback to public disk for legacy files`: **PASS (0.10s)**
- `artisan migrate to private and scan orphans`: **PASS (0.22s)**

---

## 9. KLASIFIKASI TEMUAN BERDASARKAN TINGKAT RISIKO

| Kode Temuan | Deskripsi Temuan | Tingkat Risiko | Status Audit | Catatan Mitigasi |
|---|---|:---:|:---:|---|
| **SEC-MED-03** | Akses publik langsung terhadap berkas jawaban tugas siswa melalui web server. | **Medium** | **PASS (RESOLVED)** | Jawaban siswa kini 100% disimpan pada disk `'private'` dan hanya dapat diunduh melalui rute download dengan otorisasi IDOR ganda. |
| **SEC-LOW-04** | Berkas materi dan soal berpotensi diakses tanpa melalui pengecekan otorisasi controller. | **Low** | **PASS (RESOLVED)** | Disimpan pada disk `'private'`. Accessor model dan Blade views telah dimigrasikan ke rute terproteksi. |
| **SEC-LOW-05** | Penumpukan berkas fisik yatim (*orphaned files*) akibat operasi penghapusan basis data cascade. | **Low** | **PASS WITH NOTE** | Disediakan tooling audit mandiri `files:scan-orphans` untuk memindai berkas yatim secara berkala. |
| **SEC-INF-02** | Accessor `avatar_url` pada model `User` masih menggunakan sintaks `asset('storage/...')`. | **Informational** | **PASS (RESOLVED)** | Dikonfirmasi berstatus *dormant* (tidak ada kolom avatar aktif atau tampilan Blade yang memanggilnya) dan telah diberi dokumentasi penjelas di model. |
| **OBS-LEG-01** | Terdapat 5 referensi `file_soal` pada basis data `elearning` yang berkas fisiknya tidak ditemukan di server. | **Informational** | **PASS WITH NOTE** | Merupakan data *dummy* hasil seeding awal. Controller telah memiliki mekanisme penanganan aman (*graceful error handling*) dengan pesan peringatan tanpa exception error. |

---

## 10. REKOMENDASI PERBAIKAN BERIKUTNYA

1. **Pembersihan Referensi Dummy Legacy (Opsional):**
   Pada tahapan *data hygiene* berikutnya, 5 record `tugas` warisan hasil seeder awal yang tidak memiliki berkas fisik dapat diperbarui nilainya menjadi `NULL` pada kolom `file_soal` agar data basis data selaras dengan kondisi penyimpanan aktual.
2. **Jadwal Pemindaian Rutin (Cron Job):**
   Menjadwalkan eksekusi `php artisan files:scan-orphans` secara periodik melalui Laravel Scheduler (`routes/console.php`) untuk memantau integritas ruang penyimpanan dari berkas tak bertuan.
3. **Pembersihan Berkas Publik Pasca-Migrasi:**
   Setelah masa transisi selesai dan dipastikan tidak ada berkas aktif di disk publik, symlink/junction `public/storage` dapat dinilai kembali apakah masih diperlukan untuk berkas umum di masa depan (misal: template sertifikat publik) atau dapat dinonaktifkan.

---

## 11. KESIMPULAN AKHIR

Audit pasca-commit Step 3.4.2.5 menyimpulkan bahwa implementasi **Private File Storage dan Protected Download Authorization** pada commit [`1586414`](file:///R:/laragon/www/E-Learning) di branch `main` telah **MEMENUHI SELURUH STANDAR KEAMANAN DAN INTEGRITAS SISTEM**.

- Tidak ditemukan celah kebocoran data berkas antar-role ataupun celah IDOR.
- Role Admin terisolasi secara sempurna dari pengunduhan materi akademik.
- Alur fallback legacy terbukti aman dan tidak dapat membypass otorisasi.
- Seluruh 192 pengujian otomatis (1077 assertions) berhasil dengan status 100% Green.

Status akhir evaluasi: **PASS WITH NOTE** (Sistem aman, siap untuk melangkah ke tahap selanjutnya sesuai arahan).
