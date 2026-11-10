<?php

namespace App\Http\Requests\Guru;

use App\Models\Pengajaran;
use Illuminate\Foundation\Http\FormRequest;

class MateriRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (!auth()->check() || !auth()->user()->isGuru()) {
            return false;
        }

        // Jika ada pengajaran_id, pastikan pengajaran tersebut diampu oleh guru ini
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
        $rules = [
            'pengajaran_id' => ['required', 'exists:pengajaran,id'],
            'judul' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'file_materi' => [
                $this->isMethod('post') ? 'required' : 'nullable',
                'file',
                'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,txt,jpg,jpeg,png',
                'max:20480', // Max 20MB
            ],
        ];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'pengajaran_id.required' => 'Pilih kelas & mata pelajaran yang diampu.',
            'pengajaran_id.exists' => 'Data pengajaran tidak valid.',
            'judul.required' => 'Judul materi wajib diisi.',
            'judul.max' => 'Judul materi maksimal 200 karakter.',
            'file_materi.required' => 'File materi wajib diunggah.',
            'file_materi.file' => 'Berkas yang diunggah tidak valid.',
            'file_materi.mimes' => 'Format file harus PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, ZIP, RAR, TXT, atau gambar (JPG/PNG).',
            'file_materi.max' => 'Ukuran file materi maksimal 20 MB.',
        ];
    }
}
