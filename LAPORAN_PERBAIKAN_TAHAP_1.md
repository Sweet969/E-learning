# LAPORAN PERBAIKAN TAHAP 1
## Keamanan dan Perlindungan Data E-Learning MH YASIN

**Tanggal Pelaksanaan:** 10 November 2026  
**Status Eksekusi:** SELESAI & TERVERIFIKASI  
**Aturan Git:** Tidak melakukan commit atau push (perubahan berada di *working tree* untuk peninjauan pengguna)  
**Database Utama:** `elearning` (100% AMAN, tidak tersentuh proses pengujian)  
**Database Pengujian:** `elearning_test` (Terisolasi penuh)  

---

## 1. RINGKASAN PERUBAHAN

Tahap 1 difokuskan secara presisi hanya pada tiga sasaran keamanan dan integritas data berdasarkan temuan Audit Sprint 8:

1. **Isolasi Penuh Database Testing (`phpunit.xml`):**
   - Menghubungkan lingkungan pengujian PHPUnit ke basis data terpisah bernama `elearning_test`.
   - Memastikan tidak ada pengujian otomatis yang beroperasi pada database utama `elearning`.
2. **Penutupan Celah IDOR pada Pengumpulan Tugas Siswa (`Siswa\TugasController`):**
   - Menambahkan verifikasi otorisasi di sisi server pada method `submit()` agar siswa yang tidak terdaftar pada rombel kelas tugas tersebut langsung ditolak dengan status HTTP 403 Forbidden.
3. **Penyempurnaan Urutan Logika Sesi Aktif Kuis Multi-Attempt (`Siswa\KuisController`):**
   - Mengubah urutan evaluasi pada method `mulai()` sehingga sistem memeriksa keberadaan sesi yang sedang berjalan (`$existingSession`) terlebih dahulu sebelum mengevaluasi batas kuota percobaan (`canAttempt()`).
   - Siswa yang berada pada percobaan terakhir tetap dapat melanjutkan sesi pengerjaan yang belum selesai tanpa terblokir.

---

## 2. DAFTAR FILE YANG DIUBAH

| No | File | Lokasi Perubahan | Deskripsi Singkat |
|:---:|---|---|---|
| 1 | `phpunit.xml` | Baris 24–25 | Mengaktifkan `<env name="DB_CONNECTION" value="mysql"/>` dan `<env name="DB_DATABASE" value="elearning_test"/>`. |
| 2 | `app/Http/Controllers/Siswa/TugasController.php` | Method `submit()` (baris 70–78) | Menambahkan validasi kepemilikan kelas siswa aktif sebelum memproses kiriman tugas. |
| 3 | `app/Http/Controllers/Siswa/KuisController.php` | Method `mulai()` (baris 55–85) | Memindahkan pengecekan sesi aktif `$existingSession` mendahului `!$kuis->canAttempt($user->id)`. |
| 4 | `tests/Feature/ExampleTest.php` | Baris 19–27 | Menambahkan test assertion `test_database_is_isolated_to_elearning_test()`. |
| 5 | `tests/Feature/TugasKuisTest.php` | `setUp()`, `tearDown()`, & baris 440–525 | Menambahkan 2 feature test baru untuk skenario IDOR tugas dan sesi aktif kuis multi-attempt. |

---

## 3. PENJELASAN PERBAIKAN DATABASE TESTING

### Temuan Awal
Konfigurasi database testing pada `phpunit.xml` sebelumnya menonaktifkan konfigurasi database terpisah (`<!-- <env name="DB_CONNECTION" value="sqlite"/> -->`). Akibatnya, saat PHPUnit dijalankan, aplikasi menggunakan koneksi default dari `.env` yaitu basis data operasional `elearning`. Hal ini berbahaya karena method `setUp()` dan `tearDown()` pada beberapa test file menjalankan query pembersihan data (`Tugas::query()->delete()`, dll.).

