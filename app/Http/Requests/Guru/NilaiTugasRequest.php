<?php

namespace App\Http\Requests\Guru;

use Illuminate\Foundation\Http\FormRequest;

class NilaiTugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isGuru();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nilai')) {
            $val = $this->input('nilai');
            if (is_string($val)) {
                $cleanVal = trim($val);
                $this->merge([
                    'nilai' => str_replace(',', '.', $cleanVal),
                ]);
            }
            // Non-string (array, object, etc.) is preserved without transformation
        }

        if (!$this->has('idempotency_key') || empty($this->input('idempotency_key'))) {
            $this->merge(['idempotency_key' => (string) \Illuminate\Support\Str::uuid()]);
        }
        if (!$this->has('expected_revisi_ke')) {
            $pengumpulan = $this->route('pengumpulan');
            $currentRevisi = 0;
            if ($pengumpulan instanceof \App\Models\PengumpulanTugas) {
                try {
                    $currentRevisi = (int) ($pengumpulan->riwayatPenilaian()->max('revisi_ke') ?? 0);
                } catch (\Throwable $e) {
                    $currentRevisi = 0;
                }
            }
            $this->merge(['expected_revisi_ke' => $currentRevisi]);
        }
    }

    public function rules(): array
    {
        return [
            'nilai' => [
                'bail',
                'required',
                function ($attribute, $value, $fail) {
                    if (!is_scalar($value)) {
                        $fail('Nilai tugas harus berupa angka skalar tunggal.');
                    }
                },
                'numeric',
                'min:0',
                'max:100',
                'regex:/^\d+(\.\d{1,2})?$/',
                'decimal:0,2',
            ],
            'catatan_guru' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['bail', 'required', 'string', 'uuid'],
            'expected_revisi_ke' => ['bail', 'required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'nilai.required' => 'Nilai tugas wajib diisi.',
            'nilai.numeric' => 'Nilai harus berupa angka valid (0 - 100).',
            'nilai.min' => 'Nilai minimal adalah 0.',
            'nilai.max' => 'Nilai maksimal adalah 100.',
            'nilai.regex' => 'Nilai maksimal memiliki 2 angka di belakang koma.',
            'nilai.decimal' => 'Nilai maksimal memiliki 2 angka di belakang koma.',
            'catatan_guru.max' => 'Catatan guru maksimal 1000 karakter.',
            'idempotency_key.required' => 'Idempotency key wajib disertakan.',
            'idempotency_key.uuid' => 'Idempotency key harus berformat UUID valid.',
            'expected_revisi_ke.required' => 'Expected revisi ke wajib disertakan.',
            'expected_revisi_ke.integer' => 'Expected revisi ke harus berupa bilangan bulat non-negatif.',
            'expected_revisi_ke.min' => 'Expected revisi ke minimal 0.',
        ];
    }
}
