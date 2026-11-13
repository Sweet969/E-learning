# LAPORAN IMPLEMENTASI STEP 3.4.2.6.2.1
## PROTEKSI PENGHAPUSAN AKUN GURU DAN SISWA
### E-Learning MH Yasin

- **Workspace:** `R:\laragon\www\E-Learning`
- **Branch:** `main`
- **Baseline HEAD:** `158641441fc117f9f5563835a18d61a97d6bd2fa` (`1586414`)
- **Parent Commit:** `efe4287e189adc0f8d36b7018ec0249caac69f1e` (`efe4287`)
- **Tanggal Implementasi:** 12 November 2026
- **Status Tahap:** **SELESAI DENGAN SUKSES (TESTING 100% GREEN, UNCOMMITTED)**

---

## 1. BASELINE DAN KONDISI AWAL

Sebelum implementasi dijalankan, repository berada pada baseline terverifikasi:
- **Branch:** `main`
- **HEAD:** `1586414` (`security: implement private file storage and protected downloads (step 3.4.2.2)`)
- **Working Tree:** Bersih dari modifikasi tracked sebelum implementasi.
- **Database Operasional (`elearning`):** Utuh dan tidak mengalami perubahan data (8 users, 10 pengajaran, 48 tugas).

---

## 2. AUDIT RELASI AKADEMIK PENGGUNA

Penelusuran skema migrasi MySQL terhadap tabel yang merujuk `users(id)`:

| Tabel Terkait | Kolom Foreign Key | Karakteristik Constraint MySQL | Kategori Pengguna |
|---|---|---|:---:|
| `pengajaran` | `guru_id` | `constrained('users')->cascadeOnDelete()` | **Guru** |
| `kelas` | `wali_kelas_id` | `constrained('users')->nullOnDelete()` | **Guru** |
| `pengumpulan_tugas` | `siswa_id` | `constrained('users')->cascadeOnDelete()` | **Siswa** |
| `nilai` | `siswa_id` | `constrained('users')->cascadeOnDelete()` | **Siswa** |
| `absensi` | `siswa_id` | `constrained('users')->cascadeOnDelete()` | **Siswa** |
| `hasil_kuis` | `siswa_id` | `constrained('users')->cascadeOnDelete()` | **Siswa** |
| `jawaban_kuis` | `siswa_id` | `constrained('users')->cascadeOnDelete()` | **Siswa** |
| `siswa_kelas` | `siswa_id` | `constrained('users')->cascadeOnDelete()` | **Siswa** |
| `forum_diskusi` | `user_id` | `constrained('users')->cascadeOnDelete()` | **Guru / Siswa** |
| `notifikasi` | `user_id` | `constrained('users')->cascadeOnDelete()` | **Semua Role** |

### Analisis Jalur Cascade dan Risiko Berkas Yatim:
1. **Guru:** Penghapusan akun guru memicu cascade pada `pengajaran` -> memicu cascade pada `materi`, `tugas`, `jadwal_pertemuan`, dan `kuis` -> memicu cascade pada `pengumpulan_tugas`. Karena cascade berjalan di tingkat engine MySQL, berkas fisik materi (`file_path`), soal tugas (`file_soal`), dan jawaban siswa (`file_jawaban`) **tidak terhapus dari storage**, sehingga langsung berubah menjadi berkas yatim (*orphaned files*).
2. **Siswa:** Penghapusan akun siswa memicu cascade pada `pengumpulan_tugas`, menghapus rekaman tugas dari database namun membiarkan berkas fisik jawaban (`file_jawaban`) tertinggal di private storage. Selain itu, seluruh rekam jejak nilai dan absensi siswa terhapus permanen.

---

## 3. IMPLEMENTASI GUARD PROTECTION

Perubahan diterapkan pada model `app/Models/User.php` dan controller `app/Http/Controllers/Admin/PenggunaController.php`:

