# STEP 3.4.2.6.4.2 — SAFE DELETION MATERI IMPLEMENTATION REPORT
## TWO-PHASE SAFE DELETION FOR MATERI
### E-Learning MH Yasin

- **Workspace:** `R:\laragon\www\E-Learning`
- **Branch:** `main`
- **Baseline HEAD:** `158641441fc117f9f5563835a18d61a97d6bd2fa` (`1586414`)
- **Tanggal:** 13 November 2026
- **Status Akhir:** **PASS**

---

## 1. RINGKASAN IMPLEMENTASI & PENYELESAIAN AUDIT

Menyelesaikan temuan audit **SEC-REP-06** pada:
`app/Http/Controllers/Guru/MateriController.php` (method `destroy(Materi $materi)`).

### Permasalahan Sebelumnya:
- Berkas fisik materi (`file_path`) dihapus secara langsung dari disk storage **sebelum** query penghapusan record database dieksekusi.
- Jika query database `$materi->delete()` gagal (misal koneksi terputus, deadlock, foreign key constraint), berkas fisik sudah terlanjur musnah dari storage sementara record di database masih ada (*broken file link*).
- Kode lama hanya memeriksa disk `public`, padahal sejak Step 3.4.2.2 berkas baru disimpan pada disk `private`.

### Solusi Arsitektural: Pola Two-Phase Deletion
1. **Tahap A (Penyimpanan Informasi Berkas):**
   - Path berkas dan `pengajaran_id` dicatat sebelum eksekusi penghapusan.
2. **Tahap B (Transaksi Database & Pessimistic Locking):**
   - Penghapusan record database dibungkus dalam `DB::transaction(...)`.
   - Menggunakan `Materi::where('id', $materi->id)->lockForUpdate()->first()`.
   - Melakukan re-verifikasi kepemilikan guru atas data record yang terkunci.
   - Mengambil kembali path berkas terbaru dari record terkunci.
   - Menjalankan `$lockedMateri->delete()` di dalam transaksi.
   - **Tidak ada berkas fisik yang dihapus selama transaksi database berjalan.**
3. **Tahap C (Cleanup Pasca-Commit):**
   - Setelah transaksi database berhasil di-commit secara permanen, berkas fisik dibersihkan dari disk `private` atau disk legacy `public`.
   - Memeriksa nilai balik boolean `Storage::delete()` secara eksplisit. Jika `false`, dicatat sebagai `Log::warning`.
   - Jika terjadi exception filesystem, ditangkap dan dicatat sebagai `Log::warning` tanpa membatalkan respon sukses pengguna.
   - Jika berkas fisik sudah tidak ada (*ghost file*), proses tetap dianggap sukses tanpa error yang tidak perlu.
4. **Tahap D (Penanganan Kegagalan Transaksi):**
   - Jika transaksi database gagal, berkas fisik **sama sekali tidak dihapus**.
   - Kegagalan transaksi dicatat sebagai `Log::error` lengkap dengan `materi_id`, `guru_id`, `file_path`, dan `error_message`.
   - Exception diteruskan (*rethrow*) agar dapat ditangani oleh exception handler Laravel.

---

## 2. DETAIL PERUBAHAN KODE

**File:** `app/Http/Controllers/Guru/MateriController.php`

```diff
     public function destroy(Materi $materi)
     {
         if ($materi->pengajaran->guru_id !== auth()->id()) {
             abort(403, 'Anda tidak memiliki hak akses untuk menghapus materi ini.');
         }
 
-        if ($materi->file_path) {
-            if (Storage::disk('private')->exists($materi->file_path)) {
-                Storage::disk('private')->delete($materi->file_path);
-            } elseif (Storage::disk('public')->exists($materi->file_path)) {
-                Storage::disk('public')->delete($materi->file_path);
-            }
+        $filePath = $materi->file_path;
+        $pengajaranId = $materi->pengajaran_id;
+
+        try {
+            DB::transaction(function () use ($materi, &$filePath, &$pengajaranId) {
+                $lockedMateri = Materi::where('id', $materi->id)->lockForUpdate()->first();
+                if (!$lockedMateri) {
+                    abort(404, 'Data materi tidak ditemukan.');
+                }
+
+                if ($lockedMateri->pengajaran->guru_id !== auth()->id()) {
+                    abort(403, 'Anda tidak memiliki hak akses untuk menghapus materi ini.');
+                }
+
+                $filePath = $lockedMateri->file_path;
+                $pengajaranId = $lockedMateri->pengajaran_id;
+
+                $lockedMateri->delete();
+            });
+        } catch (\Throwable $e) {
+            Log::error('Penghapusan materi gagal dalam transaksi database', [
+                'materi_id' => $materi->id,
+                'guru_id'   => auth()->id(),
+                'file_path' => $filePath,
+                'error'     => $e->getMessage(),
+            ]);
+
+            throw $e;
+        }
+
+        // Setelah transaksi DB berhasil di-commit: Hapus berkas fisik secara aman
+        if ($filePath) {
+            try {
+                $deleted = false;
+                if (Storage::disk('private')->exists($filePath)) {
+                    $deleted = Storage::disk('private')->delete($filePath);
+                } elseif (Storage::disk('public')->exists($filePath)) {
+                    $deleted = Storage::disk('public')->delete($filePath);
+                }
+
+                if (!$deleted && (Storage::disk('private')->exists($filePath) || Storage::disk('public')->exists($filePath))) {
+                    Log::warning('Gagal menghapus berkas materi setelah penghapusan database berhasil', [
+                        'materi_id' => $materi->id,
+                        'file_path' => $filePath,
+                        'error'     => 'Storage delete returned false',
+                    ]);
+                }
+            } catch (\Throwable $deleteEx) {
+                // Catat kegagalan pembersihan berkas; jangan batalkan respon sukses ke pengguna
+                Log::warning('Gagal menghapus berkas materi setelah penghapusan database berhasil', [
+                    'materi_id' => $materi->id,
+                    'file_path' => $filePath,
+                    'error'     => $deleteEx->getMessage(),
+                ]);
+            }
         }
 
-        $pengajaranId = $materi->pengajaran_id;
-        $materi->delete();
-
         return redirect()->route('guru.materi.index', ['pengajaran_id' => $pengajaranId])
             ->with('success', 'Materi pembelajaran berhasil dihapus.');
     }
```

