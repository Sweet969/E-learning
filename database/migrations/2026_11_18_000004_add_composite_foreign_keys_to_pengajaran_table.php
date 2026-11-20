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
        // FASE A: PREFLIGHT NON-MUTATING (100% SEBELUM DML DAN SEBELUM DDL)
        // =========================================================================
        // Seluruh validasi integritas skema, pengecekan relasi akademik PO,
        // deteksi orphan/mismatch, dan proyeksi FK komposit selesai secara read-only.
        // Tidak ada baris yang dimutasi dan tidak ada DDL yang dieksekusi pada fase ini.
        // =========================================================================

        // A.1. Verifikasi Keberadaan Tabel Prasyarat
        $requiredTables = ['pengajaran', 'kelas', 'mata_pelajaran', 'tahun_ajaran'];
        foreach ($requiredTables as $table) {
            if (!Schema::hasTable($table)) {
                throw new \RuntimeException(
                    "Preflight Gagal (Sebelum DML/DDL): Tabel prasyarat '{$table}' tidak ditemukan."
                );
            }
        }

        // A.2. Verifikasi Kolom dan Index Prasyarat
        if (!Schema::hasColumn('pengajaran', 'kelas_id') ||
            !Schema::hasColumn('pengajaran', 'mata_pelajaran_id') ||
            !Schema::hasColumn('pengajaran', 'tahun_ajaran_id')) {
            throw new \RuntimeException(
                "Preflight Gagal (Sebelum DML/DDL): Kolom prasyarat pada tabel 'pengajaran' tidak lengkap."
            );
        }

        if (!Schema::hasColumn('kelas', 'id') || !Schema::hasColumn('kelas', 'tahun_ajaran_id')) {
            throw new \RuntimeException(
                "Preflight Gagal (Sebelum DML/DDL): Kolom prasyarat pada tabel 'kelas' tidak lengkap."
            );
        }

        if (!Schema::hasColumn('mata_pelajaran', 'id') || !Schema::hasColumn('mata_pelajaran', 'tahun_ajaran_id')) {
            throw new \RuntimeException(
                "Preflight Gagal (Sebelum DML/DDL): Kolom prasyarat pada tabel 'mata_pelajaran' tidak lengkap."
            );
        }

        // A.3. Verifikasi Keberadaan Target Normalisasi Pengajaran ID 26 (PO R2.1 / R2.2)
        $p26 = DB::table('pengajaran')->where('id', 26)->first();
        if ($p26) {
            // Verifikasi bahwa Pengajaran ID 26 merujuk ke Kelas ID 30
            if ((int) $p26->kelas_id !== 30) {
                throw new \RuntimeException(
                    "Preflight Gagal (Sebelum DML/DDL): Pengajaran ID 26 merujuk ke Kelas ID {$p26->kelas_id}, diharapkan Kelas ID 30."
                );
            }

            // Verifikasi bahwa Kelas ID 30 benar-benar ada dan berada pada TA 17
            $k30 = DB::table('kelas')->where('id', 30)->first();
            if (!$k30) {
                throw new \RuntimeException(
                    "Preflight Gagal (Sebelum DML/DDL): Kelas ID 30 rujukan Pengajaran ID 26 tidak ditemukan di tabel 'kelas'."
                );
            }
            if ((int) $k30->tahun_ajaran_id !== 17) {
                throw new \RuntimeException(
                    "Preflight Gagal (Sebelum DML/DDL): Kelas ID 30 ditemukan tetapi tahun_ajaran_id bukan 17 (Actual: {$k30->tahun_ajaran_id})."
                );
            }

            // Verifikasi bahwa Mata Pelajaran rujukan ID 26 (Mapel ID 14 / Bahasa Inggris) dan TA 17 valid
            if ((int) $p26->mata_pelajaran_id === 14) {
                $m14 = DB::table('mata_pelajaran')->where('id', 14)->first();
                if (!$m14 || (int) $m14->tahun_ajaran_id !== 17) {
                    $m14Ta = $m14 ? $m14->tahun_ajaran_id : 'NOT_FOUND';
                    throw new \RuntimeException(
                        "Preflight Gagal (Sebelum DML/DDL): Mata Pelajaran ID 14 rujukan Pengajaran ID 26 belum berada pada TA 17 (Actual: {$m14Ta})."
                    );
                }
            }

            $ta17Exists = DB::table('tahun_ajaran')->where('id', 17)->exists();
            if (!$ta17Exists) {
                throw new \RuntimeException(
                    "Preflight Gagal (Sebelum DML/DDL): Tahun Ajaran target ID 17 tidak ditemukan pada tabel 'tahun_ajaran'."
                );
            }
        }

        // A.4. Proyeksi & Verifikasi Integritas Relasi Komposit Pengajaran-Kelas Sebelum DML/DDL
        // Mensimulasikan kondisi pasca-normalisasi Pengajaran ID 26 ke TA 17
        $projectedPengajaranKelas = DB::table('pengajaran as p')
            ->leftJoin('kelas as k', function ($join) {
                $join->on('p.kelas_id', '=', 'k.id')
                     ->on(DB::raw("CASE WHEN p.id = 26 THEN 17 ELSE p.tahun_ajaran_id END"), '=', 'k.tahun_ajaran_id');
            })
            ->whereNotNull('p.kelas_id')
            ->whereNull('k.id')
            ->select('p.id', 'p.kelas_id', 'p.tahun_ajaran_id')
            ->get();

        if ($projectedPengajaranKelas->isNotEmpty()) {
            $sample = $projectedPengajaranKelas->take(5)->toJson();
            throw new \RuntimeException(
                "Preflight Gagal (Sebelum DML/DDL): Ditemukan {$projectedPengajaranKelas->count()} baris pengajaran dengan relasi (kelas_id, tahun_ajaran_id) yang tidak valid terhadap tabel kelas. Sampel: {$sample}"
            );
        }

        // A.5. Proyeksi & Verifikasi Integritas Relasi Komposit Pengajaran-Mapel Sebelum DML/DDL
        // Mensimulasikan kondisi pasca-normalisasi Pengajaran ID 26 ke TA 17
        $projectedPengajaranMapel = DB::table('pengajaran as p')
            ->leftJoin('mata_pelajaran as m', function ($join) {
                $join->on('p.mata_pelajaran_id', '=', 'm.id')
                     ->on(DB::raw("CASE WHEN p.id = 26 THEN 17 ELSE p.tahun_ajaran_id END"), '=', 'm.tahun_ajaran_id');
            })
            ->whereNotNull('p.mata_pelajaran_id')
            ->whereNull('m.id')
            ->select('p.id', 'p.mata_pelajaran_id', 'p.tahun_ajaran_id')
            ->get();

        if ($projectedPengajaranMapel->isNotEmpty()) {
            $sample = $projectedPengajaranMapel->take(5)->toJson();
            throw new \RuntimeException(
                "Preflight Gagal (Sebelum DML/DDL): Ditemukan {$projectedPengajaranMapel->count()} baris pengajaran dengan relasi (mata_pelajaran_id, tahun_ajaran_id) yang tidak valid terhadap tabel mata_pelajaran. Sampel: {$sample}"
            );
        }

        // =========================================================================
        // FASE B: DML NORMALISASI DATA (SEMUA PREFLIGHT TELAH LOLOS 100%)
        // =========================================================================

        if ($p26 && (int) $p26->kelas_id === 30) {
            DB::table('pengajaran')
                ->where('id', 26)
                ->update(['tahun_ajaran_id' => 17]);

            // Verifikasi pasca-DML bahwa record terupdate sempurna
            $updatedP26 = DB::table('pengajaran')->where('id', 26)->first();
            if (!$updatedP26 || (int) $updatedP26->tahun_ajaran_id !== 17) {
                throw new \RuntimeException(
                    "DML Gagal: Pengajaran ID 26 gagal diperbarui ke tahun_ajaran_id 17."
                );
            }
        }

        // =========================================================================
        // FASE C: DDL EKSEKUSI SCHEMA CONSTRAINTS
        // =========================================================================

        // C.1. Tambah Composite Unique Index pada tabel kelas sebagai parent key FK
        Schema::table('kelas', function (Blueprint $table) {
            $table->unique(['id', 'tahun_ajaran_id'], 'kelas_id_ta_unique');
        });

        // C.2. Tambah Composite Foreign Keys pada tabel pengajaran
        // Mengunci integritas referensial agar pengajaran tidak pernah bisa memiliki tahun_ajaran_id
        // yang berbeda dari kelas ataupun mata pelajarannya di level database storage engine.
        Schema::table('pengajaran', function (Blueprint $table) {
            $table->foreign(['kelas_id', 'tahun_ajaran_id'], 'pengajaran_kelas_ta_foreign')
                ->references(['id', 'tahun_ajaran_id'])
                ->on('kelas')
                ->onUpdate('restrict')
                ->onDelete('restrict');

            $table->foreign(['mata_pelajaran_id', 'tahun_ajaran_id'], 'pengajaran_mapel_ta_foreign')
                ->references(['id', 'tahun_ajaran_id'])
                ->on('mata_pelajaran')
                ->onUpdate('restrict')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // =========================================================================
        // FASE PREFLIGHT ROLLBACK ATOMICITY
        // =========================================================================
        // Memastikan bahwa jika Migration 000003 termasuk dalam rangkaian rollback yang
        // sedang dieksekusi, maka adanya duplikasi kode mapel global lintas tahun ajaran
        // akan membatalkan rollback SEBELUM DDL/DML pada migration 000004 dijalankan.
        // Hal ini menjamin atomisitas dan mencegah partial rollback / split-brain integrity.
        // =========================================================================
        if (class_exists(\App\Support\MigrationRollbackGuard::class)) {
            \App\Support\MigrationRollbackGuard::assertMigration000004RollbackSafety();
        }

        // 1. Hapus Composite Foreign Keys pada tabel pengajaran
        Schema::table('pengajaran', function (Blueprint $table) {
            $table->dropForeign('pengajaran_kelas_ta_foreign');
            $table->dropForeign('pengajaran_mapel_ta_foreign');
        });

        // 2. Hapus Composite Unique Index pada tabel kelas
        Schema::table('kelas', function (Blueprint $table) {
            $table->dropUnique('kelas_id_ta_unique');
        });

        // 3. Kembalikan Pengajaran ID 26 ke nilai awal jika diperlukan saat rollback
        $p26 = DB::table('pengajaran')->where('id', 26)->first();
        if ($p26 && (int) $p26->tahun_ajaran_id === 17 && (int) $p26->kelas_id === 30) {
            DB::table('pengajaran')
                ->where('id', 26)
                ->update(['tahun_ajaran_id' => 11]);
        }
    }
};
