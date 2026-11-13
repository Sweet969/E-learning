# LAPORAN IMPLEMENTASI STEP 3.4.2.6.2.2.3
## SAFE FILE REPLACEMENT — SISWA TUGAS CONTROLLER (`Siswa\TugasController@submit`)
### E-LEARNING MH YASIN

**Workspace:** `R:\laragon\www\E-Learning`  
**Branch:** `main`  
**Baseline HEAD:** `158641441fc117f9f5563835a18d61a97d6bd2fa` (`1586414`)  
**Scope:** Controlled Implementation & Testing — `Siswa\TugasController@submit`  
**Status:** **IMPLEMENTED & VERIFIED (PASS - 100% ZERO REGRESSION)**  
**Tanggal:** 12 November 2026

---

## 1. RINGKASAN EKSEKUTIF

Implementasi mekanisme Safe File Replacement pada pengumpulan tugas siswa ([Siswa\TugasController.php](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/TugasController.php)) telah selesai dilaksanakan dan diverifikasi secara komprehensif.

Implementasi ini menyelesaikan seluruh potensi kerentanan siklus hidup berkas jawaban siswa:
1. **Pencegahan Berkas Jawaban Hilang Sebelum Database Valid (`SEC-REP-01`):** Berkas jawaban lama tidak lagi dihapus sebelum transaksi database berhasil. Penghapusan berkas lama ditunda hingga transaksi database berhasil di-commit secara penuh (`post-commit cleanup`).
2. **Pencegahan Berkas Yatim Akibat Transaksi Gagal (`SEC-REP-02`):** Berkas jawaban baru yang telah terunggah ke disk `private` segera dihapus melalui mekanisme kompensasi rollback jika transaksi database mengalami kegagalan (baik pada submit pertama maupun penggantian jawaban).
3. **Atomisitas Pembaruan Record Pengumpulan (`SEC-REP-03`):** Seluruh mutasi `PengumpulanTugas` dibungkus dalam `DB::transaction(...)`.
4. **Pencegahan Race Condition Pembaruan Bersamaan (`SEC-REP-04`):** Menggunakan `lockForUpdate()` pada parent `Tugas` dan child `PengumpulanTugas`, memastikan serialisasi request konkuren per pasangan siswa-tugas.
5. **Penanganan Eksplisit Return Value `false` pada Storage:** Memeriksa nilai balik boolean pada `Storage::disk(...)->delete()` baik pada kompensasi rollback (`Log::error`) maupun pembersihan pasca-commit (`Log::warning`), mengatasi perilaku default Laravel `'throw' => false`.
6. **Pelacakan Audit Transaksi Gagal:** Menyertakan konteks lengkap (`pengumpulan_tugas_id`, `tugas_id`, `siswa_id`, `new_path`) pada log transaksi gagal tanpa mengekspos informasi sensitif pengguna.
7. **Perlindungan Berkas Jawaban Terhadap Soft Delete:** Memastikan berkas jawaban siswa tetap utuh dan aman di storage privat ketika tugas di-soft-delete oleh guru/admin.

---

## 2. ANALISIS ALUR: SEBELUM VS SESUDAH IMPLEMENTASI

### A. Alur Sebelum Perbaikan (Rentan)
1. Siswa mengirim form submit dengan berkas jawaban baru.
2. Berkas lama dihapus langsung dari storage sebelum record database diperbarui (`SEC-REP-01`).
3. Berkas baru disimpan ke disk `private`.
4. `PengumpulanTugas::updateOrCreate(...)` dijalankan tanpa transaksi (`DB::transaction`) dan tanpa penguncian baris (`lockForUpdate()`).
5. Jika query database gagal, berkas baru menjadi orphan dan berkas lama sudah terlanjur musnah.
6. Pemanggilan `delete()` tidak memeriksa nilai balik boolean `false`.

### B. Alur Sesudah Perbaikan (Aman - Two-Phase Replacement)
1. **Pemeriksaan Pra-Transaksi:**
   - Validasi Form Request (`SubmitTugasRequest`).
   - Pengecekan pendaftaran kelas siswa aktif terhadap tugas.
   - Pengecekan awal batas waktu (`$tugas->isTerlambat()`).
   - Pengecekan awal status penilaian (`$pengumpulan->sudahDinilai()`).
