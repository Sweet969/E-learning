<?php

namespace App\Support;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MigrationRollbackGuard
{
    public const MIGRATION_000003 = '2026_11_18_000003_add_tahun_ajaran_id_to_mata_pelajaran_table';
    public const MIGRATION_000004 = '2026_11_18_000004_add_composite_foreign_keys_to_pengajaran_table';

    /**
     * Cari kode mata pelajaran yang duplikat lintas tahun ajaran secara non-mutating.
     *
     * @return array Daftar kode mata pelajaran unik yang memiliki duplikasi global
     */
    public static function getGlobalDuplicateSubjectCodes(): array
    {
        if (!Schema::hasTable('mata_pelajaran') || !Schema::hasColumn('mata_pelajaran', 'kode')) {
            return [];
        }

        $duplicates = DB::table('mata_pelajaran')
            ->select(DB::raw('TRIM(kode) as kode'), DB::raw('COUNT(*) as count'))
            ->whereNotNull('kode')
            ->where(DB::raw('TRIM(kode)'), '!=', '')
            ->groupBy(DB::raw('LOWER(TRIM(kode))'), DB::raw('TRIM(kode)'))
            ->having('count', '>', 1)
            ->get();

        return $duplicates->pluck('kode')->unique()->values()->all();
    }

    /**
     * Tentukan apakah suatu migration tertentu ditargetkan untuk di-rollback
     * dalam operasi migrasi saat ini.
     *
     * @param string $migrationPattern Substring atau nama lengkap migration yang diperiksa
     * @param string $currentMigrationPattern Substring atau nama lengkap migration pemanggil
     * @return bool
     */
    public static function isMigrationTargetedForRollback(string $migrationPattern, string $currentMigrationPattern): bool
    {
        // 1. Periksa call stack migrator Laravel
        $trace = debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT);
        foreach ($trace as $frame) {
            $class = $frame['class'] ?? '';
            $function = $frame['function'] ?? '';

            if (is_a($class, Migrator::class, true)) {
                // Skenario migrate:reset -> seluruh migration di-rollback
                if ($function === 'resetMigrations') {
                    return true;
                }

                // Skenario migrate:rollback -> periksa daftar migrations pada argumen pertama
                if ($function === 'rollbackMigrations') {
                    $migrationsArg = $frame['args'][0] ?? [];
                    foreach ($migrationsArg as $item) {
                        $name = is_object($item) ? ($item->migration ?? '') : (string) $item;
                        if (str_contains($name, $migrationPattern)) {
                            return true;
                        }
                    }
                    return false;
                }
            }
        }

        // 2. Fail-Safe Fallback: Jika tidak dipanggil lewat Migrator::rollbackMigrations
        // (misalnya dipanggil manual atau environment khusus), periksa tabel migrations:
        // Jika migration pemanggil dan migration target memiliki batch yang sama di tabel migrations,
        // maka rollback batch standar akan menyertakan keduanya.
        if (Schema::hasTable('migrations')) {
            $currentRecord = DB::table('migrations')->where('migration', 'like', "%{$currentMigrationPattern}%")->first();
            $targetRecord = DB::table('migrations')->where('migration', 'like', "%{$migrationPattern}%")->first();

            if ($currentRecord && $targetRecord && (int)$currentRecord->batch === (int)$targetRecord->batch) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lakukan assertion rollback safety untuk Migration 000004.
     * Mencegah rollback parsial: jika 000003 termasuk dalam rangkaian rollback
     * dan memiliki kode duplikat global, batalkan rollback 000004 SEBELUM DDL/DML.
     *
     * @throws \RuntimeException
     */
    public static function assertMigration000004RollbackSafety(): void
    {
        $is000003Targeted = self::isMigrationTargetedForRollback(self::MIGRATION_000003, self::MIGRATION_000004);

        if ($is000003Targeted) {
            $duplicateCodes = self::getGlobalDuplicateSubjectCodes();
            if (!empty($duplicateCodes)) {
                $codeList = implode(', ', $duplicateCodes);
                throw new \RuntimeException(
                    "Rollback atomik dibatalkan demi keamanan data: Terdeteksi kode mata pelajaran duplikat lintas tahun ajaran ({$codeList}). " .
                    "Migration 000003 tidak dapat di-rollback secara otomatis ke skema global UNIQUE(kode). " .
                    "Rollback migration 000004 dibatalkan sebelum DDL/DML dieksekusi untuk mencegah kondisi rollback parsial (split-brain integrity)."
                );
            }
        }
    }

    /**
     * Lakukan assertion rollback safety untuk Migration 000003.
     *
     * @throws \RuntimeException
     */
    public static function assertMigration000003RollbackSafety(): void
    {
        $duplicateCodes = self::getGlobalDuplicateSubjectCodes();
        if (!empty($duplicateCodes)) {
            $codeList = implode(', ', $duplicateCodes);
            throw new \RuntimeException(
                "Rollback dibatalkan demi keamanan data: Ditemukan kode mata pelajaran duplikat lintas tahun ajaran ({$codeList}). " .
                "Migration tidak dapat di-rollback secara otomatis ke skema global UNIQUE(kode) tanpa rekonsiliasi data manual terlebih dahulu."
            );
        }
    }
}
