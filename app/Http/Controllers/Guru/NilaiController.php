<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Services\LaporanService;
use Illuminate\Http\Request;

class NilaiController extends Controller
{
    public function index(Request $request, LaporanService $laporanService)
    {
        $guruId = auth()->id();
        $pengajaranList = Pengajaran::with(['kelas', 'mataPelajaran', 'tahunAjaran'])
            ->where('guru_id', $guruId)
            ->whereHas('tahunAjaran', fn($q) => $q->where('is_aktif', true))
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');
        $selectedPengajaran = $pengajaranList->firstWhere('id', $selectedPengajaranId) ?? $pengajaranList->first();

        $rekapData = [];
        if ($selectedPengajaran) {
            $rekapData = $laporanService->getRekapNilaiKelas(
                $selectedPengajaran->tahun_ajaran_id,
                $selectedPengajaran->kelas_id,
                $selectedPengajaran->id
            );
        }

        return view('guru.nilai.index', compact('pengajaranList', 'selectedPengajaran', 'rekapData'));
    }

    public function input(Pengajaran $pengajaran)
    {
        if ($pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        $pengajaran->load(['kelas.siswa', 'mataPelajaran', 'tahunAjaran']);
        $siswaList = $pengajaran->kelas->siswa()->orderBy('name')->get();

        // Ambil nilai yang sudah ada
        $existingNilai = Nilai::where('pengajaran_id', $pengajaran->id)
            ->get()
            ->groupBy('siswa_id');

        return view('guru.nilai.input', compact('pengajaran', 'siswaList', 'existingNilai'));
    }

    public function simpan(Request $request, Pengajaran $pengajaran)
    {
        if ($pengajaran->guru_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses.');
        }

        $request->validate([
            'jenis' => ['required', 'in:harian,uts,uas,akhir'],
            'nilai' => ['required', 'array'],
            'nilai.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'keterangan' => ['nullable', 'array'],
            'keterangan.*' => ['nullable', 'string', 'max:255'],
        ]);

        $jenis = $request->jenis;

        foreach ($request->nilai as $siswaId => $skor) {
            if ($skor !== null && $skor !== '') {
                Nilai::updateOrCreate(
                    [
                        'pengajaran_id' => $pengajaran->id,
                        'siswa_id'      => $siswaId,
                        'jenis'         => $jenis,
                    ],
                    [
                        'nilai'      => $skor,
                        'keterangan' => $request->keterangan[$siswaId] ?? null,
                    ]
                );
            }
        }

        return redirect()->route('guru.nilai.index', ['pengajaran_id' => $pengajaran->id])
            ->with('success', 'Nilai ' . strtoupper($jenis) . ' berhasil disimpan.');
    }
}
