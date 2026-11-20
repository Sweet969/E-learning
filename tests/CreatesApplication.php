<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        // -----------------------------------------------------------------
        // SAFETY GUARD ISOLASI DATABASE TESTING (FASE 1: PRE-PROVIDERS)
        // -----------------------------------------------------------------
        // Dipasang sebelum Kernel::bootstrap() dipanggil.
        // Event ini terpanggil tepat saat LoadConfiguration selesai,
        // SEBELUM RegisterProviders dan SEBELUM BootProviders (boot service provider).
        $app['events']->listen('bootstrapped: Illuminate\Foundation\Bootstrap\LoadConfiguration', function ($app) {
            // 1. Periksa konfigurasi cache Laravel (bootstrap/cache/config.php).
            // Jangan menghapus atau mengubah cache produksi secara otomatis; batalkan pengujian jika mengarah ke 'elearning'.
            if ($app->configurationIsCached()) {
                $cachedDb = config('database.connections.mysql.database');
                if (strtolower(trim((string)$cachedDb)) === 'elearning') {
                    throw new \RuntimeException(
                        "PERINGATAN KEAMANAN: Terdeteksi cache konfigurasi Laravel (bootstrap/cache/config.php) " .
                        "yang mengarah ke database utama 'elearning'. Pengujian dibatalkan otomatis demi melindungi data produksi!"
                    );
                }
            }

            // 2. Pastikan koneksi default yang digunakan adalah 'mysql'
            $defaultConn = config('database.default');
            if ($defaultConn !== 'mysql') {
                throw new \RuntimeException(
                    "PERINGATAN KEAMANAN: Koneksi default pengujian harus 'mysql', tetapi terdeteksi '{$defaultConn}'. Eksekusi dihentikan!"
                );
            }

            // 3. Periksa seluruh koneksi database yang tersedia SEBELUM override.
            // Jika ada koneksi yang mengarah ke database utama 'elearning', hentikan seketika sebelum service provider aktif.
            $connections = config('database.connections', []);
            foreach ($connections as $name => $conn) {
                if (isset($conn['database']) && strtolower(trim((string)$conn['database'])) === 'elearning') {
                    throw new \RuntimeException(
                        "PERINGATAN KEAMANAN: Koneksi '{$name}' terkonfigurasi ke database utama 'elearning'. " .
                        "Pengujian dibatalkan sebelum Service Provider didaftarkan/dijalankan!"
                    );
                }
            }

            // 4. Tentukan target database pengujian dengan dukungan Scratch Database Allowlist
            $targetDb = (string) (env('DB_DATABASE') ?: config('database.connections.mysql.database'));
            $targetDb = strtolower(trim($targetDb));

            // FAIL-CLOSED: Tolak mutlak jika membidik database utama 'elearning' atau kosong
            if ($targetDb === 'elearning' || $targetDb === '') {
                throw new \RuntimeException(
                    "PERINGATAN KEAMANAN: Target database testing tidak boleh 'elearning' atau kosong! Eksekusi dibatalkan demi melindungi data produksi."
                );
            }

            // ALLOWLIST VALIDATION:
            // 1) 'elearning_test' (database pengujian standar)
            // 2) Scratch databases resmi: format 'elearning_r2_6_<digit>_<suffix>'
            $isStandard = ($targetDb === 'elearning_test');
            $isAllowedScratch = (bool) preg_match('/^elearning_r2_6(_\d+)*_[a-z0-9_]+$/', $targetDb);

            if (!$isStandard && !$isAllowedScratch) {
                throw new \RuntimeException(
                    "PERINGATAN KEAMANAN: Database '{$targetDb}' tidak terdaftar dalam allowlist testing! " .
                    "Hanya 'elearning_test' atau scratch database resmi ('elearning_r2_6_*') yang diizinkan."
                );
            }

            config(['database.connections.mysql.database' => $targetDb]);
        });

        // Eksekusi Kernel bootstrap (LoadConfiguration -> Early Guard -> RegisterProviders -> BootProviders)
        $app->make(Kernel::class)->bootstrap();

        // -----------------------------------------------------------------
        // SAFETY GUARD ISOLASI DATABASE TESTING (FASE 2: PASCA-BOOTSTRAP)
        // -----------------------------------------------------------------
        \Illuminate\Support\Facades\DB::purge('mysql');

        // 6. Verifikasi akhir pasca-override: pastikan tidak ada koneksi yang mengarah ke 'elearning'
        // dan koneksi mysql benar-benar sesuai allowlist
        $activeDb = config('database.connections.mysql.database');
        if (strtolower(trim((string)$activeDb)) === 'elearning') {
            throw new \RuntimeException(
                "PERINGATAN KEAMANAN: Koneksi pasca-konfigurasi mengarah ke database utama 'elearning'. " .
                "Eksekusi dihentikan!"
            );
        }

        $isStandard = ($activeDb === 'elearning_test');
        $isAllowedScratch = (bool) preg_match('/^elearning_r2_6(_\d+)*_[a-z0-9_]+$/', $activeDb);
        if (!$isStandard && !$isAllowedScratch) {
            throw new \RuntimeException(
                "PERINGATAN KEAMANAN: Database aktif '{$activeDb}' tidak valid dalam allowlist testing. Eksekusi dihentikan!"
            );
        }

        return $app;
    }
}
