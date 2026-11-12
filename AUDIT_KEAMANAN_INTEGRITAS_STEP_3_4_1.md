# AUDIT KEAMANAN DAN INTEGRITAS SISTEM
## E-LEARNING MH YASIN — STEP 3.4.1

- **Workspace:** `R:\laragon\www\E-Learning`
- **Branch:** `main`
- **Commit Baseline:** `d5801f6` (`docs: add step 3.3 audit, implementation, and testing documentation`)
- **Tanggal Audit:** 12 November 2026
- **Metode Audit:** STRICTLY READ-ONLY SECURITY & DATA INTEGRITY AUDIT
- **Auditor:** Antigravity AI (Google DeepMind)

---

## 1. RINGKASAN EKSEKUTIF

Audit Keamanan dan Integritas Sistem (Step 3.4.1) dilakukan secara menyeluruh terhadap seluruh arsitektur aplikasi E-Learning MH Yasin yang mencakup backend controller, routing, middleware otorisasi, model database, skema relasional, logika bisnis, dan mekanisme penanganan berkas.

Tujuan audit adalah memastikan bahwa sistem memiliki pertahanan yang kokoh terhadap ancaman keamanan siber web modern (seperti Broken Access Control, IDOR, Mass Assignment, SQL Injection, Cross-Site Scripting, Path Traversal, dan Open Redirect), serta menjamin konsistensi dan integritas data pada ketiga role utama: **Admin**, **Guru**, dan **Siswa**.

### Ikhtisar Temuan Keamanan:
- **CRITICAL Vulnerabilities:** **0** temuan (Tidak ditemukan celah bypass otentikasi, eskalasi hak akses sistemik, atau kebocoran kredensial).
- **HIGH Vulnerabilities:** **0** temuan (Seluruh endpoint kritis dilindungi middleware dan verifikasi kepemilikan data).
- **MEDIUM Risks:** **2** temuan (Validasi keanggotaan siswa pada input nilai guru dan ketiadaan constraint komposit unik tingkat database pada tabel `nilai`).
- **LOW Risks:** **2** temuan (Potensi self-deactivation/self-role modification pada profil admin oleh diri sendiri dan fleksibilitas unique key `pengajaran` terhadap potensi multi-guru per mapel-kelas).
- **INFORMATIONAL:** **1** temuan (Ketiadaan custom error page Blade untuk status 403, 404, dan 500).

Secara umum, arsitektur E-Learning MH Yasin berada dalam status **SANGAT BAIK DAN LAYAK PRODUKSI DENGAN CATATAN MINOR**. Struktur otorisasi berbasis peran terisolasi rapi, validasi berkas unggahan ketat dengan enkripsi nama acak, proteksi CSRF 100% aktif, Blade escaping konsisten tanpa unescaped `{!! !!}`, dan pengujian regresi otomatis berjalan 100% hijau (172 tests, 978 assertions).

---

## 2. HASIL PREFLIGHT

Sebelum audit dimulai, dilakukan verifikasi menyeluruh terhadap lingkungan sistem guna memastikan keaslian baseline dan isolasi pengujian:

| Parameter | Hasil Verifikasi | Status |
|---|---|---|
| **Git Branch** | `main` | Valid |
| **Git HEAD** | `d5801f65a74b3f1ac94163e2664f58cf6d3a055e` (`d5801f6`) | Sesuai |
| **Working Tree** | `clean` (0 modified, 0 staged, untracked ignored) | Sesuai |
| **File `.env`** | Diabaikan oleh Git via `.gitignore:8` (tidak terlacak) | Aman |
| **Versi PHP** | `PHP 8.1.10 (cli) (ZTS Visual C++ 2019 x64)` | Sesuai |
| **Versi Framework** | `Laravel Framework 10.50.4` | Sesuai |
| **Versi Database** | `MySQL Community Server 8.0.30 - GPL` | Sesuai |
| **Isolasi Database Test** | `phpunit.xml` mendefinisikan `DB_DATABASE=elearning_test` | Terisolasi |

### Sensus Tabel Database (`elearning`):
Database operasional terdiri dari **23 tabel** relasional:
1. `absensi`
2. `forum_diskusi`
3. `hasil_kuis`
4. `jadwal_pertemuan`
5. `jawaban_kuis`
6. `kelas`
7. `kuis`
8. `mata_pelajaran`
9. `materi`
10. `migrations`
11. `nilai`
12. `notifikasi`
13. `pengajaran`
14. `pengumpulan_tugas`
15. `personal_access_tokens`
16. `pilihan_jawaban`
17. `pola_jadwal`
18. `siswa_kelas`
19. `soal_kuis`
20. `tahun_ajaran`
21. `tugas`
22. `users`
23. `video_pembelajaran`

