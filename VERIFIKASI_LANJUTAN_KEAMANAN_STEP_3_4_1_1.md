# VERIFIKASI LANJUTAN KEAMANAN DAN INTEGRITAS SISTEM
## E-LEARNING MH YASIN — STEP 3.4.1.1

- **Workspace:** `R:\laragon\www\E-Learning`
- **Branch:** `main`
- **Commit Baseline:** `d5801f6`
- **Tanggal Verifikasi:** 12 November 2026
- **Metode:** STRICTLY READ-ONLY DEEP VERIFICATION
- **Auditor:** Antigravity AI (Google DeepMind)

---

## 1. RINGKASAN STATUS VERIFIKASI

Berdasarkan investigasi mendalam terhadap kode sumber, skema basis data, dan data aktual pada database operasional `elearning`:

| Kode Temuan | Deskripsi Temuan | Status Akhir Verifikasi | Tingkat Risiko |
|---|---|:---:|:---:|
| **SEC-MED-01** | Ketiadaan validasi keanggotaan siswa pada payload input nilai guru (`Guru\NilaiController@simpan`) | **CONFIRMED** | MEDIUM |
| **SEC-MED-02** | Ketiadaan composite unique constraint tingkat database pada tabel `nilai` `(pengajaran_id, siswa_id, jenis)` | **CONFIRMED** | MEDIUM |
| **SEC-LOW-01** | Potensi self-deactivation dan self-demotion admin via method `Admin\PenggunaController@update` | **CONFIRMED** | LOW |
| **SEC-LOW-02** | Definisi composite unique key `pengajaran` mengizinkan multi-guru per mapel & kelas | **NEEDS BUSINESS CONFIRMATION** | LOW |
| **SEC-LOW-03** | Penyimpanan berkas tugas siswa pada disk publik dan tautan langsung tanpa autentikasi | **CONFIRMED** | LOW |
| **SEC-INF-01** | Kesiapan konfigurasi deployment produksi (Debug, HTTPS cookie, Custom Error Pages) | **CONFIRMED** | INFO |

---

## 2. VERIFIKASI SEC-MED-01: VALIDASI KEANGGOTAAN SISWA PADA INPUT NILAI

### 2.1. Status: **CONFIRMED**

### 2.2. Lokasi Kode:
- File: `app/Http/Controllers/Guru/NilaiController.php`
- Baris: 53–87 (Method `simpan`)

### 2.3. Bukti Kode Aktual:
```php
public function simpan(Request $request, Pengajaran $pengajaran)
{
    if ($pengajaran->guru_id !== auth()->id()) {
        abort(403, 'Anda tidak memiliki hak akses.');
    }

    $request->validate([
        'jenis' => ['required', 'in:harian,uts,uas,akhir'],
        'nilai' => ['required', 'array'],
        'nilai.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        'keterangan' => ['nullable', 'array'],
        'keterangan.*' => ['nullable', 'string', 'max:255'],
    ]);

    $jenis = $request->jenis;

    foreach ($request->nilai as $siswaId => $skor) {
        if ($skor !== null && $skor !== '') {
            Nilai::updateOrCreate(
                [
                    'pengajaran_id' => $pengajaran->id,
                    'siswa_id'      => $siswaId,
                    'jenis'         => $jenis,
                ],
                [
                    'nilai'      => $skor,
                    'keterangan' => $request->keterangan[$siswaId] ?? null,
                ]
            );
        }
    }

    return redirect()->route('guru.nilai.index', ['pengajaran_id' => $pengajaran->id])
        ->with('success', 'Nilai ' . strtoupper($jenis) . ' berhasil disimpan.');
}
```

### 2.4. Hasil Pengujian Skenario & Analisis Mendalam:
1. **Validasi ID Siswa terhadap Keanggotaan Kelas:**
   - **Fakta:** Tidak ada validasi yang memeriksa apakah key `$siswaId` dalam array `$request->nilai` terdaftar dalam relasi `$pengajaran->kelas->siswaKelas`.
