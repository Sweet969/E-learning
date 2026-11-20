<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AbsensiExport;
use App\Exports\NilaiExport;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\TahunAjaran;
use App\Services\LaporanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class LaporanController extends Controller
{
    public function absensi(Request $request, LaporanService $laporanService): View
    {
        $this->validateDateFilter($request);

        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);
        $selectedKelasId = $request->get('kelas_id');
        $selectedMapelId = $request->get('mata_pelajaran_id');
        $tanggalMulai    = $request->get('tanggal_mulai');
        $tanggalSelesai  = $request->get('tanggal_selesai');

        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();
        $kelasList = Kelas::when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))->get();
        $mapelList = MataPelajaran::when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))->orderBy('nama')->get();

        $dataLaporan = ['total_pertemuan' => 0, 'rekap' => []];

        if ($selectedTahunId) {
            $dataLaporan = $laporanService->getRekapAbsensi(
                $selectedTahunId,
                $selectedKelasId ? (int)$selectedKelasId : null,
                $selectedMapelId ? (int)$selectedMapelId : null,
                $tanggalMulai,
                $tanggalSelesai,
                null,
                null,
                35,
                max((int) $request->get('page', 1), 1)
            );
        }

        return view('admin.laporan.absensi', compact(
            'tahunAjaranList',
            'kelasList',
            'mapelList',
            'selectedTahunId',
            'selectedKelasId',
            'selectedMapelId',
            'tanggalMulai',
            'tanggalSelesai',
            'dataLaporan',
            'tahunAjaranAktif'
        ));
    }

    public function exportAbsensiPdf(Request $request, LaporanService $laporanService): Response
    {
        $this->validateDateFilter($request);

        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);
        $selectedKelasId = $request->get('kelas_id');
        $selectedMapelId = $request->get('mata_pelajaran_id');

        $tahunAjaran = TahunAjaran::findOrFail($selectedTahunId);
        $kelas = $selectedKelasId ? Kelas::find($selectedKelasId) : null;
        $mapel = $selectedMapelId ? MataPelajaran::find($selectedMapelId) : null;

        $data = $laporanService->getRekapAbsensi(
            $selectedTahunId,
            $selectedKelasId ? (int)$selectedKelasId : null,
            $selectedMapelId ? (int)$selectedMapelId : null,
            $request->get('tanggal_mulai'),
            $request->get('tanggal_selesai')
        );

        $pdf = Pdf::loadView('admin.laporan.absensi-pdf', [
            'rekap'       => $data['rekap'],
            'total'       => $data['total_pertemuan'],
            'tahunAjaran' => $tahunAjaran,
            'kelas'       => $kelas,
            'mapel'       => $mapel,
            'tanggalCetak'=> now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        $fileName = 'laporan-absensi-' . now()->format('YmdHis') . '.pdf';

        return $pdf->download($fileName);
    }

    public function exportAbsensiExcel(Request $request, LaporanService $laporanService): BinaryFileResponse
    {
        $this->validateDateFilter($request);

        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);
        $selectedKelasId = $request->get('kelas_id');
        $selectedMapelId = $request->get('mata_pelajaran_id');

        $tahunAjaran = TahunAjaran::findOrFail($selectedTahunId);
        $kelas = $selectedKelasId ? Kelas::find($selectedKelasId) : null;
        $mapel = $selectedMapelId ? MataPelajaran::find($selectedMapelId) : null;

        $data = $laporanService->getRekapAbsensi(
            $selectedTahunId,
            $selectedKelasId ? (int)$selectedKelasId : null,
            $selectedMapelId ? (int)$selectedMapelId : null,
            $request->get('tanggal_mulai'),
            $request->get('tanggal_selesai')
        );

        $fileName = 'laporan-absensi-' . now()->format('YmdHis') . '.xlsx';

        return Excel::download(new AbsensiExport($data, $tahunAjaran, $kelas, $mapel), $fileName);
    }

    /**
     * Validasi parameter filter rentang tanggal laporan absensi.
     */
    protected function validateDateFilter(Request $request): array
    {
        return $request->validate([
            'tanggal_mulai'   => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
        ], [
            'tanggal_mulai.date_format'      => 'Format tanggal mulai harus YYYY-MM-DD.',
            'tanggal_selesai.date_format'    => 'Format tanggal selesai harus YYYY-MM-DD.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
        ]);
    }

    public function nilai(Request $request, LaporanService $laporanService): View
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);
        $selectedKelasId = $request->get('kelas_id');
        $selectedPengajaranId = $request->get('pengajaran_id');

        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();
        $kelasList = Kelas::when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))->get();

        $firstKelas = $kelasList->first();
        $activeKelasId = $selectedKelasId ? (int)$selectedKelasId : $firstKelas?->id;

        $pengajaranList = collect();
        $rekapData = [];

        if ($selectedTahunId && $activeKelasId) {
            $pengajaranList = Pengajaran::with('mataPelajaran')
                ->where('tahun_ajaran_id', $selectedTahunId)
                ->where('kelas_id', $activeKelasId)
                ->get();

            $rekapData = $laporanService->getRekapNilaiKelas(
                (int)$selectedTahunId,
                $activeKelasId,
                $selectedPengajaranId ? (int)$selectedPengajaranId : null
            );
        }

        return view('admin.laporan.nilai', compact(
            'tahunAjaranList',
            'kelasList',
            'pengajaranList',
            'selectedTahunId',
            'activeKelasId',
            'selectedPengajaranId',
            'rekapData'
        ));
    }

    public function exportNilaiPdf(Request $request, LaporanService $laporanService): Response
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);
        $selectedKelasId = $request->get('kelas_id');
        $selectedPengajaranId = $request->get('pengajaran_id');

        $tahunAjaran = TahunAjaran::findOrFail($selectedTahunId);
        $kelas = Kelas::findOrFail($selectedKelasId);

        $rekapData = $laporanService->getRekapNilaiKelas(
            (int)$selectedTahunId,
            (int)$selectedKelasId,
            $selectedPengajaranId ? (int)$selectedPengajaranId : null
        );

        $pdf = Pdf::loadView('admin.laporan.nilai-pdf', [
            'tahunAjaran'   => $tahunAjaran,
            'kelas'         => $kelas,
            'rekapData'     => $rekapData,
            'tanggalCetak'  => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        $fileName = 'laporan-nilai-' . now()->format('YmdHis') . '.pdf';

        return $pdf->download($fileName);
    }

    public function exportNilaiExcel(Request $request, LaporanService $laporanService): BinaryFileResponse
    {
        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);
        $selectedKelasId = $request->get('kelas_id');
        $selectedPengajaranId = $request->get('pengajaran_id');

        $tahunAjaran = TahunAjaran::findOrFail($selectedTahunId);
        $kelas = Kelas::findOrFail($selectedKelasId);

        $rekapData = $laporanService->getRekapNilaiKelas(
            (int)$selectedTahunId,
            (int)$selectedKelasId,
            $selectedPengajaranId ? (int)$selectedPengajaranId : null
        );

        $fileName = 'laporan-nilai-' . now()->format('YmdHis') . '.xlsx';

        return Excel::download(new NilaiExport([
            'tahunAjaran' => $tahunAjaran,
            'kelas'       => $kelas,
            'rekapData'   => $rekapData,
        ]), $fileName);
    }
}
