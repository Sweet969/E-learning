<?php

namespace App\Console\Commands;

use App\Models\HasilKuis;
use App\Services\KuisService;
use Illuminate\Console\Command;

class ExpireKuisAttempts extends Command
{
    protected $signature = 'kuis:expire-attempts';

    protected $description = 'Selesaikan sesi kuis/ujian kedaluwarsa menggunakan jawaban yang telah tersimpan.';

    public function handle(KuisService $kuisService): int
    {
        $now = now();
        $finishedCount = 0;

        HasilKuis::with('kuis')
            ->whereNull('selesai_at')
            ->orderBy('id')
            ->chunkById(100, function ($attempts) use ($kuisService, $now, &$finishedCount) {
                foreach ($attempts as $attempt) {
                    $kuis = $attempt->kuis;
                    if (!$kuis || $now->lessThanOrEqualTo($attempt->getEffectiveDeadline($kuis))) {
                        continue;
                    }

                    $kuisService->autoScore($attempt, [], true);
                    $finishedCount++;
                }
            });

        $this->info("Sesi kedaluwarsa diselesaikan: {$finishedCount}");

        return self::SUCCESS;
    }
}