2. **Kemungkinan Siswa Tahun Ajaran Lain / Kelas Lain Terinput:**
   - **Fakta:** Terbuka. Jika seorang pengguna mengirim payload HTTP POST termanipulasi yang memuat `$request->nilai = [999 => 85]`, di mana `999` adalah ID user siswa dari kelas lain atau tahun ajaran lain, baris nilai tersebut akan tersimpan ke dalam tabel `nilai` untuk `pengajaran_id` tersebut.
3. **Pemberian Nilai pada Siswa Tidak Aktif / Tidak Terdaftar:**
   - **Fakta:** Pengguna dengan `is_active = 0` atau siswa yang statusnya sudah nonaktif tetap dapat menerima nilai jika ID-nya dikirimkan dalam payload.
4. **Perilaku Payload Khusus:**
   - **Payload kosong (`nilai = []`):** Validasi Laravel `'nilai' => ['required', 'array']` menolak request dengan pesan validasi standar (*The nilai field is required*).
   - **Payload dengan ID asing (tidak ada di tabel `users`):** Loop akan mencoba menjalankan `Nilai::updateOrCreate()` dengan `siswa_id` fiktif. Karena tabel `nilai` memiliki constraint foreign key `nilai_siswa_id_foreign` ke tabel `users(id)`, MySQL akan melempar `QueryException` (Error code 1452: *Cannot add or update a child row: a foreign key constraint fails*), yang mengakibatkan HTTP 500 Unhandled Exception.
   - **Payload dengan ID duplikat:** Pada level HTTP query parser PHP, key array asosiatif yang sama (`nilai[5]=80&nilai[5]=90`) akan otomatis dioverwrite oleh nilai terakhir (menghasilkan nilai 90).
5. **Ketiadaan Database Transaction:**
   - **Fakta:** Penyimpanan dilakukan secara iteratif tanpa pembungkus `DB::transaction()`. Jika pada siswa ke-10 terjadi kegagalan (misal timeout atau ID asing), data 9 siswa sebelumnya tetap tersimpan di database (*partial commit*) dan menyisakan data dalam kondisi setengah terproses.

### 2.5. Dampak:
- Potensi pencemaran integritas data nilai akademik jika terjadi manipulasi request.
- Terjadinya HTTP 500 Internal Server Error saat ID siswa asing diinputkan.
- Risiko partial commit tanpa rollback.

### 2.6. Rekomendasi Solusi:
Tambahkan validasi array key sebelum eksekusi loop dan bungkus dalam transaksi database:
```php
$validSiswaIds = $pengajaran->kelas->siswa()
    ->where('users.is_active', true)
    ->pluck('users.id')
    ->toArray();

$submittedSiswaIds = array_map('intval', array_keys($request->nilai));
if (array_diff($submittedSiswaIds, $validSiswaIds)) {
    return back()->with('error', 'Terdapat siswa yang tidak valid atau tidak terdaftar aktif di kelas ini.');
}

DB::transaction(function () use ($request, $pengajaran, $jenis) {
    foreach ($request->nilai as $siswaId => $skor) {
        if ($skor !== null && $skor !== '') {
            Nilai::updateOrCreate(
                [
                    'pengajaran_id' => $pengajaran->id,
                    'siswa_id'      => $siswaId,
                    'jenis'         => $jenis,
                ],
                [
                    'nilai'      => $skor,
                    'keterangan' => $request->keterangan[$siswaId] ?? null,
                ]
            );
        }
    }
});
```

### 2.7. Risiko jika Diperbaiki:
- **NOL (Sangat Rendah).** Logika ini hanya memperketat validasi agar siswa yang dinilai benar-benar sesuai dengan daftar yang tampil pada form guru. Tidak ada efek samping pada alur kerja guru normal.

---

## 3. VERIFIKASI SEC-MED-02: KETIADAAN COMPOSITE UNIQUE CONSTRAINT TABEL `nilai`

### 3.1. Status: **CONFIRMED**

### 3.2. Lokasi Kode & Basis Data:
- File Migration: `database/migrations/2024_01_01_000018_create_nilai_table.php`
- Tabel: `nilai` pada database `elearning`