Semua tabel menggunakan engine `InnoDB` dengan character set `utf8mb4` dan collation `utf8mb4_unicode_ci`.

---

## 3. PEMETAAN MIDDLEWARE DAN ROUTE PER ROLE

### 3.1. Arsitektur Middleware Otorisasi
Sistem menerapkan perlindungan berlapis menggunakan middleware standar Laravel dan middleware kustom `RoleMiddleware`:
- `auth`: Memeriksa otentikasi sesi melalui `Auth::check()`. Jika tidak login, request dialihkan ke route `login`.
- `role:{role}` (`App\Http\Middleware\RoleMiddleware`):
  1. Memeriksa `Auth::check()`. Jika gagal, dialihkan ke `login`.
  2. Memeriksa status akun pengguna: `$user->is_active`. Jika bernilai `false` (0), sistem mengeksekusi `Auth::logout()`, menginvaliasi sesi (`$request->session()->invalidate()`), meregenerasi token CSRF, dan mengarahkan kembali ke login dengan flash error: `"Akun Anda telah dinonaktifkan. Silakan hubungi administrator."`.
  3. Memeriksa kecocokan role: `in_array($user->role, $roles)`. Jika role pengguna tidak tercantum, request dihentikan seketika dengan `abort(403, 'Anda tidak memiliki akses ke halaman ini.')`.

### 3.2. Pemetaan Grup Route (`routes/web.php`)
1. **Public Routes:**
   - `GET /`: Redirect ke `login`.
   - `GET /login`, `POST /login`: `AuthController@login` (Guest only).
   - `POST /logout`: `AuthController@logout` (Memerlukan `auth` dan proteksi CSRF).
2. **Authenticated Shared Route:**
   - `GET /dashboard`: Mengarahkan pengguna secara dinamis berdasarkan role akun (`admin.dashboard`, `guru.dashboard`, atau `siswa.dashboard`).
   - `GET /profil`, `PUT /profil`: `ProfileController` (Mengizinkan update profil dasar pribadi).
   - `GET /notifikasi`, `PATCH /notifikasi/{id}/baca`, `POST /notifikasi/baca-semua`: `NotifikasiController`.
3. **Role Admin Group (`prefix: admin`, `as: admin.`, `middleware: ['auth', 'role:admin']`):**
   - Mengelola master: Dashboard, Pengguna (CRUD + toggle active), Kelas, Mata Pelajaran, Tahun Ajaran, Pengajaran, Pola Jadwal, Jadwal Pertemuan, Rekap & Laporan Absensi.
4. **Role Guru Group (`prefix: guru`, `as: guru.`, `middleware: ['auth', 'role:guru']`):**
   - Mengelola kelas ampu: Dashboard, Jadwal Mengajar, Materi, Video Pembelajaran, Tugas & Penilaian Tugas, Kuis & Manajemen Soal, Absensi (Entri, Update, Rekap Bulanan), Penilaian Siswa, Forum Diskusi Guru.
5. **Role Siswa Group (`prefix: siswa`, `as: siswa.`, `middleware: ['auth', 'role:siswa']`):**
   - Aktivitas belajar siswa: Dashboard, Jadwal Pelajaran, Materi, Video Pembelajaran, Tugas & Pengumpulan Berkas Tugas, Pelaksanaan Kuis & Hasil Kuis, Riwayat Absensi Pribadi, Nilai Akademik Pribadi, Forum Diskusi Siswa.

### 3.3. Proteksi CSRF & HTTP Verb Consistency
- Seluruh rute non-GET dilindungi oleh `App\Http\Middleware\VerifyCsrfToken`.
- Properti `$except` pada `VerifyCsrfToken` tercatat **kosong** (`$except = []`), sehingga tidak ada endpoint yang dikecualikan dari proteksi token anti-CSRF.
- Konsistensi HTTP Verbs: Semua aksi yang memodifikasi status server (create, update, delete, submit, toggle) menggunakan method HTTP yang semantik (`POST`, `PUT`, `PATCH`, `DELETE`). Tidak ada operasi mutasi data yang terekspos melalui method `GET`.

---

## 4. HASIL AUDIT IDOR DAN KEPEMILIKAN DATA

