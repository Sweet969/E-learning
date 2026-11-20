<?php

namespace Tests\Feature;

use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use Database\Seeders\MataPelajaranSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MataPelajaranSeederTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * TEST 1: Seeder succeeds when exactly one active TahunAjaran exists.
     */
    public function test_seeder_succeeds_with_exactly_one_active_tahun_ajaran(): void
    {
        // Ensure exactly one active TA
        TahunAjaran::query()->update(['is_aktif' => false]);
        $activeTa = TahunAjaran::first();
        if (!$activeTa) {
            $activeTa = TahunAjaran::create([
                'nama'            => '2024/2025',
                'semester'        => 'ganjil',
                'tanggal_mulai'   => '2024-07-15',
                'tanggal_selesai' => '2024-12-20',
                'is_aktif'        => true,
            ]);
        } else {
            $activeTa->update(['is_aktif' => true]);
        }

        $seeder = new MataPelajaranSeeder();
        $seeder->run();

        $mapels = MataPelajaran::where('tahun_ajaran_id', $activeTa->id)->get();
        $this->assertCount(5, $mapels, "Seeder must create 5 subjects for the active academic year.");

        foreach ($mapels as $mapel) {
            $this->assertEquals($activeTa->id, $mapel->tahun_ajaran_id, "Every seeded subject must belong to active TA.");
            $this->assertNotNull($mapel->tahun_ajaran_id);
        }
    }

    /**
     * TEST 2: Seeder aborts with clear RuntimeException when 0 active TahunAjaran exist,
     * creating 0 new mapel records and never falling back to ID 1.
     */
    public function test_seeder_throws_exception_and_creates_zero_records_when_no_active_ta(): void
    {
        // Deactivate all TahunAjaran
        TahunAjaran::query()->update(['is_aktif' => false]);
        $this->assertEquals(0, TahunAjaran::where('is_aktif', true)->count());

        $initialCount = MataPelajaran::count();

        $seeder = new MataPelajaranSeeder();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/MataPelajaranSeeder membutuhkan tepat satu Tahun Ajaran aktif.*tidak ada tahun ajaran aktif/i');

        try {
            $seeder->run();
        } finally {
            $this->assertEquals(
                $initialCount,
                MataPelajaran::count(),
                "Zero partial or complete mapel records should be created when no active TA exists."
            );
        }
    }

    /**
     * TEST 3: Seeder aborts with clear RuntimeException when multiple active TahunAjaran exist,
     * explaining the ambiguous active TA configuration and creating 0 new records.
     */
    public function test_seeder_throws_exception_and_creates_zero_records_when_multiple_active_ta(): void
    {
        // Create at least 2 active TahunAjaran
        TahunAjaran::query()->update(['is_aktif' => false]);

        $ta1 = TahunAjaran::create([
            'nama'            => '2024/2025-A',
            'semester'        => 'ganjil',
            'tanggal_mulai'   => '2024-07-01',
            'tanggal_selesai' => '2024-12-31',
            'is_aktif'        => true,
        ]);
        $ta2 = TahunAjaran::create([
            'nama'            => '2024/2025-B',
            'semester'        => 'genap',
            'tanggal_mulai'   => '2025-01-01',
            'tanggal_selesai' => '2025-06-30',
            'is_aktif'        => true,
        ]);

        $this->assertEquals(2, TahunAjaran::where('is_aktif', true)->count());
        $initialCount = MataPelajaran::count();

        $seeder = new MataPelajaranSeeder();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/MataPelajaranSeeder membutuhkan tepat satu Tahun Ajaran aktif.*ambigu/i');

        try {
            $seeder->run();
        } finally {
            $this->assertEquals(
                $initialCount,
                MataPelajaran::count(),
                "Zero partial or complete mapel records should be created when ambiguous active TAs exist."
            );
        }
    }

    /**
     * TEST 4: Integrity check: All mapel created by seeder have NOT NULL tahun_ajaran_id.
     */
    public function test_all_seeded_subjects_have_not_null_tahun_ajaran_id(): void
    {
        TahunAjaran::query()->update(['is_aktif' => false]);
        $activeTa = TahunAjaran::first();
        $activeTa->update(['is_aktif' => true]);

        $seeder = new MataPelajaranSeeder();
        $seeder->run();

        $nullTaCount = MataPelajaran::whereNull('tahun_ajaran_id')->count();
        $this->assertEquals(0, $nullTaCount, "No subject should have NULL tahun_ajaran_id.");
    }
}