### 3.3. Bukti Struktur Aktual Database (Hasil Query SELECT & DESCRIBE):
```sql
DESCRIBE nilai;
```
| Field | Type | Null | Key | Default | Extra |
|---|---|---|---|---|---|
| `id` | bigint unsigned | NO | PRI | NULL | auto_increment |
| `pengajaran_id` | bigint unsigned | NO | MUL | NULL | |
| `siswa_id` | bigint unsigned | NO | MUL | NULL | |
| `jenis` | enum('harian','uts','uas','akhir') | NO | | NULL | |
| `nilai` | decimal(5,2) | NO | | NULL | |
| `keterangan` | text | YES | | NULL | |
| `created_at` | timestamp | YES | | NULL | |
| `updated_at` | timestamp | YES | | NULL | |

```sql
SHOW INDEX FROM nilai;
```
- `PRIMARY` pada kolom `id` (`Non_unique: 0`)
- `nilai_pengajaran_id_foreign` pada kolom `pengajaran_id` (`Non_unique: 1`)
- `nilai_siswa_id_foreign` pada kolom `siswa_id` (`Non_unique: 1`)
*(Tidak ditemukan indeks komposit unik pada kombinasi `pengajaran_id`, `siswa_id`, dan `jenis`).*

### 3.4. Hasil Sensus Data Aktual Database `elearning`:
- **Total baris dalam tabel `nilai`:** `0` baris.
- **Duplikasi berdasarkan `(pengajaran_id, siswa_id, jenis)`:** `0` baris duplikat.
- **Kolom `jenis`:** Berstatus `NOT NULL` dengan opsi ENUM `'harian', 'uts', 'uas', 'akhir'`.
- **Konsistensi `updateOrCreate()`:** Hanya dipanggil pada satu lokasi di aplikasi, yaitu `Guru\NilaiController@simpan`, dengan mencocokkan ketiga kolom tersebut.

### 3.5. Evaluasi Risiko Race Condition:
Eloquent `updateOrCreate($attributes, $values)` bekerja dalam dua tahap terpisah:
1. Menjalankan query `SELECT ... WHERE pengajaran_id = ? AND siswa_id = ? AND jenis = ? LIMIT 1`.
2. Jika ditemukan, menjalankan `UPDATE ...`. Jika tidak ditemukan, menjalankan `INSERT INTO ...`.

Jika dua request konkuren (misalnya akibat penekanan tombol submit berulang kali secara cepat, latensi jaringan, atau retry otomatis) mengeksekusi langkah (1) secara paralel sebelum salah satunya selesai melakukan INSERT, kedua proses akan menyimpulkan bahwa data belum ada dan keduanya akan mengeksekusi INSERT. Karena database tidak memiliki constraint `UNIQUE`, kedua baris tersebut akan berhasil masuk.

### 3.6. Dampak:
- Duplikasi baris penilaian untuk siswa yang sama pada jenis penilaian yang sama.
- Kerusakan kalkulasi nilai pada rekapitulasi rapor (`LaporanService::getRekapNilaiKelas`), karena method `get()->keyBy('jenis')` hanya akan mengambil baris terakhir yang ditemukan, sedangkan query agregat rata-rata berpotensi menghitung data ganda.

### 3.7. Rekomendasi Solusi:
Tambahkan migration baru untuk mendefinisikan composite unique index:
```php
Schema::table('nilai', function (Blueprint $table) {
    $table->unique(['pengajaran_id', 'siswa_id', 'jenis'], 'nilai_pengajaran_siswa_jenis_unique');
});
```

### 3.8. Risiko jika Diperbaiki:
- **NOL (Sangat Rendah).** Karena tabel `nilai` saat ini memiliki 0 baris data di database `elearning`, penambahan unique index tidak akan menghadapi konflik data duplikat yang sudah ada (*zero constraint violation*).

---

## 4. VERIFIKASI SEC-LOW-01: POTENSI SELF-LOCKOUT PADA UPDATE PENGGUNA OLEH ADMIN

### 4.1. Status: **CONFIRMED**

### 4.2. Lokasi Kode:
- File: `app/Http/Controllers/Admin/PenggunaController.php`
- Baris: 64–79 (Method `update`)
- File Form Request: `app/Http/Requests/Admin/UserRequest.php`

