<?php

namespace App\Console\Commands;

use App\Models\Materi;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ScanOrphanFiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'files:scan-orphans
                            {--disk=private : Disk yang dipindai (private atau public)}
                            {--dry-run : Mode simulasi (laporan saja)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memindai berkas fisik di storage yang tidak lagi memiliki referensi di database (berkas yatim)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $diskName = $this->option('disk') ?: 'private';
        $disk = Storage::disk($diskName);

        $this->info("=====================================================");
        $this->info(" Memindai Berkas Yatim pada Disk: [{$diskName}]      ");
        $this->info("=====================================================");

        // Kumpulkan seluruh path berkas yang sah dari database
        $validMateriPaths = Materi::whereNotNull('file_path')->pluck('file_path')->flip()->all();
        $validSoalPaths = Tugas::withTrashed()->whereNotNull('file_soal')->pluck('file_soal')->flip()->all();
        $validJawabanPaths = PengumpulanTugas::whereNotNull('file_jawaban')->pluck('file_jawaban')->flip()->all();

        // Cari semua file di folder materi dan tugas
        $directoriesToScan = ['materi', 'tugas'];
        $allPhysicalFiles = [];

        foreach ($directoriesToScan as $dir) {
            if ($disk->exists($dir)) {
                $files = $disk->allFiles($dir);
                foreach ($files as $file) {
                    if (basename($file) === '.gitignore') {
                        continue;
                    }
                    $allPhysicalFiles[] = $file;
                }
            }
        }

        if (empty($allPhysicalFiles)) {
            $this->info("Tidak ditemukan berkas fisik pada disk [{$diskName}].");
            return self::SUCCESS;
        }

        $headers = ['Path Berkas', 'Ukuran', 'Status Database', 'Kategori Terdeteksi'];
        $rows = [];

        $totalFiles = count($allPhysicalFiles);
        $activeFiles = 0;
        $orphanFiles = 0;

        foreach ($allPhysicalFiles as $file) {
            $isReferenced = isset($validMateriPaths[$file])
                || isset($validSoalPaths[$file])
                || isset($validJawabanPaths[$file]);

            $fileSize = $disk->size($file);
            $sizeFormatted = number_format($fileSize / 1024, 2) . ' KB';

            if ($isReferenced) {
                $activeFiles++;
                $status = 'AKTIF (Terkait DB)';
            } else {
                $orphanFiles++;
                $status = 'YATIM / ORPHAN (Tanpa DB)';
            }

            $category = str_starts_with($file, 'materi') ? 'Materi' : (str_starts_with($file, 'tugas/jawaban') ? 'Jawaban' : 'Tugas/Soal');

            $rows[] = [$file, $sizeFormatted, $status, $category];
        }

        $this->table($headers, $rows);

        $this->newLine();
        $this->info("Ringkasan Hasil Pemindaian:");
        $this->line("- Total Berkas Fisik Ditemukan : {$totalFiles}");
        $this->line("- Berkas Aktif (Memiliki Record): {$activeFiles}");
        $this->line("- Berkas Yatim (Tanpa Record)   : {$orphanFiles}");

        if ($orphanFiles > 0) {
            $this->warn("Perhatian: Ditemukan {$orphanFiles} berkas fisik tanpa referensi database aktif.");
        }

        return self::SUCCESS;
    }
}
