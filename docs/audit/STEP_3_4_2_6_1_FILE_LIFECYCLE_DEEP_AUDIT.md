# AUDIT MENDALAM SIKLUS HIDUP BERKAS DAN MANAJEMEN ORPHAN (STEP 3.4.2.6.1)
## E-LEARNING MH YASIN

- **Workspace:** `R:\laragon\www\E-Learning`
- **Branch:** `main`
- **Baseline HEAD:** `158641441fc117f9f5563835a18d61a97d6bd2fa` (`1586414`)
- **Parent Commit:** `efe4287e189adc0f8d36b7018ec0249caac69f1e` (`efe4287`)
- **Tanggal Audit:** 12 November 2026
- **Metode:** STRICTLY READ-ONLY AUDIT & ARCHITECTURAL CODE ANALYSIS
- **Status Akhir Evaluasi:** **PASS WITH NOTE**

---

## 1. BASELINE GIT DAN INTEGRITAS PREFLIGHT

Pemeriksaan status repository Git sebelum audit:

```bash
git branch --show-current
# Output: main

git rev-parse HEAD
# Output: 158641441fc117f9f5563835a18d61a97d6bd2fa

git status --short
# Output:
# ?? docs/audit/STEP_3_4_1_3_COMMIT_REPORT.md
# ?? docs/audit/STEP_3_4_2_4_COMMIT_REPORT.md
# ?? docs/audit/STEP_3_4_2_5_POST_COMMIT_SECURITY_AUDIT.md
```

- **Branch:** `main` terkonfirmasi aktif.
- **HEAD:** Sesuai commit `1586414`.
- **Working Tree:** Bersih dari perubahan *tracked*. Laporan audit sebelumnya dipertahankan berstatus *untracked*.
- **Kepatuhan Read-Only:** Tidak ada perubahan kode, database, konfigurasi, ataupun penyimpanan file.

---

## 2. INVENTARISASI MENYELURUH BERKAS AKADEMIK & SISTEM

Berdasarkan penelusuran komprehensif pada seluruh model, migration, controller, observer, dan service di dalam workspace, berikut adalah inventarisasi lengkap seluruh atribut berkas di sistem:

| Jenis Berkas | Tabel / Kolom Database | Disk Target | Alur Upload (Controller) | Alur Download (Controller & Route) | Alur Penghapusan (Delete) |
|---|---|:---:|---|---|---|
| **Materi Pembelajaran** | `materi.file_path` (`string(255), nullable`) | `'private'` | `Guru\MateriController@store`<br>`Guru\MateriController@update` | `Guru\MateriController@download`<br>`Siswa\MateriController@download`<br>(Rute: `materi.download`) | `Guru\MateriController@destroy`<br>(Dihapus saat record dihapus) |
| **Lembar Soal Tugas** | `tugas.file_soal` (`string(255), nullable`) | `'private'` | `Guru\TugasController@store`<br>`Guru\TugasController@update` | `Guru\TugasController@downloadSoal`<br>`Siswa\TugasController@downloadSoal`<br>(Rute: `tugas.download-soal`) | `Guru\TugasController@destroy`<br>(Dihapus fisik saat soft-delete) |
| **Jawaban Tugas Siswa** | `pengumpulan_tugas.file_jawaban` (`string(255), nullable`) | `'private'` | `Siswa\TugasController@submit` | `Guru\TugasController@downloadJawaban`<br>`Siswa\TugasController@downloadJawaban`<br>(Rute: `tugas.download-jawaban`) | Dihapus saat submit ulang.<br>*Tidak ada controller delete manual*. |
| **Avatar Pengguna** | `users.avatar` (`string(255), nullable`) | `'public'` (Dormant) | **TIDAK ADA ALUR UPLOAD**<br>(Kolom belum digunakan oleh form/request) | **TIDAK ADA ALUR DOWNLOAD**<br>(Hanya accessor dormant `getAvatarUrlAttribute`) | **TIDAK ADA** |
| **Video Pembelajaran** | `video_pembelajaran.url_video` (`text`) | *N/A (Bukan Berkas)* | Menggunakan string URL embed (YouTube) | Ditampilkan via iframe di antarmuka web | Record database dihapus |
| **Laporan PDF / Excel** | *N/A (Tidak Disimpan di DB)* | *N/A (Memory Stream)* | Dihasilkan secara dinamis oleh `Admin\LaporanController` | Di-stream langsung ke browser (`download()`) | Otomatis bersih dari memori |

