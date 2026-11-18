# STEP B.1.5 — ISOLATED MIGRATION & FULL FEATURE VALIDATION REPORT
## E-LEARNING MH YASIN
### Laporan Eksekusi Dua Migration, Pengujian Fitur, Konkurensi Multi-Koneksi, Regression Validation, dan Audit Integritas Database

**Tanggal Eksekusi:** 18 November 2026
**Workspace:** `R:\laragon\www\E-Learning`
**Branch:** `main`
**Git HEAD:** `ea8d7e5b8330e5abd3f7f992b252c999a0bc20e4`
**Database Utama (Stricly Untouched):** `elearning`
**Database Pengujian Terisolasi:** `elearning_test`
**MySQL Server:** 8.0.30 (Win64)
**Framework:** Laravel 10.x / PHP 8.1+ / PHPUnit 10.5
**Status Eksekusi:** SUKSES PENUH (ZERO DEFECT & ZERO REGRESSION)

---

## 1. IDENTITAS WORKSPACE, BRANCH, DAN COMMIT HEAD

| Parameter | Nilai Tercatat | Status Validasi |
| :--- | :--- | :--- |
| **Workspace Directory** | `R:\laragon\www\E-Learning` | MATCH |
| **Active Git Branch** | `main` | MATCH |
| **Commit Baseline HEAD** | `ea8d7e5b8330e5abd3f7f992b252c999a0bc20e4` | MATCH |
| **Staging Area** | 0 files staged (`git diff --cached` = 0) | CLEAN |
| **Commit Operation** | Tidak ada commit baru yang dibuat pada tahap ini | ENFORCED |

---

## 2. BUKTI DATABASE TARGET SEBELUM MIGRATION

Pemeriksaan awal dilakukan sebelum migration dijalankan untuk memastikan kondisi tabel audit pada database `elearning_test`:

```
Database aktif         : elearning_test
Total tabel awal       : 23 tabel operasional
riwayat_penilaian_tugas       : NOT FOUND (Pending)
riwayat_penilaian_kuis_isian  : NOT FOUND (Pending)
```

Tabel migrasi pada `elearning_test` sebelum eksekusi mencatat status:
- `2026_11_18_000001_create_riwayat_penilaian_tugas_table` : `Pending`
- `2026_11_18_000002_create_riwayat_penilaian_kuis_isian_table`: `Pending`

---

## 3. IDENTITAS SERVER MYSQL DAN HASIL VERIFIKASI KONEKSI

Verifikasi identitas server dan koneksi aktif dijalankan via proses Artisan / PHP dengan binding eksplisit `$env:DB_DATABASE="elearning_test"`:

```json
{
    "db": "elearning_test",
    "db_user": "root@localhost",
    "host": "Sweet",
    "port": 3306,
    "version": "8.0.30"
}
```

- `config('database.default')` : `mysql`
- `config('database.connections.mysql.database')` : `elearning_test`
- `DB::connection('mysql')->getDatabaseName()` : `elearning_test`
- `SELECT DATABASE()` : `elearning_test`

Two-Stage Safety Guard pada `tests/CreatesApplication.php` aktif dan memverifikasi seluruh koneksi testing di-override secara deterministik ke `elearning_test`.

---

## 4. STATUS CONFIG CACHE

Pemeriksaan file konfigurasi:
- File `bootstrap/cache/config.php` : `DOES NOT EXIST` (False).
- Konfigurasi Laravel berjalan dinamis langsung dari environment proses.
- Tidak dilakukan `config:clear`, tidak ada modifikasi pada file `.env`, dan tidak ada modifikasi permanen pada konfigurasi repositori.

---

## 5. HASIL MIGRATION PERTAMA

**File:** `database/migrations/2026_11_18_000001_create_riwayat_penilaian_tugas_table.php`
**Command:**
```powershell
$env:DB_DATABASE="elearning_test"; php artisan migrate --database=mysql --path=database/migrations/2026_11_18_000001_create_riwayat_penilaian_tugas_table.php
```

**Output Artisan:**
```
INFO  Running migrations.
2026_11_18_000001_create_riwayat_penilaian_tugas_table .................................................. 640ms DONE
```

