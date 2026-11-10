<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class JadwalPertemuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'pengajaran_id' => ['required', 'exists:pengajaran,id'],
            'pertemuan_ke'  => ['required', 'integer', 'min:1'],
            'tanggal'       => ['required', 'date'],
            'jam_mulai'     => ['required', 'date_format:H:i'],
            'jam_selesai'   => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'topik'         => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'pengajaran_id.required'  => 'Pilih rombel kelas dan mata pelajaran.',
            'pertemuan_ke.required'   => 'Nomor pertemuan wajib diisi.',
            'pertemuan_ke.min'        => 'Nomor pertemuan minimal adalah 1.',
            'tanggal.required'        => 'Tanggal pertemuan wajib diisi.',
            'jam_mulai.required'      => 'Jam mulai pertemuan wajib diisi.',
            'jam_selesai.required'    => 'Jam selesai pertemuan wajib diisi.',
            'jam_selesai.after'       => 'Jam selesai harus lebih akhir dari jam mulai.',
        ];
    }
}
