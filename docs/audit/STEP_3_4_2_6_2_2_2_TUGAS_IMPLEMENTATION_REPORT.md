# LAPORAN IMPLEMENTASI STEP 3.4.2.6.2.2.2
## SAFE FILE REPLACEMENT — GURU TUGAS CONTROLLER
### E-LEARNING MH YASIN

**Workspace:** `R:\laragon\www\E-Learning`  
**Branch:** `main`  
**Baseline HEAD:** `158641441fc117f9f5563835a18d61a97d6bd2fa` (`1586414`)  
**Scope:** Controlled Implementation & Testing — `Guru\TugasController@update`  
**Status:** **IMPLEMENTED & VERIFIED (PASS - 100% ZERO REGRESSION)**  
**Tanggal:** 12 November 2026

---

## 1. RINGKASAN EKSEKUTIF

Implementasi mekanisme penggantian file soal tugas yang aman (Safe File Replacement) pada controller `app/Http/Controllers/Guru/TugasController.php` telah selesai dilaksanakan dan diverifikasi secara komprehensif.

Implementasi ini menyelesaikan seluruh potensi kerentanan siklus hidup file soal tugas:
1. **Pencegahan Berkas Hilang Sebelum Database Terupdate (`SEC-REP-01`):** File lama tidak lagi dihapus sebelum transaksi database berhasil. Penghapusan file lama ditunda hingga transaksi database selesai di-commit (`post-commit cleanup`).
2. **Pencegahan Berkas Yatim Akibat Transaksi Gagal (`SEC-REP-02`):** File baru yang sempat diunggah ke disk `private` dihapus secara otomatis melalui mekanisme kompensasi rollback jika transaksi database mengalami kegagalan.
3. **Atomisitas Pembaruan Metadata dan File (`SEC-REP-03`):** Seluruh mutasi database dibungkus dalam `DB::transaction(...)`.
4. **Pencegahan Race Condition Pembaruan Bersamaan (`SEC-REP-04`):** Menggunakan `lockForUpdate()` pada record `Tugas`, mengambil path berkas lama dari baris terkunci, dan mengevaluasi ulang otorisasi guru pada record terkunci.
5. **Penanganan Eksplisit Return Value `false` pada Filesystem:** Mengatasi perilaku default Laravel (`'throw' => false`) dengan memeriksa nilai balik boolean pada saat kompensasi rollback maupun pembersihan berkas lama pasca-commit.
6. **Pelacakan Audit Transaksi Gagal:** Menyertakan `new_path` dalam log transaksi database gagal untuk mencegah berkas yatim tanpa identitas.
7. **Kompatibilitas File Legacy:** Mendukung pembersihan berkas lama pada disk `public` jika berkas lama berasal dari data sebelum migrasi private storage.

---

## 2. ANALISIS ALUR: SEBELUM VS SESUDAH PERBAIKAN

### A. Alur Sebelum Perbaikan (Rentan)
```mermaid
sequenceDiagram
    autonumber
    actor Guru
    participant Controller as TugasController@update
    participant Disk as Storage (private/public)
    participant DB as Database (tugas)

    Guru->>Controller: Submit update dengan file_soal baru
    Controller->>Disk: Simpan file baru ke private
    Controller->>Disk: HAPUS FILE LAMA SEBELUM UPDATE DB!
    Note over Controller,Disk: Jika proses di bawah gagal, file lama SUDAH HILANG
    Controller->>DB: Update metadata & file_soal (tanpa transaction & lock)
    Note over DB: Jika update DB gagal, file baru jadi orphan dan file lama sudah hilang!
    Controller-->>Guru: Redirect ke index
```

### B. Alur Sesudah Perbaikan (Aman - Two-Phase Replacement)
```mermaid
sequenceDiagram
    autonumber
    actor Guru
    participant Controller as TugasController@update
    participant Disk as Storage (private/public)
    participant DB as Database (InnoDB lock)

    Guru->>Controller: Submit update dengan file_soal baru
    Controller->>Disk: 1. Simpan file baru ke disk private (pre-transaction)
    Controller->>DB: 2. Mulai DB::transaction
    Controller->>DB: 3. SELECT ... FOR UPDATE (kunci baris Tugas)
    Controller->>Controller: 4. Evaluasi ulang otorisasi guru pada record terkunci
    Controller->>Controller: 5. Catat old_path dari record terkunci
    Controller->>DB: 6. Update metadata & file_soal baru
    alt Transaksi Berhasil
        DB->>Controller: Commit transaksi
        Controller->>Disk: 7. Hapus file lama pasca-commit (private lalu fallback public)
        Note over Controller,Disk: Cek return false & catch exception -> catat Log::warning
        Controller-->>Guru: Redirect ke index tugas dengan pesan sukses
    else Transaksi Gagal / Exception
        DB->>Controller: Rollback database (record kembali utuh)
        Controller->>Disk: Kompensasi Rollback: Hapus file baru dari private disk
        Note over Controller,Disk: Cek return false & catch exception -> catat Log::error
        Controller->>Controller: Catat Log::error transaksi gagal dengan new_path & tugas_id
        Controller-->>Guru: Lempar ulang exception utama (500 / error response)
    end
```

