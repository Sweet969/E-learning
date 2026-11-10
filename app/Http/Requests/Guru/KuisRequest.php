<?php

namespace App\Http\Requests\Guru;

use App\Models\Pengajaran;
use Illuminate\Foundation\Http\FormRequest;

class KuisRequest extends FormRequest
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
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:360'],
            'max_percobaan' => ['required', 'integer', 'min:1', 'max:10'],
            'waktu_mulai' => ['required', 'date'],
            'waktu_selesai' => ['required', 'date', 'after:waktu_mulai'],
        ];
    }

    public function messages(): array
    {
        return [
            'pengajaran_id.required' => 'Pilih kelas & mata pelajaran yang diampu.',
            'judul.required' => 'Judul kuis wajib diisi.',
            'durasi_menit.required' => 'Durasi pengerjaan kuis wajib ditentukan.',
            'durasi_menit.min' => 'Durasi minimal 1 menit.',
            'max_percobaan.required' => 'Maksimal jumlah percobaan wajib ditentukan.',
            'max_percobaan.min' => 'Minimal 1 kali percobaan.',
            'waktu_mulai.required' => 'Waktu kuis dimulai wajib ditentukan.',
            'waktu_selesai.required' => 'Waktu batas pengerjaan kuis wajib ditentukan.',
            'waktu_selesai.after' => 'Waktu selesai harus setelah waktu mulai.',
        ];
    }
}
