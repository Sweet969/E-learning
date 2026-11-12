# LAPORAN AUDIT STEP 3.3 — OPTIMASI DAN UI/UX ABSENSI
## E-Learning MTs M. Hasyim Asy'ari (MH YASIN)

**Tanggal Pemeriksaan:** 11 November 2026  
**Status Audit:** Selesai (Read-Only Audit)  
**Lingkup Kerja:** Evaluasi komprehensif query rekapitulasi, potensi N+1 problem, performa database, filter mata pelajaran dan rombel kelas, keterbacaan data, serta pengalaman pengguna (UI/UX) pada modul Absensi Siswa (Admin, Guru, Siswa).  
**Basis Git:** Branch `main`, commit terakhir `52f499b` (*chore: standardize branding to MH YASIN*).  
**Lingkungan Database:** `elearning` (Database Utama - Bersih & Steril), `elearning_test` (Database Testing - 145 Test Berhasil).

---

## 1. RINGKASAN KONDISI MODUL ABSENSI SAAT INI

Modul Absensi Siswa pada E-Learning MH YASIN telah menyelesaikan fondasi arsitektur intinya pada Step 3.1 (Hak Akses, Model, Relasi, Lock Time Window) dan Step 3.2 (Generator Otomatis, Status Konfirmasi Draft/Dikonfirmasi/Dibatalkan, Idempotensi, dan Perlindungan Concurrency Locking). 

Secara fungsional:
1. **Administrator:** Memiliki kontrol penuh terhadap jadwal pertemuan KBM, konfirmasi tunggal maupun massal (*bulk*), serta pemantauan laporan rekapitulasi absensi siswa via antarmuka web, ekspor PDF (DomPDF landscape), dan ekspor Excel (Maatwebsite Excel).
2. **Guru:** Memiliki antarmuka untuk memantau daftar pertemuan KBM yang diajarnya pada tahun ajaran aktif, membuka form absensi siswa per pertemuan, menandai kehadiran (Hadir, Izin, Sakit, Alpa), memanfaatkan fitur jalan pintas *"Tandai Semua Hadir"*, dan menyimpan absensi sebelum batas waktu pertemuan berakhir.
3. **Siswa:** Memiliki antarmuka untuk memantau ringkasan statistik kehadiran semester aktif (kartu Hadir, Izin, Sakit, Alpa, dan persentase kehadiran) serta tabel riwayat presensi per pertemuan.

### Status Pengujian Fungsional
Suite pengujian otomatis saat ini mencatat **145 passed** (643 assertions). Fitur autentikasi, manajemen akademik, jadwal mengajar, alur pertemuan, dan isolasi konkurensi database berada dalam status hijau dan stabil.

### Ringkasan Evaluasi Kritis Step 3.3
Meskipun alur transaksi data berjalan dengan aman, audit mendalam pada aspek performa query dan UI/UX menemukan inefisiensi signifikan:
- **Bottleneck N+1 Query pada Rekapitulasi Admin:** `LaporanService::getRekapAbsensi()` menjalankan 4 kueri `COUNT()` terpisah di dalam loop untuk setiap siswa, memicu ratusan kueri SQL yang membebani database.
- **Inkonsistensi Status Pertemuan pada Rekap:** Rekapitulasi belum menyaring status pertemuan `dikonfirmasi`, sehingga pertemuan berstatus `draft` masa depan ikut terhitung dalam `total_pertemuan`.
- **Ketiadaan Filter Mata Pelajaran bagi Siswa:** Siswa sama sekali tidak dapat memfilter riwayat absensi berdasarkan mata pelajaran; seluruh pelajaran tercampur dalam tabel paginasi 15 baris.
- **Ketiadaan Rekapitulasi untuk Guru:** Guru hanya memiliki form absensi per pertemuan dan tidak memiliki tampilan rekap semester untuk kelas/mapel yang diampunya.
- **Kekurangan Ergonomi UI/UX:** Tombol reset filter absen pada laporan admin, pesan *empty state* yang kurang kontekstual, dan pagination siswa yang belum mempertahankan *query string*.

---

## 2. DAFTAR FILE YANG DIPERIKSA

