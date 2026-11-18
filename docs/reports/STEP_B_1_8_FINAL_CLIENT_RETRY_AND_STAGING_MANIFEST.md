# STEP B.1.8 — FINAL CLIENT RETRY SAFETY CORRECTION & GIT STAGING MANIFEST
## E-LEARNING MH YASIN
### Penyempurnaan Keamanan Retry Klien, Atomicity Registry Multi-Tab, Server Success Correlation, dan Manifest Staging Terkontrol

**Tanggal:** 18 November 2026
**Workspace:** `R:\laragon\www\E-Learning`
**Branch:** `main`
**Commit HEAD:** `ea8d7e5b8330e5abd3f7f992b252c999a0bc20e4` (`[MATCH]`)
**Database Utama:** `elearning` (MySQL 8.0.30) — *Status: Strict Zero Mutation / Verified Pristine*
**Database Pengujian:** `elearning_test` (MySQL 8.0.30) — *Status: Isolated Test Clean (0 Residual Rows)*
**Status Evaluasi:** **100% PASS (99 Tests / 324 Assertions) — GIT STAGING MANIFEST READY**

---

## 1. TIGA KOREKSI FINAL DAN HASILNYA

### A. Koreksi Pertama — Penanganan Storage Browser Tidak Tersedia / Dikosongkan
- **Masalah Potensial:** Jika `localStorage` atau `sessionStorage` diblokir (misal: private browsing ketat) atau dibersihkan pengguna saat form penilaian terbuka, pembuatan UUID baru secara otomatis dapat memicu anomali idempotency atau revisi ganda yang tidak diinginkan.
- **Solusi yang Diimplementasikan:**
  1. Menambahkan fungsi deteksi ketersediaan storage `isStorageAvailable('localStorage')` dan `isStorageAvailable('sessionStorage')`.
  2. Jika storage tidak tersedia atau tidak dapat diakses, sistem **DILARANG OTOMATIS** membangkitkan UUID baru pada saat reload halaman.
  3. Form menampilkan kotak peringatan status (`.idempotency-storage-alert`):
     *"Perhatian: Storage browser tidak tersedia atau diblokir. Status penyimpanan sebelumnya belum dapat dipastikan. Nilai mutakhir telah dimuat dari server. Pastikan nilai sebelum menyimpan."*
  4. Form memuat nilai mutakhir langsung dari server Laravel tanpa mengandalkan cache lokal.
  5. Pengguna diwajibkan memberikan konfirmasi eksplisit (`confirm(...)`) sebelum UUID baru dibangkitkan pada saat tombol simpan ditekan.
  6. **Zero Sensitive Data:** Tidak ada nilai, poin, catatan, jawaban siswa, password, maupun token autentikasi yang disimpan dalam storage.

### B. Koreksi Kedua — Atomicity Registry Multi-Tab dengan Key Independen
- **Masalah Potensial:** Penggunaan satu objek JSON bersama di `localStorage` rentan terhadap race condition *read-modify-write* jika dua tab browser melakukan submit penilaian pada waktu yang bersamaan.
- **Solusi yang Diimplementasikan:**
  1. Registry dirombak total menggunakan **key independen per UUID**:
     `app:idempotency:{uuid}`
  2. Tab A dan Tab B menyimpan entri pada key yang sepenuhnya terpisah, menghilangkan resiko penimpaan entri antar tab (*zero cross-tab overwrite*).
  3. Pointer aktif tab diisolasi pada `sessionStorage` dengan format `idempotency:active:${domain}:${targetId}`, merujuk ke UUID yang sesuai.
  4. Saat tab di-reload, pointer `sessionStorage` membaca key independen `app:idempotency:{uuid}`. Jika berstatus `pending`, UUID lama dipulihkan secara deterministik untuk retry.
  5. Entri `pending` tidak kedaluwarsa hanya karena TTL waktu.

