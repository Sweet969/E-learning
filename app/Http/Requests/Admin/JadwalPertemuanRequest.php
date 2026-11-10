<?php

namespace App\Http\Requests\Admin;

use App\Models\Pengajaran;
use App\Services\JadwalService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JadwalPertemuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $jadwalId = $this->route('jadwal')?->id ?? $this->route('jadwal');

        return [
            'pengajaran_id' => ['required', 'exists:pengajaran,id'],
            'pertemuan_ke'  => [
                'required',
                'integer',
                'min:1',
                Rule::unique('jadwal_pertemuan', 'pertemuan_ke')
                    ->where('pengajaran_id', $this->pengajaran_id)
                    ->ignore($jadwalId),
            ],
            'tanggal'       => ['required', 'date'],
            'jam_mulai'     => ['required', 'date_format:H:i'],
            'jam_selesai'   => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'topik'         => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'pengajaran_id.required'  => 'Pilih rombel kelas dan mata pelajaran.',
            'pertemuan_ke.required'   => 'Nomor pertemuan wajib diisi.',
            'pertemuan_ke.min'        => 'Nomor pertemuan minimal adalah 1.',
            'pertemuan_ke.unique'     => 'Nomor pertemuan ini sudah digunakan pada rombel dan mata pelajaran yang sama.',
            'tanggal.required'        => 'Tanggal pertemuan wajib diisi.',
            'jam_mulai.required'      => 'Jam mulai pertemuan wajib diisi.',
            'jam_selesai.required'    => 'Jam selesai pertemuan wajib diisi.',
            'jam_selesai.after'       => 'Jam selesai harus lebih akhir dari jam mulai.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $pengajaranId = $this->input('pengajaran_id');
            $tanggal = $this->input('tanggal');
            $jamMulai = $this->input('jam_mulai');
            $jamSelesai = $this->input('jam_selesai');
            $jadwalId = $this->route('jadwal')?->id ?? $this->route('jadwal');

            if ($pengajaranId && $tanggal && $jamMulai && $jamSelesai && !$validator->errors()->has('tanggal') && !$validator->errors()->has('jam_mulai') && !$validator->errors()->has('jam_selesai')) {
                // 1. Validasi batas periode tahun ajaran
                $pengajaran = Pengajaran::with('tahunAjaran')->find($pengajaranId);
                if ($pengajaran && $pengajaran->tahunAjaran) {
                    $ta = $pengajaran->tahunAjaran;
                    $tgl = Carbon::parse($tanggal);

                    if ($ta->tanggal_mulai && $tgl->lt(Carbon::parse($ta->tanggal_mulai))) {
                        $validator->errors()->add('tanggal', "Tanggal pertemuan tidak boleh mendahului awal tahun ajaran ({$ta->tanggal_mulai}).");
                    }
                    if ($ta->tanggal_selesai && $tgl->gt(Carbon::parse($ta->tanggal_selesai))) {
                        $validator->errors()->add('tanggal', "Tanggal pertemuan tidak boleh melampaui akhir tahun ajaran ({$ta->tanggal_selesai}).");
                    }
                }

                // 2. Validasi bentrok jadwal (overlap)
                $jadwalService = app(JadwalService::class);
                $conflictMessage = $jadwalService->validateConflict(
                    (int) $pengajaranId,
                    $tanggal,
                    $jamMulai,
                    $jamSelesai,
                    $jadwalId ? (int) $jadwalId : null
                );

                if ($conflictMessage) {
                    $validator->errors()->add('jam_mulai', $conflictMessage);
                }
            }
        });
    }
}
