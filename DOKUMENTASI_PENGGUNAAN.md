# PANDUAN PENGGUNAAN SISTEM E-LEARNING MH YASIN

Dokumen ini merupakan panduan operasional lengkap untuk sistem **E-Learning MH YASIN**, dibangun dengan standar arsitektur **Laravel 10, MySQL 8.0, Bootstrap 5, Vite, dan DomPDF/Laravel Excel**.

---

## 1. Kredensial Akun Bawaan (Default Seeder)

Sistem menggunakan autentikasi berbasis identitas **NIP (Guru/Admin) atau NIS (Siswa)**:

| Peran | NIP / NIS | Password | Nama Pengguna | Catatan |
|---|---|---|---|---|
| **Admin** | `ADMIN001` | `admin123` | Administrator MH YASIN | Akses penuh master data & laporan |
| **Guru** | `197501012000031001` | `guru123` | Drs. H. Ahmad Dahlan, M.Pd. | Guru Matematika & Wali Kelas VII A |
| **Guru** | `198205122005012003` | `guru123` | Siti Rahmawati, S.Pd. | Guru Bahasa Indonesia |
| **Siswa** | `20240001` | `siswa123` | Muhammad Rizky Pratama | Siswa Kelas VII A |
| **Siswa** | `20240002` | `siswa123` | Aisyah Putri Azzahra | Siswa Kelas VII A |
| **Siswa** | `20240003` - `20240005` | `siswa123` | Budi / Dewi / Fajar | Siswa Kelas VII A |

> [!WARNING]
> Kredensial di atas merupakan akun demo sintetis bawaan (*default seeders*) khusus untuk keperluan pengembangan lokal dan pengujian otomatis. **Dilarang keras** menggunakan akun atau kata sandi ini pada peladen produksi (*production server*). Pastikan seluruh akun operasional nyata dikonfigurasi dengan kata sandi unik dan aman.

---

## 2. Alur Kerja Administrator (`/admin`)

### 2.1 Manajemen Data Akademik
1. **Tahun Ajaran**:
   - Menentukan tahun ajaran dan semester (Ganjil/Genap).
   - Menetapkan satu tahun ajaran sebagai **Aktif** (sistem otomatis menonaktifkan tahun ajaran lainnya).
2. **Mata Pelajaran**:
   - Menambah, mengedit, atau menonaktifkan mata pelajaran kurikulum sekolah.
3. **Rombongan Belajar (Kelas)**:
   - Membuat rombel kelas terikat tahun ajaran tertentu.
   - Menetapkan guru sebagai **Wali Kelas** (dengan aturan unik 1 guru hanya menjadi wali kelas di 1 kelas per tahun ajaran).
   - Menempatkan siswa ke dalam kelas (`SiswaKelas`).
4. **Manajemen Pengguna & Reset Password**:
   - Mendaftarkan akun Admin, Guru, dan Siswa baru.
   - Melakukan **Reset Password** pengguna kembali ke password standar apabila siswa/guru lupa password.
5. **Penugasan Mengajar (Pengajaran)**:
   - Memetakan Guru $\rightarrow$ Mata Pelajaran $\rightarrow$ Rombel Kelas.

### 2.2 Penjadwalan & Laporan
1. **Jadwal Pertemuan**:
   - Input jadwal pertemuan tunggal, atau
   - **Generate Jadwal Otomatis**: Menentukan hari, jam mulai/selesai, rentang tanggal awal s.d. akhir semester, sistem akan mengenerate seluruh pertemuan mingguan secara otomatis.
2. **Laporan & Ekspor**:
   - **Laporan Absensi Siswa**: Matriks rekap kehadiran (Hadir, Izin, Sakit, Alpa) dengan opsi unduh **PDF** dan **Excel (.xlsx)**.
   - **Laporan Rekapitulasi Nilai**: Rekapitulasi nilai akumulatif (Tugas, Kuis, Harian, UTS, UAS, Nilai Akhir) dengan ekspor **PDF** dan **Excel**.

---

## 3. Alur Kerja Guru (`/guru`)

### 3.1 Pembelajaran & Absensi
1. **Jadwal Mengajar**: Memantau jadwal tatap muka/pembelajaran hari ini dan mendatang.
2. **Absensi Siswa**:
   - Mengisi status kehadiran siswa (**Hadir / Izin / Sakit / Alpa**) beserta catatan keterangan.
   - **Fitur Penguncian Otomatis**: Form absensi dikunci secara otomatis setelah jam jadwal selesai (`CheckAbsensiLock`), mencegah manipulasi absensi susulan tanpa izin admin.

### 3.2 Modul Materi & Video Pembelajaran
1. **Materi Dokumen**: Unggah dokumen referensi (PDF, DOCX, PPTX, ZIP, gambar) dengan ukuran hingga 10MB per berkas.
2. **Video Pembelajaran**: Mendukung tautan video YouTube (mendukung format `watch?v=`, `youtu.be/`, Shorts, dan embed URL).

### 3.3 Penugasan & Kuis Daring
1. **Tugas Siswa**:
   - Membuat tugas dengan tenggat waktu dan lampiran file soal.
   - Memilih jenis pengumpulan: **File Berkas**, **Teks Langsung**, atau **Tautan YouTube**.
   - Menilai pengumpulan tugas siswa dan memberikan catatan koreksi.
   - **Publikasi Nilai Tugas**: Nilai baru dapat dipublikasikan ke siswa setelah semua siswa yang mengumpulkan telah dinilai oleh guru.
