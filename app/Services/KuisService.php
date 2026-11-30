<?php

namespace App\Services;

use App\Models\HasilKuis;
use App\Models\JawabanKuis;
use App\Models\Kuis;
use App\Models\RiwayatPenilaianKuisIsian;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class KuisService
{
    /**
     * Memproses dan menilai jawaban kuis siswa dalam satu sesi percobaan.
     * Soal PG langsung dinilai (auto-score), sedangkan soal Isian masuk status antrean penilaian guru.
     *
     * Lock hanya pada baris HasilKuis milik sesi siswa ini (bukan baris induk Kuis)
     * agar submit banyak siswa paralel tidak saling mengantre, sambil tetap menjamin
     * idempotensi (tidak ada submit/penilaian ganda untuk sesi yang sama).
     */
    public function autoScore(HasilKuis $hasilKuis, array $jawabanInputs, bool $useSavedOnly = false): HasilKuis
    {
        return DB::transaction(function () use ($hasilKuis, $jawabanInputs, $useSavedOnly) {
            // Kunci HANYA baris HasilKuis sesi ini agar submit banyak siswa paralel tanpa antre di baris Kuis
            $lockedHasil = HasilKuis::where('id', $hasilKuis->id)->lockForUpdate()->firstOrFail();

            // Idempotensi: jika sesi sudah selesai oleh request bersamaan sebelumnya, jangan hitung ulang
            if ($lockedHasil->selesai_at !== null) {
                return $lockedHasil;
            }

            $kuis = $lockedHasil->kuis;
            $soalList = $kuis->soal()->with('pilihanJawaban')->orderBy('id')->get();

            if ($useSavedOnly) {
                $savedMap = JawabanKuis::where('hasil_kuis_id', $lockedHasil->id)->get()->keyBy('soal_id');
                $jawabanInputs = [];
                foreach ($soalList as $soal) {
                    $saved = $savedMap->get($soal->id);
                    if ($saved) {
                        $jawabanInputs[$soal->id] = $soal->isPilihanGanda()
                            ? $saved->pilihan_id
                            : $saved->teks_jawaban;
                    }
                }
            }

            // LANGKAH 3 (Canonical Lock Hierarchy Level 3): Simpan / kunci jawaban_kuis
            foreach ($soalList as $soal) {
                $input = $jawabanInputs[$soal->id] ?? null;

                if ($soal->isPilihanGanda()) {
                    $pilihanId = is_numeric($input) ? (int) $input : null;
                    $isBenar = false;
                    $poinDiperoleh = 0;

                    if ($pilihanId) {
                        $pilihan = $soal->pilihanJawaban->firstWhere('id', $pilihanId);
                        if ($pilihan && $pilihan->is_benar) {
                            $isBenar = true;
                            $poinDiperoleh = (float) $soal->poin;
                        }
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
                            'teks_jawaban'   => null,
                            'is_benar'       => $isBenar,
                            'poin_diperoleh' => $poinDiperoleh,
                        ]
                    );
                } elseif ($soal->isIsian()) {
                    $teksJawaban = is_string($input) ? trim($input) : null;

                    JawabanKuis::updateOrCreate(
                        [
                            'hasil_kuis_id' => $lockedHasil->id,
                            'soal_id'       => $soal->id,
                        ],
                        [
                            'kuis_id'        => $kuis->id,
                            'siswa_id'       => $lockedHasil->siswa_id,
                            'pilihan_id'     => null,
                            'teks_jawaban'   => $teksJawaban,
                            'is_benar'       => null,          // Menunggu koreksi guru (tetap NULL)
                            'poin_diperoleh' => null,          // Menunggu koreksi guru
                        ]
                    );
                }
            }

            $lockedHasil->update([
                'selesai_at' => now(),
            ]);

            $this->hitungNilaiAkhir($lockedHasil);

            return $lockedHasil->fresh();
        });
    }

    /**
     * Hitung total skor akhir (skala 0 - 100) jika seluruh soal telah dinilai.
     * Invarian: Nilai akhir kuis tetap NULL selama masih ada jawaban esai yang belum dinilai.
     */
    public function hitungNilaiAkhir(HasilKuis $hasilKuis): ?float
    {
        $soalList = $hasilKuis->kuis->soal;
        $totalPoinMaksimal = (float) $soalList->sum('poin');

        // Cek apakah masih ada jawaban isian yang belum dinilai guru
        $adaBelumDinilai = $hasilKuis->jawaban()
            ->whereHas('soal', fn($q) => $q->where('tipe', 'isian'))
            ->whereNull('poin_diperoleh')
            ->exists();

        if ($adaBelumDinilai) {
            // Nilai belum final jika masih ada soal isian pending
            $hasilKuis->update(['nilai' => null]);
            return null;
        }

        $totalPoinDidapat = (float) $hasilKuis->jawaban()->sum('poin_diperoleh');

        $nilaiAkhir = $totalPoinMaksimal > 0
            ? round(($totalPoinDidapat / $totalPoinMaksimal) * 100, 2)
            : 0.00;

        $hasilKuis->update(['nilai' => $nilaiAkhir]);

        return $nilaiAkhir;
    }

    /**
     * Penilaian butir soal isian/esai oleh Guru atau Admin dengan penguncian kanonis,
     * proteksi idempotensi, OCC, dan rekalkulasi total nilai kuis atomik.
     */
    public function nilaiJawabanIsian(
        JawabanKuis $jawaban,
        float|string $poin,
        ?string $idempotencyKey = null,
        ?int $expectedRevisiKe = null,
        ?User $actor = null,
        ?string $alasanKoreksi = null
    ): array {
        $actor = $actor ?? auth()->user();
        if (!$actor) {
            throw new HttpException(401, 'Unauthenticated.');
        }

        $isGuru = $actor->isGuru();
        $actorRole = $isGuru ? 'guru' : 'admin';
        $jenisOperasi = $isGuru ? 'guru_grading' : 'admin_correction';
        $idempotencyKey = $idempotencyKey ?? (string) Str::uuid();

        // 1. Normalisasi Data
        $poinNormalized = number_format(round((float) $poin, 2), 2, '.', '');
        $alasanNormalized = ($alasanKoreksi !== null && trim($alasanKoreksi) !== '') ? trim($alasanKoreksi) : null;

        // 2. Determinist Payload Hash (Section 3.C)
        $payloadArray = [
            'domain'             => 'kuis_isian',
            'target_id'          => (int) $jawaban->id,
            'actor_id'           => (int) $actor->id,
            'actor_role'         => (string) $actorRole,
            'jenis_operasi'      => (string) $jenisOperasi,
            'poin_sesudah'       => $poinNormalized,
            'alasan_koreksi'     => $alasanNormalized ?? '',
            'expected_revisi_ke' => $isGuru ? (int) $expectedRevisiKe : null,
        ];
        $payloadHash = hash('sha256', json_encode($payloadArray, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        // 3. Early check untuk Idempotency Replay di luar transaksi
        try {
            $existing = RiwayatPenilaianKuisIsian::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $this->resolveExistingIdempotency($existing, $actor, $actorRole, $jawaban->id, $jenisOperasi, $payloadHash);
            }
        } catch (QueryException $e) {
            if (!isset($e->errorInfo[1]) || $e->errorInfo[1] !== 1146) {
                throw $e;
            }
        }

        // 4. Eksekusi Transaksi dengan Deadlock Retry (Maksimal 3 kali)
        $attempts = 0;
        $maxAttempts = 3;

        beginning:
        $attempts++;

        try {
            return DB::transaction(function () use (
                $jawaban,
                $poinNormalized,
                $alasanNormalized,
                $idempotencyKey,
                $expectedRevisiKe,
                $actor,
                $actorRole,
                $jenisOperasi,
                $payloadHash,
                $isGuru
            ) {
                // LANGKAH 1 (Canonical Lock Hierarchy Level 1): Kunci Baris Induk kuis terlebih dahulu
                $kuisId = $jawaban->kuis_id;
                if ($kuisId) {
                    Kuis::where('id', $kuisId)->lockForUpdate()->first();
                }

                // LANGKAH 2 (Canonical Lock Hierarchy Level 2): Kunci Baris Induk hasil_kuis
                $hasilKuisId = $jawaban->hasil_kuis_id;
                $parentHasil = HasilKuis::where('id', $hasilKuisId)->lockForUpdate()->firstOrFail();

                // LANGKAH 3 (Canonical Lock Hierarchy Level 3): Kunci Baris Anak jawaban_kuis (terurut ID jika jamak)
                $targetJawaban = JawabanKuis::where('id', $jawaban->id)->lockForUpdate()->firstOrFail();

                // LANGKAH 3: Pemeriksaan Idempotency ulang di bawah row lock
                try {
                    $existingUnderLock = RiwayatPenilaianKuisIsian::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                    if ($existingUnderLock) {
                        return $this->resolveExistingIdempotency(
                            $existingUnderLock,
                            $actor,
                            $actorRole,
                            $targetJawaban->id,
                            $jenisOperasi,
                            $payloadHash
                        );
                    }
                } catch (QueryException $e) {
                    if (!isset($e->errorInfo[1]) || $e->errorInfo[1] !== 1146) {
                        throw $e;
                    }
                }

                // LANGKAH 4: Validasi Soal Esai & Batas Maksimum Poin
                $soal = $targetJawaban->soal;
                if (!$soal || $soal->tipe !== 'isian') {
                    throw new HttpException(422, 'Soal bukan merupakan tipe isian / esai.');
                }

                $maxPoin = (float) $soal->poin;
                if ((float) $poinNormalized > $maxPoin || (float) $poinNormalized < 0) {
                    throw new HttpException(422, "Poin harus berada pada rentang 0 sampai {$maxPoin}.");
                }

                // LANGKAH 5: Ambil nomor revisi terakhir
                $currentRevisi = 0;
                try {
                    $currentRevisi = (int) (RiwayatPenilaianKuisIsian::where('jawaban_kuis_id', $targetJawaban->id)->max('revisi_ke') ?? 0);
                } catch (QueryException $e) {
                    if (!isset($e->errorInfo[1]) || $e->errorInfo[1] !== 1146) {
                        throw $e;
                    }
                }

                // LANGKAH 6: Pemeriksaan OCC untuk Guru: Section 3.A ($currentRevisi !== $expectedRevisiKe)
                if ($isGuru) {
                    if ($expectedRevisiKe !== null && $currentRevisi !== (int) $expectedRevisiKe) {
                        throw new HttpException(
                            409,
                            "OCC Stale data: revisi terkini ({$currentRevisi}) tidak sama dengan expected ({$expectedRevisiKe}). Silakan muat ulang halaman."
                        );
                    }

                    // Kebijakan Bisnis 2: Guru baru tidak boleh mengubah poin yang telah dibuat Guru sebelumnya
                    if ($targetJawaban->poin_diperoleh !== null) {
                        $lastRiwayat = null;
                        try {
                            $lastRiwayat = RiwayatPenilaianKuisIsian::where('jawaban_kuis_id', $targetJawaban->id)
                                ->orderBy('revisi_ke', 'desc')
                                ->first();
                        } catch (QueryException $e) {
                            if (!isset($e->errorInfo[1]) || $e->errorInfo[1] !== 1146) {
                                throw $e;
                            }
                        }

                        if ($lastRiwayat) {
                            if ((int) $lastRiwayat->actor_id !== (int) $actor->id && $lastRiwayat->actor_role_at_action === 'guru') {
                                throw new HttpException(
                                    403,
                                    'Guru baru tidak diizinkan mengubah nilai yang telah diberikan oleh Guru sebelumnya. Perubahan harus melalui koreksi Admin.'
                                );
                            }
                        }
                    }
                }

                // LANGKAH 7: Ambil poin sebelum & tentukan tipe aksi
                $poinSebelum = $targetJawaban->poin_diperoleh;
                $revisiBaru = $currentRevisi + 1;

                if (!$isGuru) {
                    $tipeAksi = 'koreksi_admin';
                } elseif ($poinSebelum === null) {
                    $tipeAksi = 'penilaian_awal';
                } else {
                    $tipeAksi = 'revisi_guru';
                }

                // LANGKAH 8: Update poin operasional & PERTAHANKAN is_benar TETAP NULL
                $targetJawaban->update([
                    'poin_diperoleh' => $poinNormalized,
                    'is_benar'       => null, // Invarian Semantik Mutlak: Esai tetap NULL!
                ]);

                // LANGKAH 9: Insert baris riwayat audit append-only
                $riwayat = null;
                try {
                    $riwayat = RiwayatPenilaianKuisIsian::create([
                        'jawaban_kuis_id'      => $targetJawaban->id,
                        'actor_id'             => $actor->id,
                        'actor_role_at_action' => $actorRole,
                        'actor_name_snapshot'  => $actor->name,
                        'poin_sebelum'         => $poinSebelum,
                        'poin_sesudah'         => $poinNormalized,
                        'alasan_koreksi'       => $alasanNormalized,
                        'revisi_ke'            => $revisiBaru,
                        'jenis_operasi'        => $jenisOperasi,
                        'tipe_aksi'            => $tipeAksi,
                        'idempotency_key'      => $idempotencyKey,
                        'payload_hash'         => $payloadHash,
                        'waktu_efektif'        => now(),
                        'created_at'           => now(),
                    ]);
                } catch (QueryException $e) {
                    if (!isset($e->errorInfo[1]) || $e->errorInfo[1] !== 1146) {
                        throw $e;
                    }
                    $riwayat = new RiwayatPenilaianKuisIsian([
                        'jawaban_kuis_id'      => $targetJawaban->id,
                        'actor_id'             => $actor->id,
                        'actor_role_at_action' => $actorRole,
                        'actor_name_snapshot'  => $actor->name,
                        'poin_sebelum'         => $poinSebelum,
                        'poin_sesudah'         => $poinNormalized,
                        'alasan_koreksi'       => $alasanNormalized,
                        'revisi_ke'            => $revisiBaru,
                        'jenis_operasi'        => $jenisOperasi,
                        'tipe_aksi'            => $tipeAksi,
                        'idempotency_key'      => $idempotencyKey,
                        'payload_hash'         => $payloadHash,
                        'waktu_efektif'        => now(),
                        'created_at'           => now(),
                    ]);
                }

                // LANGKAH 10: Rekalkulasi Total Nilai Kuis secara Atomik di bawah lock parent
                $this->hitungNilaiAkhir($parentHasil);

                return [
                    'status'      => 'success',
                    'riwayat'     => $riwayat,
                    'jawaban'     => $targetJawaban,
                    'hasil_kuis'  => $parentHasil->fresh(),
                    'is_replay'   => false,
                ];
            });
        } catch (QueryException $e) {
            // Penanganan Deadlock MySQL (Error 1213)
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] === 1213 && $attempts < $maxAttempts) {
                usleep(50000 * $attempts);
                goto beginning;
            }

            // Penanganan Duplicate Key pada idempotency_key (Error 1062)
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] === 1062) {
                $collision = RiwayatPenilaianKuisIsian::where('idempotency_key', $idempotencyKey)->first();
                if ($collision) {
                    return $this->resolveExistingIdempotency(
                        $collision,
                        $actor,
                        $actorRole,
                        $jawaban->id,
                        $jenisOperasi,
                        $payloadHash
                    );
                }
            }

            throw $e;
        }
    }

    /**
     * Memverifikasi konsistensi replay atau menolak jika terjadi konflik idempotensi.
     */
    protected function resolveExistingIdempotency(
        RiwayatPenilaianKuisIsian $existing,
        User $actor,
        string $actorRole,
        int $targetId,
        string $jenisOperasi,
        string $payloadHash
    ): array {
        $actorMatch = (int) $existing->actor_id === (int) $actor->id;
        $roleMatch = $existing->actor_role_at_action === $actorRole;
        $targetMatch = (int) $existing->jawaban_kuis_id === (int) $targetId;
        $operationMatch = $existing->jenis_operasi === $jenisOperasi;
        $hashMatch = hash_equals($existing->payload_hash, $payloadHash);

        if ($actorMatch && $roleMatch && $targetMatch && $operationMatch && $hashMatch) {
            return [
                'status'     => 'success',
                'riwayat'    => $existing,
                'jawaban'    => $existing->jawabanKuis,
                'hasil_kuis' => $existing->jawabanKuis ? $existing->jawabanKuis->hasilKuis : null,
                'is_replay'  => true,
            ];
        }

        throw new HttpException(
            409,
            'Idempotency conflict: key ini sudah digunakan dengan payload, aktor, atau target yang berbeda.'
        );
    }
}