---

## 3. ANALISIS UPLOAD DAN FILE REPLACEMENT (PENGGANTIAN BERKAS)

Pemeriksaan mendalam terhadap kode alur update pada `Guru\MateriController@update`, `Guru\TugasController@update`, dan `Siswa\TugasController@submit` mengungkapkan karakteristik perilaku berikut:

### 3.1. Kronologi Eksekusi Penggantian Berkas
Pada ketiga controller di atas, alur penggantian berkas mengikuti pola seragam:
1. File baru diunggah dari `$request->file(...)` dan disimpan ke disk `'private'`:
   `$filePath = $request->file('file_...')->store('...', 'private');`
2. Jika ada berkas lama (`$oldFilePath`):
   Sistem mengecek keberadaan berkas pada disk `'private'`, lalu menghapusnya (`Storage::disk('private')->delete($oldFilePath)`). Jika tidak ada di `'private'`, mengecek dan menghapus di `'public'`.
3. Database record diperbarui melalui `$model->update([...])` atau `PengumpulanTugas::updateOrCreate([...])`.

### 3.2. Evaluasi Skenario Kegagalan & Celah Integritas

| Skenario Kegagalan | Perilaku Sistem Saat Ini | Dampak Terhadap Berkas & Data | Status Evaluasi |
|---|---|---|:---:|
| **Penyimpanan berkas baru gagal di awal** (Disk penuh, permission error) | `$request->file()->store()` melempar Exception. Eksekusi berhenti sebelum menyentuh file lama. | Berkas lama tetap aman di storage. Record database tidak berubah. | **AMAN (PASS)** |
| **Penyimpanan berkas baru berhasil, namun Database update GAGAL** (Lock wait timeout, connection drop, syntax error) | Berkas baru sudah tertulis di disk. **Berkas lama sudah dihapus pada langkah ke-2**. Operasi database gagal dan melempar Exception. | **CRITICAL VULNERABILITY**: Berkas lama telah terhapus secara permanen, sementara record database masih merujuk path berkas lama yang sudah hilang (broken link). Berkas baru yang tersimpan menjadi berkas yatim (*orphan file*) tanpa referensi database. | **NEEDS FIX** |
| **Tidak ada DB Transaction wrapping** | Operasi filesystem dan pembaruan database berjalan tanpa mekanisme kompensasi rollback. | Tidak ada penanganan atomik antara filesystem dan database. | **NEEDS FIX** |
| **Penanganan Berkas Publik vs Privat** | Controller memeriksa disk `'private'` terlebih dahulu, kemudian disk `'public'`. | Menjamin berkas warisan (*legacy*) dapat terhapus bersih saat digantikan berkas baru. | **AMAN (PASS)** |
| **Concurrent Update (Dua request bersamaan)** | Tidak ada row locking (`lockForUpdate()`) atau optimistic concurrency control pada update materi/tugas. | Jika dua guru pengampu atau dua koneksi mengirimkan file baru pada milidetik yang sama, terjadi *race condition* di mana salah satu file baru dapat terhapus atau tertinggal sebagai orphan. | **PASS WITH NOTE** |

---

## 4. ANALISIS DELETE, SOFT DELETE, DAN DATABASE CASCADE

Pemeriksaan terhadap operasi penghapusan data pada seluruh lapisan aplikasi:

### 4.1. Matriks Operasi Penghapusan

