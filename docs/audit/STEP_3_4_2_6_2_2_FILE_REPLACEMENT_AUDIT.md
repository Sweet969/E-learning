# LAPORAN AUDIT SIKLUS PENGGANTIAN BERKAS (STEP 3.4.2.6.2.2)
## SAFE FILE REPLACEMENT & CONCURRENCY AUDIT
### E-Learning MH Yasin

- **Workspace:** `R:\laragon\www\E-Learning`
- **Branch:** `main`
- **Baseline HEAD:** `158641441fc117f9f5563835a18d61a97d6bd2fa` (`1586414`)
- **Tanggal Audit:** 12 November 2026
- **Metode:** STRICTLY READ-ONLY ARCHITECTURAL & CODE AUDIT
- **Status Akhir Evaluasi:** **NEEDS IMPLEMENTATION**

---

## 1. EXECUTIVE SUMMARY

Audit mendalam terhadap alur penggantian berkas (*file replacement*) pada tiga controller utama (`Guru\MateriController`, `Guru\TugasController`, dan `Siswa\TugasController`) menyimpulkan bahwa **alur penggantian berkas saat ini memiliki kerentanan kehilangan data (*data loss risk*) dan potensi timbulnya berkas yatim (*orphan files*)** pada skenario kegagalan jaringan atau database.

### Inti Temuan:
1. **Premature Old File Deletion:** Pada ketiga controller, berkas fisik lama dihapus dari storage **sebelum** operasi pembaruan database berhasil dilakukan.
2. **Ketiadaan Transaksi Terkompensasi (*No Compensating Transaction*):** Tidak ada blok `DB::transaction()` yang mengikat operasi filesystem dan database. Jika pembaruan database melempar exception (misal: deadlock, timeout, query error), berkas lama telah terlanjur terhapus permanen dari storage, sementara record database tetap merujuk ke path berkas lama yang sudah hilang (*broken link*). Di sisi lain, berkas baru yang telah tersimpan di disk menjadi berkas yatim (*orphan*) tanpa referensi database.
3. **Ketiadaan Row Locking:** Tidak ada penguncian baris (`lockForUpdate()`) saat proses penggantian berkas. Hal ini membuka celah *race condition* jika dua permintaan pembaruan terjadi secara bersamaan (misal: *double-click submit* oleh siswa atau *concurrent update* oleh guru).
4. **Status Evaluasi:** **NEEDS IMPLEMENTATION** — Diperlukan penerapan pola *Two-Phase Replacement with Compensating Rollback* pada tahap implementasi berikutnya.

---

## 2. PREFLIGHT GIT DAN KONDISI WORKING TREE

Pemeriksaan status repositori Git sebelum audit:

```bash
git branch --show-current
# Output: main

git rev-parse HEAD
# Output: 158641441fc117f9f5563835a18d61a97d6bd2fa

git log -1 --oneline
# Output: 1586414 security: implement private file storage and protected downloads (step 3.4.2.2)

git status --short
# Output:
#  M app/Http/Controllers/Admin/PenggunaController.php
#  M app/Models/User.php
# ?? docs/audit/STEP_3_4_1_3_COMMIT_REPORT.md
# ?? docs/audit/STEP_3_4_2_4_COMMIT_REPORT.md
# ?? docs/audit/STEP_3_4_2_5_POST_COMMIT_SECURITY_AUDIT.md
# ?? docs/audit/STEP_3_4_2_6_1_FILE_LIFECYCLE_DEEP_AUDIT.md
# ?? docs/audit/STEP_3_4_2_6_2_1_CORRECTIVE_FIX_REPORT.md
# ?? docs/audit/STEP_3_4_2_6_2_1_CORRECTIVE_REVIEW.md
# ?? docs/audit/STEP_3_4_2_6_2_1_IMPLEMENTATION_REPORT.md
# ?? tests/Feature/UserDeletionProtectionTest.php
```

- **Branch:** `main` aktif.
- **HEAD:** Sesuai baseline commit `1586414`.
- **Working Tree:** Perubahan implementasi dan verifikasi korektif Step 3.4.2.6.2.1 dipertahankan secara utuh tanpa modifikasi atau reset.
- **Kepatuhan Read-Only:** Tidak ada file kode, konfigurasi, atau basis data yang diubah selama proses audit ini.