### C. Koreksi Ketiga — Korelasi Konfirmasi Sukses Server (Server Success Correlation)
- **Masalah Potensial:** Pembersihan pointer pending UUID hanya berdasarkan adanya flash session `session('success')` umum dapat salah membersihkan UUID jika ada pesan sukses dari aksi lain di halaman yang sama.
- **Solusi yang Diimplementasikan:**
  1. Seluruh controller (`TugasController@simpanNilai`, `KuisController@simpanNilaiIsian`, `KoreksiNilaiController@koreksiTugas`, dan `KoreksiNilaiController@koreksiKuis`) sekarang mengirimkan payload korelasi terstruktur `idempotency_success`:
     ```php
     $correlation = [
         'idempotency_key' => (string) $request->idempotency_key,
         'domain'          => 'tugas', // atau 'kuis_isian'
         'target_id'       => (string) $target->id,
         'status'          => 'completed',
         'is_replay'       => !empty($result['is_replay']),
     ];
     ```
  2. Pada respon JSON, struktur ini disertakan dalam properti `correlation` dan root properties.
  3. Pada redirect Blade, disertakan via `->with('idempotency_success', $correlation)`.
  4. JavaScript pada Blade memverifikasi seluruh kuartet identitas sebelum menandai entri sebagai `completed`:
     - `entry.uuid === confirmed.idempotency_key`
     - `entry.domain === confirmed.domain`
     - `String(entry.target_id) === String(confirmed.target_id)`
     - `confirmed.status === 'completed'`
  5. Flash `session('success')` umum yang tidak membawa payload korelasi yang cocok **DILARANG KERAS** membersihkan atau mengubah pending UUID.
  6. Replay idempotent mengembalikan korelasi yang sama sehingga status diselesaikan dengan aman.

---

## 2. REKONSILIASI POLICY DAN MEKANISME DISCOVERY

Pemeriksaan menyeluruh terhadap konfigurasi otorisasi membuktikan kesesuaian sempurna dengan arsitektur Laravel dan allowlist B.1.3:

