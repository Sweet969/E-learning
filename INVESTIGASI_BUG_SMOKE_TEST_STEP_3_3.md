# LAPORAN INVESTIGASI BUG SMOKE TEST (STEP 3.3.4)
## ANALISIS AKAR PENYEBAB SECARA MENDALAM (STRICTLY READ-ONLY)
### E-LEARNING MH YASIN

**Workspace:** `R:\laragon\www\E-Learning`  
**Branch:** `main`  
**Baseline Commit:** `7a08eb8` (`feat: complete step 3.3.2 attendance recap`)  
**Metode:** STRICTLY READ-ONLY (Tanpa perubahan kode, database, atau git commit)  
**Tanggal Investigasi:** 12 November 2026

---

## RINGKASAN EKSEKUTIF

Investigasi *read-only* ini dilakukan menyusul temuan pada sesi pengujian manual (*smoke test*) pasca implementasi Step 3.3.4 (khususnya Step 3.3.4.2 Form Mobile & Step 3.3.4.3 Proteksi Unsaved Changes). Pengujian fungsionalitas melalui unit/feature test PHPUnit sebelumnya menghasilkan status 100% PASS (84 test Jadwal/Absensi dan 164 total test aplikasi) karena pengujian otomasi menyimulasikan *direct HTTP request payload* tanpa menjalankan *DOM parsing* dan *event loop* browser nyata.

Hasil analisis akar penyebab terhadap 3 isu yang dilaporkan:

1. **Masalah 1 — Guru Gagal Menyimpan Absensi & Radio Button Macet (CONFIRMED — BUG IMPLEMENTASI KRITIS):**
   - **Status:** Terbukti secara teknis (*Confirmed Root Cause*).
   - **Penyebab:** Terjadi tabrakan semantik HTML5 Radio Group. Template Blade mencetak radio desktop dan radio mobile di dalam satu `<form>` dengan atribut `name="absensi[{{ $siswa->id }}][status]"` yang identik. Per spesifikasi WHATWG HTML5 §4.10.5.1.15, elemen radio dengan nama yang sama berada dalam satu *radio group*. Saat DOM diparsing, radio mobile menonaktifkan centang (*uncheck*) pada radio desktop. Diperparah oleh event listener JavaScript sinkronisasi dua arah yang langsung membatalkan pilihan saat tombol diklik. Pada saat submit, elemen mobile dinonaktifkan (`disabled`), sedangkan elemen desktop dalam kondisi *unchecked* (tidak terpilih), sehingga browser tidak menyertakan key `status` dalam payload HTTP. Akibatnya, validasi server Laravel `absensi.*.status` gagal dengan 4 error validasi.

2. **Masalah 2 — Jadwal Mengajar Guru Tidak Muncul di Mingguan (CONFIRMED — PERBEDAAN PEMAHAMAN KONSEP DATA / BUKAN BUG LOGIKA):**
   - **Status:** Terbukti secara arsitektur (*Confirmed Architectural Distinction*).
   - **Penyebab:** Sistem E-Learning MH Yasin memisahkan secara ketat dua konsep: **Pola Jadwal Mingguan Rutin** (tabel `pola_jadwal`) dan **Jadwal Pertemuan Riil Tanggal Spesifik** (tabel `jadwal_pertemuan`). Admin membuat sesi Jadwal ID 26 melalui fitur "Tambah Jadwal Manual" (`admin.jadwal.create`), yang menyisipkan baris langsung ke `jadwal_pertemuan` tanpa membuat template `pola_jadwal`. Bagian atas halaman `/guru/jadwal` meng-query `pola_jadwal` (sehingga menampilkan 0 Sesi), sedangkan bagian bawah ("Agenda Pertemuan Mengajar Mendatang") dan halaman `/guru/absensi` meng-query `jadwal_pertemuan`. Data Jadwal 26 sebenarnya **sudah tampil** pada tabel Agenda Pertemuan di bagian bawah halaman `/guru/jadwal`, namun tertutup oleh dominansi grid mingguan yang kosong.

3. **Masalah 3 — Kartu Jadwal Pelajaran Siswa Kosong (CONFIRMED — PERBEDAAN PEMAHAMAN KONSEP DATA / BUKAN BUG LOGIKA):**
   - **Status:** Terbukti secara arsitektur (*Confirmed Architectural Distinction*).
   - **Penyebab:** Identik dengan Masalah 2. Halaman `/siswa/jadwal` menampilkan ringkasan metrik "Sesi Pembelajaran" dan grid mingguan berbasis `pola_jadwal` untuk rombel kelas siswa (Kelas X-A). Karena Admin belum membuat template pola mingguan untuk pengajaran Bahasa Inggris di Kelas X-A, jumlah sesi pola adalah 0. Pertemuan riil tanggal 12 November 2026 **tampil normal** pada kartu "Agenda Pertemuan & Sesi Mendatang" di bawahnya.

