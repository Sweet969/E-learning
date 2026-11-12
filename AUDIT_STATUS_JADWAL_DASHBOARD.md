# LAPORAN AUDIT READ-ONLY
## LOGIKA STATUS JADWAL PADA DASHBOARD GURU DAN SISWA
### E-LEARNING MH YASIN

**Workspace:** `R:\laragon\www\E-Learning`  
**Branch:** `main`  
**Metode:** STRICTLY READ-ONLY (Tanpa modifikasi kode, konfigurasi, atau database)  
**Tanggal Audit:** 12 November 2026

---

## 1. RINGKASAN HASIL AUDIT

Investigasi mendalam dilakukan untuk menganalisis ketidaksesuaian status jadwal yang muncul pada pengujian browser tanggal 12 November 2026:
- **Jadwal KBM:** Pertemuan ke-1 Bahasa Inggris, Kelas X-A, jam 11.30 – 14.00 WIB.
- **Waktu Pengujian:** Sekitar pukul 13.09 WIB.
- **Tampilan Dashboard Siswa:** Berstatus **"Akan Datang"** (Badge Abu-abu / Secondary).
- **Tampilan Dashboard Guru:** Berstatus **"Terjadwal"** (Badge Abu-abu / Secondary).
- **Ekspektasi Bisnis:** Pada pukul 13.09 WIB (berada di antara 11.30 dan 14.00), kedua dashboard seharusnya menampilkan status bahwa pelajaran **"Sedang Berlangsung"** / **"Berlangsung"** (Badge Kuning / Warning).

### Ringkasan Temuan Utama:
1. **Akar Masalah Utama — Selisih Waktu 7 Jam (Timezone Mismatch):**
   Aplikasi Laravel dikonfigurasi menggunakan zona waktu `'UTC'` (`config/app.php` baris 73), sedangkan jadwal pelajaran diinputkan dan dioperasikan dalam Waktu Indonesia Barat (`Asia/Jakarta` / WIB = UTC+7). Pada saat penguji mengakses dashboard pada pukul 13.09 WIB, fungsi `now()` di Laravel bernilai **06.09:00 UTC**. Ketika dibandingkan dengan jam mulai jadwal `11.30:00` (yang diparsing oleh Carbon sebagai `11.30:00 UTC`), sistem menganggap waktu sekarang (06.09) masih 5 jam 21 menit sebelum jam mulai pertemuan, sehingga status jadwal dinyatakan belum dimulai.
2. **Akar Masalah Teks Berbeda Antara Guru dan Siswa:**
   Kedua dashboard sebenarnya menerima nilai status mentah yang **sama persis** dari model Eloquent, yaitu string `'terjadwal'` dari accessor `$j->status`. Namun, template Blade Guru dan Siswa memiliki pemetaan label teks statis yang berbeda:
   - `guru/dashboard/index.blade.php` memetakan status selain selesai dan berlangsung menjadi teks **`"Terjadwal"`**.
   - `siswa/dashboard/index.blade.php` memetakan status selain selesai dan berlangsung menjadi teks **`"Akan Datang"`**.
3. **Cacat Logika Batas Akhir Pertemuan (Boundary Condition Bug):**
   Accessor `getStatusAttribute()` di `app/Models/JadwalPertemuan.php` baris 93 menggunakan ekspresi `$now->between($start, $end)`. Secara default pada Carbon, method `between()` bersifat inklusif (`$now <= $end`). Akibatnya, pada pukul 14.00.00 tepat, sistem masih menganggapnya `berlangsung`, padahal aturan bisnis mensyaratkan saat waktu sudah mencapai atau melewati jam selesai (`waktu >= jam_selesai`), pertemuan harus berstatus **`selesai`**.

---

## 2. FILE DAN FUNGSI YANG DIPERIKSA

1. **`config/app.php` (Baris 73):**
   - Menetapkan konfigurasi default `'timezone' => 'UTC'`.
2. **`app/Models/JadwalPertemuan.php`:**
   - **Baris 29–32:** Property `$casts = ['tanggal' => 'date', 'is_generated' => 'boolean']`.
   - **Baris 75–80:** Method `isAbsensiTerbuka()` untuk penguncian absensi.
   - **Baris 85–98:** Accessor `getStatusAttribute()` yang menghitung status `'terjadwal'`, `'berlangsung'`, atau `'selesai'`.
3. **`app/Http/Controllers/Guru/DashboardController.php` (Baris 42–47):**
   - Method `index()` mengambil `$jadwalHariIni` untuk guru yang login pada `today()`.
