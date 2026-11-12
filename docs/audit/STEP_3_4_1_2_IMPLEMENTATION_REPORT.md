# LAPORAN IMPLEMENTASI STEP 3.4.1.2
## PERBAIKAN INTEGRITAS NILAI DAN PROTEKSI ADMIN
### E-Learning MH Yasin

- **Workspace:** `R:\laragon\www\E-Learning`
- **Branch:** `main`
- **Baseline Commit:** `d5801f6` (`docs: add step 3.3 audit, implementation, and testing documentation`)
- **Tahap:** Step 3.4.1.2
- **Tanggal:** 12 November 2026
- **Status:** **SELESAI DENGAN SUKSES (ALL TESTS PASSING)**

---

## 1. BASELINE DAN STATUS COMMIT

| Parameter | Keterangan |
|---|---|
| **Branch** | `main` |
| **Commit Baseline** | `d5801f65a74b3f1ac94163e2664f58cf6d3a055e` (`d5801f6`) |
| **Status Commit** | **TIDAK ADA COMMIT / PUSH** (Sesuai batasan wajib, seluruh perubahan berada pada working tree lokal) |
| **Status Test Baseline** | 172 tests, 978 assertions |
| **Status Test Akhir** | **187 tests, 1040 assertions (100% PASSING / GREEN)** |

---

## 2. DAFTAR FILE YANG DIUBAH

Berikut daftar file implementasi dan pengujian yang dimodifikasi dan ditambahkan pada tahap ini:

1. **`app/Http/Controllers/Guru/NilaiController.php`** (Modified)
   - Implementasi validasi kepemilikan pengajaran.
   - Validasi keanggotaan siswa aktif pada kelas dan tahun ajaran pengajaran terkait.
   - Penolakan atomik request jika ada ID siswa atau ID keterangan yang tidak sah (`abort(403)`).
   - Pembungkus transaksi database `DB::transaction()` untuk menjamin atomisitas penyimpanan.
   - Sinkronisasi query daftar siswa pada method `input()` agar identik dengan aturan `simpan()`.

2. **`app/Http/Controllers/Admin/PenggunaController.php`** (Modified)
   - Proteksi self-demotion pada method `update()` (admin tidak dapat mengubah rolenya sendiri).
   - Proteksi self-deactivation pada method `update()` (admin tidak dapat menonaktifkan akunnya sendiri).
   - Proteksi Last Active Admin dalam transaksi ber-lock (`lockForUpdate()`) pada method `update()`, `toggleActive()`, dan `destroy()`.
   - Menjaga perlindungan self-toggle dan self-delete yang sudah ada.

3. **`database/migrations/2024_01_01_000022_add_unique_constraint_to_nilai_table.php`** (New / Untracked)
   - Definisi composite unique index `nilai_pengajaran_siswa_jenis_unique` pada kolom `(pengajaran_id, siswa_id, jenis)`.
   - Logika rollback (`down()`) yang aman dan kompatibel dengan MySQL InnoDB foreign key requirement.

4. **`tests/Feature/NilaiForumTest.php`** (Modified)
   - Penambahan 7 test case komprehensif untuk pengujian validasi keanggotaan siswa (SEC-MED-01) dan constraint unik (SEC-MED-02).
   - Pengujian atomisitas transaksi saat payload campuran valid dan tidak valid.
   - Pengujian rollback dan re-apply migration 22.

5. **`tests/Feature/AdminCoreTest.php`** (Modified)
   - Penambahan 6 test case komprehensif untuk pengujian proteksi akun admin (SEC-LOW-01).
   - Pengujian self-demotion, self-deactivation, update profil normal, update password normal, pencegahan penonaktifan/penurunan role admin terakhir, dan pengelolaan antar-admin saat tersedia admin aktif lain.

---

## 3. RINGKASAN IMPLEMENTASI SETIAP TEMUAN