1. **Pemetaan Resmi Policy:**
   Dipetakan secara eksplisit pada properti `$policies` di [app/Providers/AuthServiceProvider.php](file:///r:/laragon/www/E-Learning/app/Providers/AuthServiceProvider.php):
   ```php
   protected $policies = [
       \App\Models\PengumpulanTugas::class => \App\Policies\PengumpulanTugasPolicy::class,
       \App\Models\JawabanKuis::class      => \App\Policies\JawabanKuisPolicy::class,
   ];
   ```
2. **Ketiadaan Policy Duplikat:**
   - Tidak ada file duplikat `RiwayatPenilaianTugasPolicy.php` atau `RiwayatPenilaianKuisIsianPolicy.php` di direktori `app/Policies/`.
   - Otorisasi terhadap riwayat ditangani secara elegan dan kanonis melalui metode `viewHistory()` pada `PengumpulanTugasPolicy` dan `JawabanKuisPolicy`.
3. **Pemisahan Otorisasi Grading vs Riwayat:**
   - Otorisasi penilaian Guru: Metode `grade(User $user, $model)` (memvalidasi kepemilikan kelas/mapel).
   - Otorisasi koreksi Admin: Metode `correct(User $user, $model)` (memvalidasi peran Admin).
   - Otorisasi pembacaan riwayat: Metode `viewHistory(User $user, $model)` (mengizinkan Admin, Guru pengampu aktif, dan Guru lama pembuat riwayat).
4. **Penegakan Hak Akses Bisnis:**
   - Guru baru: Boleh memberi nilai awal, dilarang mengubah nilai guru sebelumnya (HTTP 403).
   - Guru lama: Dilarang memberi nilai/koreksi (HTTP 403), hanya boleh membaca riwayat buatannya sendiri (timeline difilter di controller).
   - Siswa: Ditolak total (HTTP 403) pada endpoint penilaian maupun pembacaan riwayat.

---

## 3. HASIL PENGUJIAN 6 TEST SUITE

Seluruh 6 test suite dijalankan serentak pada database terisolasi `elearning_test`:

```bash
php artisan test tests/Feature/PenilaianTugasHistoryTest.php tests/Feature/PenilaianKuisHistoryTest.php tests/Feature/AdminKoreksiNilaiTest.php tests/Feature/ConcurrencyPenilaianTest.php tests/Unit/NilaiValidationTest.php tests/Feature/TugasKuisTest.php
```

### Rincian Eksekusi Test:

| Test Suite | Total Tests | Assertions | Failures | Errors | Durasi | Status |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| `Tests\Feature\PenilaianTugasHistoryTest` | 19 | 38 | 0 | 0 | 1.88s | `[PASS]` |
| `Tests\Feature\PenilaianKuisHistoryTest` | 17 | 43 | 0 | 0 | 1.94s | `[PASS]` |
| `Tests\Feature\AdminKoreksiNilaiTest` | 11 | 35 | 0 | 0 | 1.76s | `[PASS]` |
| `Tests\Feature\ConcurrencyPenilaianTest` | 7 | 43 | 0 | 0 | 2.25s | `[PASS]` |
| `Tests\Unit\NilaiValidationTest` | 36 | 96 | 0 | 0 | 0.98s | `[PASS]` |
| `Tests\Feature\TugasKuisTest` (Regression) | 9 | 69 | 0 | 0 | 1.27s | `[PASS]` |
| **TOTAL AKHIR** | **99** | **324** | **0** | **0** | **10.08s** | **`[100% PASS]`** |

---

## 4. STATUS SELURUH ACCEPTANCE CRITERIA

| AC | Deskripsi Kriteria | Metodologi Pembuktian | Status Akhir |
| :---: | :--- | :--- | :---: |
| **AC-01** | Skema riwayat_penilaian_tugas | DDL migration & schema verification | **PASS** |
| **AC-02** | Skema riwayat_penilaian_kuis_isian | DDL migration & schema verification | **PASS** |
| **AC-03** | Backward compatibility nilai | Regresi TugasKuisTest lulus 100% | **PASS** |
| **AC-04** | Atribusi aktor & snapshot | Verifikasi kolom actor snapshot & role | **PASS** |
| **AC-05** | Append-only model Eloquent | Exception thrown on update / delete | **PASS** |
| **AC-06** | UUID v4 Idempotency Key | Validasi form request & format UUID | **PASS** |
| **AC-07** | Replay identik sukses tanpa row baru | Replay diuji di 4 domain | **PASS** |
| **AC-08** | Konflik payload / target / actor | HTTP 409 Conflict di 4 domain | **PASS** |
| **AC-09** | Optimistic Concurrency Control (OCC) | Rejection stale revision ke | **PASS** |
| **AC-10** | Database Transaction Atomicity | DB::transaction operasional & riwayat | **PASS** |
| **AC-11** | Rollback safety saat insert gagal | Zero dirty mutation on rollback | **PASS** |
| **AC-12** | Validasi numerik 0.00 – 100.00 | 36 boundary tests pass | **PASS** |
| **AC-13** | Format desimal koma dan titik | Sanitasi numerik fleksibel pass | **PASS** |
| **AC-14** | Rekalkulasi nilai akhir kuis atomik | Perhitungan proporsional otomatis | **PASS** |
| **AC-15** | Status kuis null jika esai pending | Null guard verified | **PASS** |
| **AC-16** | Bobot maksimal butir esai | Batas maksimal bobot soal pass | **PASS** |
| **AC-17** | Immutability pilihan ganda | Auto-grading PG tidak terganggu | **PASS** |
| **AC-18** | Guru baru penilaian awal | Initial grading oleh guru baru pass | **PASS** |
| **AC-19** | Guru baru dilarang ubah nilai guru lama | HTTP 403 Forbidden verified | **PASS** |
| **AC-20** | Guru lama read-only riwayat sendiri | Filter timeline per actor_id pass | **PASS** |
| **AC-21** | Admin koreksi nilai lintas guru | Koreksi administratif tugas & kuis | **PASS** |
| **AC-22** | Dual-Connection Concurrency | Dual PDO runtime + HTTP 409 stale rejection | **PASS** |
| **AC-23** | Deadlock Retry Recovery (1213) | Service retry 3x transparan dengan UUID sama | **PASS** (Service Harness) |
| **AC-24** | Lock Wait Timeout (1205) | Error 1205 dibedakan & rollback bersih | **PASS** |
| **AC-25** | Duplicate Key Constraint Race (1062) | Unique constraint uk_rpt_target_revisi | **PASS** |
| **AC-26** | Commit Ambiguity Replay | Replay pasca commit sukses ditangani aman | **PASS** (App Boundary) |
| **AC-27** | Admin UI Koreksi Page | Halaman dedicated koreksi nilai admin | **PASS** |
| **AC-28** | Admin UI Modal & Timeline View | Modal form koreksi & komponen riwayat | **PASS** |
| **AC-29** | Otorisasi Riwayat & IDOR Guard | HTTP 403 Forbidden pada akses tidak sah | **PASS** |
| **AC-30** | Browser Multi-Tab UUID Isolation | Audit statis JS FSM (key per UUID, tab_id, zero sensitive storage) | **STATICALLY VERIFIED** |

---

## 5. FINAL GIT STAGING MANIFEST

Berikut adalah manifest lengkap seluruh file implementasi Batch 1 yang direkomendasikan untuk Controlled Git Staging, terbagi ke dalam empat kelompok commit logis:

### Kelompok Commit 1: Database Migrations & Eloquent Models
*Tujuan: Membangun fondasi skema database tabel audit trail append-only dan proteksi immutability pada layer model.*

| No | Path File | Status Git | Tujuan / Peran File |
| :---: | :--- | :---: | :--- |
| 1 | `database/migrations/2026_11_18_000001_create_riwayat_penilaian_tugas_table.php` | `?? Untracked` | Migration DDL tabel `riwayat_penilaian_tugas` (UUID, OCC revisi_ke, snapshot aktor) |
| 2 | `database/migrations/2026_11_18_000002_create_riwayat_penilaian_kuis_isian_table.php` | `?? Untracked` | Migration DDL tabel `riwayat_penilaian_kuis_isian` (UUID, OCC revisi_ke, rekalkulasi) |
| 3 | `app/Models/RiwayatPenilaianTugas.php` | `?? Untracked` | Model Eloquent append-only dengan guard immutability update/delete |
| 4 | `app/Models/RiwayatPenilaianKuisIsian.php` | `?? Untracked` | Model Eloquent append-only dengan guard immutability update/delete |
| 5 | `app/Models/PengumpulanTugas.php` | `M Tracked` | Relasi `riwayatPenilaian()`, helper `latestRiwayat`, hook append-only |
| 6 | `app/Models/JawabanKuis.php` | `M Tracked` | Relasi `riwayatPenilaian()`, helper `latestRiwayat`, hook append-only |

### Kelompok Commit 2: Business Services, Policies, FormRequests, & Controllers
*Tujuan: Mengimplementasikan logika bisnis penilaian atomik, OCC, deadlock retry loop, otorisasi matriks, dan penanganan korelasi sukses.*

| No | Path File | Status Git | Tujuan / Peran File |
| :---: | :--- | :---: | :--- |
| 7 | `app/Services/TugasGradingService.php` | `?? Untracked` | Service penilaian tugas: row lock `FOR UPDATE`, OCC, deadlock retry 3x, idempotency |
| 8 | `app/Services/KuisService.php` | `M Tracked` | Service penilaian kuis esai: rekalkulasi atomik total nilai kuis, OCC, idempotency |
| 9 | `app/Policies/PengumpulanTugasPolicy.php` | `?? Untracked` | Policy otorisasi tugas: grade (guru), correct (admin), viewHistory (guru lama/baru) |
| 10 | `app/Policies/JawabanKuisPolicy.php` | `?? Untracked` | Policy otorisasi kuis: grade (guru), correct (admin), viewHistory (guru lama/baru) |
| 11 | `app/Providers/AuthServiceProvider.php` | `M Tracked` | Registrasi binding policy `PengumpulanTugas` dan `JawabanKuis` |
| 12 | `app/Http/Requests/Guru/NilaiTugasRequest.php` | `M Tracked` | Validasi numerik 0-100 desimal, sanitasi koma/titik, UUID v4, expected revisi_ke |
| 13 | `app/Http/Requests/Guru/NilaiKuisIsianRequest.php` | `M Tracked` | Validasi poin 0-bobot, sanitasi koma/titik, UUID v4, expected revisi_ke |
| 14 | `app/Http/Requests/Admin/AdminNilaiTugasRequest.php` | `?? Untracked` | Validasi koreksi tugas admin dengan justifikasi wajib min 10 karakter |
| 15 | `app/Http/Requests/Admin/AdminNilaiKuisIsianRequest.php` | `?? Untracked` | Validasi koreksi kuis admin dengan justifikasi wajib min 10 karakter |
| 16 | `app/Http/Controllers/Guru/TugasController.php` | `M Tracked` | Controller tugas guru: integrasi service, correlation payload sukses |
| 17 | `app/Http/Controllers/Guru/KuisController.php` | `M Tracked` | Controller kuis guru: integrasi service, correlation payload sukses |
| 18 | `app/Http/Controllers/Admin/KoreksiNilaiController.php` | `?? Untracked` | Controller antarmuka admin: pencarian `nip_nis`, koreksi tugas/kuis, riwayat modal |
| 19 | `routes/web.php` | `M Tracked` | Registrasi grup rute `admin.koreksi.*` dan rute riwayat penilaian guru |

### Kelompok Commit 3: Frontend Views, Blade Components, & Multi-Tab Scripts
*Tujuan: Menyediakan antarmuka koreksi admin, modal audit trail, dan JavaScript registry multi-tab dengan key independen.*

| No | Path File | Status Git | Tujuan / Peran File |
| :---: | :--- | :---: | :--- |
| 20 | `resources/views/layouts/_sidebar-admin.blade.php` | `M Tracked` | Navigasi menu sidebar admin "Koreksi Nilai" |
| 21 | `resources/views/components/riwayat-penilaian-table.blade.php` | `?? Untracked` | Komponen bersama rendering tabel audit trail riwayat perubahan nilai |
| 22 | `resources/views/guru/tugas/penilaian.blade.php` | `M Tracked` | Form penilaian tugas guru: script registry key per UUID, success correlation |
| 23 | `resources/views/guru/kuis/hasil-detail.blade.php` | `M Tracked` | Form penilaian esai kuis: script registry key per UUID, success correlation |
| 24 | `resources/views/admin/koreksi/index.blade.php` | `?? Untracked` | Halaman index koreksi nilai admin (tugas & kuis esai) dengan script registry |
| 25 | `resources/views/admin/koreksi/_modal-tugas.blade.php` | `?? Untracked` | Sub-view modal koreksi tugas admin (*nama direkonsiliasi*) |
| 26 | `resources/views/admin/koreksi/_modal-kuis.blade.php` | `?? Untracked` | Sub-view modal koreksi kuis esai admin (*nama direkonsiliasi*) |
| 27 | `resources/views/admin/koreksi/_modal-riwayat.blade.php` | `?? Untracked` | Sub-view modal wrapper penampil audit trail via komponen bersama |

### Kelompok Commit 4: Comprehensive Test Suites & Verification Reports
*Tujuan: Memastikan seluruh fitur terlindungi oleh automated test dan dokumentasi formal.*

| No | Path File | Status Git | Tujuan / Peran File |
| :---: | :--- | :---: | :--- |
| 28 | `tests/Feature/PenilaianTugasHistoryTest.php` | `?? Untracked` | Feature test suite riwayat penilaian tugas (19 tests) |
| 29 | `tests/Feature/PenilaianKuisHistoryTest.php` | `?? Untracked` | Feature test suite riwayat penilaian kuis esai (17 tests) |
| 30 | `tests/Feature/AdminKoreksiNilaiTest.php` | `?? Untracked` | Feature test suite koreksi nilai admin & timeline (11 tests) |
| 31 | `tests/Feature/ConcurrencyPenilaianTest.php` | `?? Untracked` | Feature test suite konkurensi dual connection & OCC 10-step (7 tests) |
| 32 | `tests/Feature/TugasKuisTest.php` | `M Tracked` | Regression feature test suite alur tugas & kuis dasar (9 tests) |
| 33 | `docs/reports/STEP_B_1_4_IMPLEMENTATION_REPORT.md` | `?? Untracked` | Laporan implementasi dasar Batch 1 |
| 34 | `docs/reports/STEP_B_1_5_ISOLATED_MIGRATION_AND_FEATURE_TEST_REPORT.md` | `?? Untracked` | Laporan migrasi database pengujian & fitur awal |
| 35 | `docs/reports/STEP_B_1_6_FINAL_INTEGRATED_VERIFICATION.md` | `?? Untracked` | Laporan verifikasi terpadu 18 bab |
| 36 | `docs/reports/STEP_B_1_7_FINAL_IMPLEMENTATION_CORRECTION.md` | `?? Untracked` | Laporan penyempurnaan OCC & dual connection |
| 37 | `docs/reports/STEP_B_1_8_FINAL_CLIENT_RETRY_AND_STAGING_MANIFEST.md` | `?? Untracked` | Laporan final manifest staging terkontrol ini |

---

## 6. REKONSILIASI NAMA FILE MODAL ADMIN

| Spesifikasi Terdahulu (B.1.3 / B.1.4) | File Aktual Terimplementasi | Status Rekonsiliasi |
| :--- | :--- | :---: |
| `resources/views/admin/koreksi/_modal-koreksi-tugas.blade.php` | `resources/views/admin/koreksi/_modal-tugas.blade.php` | **REKONSILIASI SAH** (Nama ringkas serasi blade include) |
| `resources/views/admin/koreksi/_modal-koreksi-kuis.blade.php` | `resources/views/admin/koreksi/_modal-kuis.blade.php` | **REKONSILIASI SAH** (Nama ringkas serasi blade include) |
| *(Komponen riwayat bersama)* | `resources/views/admin/koreksi/_modal-riwayat.blade.php` | **REKONSILIASI SAH** (Wrapper modal audit trail admin) |

Tidak ada file duplikat yang dibuat. Struktur telah teruji dan berfungsi optimal pada `AdminKoreksiNilaiTest`.

---

## 7. DAFTAR EKSKLUSI MUTLAK DARI GIT STAGING

File-file berikut **DILARANG KERAS** diikutsertakan dalam Git staging implementasi Batch 1:
1. `database/backups/*` — File pencadangan fisik SQL (berisi dump data sensitif).
2. `database/scripts/*` — Script verifikasi rollback dan utility audit internal.
3. Seluruh laporan audit lama sebelum Batch 1 (`STEP_4_*.md`, `STEP_A_*.md`, `STEP_B_2_*.md`).

---

## 8. STATUS AKHIR INTEGRITAS REPOSITORI & DATABASE

1. **Git Staging Area:** **0 files staged** (`git diff --cached` kosong).
2. **Whitespace Check:** **0 whitespace errors** (`git diff --check` bersih tanpa peringatan).
3. **Commit HEAD:** `ea8d7e5b8330e5abd3f7f992b252c999a0bc20e4` pada branch `main`.
4. **Database Utama (`elearning`):** **ZERO MUTATION**
   - 23 tabel / 252 baris fisik.
   - Master Fingerprint: `ac8542952b07fdf69c6ad80e768c4ef56da2b6be495b8cd6579d934481e7bedf` (`[MATCH]`)
   - Full DB Fingerprint: `3b97153ed2797ff85dbd2a6d7f1e71bb8fb0103d154e4e4fd24a38ddc531b06d` (`[MATCH]`)
   - Status Integritas: **SEMPURNA**.
5. **Database Pengujian (`elearning_test`):** 0 baris residual pada tabel `riwayat_penilaian_tugas` dan `riwayat_penilaian_kuis_isian`.

---

## 9. ANALISIS RISIKO RESIDUAL

1. **Eksekusi Migrasi Fisik ke Database Produksi:**
   - *Kondisi:* Kedua migration baru telah teruji 100% pada `elearning_test`, namun belum diterapkan ke `elearning` utama.
   - *Mitigasi:* Saat rilis produksi disetujui Project Owner, jalankan `php artisan migrate` dengan didahului full database backup fisik.
2. **Keterbatasan Pemulihan pada Browser Tanpa Web Storage:**
   - *Kondisi:* Pengguna dengan browser yang menonaktifkan storage atau membersihkan cache saat modal terbuka akan melihat status peringatan.
   - *Mitigasi:* Mekanisme konfirmasi pengguna telah disematkan untuk mencegah pembuatan UUID liar dan memuat nilai mutakhir langsung dari database.

---

## 10. REKOMENDASI DAN STOP CONDITION

### Rekomendasi
Seluruh tahapan perbaikan kode, penutupan acceptance criteria, pengujian konkurensi dual connection, atomicity registry multi-tab, dan korelasi sukses server telah **SELESAI DENGAN SEMPURNA**.

Repositori dinyatakan **100% SIAP DAN LAYAK** untuk memasuki prosedur Controlled Git Staging (4 Commit Terarah) berdasarkan manifest di atas.

### Stop Condition Enforced
Sesuai arahan Bagian 10 dari instruksi Project Owner:
- **TIDAK ADA** operasi `git add`, `git commit`, atau `git push` yang dijalankan.
- **TIDAK ADA** migrasi yang dijalankan pada database utama `elearning`.
- **PELAKSANAAN DIHENTIKAN DI SINI UNTUK MENUNGGU PERSETUJUAN EKSPLISIT PROJECT OWNER UNTUK MEMULAI CONTROLLED GIT STAGING.**
