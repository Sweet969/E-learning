<?php

namespace App\Console\Commands;

use App\Models\Materi;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateFilesToPrivate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'files:migrate-to-private
                            {--dry-run : Menjalankan simulasi tanpa menyalin berkas ke private storage}
                            {--force : Menjalankan migrasi fisik penyalinan berkas}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrasi berkas pembelajaran (materi, soal, jawaban) dari public storage ke private storage secara aman dan terverifikasi';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = $this->option('dry-run') || !$this->option('force');

        if ($isDryRun) {
            $this->info('=====================================================');
            $this->info(' MODE: DRY-RUN (Simulasi - Tidak ada berkas disalin) ');
            $this->info('=====================================================');
        } else {
            $this->warn('=====================================================');
            $this->warn(' MODE: LIVE MIGRATION (Penyalinan & Verifikasi)       ');
            $this->warn('=====================================================');
        }

        $sourceDisk = Storage::disk('public');
        $targetDisk = Storage::disk('private');

        $items = $this->collectAllFileReferences();

        if (empty($items)) {
            $this->info('Tidak ditemukan referensi berkas dalam basis data.');
            return self::SUCCESS;
        }

        $headers = ['Kategori', 'ID Record', 'Path Berkas', 'Ukuran', 'Status Sumber', 'Status Target', 'Hasil'];
        $rows = [];

        $totalRecords = count($items);
        $foundOnSource = 0;
        $missingOnSource = 0;
        $alreadyMigrated = 0;
        $migratedSuccess = 0;
        $migrationFailed = 0;
        $conflicts = 0;
        $candidateCleanup = [];

        foreach ($items as $item) {
            $category = $item['category'];
            $id = $item['id'];
            $path = $item['path'];

            $existsOnSource = $sourceDisk->exists($path);
            $existsOnTarget = $targetDisk->exists($path);

            $sourceSize = $existsOnSource ? $sourceDisk->size($path) : 0;
            $sourceSizeFormatted = $existsOnSource ? number_format($sourceSize / 1024, 2) . ' KB' : '-';

            $statusSource = $existsOnSource ? 'DITEMUKAN' : 'HILANG';
            $statusTarget = $existsOnTarget ? 'ADA' : 'BELUM';
            $result = 'PENDING';

            if (!$existsOnSource) {
                $missingOnSource++;
                if ($existsOnTarget) {
                    $result = 'TERSEDIA DI PRIVATE (Sumber sudah bersih)';
                } else {
                    $result = 'FILE HILANG DI KEDUA DISK';
                }
            } else {
                $foundOnSource++;
                $sourceHash = hash('sha256', $sourceDisk->get($path));

                if ($existsOnTarget) {
                    $targetSize = $targetDisk->size($path);
                    $targetHash = hash('sha256', $targetDisk->get($path));

                    if ($sourceSize === $targetSize && $sourceHash === $targetHash) {
                        $alreadyMigrated++;
                        $result = 'SUDAH IDENTIK (Checksum Cocok)';
                        $candidateCleanup[] = $path;
                    } else {
                        $conflicts++;
                        $result = 'KONFLIK (Ukuran/Hash Berbeda)';
                    }
                } else {
                    if ($isDryRun) {
                        $result = 'SIAP DISALIN KE PRIVATE';
                    } else {
                        // Jalankan penyalinan
                        try {
                            $copied = $targetDisk->put($path, $sourceDisk->get($path));
                            if ($copied && $targetDisk->exists($path)) {
                                $targetSize = $targetDisk->size($path);
                                $targetHash = hash('sha256', $targetDisk->get($path));

                                if ($sourceSize === $targetSize && $sourceHash === $targetHash) {
                                    $migratedSuccess++;
                                    $result = 'BERHASIL DISALIN & TERVERIFIKASI';
                                    $candidateCleanup[] = $path;
                                } else {
                                    $migrationFailed++;
                                    $result = 'GAGAL VERIFIKASI HASH TARGET';
                                    $targetDisk->delete($path);
                                }
                            } else {
                                $migrationFailed++;
                                $result = 'GAGAL MENULIS KE PRIVATE';
                            }
                        } catch (\Throwable $e) {
                            $migrationFailed++;
                            $result = 'EXCEPTION: ' . $e->getMessage();
                        }
                    }
                }
            }

            $rows[] = [$category, $id, $path, $sourceSizeFormatted, $statusSource, $statusTarget, $result];
        }

        $this->table($headers, $rows);

        $this->newLine();
        $this->info("Ringkasan Migrasi:");
        $this->line("- Total Record Berkas Diperiksa : {$totalRecords}");
        $this->line("- Berkas Ditemukan di Public    : {$foundOnSource}");
        $this->line("- Berkas Hilang di Public       : {$missingOnSource}");
        $this->line("- Sudah Migrasi / Identik       : {$alreadyMigrated}");
        if (!$isDryRun) {
            $this->line("- Berhasil Disalin & Diverifikasi : {$migratedSuccess}");
            $this->line("- Gagal Migrasi                 : {$migrationFailed}");
        }
        $this->line("- Konflik Checksum              : {$conflicts}");

        if (!empty($candidateCleanup)) {
            $this->newLine();
            $this->comment("Daftar Berkas Publik yang Terverifikasi Aman untuk Pembersihan Masa Depan (Bukan sekarang):");
            foreach ($candidateCleanup as $cleanPath) {
                $this->line("  * [PUBLIC] {$cleanPath}");
            }
        }

        return $migrationFailed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Kumpulkan semua referensi berkas dari seluruh tabel database.
     */
    protected function collectAllFileReferences(): array
    {
        $items = [];

        // 1. Materi
        $materiList = Materi::whereNotNull('file_path')->get(['id', 'file_path']);
        foreach ($materiList as $m) {
            $items[] = [
                'category' => 'Materi',
                'id' => $m->id,
                'path' => $m->file_path,
            ];
        }

        // 2. Tugas (termasuk soft-deleted)
        $tugasList = Tugas::withTrashed()->whereNotNull('file_soal')->get(['id', 'file_soal']);
        foreach ($tugasList as $t) {
            $items[] = [
                'category' => 'Soal Tugas',
                'id' => $t->id,
                'path' => $t->file_soal,
            ];
        }

        // 3. Pengumpulan Tugas
        $pengumpulanList = PengumpulanTugas::whereNotNull('file_jawaban')->get(['id', 'file_jawaban']);
        foreach ($pengumpulanList as $p) {
            $items[] = [
                'category' => 'Jawaban Siswa',
                'id' => $p->id,
                'path' => $p->file_jawaban,
            ];
        }

        return $items;
    }
}