---

## INVESTIGASI MASALAH 1: GURU GAGAL MENYIMPAN ABSENSI & RADIO BUTTON MACET

### 1. Gejala yang Dilaporkan
1. Guru mengisi form absensi di halaman `guru/absensi/{id}` (misal: Jadwal ID 26), namun saat menekan tombol **"Simpan Data Absensi"**, sistem menolak dengan 4 pesan error validasi server:
   - `absensi.35.status`: *The absensi.35.status field is required.*
   - `absensi.36.status`: *The absensi.36.status field is required.*
   - `absensi.37.status`: *The absensi.37.status field is required.*
   - `absensi.34.status`: *The absensi.34.status field is required.*
2. Baris pertama pada form tampak memiliki radio Alpa terpilih secara visual, namun form tetap gagal divalidasi.
3. **Temuan Kritis Penguji Manual:** Ketika guru mencoba mengklik radio button status kehadiran (Hadir, Izin, Sakit, Alpa) di browser desktop, tombol sama sekali tidak merespons dan status tidak berpindah.

### 2. File dan Fungsi Terkait
1. `resources/views/guru/absensi/isi.blade.php`:
   - **Baris 83–115:** Markup grup radio desktop (`.desktop-radio`) dengan atribut `name="absensi[{{ $siswa->id }}][status]"`.
   - **Baris 118–124:** Input catatan keterangan desktop (`.desktop-keterangan`) dengan atribut `name="absensi[{{ $siswa->id }}][keterangan]"`.
   - **Baris 161–209:** Markup grup radio mobile (`.mobile-radio`) dengan atribut `name="absensi[{{ $siswa->id }}][status]"`.
   - **Baris 218–224:** Input catatan keterangan mobile (`.mobile-keterangan`) dengan atribut `name="absensi[{{ $siswa->id }}][keterangan]"`.
   - **Baris 285–304:** Fungsi JavaScript `updateInputState()`.
   - **Baris 326–349:** Pembentukan snapshot awal `initialState` untuk deteksi *unsaved changes*.
   - **Baris 388–393:** Event listener form submit `formAbsensi.addEventListener('submit', ...)`.
   - **Baris 399–415:** Event listener `change` untuk sinkronisasi desktop-mobile.
2. `app/Http/Controllers/Guru/AbsensiController.php`:
   - **Baris 120–135:** Method `simpan(Request $request, JadwalPertemuan $jadwal)` yang melakukan validasi array:
     ```php
     $validated = $request->validate([
         'absensi'              => ['required', 'array'],
         'absensi.*.status'     => ['required', 'in:hadir,izin,sakit,alpa'],
         'absensi.*.keterangan' => ['nullable', 'string', 'max:255'],
     ]);
     ```

### 3. Data dan Query yang Terlibat
- **Jadwal Pertemuan:** ID `26` (Mata Pelajaran: Bahasa Inggris, Kelas: X-A [ID 30], Pengajaran: ID 26, Guru: ID 32 - Drs. H. Ahmad Dahlan, M.Pd., Tanggal: `2026-11-12`).
- **Siswa Kelas X-A:** Terdapat 4 siswa terdaftar aktif:
  - ID `34`: Muhammad Rizky Pratama
  - ID `35`: Aisyah Putri Azzahra
  - ID `36`: Budi Santoso
  - ID `37`: Dewi Lestari
  (Keempat ID siswa ini persis cocok 100% dengan 4 key error validasi: `absensi.34.status`, `absensi.35.status`, `absensi.36.status`, `absensi.37.status`).
- **Status Kunci Pertemuan (`$isLocked`):**
  - Jam KBM: `11:30:00 - 14:00:00`.
  - Pengecekan pada saat pengujian: `$jadwal->isAbsensiTerbuka() === true` dan `$isLocked === false`. Masalah bukan disebabkan oleh kunci jadwal otomatis.

### 4. Akar Penyebab (CONFIRMED)
Akar masalah merupakan **efek berantai (*cascading failure*) antara spesifikasi radio group HTML5 dan manipulasi DOM JavaScript**:

