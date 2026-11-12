# AUDIT READ-ONLY STEP 3.3.4
## UI/UX HALAMAN ABSENSI — E-LEARNING MH YASIN

**Workspace:** `R:\laragon\www\E-Learning`  
**Branch:** `main`  
**Baseline Commit:** `7a08eb8` (`feat: complete step 3.3.2 attendance recap`)  
**Status Audit:** READ-ONLY (Pemeriksaan mendalam tampilan, responsivitas, dan interaksi pengguna)  
**Tanggal Audit:** 11 November 2026  

---

## 1. Ringkasan Kondisi UI/UX Saat Ini

Secara umum, implementasi antarmuka fitur absensi pada aplikasi E-Learning MH YASIN dibangun dengan fondasi yang kokoh menggunakan **Bootstrap 5.3**, font interaktif modern, dan sistem ikonografi **Bootstrap Icons (`bi-*`)**. Seluruh tata letak utama mewarisi master layout `layouts.app` yang telah dilengkapi navigasi sidebar responsif (offcanvas pada perangkat mobile), top navbar, breadcrumb terstruktur, dan flash alert global untuk notifikasi status.

### Kekuatan Utama Antarmuka yang Sudah Ada:
1. **Desain Bersih & Hirarki Jelas:** Penggunaan komponen `<x-card>`, judul halaman, subtitle penjelas, dan breadcrumb membuat pengguna selalu memahami konteks halaman yang sedang diakses.
2. **Defensive UI & Business Guard yang Sangat Baik:**
   - Pada `admin.jadwal.edit`: Form mengunci otomatis field pengajaran, tanggal, dan jam saat jadwal sudah memiliki data absensi siswa, disertai banner peringatan kuning yang sangat jelas.
   - Pada `guru.absensi.isi`: Form beralih ke mode *read-only* dengan peringatan batas waktu apabila jam pertemuan telah berakhir (`!$isTerbuka`).
3. **Empty State yang Edukatif:** Seluruh halaman telah memiliki penanganan *empty state* yang ramah (misalnya saat belum ada tahun ajaran aktif, belum ada jadwal, atau pengajaran belum dipilih) lengkap dengan ikon tematik dan teks instruksi.
4. **Alat Bantu Produktivitas:** Adanya tombol "Tandai Semua Hadir" berbasis JavaScript pada form input absensi guru yang secara dramatis mempercepat pengisian presensi kelas.
5. **Pemisahan Tampilan & Ekspor:** Laporan Admin telah memisahkan antara tampilan web dengan paginasi database 35 siswa dan tombol ekspor PDF/Excel utuh tanpa paginasi.

### Kelemahan & Peluang Perbaikan Utama yang Ditemukan:
1. **Inkonsistensi Mekanisme Submit Filter:** Sebagian filter menggunakan `onchange="this.form.submit()"` otomatis (seperti jadwal Admin dan filter rombel Guru), sedangkan filter lain (Laporan Admin dan Riwayat Siswa) mewajibkan klik tombol manual "Filter Data". Auto-submit pada input bertipe `date` pada perangkat seluler berisiko memicu submit prematur saat pengguna baru memilih kalender.
2. **Inkonsistensi Gaya Tombol Reset Filter:** Tombol Reset menggunakan warna merah bahaya (`btn-outline-danger`) di beberapa halaman (Jadwal Admin, Jadwal Guru), tetapi menggunakan abu-abu netral (`btn-outline-secondary`) di halaman lain (Laporan Admin, Riwayat Siswa). Merah memberikan kesan destruktif keliru untuk tindakan pembersihan filter.
3. **Ergonomi Touch Rendah pada Form Input Guru di Mobile/Tablet:** Guru di lapangan mayoritas menginput presensi menggunakan smartphone/tablet saat di ruang kelas. Saat ini, form input menggunakan tabel HTML konvensional dengan lebar minimum (~880px), memaksa guru melakukan scroll horizontal bolak-balik untuk mencocokkan nama siswa di sisi kiri dengan tombol radio pilihan status di sisi kanan.
4. **Asimetri & Urutan DOM Filter pada Rekap Guru:** Pada `guru/absensi/rekap.blade.php`, tombol filter diletakkan di baris pertama kolom ke-4, sedangkan filter tanggal berada di baris kedua. Pada tampilan mobile, tombol submit muncul di atas input tanggal, sehingga menyulitkan alur pengisian.
5. **Variasi Gaya Badge Status:** Halaman Siswa menggunakan `<x-badge-status-absensi>` dengan warna solid pekat (`bg-success`, `bg-info`, `bg-warning`, `bg-danger`), sementara halaman Rekap dan Laporan menggunakan badge Bootstrap 5.3 gaya halus/subtle (`bg-success-subtle text-success`, dll.).

