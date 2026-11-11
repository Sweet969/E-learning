# LAPORAN IMPLEMENTASI TAHAP 2 — STEP 3.3.2
## OPTIMASI & FILTER ABSENSI SISWA MH YASIN

- **Proyek:** E-Learning MH YASIN
- **Workspace:** `R:\laragon\www\E-Learning`
- **Branch:** `main`
- **Baseline Commit:** `134ed94`
- **Status:** **SELESAI (Menunggu Review & Persetujuan untuk Tahap 3)**

---

## 1. RINGKASAN PERUBAHAN IMPLEMENTASI

Pada Tahap 2 ini, modul riwayat kehadiran Siswa telah disempurnakan dengan fitur filter mata pelajaran, agregasi statistik 1-kueri yang efisien, pengurutan kronologis presisi, dan antarmuka UI/UX yang responsif.

### A. Controller (`app/Http/Controllers/Siswa/AbsensiController.php`)
1. **Pilihan Mata Pelajaran Terbatas pada Kelas Aktif:**
   Mengambil daftar mata pelajaran hanya dari pengajaran pada rombel kelas aktif siswa di tahun ajaran aktif:
   ```php
   $mapelList = $kelas
       ? MataPelajaran::whereHas('pengajaran', function ($q) use ($tahunAjaranAktif, $kelas) {
           $q->where('tahun_ajaran_id', $tahunAjaranAktif->id)
             ->where('kelas_id', $kelas->id);
       })->orderBy('nama')->get()
       : collect();
   ```
2. **Sanitasi Parameter Filter:**
   Parameter `mata_pelajaran_id` dari query string divalidasi ketat terhadap `$mapelList`. Jika parameter dimanipulasi atau berisi ID mapel dari kelas lain, nilai akan otomatis di-reset menjadi `null` secara aman.
3. **Pengurutan Kronologis Presisi (Terbaru Terlebih Dahulu):**
   Query riwayat absensi melakukan `JOIN` dengan tabel `jadwal_pertemuan` dan `pengajaran`, lalu mengurutkan secara berurutan:
   ```php
   ->orderByDesc('jadwal_pertemuan.tanggal')
   ->orderByDesc('jadwal_pertemuan.jam_mulai')
   ->orderByDesc('absensi.id')
   ```
4. **Paginasi dengan Query String:**
   Menggunakan `paginate(15)->withQueryString()`, memastikan parameter filter `mata_pelajaran_id` tetap dipertahankan saat berpindah halaman.
5. **Agregasi Statistik Tunggal (1 Query):**
   Menggantikan 4 kueri `count()` terpisah dengan 1 kueri agregasi SQL tunggal menggunakan `selectRaw`:
   ```php
   $statsRaw = Absensi::join('jadwal_pertemuan', 'absensi.jadwal_pertemuan_id', '=', 'jadwal_pertemuan.id')
       ->join('pengajaran', 'jadwal_pertemuan.pengajaran_id', '=', 'pengajaran.id')
       ->where('absensi.siswa_id', $siswa->id)
       ->where('jadwal_pertemuan.status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
       ->where('pengajaran.tahun_ajaran_id', $tahunAjaranAktif->id)
       ->when($selectedMapelId, fn($q) => $q->where('pengajaran.mata_pelajaran_id', $selectedMapelId))
       ->selectRaw("
           SUM(CASE WHEN absensi.status = 'hadir' THEN 1 ELSE 0 END) as hadir,
           SUM(CASE WHEN absensi.status = 'izin'  THEN 1 ELSE 0 END) as izin,
           SUM(CASE WHEN absensi.status = 'sakit' THEN 1 ELSE 0 END) as sakit,
           SUM(CASE WHEN absensi.status = 'alpa'  THEN 1 ELSE 0 END) as alpa
       ")
       ->first();
   ```
6. **Preservasi Formula Persentase:**
   Formula persentase tetap menggunakan standar Step 3.3.1:
   $$\text{Total} = \text{Hadir} + \text{Izin} + \text{Sakit} + \text{Alpa}$$
   $$\text{Persentase} = \begin{cases} \text{round}\left(\left(\frac{\text{Hadir}}{\text{Total}}\right) \times 100, 1\right), & \text{jika } \text{Total} > 0 \\ 0, & \text{jika } \text{Total} = 0 \end{cases}$$

