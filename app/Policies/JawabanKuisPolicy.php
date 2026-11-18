<?php

namespace App\Policies;

use App\Models\JawabanKuis;
use App\Models\User;

class JawabanKuisPolicy
{
    /**
     * Otorisasi melihat butir jawaban kuis.
     */
    public function view(User $user, JawabanKuis $jawaban): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $kuis = $jawaban->relationLoaded('kuis') ? $jawaban->kuis : ($jawaban->kuis ?? null);
        $pengajaran = $kuis ? ($kuis->relationLoaded('pengajaran') ? $kuis->pengajaran : $kuis->pengajaran) : null;

        if ($user->isGuru()) {
            return $pengajaran && (int) $pengajaran->guru_id === (int) $user->id;
        }

        if ($user->isSiswa()) {
            return (int) $jawaban->siswa_id === (int) $user->id;
        }

        return false;
    }

    public function grade(User $user, JawabanKuis $jawaban): bool
    {
        if (!$user->isGuru()) {
            return false;
        }

        $kuis = $jawaban->relationLoaded('kuis') ? $jawaban->kuis : ($jawaban->kuis ?? null);
        $pengajaran = $kuis ? ($kuis->relationLoaded('pengajaran') ? $kuis->pengajaran : $kuis->pengajaran) : null;
        if (!$pengajaran || (int) $pengajaran->guru_id !== (int) $user->id) {
            return false;
        }

        // Pastikan soal bertipe isian
        if ($jawaban->soal && $jawaban->soal->tipe !== 'isian') {
            return false;
        }

        // Jika belum dinilai, Guru aktif boleh memberikan poin awal (Kebijakan 1)
        if ($jawaban->poin_diperoleh === null) {
            return true;
        }

        // Jika sudah ada poin, periksa apakah penilai sebelumnya adalah guru yang sama (Kebijakan 2)
        $latestRiwayat = null;
        try {
            $latestRiwayat = $jawaban->latestRiwayat;
        } catch (\Throwable $e) {
            $latestRiwayat = null;
        }

        if ($latestRiwayat) {
            return (int) $latestRiwayat->actor_id === (int) $user->id && $latestRiwayat->actor_role_at_action === 'guru';
        }

        // Jika riwayat belum ada (tabel belum dimigrasi atau data legacy), izinkan guru pengampu aktif
        return true;
    }

    public function correct(User $user, JawabanKuis $jawaban): bool
    {
        return $user->isAdmin();
    }

    public function viewHistory(User $user, JawabanKuis $jawaban): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $kuis = $jawaban->relationLoaded('kuis') ? $jawaban->kuis : ($jawaban->kuis ?? null);
        $pengajaran = $kuis ? ($kuis->relationLoaded('pengajaran') ? $kuis->pengajaran : $kuis->pengajaran) : null;

        if ($user->isGuru()) {
            $isActiveTeacher = $pengajaran && (int) $pengajaran->guru_id === (int) $user->id;

            if ($isActiveTeacher) {
                return true;
            }

            // Guru lama yang pernah menilai target ini
            return $jawaban->riwayatPenilaian()->where('actor_id', $user->id)->exists();
        }

        return false;
    }
}