---

## 2. Daftar Halaman yang Diperiksa

Audit mencakup 8 template Blade utama yang mencakup seluruh alur absensi untuk 3 role pengguna:

| No | Role | Halaman / Fitur | File Blade | Route Name |
|:---:|:---:|:---|:---|:---|
| 1 | **Admin** | Daftar Jadwal Pertemuan & Absensi | `resources/views/admin/jadwal-pertemuan/index.blade.php` | `admin.jadwal.index` |
| 2 | **Admin** | Form Tambah Jadwal Pertemuan | `resources/views/admin/jadwal-pertemuan/create.blade.php` | `admin.jadwal.create` |
| 3 | **Admin** | Form Edit Jadwal Pertemuan | `resources/views/admin/jadwal-pertemuan/edit.blade.php` | `admin.jadwal.edit` |
| 4 | **Admin** | Laporan Rekap Absensi Siswa | `resources/views/admin/laporan/absensi.blade.php` | `admin.laporan.absensi` |
| 5 | **Guru** | Daftar Jadwal untuk Input Absensi | `resources/views/guru/absensi/index.blade.php` | `guru.absensi.index` |
| 6 | **Guru** | Form Input Absensi Siswa | `resources/views/guru/absensi/isi.blade.php` | `guru.absensi.isi` |
| 7 | **Guru** | Rekap Absensi Siswa per Rombel/Mapel | `resources/views/guru/absensi/rekap.blade.php` | `guru.absensi.rekap` |
| 8 | **Siswa** | Riwayat Presensi & Statistik Kehadiran | `resources/views/siswa/absensi/index.blade.php` | `siswa.absensi.index` |

Komponen UI pendukung yang turut diperiksa:
- `resources/views/components/card.blade.php`
- `resources/views/components/breadcrumb.blade.php`
- `resources/views/components/pagination.blade.php`
- `resources/views/components/badge-status-absensi.blade.php`
- `resources/views/components/modal-confirm.blade.php`
- `resources/views/layouts/app.blade.php` (Flash alert, layout wrapper, offcanvas sidebar)

---

## 3. Temuan Audit per Halaman

### A. Role Administrator

#### 1. Daftar Jadwal Pertemuan (`admin/jadwal-pertemuan/index.blade.php`)
- **Kelebihan:**
  - Header memiliki breadcrumb yang jelas, tombol cepat menuju generator pola mingguan, dan tombol tambah jadwal baru.
  - Terdapat fitur aksi massal (*bulk action bar*) yang muncul mulus via JavaScript saat checkbox siswa/jadwal dipilih.
  - Badges membedakan dengan tegas status konfirmasi jadwal (Terkonfirmasi vs Draft) dan status pengisian absensi (Sudah Diisi vs Belum Diisi).
  - Empty state dilengkapi ilustrasi ikon `bi-calendar-x` dan tombol ajakan bertindak (CTA).
- **Kekurangan & Isu UX:**
  - **Auto-Submit Masif:** Seluruh elemen filter (`kelas_id`, `mata_pelajaran_id`, `status_konfirmasi`, `status_absensi`, dan `tanggal`) dipasangi `onchange="this.form.submit()"`. Pada input tanggal, jika pengguna memilih melalui *native datepicker* di ponsel, form kerap kali ter-submit sebelum pengguna selesai memilih tanggal yang tepat.
  - **Warna Tombol Reset Terlalu Agresif:** Tombol reset filter menggunakan kelas `btn-outline-danger` (merah). Warna merah dalam desain antarmuka umumnya diasosiasikan dengan penghapusan atau tindakan destruktif permanen, bukan sekadar mereset filter tampilan.
  - **Tabel 11 Kolom Sangat Padat:** Kolom mencakup Checkbox, No, Pertemuan, Tanggal/Jam, Kelas, Mapel, Guru, Topik, Status Jadwal, Status Absensi, dan Aksi. Pada resolusi layar standar (1366×768), tabel ini memerlukan horizontal scrolling dan kolom aksi terasa berdesakan.

#### 2. Form Tambah Jadwal Pertemuan (`admin/jadwal-pertemuan/create.blade.php`)
- **Kelebihan:**
  - Struktur form dua baris teratur dengan tanda bintang merah (`*`) untuk field wajib.
  - Validasi error per-field sudah terintegrasi rapi dengan `@error` dan pesan `.invalid-feedback`.
- **Kekurangan & Isu UX:**
  - Tidak ada panduan otomatis atau kalkulasi nomor pertemuan berikutnya (`pertemuan_ke`). Admin harus mengingat atau melihat kembali pertemuan terakhir pengajaran bersangkutan.
  - Field topik materi yang bertipe teks panjang satu baris (`input type="text"`) dapat lebih leluasa jika menggunakan `textarea` 2-3 baris, namun untuk ringkasan singkat saat ini masih memadai.

