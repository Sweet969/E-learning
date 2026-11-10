<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\MataPelajaranController;
use App\Http\Controllers\Admin\PengajaranController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\TahunAjaranController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Siswa\DashboardController as SiswaDashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — E-Learning M. HYASIN
|--------------------------------------------------------------------------
*/

// Root redirect
Route::get('/', function () {
    if (Auth::check()) {
        return match (Auth::user()->role) {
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
    });

// ==========================================
// GURU ROUTES (role: guru)
// ==========================================
Route::middleware(['auth', 'role:guru'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {
        Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');
    });

// ==========================================
// SISWA ROUTES (role: siswa)
// ==========================================
Route::middleware(['auth', 'role:siswa'])
    ->prefix('siswa')
    ->name('siswa.')
    ->group(function () {
        Route::get('/dashboard', [SiswaDashboardController::class, 'index'])->name('dashboard');
    });