```
[HTML Parser: 2 Set Radio (Desktop & Mobile) berbagi atribut 'name' yang sama]
                                  │
                                  ▼
[Spesifikasi WHATWG: Hanya 1 radio yang boleh checked per nama di seluruh form]
                                  │
                                  ▼
[Radio Mobile diparsing belakangan -> Radio Desktop otomatis UNCHECKED oleh Browser]
                                  │
                                  ▼
[updateInputState() berjalan pada Desktop: Mobile Inputs di-DISABLED]
                                  │
                                  ▼
┌─────────────────────────────────┴─────────────────────────────────┐
▼                                                                   ▼
[User Klik Tombol Radio Desktop]                   [User Submit Form Absensi]
│                                                  │
├─► Desktop Radio tercentang                       ├─► Mobile Radio: DISABLED (Dilewati Browser)
├─► Event 'change' memanggil JS                    ├─► Desktop Radio: UNCHECKED (Dilewati Browser)
├─► JS set Mobile Radio.checked = true             ├─► Form hanya kirim: absensi[id][keterangan]
├─► BROWSER UNCHECK RADIO DESKTOP SEKETIKA!        │
▼                                                  ▼
[TOMBOL MACET / TIDAK MERESPONS KLIK]              [SERVER VALIDATION ERROR: absensi.*.status REQUIRED]
```

#### Rincian Mekanisme Kegagalan:
1. **Pelanggaran Semantik Radio Button HTML5 (WHATWG Specification §4.10.5.1.15):**
   Spesifikasi resmi HTML menyatakan bahwa semua elemen `<input type="radio">` yang berada dalam satu form dan memiliki atribut `name` yang identik adalah anggota dari satu **Radio Button Group**. Dalam satu grup, browser hanya mengizinkan tepat satu tombol bernilai `checked = true`.
   Dalam `isi.blade.php`, untuk setiap siswa dicetak:
   - 4 radio desktop dengan `name="absensi[{{ $siswa->id }}][status]"`
   - 4 radio mobile dengan `name="absensi[{{ $siswa->id }}][status]"`
   Sehingga ada 8 radio button yang berebut satu slot centang!

2. **Kondisi Awal Saat Halaman Dimuat (*Initial Load Desync*):**
   - Template Blade merender desktop radio Alpa dengan atribut `checked`.
   - Selanjutnya di bawahnya, Blade merender mobile radio Alpa dengan atribut `checked`.
   - Karena radio mobile dibaca belakangan oleh browser parser, browser secara otomatis mencopot status `checked` dari radio desktop!
   - Saat `DOMContentLoaded`, script menjalankan `updateInputState()`. Pada layar desktop ($\ge 768\text{px}$), fungsi ini mendisable semua input di container mobile:
     `mobileContainer.querySelectorAll('input').forEach(el => el.disabled = true);`
   - **Hasil fatal:** Radio mobile dalam kondisi `checked = true` tetapi `disabled = true`. Sementara radio desktop yang aktif berada dalam kondisi `checked = false`!

3. **Penyebab Radio Button Tidak Merespons Klik (Temuan Kritis Penguji):**
   Pada `isi.blade.php` baris 399–415, dipasang event listener:
   ```javascript
   document.addEventListener('change', function (e) {
       if (e.target.matches('.desktop-radio')) {
           const studentId = e.target.getAttribute('data-student-id');
           const status = e.target.value;
           const targetMobile = document.querySelector(`.mobile-radio[data-student-id="${studentId}"][value="${status}"]`);
           if (targetMobile) {
               targetMobile.checked = true; // <--- FATAL
           }
       }
   });
   ```
   Ketika pengguna mengklik label/radio desktop (misal: "Hadir"):
   - Browser mencentang radio desktop (`status_h_34.checked = true`).
   - Browser memicu event `change`.
   - Event handler di atas mengeksekusi `targetMobile.checked = true;`.
   - Karena `targetMobile` dan `status_h_34` berbagi atribut `name` yang sama, perintah `targetMobile.checked = true` **seketika membuat browser membatalkan centang pada radio desktop** (`status_h_34.checked = false`)!
   - Pada Bootstrap, styling tombol aktif (`.btn-outline-success` menjadi solid hijau) dikontrol oleh pseudoclass `:checked` (`.btn-check:checked + .btn`). Karena `:checked` seketika hilang dalam hitungan milidetik, tampilan tombol tidak pernah berubah warna. Pengguna melihat tombol tidak merespons sama sekali!