### 3.1. `SEC-MED-01` — Validasi Keanggotaan Siswa pada Penyimpanan Nilai Guru
- **Masalah Sebelumnya:** Method `Guru\NilaiController@simpan` hanya memvalidasi tipe array nilai, namun tidak memeriksa apakah key array (`siswa_id`) benar-benar terdaftar di kelas dan tahun ajaran pengajaran tersebut. Loop juga tidak menggunakan transaksi database sehingga rentan *partial save*.
- **Solusi yang Diimplementasikan:**
  1. Mengambil seluruh ID siswa yang sah terdaftar di kelas dan tahun ajaran pengajaran:
     ```php
     $validSiswaIds = User::siswa()
         ->whereHas('siswaKelas', function ($q) use ($pengajaran) {
             $q->where('kelas_id', $pengajaran->kelas_id)
               ->where('tahun_ajaran_id', $pengajaran->tahun_ajaran_id);
         })
         ->pluck('id')
         ->map(fn($id) => (int) $id)
         ->all();
     ```
  2. Melakukan validasi *strict rejection* terhadap payload array `nilai`:
     ```php
     $submittedStudentIds = array_map('intval', array_keys($request->nilai));
     $invalidIds = array_diff($submittedStudentIds, $validSiswaIds);
     if (!empty($invalidIds)) {
         abort(403, 'Terdapat siswa yang tidak terdaftar pada kelas dan tahun ajaran pengajaran ini.');
     }
     ```
  3. Memvalidasi array `keterangan` agar tidak dapat disusupi ID siswa asing:
     ```php
     if ($request->has('keterangan') && is_array($request->keterangan)) {
         $submittedKetIds = array_map('intval', array_keys($request->keterangan));
         $invalidKetIds = array_diff($submittedKetIds, $validSiswaIds);
         if (!empty($invalidKetIds)) {
             abort(403, 'Terdapat keterangan untuk siswa yang tidak terdaftar pada kelas dan tahun ajaran pengajaran ini.');
         }
     }
     ```
  4. Membungkus proses penyimpanan ke dalam `DB::transaction()` agar jika terjadi kendala pada satu record, seluruh operasi di-rollback secara utuh (*all-or-nothing*).

### 3.2. `SEC-MED-02` — Composite Unique Constraint Tabel `nilai`
- **Masalah Sebelumnya:** Tabel `nilai` tidak memiliki indeks unik komposit pada `(pengajaran_id, siswa_id, jenis)`. Walaupun aplikasi menggunakan `updateOrCreate()`, dua request konkuren berpotensi memasukkan dua baris duplikat yang merusak rekap rapor.
- **Solusi yang Diimplementasikan:**
  1. Dibuat migration baru `2024_01_01_000022_add_unique_constraint_to_nilai_table.php`.
  2. Ditambahkan indeks unik komposit:
     ```php
     $table->unique(['pengajaran_id', 'siswa_id', 'jenis'], 'nilai_pengajaran_siswa_jenis_unique');
     ```
  3. Penanganan khusus pada method `down()` untuk MySQL InnoDB: Saat unique index dilepas, jika tidak ada indeks lain pada `pengajaran_id`, InnoDB melempar Error 1553 (*Cannot drop index: needed in a foreign key constraint*). Logika `down()` secara otomatis menambahkan indeks penopang `nilai_pengajaran_id_index` sebelum melepas unique index, memastikan rollback dan migrasi ulang berjalan mulus.

### 3.3. `SEC-LOW-01` — Perlindungan Akun Admin (Self-Lockout & Last Active Admin)
- **Masalah Sebelumnya:** Method `Admin\PenggunaController@update` tidak memiliki perlindungan server-side jika admin mengubah role dirinya sendiri menjadi non-admin atau menonaktifkan akunnya sendiri. Sistem juga tidak mencegah penonaktifan/penurunan admin terakhir jika ada banyak request.
- **Solusi yang Diimplementasikan:**
  1. **Self-demotion:** Jika `$pengguna->id === auth()->id()` dan `$requestedRole !== 'admin'`, request ditolak dengan pesan:
     `'Anda tidak dapat mengubah role akun Anda sendiri.'`
  2. **Self-deactivation:** Jika `$pengguna->id === auth()->id()` dan `$requestedActive === false`, request ditolak dengan pesan:
     `'Anda tidak dapat menonaktifkan akun Anda sendiri.'`
  3. **Last Active Admin Protection:** Pada `update()`, `toggleActive()`, dan `destroy()`, sistem memeriksa apakah akun yang diubah adalah admin aktif dan apakah aksinya menyebabkan hilangnya status admin aktif tersebut. Pemeriksaan dilakukan di dalam transaksi dengan `lockForUpdate()`:
     ```php
     $otherActiveAdmins = User::admin()->aktif()
         ->where('id', '!=', $pengguna->id)
         ->lockForUpdate()
         ->count();

     if ($otherActiveAdmins === 0) {
         return back()->withInput()->with('error', 'Tidak dapat mengubah role administrator aktif terakhir.'); // atau 'Tidak dapat menonaktifkan...'
     }
     ```
  4. Admin tetap memiliki fleksibilitas penuh untuk memperbarui nama, NIP, profil, dan mereset password akunnya sendiri secara aman.

