# LAPORAN AUDIT TEKNIS STEP 3.3.2 (REVISI LENGKAP)
## E-Learning MTs M. Hasyim Asy'ari (MH YASIN)

**Tanggal Pemeriksaan:** 11 November 2026
**Status Audit:** Selesai (Read-Only Audit — Siap Implementasi Setelah Disetujui)
**Lingkup Pemeriksaan:**
1. Filter mata pelajaran dan riwayat presensi Siswa (eager loading, pagination query string, scopic authorization).
2. Halaman baru Rekapitulasi Absensi Guru (arsitektur data, filter bertingkat kelas/mapel/semester, isolasi ketat pengajaran).
3. Analisis keamanan & pencegahan IDOR (Insecure Direct Object Reference) untuk Guru & Siswa.
4. Penentuan tahun ajaran default cerdas berbasis riwayat pengajaran riil Guru.
5. Analisis performa database, indexing, dan rancangan UI/UX antarmuka.
**Basis Git:** Branch `main`, commit baseline `134ed94` (*perf: optimize admin attendance recap*).
**Lingkungan Database:** `elearning` (Database Utama - Steril, 4 Pertemuan, 0 Absensi), `elearning_test` (Database Testing - 148 Test Passed).

---

## 1. RINGKASAN KONDISI IMPLEMENTASI SAAT INI

Pada Step 3.3.1 sebelumnya, mesin kalkulasi `LaporanService::getRekapAbsensi()` telah dioptimasi dengan kueri agregasi SQL tunggal, menyaring hanya pertemuan `dikonfirmasi`, mencegah perhitungan KBM masa depan (`tanggal <= today`), dan mengunci batas tanggal semester secara ketat.