2. **Penyimpanan Berkas Baru (Fase 1):**
   - Jika `tipe_pengumpulan === 'file'` dan request menyertakan berkas, berkas disimpan ke `tugas/jawaban` pada disk `private` dengan path unik sebelum transaksi dibuka.
3. **Transaksi Database & Penguncian Bersusun (Fase 2):**
   - Membuka `DB::transaction(...)`.
   - Mengunci parent `Tugas` dengan `lockForUpdate()`, mengevaluasi ulang batas waktu.
   - Mengunci record `PengumpulanTugas` siswa dengan `lockForUpdate()`, mengevaluasi ulang `sudahDinilai()`.
   - Mencatat `old_path` dari baris terkunci.
   - Mengupdate record jika sudah ada, atau membuat record baru jika pengumpulan pertama.
4. **Kompensasi Rollback Jika Transaksi Gagal:**
   - Menghapus berkas baru dari disk `private`.
   - Memeriksa nilai balik boolean `delete()`. Jika `false`, mencatat `Log::error`.
   - Menangkap exception kompensasi jika storage gagal, mencatat `Log::error`.
   - Mencatat log transaksi database gagal dengan konteks lengkap (`tugas_id`, `siswa_id`, `new_path`).
   - Jika exception merupakan `\DomainException` (misal batas waktu lewat saat lock), mengalihkan kembali dengan pesan error bisnis tanpa melempar 500. Jika exception sistem/database, melempar ulang (`throw $e`).
5. **Pembersihan Berkas Lama Pasca-Commit:**
   - Hanya berjalan jika transaksi berhasil di-commit dan berkas baru berbeda dengan berkas lama.
   - Prioritas hapus pada disk `private`, lalu fallback ke `public` untuk kompatibilitas data legacy.
   - Memeriksa nilai balik boolean `delete()`. Jika `false` dan berkas fisik masih ada, mencatat `Log::warning`.
   - Menangkap exception disk pasca-commit dan mencatat `Log::warning` tanpa membatalkan commit atau respons sukses pengguna.

---

## 3. PERUBAHAN KODE SUMBER

### File: `app/Http/Controllers/Siswa/TugasController.php`

**Penambahan Import:**
```php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
```

