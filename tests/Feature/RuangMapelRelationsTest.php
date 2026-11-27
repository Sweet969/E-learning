<?php

namespace Tests\Feature;

use App\Models\JadwalPertemuan;
use App\Models\Kuis;
use App\Models\Materi;
use App\Models\Tugas;
use App\Models\VideoPembelajaran;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class RuangMapelRelationsTest extends TestCase
{
    public function test_learning_models_define_jadwal_pertemuan_belongs_to_relation_and_fillable(): void
    {
        foreach ([Materi::class, VideoPembelajaran::class, Tugas::class, Kuis::class] as $modelClass) {
            $instance = new $modelClass();
            $this->assertContains('jadwal_pertemuan_id', $instance->getFillable(), "{$modelClass} harus memiliki jadwal_pertemuan_id di fillable.");
            $this->assertInstanceOf(BelongsTo::class, $instance->jadwalPertemuan());
            $this->assertSame('jadwal_pertemuan_id', $instance->jadwalPertemuan()->getForeignKeyName());
        }

        foreach ([Materi::class, VideoPembelajaran::class] as $publishableClass) {
            $instance = new $publishableClass();
            $this->assertContains('is_published', $instance->getFillable());
            $this->assertSame('boolean', $instance->getCasts()['is_published'] ?? null);
        }
    }

    public function test_jadwal_pertemuan_defines_has_many_relations_to_learning_models(): void
    {
        $jadwal = new JadwalPertemuan();

        $this->assertInstanceOf(HasMany::class, $jadwal->materi());
        $this->assertSame('jadwal_pertemuan_id', $jadwal->materi()->getForeignKeyName());

        $this->assertInstanceOf(HasMany::class, $jadwal->videoPembelajaran());
        $this->assertSame('jadwal_pertemuan_id', $jadwal->videoPembelajaran()->getForeignKeyName());

        $this->assertInstanceOf(HasMany::class, $jadwal->tugas());
        $this->assertSame('jadwal_pertemuan_id', $jadwal->tugas()->getForeignKeyName());

        $this->assertInstanceOf(HasMany::class, $jadwal->kuis());
        $this->assertSame('jadwal_pertemuan_id', $jadwal->kuis()->getForeignKeyName());
    }
}
