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

            // 4. Setelah pemeriksaan awal lolos, paksa koneksi testing menggunakan 'elearning_test'
            config(['database.connections.mysql.database' => 'elearning_test']);
        });

        // Eksekusi Kernel bootstrap (LoadConfiguration -> Early Guard -> RegisterProviders -> BootProviders)
        $app->make(Kernel::class)->bootstrap();

        // -----------------------------------------------------------------
        // SAFETY GUARD ISOLASI DATABASE TESTING (FASE 2: PASCA-BOOTSTRAP)
        // -----------------------------------------------------------------
        // 5. Jalankan DB::purge('mysql') segera setelah bootstrap selesai
        \Illuminate\Support\Facades\DB::purge('mysql');

        // 6. Verifikasi akhir pasca-override: pastikan tidak ada koneksi yang mengarah ke 'elearning'
        // dan koneksi mysql benar-benar bernilai 'elearning_test'
        $postConnections = config('database.connections', []);
        foreach ($postConnections as $name => $conn) {
            if (isset($conn['database']) && strtolower(trim((string)$conn['database'])) === 'elearning') {
                throw new \RuntimeException(
                    "PERINGATAN KEAMANAN: Koneksi '{$name}' pasca-konfigurasi masih mengarah ke database utama 'elearning'. " .
                    "Eksekusi dihentikan!"
                );
            }
        }

        if (config('database.connections.mysql.database') !== 'elearning_test') {
            throw new \RuntimeException(
                "PERINGATAN KEAMANAN: Gagal menetapkan database pengujian ke 'elearning_test'. Eksekusi dihentikan!"
            );
        }

        return $app;
    }
}
