<?php

namespace App\Observers;

use App\Models\Kuis;
use App\Services\NotifikasiService;

class KuisObserver
{
    public function created(Kuis $kuis): void
    {
        try {
            app(NotifikasiService::class)->notifyKuisBaru($kuis);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