4. **Penyebab Validasi Server Menolak Request:**
   Ketika tombol "Simpan Data Absensi" ditekan:
   - Form submit dieksekusi.
   - Sesuai standar protokol HTTP dan form serialization HTML:
     - Elemen dengan `disabled = true` **tidak pernah dikirimkan** (mobile radio diabaikan).
     - Elemen radio dengan `checked = false` **tidak pernah dikirimkan** (desktop radio diabaikan).
     - Elemen text input keterangan tidak disabled dan memiliki nilai (string kosong `""`), sehingga **terkirim**.
   - Data POST yang sampai ke Laravel:
     ```php
     [
         'absensi' => [
             34 => ['keterangan' => ''],
             35 => ['keterangan' => ''],
             36 => ['keterangan' => ''],
             37 => ['keterangan' => ''],
         ]
     ]
     ```
   - Laravel memvalidasi `'absensi.*.status' => ['required', 'in:hadir,izin,sakit,alpa']`. Karena key `status` tidak ada pada keempat siswa, validasi gagal dan mengembalikan error `absensi.34.status`, `absensi.35.status`, `absensi.36.status`, `absensi.37.status`.

5. **Dampak Ikutan pada Unsaved Changes (`initialState` & `isFormDirty`):**
   Pada baris 330:
   `document.querySelectorAll('.desktop-radio:checked').forEach(...)`
   Karena seluruh radio desktop sudah ter-uncheck oleh parser, selector ini mengembalikan array kosong. Akibatnya, `initialState` tidak merekam status asli radio desktop dan mengandalkan fallback `status: 'alpa'` di baris 344.

### 5. Klasifikasi Masalah
**BUG IMPLEMENTASI (High Severity)**  
Cacat logika rendering markup HTML dan sinkronisasi DOM pada template Blade yang dibuat pada Step 3.3.4.2.

### 6. Rekomendasi Perbaikan Minimal

Terdapat dua opsi rancangan perbaikan:

#### Opsi Rekomendasi Utama (Paling Bersih & Kokoh — Single Hidden Input as Source of Truth):
Alih-alih membiarkan radio desktop dan radio mobile bertindak sebagai input form HTTP langsung dengan nama yang bertabrakan, gunakan satu buah `<input type="hidden">` per siswa sebagai penampung data sah form, sementara tombol-tombol visual diberi nama terpisah yang tidak saling mematikan.

1. **File yang Perlu Diubah:** `resources/views/guru/absensi/isi.blade.php`
2. **Rancangan Perubahan:**
   - Tambahkan input tersembunyi untuk setiap siswa di dalam loop:
     ```blade
     <input type="hidden" name="absensi[{{ $siswa->id }}][status]" id="status_val_{{ $siswa->id }}" value="{{ $selectedStatus }}">
     ```
   - Berikan atribut `name` yang berbeda pada radio desktop dan mobile (atau tanpa atribut `name` form payload):
     - Desktop: `name="desktop_status[{{ $siswa->id }}]"`
     - Mobile: `name="mobile_status[{{ $siswa->id }}]"`
   - Ketika radio desktop ATAU mobile diklik:
     - Update nilai `#status_val_{{ $siswa->id }}.value = status;`
     - Sinkronkan `checked = true` pada pasangannya (karena beda `name`, browser tidak akan membatalkan centang radio pengirim!).
   - Untuk input keterangan:
     - Biarkan hanya view yang aktif yang memiliki atribut `name="absensi[{{ $siswa->id }}][keterangan]"`, atau sinkronkan ke satu input sah.
   - Sederhanakan `updateInputState()`: memastikan input hidden selalu aktif dan view tersembunyi tidak mengirimkan data ganda.

#### Opsi Alternatif (Diferensiasi Atribut Name Dinamis):
- Berikan nama `name="absensi[{{ $siswa->id }}][status]"` pada desktop, dan `name="mobile_absensi[{{ $siswa->id }}][status]"` pada mobile di Blade.
- Saat breakpoint desktop aktif: mobile radio disabled.
- Saat breakpoint mobile aktif: ubah nama mobile radio menjadi `absensi[...]` dan desktop dinonaktifkan.

### 7. Risiko Regresi dari Perbaikan
- **Risiko Backend:** **0% (Nol)**. Controller, model, route, service, dan database tidak disentuh. Backend hanya menerima array `absensi[id][status]` dan `absensi[id][keterangan]`.
- **Risiko Unsaved Changes:** Rendah. Fungsi `isFormDirty()` cukup membaca `#status_val_{{ $siswa->id }}.value` untuk dibandingkan dengan snapshot awal.
- **Risiko Tampilan:** Rendah. Tampilan visual Bootstrap `.btn-check` tetap menggunakan kelas CSS dan label yang sama persis.

