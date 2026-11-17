<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diotorisasi untuk membuat permintaan ini.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Dapatkan aturan validasi yang berlaku untuk permintaan ini.
     */
    public function rules(): array
    {
        return [
            'name'   => ['required', 'string', 'min:3', 'max:100'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * Pesan validasi kustom dalam Bahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'name.required'  => 'Nama lengkap wajib diisi.',
            'name.min'       => 'Nama lengkap minimal harus 3 karakter.',
            'name.max'       => 'Nama lengkap maksimal 100 karakter.',
            'avatar.file'    => 'Foto profil harus berupa berkas berkas yang valid.',
            'avatar.image'   => 'Berkas foto profil harus berupa gambar.',
            'avatar.mimes'   => 'Format foto profil yang diizinkan hanya JPG, JPEG, atau PNG.',
            'avatar.max'     => 'Ukuran foto profil maksimal adalah 2 MB (2048 KB).',
        ];
    }
}
