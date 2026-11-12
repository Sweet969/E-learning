# LAPORAN IMPLEMENTASI STEP 3.3.4.7
## PERBAIKAN TIMEZONE DAN STATUS JADWAL DASHBOARD GURU & SISWA

**Proyek:** E-Learning MH YASIN  
**Workspace:** `R:\laragon\www\E-Learning`  
**Branch:** `main`  
**Tanggal Pelaksanaan:** 12 November 2026  
**Status:** SELESAI (Menunggu Review)

---

## 1. RINGKASAN PERUBAHAN

Implementasi Step 3.3.4.7 menyelesaikan akar masalah ketidaksesuaian status jadwal antara Dashboard Guru dan Dashboard Siswa yang teridentifikasi pada sesi audit investigasi (12 November 2026, pukul 13:09 WIB). Masalah utama bersumber dari konfigurasi timezone bawaan Laravel yang masih `'UTC'`, sehingga perbandingan `now()` terhadap jam operasional sekolah (WIB / UTC+7) tertinggal 7 jam (pukul 13:09 WIB terbaca sebagai 06:09 UTC, sehingga jam pelajaran 11:30–14:00 dianggap belum mulai).

Langkah-langkah yang telah diselesaikan:
1. **Penyelarasan Timezone Aplikasi:** Mengubah konfigurasi `config/app.php` agar membaca variabel lingkungan `APP_TIMEZONE` dengan fallback `'Asia/Jakarta'`, serta menyematkan `APP_TIMEZONE=Asia/Jakarta` pada `.env` dan `.env.example`.
2. **Refaktorisasi Accessor `getStatusAttribute()`:** Memperbaiki logika penentuan status pada Model `JadwalPertemuan` dengan evaluasi batas atas secara eksklusif menggunakan `$now->gte($end)` untuk `'selesai'`, `$now->gte($start)` untuk `'berlangsung'`, dan fallback `'terjadwal'`.
3. **Harmonisasi Tampilan Badge Dashboard:** Menyamakan label dan variasi warna badge status jadwal antara antarmuka Guru dan Siswa (`Akan Datang` [bg-secondary], `Berlangsung` [bg-warning text-dark], dan `Selesai` [bg-success]).
4. **Penyetaraan Filter Jadwal Hari Ini:** Menambahkan filter `status_konfirmasi = 'dikonfirmasi'` pada `Guru\DashboardController` agar selaras dengan `Siswa\DashboardController`.
5. **Verifikasi & Regresi Menyeluruh:** Menguji 6 skenario waktu batas kritis, simulasi rendering blade kedua dashboard, regresi modul jadwal & absensi (84 tests pass), serta uji coba penuh test suite aplikasi (164 tests pass).

---

## 2. DAFTAR FILE YANG DIUBAH

| No | File | Deskripsi Perubahan |
|---|---|---|
| 1 | `config/app.php` | Mengubah `'timezone' => 'UTC'` menjadi `'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta')`. |
| 2 | `.env` | Menambahkan baris konfigurasi `APP_TIMEZONE=Asia/Jakarta`. |
| 3 | `.env.example` | Menambahkan baris konfigurasi `APP_TIMEZONE=Asia/Jakarta`. |
| 4 | `app/Models/JadwalPertemuan.php` | Memperbaiki logika accessor `getStatusAttribute()` untuk presisi batas jam mulai dan jam selesai. |
| 5 | `resources/views/guru/dashboard/index.blade.php` | Menyelaraskan teks badge status `'terjadwal'` dari `"Terjadwal"` menjadi `"Akan Datang"`. |
| 6 | `resources/views/siswa/dashboard/index.blade.php` | Menyelaraskan teks badge status `'berlangsung'` dari `"Sedang Berlangsung"` menjadi `"Berlangsung"`. |
| 7 | `app/Http/Controllers/Guru/DashboardController.php` | Menambahkan filter `->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)` pada query jadwal hari ini. |

---

## 3. IMPLEMENTASI TIMEZONE

### 3.1 Konfigurasi
Pada `config/app.php`:
```php
'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),
```
Pada `.env` dan `.env.example`:
```env
APP_TIMEZONE=Asia/Jakarta
```

### 3.2 Hasil Verifikasi Runtime PHP & Laravel
Pengujian lingkungan eksekusi dilakukan melalui script bootstrap Laravel untuk memvalidasi nilai konfigurasi runtime:
- `config('app.timezone')`: **`Asia/Jakarta`**
- `date_default_timezone_get()`: **`Asia/Jakarta`**
- `now()->timezoneName`: **`Asia/Jakarta`**
- `today()->timezoneName`: **`Asia/Jakarta`**

