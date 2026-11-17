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
        ];
    }
}
