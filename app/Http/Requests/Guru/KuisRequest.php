<?php

namespace App\Http\Requests\Guru;

use App\Models\Kuis;
use App\Models\Pengajaran;
use App\Support\GuruMapelContext;
use App\Services\PenilaianPolicyService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class KuisRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (!auth()->check() || !auth()->user()->isGuru()) {
            return false;
        }

        /** @var Kuis|null $kuis */
        $kuis = $this->route('kuis');
        if ($kuis && (!$kuis->pengajaran || (int) $kuis->pengajaran->guru_id !== (int) auth()->id())) {
            return false;
        }

        $pengajaranId = $this->input('pengajaran_id');
        if ($pengajaranId) {
            $pengajaran = Pengajaran::find($pengajaranId);
            if (!$pengajaran || (int) $pengajaran->guru_id !== (int) auth()->id()) {
                return false;
            }
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('token_akses')) {
            $trimmed = strtoupper(trim((string) $this->input('token_akses')));
            $this->merge([
                'token_akses' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    public function rules(): array
    {
        $isUjian = in_array($this->input('jenis', Kuis::JENIS_KUIS), [Kuis::JENIS_UTS, Kuis::JENIS_UAS], true);
        $maxAttempts = app(PenilaianPolicyService::class)->maximumAttempts();
        $pakaiToken = $this->boolean('pakai_token', false);
        $tokenRules = ($isUjian && $pakaiToken)
            ? ['nullable', 'string', 'size:' . Kuis::TOKEN_LENGTH, 'regex:/^[' . Kuis::TOKEN_ALPHABET . ']{' . Kuis::TOKEN_LENGTH . '}$/']
            : ['nullable', 'string', 'max:12'];

        return [
            'pengajaran_id'       => ['required', 'exists:pengajaran,id'],
            'jadwal_pertemuan_id' => ['nullable', 'integer', 'exists:jadwal_pertemuan,id'],
            'jenis'               => ['nullable', 'in:kuis,ujian_uts,ujian_uas'],
            'judul'               => ['required', 'string', 'max:200'],
            'deskripsi'           => ['nullable', 'string'],
            'durasi_menit'        => ['required', 'integer', 'min:1', 'max:360'],
            'max_percobaan'       => ['required', 'integer', 'min:1', 'max:' . $maxAttempts],
            'waktu_mulai'         => ['required', 'date'],
            'waktu_selesai'       => ['required', 'date', 'after:waktu_mulai'],
            'acak_soal'           => ['nullable', 'boolean'],
            'acak_opsi'           => ['nullable', 'boolean'],
            'pakai_token'         => ['nullable', 'boolean'],
            'token_akses'         => $tokenRules,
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

            /** @var Kuis|null $kuis */
            $kuis = $this->route('kuis');
            if ($kuis && $kuis->isUjianResmi() && $kuis->hasStartedAttempts()) {
                if ($this->filled('waktu_selesai') && $kuis->waktu_selesai) {
                    $newEnd = Carbon::parse($this->input('waktu_selesai'));
                    if ($newEnd->lt($kuis->waktu_selesai)) {
                        $validator->errors()->add('waktu_selesai', 'Waktu selesai ujian tidak boleh dipersingkat setelah ada siswa yang mulai mengerjakan.');
                    }
                }
            }
        });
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
            'max_percobaan.max' => 'Batas percobaan melebihi kebijakan maksimum administrator (' . app(PenilaianPolicyService::class)->maximumAttempts() . ' kali).',
            'waktu_mulai.required' => 'Waktu kuis dimulai wajib ditentukan.',
            'waktu_selesai.required' => 'Waktu batas pengerjaan kuis wajib ditentukan.',
            'waktu_selesai.after' => 'Waktu selesai harus setelah waktu mulai.',
            'token_akses.size' => 'Token akses harus tepat ' . Kuis::TOKEN_LENGTH . ' karakter.',
            'token_akses.regex' => 'Token akses hanya boleh berisi huruf kapital dan angka yang diizinkan (tanpa I, O, 0, 1).',
        ];
    }
}