2. **Kuis Online**:
   - Mengatur durasi kuis (menit), batas waktu mulai & berakhir kuis, serta batas maksimal percobaan siswa (*multi-attempt*).
   - Bank soal mendukung tipe **Pilihan Ganda (PG)** dengan koreksi otomatis, serta **Esai/Isian Singkat** dengan koreksi manual oleh guru.
   - Melihat rekap hasil percobaan dan nilai akhir kuis siswa.

### 3.4 Input Nilai Evaluasi & Forum Diskusi
1. **Rekap & Input Nilai**:
   - Menginput nilai berkala: **Harian**, **UTS**, **UAS**, atau **Nilai Akhir Rapor**.
   - Melihat visualisasi nilai rapor siswa per kelas.
2. **Forum Diskusi Kelas**:
   - Membuka topik diskusi tanya jawab baru per kelas & mata pelajaran.
   - Merespons pertanyaan siswa dan mengelola moderasi postingan.

---

## 4. Alur Kerja Siswa (`/siswa`)

1. **Dashboard Siswa**:
   - Menampilkan status rombel kelas, nama wali kelas, dan ringkasan kehadiran semester berjalan.
   - Menampilkan jadwal pelajaran hari ini, tugas yang mendekati tenggat waktu, dan kuis yang sedang aktif.
2. **Materi & Video**:
   - Mengunduh materi pembelajaran yang dibagikan guru.
   - Menonton video pengantar materi langsung dari aplikasi.
3. **Pengumpulan Tugas**:
   - Mengirim tugas berupa berkas file, penulisan esai teks di editor, atau mencantumkan tautan video karya di YouTube.
   - Memantau status pengumpulan (Tepat Waktu / Terlambat) dan nilai serta umpan balik dari guru setelah dipublikasikan.
4. **Pengerjaan Kuis Berbatas Waktu**:
   - Mengerjakan kuis daring dengan hitungan mundur otomatis (*live timer countdown*).
   - Sistem auto-submit saat waktu habis.
   - Pengerjaan ulang diperbolehkan apabila kuota percobaan kuis masih tersedia.
5. **Rekapitulasi Nilai**:
   - Memantau capaian nilai tugas, kuis, nilai ujian, serta predikat mutu (A, B, C, D).
6. **Forum Diskusi**:
   - Mengajukan pertanyaan terkait materi kepada guru dan berdiskusi secara interaktif dengan teman sekelas.

---

## 5. Fitur Notifikasi In-App (`NotifikasiService` & Observer)

Sistem dilengkapi pemberitahuan otomatis di bilah navigasi (*Navbar Notification Bell*):
- **Tugas Baru**: Otomatis terkirim ke seluruh siswa di kelas saat guru menerbitkan tugas.
- **Kuis Baru**: Otomatis terkirim ke seluruh siswa saat kuis baru dibuka.
- **Publikasi Nilai**: Diberitahukan kepada siswa saat guru mempublikasikan evaluasi nilai tugas.
- **Topik & Balasan Forum**: Notifikasi otomatis dikirimkan ke guru pengampu dan peserta diskusi.
- Terdapat halaman pusat notifikasi (`/notifikasi`) dengan filter status belum dibaca dan opsi *Tandai Semua Dibaca*.

---

## 6. Verifikasi & Pengujian Sistem

Sistem dilengkapi rangkaian pengujian otomatis (*Automated Feature Tests*) mencakup seluruh sprint:
- `tests/Feature/AuthTest.php`: Login NIP/NIS, hak akses role, dan logout.
- `tests/Feature/AdminCoreTest.php`: CRUD Master data, Tahun Ajaran, Kelas, Siswa, Pengajaran, Pengguna.
- `tests/Feature/JadwalAbsensiTest.php`: Generate pola jadwal, absensi guru, lock middleware, riwayat siswa, ekspor PDF & Excel.
- `tests/Feature/MateriVideoTest.php`: Upload materi, YouTube video embed, unduh materi oleh siswa.
- `tests/Feature/TugasKuisTest.php`: Submit tugas, publikasi nilai, auto-score kuis PG, koreksi isian manual, multi-attempt.
- `tests/Feature/NilaiForumTest.php`: Input nilai guru, rekap nilai siswa, laporan PDF/Excel, forum diskusi.
- `tests/Feature/NotifikasiTest.php`: Pengiriman notifikasi, navbar dropdown, observer trigger otomatis.

Menjalankan pengujian:
```bash
php vendor/phpunit/phpunit/phpunit tests/Feature/
```
Hasil: **70 test passed (100%), 260 assertions**.

---

## 7. Palet Warna & Desain Antarmuka

Desain visual aplikasi telah disesuaikan secara konsisten mengikuti arahan:
- **Hijau (Primary & Success)**: `#15803d` / `#16a34a` (nuansa edukatif, islami, dan ramah pengguna).
- **Putih (Background & Surface)**: `#ffffff`.
- **Hitam (Typography & Headings)**: `#111827`.
- **Abu-Abu (Borders, Muted Text, Light Fill)**: `#64748b`, `#f8fafc`, `#e2e8f0`.