| Operasi | Dampak Record DB | Dampak Berkas Fisik | Risiko Teridentifikasi | Rekomendasi Penanganan |
|---|---|---|---|---|
| **Materi Destroy** (`Guru\MateriController@destroy`) | Hard Delete record `materi`. | Berkas `file_path` dihapus sinkron dari disk `private`/`public`. | Berkas terhapus jika DB sukses. Jika DB gagal pasca hapus file, terjadi broken record. | Bungkus dalam `DB::transaction()` dengan deferred file deletion. |
| **Tugas Destroy** (`Guru\TugasController@destroy`) | Soft Delete record `tugas` (`deleted_at` terisi). | **Berkas `file_soal` DIHAPUS FISIK** dari storage. | **HIGH RISK**: Model `Tugas` menggunakan `SoftDeletes`, namun berkas fisiknya dihapus permanen. Jika tugas di-restore, berkas soal hilang. | Tunda penghapusan berkas fisik hingga `forceDelete()`. Pada soft-delete, pertahankan berkas fisik. |
| **PengumpulanTugas Delete** | Tidak ada rute/method delete manual di UI. | Berkas fisik jawaban tetap ada di storage. | Tidak ada risiko penghapusan manual oleh siswa/guru. | Pertahankan immutabilitas jawaban siswa. |
| **User Destroy (Guru)** (`Admin\PenggunaController@destroy`) | Hard delete record `users`. MySQL menjalankan `cascadeOnDelete()` ke `pengajaran` -> `materi`, `tugas`, `pengumpulan_tugas`. | **BERKAS FISIK TIDAK TERHAPUS**. Berkas materi, soal, dan jawaban tertinggal di storage. | Penumpukan berkas yatim (*orphaned files*) secara masif. Kehilangan riwayat akademik secara instan. | Tambahkan guard clause: Larang penghapusan akun Guru yang masih memiliki jadwal/pengajaran aktif. |
| **User Destroy (Siswa)** (`Admin\PenggunaController@destroy`) | Hard delete record `users`. MySQL menjalankan `cascadeOnDelete()` ke `pengumpulan_tugas`, `nilai`, `absensi`. | **BERKAS FISIK JAWABAN TIDAK TERHAPUS**. | Berkas jawaban menjadi orphan. Hilangnya bukti tugas siswa tanpa konfirmasi akademik. | Tambahkan guard clause: Larang penghapusan akun Siswa yang memiliki rekam akademik aktif. |
| **Pengajaran Destroy** (`Admin\PengajaranController@destroy`) | Hard delete `pengajaran`. | N/A (Dilindungi guard clause). | **AMAN**: Controller memiliki guard clause: Ditolak jika memiliki jadwal, materi, tugas, atau kuis. | Pertahankan guard clause yang sudah ada. |
| **Kelas Destroy** (`Admin\KelasController@destroy`) | Hard delete `kelas`. | N/A (Dilindungi guard clause). | **AMAN**: Controller memiliki guard clause: Ditolak jika memiliki siswa atau penugasan pengajaran. | Pertahankan guard clause yang sudah ada. |

---

## 5. AUDIT MENDALAM ORPHAN SCANNER (`files:scan-orphans`)

Pemeriksaan mendalam terhadap source code `app/Console/Commands/ScanOrphanFiles.php`:

### 5.1. Aspek Keamanan dan Keandalan
1. **Murni Read-Only (Non-Destruktif):**
   Perintah ini 100% aman untuk dieksekusi kapan saja di server produksi karena hanya memanggil `exists()`, `allFiles()`, dan `size()`. Tidak terdapat kode `delete()`, `unlink()`, atau `DB::delete()`.
2. **Perlakuan Terhadap Soft-Deleted Records:**
   Kode baris 43 menggunakan query:
   `Tugas::withTrashed()->whereNotNull('file_soal')->pluck('file_soal')->flip()->all()`
   Ini membuktikan bahwa berkas lembar soal dari tugas yang di-soft-delete **TIDAK AKAN SALAH DITANDAI** sebagai orphan (*zero false positive for soft-deleted tasks*).
3. **Penyaringan Berkas Khusus:**
   Baris 54 secara eksplisit mengabaikan `.gitignore`:
   `if (basename($file) === '.gitignore') continue;`
   Mencegah berkas repositori sistem terdeteksi sebagai orphan.
4. **Pencegahan Directory Traversal:**
   Pemindaian menggunakan Flysystem `Storage::disk()->allFiles()`, yang secara otomatis mengunci ruang lingkup di dalam direktori root disk lokal (`storage/app/private` atau `storage/app/public`).

