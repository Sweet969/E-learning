# LAPORAN VERIFIKASI KOREKTIF (STEP 3.4.2.6.2.1)
## AUDIT READ-ONLY: RELASI JAWABAN KUIS, MEKANISME SOFT DELETE, DAN INTEGRITAS DATA
### E-Learning MH Yasin

- **Workspace:** `R:\laragon\www\E-Learning`
- **Branch:** `main`
- **Baseline HEAD:** `158641441fc117f9f5563835a18d61a97d6bd2fa` (`1586414`)
- **Tanggal Audit:** 12 November 2026
- **Metode:** STRICTLY READ-ONLY AUDIT & ARCHITECTURAL VERIFICATION
- **Status Akhir Evaluasi:** **NEEDS CORRECTION**

---

## 1. BASELINE DAN KONDISI GIT

Pemeriksaan status repository Git sebelum verifikasi:

```bash
git branch --show-current
# Output: main

git rev-parse HEAD
# Output: 158641441fc117f9f5563835a18d61a97d6bd2fa

git status --short
# Output:
#  M app/Http/Controllers/Admin/PenggunaController.php
#  M app/Models/User.php
# ?? docs/audit/STEP_3_4_1_3_COMMIT_REPORT.md
# ?? docs/audit/STEP_3_4_2_4_COMMIT_REPORT.md
# ?? docs/audit/STEP_3_4_2_5_POST_COMMIT_SECURITY_AUDIT.md
# ?? docs/audit/STEP_3_4_2_6_1_FILE_LIFECYCLE_DEEP_AUDIT.md
# ?? docs/audit/STEP_3_4_2_6_2_1_IMPLEMENTATION_REPORT.md
# ?? tests/Feature/UserDeletionProtectionTest.php
```

- **Branch:** `main` terkonfirmasi.
- **HEAD:** Sesuai baseline commit `1586414`.
- **Status Operasional:** Seluruh pemeriksaan dilakukan secara *strictly read-only* tanpa modifikasi kode, basis data, staging, maupun commit.

---

## 2. BUKTI AUDIT RELASI `jawaban_kuis`

### 2.1. Skema Basis Data dan Foreign Key
Berdasarkan `database/migrations/2024_01_01_000017_create_jawaban_kuis_table.php`:
```php
Schema::create('jawaban_kuis', function (Blueprint $table) {
    $table->id();
    $table->foreignId('hasil_kuis_id')->constrained('hasil_kuis')->cascadeOnDelete();
    $table->foreignId('kuis_id')->constrained('kuis')->cascadeOnDelete();
    $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('soal_id')->constrained('soal_kuis')->cascadeOnDelete();
    $table->foreignId('pilihan_id')->nullable()->constrained('pilihan_jawaban')->nullOnDelete();
    $table->text('teks_jawaban')->nullable();
    $table->boolean('is_benar')->nullable();
    $table->decimal('poin_diperoleh', 5, 2)->nullable();
    $table->timestamps();

    $table->unique(['hasil_kuis_id', 'soal_id'], 'jawaban_attempt_soal_unique');
});
```

**Temuan Skema:**
1. Kolom `siswa_id` pada tabel `jawaban_kuis` merupakan **foreign key independen** yang langsung merujuk ke `users(id)` dengan `cascadeOnDelete()`.
2. Model `JawabanKuis` memiliki relasi `public function siswa() { return $this->belongsTo(User::class, 'siswa_id'); }`.

### 2.2. Kesenjangan Implementasi pada Model `User` dan `PenggunaController`
Pemeriksaan kode implementasi Step 3.4.2.6.2.1 menunjukkan:
- Pada `app/Models/User.php`: Didefinisikan relasi `hasilKuis()`, namun **relasi `jawabanKuis()` belum didefinisikan**.
- Pada `app/Http/Controllers/Admin/PenggunaController.php@destroy`: Guard Siswa hanya memeriksa:
  ```php
  if ($targetUser->hasilKuis()->exists()) {
      return back()->with('error', "Akun Siswa {$targetUser->name} tidak dapat dihapus karena memiliki riwayat pengerjaan kuis. Silakan nonaktifkan akun sebagai alternatif.");
  }
  ```
  Guard **TIDAK memeriksa langsung** keberadaan record pada tabel `jawaban_kuis`.