### 4.3. Bukti Kode Aktual:
`app/Http/Controllers/Admin/PenggunaController.php`:
```php
public function update(UserRequest $request, User $pengguna): RedirectResponse
{
    $data = $request->validated();

    if (!empty($data['password'])) {
        $data['password'] = Hash::make($data['password']);
    } else {
        unset($data['password']);
    }

    $data['is_active'] = $request->boolean('is_active');
    $pengguna->update($data);

    return redirect()->route('admin.users.index', ['role' => $pengguna->role])
        ->with('success', "Data pengguna {$pengguna->name} berhasil diperbarui.");
}
```

Bandingkan dengan proteksi yang telah diterapkan pada method `toggleActive` dan `destroy` di file yang sama:
```php
public function toggleActive(User $pengguna): RedirectResponse
{
    if ($pengguna->id === auth()->id()) {
        return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
    }
    // ...
}

public function destroy(User $pengguna): RedirectResponse
{
    if ($pengguna->id === auth()->id()) {
        return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
    }
    // ...
}
```

### 4.4. Hasil Pengujian Skenario:
1. **Admin Mengubah Role Diri Sendiri:**
   - **Fakta:** Form request `UserRequest` mewajibkan `'role' => ['required', 'in:admin,guru,siswa']`. Tidak ada pencegahan jika `$pengguna->id === auth()->id()`. Jika seorang admin mengedit profilnya sendiri dan memilih role "Guru" atau "Siswa", `$pengguna->update($data)` akan mendemosikan akunnya seketika. Pada request berikutnya, `RoleMiddleware` akan menolak akses admin dengan HTTP 403 Forbidden.
2. **Admin Menonaktifkan Dirinya Sendiri via Update:**
   - **Fakta:** Pada method `update`, status aktif ditentukan oleh `$request->boolean('is_active')`. Jika admin menghapus centang pada checkbox "Status Aktif", `$data['is_active']` bernilai `false`. Akun admin tersebut dinonaktifkan. Pada request berikutnya, `RoleMiddleware` mendeteksi `$user->is_active === false`, langsung memanggil `Auth::logout()`, menginvaliasi sesi, dan mengalihkan ke halaman login. Admin tersebut terkunci secara permanen.
3. **Perlindungan terhadap Admin Terakhir (Last Admin Protection):**
   - **Fakta:** Tidak ada pemeriksaan terhadap jumlah admin aktif yang tersisa di sistem (`User::admin()->aktif()->count()`). Jika di sistem hanya ada 1 admin aktif, admin tersebut tetap dapat menonaktifkan atau mendemosikan dirinya sendiri.
4. **Dampak Self-Lockout terhadap Sistem:**
   - Jika admin terakhir terkunci atau didemosi, tidak ada antarmuka web yang dapat digunakan untuk mengembalikan hak akses. Pemulihan memerlukan akses langsung ke server via SSH/database atau command line Laravel Tinker (`php artisan tinker`).

### 4.5. Rekomendasi Solusi:
Tambahkan pengecekan identitas pada method `update`:
```php
public function update(UserRequest $request, User $pengguna): RedirectResponse
{
    $data = $request->validated();

    // Lindungi admin yang sedang login dari self-demotion dan self-deactivation
    if ($pengguna->id === auth()->id()) {
        unset($data['role']);
        $data['is_active'] = true;
    } else {
        $data['is_active'] = $request->boolean('is_active');
    }

    if (!empty($data['password'])) {
        $data['password'] = Hash::make($data['password']);
    } else {
        unset($data['password']);
    }

    $pengguna->update($data);

    return redirect()->route('admin.users.index', ['role' => $pengguna->role])
        ->with('success', "Data pengguna {$pengguna->name} berhasil diperbarui.");
}
```

### 4.6. Risiko jika Diperbaiki:
- **NOL (Sangat Rendah).** Mencegah kesalahan fatal manusia (*human error*) tanpa mengurangi fungsi manajemen pengguna lain.

---

## 5. VERIFIKASI SEC-LOW-02: KEBIJAKAN DAN IMPLEMENTASI RELASI `pengajaran`

### 5.1. Status: **NEEDS BUSINESS CONFIRMATION**

