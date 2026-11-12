# LAPORAN AUDIT KEAMANAN PENYIMPANAN DAN AKSES FILE (STEP 3.4.2.1)
## E-LEARNING MH YASIN

**Tanggal Audit:** 12 November 2026
**Workspace:** `R:\laragon\www\E-Learning`
**Branch:** `main`
**Baseline HEAD Commit:** `efe4287e189adc0f8d36b7018ec0249caac69f1e` (`efe4287`)
**Lingkungan Framework:** Laravel 10 / PHP 8.2 / MySQL
**Database Utama:** `elearning` | **Database Testing:** `elearning_test`
**Metode:** STRICTLY READ-ONLY SECURITY AUDIT
**Status Audit:** COMPLETED (NO CODE / CONFIG / DB CHANGES PERFORMED)

---

## 1. RINGKASAN EKSEKUTIF

Audit keamanan ini dilakukan secara ketat dengan metode *read-only* untuk memeriksa arsitektur penyimpanan, mekanisme akses, dan proteksi otorisasi seluruh berkas yang diunggah ke dalam sistem E-Learning MH Yasin. Fokus utama evaluasi adalah memverifikasi temuan awal **SEC-LOW-03** terkait penyimpanan berkas jawaban tugas siswa pada direktori publik (`public` disk) serta mengevaluasi potensi *Broken Access Control*, *Insecure Direct Object Reference* (IDOR), *Information Disclosure*, dan *Orphaned Physical Files*.

### Kesimpulan Pokok Audit:
1. **Temuan Awal SEC-LOW-03 Terkonfirmasi Penuh (CONFIRMED):**
   Berkas jawaban tugas siswa (`file_jawaban`) saat ini disimpan pada disk `public` (`storage/app/public/tugas/jawaban`) dan diakses pada Blade template menggunakan helper `asset('storage/' . $p->file_jawaban)`. Karena symbolic link (NTFS Junction) `public/storage` aktif, seluruh berkas jawaban tugas siswa disajikan langsung oleh web server (Apache/Nginx) secara statis **tanpa melewati kernel HTTP Laravel, tanpa middleware autentikasi, dan tanpa otorisasi kepemilikan**.
2. **Reklasifikasi Risiko SEC-LOW-03 Menjadi MEDIUM (`SEC-MED-03`):**
   Meskipun nama berkas di-hash secara acak (`Str::random(40)`) oleh method `store()`, ketergantungan semata-mata pada kerahasiaan URL (*security through obscurity*) untuk berkas hasil ujian/tugas siswa melanggar prinsip *Defense in Depth* dan *Least Privilege*. Sekali tautan tersebut terpapar (riwayat peramban, log proksi, shoulder surfing, pembagian tautan antar-siswa), siapa pun dapat mengunduh berkas jawaban siswa tanpa login. Yang lebih kritis: **tidak ada route download terproteksi sama sekali** untuk berkas jawaban siswa pada sistem saat ini.
3. **Temuan Tambahan yang Teridentifikasi:**
   - **SEC-LOW-04 (CONFIRMED):** Materi pembelajaran (`file_materi`) dan lembar soal guru (`file_soal`) juga disimpan pada disk `public`. Meskipun controller menyediakan route download dengan pengecekan kelas/guru, keberadaan berkas pada disk publik memungkinkan *direct static bypass* terhadap proteksi controller tersebut.
   - **SEC-LOW-05 (CONFIRMED):** Potensi berkas fisik yatim (*orphaned files*) akibat operasi `SoftDeletes` pada `tugas` serta database cascading delete (`cascadeOnDelete`) pada tabel `users` dan `pengajaran` yang menghapus baris tabel tanpa membersihkan berkas fisik dari storage.
   - **SEC-INF-02 (CONFIRMED):** Kolom dan accessor `avatar` pada model `User` mengarah ke `storage/` publik namun saat ini bersifat *dormant* (belum ada modul upload avatar aktif).

---

## 2. INVENTARISASI SISTEM PENYIMPANAN DAN BERKAS

### 2.1. Tabel dan Kolom Database Terkait Berkas
Pemeriksaan menyeluruh pada seluruh berkas migrasi database (`database/migrations/`) menemukan 4 kolom yang menyimpan path/nama berkas:

| No | Tabel | Kolom | Tipe Data | Nullable | Deskripsi Fungsional |
|---|---|---|---|---|---|
| 1 | `pengumpulan_tugas` | `file_jawaban` | `VARCHAR(255)` | Ya | Path berkas jawaban yang diunggah oleh siswa (tipe pengumpulan: `file`) |
| 2 | `tugas` | `file_soal` | `VARCHAR(255)` | Ya | Path lampiran berkas lembar soal yang diunggah oleh guru |
| 3 | `materi` | `file_path` | `VARCHAR(255)` | Ya | Path modul/dokumen materi pembelajaran yang diunggah guru |
| 4 | `users` | `avatar` | `VARCHAR(255)` | Ya | Path foto profil pengguna (kolom migrasi awal, saat ini belum diimplementasikan endpoint upload-nya) |

