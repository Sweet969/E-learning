<?php

namespace App\Observers;

use App\Models\Tugas;
use App\Services\NotifikasiService;

class TugasObserver
{
    public function created(Tugas $tugas): void
    {
        // Notifikasi siswa kelas ketika tugas baru diterbitkan
        try {
            app(NotifikasiService::class)->notifyTugasBaru($tugas);
        } catch (\Throwable $e) {
            // Fail silently so database transaction doesn't fail
            report($e);
        }
    }
}
