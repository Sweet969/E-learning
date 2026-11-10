<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $userId = $this->route('pengguna')?->id ?? $this->route('user')?->id ?? $this->route('pengguna');

        $rules = [
            'name'      => ['required', 'string', 'max:100'],
            'nip_nis'   => ['required', 'string', 'max:50', Rule::unique('users', 'nip_nis')->ignore($userId)],
            'role'      => ['required', 'in:admin,guru,siswa'],
            'is_active' => ['nullable', 'boolean'],
        ];

        if ($this->isMethod('POST')) {
            $rules['password'] = ['required', 'string', 'min:6'];
        } else {
            $rules['password'] = ['nullable', 'string', 'min:6'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required'      => 'Nama lengkap wajib diisi.',
            'nip_nis.required'   => 'NIP / NIS wajib diisi.',
            'nip_nis.unique'     => 'NIP / NIS ini sudah terdaftar di sistem.',
            'role.required'      => 'Pilih role pengguna (Admin, Guru, atau Siswa).',
            'password.required'  => 'Password wajib diisi untuk pengguna baru.',
            'password.min'       => 'Password minimal harus 6 karakter.',
        ];
    }
}
