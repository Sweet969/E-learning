<?php

namespace App\Http\Requests\Guru;

use App\Models\Pengajaran;
use App\Support\GuruMapelContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TugasRequest extends FormRequest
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
            'pengajaran_id'       => ['required', 'exists:pengajaran,id'],
            'jadwal_pertemuan_id' => ['nullable', 'integer', 'exists:jadwal_pertemuan,id'],
            'judul'               => ['required', 'string', 'max:200'],
            'deskripsi'           => ['required', 'string'],
            'tipe_pengumpulan'    => ['required', 'in:file,teks,link_youtube'],
            'batas_pengumpulan'   => ['required', 'date'],
            'file_soal'           => [
                'nullable',
                'file',
                'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,txt,jpg,jpeg,png',
                'max:20480',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            GuruMapelContext::validatePertemuan(
                $validator,
                $this->input('pengajaran_id'),
                $this->input('jadwal_pertemuan_id')
            );
        });
    }

    public function messages(): array
    {
        return [
            'pengajaran_id.required' => 'Pilih kelas & mata pelajaran yang diampu.',
            'judul.required' => 'Judul tugas wajib diisi.',
            'deskripsi.required' => 'Instruksi atau deskripsi tugas wajib diisi.',
            'tipe_pengumpulan.required' => 'Tentukan tipe pengumpulan jawaban siswa.',
            'tipe_pengumpulan.in' => 'Tipe pengumpulan harus salah satu dari: file, teks, atau link_youtube.',
            'batas_pengumpulan.required' => 'Batas waktu pengumpulan tugas wajib ditentukan.',
            'batas_pengumpulan.date' => 'Format tanggal batas pengumpulan tidak valid.',
            'file_soal.mimes' => 'Format berkas soal harus PDF, DOCX, PPTX, XLS, ZIP, RAR, TXT, atau Gambar.',
            'file_soal.max' => 'Ukuran berkas soal maksimal 20 MB.',
        ];
    }
}