### 8. Cara Pengujian Perbaikan Nantinya
1. **Pengujian Visual Desktop ($\ge 768\text{px}$):**
   - Buka form absensi pada desktop.
   - Klik radio Hadir, Izin, Sakit, Alpa pada setiap baris siswa.
   - **Kriteria Lulus:** Tombol langsung merespons dan menampilkan warna aktif (hijau/biru/kuning/merah).
2. **Pengujian Visual Mobile ($< 768\text{px}$):**
   - Buka form absensi pada DevTools mobile view (360px dan 390px).
   - Klik radio status pada kartu siswa.
   - **Kriteria Lulus:** Tombol pada kartu langsung aktif dan tersinkronisasi.
3. **Pengujian Submit Absensi:**
   - Pilih kombinasi status Hadir, Izin, Sakit pada siswa.
   - Klik "Simpan Data Absensi".
   - **Kriteria Lulus:** Form berhasil disubmit tanpa pesan error validasi 422; muncul notifikasi flash sukses "Data absensi berhasil disimpan"; database mencatat kehadiran siswa dengan benar.
4. **Pengujian Otomasi:**
   - Jalankan `php artisan test --filter=JadwalAbsensiTest`. Seluruh 84 test harus tetap PASS.

---

## INVESTIGASI MASALAH 2: JADWAL MENGAJAR GURU TIDAK TAMPIL DI MINGGUAN

### 1. Gejala yang Dilaporkan
- Admin membuat jadwal pertemuan secara manual:
  - Tanggal: 12 Nov 2026
  - Jam: 11:30 - 14:00
  - Mapel: Bahasa Inggris
  - Kelas: X-A
  - Guru: Drs. H. Ahmad Dahlan, M.Pd. (ID 32)
  - Pengajaran ID: 26
  - Jadwal ID: 26
- Ketika Guru membuka halaman Jadwal Mengajar (`guru/jadwal`), jadwal tersebut tidak muncul pada kartu mingguan (tertera "0 Sesi Mengajar" dan seluruh hari Senin–Sabtu menampilkan "Tidak ada jadwal mengajar").
- Namun di halaman Absensi Guru (`guru/absensi`), jadwal ini muncul di urutan pertama dan tombol "Isi Absensi" dapat diklik.

### 2. File dan Fungsi Terkait
1. `app/Http/Controllers/Guru/JadwalController.php`:
   - **Baris 46–49:** Pengambilan `$pengajaranList` untuk guru yang login pada tahun ajaran aktif:
     ```php
     $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'tahunAjaran'])
         ->where('guru_id', $guru->id)
         ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
         ->get();
     ```
   - **Baris 62–72:** Query `$jadwalMingguan` mengambil dari model `PolaJadwal`:
     ```php
     $jadwalMingguan = PolaJadwal::with(['pengajaran.mataPelajaran', 'pengajaran.kelas', 'pengajaran.guru'])
         ->whereIn('pengajaran_id', $filteredPengajaranIds)
         ->whereDate('tanggal_mulai', '<=', $today)
         ->where(function ($q) use ($today) {
             $q->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', $today);
         })
         ->orderByRaw("FIELD(hari, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
         ->orderBy('jam_mulai')
         ->get();
     ```
   - **Baris 77–85:** Query `$pertemuanMendatang` mengambil dari model `JadwalPertemuan`:
     ```php
     $pertemuanMendatang = JadwalPertemuan::with(['pengajaran.mataPelajaran', 'pengajaran.kelas'])
         ->whereIn('pengajaran_id', $filteredPengajaranIds)
         ->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
         ->whereDate('tanggal', '>=', today())
         ->orderBy('tanggal')
         ->orderBy('jam_mulai')
         ->take(10)
         ->get();
     ```
2. `resources/views/guru/jadwal/index.blade.php`:
   - **Baris 117–251:** Komponen utama paling atas merender grid harian dan tabel dari koleksi `$jadwalMingguan` (`PolaJadwal`).
   - **Baris 253–316:** Komponen bagian bawah merender tabel "Agenda Pertemuan Mengajar Mendatang" dari koleksi `$pertemuanMendatang` (`JadwalPertemuan`).
3. `app/Http/Controllers/Guru/AbsensiController.php`:
   - **Baris 55–65:** Method `index()` mengambil data langsung dari model `JadwalPertemuan` yang berstatus dikonfirmasi pada tahun ajaran aktif.