Dengan sinkronisasi ini, seluruh manipulasi Carbon (`now()`, `today()`) di backend berjalan pada zona waktu Indonesia Barat (UTC+7), menghilangkan offset 7 jam yang memicu kegagalan logika sebelumnya.

---

## 4. PERBAIKAN ACCESSOR `getStatusAttribute()`

### 4.1 Masalah Sebelumnya
Logika lama menggunakan `between($start, $end)` yang sifatnya inklusif pada kedua ujungnya (`$now >= $start && $now <= $end`). Akibatnya:
- Tepat pada detik `$end` (misal 14:00:00), status masih mengembalikan `'berlangsung'`.
- Parsing tanggal dan jam tidak terisolasi secara eksplisit per batas perbandingan.

### 4.2 Kode Hasil Implementasi
File: `app/Models/JadwalPertemuan.php`:
```php
public function getStatusAttribute(): string
{
    $now = now();

    $start = Carbon::parse(
        $this->tanggal->format('Y-m-d') . ' ' . $this->jam_mulai
    );

    $end = Carbon::parse(
        $this->tanggal->format('Y-m-d') . ' ' . $this->jam_selesai
    );

    if ($now->gte($end)) {
        return 'selesai';
    }

    if ($now->gte($start)) {
        return 'berlangsung';
    }

    return 'terjadwal';
}
```

### 4.3 Analisis Logika Baru
1. Nilai internal status dipertahankan konsisten: `'terjadwal'`, `'berlangsung'`, dan `'selesai'`.
2. Jika `$now >= $end` (`gte`), sesi dipastikan telah berakhir $\rightarrow$ `'selesai'`.
3. Jika `$now < $end` namun `$now >= $start` (`gte`), sesi berada dalam jam pelajaran $\rightarrow$ `'berlangsung'`.
4. Jika `$now < $start`, sesi belum dimulai $\rightarrow$ `'terjadwal'`.

---

## 5. PENYELARASAN BADGE GURU DAN SISWA

Keseragaman antarmuka antar role Guru dan Siswa kini tercapai secara utuh:

| Status Model | Label Tampilan | Kelas Bootstrap | Dashboard Guru | Dashboard Siswa |
|---|---|---|---|---|
| `'terjadwal'` | **Akan Datang** | `badge bg-secondary` | Sebelumnya `"Terjadwal"`, kini **"Akan Datang"** | Sudah **"Akan Datang"** |
| `'berlangsung'` | **Berlangsung** | `badge bg-warning text-dark` | Sudah **"Berlangsung"** | Sebelumnya `"Sedang Berlangsung"`, kini **"Berlangsung"** |
| `'selesai'` | **Selesai** | `badge bg-success` | Sudah **"Selesai"** | Sudah **"Selesai"** |

---

## 6. FILTER STATUS KONFIRMASI GURU

Pada `app/Http/Controllers/Guru/DashboardController.php`, query jadwal mengajar hari ini diperbarui dengan menyertakan kondisi konfirmasi:

```php
// Jadwal mengajar hari ini
$jadwalHariIni = JadwalPertemuan::with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
    ->whereHas('pengajaran', fn($q) => $q->where('guru_id', $guru->id))
    ->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
    ->whereDate('tanggal', today())
    ->orderBy('jam_mulai')
    ->get();
```

**Dampak Perbaikan:**
Jadwal pertemuan yang berstatus *draft* atau dibatalkan tidak akan muncul di kartu jadwal hari ini pada Dashboard Guru, selaras dengan perilaku pada Dashboard Siswa (`status_konfirmasi = 'dikonfirmasi'`).

---

## 7. HASIL PENGUJIAN SKENARIO WAKTU

Pengujian batas waktu dilakukan dengan menyimulasikan jadwal pertemuan (Tanggal: `2026-11-12`, Jam Mulai: `11:30:00`, Jam Selesai: `14:00:00`) pada berbagai titik waktu Carbon (`Carbon::setTestNow()`):

| Skenario | Waktu Uji (WIB) | Status Model yang Diharapkan | Status Hasil Uji | Keterangan |
|---|---|---|---|---|
| 1 | 11:29:00 | `terjadwal` | `terjadwal` | 1 menit sebelum mulai |
| 2 | 11:30:00 | `berlangsung` | `berlangsung` | Tepat jam mulai |
| 3 | 13:09:00 | `berlangsung` | `berlangsung` | Waktu saat temuan bug dilaporkan |
| 4 | 13:59:00 | `berlangsung` | `berlangsung` | 1 menit sebelum selesai |
| 5 | 14:00:00 | `selesai` | `selesai` | Tepat jam selesai (eksklusif) |
| 6 | 14:01:00 | `selesai` | `selesai` | 1 menit setelah selesai |
| Tambahan 1 | Kemarin 12:00:00 | `selesai` | `selesai` | Hari sebelumnya |
| Tambahan 2 | Besok 12:00:00 | `terjadwal` | `terjadwal` | Hari berikutnya |