#### 3. Form Edit Jadwal Pertemuan (`admin/jadwal-pertemuan/edit.blade.php`)
- **Kelebihan:**
  - **Sangat Aman:** Menggunakan deteksi `$hasAbsensi`. Jika data absensi sudah tercatat, field sensitif (pengajaran, tanggal, jam mulai, jam selesai) terkunci dengan atribut `disabled` dan diberi styling abu-abu.
  - Menampilkan banner peringatan informatif: *"Jadwal ini sudah memiliki data absensi siswa. Field pengajaran, tanggal, dan jam terkunci untuk menjaga integritas data absensi."* serta badge jumlah catatan absensi.
- **Kekurangan & Isu UX:**
  - Tombol batal kembali ke `route('admin.jadwal.index')` tanpa membawa kembali parameter filter sebelumnya (jika admin sebelumnya sedang memfilter kelas tertentu).

#### 4. Laporan Rekap Absensi Siswa (`admin/laporan/absensi.blade.php`)
- **Kelebihan:**
  - Tombol ekspor PDF (`btn-danger`) dan Excel (`btn-success`) diletakkan strategis di header dan parameter URL-nya secara otomatis membersihkan parameter paginasi (`request()->except('page')`), menjamin file unduhan selalu utuh tanpa terpotong batas halaman web.
  - Terdapat 3 kartu ringkasan visual (Total Siswa, Pertemuan Terlaksana, Rata-rata Kehadiran Kelas) dengan gradasi dan aksen warna elegan.
  - Menampilkan progress bar visual warna-warni pada kolom persentase kehadiran (Hijau $\ge 75\%$, Kuning $\ge 50\%$, Merah $< 50\%$).
  - Nomor urut siswa menggunakan perhitungan sekuensial halaman yang tepat `($siswa->currentPage() - 1) * $perPage + $index + 1`.
  - Paginasi database terintegrasi mulus dengan `LengthAwarePaginator`.
- **Kekurangan & Isu UX:**
  - **Inkonsistensi Alur Filter:** Berbeda dengan daftar jadwal, halaman ini tidak menggunakan auto-submit, melainkan tombol `Filter Data`. Ini sebenarnya lebih aman untuk filter multi-parameter, namun inkonsistensi perilaku antar-halaman Admin dapat membingungkan pengguna.
  - Tombol Reset menggunakan ikon `bi-arrow-counterclockwise`, berbeda dengan halaman jadwal yang menggunakan `bi-x-circle`.

---

### B. Role Guru

#### 1. Daftar Jadwal Absensi (`guru/absensi/index.blade.php`)
- **Kelebihan:**
  - Header memuat badge Tahun Ajaran aktif dan tombol cepat `Lihat Rekap Absensi`.
  - Tabel menampilkan status presensi ganda: Status apakah absensi sudah diisi (Sudah Diisi vs Belum Diisi) dan Status apakah jam pertemuan masih terbuka untuk input (Terbuka untuk Input vs Ditutup/Lewat Waktu).
  - Tombol aksi kontekstual: Tombol otomatis berubah menjadi "Isi Absensi" (primer), "Edit Absensi" (outline primer), "Lihat Rekap" (outline sekunder), atau "Terkunci" (disabled).
- **Kekurangan & Isu UX:**
  - Filter `mata_pelajaran_id` memiliki auto-submit `onchange="this.form.submit()"`, namun filter `tanggal` di sampingnya tidak memiliki auto-submit. Pengguna harus mengklik tombol "Filter" jika memasukkan tanggal.
  - Tombol Reset menggunakan `btn-outline-danger` (merah).

#### 2. Form Input Absensi Siswa (`guru/absensi/isi.blade.php`)
- **Kelebihan:**
  - Header kartu info menampilkan detail lengkap: Kelas, Mata Pelajaran, Pertemuan Ke, Tanggal, dan Rentang Jam Belajar.
  - Jika jadwal telah terkunci (`!$isTerbuka`), form secara otomatis masuk mode read-only dan tombol simpan disembunyikan.
  - Terdapat tombol akselerasi **"Tandai Semua Hadir"** (`btn-outline-success`) yang bekerja instan via JavaScript dan memicu banner feedback dinamis: *"Semua siswa berhasil ditandai Hadir! Jangan lupa klik Simpan Catatan Absensi."*
  - Radio button status kehadiran dikemas modern dalam Bootstrap `.btn-group` dengan warna spesifik (Hadir=hijau, Izin=biru, Sakit=kuning, Alpa=merah).