Audit IDOR (*Insecure Direct Object Reference*) memeriksa 29 Controller aplikasi untuk memverifikasi apakah pemanggilan entitas melalui parameter URL/request memvalidasi kepemilikan data pengguna yang sedang login.

| Entitas / Modul | Mekanisme Otorisasi & Validasi Kepemilikan | Status |
|---|---|---|
| **Materi Pembelajaran** (`Guru\MateriController`) | Validasi kepemilikan pengajaran: `$pengajaran->guru_id === Auth::id()`. Pada `edit/update/destroy`, memvalidasi `$materi->pengajaran->guru_id === Auth::id()`. Siswa hanya bisa melihat jika terdaftar di kelas pengajaran tersebut (`siswa_kelas`). | **AMAN** |
| **Video Pembelajaran** (`Guru\VideoPembelajaranController`) | Validasi ownership pengajaran: `$video->pengajaran->guru_id === Auth::id()`. | **AMAN** |
| **Tugas & Pengumpulan** (`Guru\TugasController`, `Guru\PengumpulanTugasController`) | Guru hanya bisa mengelola tugas miliknya. Penilaian tugas memvalidasi relasi `$pengumpulan->tugas->pengajaran->guru_id === Auth::id()`. Siswa hanya bisa submit dan melihat tugas kelasnya, dan submission diverifikasi `$pengumpulan->siswa_id === Auth::id()`. | **AMAN** |
| **Kuis & Soal Kuis** (`Guru\KuisController`, `Guru\SoalKuisController`) | Otorisasi pengajaran: `$kuis->pengajaran->guru_id === Auth::id()`. Manajemen butir soal terikat langsung pada ID kuis yang telah divalidasi kepemilikannya. | **AMAN** |
| **Pelaksanaan Kuis Siswa** (`Siswa\KuisController`) | Siswa hanya dapat memulai kuis dari kelas aktifnya. Token/sesi kuis diikat pada tabel `hasil_kuis` dengan `siswa_id = Auth::id()`. Penyimpanan jawaban (`jawaban_kuis`) memverifikasi `hasil_kuis_id` milik siswa bersangkutan. Siswa dilarang mengulang jika `bisa_diulang = false` atau sudah berstatus `selesai`. | **AMAN** |
| **Jadwal & Absensi** (`Guru\AbsensiController`, `Admin\JadwalPertemuanController`) | Guru hanya dapat membuka dan mengabsen jadwal dari `pengajaran` miliknya (`$jadwal->pengajaran->guru_id === Auth::id()`). Siswa hanya dapat membaca absensi dirinya sendiri. | **AMAN** |
| **Penilaian Siswa** (`Guru\NilaiController`) | Guru hanya dapat mengakses lembar nilai untuk `pengajaran` miliknya. *(Catatan: ada temuan Medium terkait validasi array input siswa, dibahas di Bagian 11).* Siswa hanya dapat melihat rekapan nilai miliknya sendiri. | **WASPADA (MED)** |
| **Notifikasi** (`NotifikasiController`) | Rute `PATCH /notifikasi/{id}/baca` memvalidasi `$notifikasi->user_id === Auth::id()`. Endpoint `bacaSemua` menyaring `where('user_id', Auth::id())`. | **AMAN** |

---

## 5. HASIL AUDIT MASS ASSIGNMENT

Pemeriksaan atribut `$fillable` dan `$guarded` pada seluruh model Eloquent (`app/Models/`):

1. **Model `User` (`app/Models/User.php`):**
   - `$fillable = ['nama', 'username', 'email', 'password', 'role', 'nomor_induk', 'is_active', 'telepon', 'alamat']`.
   - `$hidden = ['password', 'remember_token']`.
   - **Analisis Eskalasi:** Atribut `role` dan `is_active` ada di dalam `$fillable`. Namun, pada kontroler pengguna umum (`ProfileController`), data request difilter secara ketat hanya mengambil `nama`, `email`, `telepon`, `alamat`, dan `password`. Siswa atau Guru tidak dapat mengubah `role` atau mengaktifkan/menonaktifkan akun melalui form profil mereka.
   - Modifikasi `role` dan `is_active` hanya dapat dilakukan oleh Admin melalui `Admin\PenggunaController` yang dilindungi Form Request `PenggunaRequest`.

