<?php

namespace Tests\Migration;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NilaiUniqueConstraintMigrationTest extends TestCase
{
    private const TARGET_DB = 'elearning_r2_6_3_migration';

    /**
     * Track exact fixture IDs created during tests so cleanup touches ONLY test-created rows.
     *
     * @var array<int>
     */
    private array $fixtureIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Strictly configure connection to elearning_r2_6_3_migration
        Config::set('database.connections.mysql.database', self::TARGET_DB);
        DB::purge('mysql');
        DB::reconnect('mysql');

        $activeDb = DB::connection()->getDatabaseName();
        if ($activeDb !== self::TARGET_DB) {
            $this->fail("SECURITY GUARD: Expected database " . self::TARGET_DB . " but connected to {$activeDb}!");
        }

        $this->fixtureIds = [];
    }

    protected function tearDown(): void
    {
        // Safe targeted cleanup: delete only tracked fixture IDs
        if (!empty($this->fixtureIds)) {
            DB::table('nilai')->whereIn('id', $this->fixtureIds)->delete();
            $this->fixtureIds = [];
        }

        // Post-condition guard: Ensure unique index is restored if it was left dropped
        $indexes = collect(DB::select("SHOW INDEX FROM nilai"))->pluck('Key_name');
        if (!$indexes->contains('nilai_pengajaran_siswa_jenis_unique')) {
            $migration = require database_path('migrations/2024_01_01_000022_add_unique_constraint_to_nilai_table.php');
            $migration->up();
        }

        parent::tearDown();
    }

    /**
     * TEST 1: Verify down() drops unique constraint, allows duplicate temporarily,
     * and up() restores constraint with strict exception-safe lifecycle.
     */
    public function test_01_nilai_unique_constraint_migration_lifecycle(): void
    {
        // 1. Initial State: Unique index must exist
        $initialIndexes = collect(DB::select("SHOW INDEX FROM nilai"))->pluck('Key_name');
        $this->assertTrue(
            $initialIndexes->contains('nilai_pengajaran_siswa_jenis_unique'),
            "Pre-condition failed: 'nilai_pengajaran_siswa_jenis_unique' must exist initially."
        );

        $migration = require database_path('migrations/2024_01_01_000022_add_unique_constraint_to_nilai_table.php');
        $pId = DB::table('pengajaran')->value('id') ?? 1;
        $sId = DB::table('users')->where('role', 'siswa')->value('id') ?? 1;

        try {
            // 2. Execute down()
            $migration->down();

            // 3. Verify target unique index is dropped
            $indexesAfterRollback = collect(DB::select("SHOW INDEX FROM nilai"))->pluck('Key_name');
            $this->assertFalse(
                $indexesAfterRollback->contains('nilai_pengajaran_siswa_jenis_unique'),
                "Rollback failed: 'nilai_pengajaran_siswa_jenis_unique' should be dropped."
            );

            // 4. In down() state, duplicate inserts are permitted temporarily
            $id1 = DB::table('nilai')->insertGetId([
                'pengajaran_id' => $pId,
                'siswa_id'      => $sId,
                'jenis'         => 'harian',
                'nilai'         => 75.00,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
            $this->fixtureIds[] = $id1;

            $id2 = DB::table('nilai')->insertGetId([
                'pengajaran_id' => $pId,
                'siswa_id'      => $sId,
                'jenis'         => 'harian',
                'nilai'         => 85.00,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
            $this->fixtureIds[] = $id2;

            $this->assertEquals(2, DB::table('nilai')->whereIn('id', [$id1, $id2])->count(), "Both duplicate records must exist while unique constraint is dropped.");

            // Remove duplicates before up() to allow clean index re-creation
            DB::table('nilai')->whereIn('id', [$id1, $id2])->delete();
            $this->fixtureIds = array_diff($this->fixtureIds, [$id1, $id2]);
        } finally {
            // 5. Guaranteed restoration in finally block: only run up() if index is not present
            $indexesBeforeUp = collect(DB::select("SHOW INDEX FROM nilai"))->pluck('Key_name');
            if (!$indexesBeforeUp->contains('nilai_pengajaran_siswa_jenis_unique')) {
                // Ensure no duplicates exist before applying unique constraint
                if (!empty($this->fixtureIds)) {
                    DB::table('nilai')->whereIn('id', $this->fixtureIds)->delete();
                    $this->fixtureIds = [];
                }
                $migration->up();
            }
        }

        // 6. Verify unique index is restored
        $indexesAfterReapply = collect(DB::select("SHOW INDEX FROM nilai"))->pluck('Key_name');
        $this->assertTrue(
            $indexesAfterReapply->contains('nilai_pengajaran_siswa_jenis_unique'),
            "Re-apply failed: 'nilai_pengajaran_siswa_jenis_unique' must be restored."
        );

        // 7. Verify unique constraint enforcement
        $idValid = DB::table('nilai')->insertGetId([
            'pengajaran_id' => $pId,
            'siswa_id'      => $sId,
            'jenis'         => 'harian',
            'nilai'         => 90.00,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
        $this->fixtureIds[] = $idValid;

        $duplicateCaught = false;
        try {
            DB::table('nilai')->insert([
                'pengajaran_id' => $pId,
                'siswa_id'      => $sId,
                'jenis'         => 'harian',
                'nilai'         => 95.00,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        } catch (QueryException $e) {
            $duplicateCaught = true;
        }

        $this->assertTrue($duplicateCaught, "Unique constraint failed: duplicate insert must throw QueryException.");

        // Clean up valid fixture
        DB::table('nilai')->where('id', $idValid)->delete();
        $this->fixtureIds = array_diff($this->fixtureIds, [$idValid]);

        // 8. Post-condition verification: index exists exactly once
        $finalIndexes = collect(DB::select("SHOW INDEX FROM nilai"))->where('Key_name', 'nilai_pengajaran_siswa_jenis_unique');
        $this->assertCount(3, $finalIndexes, "Index on (pengajaran_id, siswa_id, jenis) must span 3 columns.");
    }

    /**
     * TEST 2: Failure Injection Verification.
     * Proves that if an assertion or exception fails in the middle of down(),
     * the finally recovery block safely purges temporary fixtures and restores
     * the unique index and schema back to intact state.
     */
    public function test_02_failure_injection_recovers_schema_and_cleans_fixtures(): void
    {
        $migration = require database_path('migrations/2024_01_01_000022_add_unique_constraint_to_nilai_table.php');
        $pId = DB::table('pengajaran')->value('id') ?? 1;
        $sId = DB::table('users')->where('role', 'siswa')->value('id') ?? 1;

        $simulatedExceptionCaught = false;
        $injectedId1 = null;
        $injectedId2 = null;

        try {
            // Step 1: Execute down()
            $migration->down();

            // Step 2: Insert temporary duplicate fixtures
            $injectedId1 = DB::table('nilai')->insertGetId([
                'pengajaran_id' => $pId,
                'siswa_id'      => $sId,
                'jenis'         => 'uts',
                'nilai'         => 70.00,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
            $this->fixtureIds[] = $injectedId1;

            $injectedId2 = DB::table('nilai')->insertGetId([
                'pengajaran_id' => $pId,
                'siswa_id'      => $sId,
                'jenis'         => 'uts',
                'nilai'         => 80.00,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
            $this->fixtureIds[] = $injectedId2;

            // Step 3: Trigger simulated failure during down state
            throw new \RuntimeException("SIMULATED_FAILURE_INJECTION_DURING_DOWN_STATE");
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === "SIMULATED_FAILURE_INJECTION_DURING_DOWN_STATE") {
                $simulatedExceptionCaught = true;
            } else {
                throw $e;
            }
        } finally {
            // Step 4: Strict recovery block must purge fixtures and restore up()
            if (!empty($this->fixtureIds)) {
                DB::table('nilai')->whereIn('id', $this->fixtureIds)->delete();
                $this->fixtureIds = [];
            }

            $indexes = collect(DB::select("SHOW INDEX FROM nilai"))->pluck('Key_name');
            if (!$indexes->contains('nilai_pengajaran_siswa_jenis_unique')) {
                $migration->up();
            }
        }

        // Assert that simulated failure was tested
        $this->assertTrue($simulatedExceptionCaught, "Failure injection must simulate failure during down state.");

        // Assert that temporary duplicate fixtures were deleted by specific IDs
        if ($injectedId1 && $injectedId2) {
            $this->assertEquals(
                0,
                DB::table('nilai')->whereIn('id', [$injectedId1, $injectedId2])->count(),
                "Recovery failed: temporary fixtures must be cleaned up."
            );
        }

        // Assert that unique constraint was fully restored
        $indexesAfterRecovery = collect(DB::select("SHOW INDEX FROM nilai"))->pluck('Key_name');
        $this->assertTrue(
            $indexesAfterRecovery->contains('nilai_pengajaran_siswa_jenis_unique'),
            "Recovery failed: 'nilai_pengajaran_siswa_jenis_unique' must be restored after failure injection."
        );

        // Assert unique constraint actively enforces integrity after recovery
        $duplicateAttemptCaught = false;
        $validId = DB::table('nilai')->insertGetId([
            'pengajaran_id' => $pId,
            'siswa_id'      => $sId,
            'jenis'         => 'uts',
            'nilai'         => 88.00,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
        $this->fixtureIds[] = $validId;

        try {
            DB::table('nilai')->insert([
                'pengajaran_id' => $pId,
                'siswa_id'      => $sId,
                'jenis'         => 'uts',
                'nilai'         => 99.00,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        } catch (QueryException $e) {
            $duplicateAttemptCaught = true;
        }

        $this->assertTrue($duplicateAttemptCaught, "Unique constraint must be functional after recovery.");

        // Cleanup
        DB::table('nilai')->where('id', $validId)->delete();
        $this->fixtureIds = array_diff($this->fixtureIds, [$validId]);
    }
}