*Catatan Khusus Video Pembelajaran:*
Tabel `video_pembelajaran` menyimpan kolom `url_video` (`TEXT`), yang divalidasi sebagai URL (misal: YouTube) dan diekstrak menjadi `youtube_id` serta URL embed. Modul video tidak menerima atau menyimpan berkas video lokal sama sekali.

### 2.2. Controller Penerima Berkas Upload

| Controller | Method | Request Field | Target Folder & Disk | Naming Strategy |
|---|---|---|---|---|
| `App\Http\Controllers\Siswa\TugasController` | `submit()` | `file_jawaban` | `tugas/jawaban` (`public`) | Auto-hash 40 karakter (`UploadedFile::store`) |
| `App\Http\Controllers\Guru\TugasController` | `store()` & `update()` | `file_soal` | `tugas` (`public`) | Auto-hash 40 karakter (`UploadedFile::store`) |
| `App\Http\Controllers\Guru\MateriController` | `store()` & `update()` | `file_materi` | `materi` (`public`) | Auto-hash 40 karakter (`UploadedFile::store`) |

### 2.3. Model dan Accessor URL Berkas

1. **`App\Models\Materi`** ([`app/Models/Materi.php`](file:///r:/laragon/www/E-Learning/app/Models/Materi.php#L32-L40)):
   ```php
   public function getFileUrlAttribute(): ?string
   {
       return $this->file_path ? asset('storage/' . $this->file_path) : null;
   }
   ```
2. **`App\Models\Tugas`** ([`app/Models/Tugas.php`](file:///r:/laragon/www/E-Learning/app/Models/Tugas.php#L51-L54)):
   ```php
   public function getFileSoalUrlAttribute(): ?string
   {
       return $this->file_soal ? asset('storage/' . $this->file_soal) : null;
   }
   ```
3. **`App\Models\User`** ([`app/Models/User.php`](file:///r:/laragon/www/E-Learning/app/Models/User.php#L71-L76)):
   ```php
   public function getAvatarUrlAttribute(): string
   {
       if ($this->avatar) {
           return asset('storage/' . $this->avatar);
       }
       return asset('images/default-avatar.png');
   }
   ```
4. **`App\Models\PengumpulanTugas`** ([`app/Models/PengumpulanTugas.php`](file:///r:/laragon/www/E-Learning/app/Models/PengumpulanTugas.php)):
   Tidak memiliki accessor URL; tautan langsung dibentuk secara manual pada template Blade melalui `asset('storage/' . $p->file_jawaban)`.

---

## 3. ANALISIS KONFIGURASI PENYIMPANAN DAN WEB SERVER

### 3.1. Konfigurasi `config/filesystems.php`
Berdasarkan pemeriksaan file konfigurasi [`config/filesystems.php`](file:///r:/laragon/www/E-Learning/config/filesystems.php#L33-L75):
- Default disk: `'local'` (`storage_path('app')`).
- Public disk:
  ```php
  'public' => [
      'driver' => 'local',
      'root' => storage_path('app/public'),
      'url' => env('APP_URL').'/storage',
      'visibility' => 'public',
      'throw' => false,
  ],
  ```
- Symlink configuration:
  ```php
  'links' => [
      public_path('storage') => storage_path('app/public'),
  ],
  ```

### 3.2. Status dan Karakteristik Symbolic Link Aktual
Pemeriksaan sistem berkas Windows pada path `R:\laragon\www\E-Learning\public\storage` mengonfirmasi:
- **Tipe Link:** NTFS Junction (`ReparsePoint`).
- **Target:** `R:\laragon\www\E-Learning\storage\app\public`.
- **Status:** Aktif dan dapat diakses langsung oleh web server.

### 3.3. Perilaku Web Server (Apache `.htaccess` & Nginx)
Pemeriksaan file [`public/.htaccess`](file:///r:/laragon/www/E-Learning/public/.htaccess#L17-L20) menunjukkan konfigurasi penanganan berkas statis:
```apache
RewriteCond %{REQUEST_FILENAME} !-d
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^ index.php [L]
```
**Analisis Keamanan Server:**
1. Karena `public/storage` adalah junction ke direktori fisik `storage/app/public`, setiap permintaan HTTP yang mengarah ke `/storage/tugas/jawaban/<nama_file>` dideteksi oleh web server sebagai berkas yang valid (`-f`).
2. Web server langsung menyajikan (*serves*) berkas biner tersebut ke peramban tanpa pernah meneruskan permintaan ke `index.php`.
3. Akibatnya, **seluruh lapisan keamanan aplikasi Laravel (Session, Auth Guard, Middleware, RBAC) sepenuhnya di-bypass**.

### 3.4. Validasi Ekstensi, MIME, dan Ukuran Berkas
Pemeriksaan form request menunjukkan bahwa aplikasi menerapkan validasi upload yang cukup ketat:

| Form Request | Input | Aturan Validasi | Batas Ukuran |
|---|---|---|---|
| `SubmitTugasRequest` | `file_jawaban` | `'required', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,txt,jpg,jpeg,png', 'max:20480'` | 20 MB |
| `TugasRequest` | `file_soal` | `'nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,txt,jpg,jpeg,png', 'max:20480'` | 20 MB |
| `MateriRequest` | `file_materi` | `'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,txt,jpg,jpeg,png', 'max:20480'` | 20 MB |

*Analisis:*
- Ekstensi berbahaya (`.php`, `.phtml`, `.phar`, `.exe`, `.sh`) ditolak oleh validator Laravel.
- Penamaan berkas menggunakan enkripsi hash internal Laravel (`store('path', 'public')`), sehingga manipulasi nama berkas asli dari pengguna (*path traversal on upload* seperti `../../shell.php`) tidak berdampak pada nama berkas yang disimpan di storage.

---

## 4. ANALISIS AKSES DAN OTORISASI FILE

### 4.1. Inventarisasi Route Terkait Berkas

Pemeriksaan pada [`routes/web.php`](file:///r:/laragon/www/E-Learning/routes/web.php) menemukan 3 route download yang terdaftar:

1. **`guru.materi.download`** (`GET /guru/materi/{materi}/download`):
   - Middleware: `['auth', 'role:guru']`
   - Controller: `App\Http\Controllers\Guru\MateriController@download`
   - Otorisasi: `if ($materi->pengajaran->guru_id !== auth()->id()) abort(403);`
2. **`siswa.materi.download`** (`GET /siswa/materi/{materi}/download`):
   - Middleware: `['auth', 'role:siswa']`
   - Controller: `App\Http\Controllers\Siswa\MateriController@download`
   - Otorisasi: `if (!$kelas || $materi->pengajaran->kelas_id !== $kelas->id) abort(403);`
3. **`siswa.tugas.download-soal`** (`GET /siswa/tugas/{tugas}/download-soal`):
   - Middleware: `['auth', 'role:siswa']`
   - Controller: `App\Http\Controllers\Siswa\TugasController@downloadSoal`
   - Otorisasi: `if (!$kelas || $tugas->pengajaran->kelas_id !== $kelas->id) abort(403);`

### 4.2. Ketiadaan Route Download untuk Berkas Kritis (Defisiensi Arsitektur)

Audit menemukan defisiensi penting pada rancangan routing aplikasi:
1. **Tidak Ada Route Download untuk `file_jawaban` Siswa:**
   - Baik untuk peran Guru maupun Siswa, sistem **tidak memiliki route controller** untuk mengunduh atau meninjau berkas jawaban tugas siswa.
   - Pada halaman penilaian guru ([`resources/views/guru/tugas/penilaian.blade.php#L127`](file:///r:/laragon/www/E-Learning/resources/views/guru/tugas/penilaian.blade.php#L127)):
     ```blade
     <a href="{{ asset('storage/' . $p->file_jawaban) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2 d-inline-flex align-items-center gap-1" style="font-size: 12px;">
         <i class="bi bi-download"></i> Unduh Berkas
     </a>
     ```
   - Pada halaman detail tugas siswa ([`resources/views/siswa/tugas/show.blade.php#L96`](file:///r:/laragon/www/E-Learning/resources/views/siswa/tugas/show.blade.php#L96)):
     ```blade
     <a href="{{ asset('storage/' . $pengumpulan->file_jawaban) }}" target="_blank" class="btn btn-sm btn-outline-primary">
         <i class="bi bi-download"></i> Unduh
     </a>
     ```
2. **Tidak Ada Route Download Lembar Soal Guru:**
   - Siswa memiliki route `siswa.tugas.download-soal`.
   - Namun Guru pada halaman index tugas ([`resources/views/guru/tugas/index.blade.php#L62`](file:///r:/laragon/www/E-Learning/resources/views/guru/tugas/index.blade.php#L62)) dan edit tugas ([`resources/views/guru/tugas/edit.blade.php#L94`](file:///r:/laragon/www/E-Learning/resources/views/guru/tugas/edit.blade.php#L94)) langsung diarahkan ke URL statis `asset('storage/' . $tugas->file_soal)`.

---

## 5. MATRIKS AKSES BERKAS BERDASARKAN ROLE

Tabel berikut membandingkan **Akses yang Direncanakan (Design Policy)**, **Akses Aktual via Route Terproteksi Laravel**, dan **Akses Aktual via Direct URL Static Server (`/storage/...`)**:

| Jenis Berkas | Role Pengguna | Kebijakan Desain yang Direncanakan | Akses Aktual via Route Laravel | Akses Aktual via Direct Static URL | Status Keamanan |
|---|---|---|---|---|---|
| **File Jawaban Siswa** (`file_jawaban`) | **Guest (Tanpa Login)** | Ditolak Total | Tidak Ada Route (404) | **BISA DIAKSES (HTTP 200)** | **VULNERABLE (Bypass Total)** |
| | **Siswa Pemilik** | Diizinkan | Tidak Ada Route (404) | BISA DIAKSES (HTTP 200) | Insecure Delivery |
| | **Siswa Lain (Beda Akun/Kelas)** | Ditolak Total | Tidak Ada Route (404) | **BISA DIAKSES (HTTP 200)** | **VULNERABLE (Bypass Total)** |
| | **Guru Pengampu** | Diizinkan | Tidak Ada Route (404) | BISA DIAKSES (HTTP 200) | Insecure Delivery |
| | **Guru Lain** | Ditolak Total | Tidak Ada Route (404) | **BISA DIAKSES (HTTP 200)** | **VULNERABLE (Bypass Total)** |
| | **Admin** | Read-only Audit | Tidak Ada Route (404) | BISA DIAKSES (HTTP 200) | Insecure Delivery |
| **File Lembar Soal** (`file_soal`) | **Guest (Tanpa Login)** | Ditolak Total | Ditolak (302 Redirect Login) | **BISA DIAKSES (HTTP 200)** | **VULNERABLE (Bypass Total)** |
| | **Siswa Kelas Terkait** | Diizinkan | Diizinkan (`tugas.download-soal`) | BISA DIAKSES (HTTP 200) | Insecure Delivery |
| | **Siswa Kelas Lain** | Ditolak Total | Ditolak (403 Forbidden) | **BISA DIAKSES (HTTP 200)** | **VULNERABLE (Bypass Proteksi)** |
| | **Guru Pembuat** | Diizinkan | Tidak Ada Route Guru | BISA DIAKSES (HTTP 200) | Insecure Delivery |
| | **Guru Lain** | Ditolak Total | Ditolak (403 Forbidden) | **BISA DIAKSES (HTTP 200)** | **VULNERABLE (Bypass Proteksi)** |
| | **Admin** | Read-only Audit | Ditolak Role Middleware (403) | BISA DIAKSES (HTTP 200) | Insecure Delivery |
| **File Materi Modul** (`file_path`) | **Guest (Tanpa Login)** | Ditolak Total | Ditolak (302 Redirect Login) | **BISA DIAKSES (HTTP 200)** | **VULNERABLE (Bypass Total)** |
| | **Siswa Kelas Terkait** | Diizinkan | Diizinkan (`materi.download`) | BISA DIAKSES (HTTP 200) | Insecure Delivery |
| | **Siswa Kelas Lain** | Ditolak Total | Ditolak (403 Forbidden) | **BISA DIAKSES (HTTP 200)** | **VULNERABLE (Bypass Proteksi)** |
| | **Guru Pengampu** | Diizinkan | Diizinkan (`materi.download`) | BISA DIAKSES (HTTP 200) | Insecure Delivery |
| | **Guru Lain** | Ditolak Total | Ditolak (403 Forbidden) | **BISA DIAKSES (HTTP 200)** | **VULNERABLE (Bypass Proteksi)** |
| | **Admin** | Read-only Audit | Ditolak Role Middleware (403) | BISA DIAKSES (HTTP 200) | Insecure Delivery |

---

## 6. PENGUJIAN SKENARIO KEAMANAN (7 SKENARIO EVALUASI)

### Skenario 1: Pengguna Tanpa Login (Guest) Mengakses Berkas
- **Akses via Route Controller:**
  Jika guest mengakses `route('guru.materi.download')`, `route('siswa.materi.download')`, atau `route('siswa.tugas.download-soal')`, sistem langsung meredirect ke halaman login (`302 Found -> /login`) oleh middleware `auth`.
- **Akses via Direct Static URL:**
  Jika guest memiliki URL langsung berkas (misal: `http://localhost/storage/tugas/jawaban/hash40.pdf`), web server langsung mengembalikan berkas tersebut dengan respons `HTTP 200 OK`. Tidak ada pengecekan session cookie apa pun.
- **Hasil:** **GAGAL MEMENUHI ISOLASI AKSES.**

### Skenario 2: Siswa A Mencoba Mengakses Berkas Jawaban Siswa B
- **Akses via Route Controller:**
  Tidak ada route controller untuk mengunduh jawaban tugas.
- **Akses via Direct Static URL:**
  Jika Siswa A mendapatkan tautan berkas Siswa B (misalnya dari history browser komputer laboratorium bersama, bahu melihat layar/shoulder surfing, atau pembagian tautan), Siswa A dapat langsung membuka dan mengunduh berkas jawaban Siswa B. Hal ini merusak integritas penilaian akademik (potensi plagiarisme jawaban tugas/esai).
- **Hasil:** **GAGAL MEMENUHI ISOLASI AKSES SISWA.**

### Skenario 3: Siswa Mencoba Mengakses Berkas Materi / Tugas Kelas Lain
- **Akses via Route Controller:**
  Controller memeriksa keanggotaan kelas aktif (`$materi->pengajaran->kelas_id !== $kelas->id`). Teruji secara otomatis pada test suite (`MateriVideoTest::test_siswa_cannot_download_materi_of_another_class`), menghasilkan respons `403 Forbidden`.
- **Akses via Direct Static URL:**
  Jika siswa kelas 7 mengetahui URL materi/soal milik kelas 8 atau kelas 9 di `/storage/materi/...`, web server tetap melayani permintaan tersebut dengan respons `HTTP 200 OK`. Proteksi controller di-bypass.
- **Hasil:** **PROTEKSI CONTROLLER DAPAT DI-BYPASS SECARA STATIS.**

### Skenario 4: Guru Mencoba Mengakses Berkas Tugas di Luar Pengajarannya
- **Akses via Route Controller:**
  Pada modul materi, controller memverifikasi `$materi->pengajaran->guru_id !== auth()->id()`, menghasilkan `403 Forbidden`.
- **Akses via Direct Static URL:**
  Melalui URL `/storage/...`, guru dapat mengakses seluruh berkas materi atau jawaban siswa dari guru lain tanpa hambatan.
- **Hasil:** **ISOLASI ANTAR-GURU DAPAT DI-BYPASS.**

### Skenario 5: Guru Mengakses Berkas Siswa Dalam Pengajarannya
- **Alur Saat Ini:**
  Guru membuka halaman penilaian tugas (`guru.tugas.penilaian`). Tautan berkas jawaban siswa yang dirender adalah `<a href="{{ asset('storage/' . $p->file_jawaban) }}">`.
- **Kelemahan:**
  Meskipun guru berhak mengakses berkas tersebut, arsitektur penyajian berkas memaksa guru untuk mengaksesnya melalui saluran publik statis tanpa audit log akses pengunduhan pada backend Laravel.
- **Hasil:** **BERFUNGSI TETAPI MENGGUNAKAN SALURAN PENYIMPANAN YANG TIDAK AMAN.**

### Skenario 6: Admin Mengakses Berkas Sesuai Kewenangannya
- **Akses via Route Controller:**
  Admin tidak memiliki route atau menu pengelolaan berkas tugas/materi. Jika admin mencoba mengakses route siswa atau guru, `RoleMiddleware` menolak dengan respons `403 Forbidden`.
- **Akses via Direct Static URL:**
  Admin dapat mengakses berkas jika mengetahui URL-nya, tetapi tidak ada antarmuka audit bawaan di dashboard admin.
- **Hasil:** **TIDAK ADA INTEGRASI ROUTE FORMAL UNTUK PERAN ADMIN.**

### Skenario 7: Manipulasi ID dan Path Berkas (IDOR & Path Traversal)
- **Manipulasi ID pada Route (IDOR):**
  Pada route download materi (`materi/{materi}/download`), Laravel menggunakan *Route Model Binding*. Jika ID diubah ke ID materi kelas/guru lain, pengecekan otorisasi di dalam method controller (`download()`) secara konsisten menggagalkan akses dengan `abort(403)`.
- **Path Traversal pada Upload:**
  Saat proses penyimpanan berkas, framework Laravel menggunakan method `$file->store()`, yang mengekstrak nama unik acak (`Str::random(40)`) dan menyimpannya di subfolder statis (`tugas/jawaban/`, `tugas/`, atau `materi/`). Karakter traversal seperti `../` dari nama berkas asli klien diabaikan.
- **Hasil:** **AMAN DARI MANIPULASI IDOR ROUTE DAN PATH TRAVERSAL, NAMUN LEMAH PADA LEVEL AKSES STATIS.**

---

## 7. ANALISIS SIKLUS HIDUP BERKAS DAN BERKAS YATIM (ORPHAN FILES)

Audit memeriksa skenario pembersihan berkas fisik saat data database diperbarui atau dihapus:

### 7.1. Penggantian Berkas (*File Replacement*)
- Pada `Guru\MateriController@update` dan `Guru\TugasController@update`, sistem memeriksa `Storage::disk('public')->exists($filePath)` dan menghapus berkas lama sebelum menyimpan berkas baru.
- Pada `Siswa\TugasController@submit`, sistem memeriksa berkas jawaban lama dan menghapusnya jika siswa mengunggah revisi sebelum tenggat waktu.
- **Status:** Penanganan penggantian berkas berjalan dengan baik dan bersih.

### 7.2. Penghapusan Entitas Mandiri (*Direct Model Deletion*)
- Pada `Guru\MateriController@destroy`, berkas materi fisik dihapus dengan `Storage::disk('public')->delete($materi->file_path)`.
- Pada `Guru\TugasController@destroy`, model `Tugas` menggunakan `SoftDeletes` ([`app/Models/Tugas.php#L10`](file:///r:/laragon/www/E-Learning/app/Models/Tugas.php#L10)). Method `destroy()` menghapus berkas fisik soal (`$tugas->file_soal`), lalu menjalankan `$tugas->delete()`.
- **Dampak Soft Delete:**
  Karena penghapusan `Tugas` adalah soft delete (`deleted_at` terisi), relasi `pengumpulan_tugas` pada database tetap ada dan berkas fisik jawaban siswa (`file_jawaban`) **tidak dihapus dari storage**. Hal ini tepat untuk audit riwayat siswa, namun jika tugas nantinya di-*force delete*, tidak ada mekanisme pembersihan berkas jawaban otomatis.

### 7.3. Penghapusan Kaskade Database (*Foreign Key Cascade*)
- Jika Admin menghapus entitas `User` (Siswa) melalui `Admin\PenggunaController@destroy`, database MySQL mengeksekusi `ON DELETE CASCADE` pada tabel `pengumpulan_tugas`.
- Baris tabel `pengumpulan_tugas` dihapus dari MySQL, **namun berkas fisik di `storage/app/public/tugas/jawaban/` tidak pernah terhapus**. Berkas fisik tersebut menjadi berkas yatim (*orphaned files*) selamanya di server.
- Hal serupa terjadi jika Admin menghapus data `pengajaran` atau `kelas`: seluruh record materi dan tugas dihapus oleh MySQL tanpa mengeksekusi model event Laravel, meninggalkan seluruh berkas materi dan tugas pada disk server.

---

## 8. RINCIAN TEMUAN AUDIT

### TEMUAN 1: SEC-MED-03 (Eskalasi dari SEC-LOW-03)
- **Tingkat Risiko:** **Medium**
- **Kategori:** *Broken Access Control (OWASP Top 10 - A01:2021) / CWE-552*
- **Status:** **CONFIRMED**
- **Lokasi Kode:**
  - [`app/Http/Controllers/Siswa/TugasController.php#L101`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/TugasController.php#L101)
  - [`resources/views/guru/tugas/penilaian.blade.php#L127`](file:///r:/laragon/www/E-Learning/resources/views/guru/tugas/penilaian.blade.php#L127)
  - [`resources/views/siswa/tugas/show.blade.php#L96`](file:///r:/laragon/www/E-Learning/resources/views/siswa/tugas/show.blade.php#L96)
  - [`public/storage`](file:///r:/laragon/www/E-Learning/public/storage) (Symlink Junction)
- **Bukti Kode Aktual:**
  ```php
  // Siswa/TugasController.php:101
  $filePath = $request->file('file_jawaban')->store('tugas/jawaban', 'public');
  ```
  ```blade
  <!-- guru/tugas/penilaian.blade.php:127 -->
  <a href="{{ asset('storage/' . $p->file_jawaban) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2 d-inline-flex align-items-center gap-1" style="font-size: 12px;">
      <i class="bi bi-download"></i> Unduh Berkas
  </a>
  ```
  ```blade
  <!-- siswa/tugas/show.blade.php:96 -->
  <a href="{{ asset('storage/' . $pengumpulan->file_jawaban) }}" target="_blank" class="btn btn-sm btn-outline-primary">
      <i class="bi bi-download"></i> Unduh
  </a>
  ```
- **Dampak Keamanan:**
  Berkas jawaban tugas siswa memuat data pribadi, nama siswa, dan hasil pengerjaan akademik yang bersifat konfidensial. Karena disimpan pada disk publik dan disajikan via URL statis `asset('storage/...')`, siapa pun yang memiliki tautan berkas dapat mengunduh berkas tersebut tanpa perlu terotentikasi. Tidak adanya route download di controller menyebabkan sistem 100% bergantung pada saluran publik tanpa mekanisme otorisasi kepemilikan.
- **Skenario Eksploitasi Konseptual:**
  1. Siswa A mengunggah jawaban tugas esai/proyek di laboratorium sekolah.
  2. Guru membuka berkas jawaban Siswa A di browser. URL berkas statis tercatat di riwayat browser atau cache komputer (`http://elearning.test/storage/tugas/jawaban/X9yT...pdf`).
  3. Siswa B membuka komputer yang sama atau melihat riwayat peramban, lalu mengunduh berkas jawaban Siswa A.
  4. Siswa B menyalin isi tugas Siswa A dan mengunggahnya sebagai jawabannya sendiri sebelum tenggat waktu berakhir.
- **Rekomendasi Perbaikan:**
  1. Pindahkan penyimpanan berkas jawaban tugas dari disk `'public'` ke disk privat (`'local'`, misal: `storage/app/private/tugas/jawaban` atau `storage_path('app/tugas/jawaban')`).
  2. Buat route download terproteksi khusus untuk berkas jawaban tugas:
     - `guru.tugas.download-jawaban` untuk Guru pengampu (verifikasi guru pengajaran).
     - `siswa.tugas.download-jawaban` untuk Siswa pemilik (verifikasi ID siswa pemilik).
     - Admin route (jika diperlukan untuk audit).
  3. Ganti pemanggilan `asset('storage/' . $p->file_jawaban)` pada Blade dengan helper route download terproteksi (`route('guru.tugas.download-jawaban', ...)`, dsb.).

---

### TEMUAN 2: SEC-LOW-04
- **Tingkat Risiko:** **Low**
- **Kategori:** *Security Architecture Inconsistency & Direct Static Bypass*
- **Status:** **CONFIRMED**
- **Lokasi Kode:**
  - [`app/Http/Controllers/Guru/MateriController.php#L56`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Guru/MateriController.php#L56) (`store('materi', 'public')`)
  - [`app/Http/Controllers/Guru/TugasController.php#L59`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Guru/TugasController.php#L59) (`store('tugas', 'public')`)
  - [`resources/views/guru/tugas/edit.blade.php#L94`](file:///r:/laragon/www/E-Learning/resources/views/guru/tugas/edit.blade.php#L94) (`asset('storage/' . $tugas->file_soal)`)
  - [`resources/views/guru/tugas/index.blade.php#L62`](file:///r:/laragon/www/E-Learning/resources/views/guru/tugas/index.blade.php#L62) (`asset('storage/' . $t->file_soal)`)
- **Bukti Kode Aktual:**
  ```php
  // Guru/MateriController.php:56
  $filePath = $request->file('file_materi')->store('materi', 'public');
  // Guru/TugasController.php:59
  $fileSoalPath = $request->file('file_soal')->store('tugas', 'public');
  ```
- **Dampak Keamanan:**
  Terdapat inkonsistensi arsitektur: controller telah mengimplementasikan logika otorisasi yang ketat pada method download (seperti pembatasan kelas dan guru pengampu), namun penempatan berkas fisik pada disk `'public'` membuka celah *direct static bypass*. Selain itu, antarmuka guru untuk melihat lembar soal tugas masih menggunakan `asset('storage/...')` alih-alih route download terproteksi.
- **Skenario Eksploitasi Konseptual:**
  Seorang siswa kelas 7 mendapatkan tautan lembar soal tugas kelas 8 atau materi khusus dari tautan yang dibagikan guru di grup perpesanan. Meskipun siswa tersebut tidak dapat mengunduh via menu aplikasi (ditolak 403 oleh `Siswa\MateriController`), siswa tetap dapat mengakses dan mengunduh berkas langsung melalui URL statis web server.
- **Rekomendasi Perbaikan:**
  1. Pindahkan penyimpanan berkas `file_materi` dan `file_soal` ke disk privat atau buat folder non-publik.
  2. Tambahkan route download soal khusus untuk Guru (`guru.tugas.download-soal`) dengan verifikasi `pengajaran->guru_id === auth()->id()`.
  3. Perbarui seluruh tautan Blade guru agar mengarah ke route download resmi.

---

### TEMUAN 3: SEC-LOW-05
- **Tingkat Risiko:** **Low**
- **Kategori:** *Data Retention & Storage Leak (Orphaned Files)*
- **Status:** **CONFIRMED**
- **Lokasi Kode:**
  - [`app/Http/Controllers/Admin/PenggunaController.php#L186`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Admin/PenggunaController.php#L186)
  - [`database/migrations/2024_01_01_000012_create_pengumpulan_tugas_table.php#L13-L14`](file:///r:/laragon/www/E-Learning/database/migrations/2024_01_01_000012_create_pengumpulan_tugas_table.php#L13-L14)
- **Bukti Kode Aktual:**
  ```php
  // Migration: create_pengumpulan_tugas_table.php
  $table->foreignId('tugas_id')->constrained('tugas')->cascadeOnDelete();
  $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
  ```
- **Dampak Keamanan:**
  Ketika akun siswa atau pengajaran dihapus oleh Admin, MySQL mengeksekusi `cascadeOnDelete()` secara langsung di level basis data. Hal ini memotong siklus hidup model Eloquent, sehingga event deleting/deleted tidak terpicu dan berkas fisik jawaban/materi tertinggal di media penyimpanan sebagai berkas tak bertuan (*orphaned files*). Berkas-berkas privat ini berisiko tertinggal selamanya pada direktori server tanpa tautan database.
- **Skenario Eksploitasi Konseptual:**
  Akun siswa dihapus karena telah lulus/keluar, namun berkas tugas dan data identitas yang pernah diunggah tetap berada di media penyimpanan server secara tak terkelola dan berpotensi terakses jika URL masih diketahui.
- **Rekomendasi Perbaikan:**
  1. Implementasikan model observer atau event listener `deleting` pada model yang memiliki relasi berkas, atau buat command pembersihan (*garbage collector / storage pruning*) terjadwal untuk membersihkan berkas yang tidak lagi memiliki referensi di basis data.

---

### TEMUAN 4: SEC-INF-02
- **Tingkat Risiko:** **Informational**
- **Kategori:** *Defense-in-Depth & Dormant Schema*
- **Status:** **CONFIRMED**
- **Lokasi Kode:**
  - [`app/Models/User.php#L71-L76`](file:///r:/laragon/www/E-Learning/app/Models/User.php#L71-L76)
  - [`database/migrations/2014_10_12_000000_create_users_table.php#L17`](file:///r:/laragon/www/E-Learning/database/migrations/2014_10_12_000000_create_users_table.php#L17)
  - [`storage/app/public`](file:///r:/laragon/www/E-Learning/storage/app/public)
- **Bukti Kode Aktual:**
  ```php
  // User.php:71-76
  public function getAvatarUrlAttribute(): string
  {
      if ($this->avatar) {
          return asset('storage/' . $this->avatar);
      }
      return asset('images/default-avatar.png');
  }
  ```
- **Dampak Keamanan:**
  Fitur avatar saat ini belum memiliki controller upload aktif, namun rancangannya mengasumsikan penggunaan `storage/` publik. Selain itu, direktori `storage/app/public` saat ini tidak memiliki file `.htaccess` pelindung yang menonaktifkan eksekusi skrip (misal: `php_flag engine off` pada Apache) sebagai lapisan pertahanan mendalam (*defense-in-depth*).
- **Rekomendasi Perbaikan:**
  Pastikan implementasi upload avatar di masa depan (jika ditambahkan) tetap mematuhi prinsip sanitasi nama berkas, validasi ketat gambar, dan isolasi penyimpanan. Tambahkan proteksi direktori statis untuk mencegah eksekusi skrip server-side pada folder upload.

---

## 9. RENCANA REKOMENDASI ARSITEKTURAL (PERSIAPAN STEP 3.4.2.2)

Untuk menyelesaikan seluruh temuan di atas secara tuntas pada tahap perbaikan mendatang, rekomendasi arsitektural berikut disiapkan untuk dipertimbangkan:

```
+-----------------------------------------------------------------------------------+
|                            ARSITEKTUR PENYIMPANAN BARU                            |
+-----------------------------------------------------------------------------------+
|  1. DISK PRIVATE ('local' / 'private')                                            |
|     - Lokasi: storage/app/private/ atau storage/app/ (Di luar public web root)    |
|     - Digunakan untuk:                                                            |
|       * Jawaban Tugas Siswa (tugas/jawaban) -> SANGAT PRIVAT                      |
|       * Lembar Soal Tugas (tugas/soal)      -> TERPROTEKSI                        |
|       * Modul Materi (materi)               -> TERPROTEKSI                        |
|                                                                                   |
|  2. STREAMING DOWNLOAD VIA CONTROLLER DENGAN OTORISASI KETAT                      |
|     - Siswa Jawaban Download : Siswa pemilik ATAU Guru pengampu tugas             |
|     - Guru Soal Download     : Guru pembuat/pengampu tugas                        |
|     - Siswa Soal Download    : Siswa kelas yang ditugaskan                        |
|     - Materi Download        : Guru pengampu ATAU Siswa kelas terkait             |
|                                                                                   |
|  3. PERBAIKAN BLADE VIEW & RELASI ACCESSOR                                        |
|     - Ganti seluruh {{ asset('storage/...') }} dengan route download resmi        |
|     - Model accessor mengembalikan URL route terproteksi, bukan public asset      |
+-----------------------------------------------------------------------------------+
```

---

## 10. KESIMPULAN AKHIR

Berdasarkan pemeriksaan menyeluruh secara *read-only* pada kode sumber, konfigurasi, skema database, dan sistem berkas E-Learning MH Yasin:

1. **Status Temuan Awal SEC-LOW-03:**
   - **MASIH SANGAT VALID (CONFIRMED).**
   - **Direkomendasikan untuk dieskalasi menjadi MEDIUM (`SEC-MED-03`)** khusus untuk berkas jawaban tugas siswa (`file_jawaban`), karena menyangkut kerahasiaan data siswa dan integritas akademik tanpa adanya rute download terproteksi.
2. **Cakupan Kerentanan:**
   - Berlaku pada **berkas jawaban siswa** (`file_jawaban`), **lembar soal guru** (`file_soal`), dan **materi pembelajaran** (`file_materi`), karena ketiganya disimpan pada disk `'public'` yang terhubung ke `public/storage`.
   - **Tidak berlaku untuk video pembelajaran**, karena video disimpan sebagai referensi URL eksternal, bukan berkas fisik lokal.
3. **Kepatuhan Batasan Audit:**
   - Seluruh investigasi dilakukan secara *STRICTLY READ-ONLY*.
   - Tidak ada modifikasi kode aplikasi, file konfigurasi, database, maupun file pada storage.
   - Tidak ada staging, commit, atau push git yang dilakukan selama proses audit ini.
   - Baseline HEAD tetap berada pada commit `efe4287`.
