<?php

namespace App\Http\Requests\Admin;

use App\Models\MataPelajaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MataPelajaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('mapel')?->id ?? $this->route('mapel');
        $tahunAjaranId = $this->input('tahun_ajaran_id');

        return [
            'tahun_ajaran_id' => [
                'required',
                Rule::exists('tahun_ajaran', 'id')->whereNull('deleted_at'),
            ],
            'kode' => [
                'required',
                'string',
                'max:20',
                Rule::unique('mata_pelajaran', 'kode')
                    ->where(fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
                    ->ignore($id),
            ],
            'nama'      => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $mapelParam = $this->route('mapel');
            if ($mapelParam) {
                $mapel = $mapelParam instanceof MataPelajaran
                    ? $mapelParam
                    : MataPelajaran::find($mapelParam);

                if ($mapel && $mapel->pengajaran()->exists()) {
                    $newTahunAjaranId = $this->input('tahun_ajaran_id');
                    if ($newTahunAjaranId !== null && (int) $newTahunAjaranId !== (int) $mapel->tahun_ajaran_id) {
                        $validator->errors()->add(
                            'tahun_ajaran_id',
                            'Tahun ajaran tidak dapat diubah karena mata pelajaran sudah digunakan dalam penugasan pengajaran.'
                        );
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'tahun_ajaran_id.required' => 'Pilih tahun ajaran.',
            'tahun_ajaran_id.exists'   => 'Tahun ajaran tidak valid atau sudah tidak aktif.',
            'kode.required'            => 'Kode mata pelajaran wajib diisi.',
            'kode.unique'              => 'Kode mata pelajaran sudah digunakan pada tahun ajaran ini.',
            'nama.required'            => 'Nama mata pelajaran wajib diisi.',
        ];
    }
}