**Refactor Method `submit(SubmitTugasRequest $request, Tugas $tugas)`:**
```php
    public function submit(SubmitTugasRequest $request, Tugas $tugas)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas || $tugas->pengajaran->kelas_id !== $kelas->id) {
            abort(403, 'Anda tidak terdaftar di kelas tugas ini.');
        }

        if ($tugas->isTerlambat()) {
            return back()->with('error', 'Batas waktu pengumpulan tugas telah berakhir.');
        }

        $pengumpulan = PengumpulanTugas::where('tugas_id', $tugas->id)
            ->where('siswa_id', $user->id)
            ->first();

        // Jika sudah dinilai, tidak boleh mengumpulkan ulang
        if ($pengumpulan && $pengumpulan->sudahDinilai()) {
            return back()->with('error', 'Tugas Anda sudah dinilai oleh guru dan tidak dapat diubah.');
        }

        $newFilePath = null;
        if ($tugas->tipe_pengumpulan === 'file' && $request->hasFile('file_jawaban')) {
            $newFilePath = $request->file('file_jawaban')->store('tugas/jawaban', 'private');
        }

        $oldFilePath = null;
        $pengumpulanId = $pengumpulan?->id;

        try {
            DB::transaction(function () use ($request, $tugas, $user, $newFilePath, &$oldFilePath, &$pengumpulanId) {
                // Kunci parent Tugas untuk validasi batas waktu dan status
                $lockedTugas = Tugas::where('id', $tugas->id)->lockForUpdate()->first();
                if (!$lockedTugas) {
                    abort(404, 'Data tugas tidak ditemukan.');
                }

                if ($lockedTugas->isTerlambat()) {
                    throw new \DomainException('Batas waktu pengumpulan tugas telah berakhir.');
                }

                // Kunci record pengumpulan siswa jika sudah ada
                $lockedPengumpulan = PengumpulanTugas::where('tugas_id', $lockedTugas->id)
                    ->where('siswa_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedPengumpulan && $lockedPengumpulan->sudahDinilai()) {
                    throw new \DomainException('Tugas Anda sudah dinilai oleh guru dan tidak dapat diubah.');
                }

                $oldFilePath = $lockedPengumpulan?->file_jawaban;

                $data = [
                    'submitted_at' => now(),
                ];

                if ($lockedTugas->tipe_pengumpulan === 'file') {
                    if ($newFilePath) {
                        $data['file_jawaban'] = $newFilePath;
                    } elseif ($lockedPengumpulan) {
                        $data['file_jawaban'] = $lockedPengumpulan->file_jawaban;
                    }
                } elseif ($lockedTugas->tipe_pengumpulan === 'teks') {
                    $data['teks_jawaban'] = $request->input('teks_jawaban');
                } elseif ($lockedTugas->tipe_pengumpulan === 'link_youtube') {
                    $data['link_youtube'] = $request->input('link_youtube');
                }

                if ($lockedPengumpulan) {
                    $lockedPengumpulan->update($data);
                    $pengumpulanId = $lockedPengumpulan->id;
                } else {
                    $data['tugas_id'] = $lockedTugas->id;
                    $data['siswa_id'] = $user->id;
                    $created = PengumpulanTugas::create($data);
                    $pengumpulanId = $created->id;
                }
            });
        } catch (\Throwable $e) {
            // Kompensasi rollback: Jika berkas baru sudah tertulis tapi transaksi DB gagal, hapus berkas baru
            if ($newFilePath) {
                try {
                    if (Storage::disk('private')->exists($newFilePath)) {
                        $deleted = Storage::disk('private')->delete($newFilePath);
                        if (!$deleted) {
                            Log::error('Gagal membersihkan berkas jawaban tugas baru setelah rollback database', [
                                'pengumpulan_tugas_id' => $pengumpulanId,
                                'tugas_id'             => $tugas->id,
                                'siswa_id'             => $user->id,
                                'new_path'             => $newFilePath,
                                'error'                => 'Storage delete returned false',
                            ]);
                        }
                    }
                } catch (\Throwable $cleanupEx) {
                    Log::error('Gagal membersihkan berkas jawaban tugas baru setelah rollback database', [
                        'pengumpulan_tugas_id' => $pengumpulanId,
                        'tugas_id'             => $tugas->id,
                        'siswa_id'             => $user->id,
                        'new_path'             => $newFilePath,
                        'error'                => $cleanupEx->getMessage(),
                    ]);
                }
            }

            if ($e instanceof \DomainException) {
                return back()->with('error', $e->getMessage());
            }

            Log::error('Pengumpulan tugas siswa gagal dalam transaksi database', [
                'pengumpulan_tugas_id' => $pengumpulanId,
                'tugas_id'             => $tugas->id,
                'siswa_id'             => $user->id,
                'new_path'             => $newFilePath,
                'error'                => $e->getMessage(),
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
                    Log::warning('Gagal menghapus berkas jawaban tugas lama setelah pembaruan database berhasil', [
                        'pengumpulan_tugas_id' => $pengumpulanId,
                        'tugas_id'             => $tugas->id,
                        'siswa_id'             => $user->id,
                        'old_path'             => $oldFilePath,
                        'error'                => 'Storage delete returned false',
                    ]);
                }
            } catch (\Throwable $deleteOldEx) {
                // Catat kegagalan pembersihan berkas lama; jangan batalkan respon pengguna
                Log::warning('Gagal menghapus berkas jawaban tugas lama setelah pembaruan database berhasil', [
                    'pengumpulan_tugas_id' => $pengumpulanId,
                    'tugas_id'             => $tugas->id,
                    'siswa_id'             => $user->id,
                    'old_path'             => $oldFilePath,
                    'error'                => $deleteOldEx->getMessage(),
                ]);
            }
        }

        return redirect()->route('siswa.tugas.show', $tugas)
            ->with('success', 'Jawaban tugas Anda berhasil dikumpulkan.');
    }
```

---

## 4. PENGUJIAN FEATURE LENGKAP

