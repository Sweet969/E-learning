<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class KoreksiAbsensiRequest extends FormRequest
{
    /**
     * Otorisasi hanya untuk role Administrator.
     */
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    /**
     * Aturan validasi payload koreksi absensi.
     */
    public function rules(): array
    {
        return [
            'absensi_id' => ['required', 'integer', 'exists:absensi,id'],
            'status'     => ['required', 'string', 'in:hadir,izin,sakit,alpa'],
            'alasan'     => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * Pesan kesalahan validasi kustom dalam bahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'absensi_id.required' => 'ID data absensi wajib disertakan.',
            'absensi_id.integer'  => 'ID data absensi harus berupa angka.',
            'absensi_id.exists'   => 'Data absensi yang dipilih tidak ditemukan pada sistem.',
            'status.required'     => 'Status absensi baru wajib dipilih.',
            'status.in'           => 'Status absensi tidak valid. Pilihan yang sah: hadir, izin, sakit, alpa.',
            'alasan.required'     => 'Alasan koreksi absensi wajib diisi oleh Administrator.',
            'alasan.string'       => 'Alasan koreksi harus berupa teks.',
            'alasan.min'          => 'Alasan koreksi minimal terdiri dari :min karakter.',
            'alasan.max'          => 'Alasan koreksi maksimal :max karakter.',
        ];
    }
}
