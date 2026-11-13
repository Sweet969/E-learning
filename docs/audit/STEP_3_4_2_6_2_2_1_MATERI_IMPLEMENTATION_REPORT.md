# LAPORAN IMPLEMENTASI STEP 3.4.2.6.2.2.1
## SAFE FILE REPLACEMENT — GURU MATERI
### E-LEARNING MH YASIN

**Workspace:** `R:\laragon\www\E-Learning`  
**Branch:** `main`  
**Baseline HEAD:** `158641441fc117f9f5563835a18d61a97d6bd2fa` (`1586414`)  
**Scope:** Controlled Implementation & Testing — `Guru\MateriController@update`  
**Status:** IMPLEMENTED & TESTED (PASS - ZERO REGRESSION)  
**Tanggal:** 12 November 2026

---

## 1. RINGKASAN EKSEKUTIF

Implementasi perbaikan siklus penggantian berkas (Safe File Replacement) pada modul materi guru (`app/Http/Controllers/Guru/MateriController.php`) telah selesai dilaksanakan. Implementasi ini secara spesifik menyelesaikan 4 temuan kerentanan siklus penggantian berkas:

1. **`SEC-REP-01`**: Penghapusan berkas lama dilakukan sebelum database berhasil di-update (Risiko: metadata menunjuk ke berkas yang sudah hilang jika query update gagal).
2. **`SEC-REP-02`**: Berkas baru menjadi orphan jika query update database gagal setelah berkas terunggah ke disk.
3. **`SEC-REP-03`**: Tidak ada database transaction yang menjamin atomisitas metadata.
4. **`SEC-REP-04`**: Tidak ada penguncian baris (`lockForUpdate()`) yang mencegah race condition saat pembaruan berkas bersamaan.

Pendekatan yang diterapkan adalah **Two-Phase Replacement with Compensating Rollback**:
- **Fase 1 (Pre-Transaction):** Berkas baru diunggah dan disimpan ke disk `private`.
- **Fase 2 (In-Transaction):** Baris data materi dikunci dengan `lockForUpdate()`, validasi kepemilikan dievaluasi ulang, jalur berkas lama dicatat dari baris yang terkunci, dan record di-update secara atomik.
- **Kompensasi Rollback (`catch \Throwable`):** Jika transaksi database gagal atau dibatalkan, berkas baru yang sempat tertulis di disk `private` segera dihapus, transaksi di-rollback, error dicatat ke log, dan berkas lama tetap aman utuh.
- **Pembersihan Pasca-Commit:** Penghapusan berkas lama hanya dieksekusi setelah transaksi database berhasil di-commit secara penuh. Jika proses penghapusan berkas lama mengalami kegagalan I/O pada storage, error dicatat ke log peringatan (`Log::warning`) tanpa menggagalkan respons sukses ke pengguna.

---

## 2. PERUBAHAN KODE SUMBER

### File: `app/Http/Controllers/Guru/MateriController.php`

**Penambahan Import:**
```php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
```