---

## 3. BUKTI PENGUJIAN FITUR (TEST SUITE BARU)

Dibuat test suite baru: `tests/Feature/SafeDeletionMateriTest.php` yang mencakup 8 skenario pengujian lengkap:

1. **Skenario A (Penghapusan materi dengan file private):**
   - Record database terhapus dan file pada disk `private` dibersihkan setelah commit.
2. **Skenario B (Penghapusan materi legacy public):**
   - Record database terhapus dan file legacy pada disk `public` dibersihkan setelah commit.
3. **Skenario C (Kegagalan transaksi database):**
   - Transaksi database rollback, record database tetap utuh, file fisik tetap aman di disk `private`, dan kegagalan dicatat dalam `Log::error`.
4. **Skenario D (Cleanup mengembalikan false):**
   - Simulasi `Storage::delete()` mengembalikan `false`. Record database tetap terhapus, pengguna tetap menerima respon sukses, dan `Log::warning` dicatat dengan konteks lengkap.
5. **Skenario E (Cleanup melempar exception):**
   - Simulasi exception filesystem saat cleanup. Record database tetap terhapus, respon sukses pengguna tidak dibatalkan, dan `Log::warning` dicatat.
6. **Skenario F (File fisik tidak ditemukan / ghost file):**
   - Materi dengan path yang filenya sudah hilang tetap dapat dihapus dari database tanpa exception atau kegagalan yang tidak perlu.
7. **Skenario G (Otorisasi Guru & Guest):**
   - Guru yang tidak berwenang ditolak dengan HTTP 403 (record & file aman). Guest diarahkan ke login.
8. **Skenario H (Isolasi berkas antar record materi):**
   - Menghapus materi 1 tidak mempengaruhi keberadaan berkas materi 2 di storage.

**Hasil Eksekusi Test Khusus:**
```
PASS  Tests\Feature\SafeDeletionMateriTest
✓ deletion of materi with private file removes record and cleans file
✓ deletion of legacy public materi removes record and cleans file
✓ database failure rolls back and preserves record and physical file
✓ cleanup returning false keeps database deleted and logs warning
✓ cleanup throwing exception keeps database deleted and logs warning
✓ deletion succeeds even if physical file is missing
✓ authorization prevents unauthorized teacher and guest from deleting materi
✓ deletion does not delete files of other materi

Tests:    8 passed (41 assertions)
Duration: 0.86s
```

---

## 4. HASIL PENGUJIAN REGRESI

1. **Rangkaian Test Terkait Siklus Berkas & Fitur (`SafeDeletionMateriTest`, `SafeDeletionTugasTest`, `SafeFileReplacementMateriTest`, `SafeFileReplacementTugasTest`, `SafeFileReplacementSiswaTugasTest`, `FileStorageSecurityTest`, `MateriVideoTest`):**
   - **Hasil:** 63 passed (357 assertions) - 100% PASS dalam 4.56s.
2. **Full Application Test Suite (`php artisan test`):**
   - **Hasil:** **255 passed (1.414 assertions) - 100% PASS** dalam 18.28s.
   - **Regresi:** 0 failures, 0 errors.

---

## 5. INTEGRITAS DATABASE & WORKING TREE

- **Database Operasional (`elearning`):**
  - Diverifikasi tidak mengalami mutasi data: `materi: 0`, `tugas: 48`, `users: 8`.
- **Database Pengujian (`elearning_test`):**
  - Seluruh pengujian berjalan terisolasi.
- **Git Whitespace:** `git diff --check` bersih (0 warning).
- **Git Working Tree (`git status --short`):**
  - **Modified Tracked:**
    - `app/Http/Controllers/Admin/PenggunaController.php`
    - `app/Http/Controllers/Guru/MateriController.php`
    - `app/Http/Controllers/Guru/TugasController.php`
    - `app/Http/Controllers/Siswa/TugasController.php`
    - `app/Models/User.php`
  - **Untracked Test Suites:**
    - `tests/Feature/SafeDeletionMateriTest.php` *(baru)*
    - `tests/Feature/SafeDeletionTugasTest.php`
    - `tests/Feature/SafeFileReplacementMateriTest.php`
    - `tests/Feature/SafeFileReplacementSiswaTugasTest.php`
    - `tests/Feature/SafeFileReplacementTugasTest.php`
    - `tests/Feature/UserDeletionProtectionTest.php`
- **Commit / Push:** Tidak ada commit atau push yang dilakukan.

---

## 6. STATUS EVALUASI AKHIR

# **PASS**
