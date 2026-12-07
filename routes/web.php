<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\JadwalPertemuanController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\KoreksiNilaiController as AdminKoreksiNilaiController;
use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\Admin\MataPelajaranController;
use App\Http\Controllers\Admin\PengajaranController;
use App\Http\Controllers\Admin\PengaturanController as AdminPengaturanController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\TahunAjaranController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Guru\AbsensiController as GuruAbsensiController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\ForumController as GuruForumController;
use App\Http\Controllers\Guru\JadwalController as GuruJadwalController;
use App\Http\Controllers\Guru\KuisController as GuruKuisController;
use App\Http\Controllers\Guru\MateriController as GuruMateriController;
use App\Http\Controllers\Guru\MapelController as GuruMapelController;
use App\Http\Controllers\Guru\NilaiController as GuruNilaiController;
use App\Http\Controllers\Guru\RaporController as GuruRaporController;
use App\Http\Controllers\Guru\TugasController as GuruTugasController;
use App\Http\Controllers\Guru\VideoController as GuruVideoController;
use App\Http\Controllers\Siswa\AbsensiController as SiswaAbsensiController;
use App\Http\Controllers\Siswa\DashboardController as SiswaDashboardController;
use App\Http\Controllers\Siswa\ForumController as SiswaForumController;
use App\Http\Controllers\Siswa\JadwalController as SiswaJadwalController;
use App\Http\Controllers\Siswa\KuisController as SiswaKuisController;
use App\Http\Controllers\Siswa\MapelController as SiswaMapelController;
use App\Http\Controllers\Siswa\MateriController as SiswaMateriController;
use App\Http\Controllers\Siswa\NilaiController as SiswaNilaiController;
use App\Http\Controllers\Siswa\TugasController as SiswaTugasController;
use App\Http\Controllers\Siswa\VideoController as SiswaVideoController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — E-Learning MH YASIN
|--------------------------------------------------------------------------
*/

// Demo loopback-only health check
Route::get('/_demo-health', function (\Illuminate\Http\Request $request) {
    if (!app()->environment('demo') || !in_array($request->ip(), ['127.0.0.1', '::1'], true)) {
        abort(404);
    }
    $actualDb = \Illuminate\Support\Facades\DB::selectOne('SELECT DATABASE() AS db')->db ?? null;

    return response()->json([
        'status'      => $actualDb === 'elearning_ui_stress_20261129' ? 'ok' : 'mismatch',
        'mode'        => 'DEMO',
        'environment' => app()->environment(),
        'database'    => $actualDb,
    ]);
})->name('demo.health');

// Root redirect
Route::get('/', function () {
    if (Auth::check()) {
        $user = Auth::user();
        if (!$user->is_active) {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return redirect()->route('login')->with('error', 'Akun Anda dinonaktifkan. Silakan hubungi Administrator sekolah.');
        }

        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'guru'  => redirect()->route('guru.dashboard'),
            'siswa' => redirect()->route('siswa.dashboard'),
            default => redirect()->route('login'),
        };
    }
    return redirect()->route('login');
});

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});