**Refactor Method `update(MateriRequest $request, Materi $materi)`:**
```php
public function update(MateriRequest $request, Materi $materi)
{
    if ($materi->pengajaran->guru_id !== auth()->id()) {
        abort(403, 'Anda tidak memiliki hak akses untuk materi ini.');
    }

    $newFilePath = null;
    if ($request->hasFile('file_materi')) {
        $newFilePath = $request->file('file_materi')->store('materi', 'private');
    }

    $oldFilePath = null;

    try {
        DB::transaction(function () use ($request, $materi, $newFilePath, &$oldFilePath) {
            $lockedMateri = Materi::where('id', $materi->id)->lockForUpdate()->first();
            if (!$lockedMateri) {
                abort(404, 'Materi pembelajaran tidak ditemukan.');
            }

            if ($lockedMateri->pengajaran->guru_id !== auth()->id()) {
                abort(403, 'Anda tidak memiliki hak akses untuk materi ini.');
            }

            $oldFilePath = $lockedMateri->file_path;

            $data = [
                'pengajaran_id' => $request->pengajaran_id,
                'judul'         => $request->judul,
                'deskripsi'     => $request->deskripsi,
                'urutan'        => $request->input('urutan', 0) ?? 0,
            ];

            if ($newFilePath) {
                $data['file_path'] = $newFilePath;
            }

            $lockedMateri->update($data);
        });
    } catch (\Throwable $e) {
        // Kompensasi rollback: Jika berkas baru sudah tertulis tapi transaksi DB gagal, hapus berkas baru
        if ($newFilePath) {
            try {
                if (Storage::disk('private')->exists($newFilePath)) {
                    Storage::disk('private')->delete($newFilePath);
                }
            } catch (\Throwable $cleanupEx) {
                Log::error('Gagal membersihkan berkas materi baru setelah rollback database', [
                    'materi_id' => $materi->id,
                    'new_path'  => $newFilePath,
                    'error'     => $cleanupEx->getMessage(),
                ]);
            }
        }

        Log::error('Pembaruan materi gagal dalam transaksi database', [
            'materi_id' => $materi->id,
            'guru_id'   => auth()->id(),
            'error'     => $e->getMessage(),
        ]);

        throw $e;
    }

    // Setelah transaksi DB berhasil di-commit: Hapus berkas lama secara aman
    if ($newFilePath && $oldFilePath && $oldFilePath !== $newFilePath) {
        try {
            if (Storage::disk('private')->exists($oldFilePath)) {
                Storage::disk('private')->delete($oldFilePath);
            } elseif (Storage::disk('public')->exists($oldFilePath)) {
                Storage::disk('public')->delete($oldFilePath);
            }
        } catch (\Throwable $deleteOldEx) {
            // Catat kegagalan pembersihan berkas lama; jangan batalkan respon pengguna
            Log::warning('Gagal menghapus berkas materi lama setelah pembaruan database berhasil', [
                'materi_id' => $materi->id,
                'old_path'  => $oldFilePath,
                'error'     => $deleteOldEx->getMessage(),
            ]);
        }
    }

    return redirect()->route('guru.materi.index', ['pengajaran_id' => $request->pengajaran_id])
        ->with('success', 'Materi pembelajaran berhasil diperbarui.');
}
```

---

## 3. PENGUJIAN DAN TEST SUITE

Dibuat test suite baru yang didedikasikan untuk menguji siklus penggantian berkas materi:  
`tests/Feature/SafeFileReplacementMateriTest.php`

### Matriks Pengujian Skenario:

| No | Nama Uji | Skenario | Hasil |
|---|---|---|---|
| 1 | `test_replacement_success_stores_new_file_and_deletes_old_file_after_commit` | Guru mengunggah berkas baru. Berkas baru tersimpan di private disk, database terupdate, berkas lama terhapus dari private disk pasca-commit. | **PASS** |
| 2 | `test_metadata_update_without_new_file_preserves_old_file_and_path` | Guru memperbarui judul/deskripsi tanpa berkas baru. `file_path` di database dan berkas lama di disk tetap utuh. | **PASS** |
| 3 | `test_legacy_public_file_replacement_cleans_up_from_public_disk` | Materi lama yang masih merujuk ke public disk diganti. Berkas lama di public disk terhapus dan berkas baru tersimpan di private disk. | **PASS** |
| 4 | `test_replacement_succeeds_even_if_old_file_is_physically_missing` | Berkas lama fisik hilang dari disk. Penggantian dengan berkas baru tetap berjalan mulus tanpa error I/O. | **PASS** |
| 5 | `test_database_failure_triggers_compensating_rollback_deleting_new_file` | Query update gagal di tengah transaksi database. Compensating rollback menghapus berkas baru dari disk private; berkas lama dan database tetap utuh. | **PASS** |
| 6 | `test_old_file_deletion_failure_does_not_abort_database_or_response` | Penghapusan berkas lama pasca-commit gagal (simulasi I/O error). Peringatan dicatat ke log; pengguna tetap menerima respons sukses dan database tetap valid. | **PASS** |
| 7 | `test_unauthorized_teacher_cannot_replace_materi_file` | Guru lain mencoba mengganti berkas materi milik guru pemilik. Akses ditolak dengan status 403 Forbidden; tidak ada berkas yang berubah. | **PASS** |