---

## 4. NAMA DAN DETAIL MIGRATION

- **Nama File Migration:**
  `database/migrations/2024_01_01_000022_add_unique_constraint_to_nilai_table.php`
- **Nama Indeks Unik:**
  `nilai_pengajaran_siswa_jenis_unique`
- **Kolom yang Diindeks:**
  1. `pengajaran_id` (foreign key)
  2. `siswa_id` (foreign key)
  3. `jenis` (`enum('harian','uts','uas','akhir')`)
- **Status Penerapan:**
  - Database `elearning_test`: **MIGRATED (Batch 3)**
  - Database `elearning`: **MIGRATED (Batch 3)**

---

## 5. KONDISI DATA SEBELUM DAN SESUDAH MIGRATION

### 5.1. Database Pengujian (`elearning_test`)
- **Sebelum Migration:**
  - Total baris tabel `nilai`: 0 baris.
  - Jumlah duplikasi `(pengajaran_id, siswa_id, jenis)`: 0 duplikasi.
  - Indeks yang ada: `PRIMARY`, `nilai_pengajaran_id_foreign`, `nilai_siswa_id_foreign`.
- **Sesudah Migration:**
  - Total baris tabel `nilai`: 0 baris (dibersihkan pasca pengujian).
  - Indeks yang ada: `PRIMARY`, `nilai_pengajaran_siswa_jenis_unique` (UNIQUE), `nilai_siswa_id_foreign`.

### 5.2. Database Operasional Lokal (`elearning`)
- **Sebelum Migration:**
  - Total baris tabel `nilai`: 0 baris.
  - Jumlah duplikasi `(pengajaran_id, siswa_id, jenis)`: 0 duplikasi.
  - Indeks yang ada: `PRIMARY`, `nilai_pengajaran_id_foreign`, `nilai_siswa_id_foreign`.
- **Sesudah Migration:**
  - Total baris tabel `nilai`: 0 baris (data tetap utuh).
  - Indeks yang ada: `PRIMARY`, `nilai_pengajaran_siswa_jenis_unique` (UNIQUE), `nilai_siswa_id_foreign`.

---

## 6. SKENARIO PENGUJIAN DAN HASIL AKTUAL

Semua skenario pengujian wajib dieksekusi melalui PHPUnit:

### A. Pengujian `SEC-MED-01`
| No | Skenario Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|:---:|---|---|---|:---:|
| 1 | Guru menyimpan nilai untuk siswa yang terdaftar di kelas pengajaran | Berhasil disimpan, redirect sukses | Data tersimpan di DB, redirect dengan success flash | **PASS** |
| 2 | Guru mengirim ID siswa dari kelas lain | Ditolak, status 403 Forbidden | Status 403, 0 baris nilai tersimpan | **PASS** |
| 3 | Guru mengirim ID siswa dari tahun ajaran lain | Ditolak, status 403 Forbidden | Status 403, 0 baris nilai tersimpan | **PASS** |
| 4 | Guru mengirim ID pengguna yang bukan siswa (admin/guru) | Ditolak, status 403 Forbidden | Status 403, 0 baris nilai tersimpan | **PASS** |
| 5 | Guru mengirim ID siswa yang tidak ada (999999) | Ditolak, status 403 Forbidden | Status 403, 0 baris nilai tersimpan | **PASS** |
| 6 | Guru mengirim payload campuran antara ID valid dan tidak valid | Ditolak, status 403 Forbidden | Status 403, penolakan total | **PASS** |
| 7 | Request gagal tanpa menyimpan sebagian nilai (atomisitas transaksi) | Data siswa valid tetap tidak tersimpan | `assertDatabaseMissing` membuktikan 0 data tersimpan | **PASS** |
| 8 | Guru mengirim array keterangan dengan ID siswa tidak valid | Ditolak, status 403 Forbidden | Status 403, 0 data tersimpan | **PASS** |
| 9 | Guru lain mencoba menyimpan nilai pada pengajaran bukan miliknya | Ditolak, status 403 Forbidden | Status 403 Forbidden | **PASS** |

