<?php

namespace App\Services;

use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kuis;
use App\Models\Tugas;
use Illuminate\Support\Facades\DB;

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

    /**
     * Memeriksa apakah nilai kuis dapat dipublikasikan.
     * Syarat publikasi:
     * 1. Harus ada setidaknya satu attempt siswa yang telah selesai (selesai_at IS NOT NULL).
     * 2. Setiap soal essay/isian pada setiap attempt selesai harus dapat direkonsiliasi:
     *    - Memiliki record jawaban yang sah.
     *    - Telah dinilai secara final (poin_diperoleh !== null, baik 0 maupun nilai positif).
     * 3. Jika ada soal essay tanpa record jawaban atau bernilai NULL (pending), publikasi ditolak (fail-closed).
     */
    public function canPublishNilaiKuis(Kuis $kuis): bool
    {
        $finishedAttempts = $kuis->hasilKuis()
            ->whereNotNull('selesai_at')
            ->with(['jawaban'])
            ->get();

        if ($finishedAttempts->isEmpty()) {
            return false;
        }

        $essayQuestions = $kuis->soal()
            ->where('tipe', 'isian')
            ->get();

        // Kuis pilihan ganda murni dapat dipublikasikan jika sudah ada attempt selesai
        if ($essayQuestions->isEmpty()) {
            return true;
        }

        // Rekonsiliasi fail-closed: periksa setiap attempt selesai terhadap seluruh soal essay
        foreach ($finishedAttempts as $attempt) {
            foreach ($essayQuestions as $essaySoal) {
                $jawaban = $attempt->jawaban->firstWhere('soal_id', $essaySoal->id);

                // Jika soal essay tidak memiliki record jawaban sama sekali -> BLOCKED
                if (!$jawaban) {
                    return false;
                }

                // Jika poin_diperoleh masih NULL (belum dinilai) -> BLOCKED
                if ($jawaban->poin_diperoleh === null) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Publikasikan nilai kuis agar tampil pada rekapitulasi nilai dan rapor siswa.
     * Menggunakan transaksi dan canonical lock hierarchy (Kuis -> HasilKuis -> JawabanKuis).
     */
    public function publishNilaiKuis(Kuis $kuis): bool
    {
        return DB::transaction(function () use ($kuis) {
            // Level 1: Lock Kuis
            $lockedKuis = Kuis::where('id', $kuis->id)->lockForUpdate()->firstOrFail();

            // Evaluasi ulang kelayakan di bawah row lock
            if (!$this->canPublishNilaiKuis($lockedKuis)) {
                return false;
            }

            // Level 2 & 3: Lock HasilKuis dan JawabanKuis yang relevan secara konsisten
            $hasilList = $lockedKuis->hasilKuis()
                ->whereNotNull('selesai_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($hasilList as $hasil) {
                JawabanKuis::where('hasil_kuis_id', $hasil->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
            }

            return $lockedKuis->update([
                'is_nilai_published' => true,
            ]);
        });
    }

    /**
     * Batalkan publikasi nilai kuis.
     * Menggunakan transaksi dan row lock pada kuis.
     */
    public function unpublishNilaiKuis(Kuis $kuis): bool
    {
        return DB::transaction(function () use ($kuis) {
            $lockedKuis = Kuis::where('id', $kuis->id)->lockForUpdate()->firstOrFail();

            return $lockedKuis->update([
                'is_nilai_published' => false,
            ]);
        });
    }
}