### B. View Blade (`resources/views/siswa/absensi/index.blade.php`)
1. **Card Filter Mata Pelajaran:**
   Ditempatkan di atas baris statistik dan tabel riwayat, dilengkapi dropdown pilihan mapel kelas aktif, tombol "Filter" (`btn-primary`), dan tombol "Reset" (`btn-outline-secondary`) yang otomatis muncul saat filter aktif.
2. **Keterangan Dinamis Header:**
   Subtitle header menyesuaikan status filter: `"seluruh mata pelajaran"` atau `"mata pelajaran terpilih"`.
3. **Empty State Informatif:**
   Pesan dalam tabel membedakan kondisi saat belum ada riwayat sama sekali dengan kondisi filter mata pelajaran yang belum memiliki catatan presensi.

---

## 2. VERIFIKASI KEAMANAN & INTEGRITAS

| Aspek Keamanan / Integritas | Status | Bukti Implementasi |
| :--- | :---: | :--- |
| **Pencegahan IDOR Siswa** | **AMAN** | Identitas siswa terkunci mutlak pada `Auth::user()->id`. Request parameter seperti `?siswa_id=...` diabaikan sepenuhnya. |
| **Isolasi Catatan Absensi** | **AMAN** | Kueri memfilter `where('absensi.siswa_id', $siswa->id)`, sehingga siswa tidak dapat melihat absensi siswa lain. |
| **Isolasi Tahun Ajaran Aktif** | **AMAN** | Kueri memfilter `where('pengajaran.tahun_ajaran_id', $tahunAjaranAktif->id)`, mencegah percampuran data tahun lampau. |
| **Isolasi Status Pertemuan** | **AMAN** | Hanya pertemuan dengan status `dikonfirmasi` yang dihitung dan ditampilkan (draft & dibatalkan dikecualikan). |
| **Sanitasi Parameter Filter** | **AMAN** | ID mapel diuji dengan `$mapelList->contains('id', (int) $rawMapelId)`. ID asing/invalid dinetralkan ke `null`. |

---

## 3. PENGUJIAN OTOMATIS

### A. Pengujian Baru Tahap 2 (`tests/Feature/JadwalAbsensiTest.php`)
1. `test_siswa_absensi_filter_mata_pelajaran_and_stats`
   - Memastikan filter mata pelajaran berfungsi memfilter riwayat pertemuan.
   - Memastikan metrik kartu statistik (Hadir, Izin, Sakit, Alpa, % Kehadiran) berubah mengikuti mapel terpilih.
   - Memastikan filter ID mapel invalid diabaikan secara aman.
2. `test_siswa_cannot_see_other_student_absensi`
   - Memastikan siswa kedua terdaftar secara sah di kelas dan tahun ajaran yang sama (`whereHas('siswaKelas', ...)`).
   - Memastikan siswa hanya dapat melihat catatan absensinya sendiri.
   - Memastikan upaya manipulasi parameter `?siswa_id={other_id}` tidak mengekspos data siswa lain.
3. `test_siswa_absensi_chronological_ordering`
   - Memastikan baris data diurutkan secara kronologis dari pertemuan paling baru (tanggal & jam pelaksanaan).
4. `test_siswa_absensi_pagination_and_empty_states`
   - Memastikan dropdown filter siswa tidak memuat mapel milik kelas lain.
   - Memastikan pengiriman parameter `mata_pelajaran_id` dari kelas lain via HTTP GET ditangani secara aman (`selectedMapelId` menjadi `null`).
   - Memastikan pagination mempertahankan parameter filter `mata_pelajaran_id` via `withQueryString()`.
   - Memastikan *empty state* muncul secara tepat saat mapel belum memiliki riwayat pertemuan.

### B. Hasil Eksekusi Test Suite
```bash
php artisan test tests/Feature/JadwalAbsensiTest.php
# PASS: 73 passed (410 assertions) - Duration: 4.76s

php artisan test
# PASS: 153 passed (739 assertions)
```

---

## 4. INTEGRITAS DATABASE UTAMA & WORKING TREE

- **Database Utama (`elearning`):** **100% Steril.**
  - `JadwalPertemuan` status dikonfirmasi: `4`
  - `Absensi`: `0`
- **Git Diff Check (`git diff --check`):** Bersih tanpa error atau whitespace issues.
- **Git Status:** Tidak ada staging, tidak ada commit, tidak ada push.
