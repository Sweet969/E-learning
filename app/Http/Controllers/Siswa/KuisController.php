<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\HasilKuis;
use App\Models\Kuis;
use App\Models\Pengajaran;
use App\Services\KuisService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class KuisController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas) {
            return view('siswa.kuis.index', [
                'kelas' => null,
                'pengajaranList' => collect(),
                'kuisList' => collect(),
                'selectedPengajaranId' => null,
            ]);
        }

        $pengajaranList = Pengajaran::with(['mataPelajaran', 'guru'])
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
            ->get();

        $selectedPengajaranId = $request->query('pengajaran_id');

        $kuisList = Kuis::whereHas('pengajaran', function ($q) use ($kelas, $selectedPengajaranId) {
            $q->where('kelas_id', $kelas->id);
            if ($selectedPengajaranId) {
                $q->where('id', $selectedPengajaranId);
            }
        })
        ->with([
            'pengajaran.mataPelajaran',
            'pengajaran.guru',
            'hasilKuis' => fn($q) => $q->where('siswa_id', $user->id)->orderBy('percobaan_ke', 'desc'),
        ])
        ->withCount('soal')
        ->orderBy('waktu_mulai', 'desc')
        ->paginate(10)
        ->withQueryString();

        return view('siswa.kuis.index', compact('kelas', 'pengajaranList', 'kuisList', 'selectedPengajaranId'));
    }

    public function mulai(Kuis $kuis)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas || $kuis->pengajaran->kelas_id !== $kelas->id) {
            abort(403, 'Anda tidak terdaftar di kelas untuk kuis ini.');
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($kuis, $user) {
            // Level 1 Lock: Kuis (menjaga serialisasi terhadap publikasi dan perubahan kuis)
            $lockedKuis = Kuis::where('id', $kuis->id)->lockForUpdate()->firstOrFail();

            // 1. Prioritaskan pengecekan sesi kuis yang sedang berjalan dan belum selesai (Level 2 Lock)
            $existingSession = HasilKuis::where('kuis_id', $lockedKuis->id)
                ->where('siswa_id', $user->id)
                ->whereNull('selesai_at')
                ->lockForUpdate()
                ->first();

            if ($existingSession) {
                // Cek apakah waktu sudah kedaluwarsa
                $deadline = $existingSession->mulai_at->copy()->addMinutes($lockedKuis->durasi_menit);
                if (now()->greaterThan($deadline)) {
                    $existingSession->update(['selesai_at' => now()]);
                    app(KuisService::class)->hitungNilaiAkhir($existingSession);
                } else {
                    // Lanjutkan sesi aktif yang masih berjalan
                    return redirect()->route('siswa.kuis.kerjakan', [$lockedKuis, $existingSession]);
                }
            }

            // Validasi apakah kuis sudah dipublikasikan (tidak boleh memulai attempt baru setelah publikasi)
            if ($lockedKuis->is_nilai_published) {
                return redirect()->route('siswa.kuis.index')
                    ->with('error', 'Kuis ini telah selesai dan nilainya telah dipublikasikan.');
            }

            // 2. Jika tidak ada sesi aktif, baru validasi kelayakan membuat percobaan baru
            if (!$lockedKuis->canAttempt($user->id)) {
                return redirect()->route('siswa.kuis.index')
                    ->with('error', 'Anda tidak dapat memulai kuis ini (periode kuis belum/sudah berakhir atau batas percobaan telah habis).');
            }

            $attemptNumber = $lockedKuis->getJumlahPercobaanSiswa($user->id) + 1;

            $hasilKuis = HasilKuis::create([
                'kuis_id'      => $lockedKuis->id,
                'siswa_id'     => $user->id,
                'percobaan_ke' => $attemptNumber,
                'mulai_at'     => now(),
            ]);

            return redirect()->route('siswa.kuis.kerjakan', [$lockedKuis, $hasilKuis]);
        });
    }

    public function kerjakan(Kuis $kuis, HasilKuis $hasilKuis)
    {
        $user = auth()->user();

        if ($hasilKuis->siswa_id !== $user->id || $hasilKuis->kuis_id !== $kuis->id) {
            abort(403, 'Akses sesi kuis tidak valid.');
        }

        if ($hasilKuis->selesai_at !== null) {
            return redirect()->route('siswa.kuis.selesai', [$kuis, $hasilKuis]);
        }

        // Cek durasi pengerjaan
        $waktuMulai = $hasilKuis->mulai_at;
        $waktuSelesaiMaks = $waktuMulai->copy()->addMinutes($kuis->durasi_menit);

        if (now()->greaterThan($waktuSelesaiMaks)) {
            // Waktu habis, auto submit
            app(KuisService::class)->autoScore($hasilKuis, []);
            return redirect()->route('siswa.kuis.selesai', [$kuis, $hasilKuis])
                ->with('warning', 'Waktu pengerjaan kuis telah habis.');
        }

        $sisaDetik = now()->diffInSeconds($waktuSelesaiMaks, false);

        $soalList = $kuis->soal()->with('pilihanJawaban')->get();

        return view('siswa.kuis.kerjakan', compact('kuis', 'hasilKuis', 'soalList', 'sisaDetik', 'waktuSelesaiMaks'));
    }

    public function submit(Request $request, Kuis $kuis, HasilKuis $hasilKuis, KuisService $kuisService)
    {
        $user = auth()->user();

        if ($hasilKuis->siswa_id !== $user->id || $hasilKuis->kuis_id !== $kuis->id) {
            abort(403, 'Akses sesi kuis tidak valid.');
        }

        if ($hasilKuis->selesai_at !== null) {
            return redirect()->route('siswa.kuis.selesai', [$kuis, $hasilKuis]);
        }

        $jawabanInputs = $request->input('jawaban', []);

        $kuisService->autoScore($hasilKuis, $jawabanInputs);

        return redirect()->route('siswa.kuis.selesai', [$kuis, $hasilKuis])
            ->with('success', 'Kuis berhasil diselesaikan!');
    }

    public function selesai(Kuis $kuis, HasilKuis $hasilKuis)
    {
        $user = auth()->user();

        if ($hasilKuis->siswa_id !== $user->id || $hasilKuis->kuis_id !== $kuis->id) {
            abort(403, 'Akses sesi kuis tidak valid.');
        }

        $hasilKuis->load(['jawaban.soal']);

        $totalSoal = $kuis->soal()->count();
        $soalPgCount = $kuis->soal()->where('tipe', 'pilihan_ganda')->count();
        $soalIsianCount = $kuis->soal()->where('tipe', 'isian')->count();

        $pgBenarCount = $hasilKuis->jawaban()
            ->whereHas('soal', fn($q) => $q->where('tipe', 'pilihan_ganda'))
            ->where('is_benar', true)
            ->count();

        $adaIsianPending = $hasilKuis->jawaban()
            ->whereHas('soal', fn($q) => $q->where('tipe', 'isian'))
            ->whereNull('poin_diperoleh')
            ->exists();

        return view('siswa.kuis.selesai', compact(
            'kuis',
            'hasilKuis',
            'totalSoal',
            'soalPgCount',
            'soalIsianCount',
            'pgBenarCount',
            'adaIsianPending'
        ));
    }
}