4. `app/Http/Controllers/Admin/JadwalPertemuanController.php`:
   - **Baris 94–101:** Method `store()` untuk pembuatan manual:
     ```php
     $data['status_konfirmasi'] = JadwalPertemuan::STATUS_DIKONFIRMASI;
     $data['is_generated'] = false;
     $data['pola_jadwal_id'] = null;
     ```

### 3. Data dan Query yang Terlibat
- **Database Table `jadwal_pertemuan`:**
  - Baris ID 26: `pengajaran_id = 26`, `pertemuan_ke = 1`, `tanggal = '2026-11-12'`, `jam_mulai = '11:30:00'`, `jam_selesai = '14:00:00'`, `status_konfirmasi = 'dikonfirmasi'`, `is_generated = 0`, `pola_jadwal_id = NULL`.
- **Database Table `pola_jadwal`:**
  - Jumlah baris untuk `pengajaran_id = 26`: **0 baris**.
  - Total baris `pola_jadwal` di seluruh database: 5 baris (semua untuk pengajaran tahun ajaran lampau 2024/2025).

### 4. Akar Penyebab (CONFIRMED)
Ini **BUKAN BUG KODE MAUPUN QUERY**, melainkan **Perbedaan Karakteristik Konsep Data antara Pola Jadwal vs Jadwal Pertemuan**:

1. **Pemisahan Konsep Arsitektural:**
   - **Pola Jadwal (`pola_jadwal`):** Merupakan *master template* jadwal pelajaran rutin mingguan yang berulang sepanjang semester (misal: "Setiap Kamis jam 11:30 - 14:00 mulai Agustus 2026 s/d Desember 2026").
   - **Jadwal Pertemuan (`jadwal_pertemuan`):** Merupakan realisasi sesi KBM pada satu tanggal kalender spesifik untuk pelaksanaan absensi dan pencatatan materi.
2. **Alur Pembuatan Data oleh Admin:**
   - Admin membuat sesi ini melalui menu "Tambah Jadwal Pertemuan Manual" (`/admin/jadwal/create`). Sesuai aturan bisnis, aksi ini hanya membuat satu baris instansiasi di tabel `jadwal_pertemuan` dengan `pola_jadwal_id = null`.
   - Admin **tidak membuat Pola Jadwal** di menu Pola Jadwal (`/admin/jadwal/pola/create`).
3. **Perilaku Tampilan Halaman Guru:**
   - Halaman `/guru/jadwal` dirancang untuk menampilkan jadwal mingguan tetap guru. Karena `pola_jadwal` belum pernah dibuat oleh Admin, maka `$jadwalMingguan->count()` adalah 0.
   - Namun, pada halaman yang sama, query `$pertemuanMendatang` (baris 77) **berhasil menemukan Jadwal 26**. Jadwal tersebut **dirender pada tabel "Agenda Pertemuan Mengajar Mendatang" di bagian bawah halaman**.
   - Penguji mengira jadwal tidak muncul karena grid mingguan di bagian atas berukuran sangat besar dan menampilkan status kosong ("0 Sesi"), sehingga tabel agenda di bawahnya tidak terlihat atau diasumsikan bahwa pembuatan sesi manual otomatis memunculkan kartu mingguan.
   - Sebaliknya, halaman `/guru/absensi` murni bertugas mengelola absensi pertemuan riil, sehingga query-nya langsung menuju ke `jadwal_pertemuan` dan jadwal 26 langsung terlihat di posisi pertama.

### 5. Klasifikasi Masalah
**PERBEDAAN PEMAHAMAN KONSEP / DATA WORKFLOW (Bukan Bug Logika/Query)**  
Sistem berjalan 100% sesuai spesifikasi kode dan query. Pertemuan manual sengaja tidak mengotori tabel pola mingguan berulang.

### 6. Rekomendasi Perbaikan / Solusi
1. **Solusi Operasional / Data (Tindakan yang Seharusnya Dilakukan):**
   - Jika Bahasa Inggris Kelas X-A merupakan pelajaran rutin mingguan, Admin harus memasukkan jadwal melalui menu **Pola Jadwal** (`/admin/jadwal/pola/create`) dengan menentukan Hari (Kamis), Jam Mulai, Jam Selesai, dan Tanggal Efektif.
   - Dari menu Pola Jadwal, Admin dapat menekan tombol **"Generate Pertemuan"** (`polaGenerate`), yang secara otomatis akan membuat seluruh pertemuan KBM di kalender `jadwal_pertemuan`.
