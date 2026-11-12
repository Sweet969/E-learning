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
        Schema::table('nilai', function (Blueprint $table) {
            $hasUnique = !empty(DB::select("SHOW INDEX FROM nilai WHERE Key_name = 'nilai_pengajaran_siswa_jenis_unique'"));
            if (!$hasUnique) {
                $table->unique(['pengajaran_id', 'siswa_id', 'jenis'], 'nilai_pengajaran_siswa_jenis_unique');
            }

            $hasIndex = !empty(DB::select("SHOW INDEX FROM nilai WHERE Key_name = 'nilai_pengajaran_id_index'"));
            if ($hasIndex) {
                $table->dropIndex('nilai_pengajaran_id_index');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nilai', function (Blueprint $table) {
            $hasOther = !empty(DB::select("SHOW INDEX FROM nilai WHERE Column_name = 'pengajaran_id' AND Key_name != 'nilai_pengajaran_siswa_jenis_unique'"));
            if (!$hasOther) {
                $table->index('pengajaran_id', 'nilai_pengajaran_id_index');
            }

            $hasUnique = !empty(DB::select("SHOW INDEX FROM nilai WHERE Key_name = 'nilai_pengajaran_siswa_jenis_unique'"));
            if ($hasUnique) {
                $table->dropUnique('nilai_pengajaran_siswa_jenis_unique');
            }
        });
    }
};
