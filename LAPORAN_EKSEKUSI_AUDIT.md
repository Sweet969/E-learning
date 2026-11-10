# 📋 LAPORAN RESMI HASIL EKSEKUSI PERBAIKAN AUDIT PROYEK
## E-LEARNING M. HYASIN
**Direktori:** `R:\laragon\www\E-Learning`  
**Tanggal Eksekusi:** 10 November 2026  
**Status Eksekusi:** ✅ Selesai Diperbaiki & Diuji Statis — **BERHENTI Menunggu Persetujuan Masuk Sprint 1**

---

## 1. RINGKASAN PEMENUHAN ENAM POIN AUDIT

| No. | Poin Audit | Status | File Terkait | Bukti Perubahan Teknis |
|:---:|---|:---:|---|---|
| **1** | **Konsistensi 21 Entitas** | **SELESAI** | - `c:\Users\VICTUS\Downloads\TAHAP1_Analisis_Perencanaan.md`<br>- Salinan artefak internal | Judul Bab 4.1 diperbaiki dari `(20 Entitas)` menjadi `(21 Entitas)`. Jumlah entitas di Bab 4.1 kini konsisten dengan 21 tabel skema dan 21 migrasi di Bab 5.2. |
| **2** | **Constraint Wali Kelas** | **SELESAI** | `database/migrations/2024_01_01_000003_create_kelas_table.php` | Mengubah `$table->unique('wali_kelas_id')` menjadi komposit `$table->unique(['tahun_ajaran_id', 'wali_kelas_id'])`. Guru tidak bisa merangkap di tahun yang sama, namun dapat ditugaskan kembali di tahun ajaran baru. |
| **3** | **UserFactory** | **SELESAI** | `database/factories/UserFactory.php` | Menghapus `'email'` dan `'email_verified_at'`. Menambahkan `'nip_nis'`, `'role' => 'siswa'`, password terenkripsi, serta 4 method state: `admin()`, `guru()`, `siswa()`, dan `inactive()`. |
| **4** | **Model Materi** | **SELESAI** | `app/Models/Materi.php` | Menambahkan properti eksplisit `protected $table = 'materi';` dan `$casts = ['urutan' => 'integer']`. Menghilangkan bug default pluralizer Laravel (`materis`). |
| **5** | **Model Tugas** | **SELESAI** | `app/Models/Tugas.php` | Menambahkan properti eksplisit `protected $table = 'tugas';`, helper `getFileSoalUrlAttribute()`, serta relasi dan scope pendukung tipe tugas (file, teks, link YouTube). Menghilangkan bug default pluralizer Laravel (`tugases`). |
| **6** | **Logika Percobaan Kuis (Multi-Attempt)** | **SELESAI** | - `database/migrations/2024_01_01_000013_create_kuis_table.php`<br>- `database/migrations/2024_01_01_000016_create_hasil_kuis_table.php`<br>- `database/migrations/2024_01_01_000017_create_jawaban_kuis_table.php`<br>- `app/Models/Kuis.php`<br>- `app/Models/HasilKuis.php`<br>- `app/Models/JawabanKuis.php` | 1. Menambahkan kolom `max_percobaan` di tabel `kuis` (diatur oleh guru).<br>2. Menata ulang urutan migrasi (`hasil_kuis` sebelum `jawaban_kuis`).<br>3. `hasil_kuis` mencatat `percobaan_ke` dengan `UNIQUE(['kuis_id', 'siswa_id', 'percobaan_ke'])`.<br>4. `jawaban_kuis` terhubung ke `hasil_kuis_id` dengan `UNIQUE(['hasil_kuis_id', 'soal_id'])`. Seluruh histori pengerjaan tersimpan aman dan tidak ada jawaban yang tertimpa! |
| **7** | **Inisialisasi Git** | **SELESAI** | Repositori Git lokal (`.git`) | `git init` berhasil. `.gitignore` mengabaikan `.env`, `vendor/`, `node_modules/`. Dua commit tersimpan rapi: commit fondasi (`02c0229`) dan commit kuis multi-attempt (`9476eec`). |
| **8** | **Konfigurasi Database elearning** | **SELESAI** | - `.env`<br>- Server MySQL Laragon | 1. `.env` mengarah ke `DB_DATABASE=elearning`.<br>2. Perintah `CREATE DATABASE IF NOT EXISTS elearning...` berhasil dieksekusi di MySQL Laragon.<br>3. Koneksi PDO terverifikasi sukses (Database `elearning` aktif, 0 tabel). |

---

## 2. DETAIL PERUBAHAN LOGIKA PERCOBAAN KUIS (POIN 6)

Sesuai instruksi Anda (*"multi menyesuaikan dari guru"*), struktur kuis telah disempurnakan:

1. **Fleksibilitas Batas Percobaan oleh Guru:**
   - Tabel `kuis` memiliki kolom `max_percobaan` (integer, default 1).
   - Guru dapat menentukan batas maksimal pengerjaan (misal: 1 kali untuk ujian akhir, 3 kali untuk kuis latihan, atau remidi).
   - Model `Kuis` dilengkapi method `canAttempt($siswaId)` dan `getJumlahPercobaanSiswa($siswaId)`.

2. **Penyimpanan Sesi Percobaan (`hasil_kuis`):**
   - Setiap kali siswa mengerjakan kuis, sistem membuat record baru pada `hasil_kuis` dengan `percobaan_ke` yang bertambah (1, 2, 3, dst).
   - Constraint unik: `UNIQUE(['kuis_id', 'siswa_id', 'percobaan_ke'])`.

3. **Penyimpanan Jawaban per Percobaan (`jawaban_kuis`):**
   - Tabel `jawaban_kuis` memiliki kolom `hasil_kuis_id` (Foreign Key ke `hasil_kuis`).
   - Constraint unik: `UNIQUE(['hasil_kuis_id', 'soal_id'])`.
   - **Hasil:** Dalam 1 percobaan, siswa hanya bisa menjawab 1 kali untuk tiap butir soal. Ketika siswa mengulang kuis pada percobaan berikutnya, seluruh jawaban pada percobaan sebelumnya **tetap tersimpan utuh sebagai histori** dan tidak saling menimpa.

---

## 3. STATUS KONEKSI DAN KEBERADAAN DATABASE

- **MySQL Laragon:** Aktif dan merespons normal di `127.0.0.1:3306` (MySQL v8.0.30).
- **Database `elearning`:** **SUDAH DIBUAT** dengan charset `utf8mb4_unicode_ci`.
- **Status Isi Database:** **0 tabel (bersih / kosong)**, siap menerima migrasi saat Anda menginstruksikannya.
- **Database Lain:** Database `db_elearning_mhyasin` (17 tabel lama) dan database lainnya di host **100% aman dan tidak tersentuh**.

---

## 4. KONFIRMASI KEPATUHAN ATURAN MIGRASI

> 🔒 **JAMINAN INTEGRITAS SISTEM:**  
> - Perintah `php artisan migrate` **TIDAK DIJALANKAN**.  
> - Perintah `php artisan migrate:fresh` **TIDAK DIJALANKAN**.  
> - Perintah `php artisan db:seed` **TIDAK DIJALANKAN**.  
> - Tidak ada tabel yang dibuat atau diubah di dalam database `elearning`.  
> - Seluruh 43 file PHP fondasi telah diuji statis (`php -l`) dan menghasilkan **0 syntax error (43/43 lolos)**.