---

## 3. PERUBAHAN KODE SUMBER

### File: `app/Http/Controllers/Guru/TugasController.php`

**Penambahan Import:**
```php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
```

**Refactor Method `update(TugasRequest $request, Tugas $tugas)`:**
```php
    public function update(TugasRequest $request, Tugas $tugas)
    {
        if ($tugas->pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk tugas ini.');
        }

        $newFilePath = null;
        if ($request->hasFile('file_soal')) {
            $newFilePath = $request->file('file_soal')->store('tugas', 'private');
        }

        $oldFilePath = null;

        try {
            DB::transaction(function () use ($request, $tugas, $newFilePath, &$oldFilePath) {
                $lockedTugas = Tugas::where('id', $tugas->id)->lockForUpdate()->first();
                if (!$lockedTugas) {
                    abort(404, 'Data tugas tidak ditemukan.');
                }

                if ($lockedTugas->pengajaran->guru_id !== auth()->id()) {
                    abort(403, 'Anda tidak memiliki hak akses untuk tugas ini.');
                }

                $oldFilePath = $lockedTugas->file_soal;

                $data = [
                    'pengajaran_id'     => $request->pengajaran_id,
                    'judul'             => $request->judul,
                    'deskripsi'         => $request->deskripsi,
                    'tipe_pengumpulan'  => $request->tipe_pengumpulan,
                    'batas_pengumpulan' => $request->batas_pengumpulan,
                ];

                if ($newFilePath) {
                    $data['file_soal'] = $newFilePath;
                }

                $lockedTugas->update($data);
            });
        } catch (\Throwable $e) {
            // Kompensasi rollback: Jika berkas baru sudah tertulis tapi transaksi DB gagal, hapus berkas baru
            if ($newFilePath) {
                try {
                    if (Storage::disk('private')->exists($newFilePath)) {
                        $deleted = Storage::disk('private')->delete($newFilePath);
                        if (!$deleted) {
                            Log::error('Gagal membersihkan berkas soal baru setelah rollback database', [
                                'tugas_id' => $tugas->id,
                                'new_path' => $newFilePath,
                                'error'    => 'Storage delete returned false',
                            ]);
                        }
                    }
                } catch (\Throwable $cleanupEx) {
                    Log::error('Gagal membersihkan berkas soal baru setelah rollback database', [
                        'tugas_id' => $tugas->id,
                        'new_path' => $newFilePath,
                        'error'    => $cleanupEx->getMessage(),
                    ]);
                }
            }

            Log::error('Pembaruan tugas gagal dalam transaksi database', [
                'tugas_id' => $tugas->id,
                'guru_id'  => auth()->id(),
                'new_path' => $newFilePath,
                'error'    => $e->getMessage(),
            ]);

            throw $e;
        }

        // Setelah transaksi DB berhasil di-commit: Hapus berkas lama secara aman
        if ($newFilePath && $oldFilePath && $oldFilePath !== $newFilePath) {
            try {
                $deleted = false;
                if (Storage::disk('private')->exists($oldFilePath)) {
                    $deleted = Storage::disk('private')->delete($oldFilePath);
                } elseif (Storage::disk('public')->exists($oldFilePath)) {
                    $deleted = Storage::disk('public')->delete($oldFilePath);
                }

                if (!$deleted && (Storage::disk('private')->exists($oldFilePath) || Storage::disk('public')->exists($oldFilePath))) {
                    Log::warning('Gagal menghapus berkas soal lama setelah pembaruan database berhasil', [
                        'tugas_id' => $tugas->id,
                        'old_path' => $oldFilePath,
                        'error'    => 'Storage delete returned false',
                    ]);
                }
            } catch (\Throwable $deleteOldEx) {
                // Catat kegagalan pembersihan berkas lama; jangan batalkan respon pengguna
                Log::warning('Gagal menghapus berkas soal lama setelah pembaruan database berhasil', [
                    'tugas_id' => $tugas->id,
                    'old_path' => $oldFilePath,
                    'error'    => $deleteOldEx->getMessage(),
                ]);
            }
        }

        return redirect()->route('guru.tugas.index', ['pengajaran_id' => $request->pengajaran_id])
            ->with('success', 'Data tugas berhasil diperbarui.');
    }
```