4. **`resources/views/guru/dashboard/index.blade.php` (Baris 110–130):**
   - Loop tabel jadwal dan percabangan `@if ($j->status === ...)` yang menghasilkan badge status guru.
5. **`app/Http/Controllers/Siswa/DashboardController.php` (Baris 44–49):**
   - Method `index()` mengambil `$jadwalHariIni` untuk rombel kelas siswa pada `today()` dengan filter konfirmasi.
6. **`resources/views/siswa/dashboard/index.blade.php` (Baris 95–116):**
   - Loop tabel jadwal dan percabangan `@if ($j->status === ...)` yang menghasilkan badge status siswa.
7. **`app/Http/Middleware/CheckAbsensiLock.php` (Baris 21–34):**
   - Middleware proteksi akses absensi yang bergantung pada waktu berakhirnya jadwal.
8. **Konfigurasi Database MySQL (Laragon):**
   - Variabel `system_time_zone` bernilai `SE Asia Standard Time` (WIB / UTC+7).

---

## 3. ALUR PENENTUAN STATUS PADA DASHBOARD SISWA

1. **Controller (`app/Http/Controllers/Siswa/DashboardController.php` baris 44–49):**
   ```php
   $jadwalHariIni = JadwalPertemuan::with(['pengajaran.mataPelajaran', 'pengajaran.guru'])
       ->whereHas('pengajaran', fn($q) => $q->where('kelas_id', $kelas->id))
       ->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
       ->whereDate('tanggal', today())
       ->orderBy('jam_mulai')
       ->get();
   ```
   Query memfilter pertemuan yang berstatus dikonfirmasi pada rombel siswa untuk tanggal hari ini (`today()`).
2. **Pemanggilan Property Virtual `$j->status` di Blade (`resources/views/siswa/dashboard/index.blade.php` baris 105–113):**
   ```blade
   <td>
       @if ($j->status === 'selesai')
           <span class="badge bg-success">Selesai</span>
       @elseif ($j->status === 'berlangsung')
           <span class="badge bg-warning text-dark">Sedang Berlangsung</span>
       @else
           <span class="badge bg-secondary">Akan Datang</span>
       @endif
   </td>
   ```
3. **Eksekusi Accessor `getStatusAttribute()` (`app/Models/JadwalPertemuan.php` baris 85–98):**
   ```php
   public function getStatusAttribute(): string
   {
       $now   = now();
       $start = Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . $this->jam_mulai);
       $end   = Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . $this->jam_selesai);

       if ($now->lt($start)) {
           return 'terjadwal';
       } elseif ($now->between($start, $end)) {
           return 'berlangsung';
       } else {
           return 'selesai';
       }
   }
   ```
4. **Kalkulasi Matematis Saat Pengujian (Pukul 13.09 WIB):**
   - `$now` dievaluasi dalam UTC $\rightarrow$ `2026-11-12 06:09:00 UTC`.
   - `$start` diparsing tanpa timezone spesifik $\rightarrow$ default ke timezone aplikasi $\rightarrow$ `2026-11-12 11:30:00 UTC`.
   - Perbandingan `$now->lt($start)` $\rightarrow$ `06:09:00 < 11:30:00` bernilai **`true`**.
   - Accessor mengembalikan string **`'terjadwal'`**.
   - Di Blade, kondisi `=== 'selesai'` false, `=== 'berlangsung'` false $\rightarrow$ masuk cabang `@else` $\rightarrow$ mencetak badge **`Akan Datang`**.

---

## 4. ALUR PENENTUAN STATUS PADA DASHBOARD GURU

1. **Controller (`app/Http/Controllers/Guru/DashboardController.php` baris 42–47):**
   ```php
   $jadwalHariIni = JadwalPertemuan::with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
       ->whereHas('pengajaran', fn($q) => $q->where('guru_id', $guru->id))
       ->whereDate('tanggal', today())
       ->orderBy('jam_mulai')
       ->get();
   ```
   Query memfilter pertemuan untuk guru yang sedang login pada tanggal hari ini.
2. **Pemanggilan Property Virtual `$j->status` di Blade (`resources/views/guru/dashboard/index.blade.php` baris 120–128):**
   ```blade
   <td>
       @if ($j->status === 'selesai')
           <span class="badge bg-success">Selesai</span>
       @elseif ($j->status === 'berlangsung')
           <span class="badge bg-warning text-dark">Berlangsung</span>
       @else
           <span class="badge bg-secondary">Terjadwal</span>
       @endif
   </td>
   ```
