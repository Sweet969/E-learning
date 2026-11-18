<?php

namespace App\Services;

use App\Models\PengumpulanTugas;
use App\Models\RiwayatPenilaianTugas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TugasGradingService
{
    /**
     * Penilaian tugas oleh Guru pengampu aktif dengan proteksi OCC dan Idempotensi.
     */
    public function gradeByGuru(
        PengumpulanTugas $pengumpulan,
        float|string $nilai,
        ?string $catatan,
        string $idempotencyKey,
        int $expectedRevisiKe,
        User $guru
    ): array {
        return $this->executeGrading(
            pengumpulan: $pengumpulan,
            nilai: $nilai,
            catatan: $catatan,
            alasanKoreksi: null,
            idempotencyKey: $idempotencyKey,
            expectedRevisiKe: $expectedRevisiKe,
            actor: $guru,
            isGuru: true
        );
    }

    /**
     * Koreksi nilai tugas oleh Admin yayasan (force-reconcile tanpa batas OCC guru).
     */
    public function correctByAdmin(
        PengumpulanTugas $pengumpulan,
        float|string $nilai,
        string $alasanKoreksi,
        ?string $catatan,
        string $idempotencyKey,
        User $admin
    ): array {
        return $this->executeGrading(
            pengumpulan: $pengumpulan,
            nilai: $nilai,
            catatan: $catatan,
            alasanKoreksi: $alasanKoreksi,
            idempotencyKey: $idempotencyKey,
            expectedRevisiKe: null,
            actor: $admin,
            isGuru: false
        );
    }

    /**
     * Eksekusi transaksi penilaian dengan canonical locking, OCC, dan penanganan idempotency.
     */
    protected function executeGrading(
        PengumpulanTugas $pengumpulan,
        float|string $nilai,
        ?string $catatan,
        ?string $alasanKoreksi,
        string $idempotencyKey,
        ?int $expectedRevisiKe,
        User $actor,
        bool $isGuru
    ): array {
        // 1. Normalisasi Data
        $nilaiNormalized = number_format(round((float) $nilai, 2), 2, '.', '');
        $catatanNormalized = ($catatan !== null && trim($catatan) !== '') ? trim($catatan) : null;
        $alasanNormalized = ($alasanKoreksi !== null && trim($alasanKoreksi) !== '') ? trim($alasanKoreksi) : null;
        $actorRole = $isGuru ? 'guru' : 'admin';
        $jenisOperasi = $isGuru ? 'guru_grading' : 'admin_correction';

        // 2. Determinist Payload Hash (Section 3.C)
        $payloadArray = [
            'domain'             => 'tugas',
            'target_id'          => (int) $pengumpulan->id,
            'actor_id'           => (int) $actor->id,
            'actor_role'         => (string) $actorRole,
            'jenis_operasi'      => (string) $jenisOperasi,
            'nilai_sesudah'      => $nilaiNormalized,
            'catatan_sesudah'    => $catatanNormalized ?? '',
            'alasan_koreksi'     => $alasanNormalized ?? '',
            'expected_revisi_ke' => $isGuru ? (int) $expectedRevisiKe : null,
        ];
        $payloadHash = hash('sha256', json_encode($payloadArray, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        // 3. Early check untuk Idempotency Replay di luar transaksi
        try {
            $existing = RiwayatPenilaianTugas::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $this->resolveExistingIdempotency($existing, $actor, $actorRole, $pengumpulan->id, $jenisOperasi, $payloadHash);
            }
        } catch (QueryException $e) {
            if (!isset($e->errorInfo[1]) || $e->errorInfo[1] !== 1146) {
                throw $e;
            }
        }

        // 4. Eksekusi Transaksi Atomik dengan Deadlock Retry (Maksimal 3 kali)
        $attempts = 0;
        $maxAttempts = 3;

        beginning:
        $attempts++;

        try {
            return DB::transaction(function () use (
                $pengumpulan,
                $nilaiNormalized,
                $catatanNormalized,
                $alasanNormalized,
                $idempotencyKey,
                $expectedRevisiKe,
                $actor,
                $actorRole,
                $jenisOperasi,
                $payloadHash,
                $isGuru
            ) {
                // Langkah 4.1: Parent Row Lock (FOR UPDATE)
                $target = PengumpulanTugas::where('id', $pengumpulan->id)->lockForUpdate()->firstOrFail();

                // Langkah 4.2: Pemeriksaan Idempotency ulang di bawah row lock
                try {
                    $existingUnderLock = RiwayatPenilaianTugas::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                    if ($existingUnderLock) {
                        return $this->resolveExistingIdempotency(
                            $existingUnderLock,
                            $actor,
                            $actorRole,
                            $target->id,
                            $jenisOperasi,
                            $payloadHash
                        );
                    }
                } catch (QueryException $e) {
                    if (!isset($e->errorInfo[1]) || $e->errorInfo[1] !== 1146) {
                        throw $e;
                    }
                }

                // Langkah 4.3: Ambil nomor revisi terakhir
                $currentRevisi = 0;
                try {
                    $currentRevisi = (int) (RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $target->id)->max('revisi_ke') ?? 0);
                } catch (QueryException $e) {
                    if (!isset($e->errorInfo[1]) || $e->errorInfo[1] !== 1146) {
                        throw $e;
                    }
                }

                // Langkah 4.4: Pemeriksaan OCC untuk Guru: Section 3.A ($currentRevisi !== $expectedRevisiKe)
                if ($isGuru) {
                    if ($currentRevisi !== (int) $expectedRevisiKe) {
                        throw new HttpException(
                            409,
                            "OCC Stale data: revisi terkini ({$currentRevisi}) tidak sama dengan expected ({$expectedRevisiKe}). Silakan muat ulang halaman."
                        );
                    }

                    // Kebijakan Bisnis 2: Guru baru tidak boleh mengubah nilai yang telah dibuat Guru sebelumnya
                    if ($target->nilai !== null) {
                        $lastRiwayat = null;
                        try {
                            $lastRiwayat = RiwayatPenilaianTugas::where('pengumpulan_tugas_id', $target->id)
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

                // Langkah 4.5: Ambil nilai sebelum & tentukan tipe aksi
                $nilaiSebelum = $target->nilai;
                $catatanSebelum = $target->catatan_guru;
                $revisiBaru = $currentRevisi + 1;

                if (!$isGuru) {
                    $tipeAksi = 'koreksi_admin';
                } elseif ($nilaiSebelum === null) {
                    $tipeAksi = 'penilaian_awal';
                } else {
                    $tipeAksi = 'revisi_guru';
                }

                // Langkah 4.6: Update nilai operasional pada tabel pengumpulan_tugas
                $target->update([
                    'nilai' => $nilaiNormalized,
                    'catatan_guru' => $catatanNormalized,
                ]);

                // Langkah 4.7: Insert baris riwayat audit append-only
                $riwayat = null;
                try {
                    $riwayat = RiwayatPenilaianTugas::create([
                        'pengumpulan_tugas_id' => $target->id,
                        'actor_id'             => $actor->id,
                        'actor_role_at_action' => $actorRole,
                        'actor_name_snapshot'  => $actor->name,
                        'nilai_sebelum'        => $nilaiSebelum,
                        'nilai_sesudah'        => $nilaiNormalized,
                        'catatan_sebelum'      => $catatanSebelum,
                        'catatan_sesudah'      => $catatanNormalized,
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
                    $riwayat = new RiwayatPenilaianTugas([
                        'pengumpulan_tugas_id' => $target->id,
                        'actor_id'             => $actor->id,
                        'actor_role_at_action' => $actorRole,
                        'actor_name_snapshot'  => $actor->name,
                        'nilai_sebelum'        => $nilaiSebelum,
                        'nilai_sesudah'        => $nilaiNormalized,
                        'catatan_sebelum'      => $catatanSebelum,
                        'catatan_sesudah'      => $catatanNormalized,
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

                return [
                    'status'      => 'success',
                    'riwayat'     => $riwayat,
                    'pengumpulan' => $target,
                    'is_replay'   => false,
                ];
            });
        } catch (QueryException $e) {
            // Penanganan Deadlock MySQL (Error 1213)
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] === 1213 && $attempts < $maxAttempts) {
                usleep(50000 * $attempts); // Backoff 50ms, 100ms
                goto beginning;
            }

            // Penanganan Duplicate Key pada idempotency_key (Error 1062)
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] === 1062) {
                $collision = RiwayatPenilaianTugas::where('idempotency_key', $idempotencyKey)->first();
                if ($collision) {
                    return $this->resolveExistingIdempotency(
                        $collision,
                        $actor,
                        $actorRole,
                        $pengumpulan->id,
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
        RiwayatPenilaianTugas $existing,
        User $actor,
        string $actorRole,
        int $targetId,
        string $jenisOperasi,
        string $payloadHash
    ): array {
        $actorMatch = (int) $existing->actor_id === (int) $actor->id;
        $roleMatch = $existing->actor_role_at_action === $actorRole;
        $targetMatch = (int) $existing->pengumpulan_tugas_id === (int) $targetId;
        $operationMatch = $existing->jenis_operasi === $jenisOperasi;
        $hashMatch = hash_equals($existing->payload_hash, $payloadHash);

        if ($actorMatch && $roleMatch && $targetMatch && $operationMatch && $hashMatch) {
            return [
                'status'      => 'success',
                'riwayat'     => $existing,
                'pengumpulan' => $existing->pengumpulanTugas,
                'is_replay'   => true,
            ];
        }

        throw new HttpException(
            409,
            'Idempotency conflict: key ini sudah digunakan dengan payload, aktor, atau target yang berbeda.'
        );
    }
}