### Solusi & Implementasi
1. Karena ekstensi `pdo_sqlite` tidak aktif pada binary PHP yang terpasang, dibuat basis data MySQL terpisah yang didedikasikan murni untuk pengujian:
   ```sql
   CREATE DATABASE IF NOT EXISTS elearning_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Mengonfigurasi `phpunit.xml`:
   ```xml
   <php>
       <env name="APP_ENV" value="testing"/>
       <env name="BCRYPT_ROUNDS" value="4"/>
       <env name="CACHE_DRIVER" value="array"/>
       <env name="DB_CONNECTION" value="mysql"/>
       <env name="DB_DATABASE" value="elearning_test"/>
       <env name="MAIL_MAILER" value="array"/>
       <env name="PULSE_ENABLED" value="false"/>
       <env name="QUEUE_CONNECTION" value="sync"/>
       <env name="SESSION_DRIVER" value="array"/>
       <env name="TELESCOPE_ENABLED" value="false"/>
   </php>
   ```
3. Melakukan migrasi 22 tabel dan 4 seeder data dasar ke database `elearning_test`.
4. Database utama `elearning` tetap utuh, tidak diubah, dan tidak digunakan sama sekali oleh PHPUnit.

---

## 4. PENJELASAN PERBAIKAN CELAH IDOR PADA PENGUMPULAN TUGAS

### Temuan Awal
Pada `app/Http/Controllers/Siswa/TugasController.php`, method `show()` memeriksa:
```php
if (!$kelas || $tugas->pengajaran->kelas_id !== $kelas->id) {
    abort(403, 'Anda tidak terdaftar di kelas tugas ini.');
}
```
Namun pada method `submit()`, pemeriksaan ini belum ada di level controller. Jika siswa mengirimkan request POST langsung ke `/siswa/tugas/{tugas}` milik kelas lain, sistem berpotensi memproses pengumpulan tugas lintas rombel kelas.

### Solusi & Implementasi
Menambahkan proteksi *defense-in-depth* di awal method `submit()`:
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
    // ... proses penyimpanan tugas ...
}
```

### Hasil Verifikasi
1. Siswa yang sah pada kelas VII A berhasil mengumpulkan tugas berkas, teks, maupun link YouTube.
2. Siswa dari kelas lain atau siswa tanpa keanggotaan kelas aktif ditolak secara tegas dengan status **HTTP 403 Forbidden**.
3. Tidak ada record baru yang masuk ke tabel `pengumpulan_tugas` saat request tidak sah terjadi (`assertDatabaseMissing`).

---

## 5. PENJELASAN PERBAIKAN SESI AKTIF KUIS MULTI-ATTEMPT

### Temuan Awal
Pada `app/Http/Controllers/Siswa/KuisController.php` method `mulai()`, kode sebelumnya mengevaluasi:
```php
if (!$kuis->canAttempt($user->id)) {
    return back()->with('error', 'Anda tidak dapat memulai kuis ini (periode kuis belum/sudah berakhir atau batas percobaan telah habis).');
}

// Cek jika ada sesi kuis yang sedang berjalan dan belum selesai
$existingSession = HasilKuis::where('kuis_id', $kuis->id)
    ->where('siswa_id', $user->id)
    ->whereNull('selesai_at')
    ->first();
```
Ketika kuis diatur dengan batas 1 kali percobaan (`max_percobaan = 1`), dan siswa memulai kuis, jumlah percobaan siswa menjadi 1. Jika siswa kembali ke halaman daftar kuis dan mengklik tombol untuk melanjutkan, pengecekan `canAttempt()` (`count < max_percobaan` $\rightarrow$ `1 < 1` = `false`) menggagalkan siswa sebelum kode sempat mengecek `$existingSession`.

### Solusi & Implementasi
Membalik urutan logika secara benar:
```php
public function mulai(Kuis $kuis)
{
    $user = auth()->user();
    $kelas = $user->kelasAktif;

    if (!$kelas || $kuis->pengajaran->kelas_id !== $kelas->id) {
        abort(403, 'Anda tidak terdaftar di kelas untuk kuis ini.');
    }

    // 1. Prioritaskan pengecekan sesi kuis yang sedang berjalan dan belum selesai
    $existingSession = HasilKuis::where('kuis_id', $kuis->id)
        ->where('siswa_id', $user->id)
        ->whereNull('selesai_at')
        ->first();

    if ($existingSession) {
        $deadline = $existingSession->mulai_at->copy()->addMinutes($kuis->durasi_menit);
        if (now()->greaterThan($deadline)) {
            $existingSession->update(['selesai_at' => now()]);
            app(KuisService::class)->hitungNilaiAkhir($existingSession);
        } else {
            // Lanjutkan sesi aktif yang masih berjalan
            return redirect()->route('siswa.kuis.kerjakan', [$kuis, $existingSession]);
        }
    }

    // 2. Jika tidak ada sesi aktif, baru validasi kelayakan membuat percobaan baru
    if (!$kuis->canAttempt($user->id)) {
        return back()->with('error', 'Anda tidak dapat memulai kuis ini (periode kuis belum/sudah berakhir atau batas percobaan telah habis).');
    }

    $attemptNumber = $kuis->getJumlahPercobaanSiswa($user->id) + 1;

    $hasilKuis = HasilKuis::create([
        'kuis_id' => $kuis->id,
        'siswa_id' => $user->id,
        'percobaan_ke' => $attemptNumber,
        'mulai_at' => now(),
    ]);

    return redirect()->route('siswa.kuis.kerjakan', [$kuis, $hasilKuis]);
}
```

