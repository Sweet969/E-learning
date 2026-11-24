# E-Learning MH YASIN

Sistem Manajemen Pembelajaran Daring (*Learning Management System*) untuk lingkungan sekolah madrasah / SMP, dibangun dengan arsitektur **Laravel 10**, **MySQL 8.0**, **Bootstrap 5**, dan **Vite**.

Sistem dirancang untuk mendukung tata kelola akademik berbasis tahun ajaran, pembelajaran terstruktur, absensi tatap muka berbatas waktu dengan audit trail, serta evaluasi kuis dan tugas dengan kontrol publikasi nilai terpadu.

---

## 1. Stack Teknologi & Versi Runtime

- **Backend Framework:** [Laravel 10.x](https://laravel.com/)
- **Bahasa Pemrograman:** PHP `^8.1` (Direkomendasikan PHP 8.1.x atau 8.2.x)
- **Basis Data:** MySQL `8.0+` / MariaDB `10.4+` (Engine InnoDB, Charset `utf8mb4_unicode_ci`)
- **Frontend & Styling:** Bootstrap `5.3`, Bootstrap Icons, Sass, SweetAlert2
- **Build Tool:** Vite `^5.0`, Laravel Vite Plugin `^1.0`
- **Pustaka Dokumen & Ekspor:** Barryvdh Laravel DomPDF `^3.1`, Maatwebsite Laravel Excel `^3.1`
- **Manajemen Ketergantungan:** Composer `2.x`, Node.js `^18.0` & NPM `^9.0`
- **Zona Waktu Aplikasi:** `Asia/Jakarta` (WIB)

---

## 2. Fitur Utama & Modul Sistem

Sistem mendukung tiga peran pengguna (*Role-Based Access Control*):

### A. Administrator Sekolah (`/admin`)
- **Master Data Akademik:** Pengelolaan Tahun Ajaran & Semester (dengan kontrol tahun aktif tunggal), Rombongan Belajar (Kelas), dan Mata Pelajaran per tahun ajaran.
- **Penugasan Mengajar (Pengajaran):** Pemetaan guru pengampu, kelas, mata pelajaran, dan tahun ajaran secara terikat (*academic year scoping / Strategy A1*).
- **Manajemen Pengguna:** Pendaftaran dan reset password akun Admin, Guru, dan Siswa.
- **Koreksi Absensi & Audit History:** Fasilitas perbaikan status kehadiran siswa oleh admin disertai kewajiban pengisian alasan koreksi dan pencatatan riwayat audit *append-only* (`ON DELETE RESTRICT`).
- **Laporan & Rekapitulasi Ekspor:** Laporan kehadiran dan nilai siswa terformat dalam format **PDF** dan **Excel (.xlsx)**.

### B. Guru Pengampu (`/guru`)
- **Jadwal Mengajar:** Kalender pertemuan dan monitoring jadwal tatap muka.
- **Absensi Siswa Otomatis Terkunci:** Pengisian kehadiran dengan toleransi waktu otomatis (*attendance lock middleware*).
- **Materi & Video Pembelajaran:** Unggah dokumen pembelajaran pada *private storage* (PDF, DOCX, ZIP s.d. 10MB) serta integrasi video pembelajaran YouTube.
- **Tugas Siswa:** Pembuatan tugas dengan pilihan pengumpulan berkas, teks langsung, atau tautan video, disertai penilaian terstruktur.
- **Kuis Daring Terpadu:** Kuis berbatas waktu dengan dukungan bank soal Pilihan Ganda (*auto-scoring*) dan Isian Singkat (*manual grading*), dilengkapi tombol *Publikasikan Nilai* yang aman dari *race condition*.

### C. Siswa (`/siswa`)
- **Dashboard Siswa:** Ringkasan jadwal harian, pengumuman, dan tugas aktif semester berjalan.
- **Pengerjaan Kuis Interaktif:** Timer hitungan mundur otomatis (*live countdown*) dan *auto-submit* saat durasi berakhir.
- **Pemberitahuan Nilai Terproteksi:** Nilai kuis dan evaluasi tugas hanya dapat dilihat setelah resmi dipublikasikan oleh guru pengampu.
- **Notifikasi In-App:** Lonceng notifikasi navbar untuk tugas baru, materi baru, dan pembukaan kuis.
- **Forum Diskusi:** Ruang tanya-jawab terisolasi per mata pelajaran dan kelas.

---

## 3. Persyaratan Lingkungan & Instalasi

### 3.1 Prasyarat Sistem
Pastikan perangkat Anda telah terpasang:
- PHP `>= 8.1.0` dengan ekstensi aktif: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`, `zip`.
- MySQL Server `>= 8.0` (tersedia secara lokal melalui Laragon, XAMPP, atau Docker).
- Composer `>= 2.2`.
- Node.js `>= 18.x` dan NPM.

### 3.2 Langkah Instalasi Repositori Bersih (*Fresh Clone*)

1. **Clone Repositori:**
   ```bash
   git clone https://github.com/mhyasin/e-learning.git
   cd e-learning
   ```

2. **Instal Dependensi Backend (PHP):**
   ```bash
   composer install
   ```

3. **Instal Dependensi Frontend (Node):**
   ```bash
   npm install
   ```

4. **Konfigurasi Environment:**
   Salin file konfigurasi contoh ke `.env`:
   ```bash
   cp .env.example .env
   ```
   Buka file `.env` dan sesuaikan koneksi database lokal Anda:
   ```ini
   APP_NAME="E-Learning MH YASIN"
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://localhost:8000
   APP_TIMEZONE=Asia/Jakarta

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=elearning
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   > **PERINGATAN KEAMANAN:** Jangan pernah mengarahkan konfigurasi `.env` lokal ke basis data produksi.

5. **Generate Kunci Aplikasi (App Key):**
   ```bash
   php artisan key:generate
   ```

6. **Persiapan Basis Data Lokal:**
   Buat basis data baru pada MySQL:
   ```sql
   CREATE DATABASE `elearning` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

7. **Jalankan Migration & Seeder Bawaan:**
   ```bash
   php artisan migrate --seed
   ```

8. **Buat Tautan Symbolic Storage:**
   ```bash
   php artisan storage:link
   ```

9. **Kompilasi Aset Frontend:**
   ```bash
   npm run build
   ```
   *(Gunakan `npm run dev` untuk lingkungan pengembangan dengan hot-reload).*

10. **Jalankan Server Lokal:**
    ```bash
    php artisan serve
    ```
    Aplikasi dapat diakses melalui browser pada `http://localhost:8000`.

---

## 4. Pengujian Otomatis (*Automated Testing*)

Proyek ini dilengkapi rangkaian pengujian otomatis komprehensif mencakup *Unit Tests*, *Feature Tests*, dan *Concurrency Isolation Tests*.

### Basis Data Pengujian Terpisah
Sistem secara mutlak memisahkan lingkungan pengujian dari basis data utama aplikasi melalui konfigurasi `phpunit.xml`:
- **Database Test:** `elearning_test`
- Sebelum menjalankan pengujian untuk pertama kali, pastikan database pengujian telah dibuat:
  ```sql
  CREATE DATABASE `elearning_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  ```

### Menjalankan Seluruh Test Suite
```bash
php artisan test
```
*Catatan:* Jangan menggunakan opsi `--parallel` karena modul *real concurrency test* memanfaatkan *table locking* nyata pada koneksi PDO ganda MySQL.

---

## 5. Keamanan & Penyimpanan Berkas

- **Penyimpanan Berkas Privat:** Berkas materi pembelajaran dan tugas siswa disimpan pada disk terproteksi (`storage/app/private`) dan tidak dapat diakses langsung melalui URL publik. Seluruh proses unduh divalidasi oleh *authorization gates* berdasarkan kelas dan hak akses siswa/guru.
- **Audit Trail Immutability:** Tabel `riwayat_koreksi_absensi` dilindungi oleh foreign key constraint berstatus `ON DELETE RESTRICT` pada basis data untuk menjamin akuntabilitas data riwayat kehadiran.
- **Sesi & Idle Timeout:** Sesi pengguna memiliki masa aktif idle selama 120 menit dengan penegakan *server-side timeout* dan pencabutan *remember token* saat terjadi *auto-logout idle*.

---

## 6. Kredensial Akun Bawaan (Pengembangan Lokal)

Untuk panduan alur kerja pengguna secara terperinci dan daftar akun pengujian bawaan (*local demo accounts*), silakan merujuk pada:
👉 [DOKUMENTASI_PENGGUNAAN.md](file:///R:/laragon/www/E-Learning/DOKUMENTASI_PENGGUNAAN.md)

---

## 7. Lisensi

Status lisensi perangkat lunak saat ini tercatat pada `composer.json` (`MIT`). Penetapan lisensi publik resmi repositori tunduk pada keputusan akhir pemilik proyek E-Learning MH Yasin.
