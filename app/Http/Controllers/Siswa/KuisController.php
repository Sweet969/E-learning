<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kuis;
use App\Models\Pengajaran;
use App\Services\KuisService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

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

        $kuisList = Kuis::when(Schema::hasColumn('kuis', 'is_published'), fn($q) => $q->where('is_published', true))
            ->whereHas('pengajaran', function ($q) use ($kelas, $selectedPengajaranId) {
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

    public function mulai(Request $request, Kuis $kuis)
    {
        $user = auth()->user();
        $kelas = $user->kelasAktif;

        if (!$kelas || $kuis->pengajaran->kelas_id !== $kelas->id) {
            abort(403, 'Anda tidak terdaftar di kelas untuk kuis ini.');
        }

        // Cek rate limit token terlebih dahulu sebelum masuk transaksi jika ujian bertoken
        $rateKey = "ujian_token:{$user->id}:{$request->ip()}";
        if ($kuis->isUjianResmi() && !empty($kuis->token_akses) && RateLimiter::tooManyAttempts($rateKey, 5)) {
            abort(429, 'Terlalu banyak percobaan token ujian. Silakan tunggu 1 menit.');
        }

        return DB::transaction(function () use ($request, $kuis, $user, $rateKey) {
            // Level 1 Lock: Kuis (menjaga serialisasi terhadap publikasi dan perubahan kuis)
            $lockedKuis = Kuis::where('id', $kuis->id)->lockForUpdate()->firstOrFail();

            // 1. Prioritaskan pengecekan sesi kuis yang sedang berjalan dan belum selesai (Level 2 Lock)
            $existingSession = HasilKuis::where('kuis_id', $lockedKuis->id)
                ->where('siswa_id', $user->id)
                ->whereNull('selesai_at')
                ->lockForUpdate()
                ->first();

            if ($existingSession) {
                // Cek apakah waktu efektif sudah kedaluwarsa
                $deadline = $existingSession->getEffectiveDeadline($lockedKuis);
                if (now()->greaterThan($deadline)) {
                    app(KuisService::class)->autoScore($existingSession, [], true);
                } else {
                    // Lanjutkan sesi aktif yang masih berjalan (tanpa meminta ulang token)
                    return redirect()->route('siswa.kuis.kerjakan', [$lockedKuis, $existingSession]);
                }
            }

            if ($lockedKuis->isUjianResmi() && (!$lockedKuis->is_published || $lockedKuis->soal()->count() === 0)) {
                return redirect()->route('siswa.kuis.index')
                    ->with('error', 'Ujian ini belum diterbitkan atau belum memiliki soal.');
            }

            // Validasi apakah kuis sudah dipublikasikan nilainya (tidak boleh memulai attempt baru setelah publikasi)
            if ($lockedKuis->is_nilai_published) {
                return redirect()->route('siswa.kuis.index')
                    ->with('error', 'Kuis ini telah selesai dan nilainya telah dipublikasikan.');
            }

            // 2. Jika tidak ada sesi aktif, baru validasi kelayakan membuat percobaan baru
            if (!$lockedKuis->canAttempt($user->id)) {
                return redirect()->route('siswa.kuis.index')
                    ->with('error', 'Anda tidak dapat memulai kuis ini (periode kuis belum/sudah berakhir atau batas percobaan telah habis).');
            }

            // 3. Verifikasi token akses bila ujian bertoken
            if ($lockedKuis->isUjianResmi() && !empty($lockedKuis->token_akses)) {
                if (!$lockedKuis->verifyToken($request->input('token'))) {
                    RateLimiter::hit($rateKey, 60);
                    Log::warning('Percobaan token ujian gagal', [
                        'kuis_id'  => $lockedKuis->id,
                        'siswa_id' => $user->id,
                    ]);

                    return redirect()->route('siswa.kuis.index')
                        ->with('error', 'Token akses ujian salah atau belum diisi.');
                }
                RateLimiter::clear($rateKey);
            }

            $attemptNumber = $lockedKuis->getJumlahPercobaanSiswa($user->id) + 1;

            $attemptData = [
                'kuis_id'      => $lockedKuis->id,
                'siswa_id'     => $user->id,
                'percobaan_ke' => $attemptNumber,
                'mulai_at'     => now(),
            ];

            if (Schema::hasColumn('hasil_kuis', 'urutan_soal_json') && ($lockedKuis->acak_soal || $lockedKuis->acak_opsi)) {
                $soalAll = $lockedKuis->soal()->with('pilihanJawaban')->get();

                if ($lockedKuis->acak_soal) {
                    $soalIds = $soalAll->pluck('id')->all();
                    shuffle($soalIds);
                    $attemptData['urutan_soal_json'] = $soalIds;
                }

                if ($lockedKuis->acak_opsi) {
                    $opsiMap = [];
                    foreach ($soalAll as $s) {
                        if ($s->isPilihanGanda()) {
                            $pIds = $s->pilihanJawaban->pluck('id')->all();
                            shuffle($pIds);
                            $opsiMap[$s->id] = $pIds;
                        }
                    }
                    $attemptData['urutan_opsi_json'] = $opsiMap;
                }
            }

            $hasilKuis = HasilKuis::create($attemptData);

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

        // Cek batas waktu efektif (yang lebih awal antara mulai_at + durasi dan waktu_selesai kuis)
        $waktuSelesaiMaks = $hasilKuis->getEffectiveDeadline($kuis);

        if (now()->greaterThan($waktuSelesaiMaks)) {
            // Waktu habis, selesaikan dengan jawaban yang sudah tersimpan otomatis
            app(KuisService::class)->autoScore($hasilKuis, [], true);
            return redirect()->route('siswa.kuis.selesai', [$kuis, $hasilKuis])
                ->with('warning', 'Waktu pengerjaan kuis telah habis.');
        }

        $sisaDetik = max(0, now()->diffInSeconds($waktuSelesaiMaks, false));

        $soalList = $hasilKuis->orderSoalAndPilihan($kuis->soal()->with('pilihanJawaban')->get());
        $savedJawaban = $hasilKuis->jawaban()->get()->keyBy('soal_id');

        return view('siswa.kuis.kerjakan', compact('kuis', 'hasilKuis', 'soalList', 'savedJawaban', 'sisaDetik', 'waktuSelesaiMaks'));
    }

    public function autosave(Request $request, Kuis $kuis, HasilKuis $hasilKuis): JsonResponse
    {
        $user = auth()->user();

        if ($hasilKuis->siswa_id !== $user->id || $hasilKuis->kuis_id !== $kuis->id) {
            return response()->json(['ok' => false, 'message' => 'Akses sesi kuis tidak valid.'], 403);
        }

        $validated = $request->validate([
            'soal_id'      => ['required', 'integer'],
            'pilihan_id'   => ['nullable', 'integer'],
            'teks_jawaban' => ['nullable', 'string'],
        ]);

        $soal = $kuis->soal()->with('pilihanJawaban')->where('id', $validated['soal_id'])->first();
        if (!$soal) {
            return response()->json(['ok' => false, 'message' => 'Soal tidak ditemukan pada kuis ini.'], 422);
        }

        $pilihanId = null;
        $teksJawaban = null;

        if ($soal->isPilihanGanda()) {
            if (!empty($validated['pilihan_id'])) {
                $pilihan = $soal->pilihanJawaban->firstWhere('id', (int) $validated['pilihan_id']);
                if (!$pilihan) {
                    return response()->json(['ok' => false, 'message' => 'Pilihan jawaban tidak valid untuk soal ini.'], 422);
                }
                $pilihanId = $pilihan->id;
            }
        } else {
            $teksJawaban = isset($validated['teks_jawaban']) && is_string($validated['teks_jawaban'])
                ? trim($validated['teks_jawaban'])
                : null;
        }

        $status = DB::transaction(function () use ($hasilKuis, $kuis, $soal, $pilihanId, $teksJawaban) {
            $lockedHasil = HasilKuis::where('id', $hasilKuis->id)->lockForUpdate()->firstOrFail();

            if ($lockedHasil->selesai_at !== null) {
                return 'finished';
            }

            if (now()->greaterThan($lockedHasil->getSubmitDeadline($kuis))) {
                return 'expired';
            }

            JawabanKuis::updateOrCreate(
                [
                    'hasil_kuis_id' => $lockedHasil->id,
                    'soal_id'       => $soal->id,
                ],
                [
                    'kuis_id'        => $kuis->id,
                    'siswa_id'       => $lockedHasil->siswa_id,
                    'pilihan_id'     => $pilihanId,
                    'teks_jawaban'   => $teksJawaban,
                    'is_benar'       => null,
                    'poin_diperoleh' => null,
                ]
            );

            return 'saved';
        });

        if ($status === 'finished') {
            return response()->json(['ok' => false, 'message' => 'Sesi kuis sudah selesai.'], 409);
        }

        if ($status === 'expired') {
            return response()->json(['ok' => false, 'expired' => true, 'message' => 'Waktu pengerjaan kuis telah habis.'], 422);
        }

        return response()->json([
            'ok'       => true,
            'soal_id'  => $soal->id,
            'saved_at' => now()->toIso8601String(),
        ]);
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

        if (now()->greaterThan($hasilKuis->getSubmitDeadline($kuis))) {
            $kuisService->autoScore($hasilKuis, [], true);

            return redirect()->route('siswa.kuis.selesai', [$kuis, $hasilKuis])
                ->with('warning', 'Batas waktu pengerjaan telah terlewati. Jawaban terakhir yang dikirim tidak diterima; sesi diselesaikan menggunakan jawaban yang sudah tersimpan otomatis.');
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