### 5.2. Lokasi Kode & Basis Data:
- File Migration: `database/migrations/2024_01_01_000004_create_pengajaran_table.php`
- Baris 19:
  ```php
  $table->unique(['tahun_ajaran_id', 'kelas_id', 'guru_id', 'mata_pelajaran_id'], 'pengajaran_unique');
  ```
- File Form Request: `app/Http/Requests/Admin/PengajaranRequest.php:33-38`

### 5.3. Hasil Investigasi Desain Sistem & Konsistensi Antar-Modul:
1. **Apakah Team Teaching Didukung oleh Desain Sistem?**
   - **Secara Skema Database:** Ya, karena `pengajaran_unique` menyertakan `guru_id`, database mengizinkan penugasan Guru A dan Guru B untuk mengampu Mata Pelajaran X pada Kelas Y di Tahun Ajaran Z.
   - **Secara Alur Modul Aplikasi:** Tidak sepenuhnya terintegrasi.
     - **Materi & Tugas:** Terikat pada `pengajaran_id`. Materi yang diunggah Guru A berada pada `pengajaran_id = 1`, sedangkan materi Guru B berada pada `pengajaran_id = 2`. Guru A tidak dapat melihat atau mengedit materi Guru B.
     - **Jadwal Pertemuan:** Constraint unik jadwal pertemuan adalah `(pengajaran_id, tanggal, jam_mulai)`. Karena `pengajaran_id` Guru A dan Guru B berbeda, database mengizinkan Guru A dan Guru B membuat jadwal mengajar pada tanggal, jam mulai, dan kelas yang persis sama (terjadi tabrakan jadwal mengajar fisik).
     - **Rekapitulasi Nilai (`LaporanService::getRekapNilaiKelas`):** Menggunakan array dengan key `$mapelScores[$pengajaran->id]`. Jika terdapat 2 guru untuk mata pelajaran yang sama pada kelas yang sama, tabel rapor siswa akan memunculkan dua kolom terpisah dengan nama mata pelajaran yang identik (misal: "Matematika" oleh Guru A dan "Matematika" oleh Guru B).
2. **Sensus Data Aktual Database `elearning`:**
   - **Total data pengajaran saat ini:** 10 data.
   - **Jumlah kasus multi-guru (1 mapel-kelas diampu > 1 guru):** **0 kasus**.
3. **Dampak jika Indeks Diubah Menjadi 1 Guru per Mapel-Kelas:**
   - Jika diubah menjadi `$table->unique(['tahun_ajaran_id', 'kelas_id', 'mata_pelajaran_id'])`, perubahan skema **tidak akan merusak data yang sudah ada**, karena saat ini tidak ada data multi-guru.
   - Namun, jika pihak akademik MH Yasin di masa depan memerlukan model pengajaran bersama (*Team Teaching* atau guru pendamping), pengetatan ini akan menghalangi kebutuhan tersebut.

### 5.4. Rekomendasi:
- **Tandai sebagai: NEEDS BUSINESS CONFIRMATION.**
- Mintalah konfirmasi resmi dari manajemen akademik E-Learning MH Yasin:
  *Pertanyaan:* Apakah satu mata pelajaran pada satu rombel kelas tertentu hanya boleh diampu oleh **satu guru tunggal**, ataukah sekolah memperbolehkan **team teaching (lebih dari satu guru)**?
- **Jika Aturan Tunggal (1 Guru):** Ubah unique index menjadi `(tahun_ajaran_id, kelas_id, mata_pelajaran_id)`.
- **Jika Aturan Team Teaching Diperbolehkan:** Pertahankan unique index saat ini, namun perbaiki logika tabrakan jadwal di `JadwalPertemuanController` dan penamaan kolom di `LaporanService`.

---

## 6. VERIFIKASI KEAMANAN FILE UPLOAD & PENYIMPANAN BERKAS

### 6.1. Status: **CONFIRMED (Ditemukan Celah Akses Langsung Berkas Jawaban Tugas Siswa)**