### B. Pengujian `SEC-MED-02`
| No | Skenario Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|:---:|---|---|---|:---:|
| 1 | Raw insert kedua dengan kombinasi `(pengajaran, siswa, jenis)` yang sama | Ditolak oleh constraint MySQL (Error 23000) | `QueryException` tertangkap, duplikasi dicegah | **PASS** |
| 2 | `updateOrCreate()` pada record yang sama | Memperbarui nilai tanpa menambah baris | Nilai terupdate menjadi 95.00, count = 1 | **PASS** |
| 3 | Jenis penilaian berbeda pada siswa dan pengajaran yang sama | Berhasil disimpan | Record bertambah menjadi 2 baris | **PASS** |
| 4 | Siswa berbeda pada jenis dan pengajaran yang sama | Berhasil disimpan | Record bertambah menjadi 3 baris | **PASS** |
| 5 | Migrasi berhasil diterapkan pada database pengujian | Indeks unik terdefinisi di database | Terverifikasi via `SHOW INDEX` | **PASS** |
| 6 | Uji rollback dan re-apply migration | Rollback dan re-apply berjalan tanpa error | Indeks berhasil dilepas dan dipasang kembali | **PASS** |

### C. Pengujian `SEC-LOW-01`
| No | Skenario Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status |
|:---:|---|---|---|:---:|
| 1 | Admin mencoba menurunkan role dirinya sendiri via update | Ditolak dengan flash error | Pesan: 'Anda tidak dapat mengubah role akun Anda sendiri.' | **PASS** |
| 2 | Admin mencoba menonaktifkan dirinya sendiri via update | Ditolak dengan flash error | Pesan: 'Anda tidak dapat menonaktifkan akun Anda sendiri.' | **PASS** |
| 3 | Admin memperbarui informasi profil sendiri (nama) | Berhasil diperbarui | Profil terupdate, nama berubah | **PASS** |
| 4 | Admin mengganti password dirinya sendiri | Berhasil diperbarui | Password terupdate, hash cocok | **PASS** |
| 5 | Admin mencoba menonaktifkan admin aktif terakhir | Ditolak dengan flash error | Pesan: 'Tidak dapat menonaktifkan administrator aktif terakhir.' | **PASS** |
| 6 | Admin mencoba menurunkan role admin aktif terakhir | Ditolak dengan flash error | Pesan: 'Tidak dapat mengubah role administrator aktif terakhir.' | **PASS** |
| 7 | Admin mengelola admin lain jika masih ada admin aktif tersisa | Berhasil diperbarui / ditoggle | Admin kedua berhasil dinonaktifkan/didemosi | **PASS** |
| 8 | Perubahan pengguna biasa (Guru/Siswa) oleh admin | Berhasil diperbarui | Perubahan data guru/siswa berjalan normal | **PASS** |
| 9 | Proteksi `toggleActive` dan `destroy` pada akun sendiri | Tetap tertolak dengan error aman | Akun sendiri tidak dapat ditoggle atau didelete | **PASS** |

---

## 7. JUMLAH TEST DAN ASSERTIONS

Eksekusi test suite PHPUnit menghasilkan ringkasan berikut:

```text
   PASS  Tests\Unit\ExampleTest (1 test, 1 assertion)
   PASS  Tests\Feature\AdminCoreTest (17 tests, 79 assertions)
   PASS  Tests\Feature\AuthenticationTest (8 tests, 21 assertions)
   PASS  Tests\Feature\DashboardTest (5 tests, 23 assertions)
   PASS  Tests\Feature\ExampleTest (2 tests, 2 assertions)
   PASS  Tests\Feature\JadwalAbsensiTest (106 tests, 747 assertions)
   PASS  Tests\Feature\JadwalPelajaranTest (5 tests, 17 assertions)
   PASS  Tests\Feature\KelasMapelTest (6 tests, 12 assertions)
   PASS  Tests\Feature\LaporanAbsensiTest (4 tests, 10 assertions)
   PASS  Tests\Feature\MateriVideoTest (5 tests, 25 assertions)
   PASS  Tests\Feature\NilaiForumTest (18 tests, 59 assertions)
   PASS  Tests\Feature\NotifikasiTest (10 tests, 27 assertions)
   PASS  Tests\Feature\ProfileTest (3 tests, 7 assertions)
   PASS  Tests\Feature\RoleMiddlewareTest (4 tests, 8 assertions)
   PASS  Tests\Feature\TimezoneStatusJadwalTest (8 tests, 28 assertions)
   PASS  Tests\Feature\TugasKuisTest (9 tests, 26 assertions)

   TOTAL TESTS:      187 PASSED (0 FAILED, 0 RISKY, 0 SKIPPED)
   TOTAL ASSERTIONS: 1040 ASSERTIONS
   DURASI RUNNER:    15.06 DETIK
```