- **Kekurangan & Isu UX:**
  - **Kendala Utama Mobile (Touch Ergonomics):** Kolom status kehadiran memiliki lebar tetap `width: 320px` di dalam tabel HTML. Pada layar smartphone (lebar 360–414px), seluruh tabel melebar hingga >850px. Guru yang sedang berjalan di kelas kesulitan karena harus menggeser layar ke kanan untuk memilih radio button, lalu menggeser ke kiri untuk memeriksa kembali nama siswa yang bersangkutan.
  - **Tidak Ada Proteksi Unsaved Changes:** Jika guru telah mengubah status kehadiran 30 siswa lalu secara tidak sengaja menekan tombol Back browser atau beralih halaman, seluruh perubahan hilang seketika tanpa peringatan konfirmasi (*missing `beforeunload` warning*).
  - Input catatan/keterangan berada di kolom paling kanan tabel dan sempit di layar kecil.

#### 3. Rekap Absensi Siswa Guru (`guru/absensi/rekap.blade.php`)
- **Kelebihan:**
  - Validasi ketat jika guru belum pernah memiliki riwayat mengajar (`!$hasTeachingHistory`).
  - Menampilkan ringkasan metrik kelas: Total Siswa, Total Pertemuan Terlaksana, dan Rata-rata Kehadiran Kelas.
  - Menampilkan daftar rekapitulasi lengkap Hadir, Izin, Sakit, Alpa, Total, dan Progress Bar persentase.
- **Kekurangan & Isu UX:**
  - **Layout Form Filter Asimetris & Cacat Susunan Mobile:**
    - Baris 1: Tahun Ajaran (col-md-3), Rombel Kelas (col-md-3), Mapel (col-md-3), Tombol Tampilkan & Reset (col-md-3).
    - Baris 2: Dari Tanggal (col-md-3), Sampai Tanggal (col-md-3). Sisa 6 kolom kosong di sisi kanan desktop.
    - Pada layar mobile (< 768px), elemen akan tersusun secara vertikal sesuai urutan DOM: Pengguna melihat Tahun Ajaran $\rightarrow$ Kelas $\rightarrow$ Mapel $\rightarrow$ **Tombol Tampilkan & Reset** $\rightarrow$ Tanggal Mulai $\rightarrow$ Tanggal Selesai. Tombol aksi berada di tengah-tengah sebelum input tanggal, memicu kebingungan bagi pengguna seluler.
  - **Ketiadaan Fitur Ekspor untuk Guru:** Guru pengampu mata pelajaran seringkali membutuhkan cetak rekapitulasi kehadiran mandiri untuk arsip jurnal guru atau koordinasi dengan wali kelas. Saat ini tombol ekspor PDF/Excel hanya ada di halaman Admin.

---

### C. Role Siswa

#### 1. Riwayat Absensi Siswa (`siswa/absensi/index.blade.php`)
- **Kelebihan:**
  - Desain sangat intuitif dan berpusat pada siswa.
  - Terdapat 5 kartu metrik di bagian atas: 4 kartu status (Hadir, Izin, Sakit, Alpa) dengan warna border khas, serta 1 kartu tingkat persentase kehadiran lengkap dengan latar biru elegan dan ikon pie chart.
  - Memanfaatkan komponen reusable `<x-badge-status-absensi :status="$item->status" />` sehingga label status memiliki ikon pendukung (centang, info, denyut jantung, tanda silang).
  - Tanggal dan jam pertemuan ditampilkan rapi dalam 2 baris terstruktur (`translatedFormat('l, d M Y')` dan jam).
  - Paginasi menggunakan `<x-pagination>`.
- **Kekurangan & Isu UX:**
  - Tabel 7 kolom pada layar smartphone sempit (<375px) masih memicu horizontal scroll. Keterangan guru pengampu dan mata pelajaran dapat dirampingkan untuk tampilan layar kecil.
  - Filter mata pelajaran hanya memiliki 1 dropdown, namun dibungkus dalam form berukuran `col-md-6 col-lg-4` yang meninggalkan banyak ruang kosong di desktop.

---

## 4. Analisis Masalah Tampilan Desktop (> 1024px)

1. **Kerapatan Kolom Tabel Admin Jadwal Pertemuan:**
   - 11 kolom tabel pada `admin/jadwal-pertemuan/index.blade.php` menyebabkan teks topik dan nama mata pelajaran tertekan menjadi sangat sempit di monitor resolusi standar 1366×768 jika sidebar admin dalam posisi terbuka.
2. **Asimetri Grid Filter pada Rekap Guru:**
   - Filter tanggal pada baris kedua hanya menggunakan `col-md-3` + `col-md-3` (total 6 kolom), meninggalkan 6 kolom kosong di sebelah kanan yang terlihat tidak seimbang di monitor lebar.
