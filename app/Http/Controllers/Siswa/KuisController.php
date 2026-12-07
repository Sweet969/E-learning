<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kuis;
use App\Models\Pengajaran;
use App\Services\KuisService;
use App\Services\PenilaianPolicyService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Cookie;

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
                'kkm' => app(PenilaianPolicyService::class)->kkm(),
                'allowRetakeBelowKkm' => app(PenilaianPolicyService::class)->allowRetakeBelowKkm(),
                'stopAfterPassing' => app(PenilaianPolicyService::class)->stopAfterPassing(),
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

        $policy = app(PenilaianPolicyService::class);
        $kkm = $policy->kkm();
        $allowRetakeBelowKkm = $policy->allowRetakeBelowKkm();
        $stopAfterPassing = $policy->stopAfterPassing();

        return view('siswa.kuis.index', compact('kelas', 'pengajaranList', 'kuisList', 'selectedPengajaranId', 'kkm', 'allowRetakeBelowKkm', 'stopAfterPassing'));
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

        $result = DB::transaction(function () use ($request, $kuis, $user, $rateKey) {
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
                    if ($lockedKuis->isUjianResmi() && Schema::hasColumn('hasil_kuis', 'session_token')) {
                        if ($existingSession->session_token === null) {
                            $newToken = HasilKuis::generateSessionToken();
                            $existingSession->update(['session_token' => $newToken]);
                            return [
                                'redirect' => redirect()->route('siswa.kuis.kerjakan', [$lockedKuis, $existingSession])
                                    ->withCookie($this->buildExamSessionCookie($request, $lockedKuis, $existingSession, $newToken)),
                            ];
                        }

                        $cookieToken = $request->cookie($existingSession->getSessionCookieName());
                        if (!$existingSession->hasMatchingSessionToken($cookieToken)) {
                            return [
                                'redirect' => redirect()->route('siswa.kuis.index')
                                    ->with('error', 'Ujian ini sedang aktif di perangkat atau browser lain. Hubungi pengawas atau guru untuk mereset sesi.'),
                            ];
                        }
                    }

                    // Lanjutkan sesi aktif yang masih berjalan (tanpa meminta ulang token)
                    return ['redirect' => redirect()->route('siswa.kuis.kerjakan', [$lockedKuis, $existingSession])];
                }
            }

            if ($lockedKuis->isUjianResmi() && (!$lockedKuis->is_published || $lockedKuis->soal()->count() === 0)) {
                return ['redirect' => redirect()->route('siswa.kuis.index')
                    ->with('error', 'Ujian ini belum diterbitkan atau belum memiliki soal.')];
            }

            // 2. Jika tidak ada sesi aktif, baru validasi kelayakan membuat percobaan baru
            if (!$lockedKuis->canAttempt($user->id)) {
                return ['redirect' => redirect()->route('siswa.kuis.index')
                    ->with('error', 'Anda tidak dapat memulai kuis ini. Remedial hanya tersedia jika nilai terbaik di bawah KKM dan masih ada sisa percobaan.')];
            }

            // 3. Verifikasi token akses bila ujian bertoken
            if ($lockedKuis->isUjianResmi() && !empty($lockedKuis->token_akses)) {
                if (!$lockedKuis->verifyToken($request->input('token'))) {
                    RateLimiter::hit($rateKey, 60);
                    Log::warning('Percobaan token ujian gagal', [
                        'kuis_id'  => $lockedKuis->id,
                        'siswa_id' => $user->id,
                    ]);

                    return ['redirect' => redirect()->route('siswa.kuis.index')
                        ->with('error', 'Token akses ujian salah atau belum diisi.')];
                }
                RateLimiter::clear($rateKey);
            }

            // Membuka remedial membatalkan publikasi lama sampai hasil percobaan baru dinilai kembali.
            if ($lockedKuis->is_nilai_published) {
                $lockedKuis->update(['is_nilai_published' => false]);
            }

            $attemptNumber = $lockedKuis->getJumlahPercobaanSiswa($user->id) + 1;

            $attemptData = [
                'kuis_id'      => $lockedKuis->id,
                'siswa_id'     => $user->id,
                'percobaan_ke' => $attemptNumber,
                'mulai_at'     => now(),
            ];

            if ($lockedKuis->isUjianResmi() && Schema::hasColumn('hasil_kuis', 'session_token')) {
                $attemptData['session_token'] = HasilKuis::generateSessionToken();
            }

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

            $redirect = redirect()->route('siswa.kuis.kerjakan', [$lockedKuis, $hasilKuis]);
            if (!empty($attemptData['session_token'])) {
                $redirect->withCookie($this->buildExamSessionCookie($request, $lockedKuis, $hasilKuis, $attemptData['session_token']));
            }

            return ['redirect' => $redirect];
        });

        return $result['redirect'];
    }

    public function kerjakan(Request $request, Kuis $kuis, HasilKuis $hasilKuis)
    {
        $user = auth()->user();

        if ($hasilKuis->siswa_id !== $user->id || $hasilKuis->kuis_id !== $kuis->id) {
            abort(403, 'Akses sesi kuis tidak valid.');
        }

        if ($hasilKuis->selesai_at !== null) {
            return redirect()->route('siswa.kuis.selesai', [$kuis, $hasilKuis]);
        }

        $sessionCheck = $this->ensureExamSession($request, $kuis, $hasilKuis);
        if (!$sessionCheck['ok']) {
            return redirect()->route('siswa.kuis.index')
                ->with('error', 'Ujian ini sedang aktif di perangkat atau browser lain. Hubungi pengawas atau guru untuk mereset sesi.');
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

        $exitPolicy = app(PenilaianPolicyService::class)->exitPolicy();
        $response = response()->view('siswa.kuis.kerjakan', compact('kuis', 'hasilKuis', 'soalList', 'savedJawaban', 'sisaDetik', 'waktuSelesaiMaks', 'exitPolicy'));
        if ($sessionCheck['cookie']) {
            $response->withCookie($sessionCheck['cookie']);
        }

        return $response;
    }

    public function autosave(Request $request, Kuis $kuis, HasilKuis $hasilKuis): JsonResponse
    {
        $user = auth()->user();

        if ($hasilKuis->siswa_id !== $user->id || $hasilKuis->kuis_id !== $kuis->id) {
            return response()->json(['ok' => false, 'message' => 'Akses sesi kuis tidak valid.'], 403);
        }

        $sessionCheck = $this->ensureExamSession($request, $kuis, $hasilKuis);
        if (!$sessionCheck['ok']) {
            return response()->json([
                'ok'      => false,
                'message' => 'Ujian ini sedang aktif di perangkat atau browser lain. Hubungi pengawas atau guru untuk mereset sesi.',
            ], 409);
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

        $response = response()->json([
            'ok'       => true,
            'soal_id'  => $soal->id,
            'saved_at' => now()->toIso8601String(),
        ]);

        if ($sessionCheck['cookie']) {
            $response->withCookie($sessionCheck['cookie']);
        }

        return $response;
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

        $sessionCheck = $this->ensureExamSession($request, $kuis, $hasilKuis);
        if (!$sessionCheck['ok']) {
            return redirect()->route('siswa.kuis.index')
                ->with('error', 'Ujian ini sedang aktif di perangkat atau browser lain. Hubungi pengawas atau guru untuk mereset sesi.');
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

    /**
     * Best-effort beacon used only when the administrator configured official exams
     * to submit saved answers on page exit. Normal navigation resumes the same attempt
     * under the default policy.
     */
    public function abandon(Request $request, Kuis $kuis, HasilKuis $hasilKuis, KuisService $kuisService): JsonResponse
    {
        if (!$kuis->isUjianResmi() || app(PenilaianPolicyService::class)->exitPolicy() !== 'auto_submit') {
            return response()->json(['ok' => false], 409);
        }

        if ((int) $hasilKuis->siswa_id !== (int) auth()->id() || (int) $hasilKuis->kuis_id !== (int) $kuis->id) {
            return response()->json(['ok' => false], 403);
        }

        if ($hasilKuis->selesai_at !== null) {
            return response()->json(['ok' => true, 'already_finished' => true]);
        }

        if (!$this->ensureExamSession($request, $kuis, $hasilKuis)['ok']) {
            return response()->json(['ok' => false], 409);
        }

        $kuisService->autoScore($hasilKuis, $request->input('jawaban', []));

        return response()->json(['ok' => true]);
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

    private function buildExamSessionCookie(Request $request, Kuis $kuis, HasilKuis $hasilKuis, string $token): Cookie
    {
        $minutes = max(1, (int) ceil(now()->diffInSeconds($hasilKuis->getEffectiveDeadline($kuis), false) / 60) + 5);

        return cookie(
            $hasilKuis->getSessionCookieName(),
            $token,
            $minutes,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax'
        );
    }

    private function ensureExamSession(Request $request, Kuis $kuis, HasilKuis $hasilKuis): array
    {
        if (!$kuis->isUjianResmi() || !Schema::hasColumn('hasil_kuis', 'session_token')) {
            return ['ok' => true, 'cookie' => null];
        }

        if ($hasilKuis->session_token === null) {
            $boundToken = DB::transaction(function () use ($hasilKuis) {
                $locked = HasilKuis::where('id', $hasilKuis->id)->lockForUpdate()->first();
                if (!$locked) {
                    return null;
                }
                if ($locked->session_token === null) {
                    $newToken = HasilKuis::generateSessionToken();
                    $locked->update(['session_token' => $newToken]);
                    return $newToken;
                }
                return false;
            });

            if (is_string($boundToken)) {
                $hasilKuis->session_token = $boundToken;
                return [
                    'ok'     => true,
                    'cookie' => $this->buildExamSessionCookie($request, $kuis, $hasilKuis, $boundToken),
                ];
            }

            $hasilKuis->refresh();
        }

        $cookieToken = $request->cookie($hasilKuis->getSessionCookieName());
        if (!$hasilKuis->hasMatchingSessionToken($cookieToken)) {
            return ['ok' => false, 'cookie' => null];
        }

        return ['ok' => true, 'cookie' => null];
    }
}