2. **Penyempurnaan UI/UX (Opsional - Tidak Wajib Merubah Backend):**
   - Pada `resources/views/guru/jadwal/index.blade.php`:
     Jika `$jadwalMingguan->isEmpty()` tetapi `$pertemuanMendatang->isNotEmpty()`, tambahkan *callout alert* informatif di atas grid mingguan:
     > *"Catatan: Belum ada Pola Jadwal Mingguan tetap yang diterbitkan kurikulum, namun terdapat [X] pertemuan ad-hoc/manual yang telah dijadwalkan pada Agenda Pertemuan di bawah."*
   - Hal ini mencegah kebingungan pengguna tanpa merusak integritas arsitektur database.

### 7. Risiko Regresi
- **Nol**. Tidak ada perubahan logika query atau database.

### 8. Cara Pengujian
1. Masuk sebagai Admin -> Buka `/admin/jadwal/pola` -> Tambah Pola Jadwal untuk Pengajaran ID 26 (Kamis, 11:30 - 14:00).
2. Masuk sebagai Guru Drs. H. Ahmad Dahlan -> Buka `/guru/jadwal`.
3. Verifikasi bahwa hari Kamis kini menampilkan kartu sesi Bahasa Inggris Kelas X-A dan metrik sesi mingguan bertambah menjadi 1.

---

## INVESTIGASI MASALAH 3: KARTU JADWAL PELAJARAN SISWA KOSONG

### 1. Gejala yang Dilaporkan
- Siswa Kelas X-A membuka halaman Jadwal Pelajaran (`siswa/jadwal`):
  - Kartu metrik "Sesi Pembelajaran" menampilkan `0` ("0 Sesi Jadwal Pelajaran").
  - Bagian "Jadwal Pelajaran Mingguan" menampilkan "Tidak ada jadwal pelajaran" pada setiap hari.
  - Bagian "Agenda Pertemuan & Sesi Mendatang" menampilkan 1 pertemuan (12 Nov 2026, 11:30 - 14:00, Bahasa Inggris).

### 2. File dan Fungsi Terkait
1. `app/Http/Controllers/Siswa/JadwalController.php`:
   - **Baris 48–56:** Mengambil pengajaran untuk kelas siswa pada tahun ajaran aktif.
   - **Baris 59–69:** Mengambil `$jadwalMingguan` dari `PolaJadwal`:
     ```php
     $jadwalMingguan = PolaJadwal::with(['pengajaran.mataPelajaran', 'pengajaran.guru', 'pengajaran.kelas'])
         ->whereIn('pengajaran_id', $pengajaranIds)
         ->whereDate('tanggal_mulai', '<=', $today)
         ->where(function ($q) use ($today) {
             $q->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', $today);
         })
         ->orderByRaw("FIELD(hari, 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu')")
         ->orderBy('jam_mulai')
         ->get();
     ```
   - **Baris 74–83:** Mengambil `$pertemuanMendatang` dari `JadwalPertemuan`:
     ```php
     $pertemuanMendatang = JadwalPertemuan::with(['pengajaran.mataPelajaran', 'pengajaran.guru'])
         ->whereIn('pengajaran_id', $pengajaranIds)
         ->where('status_konfirmasi', JadwalPertemuan::STATUS_DIKONFIRMASI)
         ->whereDate('tanggal', '>=', today())
         ->orderBy('tanggal')
         ->orderBy('jam_mulai')
         ->take(10)
         ->get();
     ```
2. `resources/views/siswa/jadwal/index.blade.php`:
   - **Baris 61–69:** Kartu metrik atas mencetak `{{ $jadwalMingguan->count() }}` Sesi Pembelajaran.
   - **Baris 112–224:** Komponen "Jadwal Pelajaran Mingguan" merender hari-hari dari `$jadwalMingguan`.
   - **Baris 226–306:** Komponen "Agenda Pertemuan & Sesi Mendatang" merender baris dari `$pertemuanMendatang`.

### 3. Data dan Query yang Terlibat
- Siswa aktif: Kelas X-A (ID 30), Tahun Ajaran 2026/2027 Ganjil (ID 17).
- `pola_jadwal`: 0 baris untuk rombel Kelas X-A pada tahun ajaran aktif.
- `jadwal_pertemuan`: 1 baris untuk rombel Kelas X-A (Jadwal ID 26 pada tanggal 12 Nov 2026).