- Pada `User::hasDataAkademik()`: Hanya memeriksa `$this->hasilKuis()->exists()`, tanpa memeriksa `jawabanKuis()`.

### 2.3. Analisis Kondisi Inkonsistensi Data
Meskipun kolom `hasil_kuis_id` pada skema berstatus `NOT NULL` dan merujuk ke tabel `hasil_kuis`, ketergantungan hanya pada `hasil_kuis` memiliki celah:
1. Jika terjadi anomali integritas data (misalnya: record `hasil_kuis` terhapus melalui query administratif atau migrasi parsial, atau terjadi korupsi relasi di mana `jawaban_kuis` tertinggal dengan `siswa_id` yang valid), query `$targetUser->hasilKuis()->exists()` akan bernilai `FALSE`.
2. Akibatnya, guard siswa akan meloloskan penghapusan akun siswa tersebut.
3. **Kesimpulan:** Guard Siswa **wajib memeriksa langsung** keberadaan record pada `jawaban_kuis` secara eksplisit, bukan hanya mengandalkan relasi induk `hasil_kuis`.

---

## 3. HASIL PEMERIKSAAN MEKANISME SOFT DELETE DAN CASCADE

### 3.1. Karakteristik Aktual Model `User`
1. **Trait `SoftDeletes`:** Model `app/Models/User.php` baris 6 dan 12 secara eksplisit menggunakan trait `SoftDeletes`:
   ```php
   use Illuminate\Database\Eloquent\SoftDeletes;
   ...
   class User extends Authenticatable {
       use HasFactory, Notifiable, SoftDeletes;
   ```
2. **Kolom Basis Data:** Tabel `users` memiliki kolom `deleted_at` (`$table->softDeletes()` pada migrasi `2014_10_12_000000_create_users_table.php`).
3. **Operasi di Controller:** Method `PenggunaController@destroy` mengeksekusi:
   `$targetUser->delete();` (bukan `$targetUser->forceDelete()`).
4. **Observer / Event:** Tidak ditemukan observer (`UserObserver`) atau event listener yang mencegat proses penghapusan pengguna.

### 3.2. Penegasan Perbedaan Tiga Mekanisme Pengelolaan Akun

| Aspek | 1. Menonaktifkan Akun (`toggleActive`) | 2. Soft Delete Akun (`$user->delete()`) | 3. Hard Delete Akun (`$user->forceDelete()`) |
|---|---|---|---|
| **Eksekusi SQL** | `UPDATE users SET is_active = 0` | `UPDATE users SET deleted_at = NOW()` | `DELETE FROM users WHERE id = ?` |
| **Status di Basis Data** | Record tetap aktif di tabel `users`. | Record tetap ada di tabel `users` dengan `deleted_at` terisi. | Record terhapus permanen dari tabel `users`. |
| **Pemicuan Cascade MySQL** | **TIDAK PERNAH** | **TIDAK PERNAH** (MySQL engine hanya memicu cascade pada `DELETE`, bukan `UPDATE`). | **TERPICU PENUH** (MySQL engine mengeksekusi `ON DELETE CASCADE` ke seluruh tabel anak). |
| **Relasi Eloquent App** | Seluruh relasi (`$item->siswa`, `$item->guru`) berfungsi 100% normal. | Relasi default bernilai `NULL` (karena Eloquent otomatis menambahkan `WHERE deleted_at IS NULL`). | Relasi terhapus permanen. |
| **Dampak Laporan & UI** | Laporan nilai, absensi, dan riwayat tugas tetap dapat dibuka dan diekspor sempurna. | Berisiko menyebabkan *Null Object Reference* pada laporan yang tidak menggunakan `withTrashed()`. | Data laporan hilang permanen. |
| **Constraint NIP/NIS** | NIP/NIS tetap aktif. | NIP/NIS tetap terkunci pada basis data (mencegah pendaftaran ulang dengan ID yang sama). | NIP/NIS terbebas. |
| **File Fisik di Storage** | Utuh dan dapat diunduh oleh guru/admin berwenang. | Utuh, namun tautan pada UI aplikasi dapat terputus. | Menjadi **berkas yatim (*orphaned files*)** permanen di storage. |