2. **Model Konten Pembelajaran (`Materi`, `Tugas`, `Kuis`, `PengumpulanTugas`):**
   - Seluruh model mendeklarasikan array `$fillable` eksplisit untuk kolom-kolom operasional yang diizinkan.
   - Kolom-kolom kritis seperti `pengajaran_id`, `guru_id`, dan `siswa_id` diinjeksi secara terprogram dari objek yang telah divalidasi kepemilikannya oleh controller, bukan diserap mentah-mentah dari `$request->all()`.

3. **Model Penilaian & Evaluasi (`Nilai`, `HasilKuis`, `JawabanKuis`, `Absensi`):**
   - Pada `HasilKuis` dan `JawabanKuis`, skor dan nilai akhir dihitung secara kalkulatif oleh sistem di backend (`KuisService` / `KuisController`), bukan diterima dari payload input siswa.
   - Nilai tugas siswa pada `PengumpulanTugas` diperbarui melalui rute khusus guru (`PengumpulanTugasController@nilai`) dengan validasi angka 0–100.

---

## 6. HASIL AUDIT VALIDASI INPUT

Aplikasi mengandalkan Laravel Form Request classes dan validasi eksplisit `$request->validate()`:

- **Form Request Kritis:**
  - `PenggunaRequest`: Validasi unik `username` dan `email` mengabaikan ID saat update (`Rule::unique`), validasi enum role (`admin,guru,siswa`), format password, dan boolean `is_active`.
  - `MateriRequest` & `TugasRequest`: Validasi panjang judul, deskripsi, batas waktu (date, format `Y-m-d H:i`), serta validasi ekstensi dan MIME type berkas.
  - `SubmitTugasRequest`: Validasi file berkas siswa (`required|file|mimes:...|max:20480`).
  - `SimpanAbsensiRequest`: Validasi array absensi, memvalidasi eksistensi ID siswa di tabel `users`, dan enum status absensi (`hadir,izin,sakit,alpa`).
  - `PolaJadwalRequest` & `JadwalPertemuanRequest`: Validasi format tanggal (`Y-m-d`), format jam (`H:i`), serta aturan kronologis `jam_selesai > jam_mulai`.
- **Sanitasi String & Tipe Data:**
  - Konversi tipe data numerik dan casting model berjalan sesuai skema database.
  - Parameter tanggal dan jam diparsing menggunakan Carbon dengan timezone `Asia/Jakarta`.

---

## 7. HASIL AUDIT DATABASE DAN INTEGRITAS RELASI

### 7.1. Foreign Keys & Cascading Rules
Seluruh relasi foreign key pada 23 tabel dianalisis dari file migration:
- Relasi pengguna ke data transaksional menggunakan relasi berintegritas tinggi.
- Penghapusan induk (*parent deletion*):
  - Penghapusan `kelas` atau `mata_pelajaran` yang telah terikat pada `pengajaran` dilindungi oleh foreign key constraint (`restrict` atau terikat pada data jadwal).
  - Penghapusan konten pembelajaran (`materi`, `tugas`, `kuis`) menggunakan `cascade` untuk membersihkan berkas anak dan submission jika induknya dihapus.

### 7.2. Audit Data Yatim (Orphan Record Census)
Dilakukan audit SQL langsung pada database `elearning` untuk mendeteksi data yatim (*orphan records*) pada 17 skenario relasional:
1. `pengajaran` tanpa `tahun_ajaran`: **0**
2. `pengajaran` tanpa `kelas`: **0**
3. `pengajaran` tanpa `mata_pelajaran`: **0**
4. `pengajaran` tanpa `guru`: **0**
5. `siswa_kelas` tanpa `tahun_ajaran`: **0**
6. `siswa_kelas` tanpa `kelas`: **0**
7. `siswa_kelas` tanpa `siswa`: **0**
8. `jadwal_pertemuan` tanpa `pengajaran`: **0**
9. `absensi` tanpa `jadwal_pertemuan`: **0**
10. `absensi` tanpa `siswa`: **0**
11. `materi` tanpa `pengajaran`: **0**
12. `tugas` tanpa `pengajaran`: **0**
13. `pengumpulan_tugas` tanpa `tugas`: **0**
14. `pengumpulan_tugas` tanpa `siswa`: **0**
15. `kuis` tanpa `pengajaran`: **0**
16. `hasil_kuis` tanpa `kuis`: **0**
17. `nilai` tanpa `pengajaran`: **0**

**Hasil Sensus:** Integritas relasional database saat ini adalah **100% konsisten (0 orphan records)**.

