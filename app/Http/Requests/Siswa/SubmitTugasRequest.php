<?php

namespace App\Http\Requests\Siswa;

use App\Models\Tugas;
use Illuminate\Foundation\Http\FormRequest;

class SubmitTugasRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (!auth()->check() || !auth()->user()->isSiswa()) {
            return false;
        }

        $tugas = $this->route('tugas');
        if (!$tugas instanceof Tugas) {
            $tugas = Tugas::find($tugas);
        }

        if (!$tugas) {
            return false;
        }

        // Siswa harus terdaftar di kelas pengajaran tugas ini
        $kelasAktif = auth()->user()->kelasAktif;
        return $kelasAktif && $tugas->pengajaran->kelas_id === $kelasAktif->id;
    }

    public function rules(): array
    {
        $tugas = $this->route('tugas');
        if (!$tugas instanceof Tugas) {
            $tugas = Tugas::find($tugas);
        }

        $tipe = $tugas ? $tugas->tipe_pengumpulan : 'file';

        return match ($tipe) {
            'file' => [
                'file_jawaban' => [
                    'required',
                    'file',
                    'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,txt,jpg,jpeg,png',
                    'max:20480',
                ],
            ],
            'teks' => [
                'teks_jawaban' => ['required', 'string', 'min:3'],
            ],
            'link_youtube' => [
                'link_youtube' => ['required', 'url', 'max:500'],
            ],
            default => [],
        };
    }

    public function messages(): array
    {
        return [
            'file_jawaban.required' => 'Berkas jawaban wajib diunggah.',
            'file_jawaban.mimes' => 'Format berkas jawaban harus PDF, DOCX, PPTX, XLS, ZIP, RAR, TXT, atau Gambar.',
            'file_jawaban.max' => 'Ukuran berkas jawaban maksimal 20 MB.',
            'teks_jawaban.required' => 'Teks jawaban wajib diisi.',
            'teks_jawaban.min' => 'Jawaban teks minimal 3 karakter.',
            'link_youtube.required' => 'Tautan video YouTube wajib diisi.',
            'link_youtube.url' => 'Format URL video YouTube tidak valid.',
        ];
    }
}