3. **Pemberian Bobot Visual Tombol Aksi:**
   - Tombol reset filter dengan gaya `btn-outline-danger` menarik perhatian visual (*visual weight*) yang terlalu dominan dibanding tombol submit primer `btn-primary`, menciptakan distraksi fokus pandangan mata.

---

## 5. Analisis Masalah Tampilan Tablet (768px - 1024px) dan Mobile (< 768px)

1. **Ergonomi Input Absensi Guru di Smartphone (Critical Touch UX):**
   - Guru menggunakan ponsel sambil berkeliling kelas untuk mengecek kehadiran siswa secara langsung.
   - Tabel absensi saat ini memiliki lebar total minimum $\approx 880\text{ px}$. Pada layar mobile selebar $375\text{ px} - 414\text{ px}$, guru terpaksa melakukan swipe horizontal ke kanan untuk menekan tombol kehadiran (Hadir/Izin/Sakit/Alpa), lalu swipe ke kiri lagi untuk memastikan nama siswa berikutnya.
   - Ukuran tombol dalam `.btn-group-sm` pada layar sentuh ponsel relatif kecil ($28\text{ px} - 32\text{ px}$ tinggi), di bawah rekomendasi standar aksesibilitas layar sentuh (minimal $44\text{ px} \times 44\text{ px}$ menurut panduan WCAG 2.1).
2. **Kekacauan Urutan DOM pada Form Filter Rekap Guru:**
   - Karena tombol submit berada di baris pertama kolom ke-4, saat Bootstrap meruntuhkan kolom menjadi susunan vertikal pada mobile, tombol muncul **sebelum** kolom tanggal mulai dan tanggal selesai.
3. **Tabel Data Dense Mengalami Potong Horizontal:**
   - Seluruh tabel dibungkus `.table-responsive`. Meskipun mencegah halaman *overflow* rusak secara global, pengguna ponsel harus terus-menerus menggeser tabel untuk membaca kolom sebelah kanan (seperti kolom Aksi dan Status).
   - Pada `admin.jadwal.index`, checkbox bulk select sangat kecil dan rawan salah sentuh (*mis-tap*) pada layar sentuh ponsel.

---

## 6. Analisis Konsistensi Komponen UI

| Komponen | Status Saat Ini | Variasi / Inkonsistensi yang Terjadi | Standar yang Direkomendasikan |
|:---|:---:|:---|:---|
| **Filter Trigger** | ⚠️ Inkonsisten | - Auto-submit `onchange`: `admin.jadwal.index`, `guru.absensi.rekap`<br>- Manual button click: `admin.laporan.absensi`, `siswa.absensi.index`<br>- Campuran: `guru.absensi.index` (select auto, date manual) | Standardisasi: Dropdown kategori (TA, Kelas, Mapel) boleh auto-submit, namun input tanggal **wajib manual submit** via tombol untuk mencegah reload prematur saat memilih kalender mobile. |
| **Tombol Reset** | ❌ Inkonsisten | - `btn-outline-danger` + `bi-x-circle`: `admin.jadwal`, `guru.absensi.index`<br>- `btn-outline-secondary` + `bi-arrow-counterclockwise`: `admin.laporan`<br>- `btn-outline-secondary` + `bi-x-circle`: `guru.absensi.rekap`, `siswa.absensi` | Standardisasi: Gunakan `btn-outline-secondary` dengan ikon `bi-arrow-counterclockwise` atau `bi-x-circle` secara seragam di seluruh filter. Jangan gunakan warna merah (`danger`). |
| **Badge Kehadiran** | ⚠️ Bervariasi | - `<x-badge-status-absensi>`: Badge solid pekat (`bg-success`, `bg-info text-dark`) dengan ikon pada halaman Siswa.<br>- Manual Bootstrap: Badge lembut (`bg-success-subtle text-success`) tanpa ikon pada Rekap Guru dan Laporan Admin. | Standardisasi: Manfaatkan komponen `<x-badge-status-absensi>` untuk semua halaman, atau sediakan opsi prop `:subtle="true"` agar konsisten visualnya. |
| **Paginator Info** | ⚠️ Berbeda | - `<x-pagination>`: Standar Laravel pagination links.<br>- Custom length-aware: Pada `admin.laporan.absensi` menampilkan info *"Menampilkan X sampai Y dari Z siswa"*. | Komponen `<x-pagination>` sudah sangat baik, namun info rangkuman jumlah siswa di laporan admin patut dipertahankan karena sangat informatif. |
| **Alert Boxes** |  Konsisten | Seluruh halaman menggunakan alert Bootstrap tanpa border (`border-0`) dengan ikon Bootstrap dan spasi yang rapi. | Pertahankan. |

---

## 7. Analisis Navigasi dan Kemudahan Penggunaan (Workflow UX)