### Hasil Verifikasi
1. Siswa dapat memulai percobaan pertama secara normal.
2. Ketika siswa memiliki sesi aktif yang belum selesai, siswa diarahkan kembali melanjutkan sesi tersebut tanpa membuat record baru, meskipun kuis telah mencapai kuota maksimal.
3. Setelah sesi aktif diselesaikan (`selesai_at` terisi) dan kuota percobaan habis, percobaan baru ditolak dengan pesan kesalahan yang ramah pengguna.
4. Record percobaan lama tetap aman, tidak tertimpa atau terhapus.

---

## 6. DAFTAR PENGUJIAN DAN HASILNYA

Seluruh suite pengujian fitur dijalankan pada database terisolasi `elearning_test`:

| File Pengujian | Komponen yang Diuji | Jumlah Test | Hasil |
|---|---|:---:|:---:|
| `ExampleTest.php` | Root redirect & **Verifikasi Isolasi Database** | 2 | **PASSED** |
| `AuthenticationTest.php` | Autentikasi NIP/NIS & Session Logout | 8 | **PASSED** |
| `DashboardTest.php` | Dashboard Admin, Guru, dan Siswa | 5 | **PASSED** |
| `AdminCoreTest.php` | CRUD Master Akademik (TA, Mapel, Kelas, Siswa, Pengajaran) | 10 | **PASSED** |
| `JadwalAbsensiTest.php` | Pola Jadwal, Absensi Auto-Lock, Riwayat Siswa, Export PDF/Excel | 9 | **PASSED** |
| `MateriVideoTest.php` | Modul Berkas Materi & Video YouTube Embed | 10 | **PASSED** |
| `TugasKuisTest.php` | Tugas 3 Tipe, **IDOR Defense**, Kuis PG & Isian, **Sesi Aktif Multi-Attempt** | 9 | **PASSED** |
| `NilaiForumTest.php` | Input Nilai Guru, Rekap Rapor Siswa, Laporan Nilai, Forum Diskusi | 10 | **PASSED** |
| `NotifikasiTest.php` | Service Notifikasi, Observers, Dropdown Navbar | 10 | **PASSED** |

---

## 7. JUMLAH TEST DAN ASSERTIONS

```text
PHPUnit 10.5.66 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.1.10
Configuration: R:\laragon\www\E-Learning\phpunit.xml

................................................................. 65 / 73 ( 89%)
........                                                          73 / 73 (100%)

Time: 00:05.714, Memory: 80.00 MB
OK (73 tests, 276 assertions)
```

- **Total Pengujian Berhasil:** 73 dari 73 (100%)
- **Total Assertions:** 276 assertions
- **Pengujian Gagal / Error:** 0

---

## 8. BUKTI DATABASE UTAMA `elearning` TIDAK DIGUNAKAN UNTUK TESTING

### Bukti 1: Uji Assertion Otomatis PHPUnit (`ExampleTest.php`)
```php
public function test_database_is_isolated_to_elearning_test(): void
{
    $currentDb = \Illuminate\Support\Facades\DB::connection()->getDatabaseName();
    $this->assertEquals('elearning_test', $currentDb);
    $this->assertNotEquals('elearning', $currentDb);
}
```
Hasil: **Lolos (Green)**. Membuktikan bahwa setiap kali PHPUnit berjalan, koneksi database yang digunakan adalah `elearning_test`, bukan `elearning`.

### Bukti 2: Pengecekan State Database Utama Pasca Pengujian
Pemeriksaan langsung pada aplikasi default di luar PHPUnit:
```text
Default App DB            : elearning
Users in elearning        : 8 (tetap utuh, tidak terhapus)
Tahun Ajaran in elearning : 1 (tetap utuh, tidak terhapus)
```
Data pada database utama `elearning` terbukti 100% aman dan tidak mengalami modifikasi maupun penghapusan selama pengujian dijalankan.

---

## 9. MASALAH YANG MASIH TERSISA UNTUK TAHAP BERIKUTNYA

Sesuai pembagian roadmap Sprint 8, masalah-masalah berikut belum dikerjakan dan siap dieksekusi pada tahap berikutnya setelah persetujuan:

1. **Tahap 2:** Pembuatan halaman khusus Jadwal Pelajaran (`siswa.jadwal.index`) dan Jadwal Mengajar (`guru.jadwal.index`) serta menghubungkan link sidebar.
2. **Tahap 3:** Validasi batas waktu server-side pada submit kuis & hard-cap waktu penutupan kuis global.
3. **Tahap 4:** Standarisasi teks nama yayasan menjadi **`MH YASIN`** pada 15 titik file view, template, title, footer, PDF, Excel, dan seeder.
4. **Tahap 5:** Optimasi query `LaporanService` (menghilangkan N+1) dan penambahan composite unique index pada tabel `nilai`.

---
*Laporan ini disusun setelah seluruh pengujian diverifikasi secara berulang dan terbukti stabil.*
