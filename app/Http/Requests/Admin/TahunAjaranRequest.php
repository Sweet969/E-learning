<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class TahunAjaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'nama'            => ['required', 'string', 'max:20'],
            'semester'        => ['required', 'in:ganjil,genap'],
            'tanggal_mulai'   => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'is_aktif'        => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'                    => 'Nama tahun ajaran wajib diisi (mis. 2024/2025).',
            'semester.required'                => 'Pilih semester (ganjil atau genap).',
            'semester.in'                      => 'Semester harus berupa ganjil atau genap.',
            'tanggal_mulai.required'           => 'Tanggal mulai periode wajib diisi.',
            'tanggal_selesai.required'         => 'Tanggal selesai periode wajib diisi.',
            'tanggal_selesai.after_or_equal'   => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ];
    }
}