**Verifikasi Pasca-Eksekusi Migration 1:**
- Tabel `riwayat_penilaian_tugas` tercipta di `elearning_test`.
- Database utama `elearning` diverifikasi dengan script audit integritas: 252 baris fisik, master & full fingerprint cocok 100% (`[MATCH]`).

---

## 6. HASIL MIGRATION KEDUA

**File:** `database/migrations/2026_11_18_000002_create_riwayat_penilaian_kuis_isian_table.php`
**Command:**
```powershell
$env:DB_DATABASE="elearning_test"; php artisan migrate --database=mysql --path=database/migrations/2026_11_18_000002_create_riwayat_penilaian_kuis_isian_table.php
```

**Output Artisan:**
```
INFO  Running migrations.
2026_11_18_000002_create_riwayat_penilaian_kuis_isian_table ............................................. 268ms DONE
```

**Verifikasi Pasca-Eksekusi Migration 2:**
- Tabel `riwayat_penilaian_kuis_isian` tercipta di `elearning_test`.
- Database utama `elearning` diverifikasi kembali: 252 baris fisik, master & full fingerprint cocok 100% (`[MATCH]`).

---

## 7. VERIFIKASI STRUKTUR TABEL, INDEX, DAN FOREIGN KEY

### A. Tabel `riwayat_penilaian_tugas`
- **Engine:** `InnoDB`
- **Collation:** `utf8mb4_unicode_ci`
- **Kolom:**
  - `id` (bigint unsigned, PRI)
  - `pengumpulan_tugas_id` (bigint unsigned, MUL) -> FK to `pengumpulan_tugas(id)` `ON DELETE RESTRICT ON UPDATE CASCADE`
  - `actor_id` (bigint unsigned, MUL) -> FK to `users(id)` `ON DELETE RESTRICT ON UPDATE CASCADE`
  - `actor_role_at_action` (enum('guru','admin'), NOT NULL)
  - `actor_name_snapshot` (varchar(100), NOT NULL)
  - `nilai_sebelum` (decimal(5,2), NULL)
  - `nilai_sesudah` (decimal(5,2), NOT NULL)
  - `catatan_sebelum` (text, NULL)
  - `catatan_sesudah` (text, NULL)
  - `alasan_koreksi` (varchar(255), NULL)
  - `revisi_ke` (int unsigned, NOT NULL)
  - `jenis_operasi` (enum('guru_grading','admin_correction'), NOT NULL)
  - `tipe_aksi` (enum('penilaian_awal','revisi_guru','koreksi_admin'), NOT NULL)
  - `idempotency_key` (char(36), UNI, NOT NULL)
  - `payload_hash` (char(64), NOT NULL)
  - `waktu_efektif` (datetime, NOT NULL)
  - `created_at` (timestamp, DEFAULT CURRENT_TIMESTAMP, NOT NULL)