---

## 3. PETA ALUR PENGGANTIAN BERKAS AKTUAL

Audit mendalam terhadap kode sumber aktual pada ketiga controller:

```
[Request Input] ──> [1. Simpan Berkas Baru di Disk] ──> [2. Hapus Berkas Lama di Disk] ──> [3. Update DB Record]
                                                                      ▲                                │
                                                                      │                                ▼
                                                     (BAHAYA: Berkas lama hilang)      (JIKA GAGAL: Broken Link!)
```

### 3.1. `Guru\MateriController@update`
- **Lokasi Berkas:** [`app/Http/Controllers/Guru/MateriController.php`](file:///R:/laragon/www/E-Learning/app/Http/Controllers/Guru/MateriController.php#L86-L116)
- **Atribut:** `materi.file_path`
- **Urutan Kode Aktual:**
  - Baris 88-90: Otorisasi guru pengampu (`$materi->pengajaran->guru_id !== auth()->id()`).
  - Baris 92: Pengambilan path lama: `$filePath = $materi->file_path;`.
  - Baris 93-95: Penyimpanan berkas baru:
    `$filePath = $request->file('file_materi')->store('materi', 'private');`.
  - Baris 97-103: **PENGHAPUSAN PREMATUR BERKAS LAMA:**
    ```php
    if ($oldFilePath) {
        if (Storage::disk('private')->exists($oldFilePath)) {
            Storage::disk('private')->delete($oldFilePath);
        } elseif (Storage::disk('public')->exists($oldFilePath)) {
            Storage::disk('public')->delete($oldFilePath);
        }
    }
    ```
  - Baris 106-112: Pembaruan database: `$materi->update([... 'file_path' => $filePath ...]);`.
  - Baris 114: Redirect sukses.

### 3.2. `Guru\TugasController@update`
- **Lokasi Berkas:** [`app/Http/Controllers/Guru/TugasController.php`](file:///R:/laragon/www/E-Learning/app/Http/Controllers/Guru/TugasController.php#L91-L122)
- **Atribut:** `tugas.file_soal`
- **Urutan Kode Aktual:**
  - Baris 93-95: Otorisasi guru pengampu (`$tugas->pengajaran->guru_id !== auth()->id()`).
  - Baris 97: Pengambilan path lama: `$filePath = $tugas->file_soal;`.
  - Baris 98-100: Penyimpanan berkas baru:
    `$filePath = $request->file('file_soal')->store('tugas', 'private');`.
  - Baris 102-108: **PENGHAPUSAN PREMATUR BERKAS LAMA:**
    ```php
    if ($oldPath) {
        if (Storage::disk('private')->exists($oldPath)) {
            Storage::disk('private')->delete($oldPath);
        } elseif (Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }
    }
    ```
  - Baris 111-118: Pembaruan database: `$tugas->update([... 'file_soal' => $filePath ...]);`.
  - Baris 120: Redirect sukses.

### 3.3. `Siswa\TugasController@submit`
- **Lokasi Berkas:** [`app/Http/Controllers/Siswa/TugasController.php`](file:///R:/laragon/www/E-Learning/app/Http/Controllers/Siswa/TugasController.php#L70-L130)
- **Atribut:** `pengumpulan_tugas.file_jawaban`
- **Urutan Kode Aktual:**
  - Baris 75-77: Otorisasi keanggotaan kelas siswa.
  - Baris 79-81: Validasi batas waktu tugas (`$tugas->isTerlambat()`).
  - Baris 83-85: Pencarian record pengumpulan yang sudah ada.
  - Baris 88-90: Validasi status penilaian (`$pengumpulan && $pengumpulan->sudahDinilai()`).
  - Baris 92: Pengambilan path lama: `$filePath = $pengumpulan?->file_jawaban;`.
  - Baris 97-99: Penyimpanan berkas baru:
    `$filePath = $request->file('file_jawaban')->store('tugas/jawaban', 'private');`.
  - Baris 101-107: **PENGHAPUSAN PREMATUR BERKAS LAMA:**
    ```php
    if ($oldFilePath) {
        if (Storage::disk('private')->exists($oldFilePath)) {
            Storage::disk('private')->delete($oldFilePath);
        } elseif (Storage::disk('public')->exists($oldFilePath)) {
            Storage::disk('public')->delete($oldFilePath);
        }
    }
    ```
  - Baris 115-126: Pembaruan/pembuatan database via `PengumpulanTugas::updateOrCreate(...)`.
  - Baris 128: Redirect sukses.

---

## 4. TEMUAN BERDASARKAN TINGKAT RISIKO

| Kode Temuan | Deskripsi Kerentanan | Lokasi Kode | Tingkat Risiko | Konsekuensi Faktual |
|---|---|---|:---:|---|
| **SEC-REP-01** | **Premature File Deletion:** Berkas lama dihapus sebelum database berhasil di-commit. | `MateriController:98-102`<br>`Guru\TugasController:103-107`<br>`Siswa\TugasController:102-106` | **High** | Jika pembaruan database gagal, berkas lama hilang permanen dan record database merujuk ke file yang tidak ada (*broken record*). |
| **SEC-REP-02** | **Ketiadaan Compensating Rollback:** Berkas baru tidak dibersihkan jika operasi database gagal. | `MateriController:106`<br>`Guru\TugasController:111`<br>`Siswa\TugasController:115` | **Medium** | Berkas baru yang sudah tertulis di disk private tertinggal sebagai berkas yatim (*orphan file*) yang menghabiskan kapasitas disk. |
| **SEC-REP-03** | **Ketiadaan DB Transaction:** Operasi filesystem dan database tidak diikat dalam satu transaksi atomik. | Ketiga controller | **Medium** | Tidak ada mekanisme pemulihan status konsisten saat terjadi gangguan jaringan atau deadlock basis data. |
| **SEC-REP-04** | **Ketiadaan Row Locking (Race Condition):** Tidak ada penguncian baris (`lockForUpdate()`) pada record yang sedang diganti berkasnya. | `MateriController:86`<br>`Guru\TugasController:91`<br>`Siswa\TugasController:83` | **Medium** | Jika dua request submit/update dikirim bersamaan, salah satu file baru dapat tertimpa atau terhapus secara salah (*double submission anomaly*). |
| **SEC-REP-05** | **Race Condition Penilaian vs Pengumpulan Siswa:** Status `sudahDinilai()` diperiksa sebelum berkas disimpan, tanpa row lock. | `Siswa\TugasController:88-90` | **Low** | Guru dapat menilai tugas pada detik yang sama siswa mengunggah penggantian jawaban, memicu inkonsistensi nilai terhadap berkas jawaban baru. |

---

## 5. ANALISIS TRANSAKSI DAN KONKURENSI

1. **Status Transaksi Basis Data Saat Ini:**
   - Tidak ada satu pun dari ketiga controller yang menggunakan `DB::transaction()`.
   - Seluruh query Eloquent (`update()` dan `updateOrCreate()`) berjalan dalam mode *implicit auto-commit* per query tunggal.
2. **Analisis Konkurensi pada Siswa (`PengumpulanTugas`):**
   - Siswa sering kali melakukan *double-click* pada tombol kirim atau mengirim jawaban dari dua perangkat berbeda sebelum batas waktu berakhir.
   - Tanpa transaksi dan row lock, Request 1 dan Request 2 akan membaca `$filePath` yang sama secara paralel. Keduanya akan menyimpan file baru ke disk privat (`file_1.pdf` dan `file_2.pdf`). Request 1 menghapus file lama dan mengupdate database ke `file_1.pdf`. Beberapa milidetik kemudian, Request 2 menghapus `file_1.pdf` (karena membaca path database hasil Request 1) dan mengupdate database ke `file_2.pdf`, atau terjadi tabrakan indeks unik `pengumpulan_tugas_unique` yang melempar SQL error tanpa membersihkan file fisik.
3. **Analisis Konkurensi pada Guru (`Materi` & `Tugas`):**
   - Meskipun probabilitas konkurensi guru lebih rendah daripada siswa, ketiadaan row lock memungkinkan guru yang membuka tab ganda tidak sengaja mengunggah revisi dokumen yang saling menimpa secara tidak konsisten.

---

## 6. ANALISIS KOMPATIBILITAS LEGACY STORAGE (PUBLIC VS PRIVATE)

1. **Mekanisme Pengecekan Dua Arah (Dual-Disk Cleanup):**
   - Ketiga controller telah mengimplementasikan pengecekan bertingkat:
     ```php
     if (Storage::disk('private')->exists($oldPath)) {
         Storage::disk('private')->delete($oldPath);
     } elseif (Storage::disk('public')->exists($oldPath)) {
         Storage::disk('public')->delete($oldPath);
     }
     ```
   - **Evaluasi Keamanan:** Pola ini **SUDAH TEPAT** dan kompatibel ke belakang (*backward compatible*). Berkas warisan dari era public storage (Step 3.4.2.1) dapat terhapus dari disk `public` ketika pengguna mengunggah berkas pengganti ke disk `private`.
2. **Validasi dan Integritas Path:**
   - Path berkas lama (`$oldFilePath`) diperoleh langsung dari atribut model database (`$materi->file_path`, `$tugas->file_soal`, `$pengumpulan->file_jawaban`), **bukan dari input request pengguna**.
   - Hal ini mencegah serangan *Directory Traversal* (`../../`) karena input tidak dapat dimanipulasi dari luar.
   - Pustaka Flysystem lokal juga membatasi ruang lingkup eksekusi hanya di dalam root disk masing-masing (`storage/app/private` dan `storage/app/public`).

---

## 7. MATRIKS CAKUPAN PENGUJIAN (TEST COVERAGE MATRIX)

Evaluasi terhadap ketersediaan automated test pada repositori saat ini:

| No | Skenario Pengujian Penggantian Berkas | Status Pengujian | Keterangan Evaluasi |
|:---:|---|:---:|---|
| 1 | Upload berkas baru berhasil | **SUDAH DIUJI** | Diuji pada `FileStorageSecurityTest`, `MateriVideoTest`, `TugasKuisTest`. |
| 2 | Penggantian berkas berhasil (happy path) | **SUDAH DIUJI** | Diuji pada `MateriVideoTest` dan `TugasKuisTest`. |
| 3 | Penggantian berkas saat berkas lama fisik tidak ada | **SUDAH DIUJI (SEBAGIAN)** | Diuji pada download handler fallback, namun belum diuji spesifik pada update handler. |
| 4 | Request update tanpa menyertakan berkas pengganti (metadata only) | **SUDAH DIUJI** | Teruji pada form edit tanpa upload file baru (path lama tetap dipertahankan). |
| 5 | Penyimpanan berkas baru gagal di awal (disk full/permission exception) | **BELUM DIUJI** | Belum ada unit test dengan mocking Storage failure pada upload. |
| 6 | Perubahan database GAGAL setelah berkas baru berhasil disimpan | **BELUM DIUJI** | **Kritis:** Belum ada test yang memverifikasi kompensasi penghapusan berkas baru dan perlindungan berkas lama. |
| 7 | Penghapusan berkas lama GAGAL setelah database berhasil diperbarui | **BELUM DIUJI** | Belum ada test yang memverifikasi isolasi kegagalan delete file lama. |
| 8 | Dua request penggantian berkas bersamaan pada record yang sama | **BELUM DIUJI** | Belum ada pengujian simulasi konkurensi (race condition). |
| 9 | Penggantian berkas warisan (*legacy*) dari public storage | **BELUM DIUJI** | Belum ada test eksplisit yang memverifikasi berkas lama di disk `public` terhapus saat file baru disimpan di `private`. |

---

## 8. EVALUASI RANCANGAN PERBAIKAN: TWO-PHASE REPLACEMENT PATTERN

Rancangan perbaikan yang dievaluasi mengadopsi pola **Two-Phase Replacement with Compensating Rollback**:

```
[1. Upload File Baru] ──> Simpan ke 'private' dengan nama acak unik.
       │
[2. DB Transaction] ────> Buka transaksi database.
       │                  ├─ Kunci baris record dengan lockForUpdate().
       │                  ├─ Baca path lama secara aman dari record terkunci.
       │                  └─ Perbarui path record ke berkas baru.
       │
       ├─ [JIKA DB GAGAL] ──> ROLLBACK DB.
       │                      └─ Kompensasi: Hapus file baru dari 'private'.
       │                      └─ Berkas lama TETAP UTUH di storage.
       │
       └─ [JIKA DB SUKSES] ─> COMMIT DB.
                              └─ Hapus berkas lama dari 'private' / 'public'.
                              └─ Jika hapus berkas lama gagal, report() error,
                                 jangan batalkan respon (orphan scanner akan melacak).
```

### Evaluasi Per Controller:

#### A. Pada `Guru\MateriController@update`
- **Karakteristik:** Record `materi` tunggal.
- **Penerapan:** Mengunci `$materi` via `Materi::where('id', $materi->id)->lockForUpdate()->first()`.
- **Kompensasi:** Jika update database gagal, berkas baru dihapus seketika, berkas lama tetap utuh.
- **Pembersihan Berkas Lama:** Dilakukan **setelah** `DB::transaction()` berhasil committed.

#### B. Pada `Guru\TugasController@update`
- **Karakteristik:** Record `tugas` tunggal.
- **Penerapan:** Mengunci `$tugas` via `Tugas::where('id', $tugas->id)->lockForUpdate()->first()`.
- **Kompensasi:** Jika update database gagal, berkas soal baru dihapus, lembar soal lama tetap utuh.

#### C. Pada `Siswa\TugasController@submit`
- **Karakteristik:** Operasi `updateOrCreate` pada tabel pivot `pengumpulan_tugas`.
- **Penerapan:**
  - Kunci baris tugas untuk validasi status dan tenggat waktu.
  - Cari dan kunci record `PengumpulanTugas` siswa: `PengumpulanTugas::where('tugas_id', $tugas->id)->where('siswa_id', $user->id)->lockForUpdate()->first()`.
  - Validasi ulang `$pengumpulan->sudahDinilai()` di dalam lock untuk mencegah tabrakan dengan penilaian guru.
  - Jalankan `updateOrCreate`.
  - Jika transaksi gagal, berkas jawaban baru dihapus seketika, berkas jawaban lama siswa tetap aman.
  - Jika transaksi sukses, berkas jawaban lama dihapus.

---

## 9. URUTAN IMPLEMENTASI YANG DIREKOMENDASIKAN

Jika disetujui untuk diimplementasikan pada tahap selanjutnya (Step 3.4.2.6.2.2 Implementasi):

1. **Langkah 1:** Refactor `app/Http/Controllers/Guru/MateriController.php@update` menggunakan pola Two-Phase Replacement & DB Transaction.
2. **Langkah 2:** Refactor `app/Http/Controllers/Guru/TugasController.php@update` menggunakan pola yang sama.
3. **Langkah 3:** Refactor `app/Http/Controllers/Siswa/TugasController.php@submit` dengan integrasi `lockForUpdate()` ganda (tugas dan pengumpulan).
4. **Langkah 4:** Tambahkan Feature Test komprehensif pada test suite (`tests/Feature/SafeFileReplacementTest.php`):
   - Uji penggantian berkas normal (berkas lama terhapus dari `private`/`public`, berkas baru tersimpan).
   - Uji kegagalan database: simulasikan exception saat update database, verifikasi berkas lama **TIDAK TERHAPUS**, dan berkas baru **DIHAPUS KOMPENSASI**.
   - Uji update metadata saja (berkas lama tidak tersentuh).
   - Uji penggantian berkas warisan publik.
5. **Langkah 5:** Validasi regresi penuh (`php artisan test`) dan pemeriksaan whitespace (`git diff --check`).

---

## 10. KESIMPULAN DAN STATUS AUDIT

Status Akhir Audit: **NEEDS IMPLEMENTATION**

Audit ini membuktikan secara faktual bahwa:
- Terdapat kelemahan struktural pada urutan penghapusan berkas lama sebelum komit database pada ketiga controller.
- Pola *Two-Phase Replacement with Compensating Rollback* yang diusulkan adalah solusi yang tepat, aman, dan kompatibel untuk menyelesaikan temuan `SEC-LIFE-01`.
- Seluruh kondisi sistem saat ini telah terdokumentasi secara lengkap dan siap untuk dilanjutkan ke tahap implementasi perbaikan setelah mendapatkan persetujuan.
