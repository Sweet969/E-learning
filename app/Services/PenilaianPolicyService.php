<?php

namespace App\Services;

use App\Models\Pengaturan;

class PenilaianPolicyService
{
    public const COMPONENTS = ['tugas', 'kuis', 'harian', 'uts', 'uas'];

    public function maximumAttempts(): int
    {
        return $this->boundedInt(Pengaturan::get('maks_percobaan_kuis', 10), 10, 1, 10);
    }

    public function defaultAttempts(): int
    {
        return min(3, $this->maximumAttempts());
    }

    public function kkm(): float
    {
        $value = Pengaturan::get('kkm_minimum', 75);

        return is_numeric($value) ? min(100, max(0, (float) $value)) : 75.0;
    }

    public function allowRetakeBelowKkm(): bool
    {
        return filter_var(Pengaturan::get('ulang_di_bawah_kkm', true), FILTER_VALIDATE_BOOLEAN);
    }

    public function stopAfterPassing(): bool
    {
        return filter_var(Pengaturan::get('hentikan_percobaan_setelah_lulus', true), FILTER_VALIDATE_BOOLEAN);
    }

    public function exitPolicy(): string
    {
        return in_array(Pengaturan::get('kebijakan_keluar_ujian', 'resume'), ['resume', 'auto_submit'], true)
            ? (string) Pengaturan::get('kebijakan_keluar_ujian', 'resume')
            : 'resume';
    }

    /** @return array<string, int|float> */
    public function weightsFor(int $tahunAjaranId): array
    {
        $weights = json_decode((string) Pengaturan::get($this->weightKey($tahunAjaranId), ''), true);
        if (!is_array($weights)) {
            return array_fill_keys(self::COMPONENTS, 20);
        }

        $normalized = [];
        foreach (self::COMPONENTS as $component) {
            $weight = $weights[$component] ?? null;
            if (!is_numeric($weight) || (float) $weight < 0 || (float) $weight > 100) {
                return array_fill_keys(self::COMPONENTS, 20);
            }
            $normalized[$component] = (float) $weight;
        }

        if (abs(array_sum($normalized) - 100) > 0.001) {
            return array_fill_keys(self::COMPONENTS, 20);
        }

        return $normalized;
    }

    /** @param array<string, int|float> $weights */
    public function saveWeights(int $tahunAjaranId, array $weights): void
    {
        Pengaturan::set(
            $this->weightKey($tahunAjaranId),
            json_encode($weights, JSON_THROW_ON_ERROR),
            "Bobot komponen nilai untuk tahun ajaran ID {$tahunAjaranId}; total 100%."
        );
    }

    public function saveQuizPolicy(array $data): void
    {
        Pengaturan::set('maks_percobaan_kuis', (string) $data['maks_percobaan_kuis'], 'Batas maksimum percobaan untuk setiap kuis/ujian.');
        Pengaturan::set('kkm_minimum', (string) $data['kkm_minimum'], 'Nilai minimum kelulusan kuis/ujian.');
        Pengaturan::set('ulang_di_bawah_kkm', $data['ulang_di_bawah_kkm'] ? '1' : '0', 'Izinkan siswa mengulang apabila nilai terbaik di bawah KKM.');
        Pengaturan::set('hentikan_percobaan_setelah_lulus', $data['hentikan_percobaan_setelah_lulus'] ? '1' : '0', 'Batasi percobaan baru setelah siswa mencapai KKM.');
        Pengaturan::set('kebijakan_keluar_ujian', $data['kebijakan_keluar_ujian'], 'Perlakuan sesi ujian ketika siswa meninggalkan halaman ujian.');
    }

    private function weightKey(int $tahunAjaranId): string
    {
        return "bobot_nilai_ta_{$tahunAjaranId}";
    }

    private function boundedInt(mixed $value, int $default, int $min, int $max): int
    {
        return is_numeric($value) ? min($max, max($min, (int) $value)) : $default;
    }
}
