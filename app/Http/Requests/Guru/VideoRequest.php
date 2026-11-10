<?php

namespace App\Http\Requests\Guru;

use App\Models\Pengajaran;
use Illuminate\Foundation\Http\FormRequest;

class VideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (!auth()->check() || !auth()->user()->isGuru()) {
            return false;
        }

        $pengajaranId = $this->input('pengajaran_id');
        if ($pengajaranId) {
            $pengajaran = Pengajaran::find($pengajaranId);
            if (!$pengajaran || $pengajaran->guru_id !== auth()->id()) {
                return false;
            }
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'pengajaran_id' => ['required', 'exists:pengajaran,id'],
            'judul' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string'],
            'url_video' => ['required', 'url', 'max:500'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'pengajaran_id.required' => 'Pilih kelas & mata pelajaran yang diampu.',
            'pengajaran_id.exists' => 'Data pengajaran tidak valid.',
            'judul.required' => 'Judul video wajib diisi.',
            'judul.max' => 'Judul video maksimal 200 karakter.',
            'url_video.required' => 'URL video pembelajaran wajib diisi.',
            'url_video.url' => 'Format URL video tidak valid (gunakan URL lengkap dengan https://).',
            'url_video.max' => 'URL video maksimal 500 karakter.',
        ];
    }
}
