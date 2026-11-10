<?php

namespace App\Http\Requests\Guru;

use Illuminate\Foundation\Http\FormRequest;

class SoalKuisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isGuru();
    }

    public function rules(): array
    {
        $rules = [
            'pertanyaan' => ['required', 'string'],
            'tipe' => ['required', 'in:pilihan_ganda,isian'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'poin' => ['required', 'integer', 'min:1', 'max:100'],
        ];

        if ($this->input('tipe') === 'pilihan_ganda') {
            $rules['pilihan'] = ['required', 'array', 'min:2'];
            $rules['pilihan.*'] = ['required', 'string'];
            $rules['jawaban_benar'] = ['required', 'integer'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'pertanyaan.required' => 'Isi teks pertanyaan soal kuis wajib diisi.',
            'tipe.required' => 'Pilih tipe soal (Pilihan Ganda atau Isian).',
            'poin.required' => 'Bobot poin soal wajib diisi.',
            'pilihan.required' => 'Opsi pilihan ganda wajib disediakan minimal 2 pilihan.',
            'pilihan.min' => 'Opsi pilihan ganda minimal 2 pilihan.',
            'jawaban_benar.required' => 'Tentukan salah satu opsi sebagai kunci jawaban benar.',
        ];
    }
}