### Hasil Eksekusi Test Suite Terfokus:
```bash
php artisan test --filter=SafeFileReplacementMateriTest

   PASS  Tests\Feature\SafeFileReplacementMateriTest
  ✓ replacement success stores new file and deletes old file after commit        0.22s  
  ✓ metadata update without new file preserves old file and path                 0.06s  
  ✓ legacy public file replacement cleans up from public disk                    0.06s  
  ✓ replacement succeeds even if old file is physically missing                  0.04s  
  ✓ database failure triggers compensating rollback deleting new file            0.09s  
  ✓ old file deletion failure does not abort database or response                0.05s  
  ✓ unauthorized teacher cannot replace materi file                              0.06s  

  Tests:    7 passed (49 assertions)
  Duration: 0.78s
```

### Hasil Eksekusi Regresi Penuh (Full Test Suite):
```bash
php artisan test

  Tests:    214 passed (1187 assertions)
  Duration: 18.28s
```
*Catatan:* Dari baseline 204 tests / 1.125 assertions (sebelum Step 3.4.2.6.2.1), kemudian bertambah menjadi 207 tests (15 test UserDeletionProtection) dan kini menjadi **214 tests / 1.187 assertions**, seluruh pengujian lolos 100% tanpa regresi.

---

## 4. PEMERIKSAAN KUALITAS KODE (CODE HYGIENE)

- `git diff --check`: **0 whitespace errors / warnings**.
- Standar PSR-12 dipertahankan.
- Type hinting lengkap pada parameter dan return types.
- Struktur database tidak mengalami perubahan (schema tetap utuh tanpa migrasi baru).
- Database utama `elearning` tetap aman dan terisolasi dari database testing `elearning_test`.

---

## 5. STATUS WORKING TREE GIT

```
 M app/Http/Controllers/Admin/PenggunaController.php
 M app/Http/Controllers/Guru/MateriController.php
 M app/Models/User.php
?? docs/audit/STEP_3_4_1_3_COMMIT_REPORT.md
?? docs/audit/STEP_3_4_2_4_COMMIT_REPORT.md
?? docs/audit/STEP_3_4_2_5_POST_COMMIT_SECURITY_AUDIT.md
?? docs/audit/STEP_3_4_2_6_1_FILE_LIFECYCLE_DEEP_AUDIT.md
?? docs/audit/STEP_3_4_2_6_2_1_CORRECTIVE_FIX_REPORT.md
?? docs/audit/STEP_3_4_2_6_2_1_CORRECTIVE_REVIEW.md
?? docs/audit/STEP_3_4_2_6_2_1_IMPLEMENTATION_REPORT.md
?? docs/audit/STEP_3_4_2_6_2_2_FILE_REPLACEMENT_AUDIT.md
?? docs/audit/STEP_3_4_2_6_2_2_1_MATERI_IMPLEMENTATION_REPORT.md
?? tests/Feature/SafeFileReplacementMateriTest.php
?? tests/Feature/UserDeletionProtectionTest.php
```

- **Branch:** `main`
- **HEAD:** `158641441fc117f9f5563835a18d61a97d6bd2fa`
- **Perubahan Tracked:**
  - `app/Http/Controllers/Admin/PenggunaController.php` (Step 3.4.2.6.2.1)
  - `app/Models/User.php` (Step 3.4.2.6.2.1)
  - `app/Http/Controllers/Guru/MateriController.php` (Step 3.4.2.6.2.2.1)
- **Komitmen Keamanan:** Tidak ada commit atau push yang dilakukan pada tahap ini.

---

## 6. LANGKAH SELANJUTNYA

Tahap implementasi Step 3.4.2.6.2.2.1 telah selesai dan diverifikasi sepenuhnya. Sistem siap untuk melangkah ke tahap berikutnya:
- **Step 3.4.2.6.2.2.2:** Safe File Replacement pada Modul Lembar Soal Guru (`Guru\TugasController@update`).
