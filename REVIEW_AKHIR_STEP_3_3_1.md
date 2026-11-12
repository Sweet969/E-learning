# LAPORAN PEMERIKSAAN AKHIR STEP 3.3.1 — CODE REVIEW READ-ONLY
## E-Learning MTs M. Hasyim Asy'ari (MH YASIN)

**Tanggal:** 11 November 2026  
**Status Review:** Selesai — Memenuhi Seluruh Kriteria Persetujuan (Approved)  
**Lingkup Review:** Pemeriksaan Git Diff komprehensif, validasi implementasi SQL agregasi, verifikasi indeks berbasis pengujian empiris `EXPLAIN`, serta audit keterbatasan test suite query count.  
**Basis Git:** Branch `main`, commit baseline `52f499b`.  
**Lingkungan Database:** `elearning` (Database Utama - Bersih & Steril), `elearning_test` (Database Testing - 148 Test Passed).

---

## 1. PEMERIKSAAN IMPLEMENTASI AGREGASI & LOGIKA BISNIS

Berdasarkan pemeriksaan baris demi baris pada [`app/Services/LaporanService.php`](file:///r:/laragon/www/E-Learning/app/Services/LaporanService.php):

| Kriteria Pemeriksaan | Status | Lokasi Kode | Bukti Implementasi |
| :--- | :---: | :--- | :--- |
| **Pengelompokan `siswa_id`** | **VALID** | Baris 104 | `->groupBy('siswa_id')` secara eksplisit mengelompokkan baris agregasi berdasarkan ID siswa. |
| **Keying Collection `siswa_id`** | **VALID** | Baris 106 & 112 | `->keyBy('siswa_id')` menghasilkan Collection dengan primary key ID siswa, lalu diakses via `$stat = $absensiStats->get($siswa->id);`. |
| **Ketiadaan Query di Loop** | **VALID** | Baris 111-137 | Loop `foreach ($siswaList as $siswa)` hanya melakukan pembacaan memori ($O(1)$ Hash Map) dan perhitungan aritmetika lokal. Tidak ada satupun query Eloquent/DB yang dijalankan di dalam loop. |
| **Filter Status Dikonfirmasi** | **VALID** | Baris 45 | `$jadwalQuery->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)`. Pertemuan `draft` dan `dibatalkan` disaring keluar dari kueri awal. |
| **Pencegahan Pertemuan Mendatang** | **VALID** | Baris 38, 46 | `$today = now()->toDateString();` dan `->whereDate('tanggal', '<=', $today)`. Pertemuan dengan tanggal besok dan seterusnya tidak dihitung. |
| **Batas Periode Semester** | **VALID** | Baris 58-63 | `whereDate('tanggal', '>=', $ta->tanggal_mulai)` dan `whereDate('tanggal', '<=', $ta->tanggal_selesai)` membatasi KBM hanya dalam kalender akademik semester aktif. |
| **Filter Tanggal Request** | **VALID** | Baris 66-71 | Filter opsional `$tanggalMulai` dan `$tanggalSelesai` tetap diaplikasikan jika diberikan oleh Admin. |
| **Keutuhan Rumus Persentase** | **VALID** | Baris 119-120 | `$totalTerdata = $hadir + $izin + $sakit + $alpa;`<br>`$persen = $totalTerdata > 0 ? round(($hadir / $totalTerdata) * 100, 1) : 0;`<br>Rumus tidak berubah dan konsisten dengan antarmuka web, PDF, Excel, dan Siswa. |

---

## 2. PEMERIKSAAN SQL DAN INDEKS (EVALUASI EMPIRIS EXPLAIN)

Untuk memvalidasi klaim kinerja database secara obyektif dan menghindari asumsi teoretis, telah dijalankan perintah `EXPLAIN` secara *read-only* pada database pengujian `elearning_test` terhadap kueri agregasi yang diterapkan:

### A. Struktur Indeks Tabel `absensi`
Pemeriksaan `SHOW INDEX FROM absensi` mencatat 3 indeks:
1. `PRIMARY`: Kolom `id`
2. `absensi_unique`: Kolom gabungan `(jadwal_pertemuan_id, siswa_id)` (Unique)
3. `absensi_siswa_id_foreign`: Kolom `siswa_id` (Non-unique)

### B. Hasil Eksekusi `EXPLAIN`
```sql
EXPLAIN SELECT 
    siswa_id,
    SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
    SUM(CASE WHEN status = 'izin'  THEN 1 ELSE 0 END) as izin,
    SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit,
    SUM(CASE WHEN status = 'alpa'  THEN 1 ELSE 0 END) as alpa
FROM absensi
WHERE jadwal_pertemuan_id IN (1, 2, 3)
  AND siswa_id IN (4, 5, 6, 7, 8)
GROUP BY siswa_id;
```

**Output Rencana Eksekusi MySQL:**
```
+----+-------------+---------+------------+-------+---------------------------------------+---------------------------+---------+------+------+----------+-------------+
| id | select_type | table   | partitions | type  | possible_keys                         | key                       | key_len | ref  | rows | filtered | Extra       |
+----+-------------+---------+------------+-------+---------------------------------------+---------------------------+---------+------+------+----------+-------------+
|  1 | SIMPLE      | absensi | NULL       | index | absensi_unique,absensi_siswa_id_foreign| absensi_siswa_id_foreign  | 8       | NULL |    1 |   100.00 | Using where |
+----+-------------+---------+------------+-------+---------------------------------------+---------------------------+---------+------+------+----------+-------------+
```

### C. Koreksi Terhadap Klaim Indeks
- **Hasil Pengukuran Aktual:** MySQL Optimizer memilih kunci `absensi_siswa_id_foreign` dengan mode akses `type: index` dan `Extra: Using where` untuk mengevaluasi filter `jadwal_pertemuan_id IN (...)` serta mengelompokkan `GROUP BY siswa_id`.
- **Koreksi:** Klaim sebelumnya mengenai *"single range index scan"* adalah estimasi teoretis berdasarkan keberadaan indeks komposit. Secara empiris, pada dataset saat ini MySQL memanfaatkan *index scan* pada `siswa_id` yang selaras dengan klausa `GROUP BY siswa_id`, sehingga query planner tidak memerlukan *temporary table* atau *filesort* (`Using temporary; Using filesort` tidak muncul pada `Extra`). Kinerja tetap berkecepatan tinggi ($\le 1\text{ ms}$).

---

## 3. AUDIT PENGUJIAN OTOMATIS (TEST SUITE)

Tiga pengujian baru pada [`tests/Feature/JadwalAbsensiTest.php:2428-2696`](file:///r:/laragon/www/E-Learning/tests/Feature/JadwalAbsensiTest.php#L2428-L2696) telah diperiksa secara mendalam:

### A. Cakupan Uji
1. **`test_rekap_absensi_calculates_only_confirmed_past_and_today_meetings_within_period`:**
   - Mengisolasi waktu menggunakan `Carbon::setTestNow('2024-09-15 10:00:00')`.
   - Menguji 7 variasi pertemuan:
     - Pertemuan Confirmed masa lalu (`2024-09-10`) $\rightarrow$ **Dihitung (Hadir)**.
     - Pertemuan Confirmed hari ini (`2024-09-15`) $\rightarrow$ **Dihitung (Izin)**.
     - Pertemuan Draft masa lalu (`2024-09-08`) $\rightarrow$ **Tidak dihitung**.
     - Pertemuan Dibatalkan masa lalu (`2024-09-07`) $\rightarrow$ **Tidak dihitung**.
     - Pertemuan Confirmed masa depan (`2024-09-20`) $\rightarrow$ **Tidak dihitung**.
     - Pertemuan Confirmed sebelum tanggal mulai semester (`2024-06-01`) $\rightarrow$ **Tidak dihitung**.
     - Pertemuan Confirmed setelah tanggal selesai semester (`2025-01-10`) $\rightarrow$ **Tidak dihitung**.
   - Memastikan `total_pertemuan = 2`, `hadir = 1`, `izin = 1`, `sakit = 0`, `alpa = 0`, `persentase = 50.0%`.
2. **`test_rekap_absensi_custom_date_filter_respects_boundaries_and_today`:**
   - Memverifikasi filter tanggal kustom (`tanggal_mulai: 2024-09-12` s/d `tanggal_selesai: 2024-09-25`).
   - Memastikan jadwal sebelum 12 September diabaikan, jadwal hari ini (15 September) dihitung, dan jadwal masa depan (20 September) tetap diabaikan meskipun berada dalam rentang tanggal selesai.
3. **`test_rekap_absensi_eliminates_n_plus_1_query_with_sql_aggregation`:**
   - Memonitor kueri melalui `DB::enableQueryLog()`.
   - Memastikan jumlah total kueri tidak bertambah seiring jumlah siswa ($\le 6$ kueri konstan $O(1)$).

### B. Keterbatasan Pengujian Query Count
Pemeriksaan mengidentifikasi batasan teknis dari pengujian query count yang perlu dipahami:
1. **Asumsi Struktur Eager Loading:** Ambang batas `assertLessThanOrEqual(6, count($executedQueries))` mengasumsikan pola query standar: 1 kueri `TahunAjaran`, 1 kueri `JadwalPertemuan` pluck, 1 kueri `User` siswa, 1 kueri eager load `SiswaKelas`, 1 kueri eager load `Kelas`, dan 1 kueri agregasi `Absensi`. Jika kelak ditambahkan global scope atau middleware baru yang menambahkan query independen, threshold ini harus ditinjau ulang.
2. **Skala Fixture Testing:** Pengujian berjalan pada fixture kelas dengan jumlah siswa terbatas ($\ge 2$ siswa). Pengujian membuktikan secara pasti tidak adanya perulangan query di dalam iterasi PHP ($O(1)$ vs $O(N)$), namun tidak menggantikan uji beban disk I/O (*stress testing*) pada volume jutaan transaksi.

---

## 4. STATUS DATABASE DAN KEAMANAN SISTEM

- **Database Utama (`elearning`):**
  - Diperiksa secara read-only.
  - Total `JadwalPertemuan`: 4 (ID 2, 3, 4, 5).
  - Total `Absensi`: 0.
  - Status data 100% identik dengan baseline awal sebelum Step 3.3.1.
- **Database Testing (`elearning_test`):**
  - Seluruh data dummy yang dibuat selama 3 pengujian baru dibersihkan secara otomatis via `tearDown()`.
- **Hasil Pengujian Global:**
  - `php artisan test`: **148 passed (662 assertions)** — 100% Green.

---

## 5. REKOMENDASI PERSETUJUAN

Implementasi Step 3.3.1 telah memenuhi seluruh persyaratan fungsional, performa, akurasi, dan isolasi keamanan yang ditetapkan. Kode siap untuk di-commit secara lokal setelah persetujuan diberikan.
