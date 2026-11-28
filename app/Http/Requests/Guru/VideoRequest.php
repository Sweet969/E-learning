<?php

namespace App\Http\Requests\Guru;

use App\Models\JadwalPertemuan;
use App\Models\Pengajaran;
use App\Models\VideoPembelajaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class VideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (!auth()->check() || !auth()->user()->isGuru()) {
            return false;
        }

        $video = $this->route('video');
        if ($video && $video->pengajaran->guru_id !== auth()->id()) {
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

    protected function prepareForValidation(): void
    {
        if (!$this->filled('sumber')) {
            $this->merge([
                'sumber' => $this->hasFile('file_video') ? 'file' : 'link',
            ]);
        }
    }

    public function rules(): array
    {
        $video = $this->route('video');
        $sumber = $this->input('sumber', 'link');
        $isFileRequired = $sumber === 'file' && (!$video || empty($video->file_path));

        return [
            'pengajaran_id'       => ['required', 'exists:pengajaran,id'],
            'jadwal_pertemuan_id' => ['nullable', 'integer', 'exists:jadwal_pertemuan,id'],
            'judul'               => ['required', 'string', 'max:200'],
            'deskripsi'           => ['nullable', 'string'],
            'urutan'              => ['nullable', 'integer', 'min:0'],
            'is_published'        => ['nullable', 'boolean'],
            'sumber'              => ['required', 'in:link,file'],
            'url_video'           => $sumber === 'link'
                ? [
                    'required',
                    'string',
                    'max:500',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        if (!VideoPembelajaran::isAllowedVideoUrl(is_string($value) ? $value : null)) {
                            $fail('Tautan hanya boleh berasal dari YouTube (youtube.com, m.youtube.com, youtu.be) atau Vimeo (vimeo.com, player.vimeo.com) dengan skema http/https.');
                        }
                    },
                ]
                : ['nullable', 'string', 'max:500'],
            'file_video'          => [
                $isFileRequired ? 'required' : 'nullable',
                'file',
                'mimes:mp4',
                'mimetypes:video/mp4',
                'max:' . VideoPembelajaran::MAX_UPLOAD_KB,
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $sumber = $this->input('sumber');

            if ($sumber === 'link' && $this->hasFile('file_video')) {
                $validator->errors()->add('file_video', 'Hanya boleh memilih satu sumber video (tautan atau file MP4).');
            }

            if ($sumber === 'file' && filled($this->input('url_video'))) {
                $validator->errors()->add('url_video', 'Hanya boleh memilih satu sumber video (tautan atau file MP4).');
            }

            if ($this->filled('jadwal_pertemuan_id') && $this->filled('pengajaran_id')) {
                $belongs = JadwalPertemuan::where('id', $this->input('jadwal_pertemuan_id'))
                    ->where('pengajaran_id', $this->input('pengajaran_id'))
                    ->exists();

                if (!$belongs) {
                    $validator->errors()->add('jadwal_pertemuan_id', 'Pertemuan yang dipilih tidak sesuai dengan pengajaran.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'pengajaran_id.required' => 'Pilih kelas & mata pelajaran yang diampu.',
            'pengajaran_id.exists'   => 'Data pengajaran tidak valid.',
            'judul.required'         => 'Judul video wajib diisi.',
            'judul.max'              => 'Judul video maksimal 200 karakter.',
            'sumber.required'        => 'Pilih sumber video (Tautan atau Unggah MP4).',
            'sumber.in'              => 'Sumber video tidak valid.',
            'url_video.required'     => 'Tautan video YouTube/Vimeo wajib diisi.',
            'url_video.max'          => 'URL video maksimal 500 karakter.',
            'file_video.required'    => 'Berkas video MP4 wajib diunggah.',
            'file_video.mimes'       => 'Format berkas video harus MP4.',
            'file_video.mimetypes'   => 'Tipe berkas harus video/mp4 (H.264/AAC).',
            'file_video.max'         => 'Ukuran berkas video maksimal ' . VideoPembelajaran::MAX_UPLOAD_MB . ' MB.',
        ];
    }
}
