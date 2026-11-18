<?php

namespace App\Http\Requests\Admin;

use App\Models\JawabanKuis;
use Illuminate\Foundation\Http\FormRequest;

class AdminNilaiKuisIsianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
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

        $soal = $jawaban->relationLoaded('soal') ? $jawaban->soal : $jawaban->soal;
        if ($soal && $soal->poin !== null && is_numeric($soal->poin) && (float) $soal->poin > 0) {
            return (float) $soal->poin;
        }

        return null;
    }

    protected function prepareForValidation(): void
    {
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
            'alasan_koreksi' => ['bail', 'required', 'string', 'min:10', 'max:255'],
            'idempotency_key' => ['bail', 'required', 'string', 'uuid'],
        ];

        if ($effectiveMax !== null && $effectiveMax > 0) {
            $rules['poin'][] = "max:{$effectiveMax}";
        } else {
            $rules['poin'][] = 'max:0';
        }

        $rules['poin'][] = 'regex:/^\d+(\.\d{1,2})?$/';
        $rules['poin'][] = 'decimal:0,2';

        return $rules;
    }

    public function messages(): array
    {
        $effectiveMax = $this->getEffectiveMax();
        $maxStr = ($effectiveMax !== null && $effectiveMax > 0) ? (string) $effectiveMax : '0';

        return [
            'poin.required' => 'Poin nilai harus diisi.',
            'poin.numeric' => 'Poin nilai harus berupa angka valid (0 - ' . $maxStr . ').',
            'poin.min' => 'Poin minimal adalah 0.',
            'poin.max' => 'Poin maksimal untuk soal ini adalah ' . $maxStr . '.',
            'poin.regex' => 'Poin maksimal memiliki 2 angka di belakang koma.',
            'poin.decimal' => 'Poin maksimal memiliki 2 angka di belakang koma.',
            'alasan_koreksi.required' => 'Alasan koreksi nilai wajib diisi oleh Admin.',
            'alasan_koreksi.min' => 'Alasan koreksi wajib diisi minimal 10 karakter.',
            'alasan_koreksi.max' => 'Alasan koreksi maksimal 255 karakter.',
            'idempotency_key.required' => 'Idempotency key wajib disertakan.',
            'idempotency_key.uuid' => 'Idempotency key harus berformat UUID valid.',
        ];
    }
}
