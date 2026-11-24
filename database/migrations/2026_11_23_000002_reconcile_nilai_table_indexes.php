<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Merekonsiliasi indeks tabel nilai:
     * Menghapus indeks sekunder redundan nilai_pengajaran_id_foreign jika ada,
     * karena kolom pengajaran_id sudah terindeks penuh sebagai leftmost prefix
     * dari unique index nilai_pengajaran_siswa_jenis_unique (pengajaran_id, siswa_id, jenis).
     */
    public function up(): void
    {
        Schema::table('nilai', function (Blueprint $table) {
            $hasRedundantIndex = !empty(DB::select("
                SHOW INDEX FROM `nilai` 
                WHERE Key_name = 'nilai_pengajaran_id_foreign'
            "));

            if ($hasRedundantIndex) {
                $table->dropIndex('nilai_pengajaran_id_foreign');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nilai', function (Blueprint $table) {
            $hasIndex = !empty(DB::select("
                SHOW INDEX FROM `nilai` 
                WHERE Key_name = 'nilai_pengajaran_id_foreign'
            "));

            if (!$hasIndex) {
                $table->index('pengajaran_id', 'nilai_pengajaran_id_foreign');
            }
        });
    }
};