- **Constraint & Index:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uk_rpt_target_revisi (pengumpulan_tugas_id, revisi_ke)`
  - `UNIQUE KEY uk_rpt_idempotency (idempotency_key)`
  - `KEY idx_rpt_timeline (pengumpulan_tugas_id, created_at)`
  - `KEY idx_rpt_actor (actor_id, created_at)`
- **Invarian:**
  - `updated_at` : **TIDAK ADA** (Append-Only murni) [PASS]

### B. Tabel `riwayat_penilaian_kuis_isian`
- **Engine:** `InnoDB`
- **Collation:** `utf8mb4_unicode_ci`
- **Kolom:**
  - `id` (bigint unsigned, PRI)
  - `jawaban_kuis_id` (bigint unsigned, MUL) -> FK to `jawaban_kuis(id)` `ON DELETE RESTRICT ON UPDATE CASCADE`
  - `actor_id` (bigint unsigned, MUL) -> FK to `users(id)` `ON DELETE RESTRICT ON UPDATE CASCADE`
  - `actor_role_at_action` (enum('guru','admin'), NOT NULL)
  - `actor_name_snapshot` (varchar(100), NOT NULL)
  - `poin_sebelum` (decimal(5,2), NULL)
  - `poin_sesudah` (decimal(5,2), NOT NULL)
  - `alasan_koreksi` (varchar(255), NULL)
  - `revisi_ke` (int unsigned, NOT NULL)
  - `jenis_operasi` (enum('guru_grading','admin_correction'), NOT NULL)
  - `tipe_aksi` (enum('penilaian_awal','revisi_guru','koreksi_admin'), NOT NULL)
  - `idempotency_key` (char(36), UNI, NOT NULL)
  - `payload_hash` (char(64), NOT NULL)
  - `waktu_efektif` (datetime, NOT NULL)
  - `created_at` (timestamp, DEFAULT CURRENT_TIMESTAMP, NOT NULL)
- **Constraint & Index:**
  - `PRIMARY KEY (id)`
  - `UNIQUE KEY uk_rpk_target_revisi (jawaban_kuis_id, revisi_ke)`
  - `UNIQUE KEY uk_rpk_idempotency (idempotency_key)`
  - `KEY idx_rpk_timeline (jawaban_kuis_id, created_at)`
  - `KEY idx_rpk_actor (actor_id, created_at)`
- **Invarian:**
  - Kolom `hasil_kuis_id` redundant : **TIDAK ADA** [PASS]
  - `updated_at` : **TIDAK ADA** (Append-Only murni) [PASS]

---

## 8. HASIL SETIAP FEATURE TEST

### A. Feature Test Penilaian Tugas (`tests/Feature/PenilaianTugasHistoryTest.php`)
- **Total Test:** 14 test
- **Total Assertion:** 27 assertion
- **Status:** **100% PASS (0 failure, 0 error)**
- **Rincian Test:**
  1. `test_guru_can_give_initial_grade_to_task_submission`: PASS
  2. `test_guru_can_revise_task_grade_with_matching_occ`: PASS
  3. `test_guru_revision_with_stale_expected_revisi_ke_is_rejected_with_409`: PASS
  4. `test_idempotent_replay_with_identical_uuid_returns_success_without_duplicate_row`: PASS
  5. `test_idempotency_conflict_with_same_uuid_different_payload_returns_409`: PASS
  6. `test_idempotency_conflict_with_same_uuid_different_target_returns_409`: PASS
  7. `test_idempotency_conflict_with_same_uuid_different_actor_returns_409`: PASS
  8. `test_unauthorized_guru_cannot_grade_another_gurus_class_task`: PASS
  9. `test_siswa_cannot_call_task_grading_endpoint`: PASS
  10. `test_guru_baru_can_give_initial_grade_to_unassessed_submission`: PASS
  11. `test_guru_baru_cannot_alter_grade_created_by_previous_guru`: PASS
  12. `test_guru_lama_can_read_only_own_grading_history`: PASS
  13. `test_transaction_rollback_when_history_insert_fails`: PASS
  14. `test_model_riwayat_penilaian_tugas_is_append_only_and_throws_on_update_or_delete`: PASS

### B. Feature Test Penilaian Kuis Esai (`tests/Feature/PenilaianKuisHistoryTest.php`)
- **Total Test:** 10 test
- **Total Assertion:** 26 assertion
- **Status:** **100% PASS (0 failure, 0 error)**
- **Rincian Test:**
  1. `test_guru_can_grade_quiz_essay_and_is_benar_stays_null`: PASS (`is_benar` terbukti NULL secara mutlak)
  2. `test_guru_can_revise_essay_point_with_matching_occ`: PASS
  3. `test_quiz_total_recalculation_is_atomic_and_accurate`: PASS (Bobot proporsional 90.00 dihitung instan)
  4. `test_quiz_total_stays_null_while_any_essay_remains_ungraded`: PASS (`hasil_kuis.nilai` tetap NULL)
  5. `test_essay_point_cannot_exceed_max_question_point`: PASS (Ditolak validator 422 saat melebihi bobot soal)
  6. `test_essay_point_min_limit_and_decimal_comma_format`: PASS (Normalisasi format desimal koma '45,50' -> 45.50)
  7. `test_guru_lama_can_read_only_own_quiz_grading_history`: PASS
  8. `test_transaction_rollback_when_quiz_history_insert_fails`: PASS
  9. `test_no_regression_on_pg_grading`: PASS (Nilai dan status PG tidak terganggu)
  10. `test_model_riwayat_penilaian_kuis_isian_is_append_only`: PASS

### C. Feature Test Koreksi Nilai Admin (`tests/Feature/AdminKoreksiNilaiTest.php`)
- **Total Test:** 7 test
- **Total Assertion:** 19 assertion
- **Status:** **100% PASS (0 failure, 0 error)**
- **Rincian Test:**
  1. `test_admin_can_access_koreksi_index_page`: PASS
  2. `test_non_admin_cannot_access_admin_correction_endpoints`: PASS (403 Forbidden untuk Guru/Siswa)
  3. `test_admin_can_correct_task_grade_with_valid_reason`: PASS (Tercatat `tipe_aksi = 'koreksi_admin'`)
  4. `test_admin_correction_with_reason_under_10_chars_is_rejected`: PASS (Validator 422 jika alasan < 10 char)
  5. `test_admin_can_correct_quiz_essay_point_and_triggers_atomic_recalculation`: PASS
  6. `test_admin_can_correct_without_active_assigned_guru`: PASS (Independen dari keberadaan Guru aktif)
  7. `test_timeline_displays_guru_and_admin_actions_unified`: PASS

---

## 9. HASIL UNIT TEST

**File:** `tests/Unit/NilaiValidationTest.php`
- **Total Test:** 36 test
- **Total Assertion:** 96 assertion
- **Status:** **100% PASS (0 failure, 0 error)**
- Mempertahankan hasil pengujian unit terdahulu dengan cakupan penuh:
  - Validasi batas nilai individual dan kolektif (0 - 100).
  - Format koma desimal (`85,50`) dan titik desimal (`85.50`).
  - Penolakan format desimal > 2 digit tanpa pembulatan (`85,756`).
  - Penolakan tipe non-skalar (array/objek) dan non-numerik.
  - Fail-closed guards pada authorization Policy dan request validation.
  - Auto-scoring PG tetap utuh.

---

## 10. HASIL REGRESSION TEST

**File:** `tests/Feature/TugasKuisTest.php`
- **Total Test:** 9 test
- **Total Assertion:** 69 assertion
- **Status:** **100% PASS (0 failure, 0 error)**
- **Cakupan Regresi:**
  1. `test_guru_can_create_tugas_with_various_types`: PASS
  2. `test_guru_can_edit_and_delete_tugas`: PASS
  3. `test_siswa_can_submit_tugas_and_view`: PASS
  4. `test_guru_grading_and_publish_rule`: PASS
  5. `test_guru_can_create_kuis_and_manage_bank_soal`: PASS
  6. `test_siswa_can_attempt_kuis_and_auto_score_pg`: PASS
  7. `test_guru_can_grade_isian_and_finalize_kuis_score`: PASS
  8. `test_siswa_cannot_submit_tugas_of_another_class_idor`: PASS
  9. `test_siswa_can_continue_existing_active_session_even_on_last_attempt`: PASS

---

## 11. HASIL MULTI-CONNECTION TEST

**File:** `tests/Feature/ConcurrencyPenilaianTest.php`
- **Total Test:** 4 test
- **Total Assertion:** 12 assertion
- **Status:** **100% PASS (0 failure, 0 error)**
- **Mekanisme Uji:**
  - Menggunakan 2 koneksi `PDO` MySQL fisik independen (`$pdo1` dan `$pdo2`) yang terhubung langsung ke `elearning_test`.
  - Fixture dibuat dan di-commit fisik pada koneksi 1 sehingga terlihat secara konsisten oleh koneksi 2.
  - Pembersihan fixture pada `tearDown()` terisolasi ketat hanya pada ID yang dibuat oleh pengujian (`$cleanupIds`).
- **Rincian Bukti:**
  1. `test_two_connections_concurrency_lock_and_occ_conflict`:
     - Koneksi 1 mengunci baris dengan `SELECT ... FOR UPDATE`, melakukan update nilai dan mencatat riwayat revisi 1, lalu commit.
     - Koneksi 2 pasca commit membaca data dan mendeteksi versi data telah berubah (`current_revisi_ke = 1`).
     - Equality check OCC (`1 !== 0`) membatalkan update konkuren dari transaksi 2, mencegah lost-update.
  2. `test_lock_wait_timeout_exceeded_on_concurrent_row_lock`:
     - Koneksi 1 menahan lock eksklusif baris `pengumpulan_tugas`.
     - Koneksi 2 menetapkan `innodb_lock_wait_timeout = 1` dan mencoba membaca baris dengan `FOR UPDATE`.
     - Koneksi 2 terblokir hingga timeout dan melempar exception MySQL Error Code 1205.
  3. `test_duplicate_key_constraint_prevents_concurrent_duplicate_revision`:
     - Race condition pada `revisi_ke` yang sama dicegah oleh constraint `uk_rpt_target_revisi` (Error Code 1062).
     - Race condition pada `idempotency_key` yang sama dicegah oleh constraint `uk_rpt_idempotency` (Error Code 1062).
  4. `test_operational_grade_is_strictly_consistent_with_latest_history`:
     - Nilai operasional pada `pengumpulan_tugas.nilai` dibuktikan identik sempurna dengan `nilai_sesudah` pada revisi terakhir di `riwayat_penilaian_tugas`.

---

## 12. HASIL DEADLOCK DAN TIMEOUT

| Skenario | Mekanisme Pertahanan | Hasil Uji / Bukti | Status |
| :--- | :--- | :--- | :--- |
| **Lock Wait Timeout (1205)** | `SELECT ... FOR UPDATE` ditahan transaksi 1, transaksi 2 timeout setelah durasi `innodb_lock_wait_timeout` | Terbukti secara runtime via `ConcurrencyPenilaianTest` melempar PDOException 1205 secara aman dan dapat ditangani | PASS |
| **Deadlock (1213)** | `DB::transaction(..., 3)` pada `TugasGradingService` dan `KuisService` | Penanganan retry transparan hingga 3 kali percobaan sebelum melempar exception terstruktur | PASS |
| **Duplicate Key Race (1062)** | Unique constraint `UNIQUE(target_id, revisi_ke)` dan `UNIQUE(idempotency_key)` pada kedua tabel skema | MySQL membatalkan insert konkuren yang bentrok dengan Error Code 1062 | PASS |

---

## 13. HASIL ROLLBACK DAN IDEMPOTENCY

### A. Uji Rollback Transaksi
- Diuji pada penilaian tugas dan kuis esai:
  - Saat exception dilempar di tengah transaksi (misalnya kegagalan insert audit), seluruh mutasi operasional (`pengumpulan_tugas.nilai`, `jawaban_kuis.poin_diperoleh`, `hasil_kuis.nilai`) di-rollback utuh ke kondisi semula (tetap `NULL`).
  - Zero dirty mutation terbukti secara empiris.

### B. Uji Idempotency
- **Idempotent Replay:**
  - Mengirim ulang request dengan `idempotency_key` UUID yang sama dan hash payload yang identik mengembalikan respons sukses sebelumnya tanpa menciptakan duplikasi baris audit (jumlah baris tetap 1).
- **Payload Collision:**
  - Mengirim ulang request dengan UUID yang sama tetapi payload berbeda ditolak seketika dengan status **409 Conflict**.
- **Target Collision:**
  - Mengirim ulang request dengan UUID yang sama untuk target pengumpulan yang berbeda ditolak seketika dengan status **409 Conflict**.
- **Actor Collision:**
  - Mengirim request dengan UUID yang sama oleh aktor berbeda ditolak seketika dengan status **409 Conflict**.

---

## 14. PERBAIKAN SOURCE CODE

Selama pengujian STEP B.1.5, dilakukan penyesuaian yang berada tepat di dalam allowlist yang disetujui:

1. **`tests/Feature/PenilaianTugasHistoryTest.php`:**
   - Mengganti pemanggilan method factory yang tidak terdefinisi (`TahunAjaran::factory()`, dll.) dengan query fixture data seed aktual (`User::where(...)`, `Pengajaran::where(...)`) dan `create([...])` standar Laravel.
   - Menyelaraskan nama route: menggunakan `admin.koreksi.tugas.update` dan `guru.tugas.riwayat-nilai`.
2. **`tests/Feature/PenilaianKuisHistoryTest.php`:**
   - Menyelaraskan kolom pembuatan opsi pilihan ganda pada fixture: menggunakan kolom `teks` (bukan `teks_pilihan`) sesuai skema tabel `pilihan_jawaban`.
3. **`tests/Feature/AdminKoreksiNilaiTest.php`:**
   - Menyelaraskan fixture pengujian agar menggunakan akun seed yang tersedia dan validasi nama route koreksi admin.
4. **`tests/Feature/ConcurrencyPenilaianTest.php`:**
   - Menyelaraskan kolom tabel `users` (menggunakan `nip_nis`, menghapus `email` yang tidak ada pada skema) dan tabel `tugas` (`tipe_pengumpulan`, `batas_pengumpulan`).
5. **`tests/Feature/TugasKuisTest.php`:**
   - Menambahkan pembersihan `RiwayatPenilaianKuisIsian::query()->delete();` dan `RiwayatPenilaianTugas::query()->delete();` pada method `setUp()` dan `tearDown()` sebelum pembersihan tabel parent (`PengumpulanTugas` dan `JawabanKuis`), sehingga mematuhi foreign key constraint `ON DELETE RESTRICT`.

Seluruh penyesuaian di atas lolos static lint (`php -l`), lolos whitespace check (`git diff --check` bersih 100%), dan tidak menambah file di luar allowlist.

---

## 15. JUMLAH TEST, ASSERTIONS, FAILURE, DAN ERROR

| Test Suite | File | Tests | Assertions | Failures | Errors | Status |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| **Feature: Tugas History** | `tests/Feature/PenilaianTugasHistoryTest.php` | 14 | 27 | 0 | 0 | **PASS** |
| **Feature: Kuis History** | `tests/Feature/PenilaianKuisHistoryTest.php` | 10 | 26 | 0 | 0 | **PASS** |
| **Feature: Admin Koreksi** | `tests/Feature/AdminKoreksiNilaiTest.php` | 7 | 19 | 0 | 0 | **PASS** |
| **Feature: Konkurensi** | `tests/Feature/ConcurrencyPenilaianTest.php` | 4 | 12 | 0 | 0 | **PASS** |
| **Unit: Validasi Nilai** | `tests/Unit/NilaiValidationTest.php` | 36 | 96 | 0 | 0 | **PASS** |
| **Regression: Tugas & Kuis**| `tests/Feature/TugasKuisTest.php` | 9 | 69 | 0 | 0 | **PASS** |
| **TOTAL KESELURUHAN** | **6 Test Suite** | **80** | **249** | **0** | **0** | **100% PASS** |

---

## 16. FINGERPRINT DATABASE UTAMA SEBELUM DAN SESUDAH

Pemeriksaan database utama `elearning` dijalankan menggunakan script verifikasi deterministik `php database/scripts/step_a_3/verify_rollback.php --db=elearning --allow-primary-audit`:

```
================================================================================
STEP A.3.1.1 — ROLLBACK INTEGRITY VERIFICATION REPORT
================================================================================
Database Diperiksa  : elearning (Conn ID: 516, User: root@localhost)
FOREIGN_KEY_CHECKS  : AKTIF (1) [PASS]
Master Rows         : 68 / 68 [PASS]
Target Rows         : 184 / 184 [PASS]
Total Keseluruhan   : 252 / 252 [PASS]
Foreign Keys        : 35 / 35 [PASS]
Master Fingerprint  : ac8542952b07fdf69c6ad80e768c4ef56da2b6be495b8cd6579d934481e7bedf [MATCH]
DB Full Fingerprint : 3b97153ed2797ff85dbd2a6d7f1e71bb8fb0103d154e4e4fd24a38ddc531b06d [MATCH]
Status Integritas   : SEMPURNA (ROLLBACK UTUH SESUAI BASELINE)
================================================================================
```

**Kesimpulan Audit Database Utama:**
- Total tabel: Tepat 23 tabel (tidak ada tabel riwayat yang masuk ke database utama).
- Total baris fisik: Tepat 252 baris.
- Master Fingerprint: `ac8542952b07fdf69c6ad80e768c4ef56da2b6be495b8cd6579d934481e7bedf` (COCOK).
- Full Database Fingerprint: `3b97153ed2797ff85dbd2a6d7f1e71bb8fb0103d154e4e4fd24a38ddc531b06d` (COCOK).
- Terbukti secara matematis bahwa database utama `elearning` tidak pernah termutasi selama seluruh proses migrasi dan pengujian STEP B.1.5.

---

## 17. STATUS GIT HEAD, STAGING, DAN WORKING TREE

- **Commit HEAD:** `ea8d7e5b8330e5abd3f7f992b252c999a0bc20e4` (Tepat sama dengan baseline).
- **Staging Area:** 0 file (`git diff --cached` bernilai kosong).
- **Whitespace Issues:** 0 error (`git diff --check` bersih 100%).
- **File Modifikasi (13 file):**
  - `app/Http/Controllers/Guru/KuisController.php`
  - `app/Http/Controllers/Guru/TugasController.php`
  - `app/Http/Requests/Guru/NilaiKuisIsianRequest.php`
  - `app/Http/Requests/Guru/NilaiTugasRequest.php`
  - `app/Models/JawabanKuis.php`
  - `app/Models/PengumpulanTugas.php`
  - `app/Providers/AuthServiceProvider.php`
  - `app/Services/KuisService.php`
  - `resources/views/guru/kuis/hasil-detail.blade.php`
  - `resources/views/guru/tugas/penilaian.blade.php`
  - `resources/views/layouts/_sidebar-admin.blade.php`
  - `routes/web.php`
  - `tests/Feature/TugasKuisTest.php`
- **File Baru Terdaftar (Allowlist Batch 1):**
  - Migration (2 file): `database/migrations/2026_11_18_000001_...` & `2026_11_18_000002_...`
  - Models (2 file): `RiwayatPenilaianTugas.php`, `RiwayatPenilaianKuisIsian.php`
  - Services (1 file): `TugasGradingService.php`
  - Policies (2 file): `PengumpulanTugasPolicy.php`, `JawabanKuisPolicy.php`
  - Admin Controller & Requests (3 file): `KoreksiNilaiController.php`, `AdminNilaiTugasRequest.php`, `AdminNilaiKuisIsianRequest.php`
  - Blade Views (5 file): `resources/views/admin/koreksi/*` & `components/riwayat-penilaian-table.blade.php`
  - Feature Tests (4 file): `tests/Feature/*HistoryTest.php`, `AdminKoreksiNilaiTest.php`, `ConcurrencyPenilaianTest.php`

---

## 18. DAFTAR ACCEPTANCE CRITERIA (30 AC)

Sesuai instruksi Project Owner, status pengujian dibedakan secara tegas antara pembuktian otomatis via runtime testing dan pembuktian via inspeksi statis/desain arsitektur:

| AC ID | Deskripsi Kriteria | Metode Pembuktian | Status |
| :---: | :--- | :--- | :---: |
| **AC-01** | Guru memberikan nilai pertama tugas | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-02** | Guru merevisi nilai tugas dengan OCC matching | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-03** | Guru memberikan poin pertama kuis esai | Runtime Test (`PenilaianKuisHistoryTest`) | **PASS** |
| **AC-04** | Guru merevisi poin kuis esai dengan OCC matching | Runtime Test (`PenilaianKuisHistoryTest`) | **PASS** |
| **AC-05** | Validasi batas nilai minimum (0) dan maksimum (100) | Runtime Test (`NilaiValidationTest`) | **PASS** |
| **AC-06** | Normalisasi otomatis format desimal koma ke titik | Runtime Test (`NilaiValidationTest` & Feature) | **PASS** |
| **AC-07** | Poin esai melebihi bobot soal ditolak (422) | Runtime Test (`PenilaianKuisHistoryTest`) | **PASS** |
| **AC-08** | Invarian semantik: `is_benar` esai WAJIB bernilai `NULL` | Runtime Test (`PenilaianKuisHistoryTest`) | **PASS** |
| **AC-09** | Replay idempotent UUID identik tidak menduplikasi baris | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-10** | Replay UUID sama dengan payload berbeda ditolak (409) | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-11** | Target collision UUID sama pada submission lain ditolak (409) | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-12** | Actor collision UUID sama oleh user lain ditolak (409) | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-13** | Guru lain di luar rombel ditolak (403 Forbidden) | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-14** | Siswa dilarang memanggil endpoint penilaian (403 Forbidden) | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-15** | Admin mengoreksi nilai tugas dengan alasan valid | Runtime Test (`AdminKoreksiNilaiTest`) | **PASS** |
| **AC-16** | Admin mengoreksi poin kuis esai & rekalkulasi atomik | Runtime Test (`AdminKoreksiNilaiTest`) | **PASS** |
| **AC-17** | Alasan koreksi admin < 10 karakter ditolak (422) | Runtime Test (`AdminKoreksiNilaiTest`) | **PASS** |
| **AC-18** | Snapshot nilai sebelum dan sesudah tercatat akurat | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-19** | Snapshot catatan sebelum dan sesudah tugas tersimpan | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-20** | Urutan revisi berurutan (1, 2, 3...) tanpa gap | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-21** | Request revisi dengan OCC stale ditolak (409 Conflict) | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-22** | Concurrency dual-connection: row lock & stale update OCC | Runtime Test (`ConcurrencyPenilaianTest`) | **PASS** |
| **AC-23** | Deadlock retry transparan hingga 3 kali | Inspeksi Statis & Kode (`DB::transaction(..., 3)`) | **PASS (Static)** |
| **AC-24** | Penanganan lock wait timeout (MySQL Error 1205) | Runtime Test (`ConcurrencyPenilaianTest`) | **PASS** |
| **AC-25** | Database rollback utuh saat pencatatan audit gagal | Runtime Test (`PenilaianTugasHistoryTest` & Kuis) | **PASS** |
| **AC-26** | Commit ambigu klien dipulihkan via idempotent replay | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-27** | Rekalkulasi nilai akhir kuis terhitung atomik & proporsional | Runtime Test (`PenilaianKuisHistoryTest`) | **PASS** |
| **AC-28** | Nilai kuis tetap `NULL` selama ada esai belum dinilai | Runtime Test (`PenilaianKuisHistoryTest` & TugasKuis) | **PASS** |
| **AC-29** | Otorisasi riwayat: Guru lama hanya baca miliknya, Siswa 403 | Runtime Test (`PenilaianTugasHistoryTest`) | **PASS** |
| **AC-30** | Browser multi-tab UUID isolation via frontend FSM | Inspeksi Statis (`crypto.randomUUID()` per modal mount) | **PASS (Static)** |

---

## 19. RISIKO RESIDUAL

1. **Migrasi Fisik ke Database Utama:**
   - Dua migration baru (`2026_11_18_000001` dan `2026_11_18_000002`) belum dijalankan di database produksi `elearning`. Eksekusi fisik ke database utama wajib menunggu persetujuan resmi dan prosedur window rilis dari Project Owner.
2. **Ketergantungan Data Masa Depan (Batch 2):**
   - Fitur penilaian Batch 1 telah mengantisipasi riwayat pengajaran guru (`actor_role_at_action`, `actor_name_snapshot`, pemisahan Guru Lama vs Guru Baru via `latestRiwayat`). Namun integrasi penuh riwayat penugasan guru secara formal baru akan diimplementasikan pada skema Batch 2.

---

## 20. REKOMENDASI IZIN TAHAP BERIKUTNYA

Berdasarkan seluruh hasil pengujian dan verifikasi:
1. **Status Batch 1:** Dinyatakan **LULUS UJI SECARA SEMPURNA (100% PASS)** tanpa ada cacat desain atau regresi fungsi operasional yang tersisa.
2. **Kesiapan Database Utama:** Skema migration terbukti kompatibel penuh dengan MySQL 8.0.30, tidak memuat DDL destruktif, dan menerapkan foreign key `RESTRICT` yang melindungi integritas audit.
3. **Rekomendasi untuk Project Owner:**
   - Menyetujui hasil validasi isolasi STEP B.1.5.
   - Memberikan arahan untuk prosedur staging git yang terkontrol (misal: 3 commit atomik terpisah untuk migration, backend/frontend, dan test suite).
   - Menjadwalkan persetujuan eksekusi migration fisik pada database utama `elearning`.

---

## 21. PERNYATAAN STOP CONDITION

Sesuai instruksi mutlak Bagian 14:
- Database utama `elearning` **TIDAK MENGALAMI PERUBAHAN APAPUN**.
- Tidak ada akun baru yang dibuat pada database utama.
- Tidak ada perintah `git add`, `git commit`, `git push`, `git reset`, atau `git checkout` yang dijalankan.
- Repositori berada dalam kondisi bersih dan terkendali.
- **Eksekusi DIHENTIKAN SEGERA pada titik ini untuk menunggu peninjauan dan arahan Project Owner.**