// Authenticated Logout Route
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ==========================================
// ADMIN ROUTES (role: admin)
// ==========================================
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // 1. Tahun Ajaran
        Route::post('tahun-ajaran/{tahun_ajaran}/toggle-aktif', [TahunAjaranController::class, 'toggleAktif'])->name('tahun-ajaran.toggle-aktif');
        Route::resource('tahun-ajaran', TahunAjaranController::class)->except(['show']);

        // 2. Mata Pelajaran
        Route::resource('mapel', MataPelajaranController::class)->except(['show']);

        // 3. Rombel Kelas & Penempatan Siswa
        Route::get('kelas/{kelas}/siswa', [KelasController::class, 'siswa'])->name('kelas.siswa');
        Route::post('kelas/{kelas}/siswa', [KelasController::class, 'addSiswa'])->name('kelas.siswa.add');
        Route::delete('kelas/{kelas}/siswa/{siswa}', [KelasController::class, 'removeSiswa'])->name('kelas.siswa.remove');
        Route::resource('kelas', KelasController::class)->parameters(['kelas' => 'kelas'])->except(['show']);

        // 4. Pengguna (Admin, Guru, Siswa) & Reset Password
        Route::post('users/{pengguna}/reset-password', [PenggunaController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('users/{pengguna}/toggle-active', [PenggunaController::class, 'toggleActive'])->name('users.toggle-active');
        Route::resource('users', PenggunaController::class)->parameters(['users' => 'pengguna'])->except(['show']);

        // 5. Penugasan Guru (Pengajaran)
        Route::resource('pengajaran', PengajaranController::class)->except(['show']);

        // 6. Pola Jadwal & Jadwal Pertemuan
        Route::get('jadwal/pola', [JadwalPertemuanController::class, 'polaIndex'])->name('jadwal.pola.index');
        Route::get('jadwal/pola/create', [JadwalPertemuanController::class, 'polaCreate'])->name('jadwal.pola.create');
        Route::post('jadwal/pola', [JadwalPertemuanController::class, 'polaStore'])->name('jadwal.pola.store');
        Route::get('jadwal/pola/{pola}/edit', [JadwalPertemuanController::class, 'polaEdit'])->name('jadwal.pola.edit');
        Route::put('jadwal/pola/{pola}', [JadwalPertemuanController::class, 'polaUpdate'])->name('jadwal.pola.update');
        Route::post('jadwal/pola/{pola}/generate', [JadwalPertemuanController::class, 'polaGenerate'])->name('jadwal.pola.generate');
        Route::post('jadwal/pola/{pola}/sync', [JadwalPertemuanController::class, 'polaSync'])->name('jadwal.pola.sync');
        Route::delete('jadwal/pola/{pola}', [JadwalPertemuanController::class, 'polaDestroy'])->name('jadwal.pola.destroy');
        Route::post('jadwal/bulk-konfirmasi', [JadwalPertemuanController::class, 'bulkKonfirmasi'])->name('jadwal.bulk-konfirmasi');
        Route::post('jadwal/{jadwal}/konfirmasi', [JadwalPertemuanController::class, 'konfirmasi'])->name('jadwal.konfirmasi');
        Route::post('jadwal/{jadwal}/batalkan', [JadwalPertemuanController::class, 'batalkan'])->name('jadwal.batalkan');
        Route::resource('jadwal', JadwalPertemuanController::class)->parameters(['jadwal' => 'jadwal'])->except(['show']);

        // 7. Laporan Absensi & Koreksi Presensi Admin (R7)
        Route::get('laporan/absensi', [AdminLaporanController::class, 'absensi'])->name('laporan.absensi');
        Route::get('laporan/absensi/pdf', [AdminLaporanController::class, 'exportAbsensiPdf'])->name('laporan.absensi.pdf');
        Route::get('laporan/absensi/excel', [AdminLaporanController::class, 'exportAbsensiExcel'])->name('laporan.absensi.excel');
        Route::put('laporan/absensi/{jadwal}/koreksi', [AdminLaporanController::class, 'koreksiAbsensi'])->name('laporan.absensi.koreksi');
        Route::post('laporan/absensi/{jadwal}/koreksi', [AdminLaporanController::class, 'koreksiAbsensi'])->name('laporan.absensi.koreksi.post');
        Route::get('laporan/absensi/{jadwal}/riwayat', [AdminLaporanController::class, 'riwayatAbsensi'])->name('laporan.absensi.riwayat');

        // 8. Laporan Nilai
        Route::get('laporan/nilai', [AdminLaporanController::class, 'nilai'])->name('laporan.nilai');
        Route::get('laporan/nilai/pdf', [AdminLaporanController::class, 'exportNilaiPdf'])->name('laporan.nilai.pdf');
        Route::get('laporan/nilai/excel', [AdminLaporanController::class, 'exportNilaiExcel'])->name('laporan.nilai.excel');

        // 7. Koreksi Nilai Administratif
        Route::prefix('koreksi-nilai')->name('koreksi.')->group(function () {
            Route::get('/', [AdminKoreksiNilaiController::class, 'index'])->name('index');
            Route::get('tugas/{pengumpulan}/riwayat', [AdminKoreksiNilaiController::class, 'riwayatTugas'])->name('tugas.riwayat');
            Route::post('tugas/{pengumpulan}', [AdminKoreksiNilaiController::class, 'koreksiTugas'])->name('tugas.update');
            Route::get('kuis/{jawaban}/riwayat', [AdminKoreksiNilaiController::class, 'riwayatKuis'])->name('kuis.riwayat');
            Route::post('kuis/{jawaban}', [AdminKoreksiNilaiController::class, 'koreksiKuis'])->name('kuis.update');
        });

        // 9. Pengaturan Sistem (R1)
        Route::prefix('pengaturan')->name('pengaturan.')->group(function () {
        Route::get('absensi', [AdminPengaturanController::class, 'absensi'])->name('absensi');
        Route::put('absensi', [AdminPengaturanController::class, 'updateAbsensi'])->name('absensi.update');
        Route::post('absensi', [AdminPengaturanController::class, 'updateAbsensi'])->name('absensi.store');
        Route::get('penilaian', [AdminPengaturanController::class, 'penilaian'])->name('penilaian');
        Route::put('penilaian', [AdminPengaturanController::class, 'updatePenilaian'])->name('penilaian.update');
        });
    });