Dibuat test suite baru yang komprehensif pada [SafeFileReplacementSiswaTugasTest.php](file:///r:/laragon/www/E-Learning/tests/Feature/SafeFileReplacementSiswaTugasTest.php) dengan 15 skenario pengujian wajib:

| No | Skenario Uji | Deskripsi Uji | Hasil |
|:--:|---|---|:---:|
| 1 | `test_first_submission_success_stores_file_in_private_disk` | Submit pertama berhasil membuat record dan file jawaban tersimpan di disk private. | **PASS** |
| 2 | `test_replacement_success_stores_new_file_and_deletes_old_file_after_commit` | Penggantian jawaban berhasil; database menunjuk file baru dan file lama dibersihkan pasca-commit. | **PASS** |
| 3 | `test_update_without_new_file_preserves_old_file_and_database_path` | Update tanpa file baru (tipe teks) mempertahankan file lama dan path database yang ada. | **PASS** |
| 4 | `test_legacy_public_file_replacement_cleans_up_from_public_disk` | File jawaban legacy pada disk public diganti dan dibersihkan dari disk public. | **PASS** |
| 5 | `test_replacement_succeeds_even_if_old_file_is_physically_missing` | File lama yang hilang secara fisik tidak menghalangi penggantian berkas baru. | **PASS** |
| 6 | `test_database_failure_during_replacement_preserves_old_file_and_path` | Kegagalan update database saat penggantian jawaban mempertahankan file lama dan menghapus file baru via kompensasi. | **PASS** |
| 7 | `test_database_failure_on_first_submission_cleans_up_new_file_and_leaves_no_invalid_record` | Kegagalan insert database saat submit pertama menghapus file baru dan tidak meninggalkan record cacat. | **PASS** |
| 8 | `test_student_cannot_replace_another_student_submission` | Siswa lain yang mengumpulkan tugas membuat record tersendiri dan tidak menyentuh jawaban siswa pertama. | **PASS** |
| 9 | `test_student_cannot_replace_submission_after_graded` | Siswa ditolak mengganti jawaban setelah dinilai guru (`sudahDinilai = true`). | **PASS** |
| 10 | `test_submission_deadline_is_respected` | Submit ditolak jika batas waktu pengumpulan tugas telah berakhir (`isTerlambat = true`). | **PASS** |
| 11 | `test_old_file_deletion_failure_due_to_exception_does_not_abort_submit` | Kegagalan penghapusan file lama akibat exception storage tidak membatalkan respons sukses submit. | **PASS** |
| 12 | `test_compensating_rollback_delete_returns_false_logs_error` | Kegagalan kompensasi karena `delete()` mengembalikan `false` dicatat melalui `Log::error` beserta konteks. | **PASS** |
| 13 | `test_old_file_cleanup_delete_returns_false_logs_warning` | Kegagalan pembersihan file lama karena `delete()` mengembalikan `false` dicatat melalui `Log::warning`. | **PASS** |
| 14 | `test_compensating_rollback_delete_throws_exception_logs_error_without_swallowing_main_exception` | Kegagalan kompensasi akibat exception storage dicatat tanpa menutupi exception utama transaksi database. | **PASS** |
| 15 | `test_submission_file_not_deleted_when_tugas_is_soft_deleted` | File jawaban siswa di disk private TIDAK terhapus saat tugas mengalami soft delete. | **PASS** |

---

## 5. HASIL VERIFIKASI PENGUJIAN REGRESI

### A. Uji Terfokus `SafeFileReplacementSiswaTugasTest`
```bash
php artisan test --filter=SafeFileReplacementSiswaTugasTest

   PASS  Tests\Feature\SafeFileReplacementSiswaTugasTest
  ✓ first submission success stores file in private disk                         0.22s  
  ✓ replacement success stores new file and deletes old file after commit        0.05s  
  ✓ update without new file preserves old file and database path                 0.06s  
  ✓ legacy public file replacement cleans up from public disk                    0.05s  
  ✓ replacement succeeds even if old file is physically missing                  0.06s  
  ✓ database failure during replacement preserves old file and path              0.05s  
  ✓ database failure on first submission cleans up new file and leaves no invalid record 0.06s  
  ✓ student cannot replace another student submission                            0.05s  
  ✓ student cannot replace submission after graded                               0.05s  
  ✓ submission deadline is respected                                             0.04s  
  ✓ old file deletion failure due to exception does not abort submit             0.10s  
  ✓ compensating rollback delete returns false logs error                        0.07s  
  ✓ old file cleanup delete returns false logs warning                           0.05s  
  ✓ compensating rollback delete throws exception logs error without swallowing main exception 0.05s  
  ✓ submission file not deleted when tugas is soft deleted                       0.07s  

  Tests:    15 passed (77 assertions)
  Duration: 1.24s
```

### B. Uji Regresi Modul Terkait
- `TugasKuisTest`: **9 passed (69 assertions)**
- `FileStorageSecurityTest`: **5 passed (37 assertions)**
- `SafeFileReplacementTugasTest`: **10 passed (65 assertions)**
- `SafeFileReplacementMateriTest`: **9 passed (61 assertions)**

### C. Full Test Suite Regression (`php artisan test`)
```bash
php artisan test

  Tests:    241 passed (1341 assertions)
  Duration: 48.68s
```
*Hasil:* Dari 226 test sebelumnya, bertambah 15 test baru menjadi **241 passed (1.341 assertions)**, seluruhnya lolos 100% tanpa kegagalan atau regresi.

### D. Code Hygiene & Format
- `git diff --check`: **0 whitespace errors / warnings**.

---

## 6. ANALISIS RISIKO DAN KETERBATASAN KONKURENSI

1. **Penguncian Parent Row (`Tugas`) untuk Pengumpulan Pertama:**
   - Record `PengumpulanTugas` belum ada sebelum siswa mengumpulkan tugas pertama kali, sehingga `PengumpulanTugas::where(...)->lockForUpdate()` belum memiliki baris untuk dikunci.
   - Untuk mencegah race condition jika dua request submit pertama tiba secara bersamaan dari browser siswa yang sama (misal *double-clicking* tombol submit), controller melakukan `lockForUpdate()` pada baris parent `Tugas`.
   - Request pertama memperoleh lock pada `Tugas`, membuat record `PengumpulanTugas`, dan commit. Request kedua yang mengantre lock pada `Tugas` kemudian melihat bahwa record `PengumpulanTugas` sudah tercipta, sehingga mengeksekusi branch update dan tidak menghasilkan duplikasi record.
2. **Keterbatasan Schema Tanpa Unique Constraint:**
   - Tabel `pengumpulan_tugas` tidak memiliki constraint unik level database pada kolom `(tugas_id, siswa_id)`. Serialisasi saat ini dijamin oleh lock parent row pada layer aplikasi/transaksi. Rekomendasi di masa depan (bila diizinkan migrasi): menambahkan unique key composite `UNIQUE(tugas_id, siswa_id)` pada skema database.
3. **Isolasi I/O File:**
   - Operasi upload berkas dilakukan sebelum transaksi dan penghapusan pasca-commit dilakukan setelah transaksi selesai, sehingga durasi *row locking* sangat singkat (hanya query SQL beberapa milidetik), mengeliminasi risiko deadlock atau lock timeout.

---

## 7. STATUS DATABASE & WORKING TREE GIT

### A. Database Utama (`elearning`)
Database utama diverifikasi tidak mengalami perubahan data maupun skema:
```text
materi_count:      0
users_count:       8
tugas_count:       48
pengumpulan_count: 0
```
Tidak ada migration baru yang dibuat.

### B. Git Status (`git status --short`)
```text
 M app/Http/Controllers/Admin/PenggunaController.php
 M app/Http/Controllers/Guru/MateriController.php
 M app/Http/Controllers/Guru/TugasController.php
 M app/Http/Controllers/Siswa/TugasController.php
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
?? docs/audit/STEP_3_4_2_6_2_2_3_SISWA_SUBMIT_IMPLEMENTATION_REPORT.md
?? docs/audit/STEP_3_4_2_6_2_2_FILE_REPLACEMENT_AUDIT.md
?? tests/Feature/SafeFileReplacementMateriTest.php
?? tests/Feature/SafeFileReplacementSiswaTugasTest.php
?? tests/Feature/SafeFileReplacementTugasTest.php
?? tests/Feature/UserDeletionProtectionTest.php
```

- **Branch aktif:** `main`
- **Commit HEAD:** `158641441fc117f9f5563835a18d61a97d6bd2fa`
- **Komitmen Keamanan:** Tidak ada commit atau push yang dilakukan.

---

## 8. KESIMPULAN & STOP CONDITION

Implementasi Step 3.4.2.6.2.2.3 telah selesai secara penuh dan diverifikasi 100%.

Sesuai instruksi **STOP CONDITION**:
- Tidak ada commit atau push yang dilakukan.
- Tidak memulai audit atau tahap berikutnya.
- Menunggu arahan dan persetujuan pengguna untuk langkah selanjutnya.
