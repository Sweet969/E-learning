<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Models\TahunAjaran;
use App\Services\PenilaianPolicyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    /**
     * Tampilkan formulir pengaturan batas waktu toleransi absensi guru.
     */
    public function absensi(): View
    {
        $batasEditAbsensiJam = Pengaturan::getBatasEditAbsensiJam();

        return view('admin.pengaturan.absensi', compact('batasEditAbsensiJam'));
    }

    /**
     * Perbarui nilai batas waktu toleransi absensi guru.
     */
    public function updateAbsensi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'batas_edit_absensi_jam' => ['required', 'integer', 'min:0', 'max:168'],
        ], [
            'batas_edit_absensi_jam.required' => 'Batas waktu toleransi pengeditan absensi wajib diisi.',
            'batas_edit_absensi_jam.integer'  => 'Batas waktu toleransi harus berupa bilangan bulat (jam).',
            'batas_edit_absensi_jam.min'      => 'Batas waktu toleransi tidak boleh kurang dari 0 jam.',
            'batas_edit_absensi_jam.max'      => 'Batas waktu toleransi maksimal adalah 168 jam (7 hari).',
        ]);

        $jamBaru = (int) $validated['batas_edit_absensi_jam'];

        Pengaturan::set(
            'batas_edit_absensi_jam',
            (string) $jamBaru,
            'Toleransi batas waktu pengisian dan pengubahan absensi guru dalam satuan jam setelah waktu selesai jadwal (jam_selesai).'
        );

        return redirect()->route('admin.pengaturan.absensi')
            ->with('success', "Pengaturan toleransi batas absensi berhasil diperbarui menjadi {$jamBaru} jam.");
    }

    public function penilaian(Request $request, PenilaianPolicyService $policy): View
    {
        $tahunAjaranList = TahunAjaran::orderByDesc('id')->get();
        $activeYear = $tahunAjaranList->firstWhere('is_aktif', true) ?? $tahunAjaranList->first();
        $selectedTahunAjaranId = (int) $request->query('tahun_ajaran_id', $activeYear?->id ?? 0);

        if ($selectedTahunAjaranId && !$tahunAjaranList->contains('id', $selectedTahunAjaranId)) {
            abort(404, 'Tahun ajaran tidak ditemukan.');
        }

        return view('admin.pengaturan.penilaian', [
            'tahunAjaranList'        => $tahunAjaranList,
            'selectedTahunAjaranId'  => $selectedTahunAjaranId,
            'weights'                => $selectedTahunAjaranId ? $policy->weightsFor($selectedTahunAjaranId) : array_fill_keys(PenilaianPolicyService::COMPONENTS, 20),
            'maksPercobaan'          => $policy->maximumAttempts(),
            'kkm'                    => $policy->kkm(),
            'allowRetakeBelowKkm'    => $policy->allowRetakeBelowKkm(),
            'stopAfterPassing'       => $policy->stopAfterPassing(),
            'exitPolicy'             => $policy->exitPolicy(),
        ]);
    }

    public function updatePenilaian(Request $request, PenilaianPolicyService $policy): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran_id'                    => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'bobot'                               => ['required', 'array'],
            'bobot.*'                             => ['numeric', 'min:0', 'max:100'],
            'bobot.tugas'                         => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot.kuis'                          => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot.harian'                        => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot.uts'                            => ['required', 'numeric', 'min:0', 'max:100'],
            'bobot.uas'                            => ['required', 'numeric', 'min:0', 'max:100'],
            'maks_percobaan_kuis'                 => ['required', 'integer', 'min:1', 'max:10'],
            'kkm_minimum'                         => ['required', 'numeric', 'min:0', 'max:100'],
            'ulang_di_bawah_kkm'                  => ['required', 'boolean'],
            'hentikan_percobaan_setelah_lulus'    => ['required', 'boolean'],
            'kebijakan_keluar_ujian'              => ['required', 'in:resume,auto_submit'],
        ], [
            'tahun_ajaran_id.required' => 'Pilih tahun ajaran untuk menyimpan bobot nilai.',
        ]);

        $weights = array_map(fn($value) => round((float) $value, 2), $validated['bobot']);
        if (abs(array_sum($weights) - 100) > 0.001) {
            return back()->withErrors(['bobot' => 'Total persentase seluruh komponen nilai harus tepat 100%.'])
                ->withInput();
        }

        DB::transaction(function () use ($policy, $validated, $weights, $request) {
            $policy->saveWeights((int) $validated['tahun_ajaran_id'], $weights);
            $policy->saveQuizPolicy([
                'maks_percobaan_kuis'              => (int) $validated['maks_percobaan_kuis'],
                'kkm_minimum'                       => round((float) $validated['kkm_minimum'], 2),
                'ulang_di_bawah_kkm'                => $request->boolean('ulang_di_bawah_kkm'),
                'hentikan_percobaan_setelah_lulus'  => $request->boolean('hentikan_percobaan_setelah_lulus'),
                'kebijakan_keluar_ujian'            => $validated['kebijakan_keluar_ujian'],
            ]);
        });

        return redirect()->route('admin.pengaturan.penilaian', ['tahun_ajaran_id' => $validated['tahun_ajaran_id']])
            ->with('success', 'Bobot nilai dan kebijakan kuis/ujian berhasil disimpan.');
    }
}