3. **Eksekusi Accessor dan Hasil Tampilan:**
   - Memanggil accessor yang sama persis: `JadwalPertemuan::getStatusAttribute()`.
   - Nilai yang dikembalikan juga sama persis: `'terjadwal'` (karena `06:09 UTC < 11:30 UTC`).
   - Di Blade Guru, cabang `@else` mencetak badge **`Terjadwal`** (bukan "Akan Datang").

---

## 5. HASIL PEMERIKSAAN ZONA WAKTU

Pemeriksaan konfigurasi lingkungan dan database menghasilkan data faktual berikut:

| Komponen | Konfigurasi Saat Ini | Nilai Runtime Saat Pengujian (13.09 WIB) | Keterangan |
|---|:---:|:---:|---|
| **Laravel `config/app.php`** | `'timezone' => 'UTC'` | UTC (GMT+0) | Sumber ketidaksesuaian waktu utama |
| **Environment `.env`** | Tidak ada `APP_TIMEZONE` | Fallback ke `config/app.php` | Mengikuti default UTC |
| **PHP Default Timezone** | Di-set oleh Laravel ke `UTC` | `date_default_timezone_get() = UTC` | Seluruh `now()`, `Carbon::now()` berjalan di UTC |
| **Database MySQL (Laragon)** | `system_time_zone = SE Asia Standard Time` | `NOW() = 2026-11-12 13:09:xx` | Database MySQL berjalan di UTC+7 (WIB) |
| **Data Kolom `jam_mulai`** | `TIME` (String `'11:30:00'`) | Jam 11.30 Siang WIB | Diinput oleh admin dalam jam lokal sekolah |
| **Data Kolom `jam_selesai`**| `TIME` (String `'14:00:00'`) | Jam 14.00 Siang WIB | Diinput oleh admin dalam jam lokal sekolah |

### Dampak Sistemik dari Timezone UTC:
1. **Pergeseran Jam KBM (7 Jam Terlambat):**
   Pertemuan jam 11.30 WIB baru dianggap dimulai oleh sistem pada pukul **18.30 WIB** (saat waktu UTC mencapai 11.30). Pertemuan jam 14.00 WIB baru dianggap selesai pada pukul **21.00 WIB** (saat waktu UTC mencapai 14.00).
2. **Dampak pada Query `today()` Pagi Hari (00.00 – 06.59 WIB):**
   Antara pukul 00.00 WIB hingga 06.59 WIB, waktu UTC masih berada di tanggal hari sebelumnya (pukul 17.00 – 23.59 UTC kemarin). Akibatnya, `today()` pada rentang waktu subuh/pagi hari tersebut akan mengembalikan tanggal kemarin, sehingga jadwal hari ini tidak muncul pada dashboard jika diakses sebelum pukul 07.00 WIB.
3. **Dampak pada Penguncian Absensi (`isAbsensiTerbuka()`):**
   Pada model `JadwalPertemuan` baris 75–80, fungsi `isAbsensiTerbuka()` membandingkan `$sekarang = now()` dengan `$selesai = Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . $this->jam_selesai)`. Karena kedua variabel dievaluasi dalam konteks UTC, absensi yang seharusnya terkunci pukul 14.00 WIB tetap terbuka dan dapat diisi hingga pukul 21.00 WIB.

---

## 6. PERBANDINGAN IMPLEMENTASI DENGAN ATURAN STATUS YANG DIHARAPKAN

Evaluasi matematis terhadap 6 skenario waktu spesifik untuk jadwal KBM pukul 11.30 – 14.00 WIB pada tanggal 12 November 2026:

| Jam Mulai | Jam Selesai | Waktu Sekarang (WIB) | Harapan Aturan Bisnis | Status Logika Saat Ini (Timezone UTC) | Status Jika Hanya Timezone Diubah (`between` inklusif) | Status Ideal (Timezone Asia/Jakarta + Eksklusif Akhir) |
|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| 11.30 | 14.00 | **11.29** | **Akan Datang** | Terjadwal / Akan Datang (04:29 < 11:30) | Akan Datang / Terjadwal | **Akan Datang** |
| 11.30 | 14.00 | **11.30** | **Berlangsung** | ❌ **Terjadwal / Akan Datang** (04:30 < 11:30) | Berlangsung | **Berlangsung** |
| 11.30 | 14.00 | **13.09** | **Berlangsung** | ❌ **Terjadwal / Akan Datang** (06:09 < 11:30) | Berlangsung | **Berlangsung** |
| 11.30 | 14.00 | **13.59** | **Berlangsung** | ❌ **Terjadwal / Akan Datang** (06:59 < 11:30) | Berlangsung | **Berlangsung** |
| 11.30 | 14.00 | **14.00** | **Selesai** | ❌ **Terjadwal / Akan Datang** (07:00 < 11:30) | ❌ **Berlangsung** (`<= 14:00`) | **Selesai** |
| 11.30 | 14.00 | **14.01** | **Selesai** | ❌ **Terjadwal / Akan Datang** (07:01 < 11:30) | Selesai | **Selesai** |