Namun, audit mendalam terhadap antarmuka Siswa dan Guru saat ini menemukan:
1. **Siswa:**
   - Controller [`app/Http/Controllers/Siswa/AbsensiController.php:16-56`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/AbsensiController.php#L16-L56) menginjeksi `Request $request`, namun sama sekali **tidak menggunakan** parameter request tersebut.
   - Tidak ada filter mata pelajaran; seluruh mata pelajaran dalam semester aktif tercampur dalam paginasi 15 baris per halaman.
   - Paginasi memanggil `->paginate(15)` **tanpa** `->withQueryString()`.
   - Pengurutan riwayat menggunakan `->orderByDesc('jadwal_pertemuan_id')`, bukan pengurutan kronologis tanggal dan jam KBM.
   - Kueri statistik kehadiran siswa menjalankan 4 kueri `COUNT()` terpisah dengan relasi bersarang (`whereHas`).
2. **Guru:**
   - Guru **belum memiliki antarmuka rekapitulasi semesteran**. Guru saat ini hanya memiliki menu *Absensi Siswa* ([`app/Http/Controllers/Guru/AbsensiController.php:22-71`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Guru/AbsensiController.php#L22-L71)) yang berfungsi untuk input data absensi per pertemuan.
   - Guru tidak memiliki cara untuk memantau ringkasan total hadir, izin, sakit, alpa, dan persentase kehadiran masing-masing siswa yang diajarnya dalam satu semester.
   - Menu navigasi sidebar Guru ([`resources/views/layouts/_sidebar-guru.blade.php:18-22`](file:///r:/laragon/www/E-Learning/resources/views/layouts/_sidebar-guru.blade.php#L18-L22)) belum menyediakan menu *Rekap Absensi*.

---

## 2. DAFTAR FILE RELEVAN BESERTA TANGGUNG JAWABNYA

| File | Tipe | Peran & Tanggung Jawab Saat Ini | Rencana Perubahan Step 3.3.2 |
| :--- | :---: | :--- | :--- |
| `app/Services/LaporanService.php` | Service | Menyediakan agregasi laporan absensi. | Menambahkan parameter opsional `?int $pengajaranId = null` dan `?int $guruId = null` untuk menjamin isolasi data pengajaran Guru tanpa mengubah rekap Admin. |
| `app/Http/Controllers/Siswa/AbsensiController.php` | Controller | Menampilkan riwayat absensi dan statistik siswa. | Menerima filter `mata_pelajaran_id`, validasi hak mapel, agregasi statistik 1 query, urutan kronologis, dan `withQueryString()`. |
| `resources/views/siswa/absensi/index.blade.php` | View | Menampilkan kartu statistik dan tabel riwayat presensi siswa. | Menambahkan kartu filter dropdown Mata Pelajaran dan tombol Reset Filter, empty state kontekstual. |
| `routes/web.php` | Route | Pendaftaran route aplikasi web. | Mendaftarkan route baru `guru.absensi.rekap` (`GET /guru/absensi/rekap`). |
| `app/Http/Controllers/Guru/AbsensiController.php` | Controller | Menampilkan daftar jadwal KBM dan form input absensi guru. | Menambahkan method `rekap(Request $request, LaporanService $laporanService)` dengan penentuan default TA cerdas dan proteksi IDOR. |
| `resources/views/guru/absensi/rekap.blade.php` | View | *(Belum ada)* | Halaman baru read-only rekapitulasi kehadiran per siswa bagi Guru dengan filter kelas, mapel, dan tahun ajaran. |
| `resources/views/layouts/_sidebar-guru.blade.php` | Layout View | Navigasi sidebar peran Guru. | Menambahkan item menu *Rekap Absensi* tepat di bawah menu *Absensi Siswa*. |
| `tests/Feature/JadwalAbsensiTest.php` | Test Suite | Pengujian modul jadwal dan absensi. | Penambahan pengujian komprehensif Step 3.3.2 (isolasi pengajaran Guru A vs B, IDOR, filter Siswa, pagination). |

---

## 3. AUDIT & ALUR FITUR ABSENSI SISWA

### A. Kondisi Aktual
Pada [`app/Http/Controllers/Siswa/AbsensiController.php:51-56`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/AbsensiController.php#L51-L56):
```php
$absensiList = Absensi::with(['jadwalPertemuan.pengajaran.mataPelajaran', 'jadwalPertemuan.pengajaran.guru'])
    ->where('siswa_id', $siswa->id)
    ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI))
    ->whereHas('jadwalPertemuan.pengajaran', fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
    ->orderByDesc('jadwal_pertemuan_id')
    ->paginate(15);
```

### B. Temuan & Evaluasi
1. **Ketiadaan Filter Mata Pelajaran:** Siswa tidak memiliki opsi untuk menyaring catatan absensi per mapel.
2. **Hilangnya Parameter Paginasi:** Karena tidak ada `->withQueryString()`, jika filter diterapkan, berpindah ke halaman 2 akan menghilangkan parameter filter.
3. **Pengurutan Non-Kronologis:** `orderByDesc('jadwal_pertemuan_id')` mengurutkan berdasarkan ID primary key, bukan berdasarkan waktu pelaksanaan KBM riil (`tanggal` dan `jam_mulai`).
4. **4 Kueri Statistik Terpisah:** Baris 59–68 menjalankan 4 kali kueri `COUNT()` terpisah dengan relasi bertingkat (`whereHas`).

### C. Rancangan Implementasi Siswa
1. **Daftar Mata Pelajaran Sah Kelas Aktif:**
   Mengambil mata pelajaran yang sah diajarkan pada rombel kelas aktif siswa:
   ```php
   $mapelList = MataPelajaran::whereHas('pengajaran', function ($q) use ($kelas, $tahunAjaranAktif) {
       $q->where('kelas_id', $kelas->id)
         ->where('tahun_ajaran_id', $tahunAjaranAktif->id);
   })->orderBy('nama')->get();
   ```
2. **Penyaringan & Pengurutan Kronologis:**
   ```php
   $selectedMapelId = $request->get('mata_pelajaran_id');
   $isValidMapel = $selectedMapelId && $mapelList->contains('id', (int) $selectedMapelId);

   $absensiQuery = Absensi::with(['jadwalPertemuan.pengajaran.mataPelajaran', 'jadwalPertemuan.pengajaran.guru'])
       ->where('siswa_id', $siswa->id)
       ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI))
       ->whereHas('jadwalPertemuan.pengajaran', function ($q) use ($tahunAjaranAktif, $isValidMapel, $selectedMapelId) {
           $q->where('tahun_ajaran_id', $tahunAjaranAktif->id);
           if ($isValidMapel) {
               $q->where('mata_pelajaran_id', (int) $selectedMapelId);
           }
       });

   $absensiList = $absensiQuery->join('jadwal_pertemuan', 'absensi.jadwal_pertemuan_id', '=', 'jadwal_pertemuan.id')
       ->select('absensi.*')
       ->orderBy('jadwal_pertemuan.tanggal', 'desc')
       ->orderBy('jadwal_pertemuan.jam_mulai', 'desc')
       ->paginate(15)
       ->withQueryString();
   ```
3. **Konsolidasi Statistik Menjadi 1 Kueri Agregasi:**
   Menggantikan 4 kueri terpisah menjadi 1 kueri `selectRaw("SUM(...)")` yang responsif terhadap filter mapel terpilih.

---

## 4. AUDIT & REKAYASA ISOLASI DATA REKAP GURU

### A. Analisis Risiko Kritis: Batasan `LaporanService::getRekapAbsensi()`
Pemeriksaan pada [`app/Services/LaporanService.php:31-39`](file:///r:/laragon/www/E-Learning/app/Services/LaporanService.php#L31-L39):
```php
$jadwalQuery = JadwalPertemuan::where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
    ->whereDate('tanggal', '<=', $today)
    ->whereHas('pengajaran', function ($q) use ($tahunAjaranId, $kelasId, $mapelId) {
        $q->where('tahun_ajaran_id', $tahunAjaranId);
        if ($kelasId) {
            $q->where('kelas_id', $kelasId);
        }
        if ($mapelId) {
            $q->where('mata_pelajaran_id', $mapelId);
        }
    });
```

**Temuan Struktur Database:**
Pada file migration [`database/migrations/2024_01_01_000004_create_pengajaran_table.php:19`](file:///r:/laragon/www/E-Learning/database/migrations/2024_01_01_000004_create_pengajaran_table.php#L19):
```php
$table->unique(['tahun_ajaran_id', 'kelas_id', 'guru_id', 'mata_pelajaran_id'], 'pengajaran_unique');
```
Kunci unik tabel `pengajaran` mengikutsertakan kolom `guru_id`. Ini membuktikan bahwa skema database **memungkinkan lebih dari satu Guru mengajar mata pelajaran yang sama pada kelas dan tahun ajaran yang sama** (misal: team-teaching, guru pengganti, atau pergantian semester).

**Identifikasi Bahaya Kebocoran Data (Data Mixing):**
Jika rekap Guru hanya memanggil `getRekapAbsensi($taId, $kelasId, $mapelId)` tanpa menyaring `pengajaran_id` / `guru_id`:
- Jadwal pertemuan dan rekaman absensi yang dibuat oleh Guru B akan ikut terjaring ke dalam rekapitulasi Guru A.
- Total pertemuan dan data kehadiran siswa akan tercampur, melanggar prinsip *least privilege* dan isolasi data.

### B. Solusi Arsitektural: Parameter Opsional pada `LaporanService`
Memperluas method `LaporanService::getRekapAbsensi()` dengan parameter opsional yang backward-compatible:
```php
public function getRekapAbsensi(
    int $tahunAjaranId,
    ?int $kelasId = null,
    ?int $mapelId = null,
    ?string $tanggalMulai = null,
    ?string $tanggalSelesai = null,
    ?int $pengajaranId = null,
    ?int $guruId = null
): array
```
Pada bagian `$jadwalQuery`:
```php
$jadwalQuery->whereHas('pengajaran', function ($q) use ($tahunAjaranId, $kelasId, $mapelId, $pengajaranId, $guruId) {
    $q->where('tahun_ajaran_id', $tahunAjaranId);
    if ($kelasId) {
        $q->where('kelas_id', $kelasId);
    }
    if ($mapelId) {
        $q->where('mata_pelajaran_id', $mapelId);
    }
    if ($pengajaranId) {
        $q->where('id', $pengajaranId);
    }
    if ($guruId) {
        $q->where('guru_id', $guruId);
    }
});
```

**Dampak Positif:**
1. **Rekap Admin (Step 3.3.1):** Parameter `$pengajaranId` dan `$guruId` bernilai `null` secara default. Perilaku rekapitulasi sekolah Admin tidak mengalami perubahan sedikit pun (100% aman).
2. **Rekap Guru (Step 3.3.2):** Parameter `$pengajaranId` dan `$guruId` diteruskan secara ketat, menjamin pertemuan milik guru lain **tidak dapat bocor**.

### C. Penentuan Tahun Ajaran Default Cerdas
Sesuai instruksi audit:
- Tahun ajaran aktif **hanya** menjadi default jika Guru memiliki pengajaran pada tahun tersebut.
- Jika Guru tidak memiliki pengajaran di tahun ajaran aktif, sistem menggunakan tahun ajaran terakhir di mana Guru tersebut memiliki data pengajaran.

**Implementasi Logika di Controller:**
```php
$taAktif = TahunAjaran::where('is_aktif', true)->first();

$guruHasTeachingInActiveTA = $taAktif && Pengajaran::where('guru_id', $guru->id)
    ->where('tahun_ajaran_id', $taAktif->id)
    ->exists();

if ($guruHasTeachingInActiveTA) {
    $defaultTahunId = $taAktif->id;
} else {
    $defaultTahunId = TahunAjaran::whereHas('pengajaran', fn($q) => $q->where('guru_id', $guru->id))
        ->orderByDesc('id')
        ->value('id');
}
```
Jika `$defaultTahunId === null`, berarti guru tersebut belum pernah memiliki jadwal mengajar sama sekali. Halaman akan menampilkan *empty state* yang informatif.

### D. Formula Persentase Kehadiran
Formula dari Step 3.3.1 dipertahankan secara utuh:
$$\text{Total Terdata} = \text{Hadir} + \text{Izin} + \text{Sakit} + \text{Alpa}$$
$$\text{Persentase} = \begin{cases} \text{round}\left(\left(\frac{\text{Hadir}}{\text{Total Terdata}}\right) \times 100, 1\right), & \text{jika } \text{Total Terdata} > 0 \\ 0, & \text{jika } \text{Total Terdata} = 0 \end{cases}$$
Penyebut tetap menggunakan $\text{Total Terdata}$ (pertemuan yang telah diisi absensinya oleh Guru) dan **bukan** total seluruh pertemuan terjadwal.

---

## 5. ANALISIS KEAMANAN, OTORISASI & PENCEGAHAN IDOR

| Skenario | Vektor Ancaman | Solusi & Mekanisme Pengamanan |
| :--- | :--- | :--- |
| **IDOR Pengajaran Guru** | Guru A memanipulasi parameter URL `?pengajaran_id=999` (milik Guru B) atau mengubah `kelas_id` dan `mata_pelajaran_id` ke pengajaran Guru B. | **Validasi Kepemilikan Mutlak:**<br>Controller memeriksa:<br>`$pengajaran = Pengajaran::where('guru_id', $guru->id)->where('id', $selectedPengajaranId)->first();`<br>Jika null, controller melempar `abort(403, 'Anda tidak memiliki hak akses untuk melihat rekapitulasi pengajaran ini.')`. |
| **IDOR Siswa** | Siswa memanipulasi URL untuk melihat absensi siswa lain. | Identitas terkunci pada `Auth::id()`. Tidak ada parameter `siswa_id` yang diterima dari request. |
| **Tampering Mapel Siswa** | Siswa memfilter mapel kelas lain. | ID mapel difilter terhadap `$mapelList` yang terdaftar di kelas aktif siswa. Jika tidak cocok, parameter diabaikan. |
| **Integritas Wewenang Admin** | Guru mencoba menambah/mengedit jadwal pertemuan via halaman rekap. | Halaman rekap murni read-only (hanya `GET`). Seluruh fungsi CUD jadwal tetap terkunci di Admin. |

---

## 6. ANALISIS PERFORMA QUERY & BEBAN DATA

### A. Kompleksitas Query SQL vs Volume Data
- **Jumlah Kueri SQL:** Bersifat konstan $O(1)$. Untuk menampilkan rekapitulasi satu kelas, sistem mengeksekusi maksimal 6 kueri SQL tetap tanpa perulangan kueri di dalam loop siswa:
  1. `TahunAjaran::find` (1 kueri)
  2. `JadwalPertemuan::pluck` (1 kueri)
  3. `User::siswa` (1 kueri)
  4. Eager load `siswaKelas` (1 kueri)
  5. Eager load `kelas` (1 kueri)
  6. Agregasi `Absensi` tunggal via `GROUP BY siswa_id` (1 kueri)
- **Volume Data & Pemrosesan:**
  Pemrosesan memori PHP, hydrasi model Eloquent, dan transfer data jaringan tetap berskala $O(N)$ proporsional terhadap jumlah siswa ($N$) dan rekaman absensi ($M$). Namun, dengan menghilangkan $4N$ round-trip database individual, waktu respon halaman terpangkas secara drastis menjadi hitungan milidetik.

### B. Evaluasi Indeks Empiris (EXPLAIN)
Berdasarkan pengujian `EXPLAIN` aktual pada database `elearning_test`:
- MySQL Optimizer memilih indeks `absensi_siswa_id_foreign` pada kolom `siswa_id` dengan akses `type: index` dan `Extra: Using where`.
- Karena indeks selaras dengan klausa `GROUP BY siswa_id`, MySQL **tidak memerlukan temporary table ataupun filesort** (`Using temporary; Using filesort` tidak muncul).

---

## 7. RANCANGAN UI/UX

### A. Siswa — Riwayat Absensi
1. **Komponen Filter:**
   - Card filter sederhana berisi: Dropdown "Semua Mata Pelajaran" (menampilkan daftar mapel kelas aktif siswa), tombol "Filter" (`btn-primary`), dan tombol "Reset" (`btn-outline-danger`).
2. **Statistik:**
   - 5 Kartu metrik: Hadir (hijau), Izin (biru), Sakit (kuning), Alpa (merah), dan Tingkat Kehadiran (% progress). Jika filter mapel aktif, statistik menampilkan data mapel tersebut.
3. **Tabel Riwayat & Paginasi:**
   - Kolom: No, Hari/Tanggal & Jam KBM, Pertemuan Ke-X, Mata Pelajaran, Guru Pengampu, Status (Badge), Keterangan.
   - Paginasi memuat `withQueryString()`.

### B. Guru — Rekap Absensi
1. **Posisi Menu Sidebar Guru:**
   Pada file [`resources/views/layouts/_sidebar-guru.blade.php`](file:///r:/laragon/www/E-Learning/resources/views/layouts/_sidebar-guru.blade.php), menu ditempatkan **tepat di bawah** menu *Absensi Siswa*:
   ```blade
   <li class="nav-item">
       <a class="nav-link {{ request()->routeIs('guru.absensi.index', 'guru.absensi.isi') ? 'active' : '' }}" href="{{ route('guru.absensi.index') }}">
           <i class="bi bi-card-checklist"></i> Absensi Siswa
       </a>
   </li>
   <li class="nav-item">
       <a class="nav-link {{ request()->routeIs('guru.absensi.rekap') ? 'active' : '' }}" href="{{ route('guru.absensi.rekap') }}">
           <i class="bi bi-file-earmark-spreadsheet"></i> Rekap Absensi
       </a>
   </li>
   ```
2. **Antarmuka Rekapitulasi:**
   - Card Filter:
     - Dropdown Tahun Ajaran (dengan default cerdas).
     - Dropdown Rombel Kelas (hanya kelas yang diajar Guru).
     - Dropdown Mata Pelajaran (hanya mapel yang diajar Guru pada kelas tersebut).
     - Tombol Filter & Reset.
   - Kartu Metrik: Total Siswa Terdata, Total Pertemuan Dihitung, Rata-rata Kehadiran Kelas.
   - Tabel Rekapitulasi: No, NIS, Nama Siswa, Hadir, Izin, Sakit, Alpa, Total Terdata, % Kehadiran (dengan progress bar).
   - Sifat: Murni read-only tanpa form input presensi.

---

## 8. RANCANGAN SKENARIO PENGUJIAN STEP 3.3.2

Pengujian otomatis wajib mencakup skenario isolasi ketat berikut pada `tests/Feature/JadwalAbsensiTest.php`:

1. **Skenario Isolasi Guru A vs Guru B (Same Class & Same Subject):**
   - Guru A dan Guru B mengajar mata pelajaran yang sama di kelas yang sama (dua record `Pengajaran` berbeda).
   - Guru A memiliki pertemuan KBM A1 (status confirmed, hadir: Siswa 1).
   - Guru B memiliki pertemuan KBM B1 (status confirmed, izin: Siswa 1).
   - **Verifikasi 1:** Guru A mengakses rekap $\rightarrow$ hanya melihat total pertemuan = 1 (A1), hadir = 1, izin = 0. Pertemuan B1 milik Guru B tidak terhitung.
   - **Verifikasi 2:** Guru B mengakses rekap $\rightarrow$ hanya melihat total pertemuan = 1 (B1), hadir = 0, izin = 1. Pertemuan A1 milik Guru A tidak terhitung.
2. **Skenario Pencegahan IDOR:**
   - Guru A mencoba mengakses rekap Pengajaran B milik Guru B melalui manipulasi parameter URL `?pengajaran_id={id_pengajaran_b}`.
   - **Verifikasi:** Sistem melempar `HTTP 403 Forbidden`.
3. **Skenario Penentuan Default Tahun Ajaran:**
   - Guru tidak memiliki pengajaran pada tahun ajaran aktif, namun memiliki pengajaran pada tahun ajaran lampau.
   - **Verifikasi:** Halaman rekapitulasi Guru otomatis memilih tahun ajaran lampau tersebut sebagai default.
4. **Skenario Filter & Pagination Siswa:**
   - Siswa memfilter berdasarkan mapel tertentu $\rightarrow$ tabel hanya memuat baris mapel tersebut.
   - Berpindah ke halaman pagination 2 $\rightarrow$ parameter `mata_pelajaran_id` tetap dipertahankan pada link pagination.
   - Siswa mencoba mengirim `mata_pelajaran_id` milik kelas lain $\rightarrow$ filter diabaikan secara aman.

---

## 9. REKOMENDASI TAHAPAN IMPLEMENTASI

```
Tahap 1: Penyempurnaan Backend & Service
├── Perluas LaporanService::getRekapAbsensi() dengan ?int $pengajaranId & ?int $guruId
└── Verifikasi bahwa test suite Admin Step 3.3.1 tetap pass 100% tanpa regresi

Tahap 2: Implementasi Fitur Absensi Siswa
├── Update Siswa\AbsensiController (Filter Mapel, Statistik 1-Kueri, Sorting Kronologis, withQueryString)
└── Update views/siswa/absensi/index.blade.php (Card Filter Mapel & Empty State)

Tahap 3: Implementasi Fitur Rekap Absensi Guru
├── Daftarkan Route guru.absensi.rekap di routes/web.php
├── Tambahkan Method rekap() di Guru\AbsensiController (Default TA Cerdas & Proteksi IDOR)
├── Buat View resources/views/guru/absensi/rekap.blade.php
└── Update resources/views/layouts/_sidebar-guru.blade.php (Menu Rekap di bawah Absensi Siswa)

Tahap 4: Pengujian & Verifikasi Menyeluruh
├── Implementasikan test suite isolasi Guru A vs B, IDOR, dan Filter Siswa
├── Jalankan php artisan test (Memastikan seluruh 150+ test PASS)
└── Verifikasi database utama tetap steril
```

---

> [!IMPORTANT]
> **KESIMPULAN AKHIR:**
> Audit revisi Step 3.3.2 telah selesai. Rancangan pengamanan isolasi data pengajaran, penentuan default tahun ajaran cerdas, klarifikasi performa query count vs volume data, serta proteksi IDOR telah dirumuskan secara tuntas dan aman.
>
> Tidak ada file kode yang diubah pada audit ini. Saya berhenti di sini dan siap menunggu persetujuan Anda untuk memulai implementasi Step 3.3.2.
