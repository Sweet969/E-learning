<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Pengajaran;
use App\Services\LaporanService;
use App\Services\PenilaianPolicyService;
use Illuminate\Http\Request;

class NilaiController extends Controller
{
    public function index(Request $request, LaporanService $laporanService)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas) {
            return view('siswa.nilai.index', [
                'kelas' => null,
                'mapelScores' => [],
                'weights' => array_fill_keys(PenilaianPolicyService::COMPONENTS, 20),
            ]);
        }

        $rekapData = $laporanService->getRekapNilaiKelas(
            $kelas->tahun_ajaran_id,
            $kelas->id
        );

        $siswaRekap = collect($rekapData['rekap'] ?? [])->firstWhere('siswa.id', $user->id);
        $mapelScores = $siswaRekap['mapel_scores'] ?? [];

        $weights = $rekapData['weights'] ?? array_fill_keys(PenilaianPolicyService::COMPONENTS, 20);

        return view('siswa.nilai.index', compact('kelas', 'mapelScores', 'weights'));
    }
}