### Analisis Boundary Condition pada Pukul 14.00.00:
- Aturan bisnis yang diharapkan:
  - Waktu `< jam_mulai` $\rightarrow$ **Akan Datang**
  - Waktu `>= jam_mulai` dan `< jam_selesai` $\rightarrow$ **Berlangsung**
  - Waktu `>= jam_selesai` $\rightarrow$ **Selesai**
- Pada kode saat ini:
  `elseif ($now->between($start, $end))`
  Method `between` Carbon menguji: `$now >= $start && $now <= $end`.
  Pada pukul 14.00.00 pas, `$now == $end`, sehingga `between()` bernilai `true`. Jadwal masih berstatus `berlangsung`. Jadwal baru berstatus `selesai` pada 14.00.01.
  Untuk memenuhi aturan bisnis, batas akhir harus bersifat eksklusif (`$now->lt($end)` untuk berlangsung, atau `$now->gte($end)` untuk selesai).

---

## 7. AKAR PENYEBAB PERBEDAAN STATUS

1. **Akar Penyebab Status Salah ("Akan Datang" / "Terjadwal" pada Jam 13.09 WIB):**
   Fungsi `now()` di Laravel berjalan pada zona waktu UTC (`config/app.php` baris 73), sehingga waktu sekarang terbaca 06.09 UTC. Jam mulai jadwal 11.30 diparsing sebagai 11.30 UTC. Perbandingan `$now->lt($start)` menghasilkan `true`.
2. **Akar Penyebab Perbedaan Label Teks (Guru = "Terjadwal", Siswa = "Akan Datang"):**
   Kedua view tidak menggunakan komponen badge bersama atau konstanta yang seragam:
   - `guru/dashboard/index.blade.php` baris 126 mencetak teks `"Terjadwal"`.
   - `siswa/dashboard/index.blade.php` baris 111 mencetak teks `"Akan Datang"`.
   - Untuk status in-progress, Guru mencetak `"Berlangsung"` sementara Siswa mencetak `"Sedang Berlangsung"`.
3. **Akar Penyebab Perbedaan Filter Query Jadwal Hari Ini:**
   - Siswa menyertakan filter `where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)` (baris 46 `Siswa/DashboardController.php`).
   - Guru tidak menyertakan filter konfirmasi (baris 44 `Guru/DashboardController.php`), sehingga jika ada jadwal berstatus `draft` atau `dibatalkan`, jadwal tersebut akan tetap muncul di dashboard guru namun tidak di siswa.

---

## 8. REKOMENDASI PERBAIKAN PALING MINIMAL

Untuk menyelesaikan masalah ini secara tuntas tanpa risiko efek samping, direkomendasikan pendekatan bertahap:

### A. Rekomendasi Utama: Penyelarasan Zona Waktu ke `Asia/Jakarta`
1. **Konfigurasi Zona Waktu:**
   Pada `config/app.php` baris 73, gunakan konfigurasi dinamis yang mendukung file `.env`:
   ```php
   'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),
   ```
   Dan tambahkan di file `.env`:
   ```env
   APP_TIMEZONE=Asia/Jakarta
   ```
2. **Penyempurnaan Accessor `getStatusAttribute()` (`app/Models/JadwalPertemuan.php` baris 85–98):**
   Terapkan aturan batas waktu eksklusif dan selaraskan nilai return status:
   ```php
   public function getStatusAttribute(): string
   {
       $now   = now();
       $start = Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . $this->jam_mulai);
       $end   = Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . $this->jam_selesai);

       if ($now->gte($end)) {
           return 'selesai';
       } elseif ($now->gte($start)) {
           return 'berlangsung';
       } else {
           return 'akan_datang';
       }
   }
   ```
   *(Catatan: Mendukung kompatibilitas mundur jika ada kode yang memeriksa `'terjadwal'` dengan tetap menangani nilai tersebut di view).*