### A. Controllers & Handlers
- [`app/Http/Controllers/Admin/LaporanController.php`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Admin/LaporanController.php) (Metode `absensi`, `exportAbsensiPdf`, `exportAbsensiExcel`)
- [`app/Http/Controllers/Admin/JadwalPertemuanController.php`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Admin/JadwalPertemuanController.php) (Metode `index`, `store`, `update`, `destroy`, `konfirmasi`, `bulkKonfirmasi`)
- [`app/Http/Controllers/Guru/AbsensiController.php`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Guru/AbsensiController.php) (Metode `index`, `isi`, `simpan`)
- [`app/Http/Controllers/Siswa/AbsensiController.php`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/AbsensiController.php) (Metode `index`)

### B. Services & Exports
- [`app/Services/LaporanService.php`](file:///r:/laragon/www/E-Learning/app/Services/LaporanService.php) (Metode `getRekapAbsensi`)
- [`app/Services/JadwalService.php`](file:///r:/laragon/www/E-Learning/app/Services/JadwalService.php) (Metode `validateConflict`, `generateFromPola`)
- [`app/Exports/AbsensiExport.php`](file:///r:/laragon/www/E-Learning/app/Exports/AbsensiExport.php)

### C. Models & Relasi
- [`app/Models/Absensi.php`](file:///r:/laragon/www/E-Learning/app/Models/Absensi.php)
- [`app/Models/JadwalPertemuan.php`](file:///r:/laragon/www/E-Learning/app/Models/JadwalPertemuan.php)
- [`app/Models/Pengajaran.php`](file:///r:/laragon/www/E-Learning/app/Models/Pengajaran.php)
- [`app/Models/SiswaKelas.php`](file:///r:/laragon/www/E-Learning/app/Models/SiswaKelas.php)
- [`app/Models/TahunAjaran.php`](file:///r:/laragon/www/E-Learning/app/Models/TahunAjaran.php)
- [`app/Models/User.php`](file:///r:/laragon/www/E-Learning/app/Models/User.php)
- [`app/Models/Kelas.php`](file:///r:/laragon/www/E-Learning/app/Models/Kelas.php)
- [`app/Models/MataPelajaran.php`](file:///r:/laragon/www/E-Learning/app/Models/MataPelajaran.php)

### D. Views & Templates
- [`resources/views/admin/laporan/absensi.blade.php`](file:///r:/laragon/www/E-Learning/resources/views/admin/laporan/absensi.blade.php)
- [`resources/views/admin/laporan/absensi-pdf.blade.php`](file:///r:/laragon/www/E-Learning/resources/views/admin/laporan/absensi-pdf.blade.php)
- [`resources/views/admin/laporan/absensi-excel.blade.php`](file:///r:/laragon/www/E-Learning/resources/views/admin/laporan/absensi-excel.blade.php)
- [`resources/views/admin/jadwal-pertemuan/index.blade.php`](file:///r:/laragon/www/E-Learning/resources/views/admin/jadwal-pertemuan/index.blade.php)
- [`resources/views/guru/absensi/index.blade.php`](file:///r:/laragon/www/E-Learning/resources/views/guru/absensi/index.blade.php)
- [`resources/views/guru/absensi/isi.blade.php`](file:///r:/laragon/www/E-Learning/resources/views/guru/absensi/isi.blade.php)
- [`resources/views/siswa/absensi/index.blade.php`](file:///r:/laragon/www/E-Learning/resources/views/siswa/absensi/index.blade.php)

### E. Routes & Migrations
- [`routes/web.php`](file:///r:/laragon/www/E-Learning/routes/web.php)
- [`database/migrations/2024_01_01_000008_create_absensi_table.php`](file:///r:/laragon/www/E-Learning/database/migrations/2024_01_01_000008_create_absensi_table.php)
- [`database/migrations/2024_01_01_000021_add_status_konfirmasi_and_constraints_to_jadwal_pertemuan_table.php`](file:///r:/laragon/www/E-Learning/database/migrations/2024_01_01_000021_add_status_konfirmasi_and_constraints_to_jadwal_pertemuan_table.php)

---

## 3. TEMUAN OPTIMASI REKAP ABSENSI

### Temuan 1: Bottleneck N+1 Query pada Rekapitulasi Admin (CRITICAL)
- **Lokasi:** [`app/Services/LaporanService.php#L65-L85`](file:///r:/laragon/www/E-Learning/app/Services/LaporanService.php#L65-L85)
- **Kondisi Saat Ini:**
  ```php
  foreach ($siswaList as $siswa) {
      $hadir = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
          ->where('siswa_id', $siswa->id)
          ->where('status', 'hadir')
          ->count();

      $izin = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
          ->where('siswa_id', $siswa->id)
          ->where('status', 'izin')
          ->count();

      $sakit = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
          ->where('siswa_id', $siswa->id)
          ->where('status', 'sakit')
          ->count();

      $alpa = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
          ->where('siswa_id', $siswa->id)
          ->where('status', 'alpa')
          ->count();
      // ...
  }
  ```
- **Bukti Masalah:** Untuk setiap siswa, sistem mengeksekusi 4 query database terpisah. Jika ada 35 siswa dalam satu kelas: $35 \times 4 = 140$ query. Jika admin memilih *"Semua Kelas"* (misal 200 siswa): $200 \times 4 = 800$ query SQL dijalankan dalam satu HTTP request!
- **Dampak:** Waktu respon sangat lambat (berpotensi mencapai *gateway timeout* pada server produksi), konsumsi CPU database melonjak tinggi saat ekspor PDF/Excel.
- **Rekomendasi:** Lakukan agregasi SQL tunggal menggunakan `GROUP BY siswa_id` dengan ekspresi kondisional:
  ```php
  $absensiStats = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
      ->selectRaw("
          siswa_id,
          SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
          SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin,
          SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit,
          SUM(CASE WHEN status = 'alpa' THEN 1 ELSE 0 END) as alpa,
          COUNT(*) as total
      ")
      ->groupBy('siswa_id')
      ->get()
      ->keyBy('siswa_id');
  ```
  Ini mereduksi beban query dari **$4N$ kueri menjadi hanya 1 kueri tunggal** ($O(1)$).
- **Risiko Regresi:** Sangat rendah. Formula hitungan tetap identik.

---

### Temuan 2: Rekapitulasi Mengikutsertakan Jadwal Pertemuan Draft & Cancelled (HIGH)
- **Lokasi:** [`app/Services/LaporanService.php#L31-L49`](file:///r:/laragon/www/E-Learning/app/Services/LaporanService.php#L31-L49)
- **Kondisi Saat Ini:**
  ```php
  $jadwalQuery = JadwalPertemuan::whereHas('pengajaran', function ($q) use ($tahunAjaranId, $kelasId, $mapelId) {
      $q->where('tahun_ajaran_id', $tahunAjaranId);
      if ($kelasId) {
          $q->where('kelas_id', $kelasId);
      }
      if ($mapelId) {
          $q->where('mata_pelajaran_id', $mapelId);
      }
  });
  // ...
  $jadwalIds = $jadwalQuery->pluck('id');
  $totalPertemuan = $jadwalIds->count();
  ```
- **Bukti Masalah:** Kueri tidak memfilter kolom `status_konfirmasi`. Jika admin melakukan generate otomatis 16 pertemuan untuk satu semester (yang berstatus `draft`), seluruh 16 pertemuan tersebut langsung masuk ke `$jadwalIds` dan membuat `$totalPertemuan` bernilai 16, padahal belum ada satupun pertemuan yang dikonfirmasi atau dilaksanakan.
- **Dampak:** Informasi `Total Pertemuan Terjadwal` pada kop laporan web, PDF, dan Excel menjadi tidak akurat dan menggelembung sebelum jadwal disahkan.
- **Rekomendasi:** Tambahkan filter status konfirmasi resmi:
  ```php
  $jadwalQuery->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI);
  ```
- **Risiko Regresi:** Rendah. Menjamin keselarasan aturan bisnis Step 3.2 bahwa hanya pertemuan dikonfirmasi yang sah secara akademik.

---

### Temuan 3: Kueri Statistik Kehadiran Siswa Tidak Efisien (MEDIUM)
- **Lokasi:** [`app/Http/Controllers/Siswa/AbsensiController.php#L59-L68`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/AbsensiController.php#L59-L68)
- **Kondisi Saat Ini:**
  ```php
  $statsQuery = fn(string $status) => Absensi::where('siswa_id', $siswa->id)
      ->where('status', $status)
      ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI))
      ->whereHas('jadwalPertemuan.pengajaran', fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
      ->count();

  $hadir = $statsQuery(Absensi::STATUS_HADIR);
  $izin  = $statsQuery(Absensi::STATUS_IZIN);
  $sakit = $statsQuery(Absensi::STATUS_SAKIT);
  $alpa  = $statsQuery(Absensi::STATUS_ALPA);
  ```
- **Bukti Masalah:** Controller menjalankan 4 kueri terpisah, masing-masing dengan 2 subquery `EXISTS` bersarang.
- **Dampak:** Eksekusi kueri berulang (redundant subquery evaluation) setiap kali siswa membuka dashboard/halaman absensi.
- **Rekomendasi:** Satukan dalam 1 kueri agregasi:
  ```php
  $statsAgg = Absensi::where('siswa_id', $siswa->id)
      ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI))
      ->whereHas('jadwalPertemuan.pengajaran', fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranAktif->id))
      ->selectRaw("
          SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
          SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin,
          SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit,
          SUM(CASE WHEN status = 'alpa' THEN 1 ELSE 0 END) as alpa
      ")
      ->first();
  ```
- **Risiko Regresi:** Tidak ada.

---

### Temuan 4: Ketiadaan Fitur Rekapitulasi Presensi bagi Guru (MEDIUM)
- **Lokasi:** [`app/Http/Controllers/Guru/AbsensiController.php`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Guru/AbsensiController.php) & [`routes/web.php`](file:///r:/laragon/www/E-Learning/routes/web.php)
- **Kondisi Saat Ini:** Modul Guru hanya memiliki rute `guru.absensi.index` (daftar per pertemuan) dan `guru.absensi.isi`. Tidak tersedia rute atau tampilan rekap kehadiran siswa per rombel kelas/mata pelajaran yang diampu guru.
- **Dampak:** Guru tidak memiliki cara mudah untuk melihat rekap kehadiran siswa (siapa yang sering alpa atau sakit) untuk keperluan bimbingan atau penilaian akhir semester tanpa meminta bantuan Admin.
- **Rekomendasi:** Tambahkan tampilan tab atau rute rekapitulasi khusus Guru (`guru.absensi.rekap`) yang memanfaatkan `LaporanService` yang telah dioptimasi, dengan pembatasan hak akses strictly pada pengajaran milik Guru yang login.
- **Risiko Regresi:** Rendah jika diimplementasikan sebagai endpoint terpisah.

---

## 4. TEMUAN FILTER MATA PELAJARAN DAN RIWAYAT SISWA

### Temuan 5: Ketiadaan Filter Mata Pelajaran pada Riwayat Siswa (HIGH)
- **Lokasi:** [`app/Http/Controllers/Siswa/AbsensiController.php#L16`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/AbsensiController.php#L16) & [`resources/views/siswa/absensi/index.blade.php`](file:///r:/laragon/www/E-Learning/resources/views/siswa/absensi/index.blade.php)
- **Kondisi Saat Ini:** Parameter `$request` pada `index(Request $request)` diabaikan sepenuhnya. Pada view `siswa/absensi/index.blade.php` sama sekali tidak ada form filter.
- **Bukti Masalah:** Seluruh mata pelajaran dicampur menjadi satu dalam daftar paginasi 15 item. Jika seorang siswa mengikuti 12 mata pelajaran dengan masing-masing 16 pertemuan (total ~192 sesi), siswa harus menelusuri belasan halaman satu per satu untuk mengecek status absensinya pada mata pelajaran tertentu (misal: Matematika).
- **Dampak:** Pengalaman pengguna (UX) siswa sangat terbatas dan menyulitkan pengecekan mandiri.
- **Rekomendasi:**
  1. Ambil daftar mata pelajaran yang dipelajari siswa di rombel kelasnya pada tahun ajaran aktif:
     ```php
     $mapelList = MataPelajaran::whereHas('pengajaran', function ($q) use ($kelas, $tahunAjaranAktif) {
         $q->where('kelas_id', $kelas->id)
           ->where('tahun_ajaran_id', $tahunAjaranAktif->id);
     })->orderBy('nama')->get();
     ```
  2. Tambahkan dropdown filter Mata Pelajaran pada view siswa dengan fitur reset filter.
  3. Filter kueri `$absensiList` berdasarkan `mata_pelajaran_id` jika parameter dipilih.
- **Risiko Regresi:** Sangat rendah, memperkaya UX tanpa mengubah aturan otorisasi.

---

### Temuan 6: Pagination Riwayat Siswa Kehilangan Filter (MEDIUM)
- **Lokasi:** [`app/Http/Controllers/Siswa/AbsensiController.php#L56`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/AbsensiController.php#L56)
- **Kondisi Saat Ini:**
  ```php
  $absensiList = Absensi::with(['jadwalPertemuan.pengajaran.mataPelajaran', 'jadwalPertemuan.pengajaran.guru'])
      // ...
      ->paginate(15);
  ```
- **Bukti Masalah:** Pemanggilan `paginate(15)` tidak disertai method `->withQueryString()`.
- **Dampak:** Ketika filter mata pelajaran ditambahkan, perpindahan ke halaman 2, 3, dst. akan menghapus parameter filter URL dan me-reset tampilan kembali ke halaman awal.
- **Rekomendasi:** Perbarui menjadi `->paginate(15)->withQueryString()`.
- **Risiko Regresi:** Tidak ada.

---

### Temuan 7: Filter Guru Menggabungkan Kelas dan Mapel dalam String Panjang (LOW)
- **Lokasi:** [`resources/views/guru/absensi/index.blade.php#L35-L42`](file:///r:/laragon/www/E-Learning/resources/views/guru/absensi/index.blade.php#L35-L42)
- **Kondisi Saat Ini:** Guru hanya memiliki 1 dropdown filter `pengajaran_id` dengan label gabungan:
  ```html
  <option value="{{ $p->id }}">
      Kelas {{ $p->kelas->jenjang }} {{ $p->kelas->tingkat }} - {{ $p->kelas->nama }} | {{ $p->mataPelajaran->nama }}
  </option>
  ```
- **Dampak:** Untuk guru yang mengajar banyak kelas (misal 6–8 rombel paralel), dropdown menjadi sangat panjang dan tidak efisien jika guru hanya ingin melihat semua jadwal mata pelajaran tertentu.
- **Rekomendasi:** Berikan pemisahan filter: filter Kelas dan filter Mata Pelajaran, atau filter tanggal terpadu.

---

### Temuan 8: Validasi Query Parameter Laporan Admin Belum Formal (LOW)
- **Lokasi:** [`app/Http/Controllers/Admin/LaporanController.php#L25-L29`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Admin/LaporanController.php#L25-L29)
- **Kondisi Saat Ini:** Parameter `kelas_id`, `mata_pelajaran_id`, `tanggal_mulai`, dan `tanggal_selesai` dibaca langsung tanpa validasi format tanggal atau integer.
- **Dampak:** Input string acak pada URL dapat menghasilkan eksepsi database atau parsing error pada `Carbon`.
- **Rekomendasi:** Tambahkan validasi ringan di awal controller:
  ```php
  $validated = $request->validate([
      'tahun_ajaran_id'   => ['nullable', 'integer', 'exists:tahun_ajaran,id'],
      'kelas_id'          => ['nullable', 'integer', 'exists:kelas,id'],
      'mata_pelajaran_id' => ['nullable', 'integer', 'exists:mata_pelajaran,id'],
      'tanggal_mulai'     => ['nullable', 'date'],
      'tanggal_selesai'   => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
  ]);
  ```
- **Risiko Regresi:** Sangat rendah.

---

## 5. TEMUAN UI/UX HALAMAN ABSENSI

### Temuan 9: Ketiadaan Tombol "Reset Filter" pada Laporan Absensi Admin (MEDIUM)
- **Lokasi:** [`resources/views/admin/laporan/absensi.blade.php#L26-L77`](file:///r:/laragon/www/E-Learning/resources/views/admin/laporan/absensi.blade.php#L26-L77)
- **Kondisi Saat Ini:** Form filter admin memiliki tombol submit biru (`<i class="bi bi-filter"></i>`), namun tidak menyediakan tombol reset filter merah seperti yang ada pada halaman `admin.jadwal.index` (`btn-outline-danger`).
- **Dampak:** Setelah memilih kelas, mapel, atau rentang tanggal, admin tidak dapat kembali ke tampilan umum tanpa harus menghapus URL parameter secara manual.
- **Rekomendasi:** Tambahkan tombol Reset Filter (`btn-outline-danger`) yang muncul secara kondisional saat ada parameter filter yang aktif.

---

### Temuan 10: Pesan Empty State Laporan Admin Menyesatkan (LOW)
- **Lokasi:** [`resources/views/admin/laporan/absensi.blade.php#L127`](file:///r:/laragon/www/E-Learning/resources/views/admin/laporan/absensi.blade.php#L127)
- **Kondisi Saat Ini:**
  ```html
  <tr>
      <td colspan="10" class="text-center py-4 text-muted">
          <i class="bi bi-file-earmark-text fs-2 d-block mb-1"></i>
          Pilih Tahun Ajaran dan klik filter untuk menampilkan data laporan.
      </td>
  </tr>
  ```
- **Bukti Masalah:** Tahun Ajaran aktif telah otomatis terpilih secara default (`$selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id)`). Jika pada tahun ajaran tersebut memang belum ada absensi atau filter kelas tertentu tidak memiliki siswa, pesan tetap mengatakan *"Pilih Tahun Ajaran dan klik filter..."*.
- **Dampak:** Admin mengira sistem mengalami error atau tidak merespons klik filter.
- **Rekomendasi:** Tampilkan pesan adaptif: jika `$selectedTahunId` sudah ada, tampilkan *"Tidak ada data presensi yang sesuai dengan kriteria filter yang dipilih."*

---

### Temuan 11: Pengurutan Riwayat Siswa Berdasarkan ID Bukan Tanggal (LOW)
- **Lokasi:** [`app/Http/Controllers/Siswa/AbsensiController.php#L55`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/AbsensiController.php#L55)
- **Kondisi Saat Ini:**
  ```php
  ->orderByDesc('jadwal_pertemuan_id')
  ```
- **Bukti Masalah:** Riwayat diurutkan berdasarkan primary key jadwal pertemuan, bukan tanggal dan jam pertemuan.
- **Dampak:** Jika terdapat pertemuan yang dibuat di luar urutan kalender (misal pertemuan susulan atau pengganti yang diinput belakangan), riwayat pertemuan siswa akan tampil melompat-lompat secara kronologis.
- **Rekomendasi:** Lakukan join atau urutkan berdasarkan relasi `jadwalPertemuan`:
  ```php
  $absensiList = Absensi::with(['jadwalPertemuan.pengajaran.mataPelajaran', 'jadwalPertemuan.pengajaran.guru'])
      ->where('siswa_id', $siswa->id)
      ->join('jadwal_pertemuan', 'absensi.jadwal_pertemuan_id', '=', 'jadwal_pertemuan.id')
      ->orderByDesc('jadwal_pertemuan.tanggal')
      ->orderByDesc('jadwal_pertemuan.jam_mulai')
      ->select('absensi.*')
      ->paginate(15)
      ->withQueryString();
  ```

---

### Temuan 12: Progress Bar Persentase Kehadiran Admin Terlalu Sempit (LOW)
- **Lokasi:** [`resources/views/admin/laporan/absensi.blade.php#L113`](file:///r:/laragon/www/E-Learning/resources/views/admin/laporan/absensi.blade.php#L113)
- **Kondisi Saat Ini:** `style="height: 6px; width: 50px;"`.
- **Dampak:** Pada monitor desktop, indikator batang 50px terlalu pendek sehingga perbedaan antara 65% dan 75% hampir tidak terlihat secara visual.
- **Rekomendasi:** Perbesar lebar progress bar menjadi `75px` atau `90px` dengan penambahan tooltip Bootstrap untuk kenyamanan visual.

---

## 6. DAFTAR MASALAH BERDASARKAN PRIORITAS

| Prioritas | Kode Temuan | Deskripsi Masalah | File Terdampak |
| :---: | :---: | :--- | :--- |
| **CRITICAL** | **T-01** | N+1 Problem: $4N$ query terpisah per siswa pada rekapitulasi absensi admin | `app/Services/LaporanService.php` |
| **HIGH** | **T-02** | Total pertemuan menghitung jadwal `draft` dan `dibatalkan` | `app/Services/LaporanService.php` |
| **HIGH** | **T-05** | Siswa sama sekali tidak memiliki filter mata pelajaran pada riwayat absensi | `app/Http/Controllers/Siswa/AbsensiController.php`, `resources/views/siswa/absensi/index.blade.php` |
| **MEDIUM** | **T-03** | 4 query berulang dengan nested subquery pada statistik kehadiran siswa | `app/Http/Controllers/Siswa/AbsensiController.php` |
| **MEDIUM** | **T-04** | Ketiadaan fitur rekapitulasi presensi semester bagi Guru | `app/Http/Controllers/Guru/AbsensiController.php`, `routes/web.php` |
| **MEDIUM** | **T-06** | Pagination riwayat siswa tidak menggunakan `withQueryString()` | `app/Http/Controllers/Siswa/AbsensiController.php` |
| **MEDIUM** | **T-09** | Ketiadaan tombol Reset Filter pada Laporan Absensi Admin | `resources/views/admin/laporan/absensi.blade.php` |
| **LOW** | **T-07** | Filter Guru belum memisahkan kelas dan mata pelajaran | `resources/views/guru/absensi/index.blade.php` |
| **LOW** | **T-08** | Validasi parameter query filter laporan admin belum formal | `app/Http/Controllers/Admin/LaporanController.php` |
| **LOW** | **T-10** | Pesan Empty State Laporan Admin tidak adaptif | `resources/views/admin/laporan/absensi.blade.php` |
| **LOW** | **T-11** | Pengurutan riwayat siswa menggunakan ID bukan kronologis tanggal | `app/Http/Controllers/Siswa/AbsensiController.php` |
| **LOW** | **T-12** | Progress bar persentase kehadiran admin terlalu sempit (50px) | `resources/views/admin/laporan/absensi.blade.php` |

---

## 7. REKOMENDASI PERBAIKAN RINCI

### A. Optimasi Kueri Agregasi SQL (Solusi T-01 & T-02)
Pada `LaporanService::getRekapAbsensi`:
1. Saring jadwal hanya yang berstatus `dikonfirmasi`:
   ```php
   $jadwalQuery->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI);
   ```
2. Jalankan agregasi bersyarat dalam 1 kueri database:
   ```php
   $absensiStats = Absensi::whereIn('jadwal_pertemuan_id', $jadwalIds)
       ->selectRaw("
           siswa_id,
           SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir,
           SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin,
           SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit,
           SUM(CASE WHEN status = 'alpa' THEN 1 ELSE 0 END) as alpa,
           COUNT(*) as total
       ")
       ->groupBy('siswa_id')
       ->get()
       ->keyBy('siswa_id');
   ```
3. Di dalam loop `$siswaList`, cukup ambil nilai dari in-memory collection:
   ```php
   $stat = $absensiStats->get($siswa->id);
   $hadir = (int) ($stat?->hadir ?? 0);
   $izin  = (int) ($stat?->izin ?? 0);
   $sakit = (int) ($stat?->sakit ?? 0);
   $alpa  = (int) ($stat?->alpa ?? 0);
   $totalTerdata = $hadir + $izin + $sakit + $alpa;
   $persen = $totalTerdata > 0 ? round(($hadir / $totalTerdata) * 100, 1) : 0;
   ```

### B. Penyediaan Filter Mata Pelajaran Siswa (Solusi T-05 & T-06)
Pada `Siswa\AbsensiController`:
1. Ambil daftar mata pelajaran dari pengajaran di rombel kelas siswa:
   ```php
   $mapelList = MataPelajaran::whereHas('pengajaran', function ($q) use ($kelas, $tahunAjaranAktif) {
       $q->where('kelas_id', $kelas->id)
         ->where('tahun_ajaran_id', $tahunAjaranAktif->id);
   })->orderBy('nama')->get();
   ```
2. Tangkap parameter filter `mata_pelajaran_id`:
   ```php
   $selectedMapelId = $request->get('mata_pelajaran_id');
   $absensiQuery = Absensi::with(['jadwalPertemuan.pengajaran.mataPelajaran', 'jadwalPertemuan.pengajaran.guru'])
       ->where('siswa_id', $siswa->id)
       ->whereHas('jadwalPertemuan', fn($q) => $q->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI))
       ->whereHas('jadwalPertemuan.pengajaran', function ($q) use ($tahunAjaranAktif, $selectedMapelId) {
           $q->where('tahun_ajaran_id', $tahunAjaranAktif->id);
           if ($selectedMapelId) {
               $q->where('mata_pelajaran_id', $selectedMapelId);
           }
       });
   ```
3. Tambahkan form filter dropdown di atas tabel `siswa.absensi.index` lengkap dengan tombol reset filter.

### C. Penyempurnaan UI/UX Laporan Admin (Solusi T-09, T-10, T-12)
1. Tambahkan tombol Reset Filter (`btn-outline-danger`) jika ada query string aktif.
2. Perbaiki empty state pesan tabel agar adaptif terhadap kueri yang sudah dijalankan.
3. Perlebar indikator progress bar menjadi `75px` untuk estetika visual yang lebih nyaman.

---

## 8. FILE YANG AKAN TERDAMPAK JIKA IMPLEMENTASI DISETUJUI

1. [`app/Services/LaporanService.php`](file:///r:/laragon/www/E-Learning/app/Services/LaporanService.php) (Agregasi SQL dan filter status konfirmasi)
2. [`app/Http/Controllers/Siswa/AbsensiController.php`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Siswa/AbsensiController.php) (Filter mapel, agregasi statistik, pagination query string)
3. [`resources/views/siswa/absensi/index.blade.php`](file:///r:/laragon/www/E-Learning/resources/views/siswa/absensi/index.blade.php) (Form filter mata pelajaran siswa)
4. [`app/Http/Controllers/Admin/LaporanController.php`](file:///r:/laragon/www/E-Learning/app/Http/Controllers/Admin/LaporanController.php) (Validasi parameter filter)
5. [`resources/views/admin/laporan/absensi.blade.php`](file:///r:/laragon/www/E-Learning/resources/views/admin/laporan/absensi.blade.php) (Tombol reset filter, empty state dinamis, progress bar)
6. [`tests/Feature/JadwalAbsensiTest.php`](file:///r:/laragon/www/E-Learning/tests/Feature/JadwalAbsensiTest.php) (Penambahan test case filter mata pelajaran siswa & efisiensi rekap)

---

## 9. RISIKO PERUBAHAN TERHADAP FITUR YANG SUDAH SELESAI

- **Risiko terhadap Fitur Step 3.1 & 3.2:** **Sangat Rendah (Near Zero)**.
  - Perubahan di Step 3.3 murni bersifat *read-only optimization* (mengganti cara membaca dan menjumlahkan data dari PHP loop menjadi SQL `GROUP BY`), penambahan filter di sisi view, serta perbaikan visual UI.
  - Tidak ada struktur tabel, migration, atau logika penulisan absensi (`simpan`) maupun locking pertemuan (`bulkKonfirmasi`) yang diubah.
- **Risiko terhadap Fitur Kuis / Tugas / Nilai:** **Nol**. Seluruh modul lain tidak bersentuhan langsung dengan logika presentasi absensi.
- **Risiko Regresi Test:** Dengan 145 feature tests yang sudah ada, setiap optimasi dapat langsung diverifikasi dengan eksekusi `php artisan test` untuk memastikan angka perhitungan tetap identik.

---

## 10. REKOMENDASI URUTAN IMPLEMENTASI DAN PENGUJIAN

Jika disetujui, implementasi Step 3.3 sebaiknya dilakukan dalam 3 tahap berurutan:

```
Tahap 1: Optimasi Query Backend
├── LaporanService::getRekapAbsensi (SQL Aggregation + Status Dikonfirmasi)
└── Siswa\AbsensiController (SQL Aggregation Statistik + withQueryString)

Tahap 2: Implementasi Filter & Kontrol
├── Siswa: Filter Mata Pelajaran & Reset Filter
└── Admin: Validasi Request & Tombol Reset Filter Laporan

Tahap 3: Penyempurnaan Visual UI/UX & Pengujian
├── Penyempurnaan Empty State & Progress Bar Admin
├── Penambahan Feature Test untuk Filter Mata Pelajaran Siswa
└── Verifikasi Total: 145+ Feature Tests PASS 100%
```

---

## 11. VERIFIKASI AKHIR STATUS GIT

Pemeriksaan status repositori lokal:

```powershell
PS R:\laragon\www\E-Learning> git status --short
?? AUDIT_STEP_3_3_OPTIMASI_UI_UX.md
```

> [!NOTE]
> Satu-satunya perubahan pada working tree adalah keberadaan file dokumentasi audit ini (`AUDIT_STEP_3_3_OPTIMASI_UI_UX.md`). Tidak ada file kode, konfigurasi, database, atau skema yang mengalami perubahan.

---

> [!IMPORTANT]
> **STATUS:** Audit READ-ONLY selesai. Seluruh kode aplikasi tetap steril. Saya berhenti di sini dan menunggu arahan serta persetujuan Anda sebelum memulai implementasi Step 3.3.