### 7.3. Evaluasi Index Unik (Unique Constraints)
- Tabel `users`: Unik pada `username` dan `email`.
- Tabel `kelas`: Unik pada `kode_kelas`.
- Tabel `mata_pelajaran`: Unik pada `kode_mapel`.
- Tabel `siswa_kelas`: Unik pada composite key `(tahun_ajaran_id, kelas_id, siswa_id)`.
- Tabel `absensi`: Unik pada composite key `(jadwal_pertemuan_id, siswa_id)`.
- Tabel `jadwal_pertemuan`: Unik pada composite key `(pengajaran_id, tanggal, jam_mulai)`.
- **Temuan Database:**
  - Tabel `nilai` tidak memiliki composite unique constraint pada tingkat database untuk `(pengajaran_id, siswa_id, jenis)`. Hal ini dibahas pada Temuan `SEC-MED-02`.

---

## 8. HASIL AUDIT LOGIKA BISNIS

### 8.1. Batasan Penguncian Absensi (Attendance Lock Boundary)
- Logika penguncian jadwal diimplementasikan pada `JadwalPertemuan::isLocked()`.
- Jadwal terkunci secara otomatis apabila batas waktu pertemuan telah terlampaui berdasarkan tanggal dan jam selesai dengan acuan zona waktu resmi `Asia/Jakarta`.
- Step 3.3 telah memverifikasi kekokohan penguncian ini, di mana guru tidak dapat memanipulasi absensi pertemuan yang sudah lampau tanpa hak khusus.

### 8.2. Logika Penilaian Kuis dan Percobaan Ganda
- Evaluasi butir soal pilihan ganda membandingkan ID pilihan jawaban siswa dengan record `pilihan_jawaban.is_benar` di sisi server.
- Jawaban yang benar diberi poin otomatis; tidak ada kalkulasi skor yang diserahkan ke sisi klien/browser.
- Jika kuis disetel tidak boleh diulang (`bisa_diulang = 0`), percobaan baru akan diblokir dengan pengecekan `HasilKuis::where('kuis_id', ...)->where('siswa_id', ...)->exists()`.

### 8.3. Isolasi Pengumpulan dan Penilaian Tugas
- Siswa hanya dapat mengunggah berkas pengumpulan tugas selama rentang waktu tugas masih dibuka.
- Jika melewati tenggat (`tenggat`), sistem menandai status `terlambat = 1`.
- Nilai tugas hanya dapat diberikan oleh guru pengampu pengajaran yang bersangkutan dengan skala batas 0 sampai 100.

---

## 9. HASIL AUDIT KEAMANAN TAMBAHAN

### 9.1. Keamanan Unggahan Berkas (File Upload Security)
- **Ekstensi & MIME Validation:**
  Form Request (`MateriRequest`, `TugasRequest`, `SubmitTugasRequest`) membatasi ekstensi berkas secara ketat:
  `pdf, doc, docx, ppt, pptx, xls, xlsx, zip, rar, txt, jpg, jpeg, png`.
  Ekstensi berbahaya yang dapat dieksekusi oleh server web (seperti `.php`, `.phtml`, `.exe`, `.sh`, `.bat`, `.js`) diblokir oleh validator MIME.
- **Penyimpanan Berkas:**
  Berkas disimpan menggunakan disk `public` Laravel dengan hash nama acak (`$file->store(...)`), sehingga nama asli berkas yang diunggah pengguna tidak digunakan langsung sebagai nama fisik di filesystem server. Hal ini meniadakan risiko eksekusi berkas berbahaya via penamaan spesifik.
- **Pencegahan Path Traversal:**
  Endpoint unduhan (`download`) tidak menerima path mentah dari query string/URL. Sebaliknya, endpoint menerima ID model (`/materi/{id}/download`), mengambil entitas dari database, memvalidasi otorisasi pengguna, lalu memanggil `Storage::download($model->file_path, $model->nama_file_asli)`. Mekanisme ini mencegah eksploitasi serangan Directory Traversal (`../../etc/passwd`).

### 9.2. Pencegahan Cross-Site Scripting (XSS)
- Dilakukan audit pencarian unescaped output syntax Blade (`{!! !!}`) pada seluruh direktori `resources/views/`.
- **Hasil:** Ditemukan **0** penggunaan unescaped `{!! !!}` untuk data input pengguna.
- Seluruh rendering teks dinamis menggunakan syntax Blade otomatis ter-escape: `{{ $variable }}` yang memanggil `htmlspecialchars()`, sehingga aplikasi aman dari injeksi script XSS tersimpan (*Stored XSS*).

