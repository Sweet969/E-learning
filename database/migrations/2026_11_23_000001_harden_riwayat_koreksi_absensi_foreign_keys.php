<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Mengubah 4 foreign key pada riwayat_koreksi_absensi dari CASCADE menjadi RESTRICT
     * untuk menjamin akuntabilitas dan retensi audit trail append-only.
     */
    public function up(): void
    {
        Schema::table('riwayat_koreksi_absensi', function (Blueprint $table) {
            $foreignKeys = [
                'riwayat_koreksi_absensi_absensi_id_foreign',
                'riwayat_koreksi_absensi_jadwal_pertemuan_id_foreign',
                'riwayat_koreksi_absensi_siswa_id_foreign',
                'riwayat_koreksi_absensi_admin_id_foreign',
            ];

            foreach ($foreignKeys as $fk) {
                $exists = !empty(DB::select("
                    SELECT CONSTRAINT_NAME 
                    FROM information_schema.TABLE_CONSTRAINTS 
                    WHERE CONSTRAINT_SCHEMA = DATABASE() 
                      AND TABLE_NAME = 'riwayat_koreksi_absensi' 
                      AND CONSTRAINT_NAME = ? 
                      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
                ", [$fk]));

                if ($exists) {
                    $table->dropForeign($fk);
                }
            }

            // Pasang kembali 4 foreign key dengan aturan ON DELETE RESTRICT
            $table->foreign('absensi_id', 'riwayat_koreksi_absensi_absensi_id_foreign')
                ->references('id')
                ->on('absensi')
                ->onDelete('restrict');

            $table->foreign('jadwal_pertemuan_id', 'riwayat_koreksi_absensi_jadwal_pertemuan_id_foreign')
                ->references('id')
                ->on('jadwal_pertemuan')
                ->onDelete('restrict');

            $table->foreign('siswa_id', 'riwayat_koreksi_absensi_siswa_id_foreign')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');

            $table->foreign('admin_id', 'riwayat_koreksi_absensi_admin_id_foreign')
                ->references('id')
                ->on('users')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('riwayat_koreksi_absensi', function (Blueprint $table) {
            $foreignKeys = [
                'riwayat_koreksi_absensi_absensi_id_foreign',
                'riwayat_koreksi_absensi_jadwal_pertemuan_id_foreign',
                'riwayat_koreksi_absensi_siswa_id_foreign',
                'riwayat_koreksi_absensi_admin_id_foreign',
            ];

            foreach ($foreignKeys as $fk) {
                $exists = !empty(DB::select("
                    SELECT CONSTRAINT_NAME 
                    FROM information_schema.TABLE_CONSTRAINTS 
                    WHERE CONSTRAINT_SCHEMA = DATABASE() 
                      AND TABLE_NAME = 'riwayat_koreksi_absensi' 
                      AND CONSTRAINT_NAME = ? 
                      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
                ", [$fk]));

                if ($exists) {
                    $table->dropForeign($fk);
                }
            }

            // Kembalikan ke cascadeOnDelete
            $table->foreign('absensi_id', 'riwayat_koreksi_absensi_absensi_id_foreign')
                ->references('id')
                ->on('absensi')
                ->cascadeOnDelete();

            $table->foreign('jadwal_pertemuan_id', 'riwayat_koreksi_absensi_jadwal_pertemuan_id_foreign')
                ->references('id')
                ->on('jadwal_pertemuan')
                ->cascadeOnDelete();

            $table->foreign('siswa_id', 'riwayat_koreksi_absensi_siswa_id_foreign')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->foreign('admin_id', 'riwayat_koreksi_absensi_admin_id_foreign')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }
};
