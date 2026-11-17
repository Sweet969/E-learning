<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Nilai;
use App\Models\Pengajaran;
use App\Models\User;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $pengajaran->load(['mataPelajaran', 'tahunAjaran', 'kelas']);
        $siswaList = User::siswa()
            ->whereHas('siswaKelas', function ($q) use ($pengajaran) {
                $q->where('kelas_id', $pengajaran->kelas_id)
                  ->where('tahun_ajaran_id', $pengajaran->tahun_ajaran_id);
            })
            ->orderBy('name')
            ->get();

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

        // Normalisasi input nilai desimal (dukung koma ',' dan titik '.') sebelum validasi
        // Pertahankan presisi asli untuk validasi (jangan round() sebelum validasi rentang dan desimal)
        if ($request->has('nilai') && is_array($request->nilai)) {
            $normalizedNilai = [];
            foreach ($request->nilai as $sId => $val) {
                if ($val === null || $val === '') {
                    $normalizedNilai[$sId] = null;
                } elseif (is_string($val)) {
                    $cleanVal = trim($val);
                    $normalizedNilai[$sId] = str_replace(',', '.', $cleanVal);
                } else {
                    $normalizedNilai[$sId] = $val;
                }
            }
            $request->merge(['nilai' => $normalizedNilai]);
        }

        $request->validate([
            'jenis' => ['required', 'in:harian,uts,uas,akhir'],
            'nilai' => ['required', 'array'],
            'nilai.*' => [
                'nullable',
                'bail',
                function ($attribute, $value, $fail) {
                    if (!is_scalar($value)) {
                        $fail('Nilai harus berupa angka skalar tunggal.');
                    }
                },
                'numeric',
                'min:0',
                'max:100',
                'regex:/^\d+(\.\d{1,2})?$/',
                'decimal:0,2',
            ],
            'keterangan' => ['nullable', 'array'],
            'keterangan.*' => ['nullable', 'string', 'max:255'],
        ], [
            'nilai.*.numeric' => 'Nilai harus berupa angka valid (0 - 100).',
            'nilai.*.min' => 'Nilai minimal adalah 0.',
            'nilai.*.max' => 'Nilai maksimal adalah 100.',
            'nilai.*.regex' => 'Nilai maksimal memiliki 2 angka di belakang koma.',
            'nilai.*.decimal' => 'Nilai maksimal memiliki 2 angka di belakang koma.',
        ]);

        // Ambil seluruh ID siswa yang sah terdaftar di kelas dan tahun ajaran pengajaran ini
        $validSiswaIds = User::siswa()
            ->whereHas('siswaKelas', function ($q) use ($pengajaran) {
                $q->where('kelas_id', $pengajaran->kelas_id)
                  ->where('tahun_ajaran_id', $pengajaran->tahun_ajaran_id);
            })
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();

        // Validasi seluruh ID dari payload nilai
        $submittedStudentIds = array_map('intval', array_keys($request->nilai));
        $invalidIds = array_diff($submittedStudentIds, $validSiswaIds);

        if (!empty($invalidIds)) {
            abort(403, 'Terdapat siswa yang tidak terdaftar pada kelas dan tahun ajaran pengajaran ini.');
        }

        // Pastikan array keterangan juga hanya memuat ID siswa yang valid
        if ($request->has('keterangan') && is_array($request->keterangan)) {
            $submittedKetIds = array_map('intval', array_keys($request->keterangan));
            $invalidKetIds = array_diff($submittedKetIds, $validSiswaIds);
            if (!empty($invalidKetIds)) {
                abort(403, 'Terdapat keterangan untuk siswa yang tidak terdaftar pada kelas dan tahun ajaran pengajaran ini.');
            }
        }

        $jenis = $request->jenis;

        DB::transaction(function () use ($request, $pengajaran, $jenis, $validSiswaIds) {
            foreach ($request->nilai as $siswaId => $skor) {
                $siswaId = (int) $siswaId;
                if (!in_array($siswaId, $validSiswaIds, true)) {
                    continue;
                }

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
        });

        return redirect()->route('guru.nilai.index', ['pengajaran_id' => $pengajaran->id])
            ->with('success', 'Nilai ' . strtoupper($jenis) . ' berhasil disimpan.');
    }
}
