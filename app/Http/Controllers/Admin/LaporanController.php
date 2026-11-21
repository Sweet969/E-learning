<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AbsensiExport;
use App\Exports\NilaiExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KoreksiAbsensiRequest;
use App\Models\Absensi;
use App\Models\JadwalPertemuan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pengajaran;
use App\Models\RiwayatKoreksiAbsensi;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\LaporanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        $selectedJadwalId = $request->get('jadwal_id');
        $tanggalMulai    = $request->get('tanggal_mulai');
        $tanggalSelesai  = $request->get('tanggal_selesai');

        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();
        $kelasList = Kelas::when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))->get();
        $mapelList = MataPelajaran::when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))->orderBy('nama')->get();

        $dataLaporan = ['total_pertemuan' => 0, 'rekap' => []];
        $jadwalList = collect();
        $selectedJadwal = null;
        $absensiPertemuanList = collect();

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

            // Daftar pertemuan untuk keperluan koreksi presensi pertemuan (R7)
            $jadwalList = JadwalPertemuan::with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
                ->whereHas('pengajaran', function ($q) use ($selectedTahunId, $selectedKelasId, $selectedMapelId) {
                    $q->where('tahun_ajaran_id', $selectedTahunId);
                    if ($selectedKelasId) {
                        $q->where('kelas_id', $selectedKelasId);
                    }
                    if ($selectedMapelId) {
                        $q->where('mata_pelajaran_id', $selectedMapelId);
                    }
                })
                ->orderBy('tanggal', 'desc')
                ->orderBy('jam_mulai', 'desc')
                ->limit(50)
                ->get();

            if ($selectedJadwalId) {
                $selectedJadwal = JadwalPertemuan::with(['pengajaran.kelas', 'pengajaran.mataPelajaran'])
                    ->find($selectedJadwalId);

                if ($selectedJadwal) {
                    $absensiPertemuanList = Absensi::with(['siswa', 'riwayatKoreksi.admin'])
                        ->where('jadwal_pertemuan_id', $selectedJadwal->id)
                        ->get();
                }
            }
        }

        return view('admin.laporan.absensi', compact(
            'tahunAjaranList',
            'kelasList',
            'mapelList',
            'selectedTahunId',
            'selectedKelasId',
            'selectedMapelId',
            'selectedJadwalId',
            'jadwalList',
            'selectedJadwal',
            'absensiPertemuanList',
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
        $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', 'exists:tahun_ajaran,id'],
            'kelas_id'        => ['nullable', 'integer', 'exists:kelas,id'],
            'pengajaran_id'   => ['nullable', 'integer', 'exists:pengajaran,id'],
            'siswa_id'        => ['nullable', 'integer', 'exists:users,id'],
        ], [
            'tahun_ajaran_id.exists' => 'Tahun ajaran tidak valid.',
            'kelas_id.exists'        => 'Kelas tidak valid.',
            'pengajaran_id.exists'   => 'Mata pelajaran tidak valid.',
            'siswa_id.exists'        => 'Siswa tidak ditemukan pada sistem.',
        ]);

        $tahunAjaranAktif = TahunAjaran::where('is_aktif', true)->first();
        $selectedTahunId = $request->get('tahun_ajaran_id', $tahunAjaranAktif?->id);
        $selectedKelasId = $request->get('kelas_id');
        $selectedPengajaranId = $request->get('pengajaran_id');
        $selectedSiswaId = $request->get('siswa_id');

        $tahunAjaranList = TahunAjaran::orderBy('id', 'desc')->get();
        $kelasList = Kelas::when($selectedTahunId, fn($q) => $q->where('tahun_ajaran_id', $selectedTahunId))->get();

        $firstKelas = $kelasList->first();
        $activeKelasId = $selectedKelasId ? (int)$selectedKelasId : $firstKelas?->id;

        $pengajaranList = collect();
        $siswaFilterList = collect();
        $selectedSiswa = null;
        $rekapData = [];

        if ($selectedTahunId && $activeKelasId) {
            $pengajaranList = Pengajaran::with(['mataPelajaran', 'guru'])
                ->where('tahun_ajaran_id', $selectedTahunId)
                ->where('kelas_id', $activeKelasId)
                ->get();

            $siswaFilterList = User::siswa()
                ->whereHas('siswaKelas', function ($q) use ($selectedTahunId, $activeKelasId) {
                    $q->where('tahun_ajaran_id', $selectedTahunId)
                      ->where('kelas_id', $activeKelasId);
                })
                ->orderBy('name')
                ->get();

            if ($selectedSiswaId) {
                $selectedSiswa = $siswaFilterList->firstWhere('id', (int) $selectedSiswaId);
            }

            $rekapData = $laporanService->getRekapNilaiKelas(
                (int) $selectedTahunId,
                $activeKelasId,
                $selectedPengajaranId ? (int) $selectedPengajaranId : null,
                $selectedSiswaId ? (int) $selectedSiswaId : null
            );
        }

        return view('admin.laporan.nilai', compact(
            'tahunAjaranList',
            'kelasList',
            'pengajaranList',
            'siswaFilterList',
            'selectedTahunId',
            'activeKelasId',
            'selectedPengajaranId',
            'selectedSiswaId',
            'selectedSiswa',
            'rekapData'
        ));
    }

    public function exportNilaiPdf(Request $request, LaporanService $laporanService): Response
    {
        $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'kelas_id'        => ['required', 'integer', 'exists:kelas,id'],
            'pengajaran_id'   => ['nullable', 'integer', 'exists:pengajaran,id'],
            'siswa_id'        => ['nullable', 'integer', 'exists:users,id'],
        ], [
            'tahun_ajaran_id.required' => 'Tahun ajaran wajib dipilih.',
            'kelas_id.required'        => 'Kelas wajib dipilih.',
            'siswa_id.exists'          => 'Siswa tidak valid.',
        ]);

        $selectedTahunId = $request->get('tahun_ajaran_id');
        $selectedKelasId = $request->get('kelas_id');
        $selectedPengajaranId = $request->get('pengajaran_id');
        $selectedSiswaId = $request->get('siswa_id');

        $tahunAjaran = TahunAjaran::findOrFail($selectedTahunId);
        $kelas = Kelas::findOrFail($selectedKelasId);
        $selectedSiswa = $selectedSiswaId ? User::find($selectedSiswaId) : null;

        $rekapData = $laporanService->getRekapNilaiKelas(
            (int) $selectedTahunId,
            (int) $selectedKelasId,
            $selectedPengajaranId ? (int) $selectedPengajaranId : null,
            $selectedSiswaId ? (int) $selectedSiswaId : null
        );

        $pdf = Pdf::loadView('admin.laporan.nilai-pdf', [
            'tahunAjaran'   => $tahunAjaran,
            'kelas'         => $kelas,
            'selectedSiswa' => $selectedSiswa,
            'rekapData'     => $rekapData,
            'tanggalCetak'  => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        $fileName = 'laporan-nilai-' . now()->format('YmdHis') . '.pdf';

        return $pdf->download($fileName);
    }

    public function exportNilaiExcel(Request $request, LaporanService $laporanService): BinaryFileResponse
    {
        $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'kelas_id'        => ['required', 'integer', 'exists:kelas,id'],
            'pengajaran_id'   => ['nullable', 'integer', 'exists:pengajaran,id'],
            'siswa_id'        => ['nullable', 'integer', 'exists:users,id'],
        ], [
            'tahun_ajaran_id.required' => 'Tahun ajaran wajib dipilih.',
            'kelas_id.required'        => 'Kelas wajib dipilih.',
            'siswa_id.exists'          => 'Siswa tidak valid.',
        ]);

        $selectedTahunId = $request->get('tahun_ajaran_id');
        $selectedKelasId = $request->get('kelas_id');
        $selectedPengajaranId = $request->get('pengajaran_id');
        $selectedSiswaId = $request->get('siswa_id');

        $tahunAjaran = TahunAjaran::findOrFail($selectedTahunId);
        $kelas = Kelas::findOrFail($selectedKelasId);
        $selectedSiswa = $selectedSiswaId ? User::find($selectedSiswaId) : null;

        $rekapData = $laporanService->getRekapNilaiKelas(
            (int) $selectedTahunId,
            (int) $selectedKelasId,
            $selectedPengajaranId ? (int) $selectedPengajaranId : null,
            $selectedSiswaId ? (int) $selectedSiswaId : null
        );

        $fileName = 'laporan-nilai-' . now()->format('YmdHis') . '.xlsx';

        return Excel::download(new NilaiExport([
            'tahunAjaran'   => $tahunAjaran,
            'kelas'         => $kelas,
            'selectedSiswa' => $selectedSiswa,
            'rekapData'     => $rekapData,
        ]), $fileName);
    }

    /**
     * Koreksi status absensi siswa oleh Administrator dengan alasan wajib dan pencatatan audit log (R7).
     */
    public function koreksiAbsensi(KoreksiAbsensiRequest $request, JadwalPertemuan $jadwal): RedirectResponse|JsonResponse
    {
        $absensi = Absensi::findOrFail($request->absensi_id);

        // Validasi record absensi harus merupakan bagian dari jadwal pertemuan yang dipilih
        if ((int) $absensi->jadwal_pertemuan_id !== (int) $jadwal->id) {
            $pesan = 'Record absensi tidak sesuai dengan jadwal pertemuan yang dipilih.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['message' => $pesan], 422);
            }
            return back()->with('error', $pesan);
        }

        // Validasi siswa terdaftar pada rombel kelas & tahun ajaran jadwal ini
        $isStudentInClass = DB::table('siswa_kelas')
            ->where('siswa_id', $absensi->siswa_id)
            ->where('kelas_id', $jadwal->pengajaran->kelas_id)
            ->where('tahun_ajaran_id', $jadwal->pengajaran->tahun_ajaran_id)
            ->exists();

        if (!$isStudentInClass) {
            $pesan = 'Siswa tidak terdaftar dalam rombel kelas untuk jadwal pertemuan ini.';
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['message' => $pesan], 422);
            }
            return back()->with('error', $pesan);
        }

        // Eksekusi atomik dalam transaksi database: pembaharuan absensi + audit log append-only
        DB::transaction(function () use ($absensi, $jadwal, $request) {
            $statusSebelum = $absensi->status;
            $statusBaru = $request->status;

            $absensi->status = $statusBaru;
            $absensi->save();

            RiwayatKoreksiAbsensi::create([
                'absensi_id'          => $absensi->id,
                'jadwal_pertemuan_id' => $jadwal->id,
                'siswa_id'            => $absensi->siswa_id,
                'admin_id'            => Auth::id(),
                'status_sebelum'      => $statusSebelum,
                'status_sesudah'      => $statusBaru,
                'alasan'              => $request->alasan,
                'created_at'          => now(),
            ]);
        });

        $pesan = "Status absensi siswa {$absensi->siswa?->name} berhasil dikoreksi menjadi " . ucfirst($request->status) . " dan dicatat dalam audit log.";

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $pesan,
                'data'    => $absensi->fresh(),
            ]);
        }

        return back()->with('success', $pesan);
    }

    /**
     * Ambil riwayat audit log koreksi absensi untuk jadwal pertemuan terkait.
     */
    public function riwayatAbsensi(Request $request, JadwalPertemuan $jadwal): JsonResponse
    {
        $riwayat = RiwayatKoreksiAbsensi::with(['siswa', 'admin'])
            ->where('jadwal_pertemuan_id', $jadwal->id)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'jadwal_id' => $jadwal->id,
            'riwayat'   => $riwayat,
        ]);
    }
}