1. **Alur Input Absensi Guru:**
   - Fitur "Tandai Semua Hadir" adalah keunggulan UX terbaik dalam modul absensi, menghemat waktu guru hingga 80%.
   - **Kelemahan alur:** Tidak ada pengingat atau proteksi jika guru meninggalkan halaman tanpa menekan tombol "Simpan Catatan Absensi". Jika guru terdistraksi di kelas, seluruh centang absensi yang baru dibuat dapat hilang.
2. **Kejelasan Informasi Status Jadwal & Kunci Waktu:**
   - Sistem penguncian jadwal berbasis waktu selesai (`jam_selesai`) bekerja dengan sangat efektif.
   - Peringatan banner warna kuning memberi alasan yang jelas mengapa form berstatus hanya-baca (*read-only*).
3. **Indikator Filter Aktif:**
   - Saat filter aktif, tombol "Reset" muncul secara kondisional. Ini memberikan umpan balik visual yang baik bahwa data yang tampil adalah data tersaring.
4. **Navigasi Breadcrumb:**
   - Semua halaman telah dilengkapi `<x-breadcrumb>` dengan link aktif kembali ke halaman induk, mempermudah navigasi mundur tanpa tombol back browser.

---

## 8. Rekomendasi Perbaikan Komprehensif

### A. Rekomendasi 1: Desain Tampilan Input Absensi Responsif Mobile (Mobile-First Student Card)
Pada `resources/views/guru/absensi/isi.blade.php`:
- Pertahankan tampilan tabel (`d-none d-md-table`) untuk layar desktop dan tablet lebar ($\ge 768\text{ px}$).
- Tambahkan tampilan berbasis kartu siswa (`d-md-none`) khusus untuk layar smartphone ($< 768\text{ px}$).
- Setiap siswa ditampilkan dalam kartu ringkas:
  - Header kartu: Nama Siswa (tebal) & NIS.
  - Body kartu: 4 tombol status kehadiran dalam bentuk *touch-friendly pill buttons* berukuran minimal $42\text{ px}$ tinggi dengan ikon jelas.
  - Catatan/Keterangan dalam input teks yang mudah diketik.
- Dengan solusi ini, guru dapat melakukan absensi dengan satu tangan di ponsel tanpa perlu menggeser horizontal sama sekali.

### B. Rekomendasi 2: Standardisasi Perilaku & Gaya Tombol Filter
- Seragamkan seluruh tombol Reset filter menjadi `btn-outline-secondary` dengan ikon seragam (disarankan `bi-arrow-counterclockwise`).
- Hapus warna `btn-outline-danger` pada tombol reset di `admin/jadwal-pertemuan/index.blade.php` dan `guru/absensi/index.blade.php`.
- Rapikan form filter `guru/absensi/rekap.blade.php`:
  - Kelompokkan filter utama (Tahun Ajaran, Kelas, Mapel) dan filter periode (Tanggal Mulai, Tanggal Selesai).
  - Letakkan blok tombol (Tampilkan & Reset) di posisi akhir formulir agar urutan DOM pada mobile tetap logis (Filter Parameter $\rightarrow$ Tombol Submit).

### C. Rekomendasi 3: Pengamanan Unsaved Changes pada Form Input Absensi
Pada `resources/views/guru/absensi/isi.blade.php`:
- Tambahkan skrip ringan JavaScript `beforeunload` yang mendeteksi perubahan pada radio button atau input catatan.
- Jika form dalam kondisi *dirty* (ada perubahan) dan pengguna mencoba menutup tab atau mengklik link lain sebelum menekan tombol simpan, tampilkan konfirmasi browser: *"Anda memiliki perubahan absensi yang belum disimpan. Yakin ingin meninggalkan halaman ini?"*.
- Reset flag proteksi saat tombol simpan ditekan.

### D. Rekomendasi 4: Peningkatan Komponen Badge Status Presensi
Pada `resources/views/components/badge-status-absensi.blade.php`:
- Tambahkan opsi prop `variant="subtle"` atau `variant="solid"` (default).
- Gunakan komponen ini pada tabel Rekap Guru dan Laporan Admin agar representasi warna status Hadir, Izin, Sakit, dan Alpa seragam 100% di seluruh modul aplikasi.

### E. Rekomendasi 5: Optimalisasi Tabel Data Dense pada Layar Desktop & Mobile
Pada `admin/jadwal-pertemuan/index.blade.php`:
- Ringkas tampilan kolom "Tanggal & Jam" menjadi satu blok vertikal kompak.
- Rampingkan kolom status dengan badge ringkas.
- Pastikan area sentuh checkbox massal memiliki padding yang memadai pada tablet.

---

## 9. Matriks Prioritas Perbaikan

