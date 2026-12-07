<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\CatatanWaliKelas;
use App\Models\User;
use App\Services\RaporService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RaporController extends Controller
{
    public function __construct(private RaporService $raporService)
    {
    }

    /**
     * Daftar siswa pada rombel yang diampu sebagai wali kelas.
     */
    public function index(): View
    {
        $kelas = $this->raporService->kelasWaliAktif(Auth::user());

        if (!$kelas) {
            return view('guru.rapor.index', [
                'kelas'       => null,
                'siswaList'   => collect(),
                'catatanMap'  => collect(),
            ]);
        }

        $siswaList = $this->raporService->siswaKelas($kelas);

        $catatanMap = CatatanWaliKelas::where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->whereIn('siswa_id', $siswaList->pluck('id'))
            ->get()
            ->keyBy('siswa_id');

        return view('guru.rapor.index', compact('kelas', 'siswaList', 'catatanMap'));
    }

    /**
     * Rapor satu siswa (nilai, kehadiran, dan catatan wali kelas).
     */
    public function show(User $siswa): View
    {
        [$kelas] = $this->authorizeSiswa($siswa);

        return view('guru.rapor.show', [
            'kelas'   => $kelas,
            'siswa'   => $siswa,
            'rapor'   => $this->raporService->buildRapor($kelas, $siswa),
            'catatan' => $this->raporService->catatanFor($kelas, $siswa),
        ]);
    }

    /**
     * Simpan atau perbarui keterangan wali kelas untuk siswa.
     */
    public function simpanCatatan(Request $request, User $siswa): RedirectResponse
    {
        [$kelas] = $this->authorizeSiswa($siswa);

        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'catatan.max' => 'Catatan wali kelas maksimal 1000 karakter.',
        ]);

        $this->raporService->simpanCatatan(
            $kelas,
            $siswa,
            (int) Auth::id(),
            filled($data['catatan'] ?? null) ? trim($data['catatan']) : null
        );

        return redirect()->route('guru.rapor.show', $siswa)
            ->with('success', 'Keterangan wali kelas untuk ' . $siswa->name . ' berhasil disimpan.');
    }

    /**
     * Unduh rapor siswa dalam format PDF.
     */
    public function cetak(User $siswa): Response
    {
        [$kelas] = $this->authorizeSiswa($siswa);

        $pdf = Pdf::loadView('guru.rapor.pdf', [
            'kelas'        => $kelas,
            'siswa'        => $siswa,
            'rapor'        => $this->raporService->buildRapor($kelas, $siswa),
            'catatan'      => $this->raporService->catatanFor($kelas, $siswa),
            'tahunAjaran'  => $kelas->tahunAjaran,
            'tanggalCetak' => now('Asia/Jakarta')->translatedFormat('d F Y'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('rapor-' . $siswa->nip_nis . '.pdf');
    }

    /**
     * Pastikan pengguna adalah wali kelas pada TA aktif dan siswa terdaftar di rombel tersebut.
     *
     * @return array{0: \App\Models\Kelas}
     */
    private function authorizeSiswa(User $siswa): array
    {
        $kelas = $this->raporService->kelasWaliAktif(Auth::user());

        if (!$kelas) {
            abort(403, 'Anda bukan wali kelas pada tahun ajaran aktif.');
        }

        if (!$siswa->isSiswa() || !$this->raporService->siswaTerdaftar($kelas, $siswa)) {
            abort(403, 'Siswa ini tidak berada pada rombel kelas wali Anda.');
        }

        return [$kelas];
    }
}
