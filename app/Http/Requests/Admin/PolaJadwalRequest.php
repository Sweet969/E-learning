<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PolaJadwalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'pengajaran_id'   => ['required', 'exists:pengajaran,id'],
            'hari'            => ['required', 'in:senin,selasa,rabu,kamis,jumat,sabtu'],
            'jam_mulai'       => ['required', 'date_format:H:i'],
            'jam_selesai'     => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'tanggal_mulai'   => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'auto_generate'   => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'pengajaran_id.required'         => 'Pilih rombel kelas dan mata pelajaran.',
            'hari.required'                  => 'Pilih hari pertemuan mingguan.',
            'jam_mulai.required'             => 'Jam mulai wajib diisi.',
            'jam_selesai.required'           => 'Jam selesai wajib diisi.',
            'jam_selesai.after'              => 'Jam selesai harus lebih akhir dari jam mulai.',
            'tanggal_mulai.required'         => 'Tanggal mulai rentang periode wajib diisi.',
            'tanggal_selesai.required'       => 'Tanggal selesai rentang periode wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ];
    }
}