| Prioritas | Item Perbaikan | Lokasi File | Dampak UX | Kompleksitas |
|:---:|:---|:---|:---:|:---:|
| **TINGGI** | Perbaikan susunan grid & urutan DOM filter pada Rekap Absensi Guru | `resources/views/guru/absensi/rekap.blade.php` | Menghilangkan kebingungan input filter tanggal di mobile | Rendah |
| **TINGGI** | Penyediaan tampilan responsif mobile (Student Card) pada form input absensi guru | `resources/views/guru/absensi/isi.blade.php` | Mempermudah guru mengabsen di ruang kelas lewat ponsel | Sedang |
| **TINGGI** | Penambahan dialog konfirmasi unsaved changes (`beforeunload`) saat mengisi absensi | `resources/views/guru/absensi/isi.blade.php` | Mencegah kehilangan data absensi siswa yang belum disimpan | Rendah |
| **SEDANG** | Standardisasi tombol Reset (ubah `btn-outline-danger` menjadi `btn-outline-secondary`) | `admin/jadwal-pertemuan/index.blade.php`<br>`guru/absensi/index.blade.php` | Menghilangkan kesan bahaya/destruktif pada reset filter | Sangat Rendah |
| **SEDANG** | Penyesuaian auto-submit vs manual submit pada filter tanggal agar tidak memicu reload prematur di mobile | `admin/jadwal-pertemuan/index.blade.php`<br>`guru/absensi/index.blade.php` | Mencegah bug reload prematur saat memilih tanggal | Rendah |
| **SEDANG** | Unifikasi komponen `<x-badge-status-absensi>` ke seluruh tabel rekap dan laporan | `components/badge-status-absensi.blade.php`<br>`guru/absensi/rekap.blade.php`<br>`admin/laporan/absensi.blade.php` | Menyamakan bahasa visual status di seluruh role | Rendah |
| **RENDAH** | Optimasi spasi kolom tabel 11 kolom pada Admin Jadwal Pertemuan | `admin/jadwal-pertemuan/index.blade.php` | Meningkatkan kenyamanan membaca data jadwal di desktop | Rendah |
| **RENDAH** | Penyempurnaan lebar form filter pada riwayat absensi siswa | `resources/views/siswa/absensi/index.blade.php` | Estetika tata letak lebih proporsional | Sangat Rendah |

---

## 10. Daftar File Blade, CSS, dan JS yang Terkait

Berikut adalah file yang teridentifikasi untuk disempurnakan pada tahap implementasi berikutnya:

### File View (Blade):
1. `resources/views/guru/absensi/isi.blade.php` (Tampilan mobile student card, touch-friendly radio pills, proteksi `beforeunload`).
2. `resources/views/guru/absensi/rekap.blade.php` (Restrukturisasi baris & kolom grid filter, perbaikan penempatan tombol aksi).
3. `resources/views/admin/jadwal-pertemuan/index.blade.php` (Standardisasi tombol reset, penataan ulang trigger auto-submit tanggal, optimasi kerapatan tabel).
4. `resources/views/guru/absensi/index.blade.php` (Standardisasi tombol reset, harmonisasi filter tanggal).
5. `resources/views/admin/laporan/absensi.blade.php` (Harmonisasi ikon tombol reset, standardisasi badge status).
6. `resources/views/components/badge-status-absensi.blade.php` (Dukungan varian styling `subtle` vs `solid`).

### File CSS / Assets:
- Tidak memerlukan penambahan framework eksternal baru. Seluruh perbaikan dapat diimplementasikan murni memanfaatkan kelas bawaan **Bootstrap 5.3** (`d-none`, `d-md-block`, `btn-group`, `gap-*`, `rounded-*`) dan CSS inline scoped minimal jika diperlukan.

### File JavaScript:
- Script JavaScript murni (*vanilla JS*) yang disisipkan pada `@push('scripts')` di `resources/views/guru/absensi/isi.blade.php` untuk menangani deteksi unsaved changes dan aksi responsif card.

---

## 11. Analisis Komponen Reusable yang Tersedia

Sistem E-Learning telah memiliki pustaka komponen Blade yang siap dipakai:

1. **`<x-card>` (`resources/views/components/card.blade.php`):**
   - Sangat fleksibel, mendukung slot judul (`title`), ikon (`icon`), dan action bar (`action`).
   - Dapat digunakan untuk membungkus kartu siswa pada tampilan mobile.
2. **`<x-breadcrumb>` (`resources/views/components/breadcrumb.blade.php`):**
   - Sudah diterapkan di seluruh halaman dengan standar array `:items`.
3. **`<x-pagination>` (`resources/views/components/pagination.blade.php`):**
   - Siap pakai untuk setiap instance `LengthAwarePaginator`.