### 6.2. Konfigurasi Filesystem (`config/filesystems.php`):
- Default disk: `local` (`storage/app/`)
- Public disk: `public` (`storage/app/public/`), dipetakan ke URL `/storage`
- Symbolic link: `public_path('storage') => storage_path('app/public')`
- **Status Symlink:** Terpasang aktif pada `R:\laragon\www\E-Learning\public\storage`.

### 6.3. Audit Form Request Upload:
- `MateriRequest`: Validasi ekstensi `pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,txt,jpg,jpeg,png`, ukuran maksimum 20 MB (`max:20480`).
- `TugasRequest`: Validasi ekstensi serupa, ukuran maksimum 20 MB.
- `SubmitTugasRequest`: Validasi ekstensi serupa, ukuran maksimum 20 MB.
- **Kesimpulan Validasi:** Sangat aman dari risiko eksekusi file berbahaya (file script seperti `.php`, `.phtml`, `.exe`, `.sh` ditolak).

### 6.4. Audit Penggunaan `Storage::url()` dan `asset('storage/...')`:
- **Model `Materi.php` (baris 34):**
  ```php
  return $this->file_path ? asset('storage/' . $this->file_path) : null;
  ```
- **Model `Tugas.php` (baris 53):**
  ```php
  return $this->file_soal ? asset('storage/' . $this->file_soal) : null;
  ```
- **View Penilaian Guru (`resources/views/guru/tugas/penilaian.blade.php:127`):**
  ```html
  <a href="{{ asset('storage/' . $p->file_jawaban) }}" target="_blank" ...>
  ```
- **View Tugas Siswa (`resources/views/siswa/tugas/show.blade.php:96`):**
  ```html
  <a href="{{ asset('storage/' . $pengumpulan->file_jawaban) }}" target="_blank" ...>
  ```

### 6.5. Evaluasi Hak Akses & Privasi Berkas Siswa:
1. **Berkas Materi & Soal Tugas:**
   Materi pembelajaran dan soal tugas secara umum bersifat publik bagi lingkungan sekolah. Meskipun disimpan di disk publik, penamaannya menggunakan hash acak 40 karakter.
2. **Berkas Jawaban Tugas Siswa (`file_jawaban`):**
   - **Kelemahan Arsitektur:** Berkas jawaban siswa disimpan di direktori `storage/app/public/tugas/jawaban/` yang dapat diakses langsung via URL browser `http://domain/storage/tugas/jawaban/<hash>.pdf`.
   - Web server (Apache/Nginx) menyajikan berkas statis ini secara langsung **tanpa melewati proses autentikasi Laravel**, tanpa pemeriksaan peran, dan tanpa pemeriksaan kepemilikan.
   - Siapa pun yang memiliki tautan berkas (misal dari riwayat peramban, log jaringan, atau referrer) dapat mengunduh berkas jawaban siswa tanpa perlu login.

### 6.6. Dampak:
- Potensi pelanggaran privasi data akademik siswa jika URL berkas jawaban bocor atau dibagikan ke pihak luar.

### 6.7. Rekomendasi Solusi:
1. Pindahkan penyimpanan `file_jawaban` ke disk privat (disk `local` pada `storage/app/tugas/jawaban/`, bukan `public`).
2. Sediakan route unduhan khusus dengan proteksi otorisasi:
   - Route Guru: `GET /guru/pengumpulan-tugas/{pengumpulan}/download` (Hanya guru pengampu tugas).
   - Route Siswa: `GET /siswa/tugas/{tugas}/download-jawaban` (Hanya siswa pemilik tugas).
3. Hapus penggunaan `asset('storage/' . $p->file_jawaban)` pada tampilan Blade.

### 6.8. Risiko jika Diperbaiki:
- **Rendah.** Perlu migrasi file fisik yang sudah ada (jika ada) dan pembaruan tautan pada Blade view guru dan siswa.

---

## 7. VERIFIKASI KESIAPAN KONFIGURASI PRODUKSI

### 7.1. Analisis Perbandingan Lingkungan:

| Parameter Konfigurasi | Status Lingkungan Lokal (Laragon) | Standar Wajib Lingkungan Produksi | Evaluasi & Tindakan |
|---|---|---|---|
| **`APP_ENV`** | `local` | `production` | Wajib disetel `production` pada server rilis. |
| **`APP_DEBUG`** | `true` | `false` | Wajib `false` untuk mencegah kebocoran stack trace error. |
| **`APP_URL`** | `http://elearning.test` / `http://localhost` | `https://elearning.domain-resmi.sch.id` | Gunakan URL domain resmi dengan protokol HTTPS. |
| **`SESSION_SECURE_COOKIE`** | `null` / `false` (karena HTTP lokal) | `true` | Wajib `true` agar session cookie hanya dikirim via TLS/HTTPS. |
| **`SESSION_HTTP_ONLY`** | `true` (default di `config/session.php`) | `true` | Sudah aman dari serangan pencurian cookie via XSS JavaScript. |
| **`SESSION_SAME_SITE`** | `'lax'` (default di `config/session.php`) | `'lax'` atau `'strict'` | Sudah aman dari serangan Cross-Site Request Forgery. |
| **`HTTPS Readiness`** | HTTP standar | HTTPS dengan sertifikat SSL/TLS valid | Pasang SSL (Let's Encrypt / Comodo) dan aktifkan redirect HTTP -> HTTPS. |
| **`Storage Symlink`** | Terpasang (`public/storage`) | Wajib dijalankan `php artisan storage:link` | Pastikan perintah dijalankan saat deployment di server produksi. |
| **`Custom Error Pages`** | Belum ada di `resources/views/errors/` | Wajib tersedia (403, 404, 500) | Perlu dibuat agar tidak menampilkan pesan error Laravel generic. |

### 7.2. Kesimpulan Kesiapan Produksi:
Sistem secara arsitektur telah siap untuk produksi, dengan catatan checklist konfigurasi di atas diterapkan pada file `.env` dan server web produksi saat proses deployment dilakukan.

---

## 8. MATRIKS REKOMENDASI DAN RENCANA TINDAK LANJUT

| No | Kode Temuan | Tingkat Risiko | Status | Rekomendasi Tindak Lanjut | Estimasi Usaha |
|:---:|:---:|:---:|:---:|---|:---:|
| 1 | `SEC-MED-01` | **MEDIUM** | CONFIRMED | Tambahkan validasi keanggotaan siswa kelas aktif dan transaksi database di `Guru\NilaiController@simpan`. | 15 Menit |
| 2 | `SEC-MED-02` | **MEDIUM** | CONFIRMED | Buat migration baru untuk menambahkan composite unique index `(pengajaran_id, siswa_id, jenis)` pada tabel `nilai`. | 15 Menit |
| 3 | `SEC-LOW-01` | **LOW** | CONFIRMED | Tambahkan proteksi self-role demotion dan self-deactivation di `Admin\PenggunaController@update`. | 10 Menit |
| 4 | `SEC-LOW-02` | **LOW** | NEEDS BUSINESS CONFIRMATION | Mintakan konfirmasi pihak sekolah terkait aturan *Team Teaching* vs *Single Teacher*. | Menunggu Konfirmasi |
| 5 | `SEC-LOW-03` | **LOW** | CONFIRMED | Amankan penyimpanan berkas jawaban tugas siswa (`file_jawaban`) ke disk privat dan gunakan controller download. | 30 Menit |
| 6 | `SEC-INF-01` | **INFO** | CONFIRMED | Siapkan template custom error views (403, 404, 500) dan checklist deployment `.env`. | 20 Menit |

---

## 9. KESIMPULAN

Verifikasi lanjutan Step 3.4.1.1 membuktikan bahwa seluruh temuan audit awal pada Step 3.4.1 adalah valid dan terkonfirmasi secara faktual pada kode sumber dan struktur basis data. Tidak ditemukan kerentanan berisiko Kritis atau Tinggi yang dapat membahayakan sistem secara langsung. Seluruh temuan perbaikan yang diusulkan bersifat penyempurnaan integritas data (*hardening*) dan proteksi keamanan preventif.

Proses verifikasi ini diselesaikan secara **STRICTLY READ-ONLY** tanpa modifikasi kode, skema basis data, konfigurasi lingkungan, maupun manipulasi Git. Dokumen laporan ini siap ditinjau untuk persetujuan langkah perbaikan berikutnya.