### 3.3. Koreksi atas Klaim Laporan Sebelumnya
- Laporan implementasi sebelumnya mengklaim bahwa penghapusan pengguna di `PenggunaController@destroy` langsung memicu `ON DELETE CASCADE` MySQL.
- **Koreksi Faktual:** Karena model `User` menggunakan `SoftDeletes` dan controller memanggil `delete()`, operasi tersebut adalah **Soft Delete (SQL `UPDATE`)**, sehingga engine MySQL **tidak memicu foreign key cascade**.
- **Namun demikian, proteksi guard tetap mutlak diperlukan** karena:
  1. Soft delete pada Guru/Siswa memutuskan relasi Eloquent default (`belongsTo` menghasilkan `null`), yang dapat merusak tampilan rekap nilai, absensi, dan dashboard pengajaran.
  2. Mencegah potensi eksekusi `forceDelete()` manual atau script pembersihan massal di masa mendatang yang akan memicu hard delete cascade fisik.
  3. Mengarahkan admin secara konsisten ke mekanisme terbaik: **`toggleActive` (menonaktifkan akun)**.

---

## 4. ANALISIS LOCKING DAN RACE CONDITION

Urutan eksekusi pada `PenggunaController@destroy`:
1. `DB::transaction()` dimulai.
2. Record target dikunci: `$targetUser = User::where('id', $pengguna->id)->lockForUpdate()->first();`.
3. Pengecekan admin aktif terakhir dengan `lockForUpdate()`.
4. Pengecekan relasi akademik Guru & Siswa (`exists()`).
5. Pemanggilan `$targetUser->delete()`.
6. Transaksi di-commit.

### Evaluasi Ketahanan Konkurensi:
- **Penguncian Antar-Admin:** Sangat efektif. Dua admin yang mencoba menghapus akun pengguna yang sama secara bersamaan akan diserialisasi melalui *exclusive row lock* (`X-lock`).
- **Penguncian Terhadap Siswa yang Sedang Submit:**
  Ketika seorang siswa melakukan submit tugas/kuis secara bersamaan, MySQL melakukan foreign key check terhadap tabel `users` menggunakan *shared lock* (`S-lock`). Karena admin memegang `X-lock`, transaksi siswa akan menunggu hingga transaksi admin selesai, atau sebaliknya jika siswa submit lebih dahulu, guard admin akan melihat record tersebut dan menolak penghapusan.
- **Kesimpulan:** Mekanisme locking sudah memadai dan konsisten dengan arsitektur proteksi admin sebelumnya.

---

## 5. MATRIKS CAKUPAN PENGUJIAN (TEST COVERAGE GAP)

