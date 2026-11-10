<?php

namespace App\Services;

use App\Models\Tugas;

class NilaiService
{
    /**
     * Memeriksa apakah nilai tugas dapat dipublikasikan ke siswa.
     * Aturan bisnis: Seluruh siswa yang mengumpulkan tugas harus sudah dinilai terlebih dahulu.
     */
    public function canPublishNilaiTugas(Tugas $tugas): bool
    {
        $totalPengumpulan = $tugas->pengumpulan()->count();

        // Jika belum ada siswa yang mengumpulkan sama sekali, belum bisa di-publish
        if ($totalPengumpulan === 0) {
            return false;
        }

        // Cek apakah masih ada kiriman tugas yang belum dinilai
        $belumDinilai = $tugas->pengumpulan()->whereNull('nilai')->count();

        return $belumDinilai === 0;
    }

    /**
     * Publikasikan nilai tugas ke siswa.
     */
    public function publishNilaiTugas(Tugas $tugas): bool
    {
        if (!$this->canPublishNilaiTugas($tugas)) {
            return false;
        }

        $updated = $tugas->update([
            'is_nilai_published' => true,
        ]);

        if ($updated) {
            app(NotifikasiService::class)->notifyNilaiTugasDipublikasikan($tugas);
        }

        return $updated;
    }

    /**
     * Batalkan publikasi nilai tugas.
     */
    public function unpublishNilaiTugas(Tugas $tugas): bool
    {
        return $tugas->update([
            'is_nilai_published' => false,
        ]);
    }
}