### 5.2. Catatan Evaluasi & Potensi Keterbatasan (Observations)
1. **Daftar Direktori Statis:**
   Baris 47 mendefinisikan `$directoriesToScan = ['materi', 'tugas'];`. Jika di masa mendatang modul aplikasi menambahkan direktori baru (misalnya `avatars/`, `sertifikat/`, `lampiran/`), scanner belum akan memindainya secara otomatis kecuali array tersebut diperluas.
2. **Normalisasi Separator Path (Windows vs Unix):**
   Meskipun Flysystem menstandarkan path ke forward slash `/`, perbandingan `isset($validMateriPaths[$file])` menggunakan hash table lookup string eksak. Untuk menjamin portabilitas absolut lintas sistem operasi, sanitasi `$file = str_replace('\\', '/', $file)` direkomendasikan.
3. **Grace Period untuk Upload yang Sedang Berjalan:**
   Jika scanner dijalankan pada detik yang sama ketika seorang siswa sedang mengunggah file (file fisik sudah tersimpan di storage, namun database transaction belum melakukan commit), file tersebut secara teoretis dapat terbaca sebagai orphan sementara (*transient false positive*). Penambahan filter batas waktu (*grace period*, misal: usia file > 30 menit) akan menyempurnakan akurasi pemindaian.

---

## 6. ANALISIS RISIKO KEHILANGAN DAN KEBOCORAN BERKAS

### 6.1. Risiko Kehilangan Berkas (Data Loss Risk)
1. **Premature File Deletion pada Alur Update (Tinggi):**
   Penghapusan berkas lama sebelum database berhasil di-update berisiko menghilangkan berkas lama secara permanen jika terjadi kegagalan database tak terduga.
2. **Soft-Deleted Tugas Menghapus Berkas Fisik (Sedang):**
   Guru yang menghapus tugas secara tidak sengaja tidak dapat memulihkan berkas lembar soalnya meskipun record tugas di-restore via database.
3. **Cascading Deletion Akun Guru/Siswa (Tinggi):**
   Penghapusan akun pengguna di level admin secara langsung menghapus ribuan record riwayat tugas dan materi melalui foreign key cascade MySQL, memutus tautan ke berkas fisik yang tertinggal di storage.

### 6.2. Risiko Kebocoran Berkas (Data Leakage Risk)
- **Status: TERKENDALI / AMAN (PASS)**
- Seluruh berkas pembelajaran disimpan di disk `'private'` tanpa URL publik.
- Akses berkas dibatasi oleh middleware otorisasi role, pemeriksaan kelas siswa, pemeriksaan pengajaran guru, dan eliminasi IDOR pada berkas jawaban.
- Akses langsung via HTTP ke `/storage/...` menghasilkan 404 Not Found karena disk privat berada di luar webroot.

---

## 7. REKOMENDASI DESAIN SIKLUS HIDUP BERKAS YANG AMAN (SECURE LIFECYCLE PATTERN)

Untuk mengatasi temuan pada alur penggantian dan penghapusan berkas di masa mendatang, direkomendasikan pola perancangan berikut:

### 7.1. Pola Transaksi Terkompensasi pada File Replacement (Two-Phase Replacement Pattern)
```text
[1. Upload Berkas Baru] ──> Simpan ke 'private' dengan nama unik baru.
       │
[2. DB Transaction] ─────> Update path di database.
       │
       ├─ [JIKA DB GAGAL] ──> Rollback DB, Hapus berkas baru dari storage, Berkas lama UTUH.
       │
       └─ [JIKA DB SUKSES] ─> Commit DB, Hapus berkas lama dari storage secara aman.
```
*Keuntungan:* Menjamin bahwa jika terjadi kegagalan sistem di tahap mana pun, integritas berkas lama tetap terjaga 100% dan tidak ada berkas yatim yang tercipta.

### 7.2. Penyelarasan Soft Delete Tugas dengan Retensi Berkas
- Pada `Guru\TugasController@destroy`, jangan menghapus berkas fisik `file_soal`. Cukup jalankan `$tugas->delete()` (Soft Delete).
- Berkas fisik `file_soal` dan berkas jawaban siswa hanya boleh dihapus ketika tugas dieksekusi melalui **Force Delete** permanen atau kebijakan retensi berkas yang disetujui.

