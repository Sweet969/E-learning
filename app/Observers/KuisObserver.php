<?php

namespace App\Observers;

use App\Models\Kuis;
use App\Models\Notifikasi;
use App\Models\SiswaKelas;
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
                $pengajaran = $kuis->pengajaran;
                if ($pengajaran) {
                    $siswaIds = SiswaKelas::where('kelas_id', $pengajaran->kelas_id)
                        ->where('tahun_ajaran_id', $pengajaran->tahun_ajaran_id)
                        ->pluck('siswa_id');

                    $alreadyNotified = $siswaIds->isNotEmpty() && Notifikasi::whereIn('user_id', $siswaIds)
                        ->where('tipe', 'kuis')
                        ->where('judul', 'Kuis Baru: ' . $kuis->judul)
                        ->exists();

                    if ($alreadyNotified) {
                        return;
                    }
                }

                app(NotifikasiService::class)->notifyKuisBaru($kuis);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
