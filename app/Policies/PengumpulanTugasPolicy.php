<?php

namespace App\Policies;

use App\Models\PengumpulanTugas;
use App\Models\User;

class PengumpulanTugasPolicy
{
    /**
     * Otorisasi melihat data pengumpulan tugas.
     */
    public function view(User $user, PengumpulanTugas $pengumpulan): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $tugas = $pengumpulan->relationLoaded('tugas') ? $pengumpulan->tugas : ($pengumpulan->tugas ?? null);
        $pengajaran = $tugas ? ($tugas->relationLoaded('pengajaran') ? $tugas->pengajaran : $tugas->pengajaran) : null;

        if ($user->isGuru()) {
            return $pengajaran && (int) $pengajaran->guru_id === (int) $user->id;
        }

        if ($user->isSiswa()) {
            return (int) $pengumpulan->siswa_id === (int) $user->id;
        }

        return false;
    }

    public function grade(User $user, PengumpulanTugas $pengumpulan): bool
    {
        if (!$user->isGuru()) {
            return false;
        }

        $tugas = $pengumpulan->relationLoaded('tugas') ? $pengumpulan->tugas : ($pengumpulan->tugas ?? null);
        $pengajaran = $tugas ? ($tugas->relationLoaded('pengajaran') ? $tugas->pengajaran : $tugas->pengajaran) : null;
        if (!$pengajaran || (int) $pengajaran->guru_id !== (int) $user->id) {
            return false;
        }

        // Jika belum dinilai, Guru aktif boleh memberikan nilai awal (Kebijakan 1)
        if ($pengumpulan->nilai === null) {
            return true;
        }

        // Jika sudah ada nilai, periksa apakah pembuat nilai sebelumnya adalah guru yang sama (Kebijakan 2)
        $latestRiwayat = null;
        try {
            $latestRiwayat = $pengumpulan->latestRiwayat;
        } catch (\Throwable $e) {
            $latestRiwayat = null;
        }

        if ($latestRiwayat) {
            return (int) $latestRiwayat->actor_id === (int) $user->id && $latestRiwayat->actor_role_at_action === 'guru';
        }

        // Jika riwayat belum ada (tabel belum dimigrasi atau data legacy), izinkan guru pengampu aktif
        return true;
    }

    public function correct(User $user, PengumpulanTugas $pengumpulan): bool
    {
        return $user->isAdmin();
    }

    public function viewHistory(User $user, PengumpulanTugas $pengumpulan): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $tugas = $pengumpulan->relationLoaded('tugas') ? $pengumpulan->tugas : ($pengumpulan->tugas ?? null);
        $pengajaran = $tugas ? ($tugas->relationLoaded('pengajaran') ? $tugas->pengajaran : $tugas->pengajaran) : null;

        if ($user->isGuru()) {
            $isActiveTeacher = $pengajaran && (int) $pengajaran->guru_id === (int) $user->id;

            if ($isActiveTeacher) {
                return true;
            }

            // Guru lama yang pernah menilai target ini
            return $pengumpulan->riwayatPenilaian()->where('actor_id', $user->id)->exists();
        }

        return false;
    }
}