// ==========================================
// GURU ROUTES (role: guru)
// ==========================================
Route::middleware(['auth', 'role:guru'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {
        Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');

        // Ruang Mapel Guru (Kelas & Mapel Saya)
        // Daftar kelas & mapel kini digabung ke Jadwal & Mapel Saya (URL lama dialihkan)
        Route::get('mapel', fn () => redirect()->route('guru.jadwal.index'))->name('mapel.index');
        Route::get('mapel/{pengajaran}', [GuruMapelController::class, 'show'])->name('mapel.show');

        // Jadwal Mengajar Guru
        Route::get('jadwal', [GuruJadwalController::class, 'index'])->name('jadwal.index');

        // Absensi Guru
        Route::get('absensi', [GuruAbsensiController::class, 'index'])->name('absensi.index');
        // Rekap absensi kini menjadi tab pada halaman absensi (URL lama dialihkan)
        Route::get('absensi/rekap', fn (\Illuminate\Http\Request $request) => redirect()->route(
            'guru.absensi.index',
            array_merge($request->query(), ['tampilan' => 'rekap'])
        ))->name('absensi.rekap');
        Route::get('absensi/{jadwal}', [GuruAbsensiController::class, 'isi'])->name('absensi.isi');
        Route::post('absensi/{jadwal}', [GuruAbsensiController::class, 'simpan'])
            ->middleware('absensi.lock')
            ->name('absensi.simpan');

        // Materi Guru
        Route::get('materi/{materi}/download', [GuruMateriController::class, 'download'])->name('materi.download');
        Route::resource('materi', GuruMateriController::class)->except(['show']);

        // Video Pembelajaran Guru
        Route::get('video/{video}/stream', [GuruVideoController::class, 'stream'])->name('video.stream');
        Route::resource('video', GuruVideoController::class)->except(['show']);

        // Tugas Guru
        Route::get('tugas/{tugas}/download-soal', [GuruTugasController::class, 'downloadSoal'])->name('tugas.download-soal');
        Route::get('tugas/{tugas}/pengumpulan/{pengumpulan}/download', [GuruTugasController::class, 'downloadJawaban'])->name('tugas.download-jawaban');
        Route::get('tugas/{tugas}/penilaian', [GuruTugasController::class, 'penilaian'])->name('tugas.penilaian');
        Route::post('tugas/{tugas}/penilaian/{pengumpulan}', [GuruTugasController::class, 'simpanNilai'])->name('tugas.nilai');
        Route::get('tugas/{tugas}/pengumpulan/{pengumpulan}/riwayat', [GuruTugasController::class, 'riwayatNilai'])->name('tugas.riwayat-nilai');
        Route::post('tugas/{tugas}/publish', [GuruTugasController::class, 'publish'])->name('tugas.publish');
        Route::post('tugas/{tugas}/unpublish', [GuruTugasController::class, 'unpublish'])->name('tugas.unpublish');
        Route::resource('tugas', GuruTugasController::class)->parameters(['tugas' => 'tugas'])->except(['show']);

        // Kuis Guru
        Route::get('kuis/{kuis}/soal', [GuruKuisController::class, 'soal'])->name('kuis.soal');
        Route::post('kuis/{kuis}/soal', [GuruKuisController::class, 'storeSoal'])->name('kuis.soal.store');
        Route::delete('kuis/{kuis}/soal/{soal}', [GuruKuisController::class, 'destroySoal'])->name('kuis.soal.destroy');
        Route::get('kuis/{kuis}/hasil', [GuruKuisController::class, 'hasil'])->name('kuis.hasil');
        Route::get('kuis/{kuis}/hasil/{hasilKuis}', [GuruKuisController::class, 'detailHasil'])->name('kuis.hasil.detail');
        Route::post('kuis/{kuis}/hasil/{hasilKuis}/reset-sesi', [GuruKuisController::class, 'resetSesi'])
            ->middleware('throttle:ujian-reset-sesi')
            ->name('kuis.reset-sesi');
        Route::post('kuis/{kuis}/hasil/nilai/{jawaban}', [GuruKuisController::class, 'nilaiIsian'])->name('kuis.nilai.isian');
        Route::get('kuis/{kuis}/jawaban/{jawaban}/riwayat', [GuruKuisController::class, 'riwayatNilai'])->name('kuis.riwayat-nilai');
        Route::post('kuis/{kuis}/publish', [GuruKuisController::class, 'publish'])->name('kuis.publish');
        Route::post('kuis/{kuis}/unpublish', [GuruKuisController::class, 'unpublish'])->name('kuis.unpublish');
        Route::post('kuis/{kuis}/terbitkan', [GuruKuisController::class, 'terbitkan'])->name('kuis.terbitkan');
        Route::post('kuis/{kuis}/tarik', [GuruKuisController::class, 'tarik'])->name('kuis.tarik');
        Route::post('kuis/generate-token', [GuruKuisController::class, 'generateToken'])->name('kuis.generate-token');
        Route::post('kuis/{kuis}/regenerate-token', [GuruKuisController::class, 'regenerateToken'])->name('kuis.regenerate-token');
        Route::resource('kuis', GuruKuisController::class)->parameters(['kuis' => 'kuis'])->except(['show']);

        // Nilai Guru
        Route::get('nilai', [GuruNilaiController::class, 'index'])->name('nilai.index');
        Route::get('nilai/{pengajaran}/input', [GuruNilaiController::class, 'input'])->name('nilai.input');
        Route::post('nilai/{pengajaran}/simpan', [GuruNilaiController::class, 'simpan'])->name('nilai.simpan');

        // E-Rapor Wali Kelas (hanya wali kelas pada TA aktif)
        Route::get('rapor', [GuruRaporController::class, 'index'])->name('rapor.index');
        Route::get('rapor/{siswa}', [GuruRaporController::class, 'show'])->name('rapor.show');
        Route::put('rapor/{siswa}/catatan', [GuruRaporController::class, 'simpanCatatan'])->name('rapor.catatan');
        Route::get('rapor/{siswa}/cetak', [GuruRaporController::class, 'cetak'])->name('rapor.cetak');

        // Forum Diskusi Guru
        Route::get('forum', [GuruForumController::class, 'index'])->name('forum.index');
        Route::get('forum/create', [GuruForumController::class, 'create'])->name('forum.create');
        Route::post('forum', [GuruForumController::class, 'store'])->name('forum.store');
        Route::get('forum/{forum}', [GuruForumController::class, 'show'])->name('forum.show');
        Route::post('forum/{forum}/reply', [GuruForumController::class, 'reply'])->name('forum.reply');
        Route::delete('forum/{forum}', [GuruForumController::class, 'destroy'])->name('forum.destroy');
    });

// ==========================================
// SISWA ROUTES (role: siswa)
// ==========================================
Route::middleware(['auth', 'role:siswa'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function () {
        Route::get('/dashboard', [SiswaDashboardController::class, 'index'])->name('dashboard');

        // Ruang Mapel Siswa
        Route::get('mapel', [SiswaMapelController::class, 'index'])->name('mapel.index');
        Route::get('mapel/{pengajaran}', [SiswaMapelController::class, 'show'])->name('mapel.show');

        // Jadwal Pelajaran Siswa
        Route::get('jadwal', [SiswaJadwalController::class, 'index'])->name('jadwal.index');

        // Riwayat Absensi Siswa
        Route::get('absensi', [SiswaAbsensiController::class, 'index'])->name('absensi.index');

        // Materi Pembelajaran Siswa
        Route::get('materi', [SiswaMateriController::class, 'index'])->name('materi.index');
        Route::get('materi/{materi}/download', [SiswaMateriController::class, 'download'])->name('materi.download');

        // Video Pembelajaran Siswa
        Route::get('video', [SiswaVideoController::class, 'index'])->name('video.index');
        Route::get('video/{video}/stream', [SiswaVideoController::class, 'stream'])->name('video.stream');

        // Tugas Siswa
        Route::get('tugas', [SiswaTugasController::class, 'index'])->name('tugas.index');
        Route::get('tugas/{tugas}', [SiswaTugasController::class, 'show'])->name('tugas.show');
        Route::post('tugas/{tugas}', [SiswaTugasController::class, 'submit'])->name('tugas.submit');
        Route::get('tugas/{tugas}/download-soal', [SiswaTugasController::class, 'downloadSoal'])->name('tugas.download-soal');
        Route::get('tugas/{tugas}/download-jawaban', [SiswaTugasController::class, 'downloadJawaban'])->name('tugas.download-jawaban');

        // Kuis Siswa
        Route::get('kuis', [SiswaKuisController::class, 'index'])->name('kuis.index');
        Route::post('kuis/{kuis}/mulai', [SiswaKuisController::class, 'mulai'])->name('kuis.mulai');
        Route::get('kuis/{kuis}/kerjakan/{hasilKuis}', [SiswaKuisController::class, 'kerjakan'])->name('kuis.kerjakan');
        Route::post('kuis/{kuis}/kerjakan/{hasilKuis}/autosave', [SiswaKuisController::class, 'autosave'])
            ->middleware('throttle:kuis-autosave')
            ->name('kuis.autosave');
        Route::post('kuis/{kuis}/kerjakan/{hasilKuis}/keluar', [SiswaKuisController::class, 'abandon'])
            ->middleware('throttle:kuis-submit')
            ->name('kuis.abandon');
        Route::post('kuis/{kuis}/kerjakan/{hasilKuis}', [SiswaKuisController::class, 'submit'])
            ->middleware('throttle:kuis-submit')
            ->name('kuis.submit');
        Route::get('kuis/{kuis}/selesai/{hasilKuis}', [SiswaKuisController::class, 'selesai'])->name('kuis.selesai');

        // Nilai Siswa
        Route::get('nilai', [SiswaNilaiController::class, 'index'])->name('nilai.index');

        // Forum Diskusi Siswa
        Route::get('forum', [SiswaForumController::class, 'index'])->name('forum.index');
        Route::get('forum/create', [SiswaForumController::class, 'create'])->name('forum.create');
        Route::post('forum', [SiswaForumController::class, 'store'])->name('forum.store');
        Route::get('forum/{forum}', [SiswaForumController::class, 'show'])->name('forum.show');
        Route::post('forum/{forum}/reply', [SiswaForumController::class, 'reply'])->name('forum.reply');
        Route::delete('forum/{forum}', [SiswaForumController::class, 'destroy'])->name('forum.destroy');
    });

// ==========================================
// SHARED AUTHENTICATED ROUTES
// ==========================================
Route::middleware(['auth', 'role:admin,guru,siswa'])->group(function () {
    // Profil Pengguna & Ganti Password Mandiri (Revisi R9)
    Route::get('profil', [ProfileController::class, 'show'])->name('profil.show');
    Route::put('profil', [ProfileController::class, 'updateProfile'])->name('profil.update');
    Route::put('profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password.update');
    Route::get('profil/avatar', [ProfileController::class, 'avatar'])->name('profil.avatar');

    Route::get('notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');
    Route::post('notifikasi/tandai-semua', [NotifikasiController::class, 'tandaiSemuaDibaca'])->name('notifikasi.tandai-semua');

    // Session Management & Keep-Alive (R10)
    Route::post('session/refresh', [App\Http\Controllers\Auth\SessionController::class, 'refresh'])
        ->middleware('throttle:60,1')
        ->name('session.refresh');
    Route::get('session/check', [App\Http\Controllers\Auth\SessionController::class, 'check'])
        ->middleware('throttle:60,1')
        ->name('session.check');
});
