<?php

namespace App\Services;

use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\PilihanJawaban;
use App\Models\SoalKuis;

class KuisService
{
    /**
     * Memproses dan menilai jawaban kuis siswa dalam satu sesi percobaan.
     * Soal PG langsung dinilai (auto-score), sedangkan soal Isian masuk status antrean penilaian guru.
     */
    public function autoScore(HasilKuis $hasilKuis, array $jawabanInputs): HasilKuis
    {
        $kuis = $hasilKuis->kuis;
        $soalList = $kuis->soal()->with('pilihanJawaban')->get();

        foreach ($soalList as $soal) {
            $input = $jawabanInputs[$soal->id] ?? null;

            if ($soal->isPilihanGanda()) {
                $pilihanId = is_numeric($input) ? (int) $input : null;
                $isBenar = false;
                $poinDiperoleh = 0;

                if ($pilihanId) {
                    $pilihan = $soal->pilihanJawaban->firstWhere('id', $pilihanId);
                    if ($pilihan && $pilihan->is_benar) {
                        $isBenar = true;
                        $poinDiperoleh = (float) $soal->poin;
                    }
                }

                JawabanKuis::updateOrCreate(
                    [
                        'hasil_kuis_id' => $hasilKuis->id,
                        'soal_id' => $soal->id,
                    ],
                    [
                        'kuis_id' => $kuis->id,
                        'siswa_id' => $hasilKuis->siswa_id,
                        'pilihan_id' => $pilihanId,
                        'teks_jawaban' => null,
                        'is_benar' => $isBenar,
                        'poin_diperoleh' => $poinDiperoleh,
                    ]
                );
            } elseif ($soal->isIsian()) {
                $teksJawaban = is_string($input) ? trim($input) : null;

                JawabanKuis::updateOrCreate(
                    [
                        'hasil_kuis_id' => $hasilKuis->id,
                        'soal_id' => $soal->id,
                    ],
                    [
                        'kuis_id' => $kuis->id,
                        'siswa_id' => $hasilKuis->siswa_id,
                        'pilihan_id' => null,
                        'teks_jawaban' => $teksJawaban,
                        'is_benar' => null,          // Menunggu koreksi guru
                        'poin_diperoleh' => null,    // Menunggu koreksi guru
                    ]
                );
            }
        }

        $hasilKuis->update([
            'selesai_at' => now(),
        ]);

        $this->hitungNilaiAkhir($hasilKuis);

        return $hasilKuis->fresh();
    }

    /**
     * Hitung total skor akhir (skala 0 - 100) jika seluruh soal telah dinilai.
     */
    public function hitungNilaiAkhir(HasilKuis $hasilKuis): ?float
    {
        $soalList = $hasilKuis->kuis->soal;
        $totalPoinMaksimal = $soalList->sum('poin');

        // Cek apakah masih ada jawaban isian yang belum dinilai guru
        $adaBelumDinilai = $hasilKuis->jawaban()
            ->whereHas('soal', fn($q) => $q->where('tipe', 'isian'))
            ->whereNull('poin_diperoleh')
            ->exists();

        if ($adaBelumDinilai) {
            // Nilai belum final jika masih ada soal isian pending
            $hasilKuis->update(['nilai' => null]);
            return null;
        }

        $totalPoinDidapat = (float) $hasilKuis->jawaban()->sum('poin_diperoleh');

        $nilaiAkhir = $totalPoinMaksimal > 0
            ? round(($totalPoinDidapat / $totalPoinMaksimal) * 100, 2)
            : 0.00;

        $hasilKuis->update(['nilai' => $nilaiAkhir]);

        return $nilaiAkhir;
    }

    /**
     * Guru memberikan nilai manual untuk butir soal isian.
     */
    public function nilaiJawabanIsian(JawabanKuis $jawaban, float $poin): void
    {
        $soal = $jawaban->soal;
        $poinMaksimal = (float) $soal->poin;
        $poin = max(0, min($poin, $poinMaksimal));

        $jawaban->update([
            'poin_diperoleh' => $poin,
            'is_benar' => $poin > 0,
        ]);

        // Hitung ulang nilai total sesi kuis terkait
        $this->hitungNilaiAkhir($jawaban->hasilKuis);
    }
}