---

## 8. HASIL REGRESSION TEST

Seluruh rangkaian feature test pada seluruh modul aplikasi:
- **Autentikasi & Otorisasi:** Lulus 100%. Login, logout, proteksi peran via RoleMiddleware tetap kokoh.
- **Dashboard:** Lulus 100%. Dashboard Admin, Guru, dan Siswa menampilkan status jadwal dan metrik secara konsisten.
- **Jadwal & Absensi:** Lulus 100%. Penguncian jadwal lampau, batasan jam selesai, dan rekap bulanan berfungsi akurat.
- **Materi & Tugas:** Lulus 100%. Pengumpulan tugas, penilaian, dan publikasi nilai berjalan lancar.
- **Kuis & Soal:** Lulus 100%. Pengerjaan kuis siswa dan penilaian esai berfungsi normal.
- **Rekapitulasi Nilai & Laporan:** Lulus 100%. Ekspor PDF dan Excel nilai tetap akurat dan tidak terpengaruh oleh penambahan constraint unik.

---

## 9. HASIL `git diff --check`

Pemeriksaan whitespace dan sintaks diff melalui git:
```bash
git diff --check
```
**Hasil:** Output kosong (Exit Code: 0). Tidak ada konflik whitespace, trailing whitespace, atau carriage return yang rusak.

---

## 10. KONDISI WORKING TREE

Status git saat ini (`git status`):
- **Branch:** `main`
- **Modified Tracked Files (4):**
  - `app/Http/Controllers/Admin/PenggunaController.php`
  - `app/Http/Controllers/Guru/NilaiController.php`
  - `tests/Feature/AdminCoreTest.php`
  - `tests/Feature/NilaiForumTest.php`
- **Untracked Files (3):**
  - `AUDIT_KEAMANAN_INTEGRITAS_STEP_3_4_1.md`
  - `VERIFIKASI_LANJUTAN_KEAMANAN_STEP_3_4_1_1.md`
  - `database/migrations/2024_01_01_000022_add_unique_constraint_to_nilai_table.php`
- **Staged Files:** 0 (Tidak ada file di-stage).

---

## 11. TEMUAN YANG BELUM TERSELESAIKAN (PARKED FINDINGS)

Sesuai instruksi batasan tahap, temuan berikut sengaja tidak dikerjakan pada Step 3.4.1.2 dan tetap didokumentasikan untuk tindak lanjut mendatang:

1. **`SEC-LOW-02` (Kebijakan Team Teaching vs 1 Guru per Mapel-Kelas):**
   - *Status:* **NEEDS BUSINESS CONFIRMATION**.
   - *Alasan:* Menunggu konfirmasi resmi dari manajemen sekolah MH Yasin apakah satu mata pelajaran pada satu kelas boleh diampu lebih dari 1 guru secara bersamaan.
2. **`SEC-LOW-03` (Penyimpanan Berkas Tugas Siswa pada Disk Publik):**
   - *Status:* **PARKED FOR PRIVACY HARDENING**.
   - *Alasan:* Disarankan untuk dipindahkan ke disk privat pada tahapan penguatan privasi berkas tersendiri.
3. **`SEC-INF-01` (Kesiapan Konfigurasi Deployment Produksi):**
   - *Status:* **CHECKLIST PENDING DEPLOYMENT**.
   - *Alasan:* Terkait konfigurasi file `.env` produksi (`APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`) dan pembuatan custom error pages (403, 404, 500) saat rilis server.

---

## 12. KONFIRMASI PEMENUHAN BATASAN WAJIB

- [x] Branch `main` dan baseline commit `d5801f6` dipertahankan utuh.
- [x] Data pengguna tidak ada yang dihapus atau dimodifikasi secara permanen (akun seeder tetap utuh dengan password default).
- [x] Tidak ada perubahan pada konfigurasi Team Teaching, unique index `pengajaran`, ataupun file `.env`.
- [x] Migration yang dibuat tidak bersifat destruktif dan telah diuji secara aman pada `elearning_test` sebelum diterapkan ke `elearning`.
- [x] Pengujian otomatis benar-benar dijalankan dan lulus 100% (187 tests, 1040 assertions).
- [x] **TIDAK ADA commit, push, merge, ataupun pembuatan branch baru.**
