<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $kelasId = $this->route('kela')?->id ?? $this->route('kelas')?->id ?? $this->route('kelas');
        $tahunAjaranId = $this->input('tahun_ajaran_id');

        return [
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajaran,id'],
            'jenjang'         => ['required', 'string', 'max:20'],
            'tingkat'         => ['required', 'string', 'max:10'],
            'nama'            => ['required', 'string', 'max:50'],
            'wali_kelas_id'   => [
                'nullable',
                Rule::exists('users', 'id')->where(fn($q) => $q->where('role', 'guru')),
                Rule::unique('kelas', 'wali_kelas_id')
                    ->where(fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
                    ->ignore($kelasId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'tahun_ajaran_id.required' => 'Pilih tahun ajaran.',
            'tahun_ajaran_id.exists'   => 'Tahun ajaran tidak valid.',
            'jenjang.required'         => 'Jenjang wajib diisi (mis. SMP).',
            'tingkat.required'         => 'Tingkat wajib diisi (mis. VII, VIII, IX).',
            'nama.required'            => 'Nama rombel kelas wajib diisi (mis. A, B).',
            'wali_kelas_id.exists'     => 'Guru wali kelas yang dipilih tidak valid.',
            'wali_kelas_id.unique'     => 'Guru ini sudah menjadi wali kelas di kelas lain pada tahun ajaran yang sama.',
        ];
    }
}
