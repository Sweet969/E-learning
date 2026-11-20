<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminNilaiKuisIsianRequest;
use App\Http\Requests\Admin\AdminNilaiTugasRequest;
use App\Models\JawabanKuis;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PengumpulanTugas;
use App\Models\TahunAjaran;
use App\Services\KuisService;
use App\Services\TugasGradingService;
use Illuminate\Http\Request;

class KoreksiNilaiController extends Controller
{
    /**
     * Halaman indeks pencarian dan daftar koreksi nilai tugas dan kuis esai.
     */
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'tugas');
        if (!in_array($tab, ['tugas', 'kuis'])) {
            $tab = 'tugas';
        }

        $tahunAjaranId = $request->query('tahun_ajaran_id');
        $kelasId = $request->query('kelas_id');
        $mapelId = $request->query('mapel_id');
        $search = $request->query('q');

        $tahunAjaranList = TahunAjaran::orderBy('is_aktif', 'desc')->orderBy('nama', 'desc')->get();
        $kelasList = Kelas::when($tahunAjaranId, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))->orderBy('nama', 'asc')->get();
        $mapelList = MataPelajaran::when($tahunAjaranId, fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))->orderBy('nama', 'asc')->get();

        $tugasList = null;
        $kuisList = null;

        if ($tab === 'tugas') {
            $query = PengumpulanTugas::with([
                'tugas.pengajaran.kelas',
                'tugas.pengajaran.mataPelajaran',
                'tugas.pengajaran.tahunAjaran',
                'siswa',
                'latestRiwayat.actor',
            ]);

            if ($tahunAjaranId) {
                $query->whereHas('tugas.pengajaran', fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranId));
            }
            if ($kelasId) {
                $query->whereHas('tugas.pengajaran', fn($q) => $q->where('kelas_id', $kelasId));
            }
            if ($mapelId) {
                $query->whereHas('tugas.pengajaran', fn($q) => $q->where('mata_pelajaran_id', $mapelId));
            }
            if ($search) {
                $query->whereHas('siswa', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nip_nis', 'like', "%{$search}%");
                });
            }

            $tugasList = $query->orderBy('updated_at', 'desc')->paginate(15)->withQueryString();
        } else {
            $query = JawabanKuis::with([
                'kuis.pengajaran.kelas',
                'kuis.pengajaran.mataPelajaran',
                'kuis.pengajaran.tahunAjaran',
                'siswa',
                'soal',
                'latestRiwayat.actor',
            ])->whereHas('soal', fn($q) => $q->where('tipe', 'isian'));

            if ($tahunAjaranId) {
                $query->whereHas('kuis.pengajaran', fn($q) => $q->where('tahun_ajaran_id', $tahunAjaranId));
            }
            if ($kelasId) {
                $query->whereHas('kuis.pengajaran', fn($q) => $q->where('kelas_id', $kelasId));
            }
            if ($mapelId) {
                $query->whereHas('kuis.pengajaran', fn($q) => $q->where('mata_pelajaran_id', $mapelId));
            }
            if ($search) {
                $query->whereHas('siswa', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('nip_nis', 'like', "%{$search}%");
                });
            }

            $kuisList = $query->orderBy('updated_at', 'desc')->paginate(15)->withQueryString();
        }

        return view('admin.koreksi.index', compact(
            'tab',
            'tahunAjaranList',
            'kelasList',
            'mapelList',
            'tahunAjaranId',
            'kelasId',
            'mapelId',
            'search',
            'tugasList',
            'kuisList'
        ));
    }

    /**
     * Eksekusi koreksi nilai tugas oleh Admin dengan alasan wajib.
     */
    public function koreksiTugas(
        AdminNilaiTugasRequest $request,
        PengumpulanTugas $pengumpulan,
        TugasGradingService $service
    ) {
        $this->authorize('correct', $pengumpulan);

        $result = $service->correctByAdmin(
            pengumpulan: $pengumpulan,
            nilai: $request->nilai,
            alasanKoreksi: $request->alasan_koreksi,
            catatan: $request->catatan_guru,
            idempotencyKey: $request->idempotency_key,
            admin: auth()->user()
        );

        $msg = $result['is_replay']
            ? 'Koreksi nilai tugas telah berhasil disimpan sebelumnya (replay idempotent).'
            : 'Koreksi nilai tugas berhasil disimpan dengan alasan administratif.';

        $correlation = [
            'idempotency_key' => (string) $request->idempotency_key,
            'domain'          => 'tugas',
            'target_id'       => (string) $pengumpulan->id,
            'status'          => 'completed',
            'is_replay'       => !empty($result['is_replay']),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'success'         => true,
                'message'         => $msg,
                'data'            => $result,
                'correlation'     => $correlation,
                'idempotency_key' => (string) $request->idempotency_key,
                'domain'          => 'tugas',
                'target_id'       => (string) $pengumpulan->id,
                'status'          => 'completed',
            ]);
        }

        return back()
            ->with('success', $msg)
            ->with('idempotency_success', $correlation);
    }

    /**
     * Melihat riwayat perubahan nilai tugas.
     */
    public function riwayatTugas(PengumpulanTugas $pengumpulan)
    {
        $this->authorize('viewHistory', $pengumpulan);

        $riwayat = $pengumpulan->riwayatPenilaian()->with('actor')->orderBy('revisi_ke', 'asc')->get();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'riwayat' => $riwayat,
            ]);
        }

        return view('components.riwayat-penilaian-table', [
            'riwayat' => $riwayat,
            'targetTitle' => 'Tugas: ' . ($pengumpulan->tugas ? $pengumpulan->tugas->judul : '') . ' - ' . ($pengumpulan->siswa ? $pengumpulan->siswa->name : ''),
        ]);
    }

    /**
     * Eksekusi koreksi nilai kuis esai oleh Admin dengan alasan wajib.
     */
    public function koreksiKuis(
        AdminNilaiKuisIsianRequest $request,
        JawabanKuis $jawaban,
        KuisService $service
    ) {
        $this->authorize('correct', $jawaban);

        $result = $service->nilaiJawabanIsian(
            jawaban: $jawaban,
            poin: $request->poin,
            idempotencyKey: $request->idempotency_key,
            expectedRevisiKe: null,
            actor: auth()->user(),
            alasanKoreksi: $request->alasan_koreksi
        );

        $msg = $result['is_replay']
            ? 'Koreksi poin kuis esai telah berhasil disimpan sebelumnya (replay idempotent).'
            : 'Koreksi poin kuis esai berhasil disimpan dan total hasil kuis telah direkalkulasi.';

        $correlation = [
            'idempotency_key' => (string) $request->idempotency_key,
            'domain'          => 'kuis_isian',
            'target_id'       => (string) $jawaban->id,
            'status'          => 'completed',
            'is_replay'       => !empty($result['is_replay']),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'success'         => true,
                'message'         => $msg,
                'data'            => $result,
                'correlation'     => $correlation,
                'idempotency_key' => (string) $request->idempotency_key,
                'domain'          => 'kuis_isian',
                'target_id'       => (string) $jawaban->id,
                'status'          => 'completed',
            ]);
        }

        return back()
            ->with('success', $msg)
            ->with('idempotency_success', $correlation);
    }

    /**
     * Melihat riwayat perubahan nilai kuis esai.
     */
    public function riwayatKuis(JawabanKuis $jawaban)
    {
        $this->authorize('viewHistory', $jawaban);

        $riwayat = $jawaban->riwayatPenilaian()->with('actor')->orderBy('revisi_ke', 'asc')->get();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'riwayat' => $riwayat,
            ]);
        }

        return view('components.riwayat-penilaian-table', [
            'riwayat' => $riwayat,
            'targetTitle' => 'Kuis: ' . ($jawaban->kuis ? $jawaban->kuis->judul : '') . ' - ' . ($jawaban->siswa ? $jawaban->siswa->name : ''),
        ]);
    }
}
