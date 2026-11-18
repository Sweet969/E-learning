<?php

namespace App\Http\Requests\Guru;

use App\Models\JawabanKuis;
use App\Models\Kuis;
use Illuminate\Foundation\Http\FormRequest;

class NilaiKuisIsianRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth()->user();
        if (!$user || !$user->isGuru()) {
            return false;
        }

        // 1. Standar Laravel route parameter access
        $kuis = $this->route('kuis');
        if (!$kuis instanceof Kuis) {
            $kuis = is_numeric($kuis) ? Kuis::find((int) $kuis) : null;
        }

        $jawaban = $this->route('jawaban');
        if (!$jawaban instanceof JawabanKuis) {
            $jawaban = is_numeric($jawaban) ? JawabanKuis::find((int) $jawaban) : null;
        }

        // Pastikan hasil route binding berupa model yang benar
        if (!$kuis instanceof Kuis || !$jawaban instanceof JawabanKuis) {
            return false;
        }

        // 2. Guru Pengampu: kuis harus diajar oleh guru yang sedang login
        if (!$kuis->pengajaran || (int) $kuis->pengajaran->guru_id !== (int) $user->id) {
            return false;
        }

        // 3. Fail-closed kuis_id check pada jawaban: tidak boleh null, harus numerik > 0, dan sama dengan kuis->id
        if ($jawaban->kuis_id === null || !is_numeric($jawaban->kuis_id) || (int) $jawaban->kuis_id <= 0) {
            return false;
        }

        if ((int) $jawaban->kuis_id !== (int) $kuis->id) {
            return false;
        }

        // 4. Relasi soal harus tersedia
        $soal = $jawaban->relationLoaded('soal') ? $jawaban->soal : null;
        if (!$soal) {
            try {
                $soal = $jawaban->soal;
            } catch (\Throwable $e) {
                $soal = null;
            }
        }
        if (!$soal) {
            return false;
        }

        // 5. Fail-closed soal.kuis_id check: wajib tersedia dan valid (> 0), tidak boleh null / non-numeric
        if ($soal->kuis_id === null || !is_numeric($soal->kuis_id) || (int) $soal->kuis_id <= 0) {
            return false;
        }

        if ((int) $soal->kuis_id !== (int) $kuis->id) {
            return false;
        }

        // 6. Essay Type Enforcement: Soal harus bertipe 'isian' (tolak pilihan_ganda)
        if ($soal->tipe !== 'isian') {
            return false;
        }

        // 7. Bobot soal aktual harus valid (> 0)
        if ($soal->poin === null || !is_numeric($soal->poin) || (float) $soal->poin <= 0) {
            return false;
        }

        return true;
    }

    public function getEffectiveMax(): ?float
    {
        $jawaban = $this->route('jawaban');
        if (!$jawaban instanceof JawabanKuis) {
            $jawaban = is_numeric($jawaban) ? JawabanKuis::find((int) $jawaban) : null;
        }

        if (!$jawaban instanceof JawabanKuis) {
            return null;
        }

        $soal = $jawaban->relationLoaded('soal') ? $jawaban->soal : null;
        if (!$soal) {
            try {
                $soal = $jawaban->soal;
            } catch (\Throwable $e) {
                $soal = null;
            }
        }

        if (
            $soal &&
            $soal->kuis_id !== null &&
            is_numeric($soal->kuis_id) &&
            (int) $soal->kuis_id > 0 &&
            $soal->tipe === 'isian' &&
            $soal->poin !== null &&
            is_numeric($soal->poin) &&
            (float) $soal->poin > 0
        ) {
            return (float) $soal->poin;
        }

        return null;
    }

    protected function prepareForValidation(): void
    {
        // Dukung key 'poin' maupun 'nilai'
        if (!$this->has('poin') && $this->has('nilai')) {
            $this->merge(['poin' => $this->input('nilai')]);
        }

        if ($this->has('poin')) {
            $val = $this->input('poin');
            if (is_string($val)) {
                $cleanVal = trim($val);
                $this->merge([
                    'poin' => str_replace(',', '.', $cleanVal),
                ]);
            }
            // Non-string / non-scalar dibiarkan apa adanya agar ditolak validator
        }

        if (!$this->has('idempotency_key') || empty($this->input('idempotency_key'))) {
            $this->merge(['idempotency_key' => (string) \Illuminate\Support\Str::uuid()]);
        }
        if (!$this->has('expected_revisi_ke')) {
            $jawaban = $this->route('jawaban');
            $currentRevisi = 0;
            if ($jawaban instanceof \App\Models\JawabanKuis) {
                try {
                    $currentRevisi = (int) ($jawaban->riwayatPenilaian()->max('revisi_ke') ?? 0);
                } catch (\Throwable $e) {
                    $currentRevisi = 0;
                }
            }
            $this->merge(['expected_revisi_ke' => $currentRevisi]);
        }
    }

    public function rules(): array
    {
        $effectiveMax = $this->getEffectiveMax();

        $rules = [
            'poin' => [
                'bail',
                'required',
                function ($attribute, $value, $fail) use ($effectiveMax) {
                    if (!is_scalar($value)) {
                        $fail('Poin nilai harus berupa angka skalar tunggal.');
                        return;
                    }
                    if ($effectiveMax === null || $effectiveMax <= 0) {
                        $fail('Bobot soal tidak valid atau relasi soal esai tidak ditemukan.');
                    }
                },
                'numeric',
                'min:0',
            ],
        ];

        if ($effectiveMax !== null && $effectiveMax > 0) {
            $rules['poin'][] = "max:{$effectiveMax}";
        } else {
            // Fail-closed jika effectiveMax tidak valid: tolak semua poin positif
            $rules['poin'][] = 'max:0';
        }

        $rules['poin'][] = 'regex:/^\d+(\.\d{1,2})?$/';
        $rules['poin'][] = 'decimal:0,2';

        $rules['idempotency_key'] = ['bail', 'required', 'string', 'uuid'];
        $rules['expected_revisi_ke'] = ['bail', 'required', 'integer', 'min:0'];

        return $rules;
    }

    public function messages(): array
    {
        $effectiveMax = $this->getEffectiveMax();
        $maxStr = ($effectiveMax !== null && $effectiveMax > 0) ? (string) $effectiveMax : '0';

        return [
            'poin.required' => 'Poin nilai harus diisi.',
            'poin.numeric'  => 'Poin nilai harus berupa angka valid (0 - ' . $maxStr . ').',
            'poin.min'      => 'Poin minimal adalah 0.',
            'poin.max'      => 'Poin maksimal untuk soal ini adalah ' . $maxStr . '.',
            'poin.regex'    => 'Poin maksimal memiliki 2 angka di belakang koma.',
            'poin.decimal'  => 'Poin maksimal memiliki 2 angka di belakang koma.',
            'idempotency_key.required' => 'Idempotency key wajib disertakan.',
            'idempotency_key.uuid' => 'Idempotency key harus berformat UUID valid.',
            'expected_revisi_ke.required' => 'Expected revisi ke wajib disertakan.',
            'expected_revisi_ke.integer' => 'Expected revisi ke harus berupa bilangan bulat non-negatif.',
            'expected_revisi_ke.min' => 'Expected revisi ke minimal 0.',
        ];
    }
}