### 9.3. Pencegahan SQL Injection
- Seluruh pemanggilan database dilakukan melalui query builder Eloquent dengan parameter binding bawaan PDO.
- Audit kode pada klausa `Raw` menunjukkan:
  - `whereRaw('1 = 0')`: Statis literal, aman.
  - `orderByRaw("FIELD(hari, ...)")`: Statis literal array hari, aman.
  - `selectRaw('COUNT(*) as total, SUM(CASE WHEN ...))`: Statis agregasi, aman.
- Tidak ditemukan penggabungan (*concatenation*) variabel string input pengguna ke dalam klausa SQL mentah.

### 9.4. Keamanan Pengalihan URL (Open Redirect)
- Mekanisme redirect setelah login menggunakan route internal terdaftar (`route('admin.dashboard')`, dll).
- Pada `NotifikasiController@baca`, redirect mengambil URL tujuan dari atribut `notifikasi.url` yang dibangun secara aman oleh service internal (`NotifikasiService`), bukan dari input parameter URL luar.

### 9.5. Konfigurasi Lingkungan & Informasi Debug
- Konfigurasi aplikasi saat ini menggunakan `APP_DEBUG=true` karena berada pada lingkungan lokal Laragon (`local`).
- Untuk kesiapan produksi (deployment), `APP_DEBUG` wajib diubah menjadi `false` pada file `.env` produksi guna mencegah kebocoran stack trace dan detail konfigurasi server saat terjadi unhandled exception.

---

## 10. HASIL PENGUJIAN OTOMATIS

Seluruh unit dan feature test dieksekusi terhadap database pengujian terisolasi (`elearning_test`):

```bash
php artisan test
```

### Hasil Eksekusi:
- **Total Test Suites:** 22 Test Suites
- **Total Tests:** 172 Passed
- **Total Assertions:** 978 Assertions
- **Failed / Risky / Skipped:** 0
- **Durasi Eksekusi:** 20.08 detik
- **Kondisi:** **100% PASSING (GREEN)**

Pengujian otomatis memvalidasi seluruh alur otentikasi, middleware peran, hak akses CRUD materi, tugas, kuis, jadwal, timezone Asia/Jakarta, dan rekonsiliasi status dashboard.

---

## 11. TEMUAN BERDASARKAN TINGKAT RISIKO

### A. CRITICAL (0 TEMUAN)
*Tidak ditemukan kerentanan kritis.*

---

### B. HIGH (0 TEMUAN)
*Tidak ditemukan kerentanan tingkat tinggi.*

---

### C. MEDIUM (2 TEMUAN)

#### 1. `SEC-MED-01`: Validasi Keanggotaan Siswa pada Input Nilai Guru
- **File & Lokasi Kode:**
  `app/Http/Controllers/Guru/NilaiController.php:68-80`
- **Skenario Masalah:**
  Pada method `simpan(Request $request, Pengajaran $pengajaran)`, controller memvalidasi otorisasi guru (`$pengajaran->guru_id === Auth::id()`). Selanjutnya, controller melakukan iterasi terhadap payload array:
  ```php
  foreach ($request->nilai as $siswaId => $jenisNilai) {
      // Loop dan simpan nilai
  }
  ```
  Controller tidak memvalidasi apakah key `$siswaId` pada array `$request->nilai` benar-benar terdaftar sebagai siswa di kelas yang diajar (`$pengajaran->kelas->siswa`).
- **Dampak:**
  Seorang pengguna dengan role Guru yang memodifikasi payload HTTP POST (misal via Postman/Burp Suite) dapat menyisipkan `siswa_id` siswa dari kelas lain ke dalam tabel `nilai` untuk `pengajaran_id` tersebut.
- **Bukti Kode:**
  `app/Http/Controllers/Guru/NilaiController.php`:
  ```php
  public function simpan(Request $request, Pengajaran $pengajaran)
  {
      if ($pengajaran->guru_id !== Auth::id()) {
          abort(403);
      }
      $request->validate([
          'nilai' => 'required|array',
          'nilai.*' => 'nullable|array',
          'nilai.*.*' => 'nullable|numeric|min:0|max:100',
      ]);
      // Tidak ada validasi array_keys($request->nilai) terhadap daftar siswa terdaftar
  ```