### 3.1. Penambahan Relasi Akademik pada `User.php`
Menambahkan relasi Eloquent standar yang sebelumnya belum didefinisikan pada model `User`:
- `pengumpulanTugas()`: `hasMany(PengumpulanTugas::class, 'siswa_id')`
- `nilai()`: `hasMany(Nilai::class, 'siswa_id')`
- `absensi()`: `hasMany(Absensi::class, 'siswa_id')`
- `hasilKuis()`: `hasMany(HasilKuis::class, 'siswa_id')`
- `forumDiskusi()`: `hasMany(ForumDiskusi::class, 'user_id')`
- Method helper: `hasDataAkademik(): bool` untuk mempermudah pemeriksaan integritas data akademik pengguna.

### 3.2. Implementasi Guard Clause pada `PenggunaController@destroy`
Method `destroy` diperkuat dengan mekanisme:
1. **Locking Transaksional (`lockForUpdate`):** Record target di-lock untuk mencegah *race condition* jika dua permintaan penghapusan diproses secara bersamaan.
2. **Proteksi Administrator Terpelihara:**
   - Menolak penghapusan akun sendiri (`$pengguna->id === auth()->id()`).
   - Menolak penghapusan administrator aktif terakhir (`lockForUpdate` pada hitungan admin aktif).
3. **Proteksi Akun Guru:**
   - Menolak jika guru memiliki riwayat `pengajaran` (otomatis melindungi materi, tugas, kuis, dan jadwal terkait).
   - Menolak jika guru tercatat sebagai `wali_kelas` pada rombel kelas.
   - Menolak jika guru memiliki interaksi di `forum_diskusi`.
   - Menampilkan pesan penolakan yang ramah dan menyarankan admin untuk menggunakan fitur nonaktifkan akun (`toggleActive`).
4. **Proteksi Akun Siswa:**
   - Menolak jika siswa memiliki riwayat `pengumpulanTugas` (melindungi berkas jawaban siswa).
   - Menolak jika siswa memiliki riwayat `nilai`.
   - Menolak jika siswa memiliki riwayat `absensi`.
   - Menolak jika siswa memiliki riwayat `hasilKuis`.
   - Menolak jika siswa terdaftar dalam rombel `siswaKelas`.
   - Menolak jika siswa memiliki interaksi di `forum_diskusi`.
5. **Akun Tanpa Keterkaitan Akademik Tetap Dapat Dihapus:**
   - Jika akun Guru atau Siswa baru dibuat secara keliru dan terbukti tidak memiliki keterkaitan data akademik apa pun, akun dapat dihapus secara normal sesuai standar aplikasi.

---

## 4. MATRIKS SKENARIO PENGHAPUSAN PENGGUNA