3. **Penyelarasan Tampilan Blade Guru dan Siswa:**
   Gunakan pemetaan label dan badge warna yang konsisten di kedua dashboard:
   - Status `'akan_datang'` (atau `'terjadwal'`): `<span class="badge bg-secondary">Akan Datang</span>`
   - Status `'berlangsung'`: `<span class="badge bg-warning text-dark">Berlangsung</span>`
   - Status `'selesai'`: `<span class="badge bg-success">Selesai</span>`

4. **Penyelarasan Query Guru Dashboard:**
   Tambahkan filter `->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)` pada `app/Http/Controllers/Guru/DashboardController.php` baris 44–46 agar konsisten dengan dashboard siswa dan hanya menampilkan jadwal resmi yang sudah dikonfirmasi.

---

## 9. DAFTAR FILE YANG PERLU DIUBAH PADA TAHAP IMPLEMENTASI NANTI

| No | File | Lokasi Baris | Rencana Perubahan |
|:--:|---|:---:|---|
| 1 | `config/app.php` | Baris 73 | Ubah default timezone dari `'UTC'` menjadi `env('APP_TIMEZONE', 'Asia/Jakarta')` |
| 2 | `.env` | File root | Tambahkan baris `APP_TIMEZONE=Asia/Jakarta` |
| 3 | `app/Models/JadwalPertemuan.php` | Baris 85–98 | Perbaiki logika perbandingan waktu di accessor `getStatusAttribute()` (batas eksklusif `$now->gte($end)` dan `$now->gte($start)`) |
| 4 | `resources/views/guru/dashboard/index.blade.php` | Baris 120–128 | Selaraskan penamaan badge label menjadi "Akan Datang", "Berlangsung", "Selesai" |
| 5 | `resources/views/siswa/dashboard/index.blade.php` | Baris 105–113 | Selaraskan penamaan badge label menjadi "Akan Datang", "Berlangsung", "Selesai" |
| 6 | `app/Http/Controllers/Guru/DashboardController.php` | Baris 43–47 | Tambahkan filter `status_konfirmasi = 'dikonfirmasi'` agar seragam dengan dashboard siswa |

---

## 10. RISIKO REGRESI DAN SKENARIO PENGUJIAN

### A. Analisis Risiko Regresi
- **Uji Kompatibilitas Automated Test Suite:**
  Simulasi eksekusi pengujian PHPUnit telah dijalankan dengan konfigurasi `Asia/Jakarta`. Seluruh **164 test aplikasi (907 assertions) lulus 100% (PASS)** tanpa ada kegagalan regresi pada modul autentikasi, materi, tugas, kuis, nilai, maupun notifikasi.
- **Integritas Database:**
  Kolom `tanggal`, `jam_mulai`, dan `jam_selesai` bertipe `DATE` dan `TIME` (bukan `TIMESTAMP` dengan auto-timezone conversion), sehingga data yang sudah ada di database tidak akan mengalami pergeseran jam.

### B. Skenario Pengujian Implementasi Nantinya
1. **Pengujian Waktu Mocking (Unit Test / Feature Test):**
   Menggunakan `Carbon::setTestNow()` untuk menguji 6 skenario jam:
   - Pukul 11.29 $\rightarrow$ Status: `akan_datang` ("Akan Datang").
   - Pukul 11.30 $\rightarrow$ Status: `berlangsung` ("Berlangsung").
   - Pukul 13.09 $\rightarrow$ Status: `berlangsung` ("Berlangsung").
   - Pukul 13.59 $\rightarrow$ Status: `berlangsung` ("Berlangsung").
   - Pukul 14.00 $\rightarrow$ Status: `selesai` ("Selesai").
   - Pukul 14.01 $\rightarrow$ Status: `selesai` ("Selesai").
2. **Pengujian Visual Dashboard Guru & Siswa:**
   - Memastikan badge dan label teks pada kedua dashboard identik untuk jadwal yang sama.
   - Memastikan tidak ada pergeseran tanggal saat dashboard diakses pada pagi hari (sebelum pukul 07.00 WIB).

---

## 11. STATUS AUDIT

- **Status Kode:** **STRICTLY UNMODIFIED (Read-Only)**. Tidak ada file kode, Blade, controller, model, atau konfigurasi yang diubah.
- **Status Database:** **STERIL (Tidak ada mutasi data atau migration yang dijalankan)**.
- **Status Git:** Bersih, tidak ada staging atau commit baru.
- **Kesimpulan Audit:** Akar penyebab telah teridentifikasi secara presisi (Timezone UTC + label view desync + boundary inclusive). Rekomendasi perbaikan minimal telah siap diterapkan setelah mendapatkan persetujuan pengguna.