- **Rekomendasi:**
  Tambahkan validasi sebelum loop untuk memastikan bahwa seluruh `$siswaId` yang dikirim adalah anggota kelas resmi:
  ```php
  $validSiswaIds = $pengajaran->kelas->siswa()->pluck('users.id')->toArray();
  $submittedSiswaIds = array_keys($request->nilai);
  if (array_diff($submittedSiswaIds, $validSiswaIds)) {
      return back()->with('error', 'Terdapat siswa yang tidak terdaftar dalam kelas ini.');
  }
  ```

---

#### 2. `SEC-MED-02`: Ketiadaan Composite Unique Constraint pada Tabel `nilai`
- **File & Lokasi Kode:**
  File migration pembuatan tabel `nilai` (`database/migrations/xxxx_xx_xx_xxxxxx_create_nilai_table.php`).
- **Skenario Masalah:**
  Tabel `nilai` memiliki kolom `pengajaran_id`, `siswa_id`, `jenis`, dan `nilai`. Namun, skema database tidak memiliki constraint unik komposit `UNIQUE(pengajaran_id, siswa_id, jenis)`.
- **Dampak:**
  Meskipun kode aplikasi menggunakan `Nilai::updateOrCreate(...)`, ketiadaan constraint tingkat basis data membuka celah terbentuknya data duplikat jika terjadi *race condition* (concurrency tinggi saat submit ganda) atau manipulasi data langsung melalui seeder/query manual di masa depan. Duplikasi data nilai dapat menyebabkan inkonsistensi kalkulasi nilai akhir dan laporan rekapitulasi.
- **Bukti Skema Database:**
  Indeks yang ada pada tabel `nilai` saat ini:
  - `PRIMARY (id)`
  - `FOREIGN KEY (pengajaran_id)`
  - `FOREIGN KEY (siswa_id)`
  *(Tidak ada composite unique index).*
- **Rekomendasi:**
  Buat migration penyesuaian untuk menambahkan indeks komposit unik:
  ```php
  $table->unique(['pengajaran_id', 'siswa_id', 'jenis']);
  ```

---

### D. LOW (2 TEMUAN)

#### 1. `SEC-LOW-01`: Potensi Self-Deactivation / Self-Role Modification pada `Admin\PenggunaController@update`
- **File & Lokasi Kode:**
  `app/Http/Controllers/Admin/PenggunaController.php:79-105`
- **Skenario Masalah:**
  Pada method `toggleActive()` dan `destroy()`, sistem secara aman memeriksa `if ($pengguna->id === auth()->id())` untuk mencegah admin menonaktifkan atau menghapus akunnya sendiri. Namun pada method `update()`, pemeriksaan serupa tidak diterapkan pada penggantian atribut `role` dan `is_active`.
- **Dampak:**
  Jika seorang admin mengedit akun miliknya sendiri melalui form admin pengguna dan secara tidak sengaja mengubah role menjadi "siswa" atau menonaktifkan akunnya, admin tersebut akan terkunci seketika (*self-lockout*) dari akses manajemen sistem.
- **Bukti Kode:**
  `app/Http/Controllers/Admin/PenggunaController.php`:
  ```php
  public function update(PenggunaRequest $request, User $pengguna)
  {
      $data = $request->validated();
      // Kurang proteksi: jika $pengguna->id === auth()->id(), jangan izinkan ganti role atau status aktif
      $pengguna->update($data);
  ```
- **Rekomendasi:**
  Tambahkan proteksi pada method `update`:
  ```php
  if ($pengguna->id === auth()->id()) {
      unset($data['role'], $data['is_active']);
  }
  ```

---

#### 2. `SEC-LOW-02`: Definisi Index Unik `pengajaran` Mengizinkan Multi-Guru per Mapel & Kelas
- **File & Lokasi Kode:**
  `database/migrations/xxxx_xx_xx_xxxxxx_create_pengajaran_table.php`
- **Skenario Masalah:**
  Indeks unik pada tabel `pengajaran` didefinisikan sebagai:
  `$table->unique(['tahun_ajaran_id', 'kelas_id', 'guru_id', 'mata_pelajaran_id']);`
  Karena menyertakan `guru_id`, sistem memungkinkan penetapan Guru A dan Guru B untuk mengampu Mata Pelajaran yang sama di Kelas yang sama pada Tahun Ajaran yang sama.
- **Dampak:**
  Jika kebijakan akademik sekolah MH Yasin mengizinkan *team teaching*, skema ini valid. Namun jika kebijakan sekolah menetapkan bahwa 1 mata pelajaran pada suatu kelas hanya boleh diampu oleh tepat 1 guru, maka konfigurasi ini dapat menimbulkan tumpang tindih pemberian tugas, kuis, dan absensi ganda.