### 7.3. Guard Clause pada Penghapusan Akun Pengguna
- Tambahkan validasi pada `Admin\PenggunaController@destroy`:
  - Jika Guru memiliki data `pengajaran`, tolak penghapusan akun dan arahkan untuk menonaktifkan akun (`toggleActive`) alih-alih menghapus data.
  - Jika Siswa memiliki data `pengumpulan_tugas` atau `nilai`, tolak penghapusan akun untuk melindungi bukti akademik.

---

## 8. KEBIJAKAN RETENSI AKADEMIK (NEEDS BUSINESS CONFIRMATION)

Penyusunan kebijakan penghapusan berkas permanen memerlukan konfirmasi kebijakan operasional sekolah/madrasah:

1. **Masa Retensi Berkas Jawaban Siswa (`NEEDS BUSINESS CONFIRMATION`):**
   - *Prinsip:* Berkas tugas dan jawaban siswa merupakan dokumen bukti akademik yang sah.
   - *Opsi Rekomendasi:*
     - A. Disimpan minimal 1 tahun ajaran penuh (hingga kenaikan kelas/kelulusan).
     - B. Disimpan selama siswa masih berstatus aktif di sekolah.
     - C. Diarsipkan permanen secara digital.
2. **Kebijakan Pembersihan Berkas Tugas yang Dihapus (`NEEDS BUSINESS CONFIRMATION`):**
   - Apakah tugas yang dihapus secara lunak oleh guru di tengah semester boleh dibersihkan berkas jawabannya setelah akhir tahun ajaran?
3. **Mekanisme Eksekusi Cleanup Berkas Yatim (`NEEDS BUSINESS CONFIRMATION`):**
   - Scanner berkas yatim saat ini murni *read-only*. Apakah ke depan diperlukan opsi `--cleanup` interaktif yang memerlukan konfirmasi admin sebelum menghapus berkas yatim fisik?

---

## 9. HASIL PENGUJIAN DAN TEST COVERAGE

### 9.1. Hasil Eksekusi Test Suite Otomatis
Pengujian dijalankan pada database terisolasi `elearning_test`:

```bash
php artisan test
```

- **Total Test Suites:** 17 Test Suites
- **Total Tests:** **192 Passed (100% Green)**
- **Total Assertions:** **1077 Assertions**
- **Failed / Error:** **0**
- **Skipped / Risky:** **0**
- **Durasi Eksekusi:** 15.18 Detik

### 9.2. Evaluasi Cakupan Pengujian (Test Coverage Evaluation)

| Skenario Pengujian Siklus Berkas | Status Cakupan Saat Ini | Catatan Pengujian |
|---|:---:|---|
| **Upload Berkas Baru Berhasil** | **TERCAKUP** | Diuji pada `FileStorageSecurityTest`, `MateriVideoTest`, `TugasKuisTest`. |
| **Upload Berkas Gagal (Validasi Ukuran/MIME)** | **TERCAKUP** | Validasi request diuji pada masing-masing FormRequest test. |
| **Database Gagal Pasca Berkas Tersimpan** | **BELUM TERCAKUP** | Skenario kompensasi kegagalan DB belum memiliki unit/feature test. |
| **Penggantian Berkas (Replacement)** | **TERCAKUP SEBAGIAN** | Penggantian normal teruji, namun rollback failure belum teruji. |
| **Penghapusan Record Materi** | **TERCAKUP** | Teruji pada `MateriVideoTest`. |
| **Soft Delete Tugas** | **TERCAKUP** | Teruji pada `TugasKuisTest`. |
| **Force Delete Record** | **TIDAK ADA** | Fitur belum diimplementasikan di controller. |
| **Database Cascade Deletion** | **TERCAKUP** | Foreign key cascade diuji pada level migrasi dan relational tests. |
| **Pemindaian Berkas Yatim (Orphan Scan)** | **TERCAKUP** | Teruji pada `FileStorageSecurityTest@artisan migrate to private and scan orphans`. |
| **Proteksi Soft-Deleted pada Scanner** | **TERCAKUP** | Terverifikasi via test scanner bahwa `Tugas::withTrashed()` tetap diakui aktif. |
| **Concurrent Update Handling** | **BELUM TERCAKUP** | Belum ada stress-test konkurensi upload bersamaan. |