4. **`<x-badge-status-absensi>` (`resources/views/components/badge-status-absensi.blade.php`):**
   - Sudah memetakan status `hadir`, `izin`, `sakit`, `alpa` (lengkap dengan singkatan `h`, `i`, `s`, `a`).
   - Perlu sedikit diperkaya agar mendukung mode *subtle* (warna latar transparan lembut) untuk tabel data padat.
5. **`<x-modal-confirm>` (`resources/views/components/modal-confirm.blade.php`):**
   - Digunakan untuk konfirmasi pembatalan atau penghapusan jadwal pertemuan.

---

## 12. Analisis Risiko terhadap Fungsionalitas yang Sudah Ada

Setiap perubahan antarmuka (UI/UX) pada tahap berikutnya memiliki batas-batas toleransi fungsional yang **TIDAK BOLEH** dilanggar:

| Aspek Fungsional | Batasan Ketat & Risiko yang Harus Dicegah | Mitigasi / Pengamanan |
|:---|:---|:---|
| **Form Submission Input Absensi** | Penambahan tampilan mobile kartu siswa tidak boleh mengubah struktur nama input array `absensi[{{ $siswa->id }}][status]` dan `absensi[{{ $siswa->id }}][keterangan]`. | Gunakan mekanisme conditional display (`d-none d-md-table` vs `d-md-none`) dengan input terhubung, atau nonaktifkan (`disabled`) input yang tersembunyi agar tidak mengirim parameter ganda. |
| **Pagination 35 Siswa Admin** | Tampilan web laporan admin harus tetap menjaga batas 35 siswa per halaman hasil optimasi database-level Step 3.3.3. | Jangan mengubah controller atau memodifikasi paginator di Blade. |
| **Ekspor PDF & Excel** | Tombol ekspor harus tetap mempertahankan `request()->except('page')` dan menghasilkan data utuh 100%. | Jangan merusak tautan ekspor saat merapikan header laporan. |
| **Aturan Kunci Batas Waktu** | Mode read-only pada form input guru (`!$isTerbuka`) dan form edit jadwal admin (`$hasAbsensi`) tidak boleh terlepas. | Pastikan kondisi `@if (!$isTerbuka)` tetap melingkupi kontrol tombol simpan dan mengaktifkan atribut `disabled`. |
| **Test Suite Regresi** | 164 automated feature & unit tests (902 assertions) harus tetap lulus 100%. | Seluruh penyesuaian difokuskan pada layer presentasi (Blade/JS), tanpa mengubah kontrak endpoint HTTP atau controller business logic. |

---

## 13. Rekomendasi Urutan Implementasi untuk Tahap Berikutnya

Jika audit ini disetujui, urutan langkah implementasi yang direkomendasikan adalah:

### **Langkah 1: Quick Wins & Konsistensi Komponen (Resiko Sangat Rendah)**
1. Ubah tombol reset filter di `admin/jadwal-pertemuan/index.blade.php` dan `guru/absensi/index.blade.php` dari `btn-outline-danger` menjadi `btn-outline-secondary`.
2. Perbaiki urutan grid filter pada `guru/absensi/rekap.blade.php` agar tombol submit berada di akhir form secara logis pada tampilan desktop maupun mobile.
3. Pisahkan auto-submit: biarkan select box kategori auto-submit, tetapi hindari auto-submit pada input datepicker agar tidak terjadi reload sebelum waktu yang diinginkan pengguna.

### **Langkah 2: Peningkatan Pengalaman Mobile Input Absensi Guru (Nilai Tambah Tinggi)**
1. Implementasikan layout ramah sentuh (*touch-friendly*) untuk form input absensi guru pada layar ponsel (`< 768px`).
2. Sediakan pill buttons yang cukup besar untuk Hadir, Izin, Sakit, Alpa sehingga mudah ditekan jari tanpa salah sentuh.
3. Pasang proteksi dialog `beforeunload` pada form input absensi untuk melindungi dari kehilangan input yang belum disimpan.

### **Langkah 3: Harmonisasi Visual & Penyempurnaan Komponen Badge**
1. Perbarui `<x-badge-status-absensi>` agar mendukung varian visual halus (*subtle*).
2. Terapkan komponen badge terpadu ke seluruh tabel rekap dan riwayat.

### **Langkah 4: Verifikasi & Pengujian Regresi**
1. Jalankan `php artisan test --filter=JadwalAbsensiTest`.
2. Jalankan seluruh test suite (164 tests).
3. Lakukan verifikasi responsivitas visual pada berbagai ukuran layar (Desktop 1920×1080, Tablet 768×1024, Mobile 375×812).

---

> **Status Audit:** Selesai. Dokumen ini disiapkan sebagai dasar persetujuan sebelum implementasi fisik dilakukan. Tidak ada kode aplikasi atau database yang diubah selama proses audit ini.