| Skenario Pengujian | Status Pengujian Saat Ini | Keterangan Evaluasi |
|---|:---:|---|
| Guru dengan `pengajaran` ditolak | **SUDAH DIUJI (PASS)** | Diuji pada `UserDeletionProtectionTest`. |
| Guru dengan `materi` ditolak | **SUDAH DIUJI (PASS)** | Diuji pada `UserDeletionProtectionTest`. |
| Guru dengan `tugas` & `jawaban` ditolak | **SUDAH DIUJI (PASS)** | Diuji pada `UserDeletionProtectionTest`. |
| Guru sebagai `wali_kelas` ditolak | **SUDAH DIUJI (PASS)** | Diuji pada `UserDeletionProtectionTest`. |
| Guru tanpa riwayat akademik disetujui | **SUDAH DIUJI (PASS)** | Diuji pada `UserDeletionProtectionTest`. |
| Siswa dengan `pengumpulan_tugas` ditolak | **SUDAH DIUJI (PASS)** | Diuji pada `UserDeletionProtectionTest`. |
| Siswa dengan `nilai` ditolak | **SUDAH DIUJI (PASS)** | Diuji pada `UserDeletionProtectionTest`. |
| Siswa dengan `absensi` ditolak | **SUDAH DIUJI (PASS)** | Diuji pada `UserDeletionProtectionTest`. |
| Siswa histori tanpa kelas aktif ditolak | **SUDAH DIUJI (PASS)** | Diuji pada `UserDeletionProtectionTest`. |
| Siswa tanpa riwayat akademik disetujui | **SUDAH DIUJI (PASS)** | Diuji pada `UserDeletionProtectionTest`. |
| Admin self-delete & last active admin ditolak | **SUDAH DIUJI (PASS)** | Diuji pada `UserDeletionProtectionTest`. |
| Alternatif `toggleActive` tetap berfungsi | **SUDAH DIUJI (PASS)** | Diuji pada `UserDeletionProtectionTest`. |
| **Siswa dengan `hasil_kuis` ditolak** | **BELUM DIUJI SECARA SPESIFIK** | Perlu ditambahkan unit test tersendiri. |
| **Siswa dengan `jawaban_kuis` ditolak** | **BELUM DIUJI SECARA SPESIFIK** | Celah guard: relasi belum diperiksa langsung. |
| **Siswa dengan `siswa_kelas` ditolak** | **BELUM DIUJI SECARA ISOLIR** | Perlu ditambahkan test isolir tanpa data lain. |

---

## 6. TEMUAN DAN KOREKSI YANG DIPERLUKAN

Berdasarkan audit read-only, ditemukan 2 poin koreksi:

1. **`CORR-01` (Celah Relasi `jawaban_kuis`):**
   - Guard Siswa pada `PenggunaController@destroy` dan `User::hasDataAkademik()` belum memeriksa tabel `jawaban_kuis` secara langsung.
   - Model `User` belum mendefinisikan relasi `jawabanKuis()`.
2. **`CORR-02` (Kelengkapan Test Coverage):**
   - Belum ada skenario feature test yang memverifikasi penolakan penghapusan siswa yang memiliki `jawaban_kuis` (khususnya kondisi di mana `hasil_kuis` tidak ada) dan siswa yang terdaftar di `siswa_kelas`.

---

## 7. REKOMENDASI TINDAKAN PALING KECIL DAN AMAN (MINIMAL SAFE ACTION)

Rekomendasi langkah perbaikan terfokus (akan dilaksanakan saat diinstruksikan):

1. **Pada `app/Models/User.php`:**
   Tambahkan relasi `jawabanKuis()`:
   ```php
   public function jawabanKuis()
   {
       return $this->hasMany(JawabanKuis::class, 'siswa_id');
   }
   ```
   Dan perbarui `hasDataAkademik()`:
   ```php
   || $this->hasilKuis()->exists()
   || $this->jawabanKuis()->exists()
   ```

2. **Pada `app/Http/Controllers/Admin/PenggunaController.php`:**
   Tambahkan pemeriksaan langsung pada blok proteksi siswa:
   ```php
   if ($targetUser->jawabanKuis()->exists()) {
       return back()->with('error', "Akun Siswa {$targetUser->name} tidak dapat dihapus karena memiliki riwayat jawaban kuis. Silakan nonaktifkan akun sebagai alternatif.");
   }
   ```

3. **Pada `tests/Feature/UserDeletionProtectionTest.php`:**
   Tambahkan 2 test method:
   - `test_siswa_with_hasil_kuis_cannot_be_deleted()`
   - `test_siswa_with_jawaban_kuis_cannot_be_deleted()`
   - `test_siswa_with_siswa_kelas_cannot_be_deleted()`

---

## 8. STATUS AKHIR EVALUASI

Status evaluasi: **NEEDS CORRECTION**

- Proteksi umum sudah bekerja sangat baik (204 test passing).
- Diperlukan penambahan proteksi eksplisit untuk relasi `jawaban_kuis` dan penyempurnaan test coverage sebelum tahap ini dinyatakan tuntas sepenuhnya.