---

## 4. PENGUJIAN & TEST SUITE

Dibuat test suite baru yang komprehensif pada [SafeFileReplacementTugasTest.php](file:///r:/laragon\www\E-Learning\tests\Feature\SafeFileReplacementTugasTest.php) dengan 10 skenario pengujian wajib:

| No | Skenario Uji | Deskripsi Uji | Hasil |
|:--:|---|---|:---:|
| 1 | `test_replacement_success_stores_new_file_and_deletes_old_file_after_commit` | Guru mengunggah file soal baru. Database menunjuk file baru, file baru ada di disk private, dan file lama terhapus pasca-commit. | **PASS** |
| 2 | `test_metadata_update_without_new_file_preserves_old_file_and_path` | Guru memperbarui judul/instruksi/tipe tanpa upload file baru. `file_soal` dan file fisik lama tetap utuh. | **PASS** |
| 3 | `test_legacy_public_file_replacement_cleans_up_from_public_disk` | Tugas dengan file lama pada disk public diganti. File baru disimpan di private dan file lama di disk public terhapus. | **PASS** |
| 4 | `test_replacement_succeeds_even_if_old_file_is_physically_missing` | File fisik lama hilang dari storage. Penggantian file baru tetap berjalan normal tanpa error. | **PASS** |
| 5 | `test_database_failure_triggers_compensating_rollback_deleting_new_file` | Update database gagal di tengah transaksi. File baru dihapus via compensating rollback; file lama dan database tetap utuh. | **PASS** |
| 6 | `test_old_file_deletion_failure_does_not_abort_database_or_response` | Penghapusan file lama pasca-commit melempar exception storage. Warning dicatat di log; database tetap terupdate dan respons sukses ke pengguna tidak dibatalkan. | **PASS** |
| 7 | `test_unauthorized_teacher_cannot_replace_tugas_file` | Guru lain mencoba mengganti file tugas milik guru pemilik (baik dengan `pengajaran_id` pemilik maupun miliknya). Akses ditolak 403; data dan file fisik tidak berubah. | **PASS** |
| 8 | `test_compensating_rollback_delete_returns_false_logs_error_and_identifies_leftover_file` | Kompensasi rollback mengembalikan `false` tanpa exception. Error tercatat di log beserta `tugas_id` dan `new_path`. Berkas tertinggal dapat diidentifikasi. | **PASS** |
| 9 | `test_old_file_cleanup_delete_returns_false_logs_warning_and_keeps_database_updated` | Penghapusan file lama pasca-commit mengembalikan `false`. Log warning tercatat dengan `old_path`; database tetap mengacu ke file baru dan respons sukses. | **PASS** |
| 10 | `test_compensating_rollback_delete_throws_exception_logs_error_and_rethrows_main_exception` | Kompensasi rollback melempar exception disk. Exception kompensasi dicatat di log dan exception utama transaksi database tetap dilempar ulang (tidak tertelan). | **PASS** |

---

## 5. HASIL VERIFIKASI PENGUJIAN LENGKAP

### A. Uji Terfokus `SafeFileReplacementTugasTest`
```bash
php artisan test --filter=SafeFileReplacementTugasTest

   PASS  Tests\Feature\SafeFileReplacementTugasTest
  ✓ replacement success stores new file and deletes old file after commit        0.32s  
  ✓ metadata update without new file preserves old file and path                 0.06s  
  ✓ legacy public file replacement cleans up from public disk                    0.08s  
  ✓ replacement succeeds even if old file is physically missing                  0.05s  
  ✓ database failure triggers compensating rollback deleting new file            0.08s  
  ✓ old file deletion failure does not abort database or response                0.06s  
  ✓ unauthorized teacher cannot replace tugas file                               0.09s  
  ✓ compensating rollback delete returns false logs error and identifies leftover file 0.06s  
  ✓ old file cleanup delete returns false logs warning and keeps database updated 0.07s  
  ✓ compensating rollback delete throws exception logs error and rethrows main exception 0.06s  

  Tests:    10 passed (65 assertions)
  Duration: 1.15s
```

### B. Uji Regresi Modul Terkait
- `MateriVideoTest`: **10 passed (44 assertions)** — 1.00s.
- `TugasKuisTest`: **9 passed (69 assertions)** — 1.35s.
- `FileStorageSecurityTest`: **5 passed (37 assertions)** — 1.26s.
- `SafeFileReplacementMateriTest`: **9 passed (61 assertions)** — 1.03s.

### C. Full Test Suite Regression (`php artisan test`)
```bash
php artisan test

  Tests:    226 passed (1264 assertions)
  Duration: 17.50s
```
*Hasil:* Dari 216 test sebelumnya, bertambah 10 test baru menjadi **226 passed (1.264 assertions)**, seluruhnya lolos 100% tanpa kegagalan.

### D. Code Hygiene & Format
- `git diff --check`: **0 whitespace errors / warnings**.

---

## 6. ANALISIS RISIKO DAN KETERBATASAN KONKURENSI

1. **Jaminan Row-Level Lock (`lockForUpdate`):**
   - Transaksi menggunakan exclusive lock InnoDB (`SELECT ... FOR UPDATE`), sehingga request konkuren yang mencoba memperbarui baris `Tugas` yang sama akan diserialisasi oleh database engine.
   - Request kedua baru membaca baris tugas setelah transaksi request pertama commit, memastikan file lama yang diambil request kedua adalah file hasil update request pertama, bukan file usang.
   - Karena operasi I/O file (penulisan ke disk dan penghapusan pasca-commit) dilakukan di luar transaksi database, durasi *lock retention* sangat singkat (hanya beberapa milidetik untuk query SQL), meminimalkan risiko *lock wait timeout*.
2. **Keterbatasan Lingkungan:**
   - Single-process PHPUnit runtime tidak dapat menjalankan simulasi konkuren multi-threading simultan dalam satu execution cycle. Pengujian memvalidasi integritas isolasi transaksi, mocking deterministik, dan urutan pemanggilan.
   - Jika terjadi network filesystem latency ekstrem pada disk private, file baru yang ditulis sebelum transaksi dapat tertunda; namun karena file ditulis sebelum transaksi dibuka, hal ini tidak menyebabkan database terkunci.

---

## 7. STATUS DATABASE & WORKING TREE GIT

### A. Database Utama (`elearning`)
Database utama dipastikan tidak tersentuh dan terisolasi dari proses pengujian:
```text
materi_count: 0
users_count:  8
tugas_count:  48
```
Tidak ada schema migration atau perubahan tabel yang dilakukan.

### B. Git Status (`git status --short`)
```text
 M app/Http/Controllers/Admin/PenggunaController.php
 M app/Http/Controllers/Guru/MateriController.php
 M app/Http/Controllers/Guru/TugasController.php
 M app/Models/User.php
?? docs/audit/STEP_3_4_1_3_COMMIT_REPORT.md
?? docs/audit/STEP_3_4_2_4_COMMIT_REPORT.md
?? docs/audit/STEP_3_4_2_5_POST_COMMIT_SECURITY_AUDIT.md
?? docs/audit/STEP_3_4_2_6_1_FILE_LIFECYCLE_DEEP_AUDIT.md
?? docs/audit/STEP_3_4_2_6_2_1_CORRECTIVE_FIX_REPORT.md
?? docs/audit/STEP_3_4_2_6_2_1_CORRECTIVE_REVIEW.md
?? docs/audit/STEP_3_4_2_6_2_1_IMPLEMENTATION_REPORT.md
?? docs/audit/STEP_3_4_2_6_2_2_1_MATERI_CORRECTIVE_REVIEW.md
?? docs/audit/STEP_3_4_2_6_2_2_1_MATERI_DELETE_FAILURE_FIX_REPORT.md
?? docs/audit/STEP_3_4_2_6_2_2_1_MATERI_IMPLEMENTATION_REPORT.md
?? docs/audit/STEP_3_4_2_6_2_2_2_TUGAS_IMPLEMENTATION_REPORT.md
?? docs/audit/STEP_3_4_2_6_2_2_FILE_REPLACEMENT_AUDIT.md
?? tests/Feature/SafeFileReplacementMateriTest.php
?? tests/Feature/SafeFileReplacementTugasTest.php
?? tests/Feature/UserDeletionProtectionTest.php
```

- **Branch aktif:** `main`
- **Commit HEAD:** `158641441fc117f9f5563835a18d61a97d6bd2fa`
- **Status Batasan:** Tidak ada commit atau push yang dilakukan.

---

## 8. KESIMPULAN & STOP CONDITION

Implementasi Step 3.4.2.6.2.2.2 telah selesai, seluruh pengujian lolos, dan dokumentasi telah tersusun lengkap.

Sesuai instruksi **STOP CONDITION**:
- Tidak ada commit atau push yang dilakukan.
- Tidak melanjutkan ke `Siswa\TugasController`.
- Menunggu review dan persetujuan pengguna untuk langkah berikutnya.
