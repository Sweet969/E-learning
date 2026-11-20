<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // =========================================================================
        // FASE 1: PREFLIGHT NON-MUTATING SEBELUM DDL PERTAMA
        // =========================================================================
        // Memastikan seluruh validasi, pemeriksaan skema, deteksi ambiguitas,
        // dan proyeksi keunikan komposit selesai 100% SEBELUM ALTER TABLE pertama dieksekusi.
        // Hal ini krusial karena DDL MySQL tidak transaksional (implicit commit).
        // =========================================================================

        // 1.1. Pemeriksaan Skema Awal (Initial Schema Invariants)
        if (!Schema::hasTable('mata_pelajaran') || !Schema::hasTable('tahun_ajaran') || !Schema::hasTable('pengajaran')) {
            throw new \RuntimeException(
                "Preflight Gagal (Sebelum DDL): Tabel prasyarat ('mata_pelajaran', 'tahun_ajaran', atau 'pengajaran') tidak ditemukan."
            );
        }

        // Deteksi Skema Parsial: kolom tahun_ajaran_id tidak boleh sudah ada sebelum migration ini
        if (Schema::hasColumn('mata_pelajaran', 'tahun_ajaran_id')) {
            throw new \RuntimeException(
                "Preflight Gagal (Sebelum DDL): Kolom 'tahun_ajaran_id' sudah ada pada tabel 'mata_pelajaran'. " .
                "Terdeteksi skema parsial. Lakukan audit skema secara manual sebelum melanjutkan."
            );
        }

        $projectedTaMap = []; // mapel_id => projected_ta_id
        $mapelCount = DB::table('mata_pelajaran')->count();

        if ($mapelCount > 0) {
            // 1.2. Pemetaan Eksplisit Sesuai Ketetapan Project Owner (R2.1 / R2.2)
            $expectedMappings = [
                11 => ['nama' => 'Matematika', 'kode' => 'MAT', 'ta_id' => 11],
                12 => ['nama' => 'Bahasa Indonesia', 'kode' => 'IND', 'ta_id' => 11],
                13 => ['nama' => 'Ilmu Pengetahuan Alam', 'kode' => 'IPA', 'ta_id' => 11],
                14 => ['nama' => 'Bahasa Inggris', 'kode' => 'ING', 'ta_id' => 17],
                15 => ['nama' => 'Pendidikan Agama Islam', 'kode' => 'PAI', 'ta_id' => 11],
                21 => ['nama' => 'FISIKA', 'kode' => 'FIS003', 'ta_id' => 11],
            ];

            $existingExpected = DB::table('mata_pelajaran')
                ->whereIn('id', array_keys($expectedMappings))
                ->get()
                ->keyBy('id');

            if ($existingExpected->isNotEmpty()) {
                // Preflight: Pastikan Tahun Ajaran target PO (TA 11 dan TA 17) benar-benar ada
                $ta11 = DB::table('tahun_ajaran')->where('id', 11)->exists();
                $ta17 = DB::table('tahun_ajaran')->where('id', 17)->exists();

                if (!$ta11 || !$ta17) {
                    throw new \RuntimeException(
                        "Preflight Gagal (Sebelum DDL): Tahun ajaran target PO (ID 11 atau 17) tidak ditemukan di tabel 'tahun_ajaran'."
                    );
                }

                // Preflight: Validasi identitas nama dan kode untuk setiap record PO
                foreach ($expectedMappings as $id => $exp) {
                    if ($existingExpected->has($id)) {
                        $actual = $existingExpected->get($id);
                        if (strcasecmp(trim($actual->kode), $exp['kode']) !== 0) {
                            throw new \RuntimeException(
                                "Preflight Gagal (Sebelum DDL): Mismatch kode pada Mapel ID {$id} (Expected: {$exp['kode']}, Actual: {$actual->kode})."
                            );
                        }
                    }
                }
            }

            // 1.3. Penentuan Deterministik Tahun Ajaran untuk Setiap Record Mapel
            $allMapels = DB::table('mata_pelajaran')->get();
            foreach ($allMapels as $m) {
                if (isset($expectedMappings[$m->id]) && $existingExpected->has($m->id)) {
                    $projectedTaMap[$m->id] = (int) $expectedMappings[$m->id]['ta_id'];
                } else {
                    $distinctTa = DB::table('pengajaran')
                        ->where('mata_pelajaran_id', $m->id)
                        ->distinct()
                        ->pluck('tahun_ajaran_id');

                    if ($distinctTa->count() === 1) {
                        // Unambiguous mapping: seluruh pengajaran mapel ini berada di satu tahun ajaran
                        $projectedTaMap[$m->id] = (int) $distinctTa->first();
                    } elseif ($distinctTa->count() > 1) {
                        // Ambiguous mapping: terdeteksi pengajaran di beberapa tahun ajaran berbeda
                        throw new \RuntimeException(
                            "Preflight Gagal (Sebelum DDL) - Backfill Ambigu: Mata pelajaran ID {$m->id} [{$m->kode}] memiliki pengajaran di beberapa tahun ajaran (" . $distinctTa->implode(', ') . "). Perlu penetapan mapping eksplisit sebelum migrasi dijalankan."
                        );
                    } else {
                        // Mapel yatim tanpa pengajaran: gunakan tahun ajaran aktif atau pertama yang valid
                        $defaultTaId = DB::table('tahun_ajaran')->where('is_aktif', true)->value('id')
                            ?? DB::table('tahun_ajaran')->orderBy('id')->value('id');

                        if (!$defaultTaId) {
                            throw new \RuntimeException(
                                "Preflight Gagal (Sebelum DDL): Tidak ditemukan tahun ajaran valid untuk memetakan mata pelajaran ID {$m->id} [{$m->kode}]."
                            );
                        }
                        $projectedTaMap[$m->id] = (int) $defaultTaId;
                    }
                }
            }

            // 1.4. Validasi Proyeksi Duplikasi (tahun_ajaran_id, kode) SEBELUM DDL
            $projectedComposites = [];
            foreach ($allMapels as $m) {
                $targetTa = $projectedTaMap[$m->id];
                $normCode = strtolower(trim((string)$m->kode));
                $compositeKey = "{$targetTa}:{$normCode}";

                if (isset($projectedComposites[$compositeKey])) {
                    $firstId = $projectedComposites[$compositeKey];
                    throw new \RuntimeException(
                        "Preflight Gagal (Sebelum DDL) - Duplikasi Proyeksi Komposit: Terdeteksi konflik kode '{$m->kode}' pada tahun ajaran ID {$targetTa} antara Mapel ID {$firstId} dan Mapel ID {$m->id}."
                    );
                }
                $projectedComposites[$compositeKey] = $m->id;
            }
        }

        // =========================================================================
        // FASE 2: DDL & DML EKSEKUSI (SEMUA PREFLIGHT TELAH LOLOS 100%)
        // =========================================================================

        // 2.1. Tambah kolom tahun_ajaran_id sebagai nullable terlebih dahulu
        Schema::table('mata_pelajaran', function (Blueprint $table) {
            $table->unsignedBigInteger('tahun_ajaran_id')->nullable()->after('id');
        });

        // 2.2. Drop unique index global lama pada kolom kode
        Schema::table('mata_pelajaran', function (Blueprint $table) {
            $table->dropUnique('mata_pelajaran_kode_unique');
        });

        // 2.3. DML Backfill Data Menggunakan Pemetaan yang Telah Tervalidasi
        if (!empty($projectedTaMap)) {
            foreach ($projectedTaMap as $mapelId => $taId) {
                DB::table('mata_pelajaran')
                    ->where('id', $mapelId)
                    ->update(['tahun_ajaran_id' => $taId]);
            }

            // Post-backfill check: Pastikan tidak ada NULL tersisa
            $remainingNull = DB::table('mata_pelajaran')->whereNull('tahun_ajaran_id')->count();
            if ($remainingNull > 0) {
                throw new \RuntimeException(
                    "Backfill Gagal: Masih terdapat {$remainingNull} mata pelajaran dengan tahun_ajaran_id NULL."
                );
            }
        }

        // 2.4. Perketat kolom tahun_ajaran_id menjadi NOT NULL, pasang FK dan Composite Unique Indexes
        Schema::table('mata_pelajaran', function (Blueprint $table) {
            $table->unsignedBigInteger('tahun_ajaran_id')->nullable(false)->change();
            $table->foreign('tahun_ajaran_id')
                ->references('id')
                ->on('tahun_ajaran')
                ->onUpdate('restrict')
                ->onDelete('restrict');

            // Unique index komposit per tahun ajaran
            $table->unique(['tahun_ajaran_id', 'kode'], 'mata_pelajaran_ta_kode_unique');

            // Unique index pendukung untuk parent key composite foreign key dari pengajaran
            $table->unique(['id', 'tahun_ajaran_id'], 'mapel_id_ta_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Pemeriksaan Keamanan Rollback: Deteksi duplikasi kode global lintas tahun ajaran via Shared Guard
        if (class_exists(\App\Support\MigrationRollbackGuard::class)) {
            \App\Support\MigrationRollbackGuard::assertMigration000003RollbackSafety();
        } else {
            // Standalone fallback jika dieksekusi tanpa autoloader
            $duplicates = DB::table('mata_pelajaran')
                ->select(DB::raw('TRIM(kode) as kode'), DB::raw('COUNT(*) as count'))
                ->whereNotNull('kode')
                ->where(DB::raw('TRIM(kode)'), '!=', '')
                ->groupBy(DB::raw('LOWER(TRIM(kode))'), DB::raw('TRIM(kode)'))
                ->having('count', '>', 1)
                ->get();

            if ($duplicates->isNotEmpty()) {
                $duplicateCodes = $duplicates->pluck('kode')->unique()->implode(', ');
                throw new \RuntimeException(
                    "Rollback dibatalkan demi keamanan data: Ditemukan kode mata pelajaran duplikat lintas tahun ajaran ({$duplicateCodes}). " .
                    "Migration tidak dapat di-rollback secara otomatis ke skema global UNIQUE(kode) tanpa rekonsiliasi data manual terlebih dahulu."
                );
            }
        }

        // 2. Jika tidak ada duplikasi kode global, rollback dapat dilanjutkan dengan aman
        Schema::table('mata_pelajaran', function (Blueprint $table) {
            $table->dropForeign(['tahun_ajaran_id']);
            $table->dropUnique('mapel_id_ta_unique');
            $table->dropUnique('mata_pelajaran_ta_kode_unique');
            $table->unique('kode', 'mata_pelajaran_kode_unique');
            $table->dropColumn('tahun_ajaran_id');
        });
    }
};