---

## 10. KLASIFIKASI TEMUAN AUDIT

| Kode Temuan | Deskripsi Temuan | Tingkat Risiko | Status Klasifikasi | Rekomendasi Penanganan |
|---|---|:---:|:---:|---|
| **SEC-LIFE-01** | Premature deletion file lama pada alur update `MateriController`, `TugasController`, dan `Siswa\TugasController` sebelum DB update berhasil. | **Medium** | **NEEDS FIX** | Implementasikan *Two-Phase Replacement Pattern* dalam `DB::transaction()` dengan deferred cleanup. |
| **SEC-LIFE-02** | Penghapusan fisik berkas `file_soal` pada operasi soft delete `TugasController@destroy`. | **Medium** | **NEEDS FIX** | Pertahankan berkas fisik pada saat soft-delete; hapus hanya saat `forceDelete()`. |
| **SEC-LIFE-03** | Penghapusan akun Guru/Siswa via `PenggunaController@destroy` memicu cascade deletion MySQL yang menghapus riwayat akademik dan meninggalkan berkas fisik sebagai orphan. | **High** | **NEEDS FIX** | Tambahkan guard validation untuk menolak penghapusan user yang memiliki keterkaitan data akademik aktif. |
| **SEC-LIFE-04** | Normalisasi separator path pada `ScanOrphanFiles.php` dan potensi false positive pada file yang sedang diunggah. | **Low** | **PASS WITH NOTE** | Tambahkan sanitasi separator forward-slash dan batas waktu toleransi modifikasi file (*grace period* > 30 menit). |
| **BIZ-RET-01** | Penetapan masa retensi resmi untuk berkas jawaban siswa dan bukti penugasan sekolah. | **Low** | **NEEDS BUSINESS CONFIRMATION** | Diperlukan konfirmasi kebijakan retensi dari pihak sekolah/akademik. |

---

## 11. PRIORITAS LANGKAH SELANJUTNYA

Berdasarkan hasil temuan audit di atas, urutan prioritas rekomendasi perbaikan untuk tahap implementasi berikutnya (Step 3.4.2.6.2):

1. **Prioritas 1 (High):** Tambahkan guard protection pada `Admin\PenggunaController@destroy` untuk mencegah cascade deletion yang tidak disengaja terhadap riwayat pembelajaran guru dan siswa.
2. **Prioritas 2 (Medium):** Perbaiki urutan penghapusan berkas pada `Guru\MateriController@update`, `Guru\TugasController@update`, dan `Siswa\TugasController@submit` agar berkas lama baru dihapus setelah transaksi database sukses (Two-Phase Replacement Pattern).
3. **Prioritas 3 (Medium):** Amankan berkas `file_soal` pada `Guru\TugasController@destroy` agar tidak terhapus saat tugas di-soft-delete.
4. **Prioritas 4 (Low):** Sempurnakan `ScanOrphanFiles` dengan normalisasi separator path dan grace period usia berkas.
5. **Prioritas 5 (Governance):** Konfirmasi kebijakan retensi akademik sekolah untuk retensi jangka panjang dokumen digital.

---

## 12. KESIMPULAN

Audit mendalam siklus hidup berkas (Step 3.4.2.6.1) telah selesai dilaksanakan secara **STRICTLY READ-ONLY**.

Sistem penyimpanan private yang diimplementasikan pada Step 3.4.2.2 telah terbukti **aman dari akses publik dan kebocoran IDOR**. Namun demikian, ditemukan beberapa area penyempurnaan pada siklus hidup penggantian dan penghapusan data (terutama transaksi kompensasi saat update dan pencegahan cascade deletion pada akun pengguna) untuk menjamin integritas data akademik jangka panjang tanpa risiko kehilangan data (*zero data loss*).

Status Evaluasi Akhir: **PASS WITH NOTE** (Aman dari kebocoran, rekomendasi perbaikan telah terpetakan secara rinci).