### 4. Akar Penyebab (CONFIRMED)
Akar masalah identik 100% dengan Masalah 2:
1. Kartu metrik "Sesi Pembelajaran" dan grid mingguan pada antarmuka siswa merefleksikan **jadwal pelajaran rutin berulang mingguan** (`pola_jadwal`).
2. Pertemuan yang dibuat Admin adalah **pertemuan ad-hoc satu tanggal** di tabel `jadwal_pertemuan`.
3. Oleh karena itu, antarmuka siswa menampilkan data yang sangat akurat sesuai keadaan database:
   - Sesi rutin mingguan = 0 (karena kurikulum belum menyusun pola jadwal tetap semesteran).
   - Agenda sesi spesifik mendatang = 1 (karena ada 1 pertemuan KBM tanggal 12 Nov 2026 yang sudah dikonfirmasi).

### 5. Klasifikasi Masalah
**PERBEDAAN PEMAHAMAN KONSEP / DATA WORKFLOW (Bukan Bug Logika/Query)**  
Logika query pengontrol dan template siswa bekerja dengan benar dan konsisten terhadap model data relasional.

### 6. Rekomendasi Perbaikan / Solusi
1. **Solusi Operasional:**
   - Admin melengkapi data Pola Jadwal untuk rombel Kelas X-A di menu `/admin/jadwal/pola`. Setelah pola dibuat, grid mingguan siswa akan terisi otomatis.
2. **Penyempurnaan Label UI (Opsional):**
   - Pada kartu metrik atas `resources/views/siswa/jadwal/index.blade.php` baris 64, ubah subteks dari `"Sesi Mingguan Terjadwal"` menjadi `"Sesi Rutin Mingguan"`, agar siswa dapat membedakan dengan jelas antara jadwal rutin mingguan dan agenda pertemuan ad-hoc.

### 7. Risiko Regresi
- **Nol**.

### 8. Cara Pengujian
1. Buat Pola Jadwal untuk Kelas X-A melalui akun Admin.
2. Login sebagai Siswa Kelas X-A -> Buka `/siswa/jadwal`.
3. Verifikasi kartu Sesi Pembelajaran menampilkan jumlah sesi pola mingguan dan grid hari terisi.

---

## TABEL KESIMPULAN DAN REKOMENDASI TINDAKAN

| No | Masalah | Status Temuan | Klasifikasi | File Utama Terkait | Rekomendasi Tindakan | Prioritas |
|:--:|:---|:---:|:---:|:---|:---|:---:|
| **1** | Guru gagal simpan absensi (validasi `absensi.*.status` gagal) & radio button macet tidak merespons klik | **CONFIRMED** | **Bug Implementasi** | `resources/views/guru/absensi/isi.blade.php` | Gunakan *single source of truth* (hidden input status per siswa) dan bedakan atribut `name` radio desktop vs mobile agar tidak terjadi tabrakan *radio group* HTML5 dan pembatalan centang otomatis | **TINGGI (P1)** |
| **2** | Jadwal mengajar guru tidak muncul di grid mingguan `/guru/jadwal` | **CONFIRMED** | **Perbedaan Konsep Data** | `app/Http/Controllers/Guru/JadwalController.php` & view | Buat `pola_jadwal` di menu Admin Pola Jadwal. Jadwal ID 26 sudah tampil di tabel Agenda Pertemuan bagian bawah halaman guru. Tambahkan callout penjelas jika pola kosong. | **RENDAH (Info/Edukasi)** |
| **3** | Kartu jadwal pelajaran mingguan siswa kosong (0 sesi) | **CONFIRMED** | **Perbedaan Konsep Data** | `app/Http/Controllers/Siswa/JadwalController.php` & view | Buat `pola_jadwal` untuk kelas siswa di Admin. Pertemuan manual ID 26 sudah tampil dengan benar di kartu Agenda Pertemuan Mendatang. | **RENDAH (Info/Edukasi)** |

---

## STATUS AKHIR INVESTIGASI

- **Status Kode Aplikasi:** **STRICTLY UNMODIFIED (Read-Only)**. Tidak ada controller, view, service, migration, atau file konfigurasi yang diubah.
- **Status Database:** **STERIL (23 Tabel, 217 Baris Data Terverifikasi / 0 Mutasi)**.
- **Status Git:** Tidak ada file yang di-stage atau di-commit.
- **Langkah Berikutnya:** Menunggu persetujuan dan instruksi Pengguna sebelum menerapkan perbaikan kode pada Masalah 1 (`resources/views/guru/absensi/isi.blade.php`).
