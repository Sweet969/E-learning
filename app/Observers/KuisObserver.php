<?php

namespace App\Observers;

use App\Models\Kuis;
use App\Services\NotifikasiService;

class KuisObserver
{
    public function created(Kuis $kuis): void
    {
        if ($kuis->is_published !== null && !$kuis->is_published) {
            return;
        }

        try {
            app(NotifikasiService::class)->notifyKuisBaru($kuis);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function updated(Kuis $kuis): void
    {
        if ($kuis->wasChanged('is_published') && $kuis->is_published) {
            try {
                app(NotifikasiService::class)->notifyKuisBaru($kuis);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
