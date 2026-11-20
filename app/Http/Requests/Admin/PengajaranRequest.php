<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengajaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $pengajaranId = $this->route('pengajaran')?->id ?? $this->route('pengajaran');
        $tahunAjaranId = $this->input('tahun_ajaran_id');
        $kelasId = $this->input('kelas_id');
        $guruId = $this->input('guru_id');
        $mapelId = $this->input('mata_pelajaran_id');

        return [
            'tahun_ajaran_id'   => ['required', 'exists:tahun_ajaran,id'],
            'kelas_id'          => [
                'required',
                Rule::exists('kelas', 'id')->where(function ($q) use ($tahunAjaranId) {
                    $q->whereNull('deleted_at');
                    if ($tahunAjaranId) {
                        $q->where('tahun_ajaran_id', $tahunAjaranId);
                    }
                }),
            ],
            'guru_id'           => [
                'required',
                Rule::exists('users', 'id')->where(fn($q) => $q->where('role', 'guru')),
            ],
            'mata_pelajaran_id' => [
                'required',
                Rule::exists('mata_pelajaran', 'id')->where(function ($q) use ($tahunAjaranId) {
                    if ($tahunAjaranId) {
                        $q->where('tahun_ajaran_id', $tahunAjaranId);
                    }
                }),
                Rule::unique('pengajaran', 'mata_pelajaran_id')
                    ->where(fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranId)
                                        ->where('kelas_id', $kelasId)
                                        ->where('guru_id', $guruId))
                    ->ignore($pengajaranId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'tahun_ajaran_id.required'   => 'Pilih tahun ajaran.',
            'kelas_id.required'          => 'Pilih rombel kelas.',
            'kelas_id.exists'            => 'Kelas tidak valid atau tidak sesuai dengan tahun ajaran yang dipilih.',
            'guru_id.required'           => 'Pilih guru pengampu.',
            'guru_id.exists'             => 'Guru yang dipilih tidak valid.',
            'mata_pelajaran_id.required' => 'Pilih mata pelajaran.',
            'mata_pelajaran_id.exists'   => 'Mata pelajaran tidak valid atau tidak sesuai dengan tahun ajaran yang dipilih.',
            'mata_pelajaran_id.unique'   => 'Penugasan mengajar untuk guru, kelas, dan mata pelajaran ini sudah ada.',
        ];
    }
}