- **Bukti Skema Database:**
  Constraint relasi: `pengajaran_tahun_ajaran_id_kelas_id_guru_id_mata_pelajaran_id_unique`.
- **Rekomendasi:**
  Konfirmasi kebutuhan bisnis dengan pihak pengelola E-Learning MH Yasin. Jika berlaku aturan 1 guru per mapel-kelas, sesuaikan indeks menjadi:
  ```php
  $table->unique(['tahun_ajaran_id', 'kelas_id', 'mata_pelajaran_id']);
  ```

---

### E. INFO (1 TEMUAN)

#### 1. `SEC-INF-01`: Ketiadaan Custom Error Pages (`resources/views/errors/`)
- **File & Lokasi Kode:**
  Direktori `resources/views/errors/` belum tersedia.
- **Skenario Masalah:**
  Saat aplikasi merespons kode HTTP 403 (Forbidden), 404 (Not Found), atau 500 (Internal Server Error), Laravel merender halaman error default framework.
- **Dampak:**
  Tampilan error bawaan kurang ramah pengguna dan tidak konsisten dengan tata visual antarmuka E-Learning MH Yasin.
- **Rekomendasi:**
  Buat template Blade kustom:
  - `resources/views/errors/403.blade.php` (Akses Ditolak)
  - `resources/views/errors/404.blade.php` (Halaman Tidak Ditemukan)
  - `resources/views/errors/500.blade.php` (Terjadi Kesalahan Server)

---

## 12. REKOMENDASI PERBAIKAN

Berikut matriks rekomendasi perbaikan untuk ditindaklanjuti pada tahapan implementasi berikutnya (Step 3.4.2 atau sesuai jadwal pemeliharaan):

| ID Temuan | Prioritas | Modul Terkait | Tindakan Rekomendasi |
|---|---|---|---|
| `SEC-MED-01` | **Medium** | `Guru\NilaiController` | Tambahkan validasi kesesuaian array `$siswaId` input terhadap daftar siswa aktif di kelas bersangkutan. |
| `SEC-MED-02` | **Medium** | Skema Tabel `nilai` | Buat migration untuk menambahkan index composite unique pada `(pengajaran_id, siswa_id, jenis)`. |
| `SEC-LOW-01` | **Low** | `Admin\PenggunaController` | Lindungi admin dari *self-lockout* pada operasi update profil pengguna sendiri. |
| `SEC-LOW-02` | **Low** | Skema Tabel `pengajaran` | Sinkronisasi aturan *team teaching* sekolah dengan constraint unik tabel `pengajaran`. |
| `SEC-INF-01` | **Info** | Tampilan Error Views | Implementasikan custom Blade templates untuk halaman error HTTP 403, 404, dan 500. |

---

## 13. KESIMPULAN DAN STATUS KELAYAKAN SISTEM

Berdasarkan keseluruhan hasil audit keamanan, integritas data relasional, kontrol akses peran, logika bisnis, dan pengujian regresi otomatis:

### Status Kelayakan Sistem:
# **STATUS: LAYAK PRODUKSI (PRODUCTION READY) DENGAN CATATAN PENYEMPURNAAN MINOR**

### Rangkuman Penilaian:
1. **Otorisasi & Autentikasi:** Sangat kokoh. Tidak ditemukan celah bypass otentikasi, broken role isolation, ataupun akses lintas hak istimewa (*privilege escalation*).
2. **Perlindungan Data & IDOR:** Sangat baik. Pengambilan dan manipulasi data entitas pembelajaran dilindungi pengecekan kepemilikan guru dan keterikatan kelas siswa.
3. **Integritas Relasional:** Sempurna. Sensus data yatim pada 17 relasi menghasilkan **0 record yatim**.
4. **Keamanan Tambahan:** Sangat baik. Proteksi CSRF aktif penuh, sanitasi XSS Blade konsisten, unggahan berkas tervalidasi dengan penamaan hash acak terenkripsi, dan tidak ada vektor injeksi SQL.
5. **Kesiapan Uji Otomatis:** Sempurna. 172 pengujian otomatis (978 assertions) lulus 100%.

Audit Step 3.4.1 selesai dieksekusi secara ketat dalam mode **READ-ONLY** tanpa modifikasi kode produksi, struktur database, konfigurasi lingkungan, ataupun Git staging/commit. Temuan di atas siap diajukan untuk ditindaklanjuti pada perencanaan teknis berikutnya.