Seluruh skenario pengujian unit batas waktu menghasilkan status 100% akurat.

---

## 8. HASIL PENGUJIAN RENDERING DASHBOARD GURU & SISWA

Simulasi rendering komponen Blade kedua dashboard dijalankan pada 3 titik waktu operasional:

1. **Waktu 11:20 WIB (Sebelum Jam Pelajaran):**
   - Guru Dashboard: `<span class="badge bg-secondary">Akan Datang</span>` (VALID)
   - Siswa Dashboard: `<span class="badge bg-secondary">Akan Datang</span>` (VALID)
2. **Waktu 13:09 WIB (Saat Sesi Sedang Berjalan):**
   - Guru Dashboard: `<span class="badge bg-warning text-dark">Berlangsung</span>` (VALID)
   - Siswa Dashboard: `<span class="badge bg-warning text-dark">Berlangsung</span>` (VALID)
3. **Waktu 14:15 WIB (Setelah Sesi Selesai):**
   - Guru Dashboard: `<span class="badge bg-success">Selesai</span>` (VALID)
   - Siswa Dashboard: `<span class="badge bg-success">Selesai</span>` (VALID)

Konsistensi label dan kelas CSS antar role kini 100% harmonis.

---

## 9. HASIL REGRESSION TESTING

### 9.1 Whitespace & Git Diff Check
Perintah: `git diff --check`  
Hasil: **Bersih tanpa error whitespace (Exit Code: 0)**

### 9.2 Pengujian Fitur Jadwal & Absensi
Perintah: `php artisan test --filter=JadwalAbsensiTest`  
Hasil:
```text
Tests:    84 passed (578 assertions)
Duration: 9.20s
```

### 9.3 Pengujian Test Suite Penuh
Perintah: `php artisan test`  
Hasil:
```text
Tests:    164 passed (907 assertions)
Duration: 15.17s
```
Semua 164 pengujian fitur dan unit (termasuk modul AdminCore, Authentication, Dashboard, JadwalAbsensi, MateriVideo, NilaiForum, Notifikasi, TugasKuis) lulus tanpa satupun kegagalan atau regresi.

---

## 10. DAMPAK TIMEZONE GLOBAL PADA SISTEM

Perubahan timezone ke `Asia/Jakarta` memberikan dampak positif dan harmonis terhadap modul-modul lain:

1. **Penguncian Form Absensi Guru (`isAbsensiTerbuka`):**  
   Fungsi kunci absensi mengecek apakah `now()->gt($end)`. Dengan timezone `Asia/Jakarta`, penutupan form absensi terjadi tepat waktu sesuai jam operasional sekolah (WIB), tanpa offset atau penutupan prematur/terlambat.
2. **Batas Waktu Pengumpulan Tugas (`Tugas` deadline):**  
   Evaluasi keterlambatan siswa (`now()->gt($tugas->deadline)`) kini menggunakan waktu WIB nyata.
3. **Pengerjaan Kuis (`Kuis` batas waktu):**  
   Sesi kuis dan pencatatan sisa waktu sinkron dengan jam komputer lokal siswa dan server di Indonesia.
4. **Timestamp Notifikasi & Audit Log:**  
   Pencatatan waktu pembuatan materi, tugas, dan notifikasi kini merefleksikan waktu aktual pengguna (WIB).

---

## 11. KONDISI BASIS DATA UTAMA

Pengujian integritas basis data utama (`elearning`) dilakukan untuk memastikan kepatuhan terhadap larangan mutasi data:

| Parameter | Baseline Awal Step 3.3.4.7 | Status Akhir | Keterangan |
|---|---|---|---|
| Database Target | `elearning` | `elearning` | Sesuai |
| Jumlah Tabel | 23 | 23 | Tidak ada tabel ditambah/dihapus |
| Total Baris Data | 221 | 221 | 0 mutasi data akibat implementasi |

*Catatan: Test suite dieksekusi menggunakan basis data terisolasi `elearning_test` sesuai mekanisme proteksi aplikasi.*

---

## 12. STATUS GIT & KESIAPAN REVIEW

- **Branch saat ini:** `main`
- **Tindakan Git Commit/Push:** **TIDAK DILAKUKAN** (Sesuai batasan prompt wajib)
- Seluruh perubahan file tersimpan rapi di *working directory*.

Langkah perbaikan Step 3.3.4.7 telah selesai secara tuntas, terverifikasi fungsionalitas dan regresinya, serta siap untuk ditinjau oleh pengguna.