| Kategori Pengguna | Kondisi / Keterkaitan Data | Hasil Eksekusi | Respon Sistem / Pesan Error | Dampak Data & Berkas |
|---|---|:---:|---|---|
| **Guru** | Memiliki penugasan pengajaran aktif/nonaktif | **DITOLAK** | *"Akun Guru [Nama] tidak dapat dihapus karena masih memiliki riwayat penugasan pengajaran. Silakan nonaktifkan akun sebagai alternatif."* | **Aman**. Pengajaran, materi, tugas, dan file privat tetap utuh. |
| **Guru** | Tercatat sebagai wali kelas | **DITOLAK** | *"Akun Guru [Nama] tidak dapat dihapus karena tercatat sebagai wali kelas. Silakan nonaktifkan akun sebagai alternatif."* | **Aman**. Data rombel kelas tidak terganggu. |
| **Guru** | Memiliki posting/balasan forum diskusi | **DITOLAK** | *"Akun Guru [Nama] tidak dapat dihapus karena memiliki riwayat interaksi forum diskusi. Silakan nonaktifkan akun sebagai alternatif."* | **Aman**. Thread dan diskusi tetap utuh. |
| **Guru** | Standalone tanpa keterkaitan akademik | **DISETUJUI** | *"Pengguna [Nama] berhasil dihapus."* | Record di-soft delete, tidak ada berkas tersisa. |
| **Siswa** | Memiliki pengumpulan tugas | **DITOLAK** | *"Akun Siswa [Nama] tidak dapat dihapus karena memiliki riwayat pengumpulan tugas. Silakan nonaktifkan akun sebagai alternatif."* | **Aman**. Berkas jawaban fisik di private disk tetap utuh. |
| **Siswa** | Memiliki nilai akademik | **DITOLAK** | *"Akun Siswa [Nama] tidak dapat dihapus karena memiliki riwayat nilai akademik. Silakan nonaktifkan akun sebagai alternatif."* | **Aman**. Laporan nilai dan kalkulasi rapor tetap konsisten. |
| **Siswa** | Memiliki riwayat absensi | **DITOLAK** | *"Akun Siswa [Nama] tidak dapat dihapus karena memiliki riwayat absensi. Silakan nonaktifkan akun sebagai alternatif."* | **Aman**. Rekap kehadiran tidak terganggu. |
| **Siswa** | Memiliki pengerjaan kuis | **DITOLAK** | *"Akun Siswa [Nama] tidak dapat dihapus karena memiliki riwayat pengerjaan kuis. Silakan nonaktifkan akun sebagai alternatif."* | **Aman**. Skor kuis tetap utuh. |
| **Siswa** | Terdaftar pada rombel kelas | **DITOLAK** | *"Akun Siswa [Nama] tidak dapat dihapus karena terdaftar dalam rombel kelas. Silakan nonaktifkan akun sebagai alternatif."* | **Aman**. Anggota kelas tidak berkurang diam-diam. |
| **Siswa** | Standalone tanpa keterkaitan akademik | **DISETUJUI** | *"Pengguna [Nama] berhasil dihapus."* | Record di-soft delete secara aman. |
| **Admin** | Menghapus akun sendiri | **DITOLAK** | *"Anda tidak dapat menghapus akun Anda sendiri."* | **Aman**. Session admin tetap aktif. |
| **Admin** | Administrator aktif terakhir | **DITOLAK** | *"Tidak dapat menghapus administrator aktif terakhir."* | **Aman**. Sistem tidak kehilangan akses kelola. |
| **Admin** | Admin lain (tersedia multi-admin aktif) | **DISETUJUI** | *"Pengguna [Nama] berhasil dihapus."* | Akun admin kedua berhasil dihapus. |

---

## 5. HASIL PENGUJIAN OTOMATIS

Dibuat test suite baru: [`tests/Feature/UserDeletionProtectionTest.php`](file:///R:/laragon/www/E-Learning/tests/Feature/UserDeletionProtectionTest.php) yang menguji 12 skenario komprehensif:

```text
PASS  Tests\Feature\UserDeletionProtectionTest
✓ guru with pengajaran cannot be deleted                                0.05s
✓ guru with materi cannot be deleted                                    0.03s
✓ guru with tugas and submissions cannot be deleted                     0.06s
✓ guru as wali kelas cannot be deleted                                  0.07s
✓ guru without academic ties can be deleted                             0.04s
✓ siswa with pengumpulan tugas cannot be deleted                        0.08s
✓ siswa with nilai cannot be deleted                                    0.06s
✓ siswa with absensi cannot be deleted                                  0.04s
✓ siswa with academic history protected even without active class       0.04s
✓ siswa without academic ties can be deleted                            0.07s
✓ admin cannot delete self and last active admin protected              0.04s
✓ deactivate guru and siswa works as alternative                        0.07s
```

### Hasil Full Regression Test Suite (`php artisan test`):
- **Total Test Suites:** 18 Test Suites
- **Total Tests:** **204 Tests Passed (0 Failed, 0 Skipped, 0 Risky)**
- **Total Assertions:** **1125 Assertions**
- **Durasi Eksekusi:** 15.39 Detik
- **Status Akhir:** **100% PASSING / ALL GREEN**

### Verifikasi Whitespace (`git diff --check`):
- Perintah `git diff --check` menghasilkan status **bersih (0 whitespace warning/error)**.

---

## 6. DAMPAK TERHADAP DATA DAN FILE

1. **Pencegahan Kehilangan Data (Zero Data Loss):**
   - Bukti pembelajaran siswa (jawaban tugas, nilai tugas/kuis, riwayat kehadiran) dijamin tidak dapat terhapus secara sengaja maupun tidak sengaja oleh administrator melalui tombol hapus pengguna.
2. **Pencegahan Berkas Yatim Fisik (Zero Storage Orphan Cascade):**
   - Berkas soal tugas dan jawaban tugas di storage privat tidak lagi berisiko terputus dari database akibat penghapusan akun pemiliknya.
3. **Alternatif Operasional yang Tepat (`toggleActive`):**
   - Sekolah tetap dapat menonaktifkan guru yang telah pensiun/pindah atau siswa yang telah lulus/keluar menggunakan tombol nonaktifkan akun tanpa merusak integritas basis data.

---

## 7. DAFTAR PERUBAHAN BERKAS

| Berkas | Status Git | Keterangan Perubahan |
|---|:---:|---|
| [`app/Models/User.php`](file:///R:/laragon/www/E-Learning/app/Models/User.php) | Modified | Menambahkan relasi `pengumpulanTugas`, `nilai`, `absensi`, `hasilKuis`, `forumDiskusi`, serta helper `hasDataAkademik()`. |
| [`app/Http/Controllers/Admin/PenggunaController.php`](file:///R:/laragon/www/E-Learning/app/Http/Controllers/Admin/PenggunaController.php) | Modified | Menambahkan guard checks relasi akademik Guru & Siswa dengan pesan terarah dan transaksi ber-lock pada `destroy()`. |
| [`tests/Feature/UserDeletionProtectionTest.php`](file:///R:/laragon/www/E-Learning/tests/Feature/UserDeletionProtectionTest.php) | Untracked (New) | 12 skenario pengujian komprehensif untuk proteksi penghapusan Guru, Siswa, Admin, dan regresi. |

---

## 8. CATATAN RISIKO TERSISA

1. **Manipulasi Langsung Database (Direct SQL Query):**
   - Proteksi ini berjalan pada lapisan aplikasi Laravel (Eloquent/Controller). Jika administrator menjalankan query `DELETE FROM users WHERE id = ...` langsung via MySQL CLI / phpMyAdmin, foreign key cascade MySQL tetap akan terpicu. Tata kelola akses root database harus tetap dijaga.
2. **Alur Penggantian Berkas (Two-Phase Replacement Pattern):**
   - Temuan `SEC-LIFE-01` (penghapusan berkas lama sebelum DB commit saat update tugas/materi) belum diubah pada tahap ini dan dialokasikan untuk tahap perbaikan siklus berkas berikutnya (Step 3.4.2.6.2.2).
3. **Soft-Delete Tugas dan Berkas Soal:**
   - Temuan `SEC-LIFE-02` (berkas soal dihapus saat tugas di-soft-delete) dialokasikan untuk tahap penyempurnaan berikutnya.

---

## 9. KESIMPULAN

Implementasi proteksi penghapusan akun Guru dan Siswa pada Step 3.4.2.6.2.1 telah **SELESAI DILAKSANAKAN DENGAN SUKSES**.

- Seluruh aturan proteksi akademik telah terpasang dengan kokoh.
- Seluruh 204 pengujian otomatis (1125 assertions) lulus 100% Green.
- Sesuai protokol, seluruh perubahan dibiarkan uncommitted (*working tree modified/untracked*) dan tidak dilakukan commit ataupun remote push.
