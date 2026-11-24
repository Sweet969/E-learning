<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabel materi: Tambah original_filename
        if (Schema::hasTable('materi') && !Schema::hasColumn('materi', 'original_filename')) {
            Schema::table('materi', function (Blueprint $table) {
                $table->string('original_filename', 255)->nullable()->after('file_path');
            });
        }

        // 2. Tabel tugas: Tambah file_soal_original_name
        if (Schema::hasTable('tugas') && !Schema::hasColumn('tugas', 'file_soal_original_name')) {
            Schema::table('tugas', function (Blueprint $table) {
                $table->string('file_soal_original_name', 255)->nullable()->after('file_soal');
            });
        }

        // 3. Tabel pengumpulan_tugas: Tambah file_jawaban_original_name
        if (Schema::hasTable('pengumpulan_tugas') && !Schema::hasColumn('pengumpulan_tugas', 'file_jawaban_original_name')) {
            Schema::table('pengumpulan_tugas', function (Blueprint $table) {
                $table->string('file_jawaban_original_name', 255)->nullable()->after('file_jawaban');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('pengumpulan_tugas') && Schema::hasColumn('pengumpulan_tugas', 'file_jawaban_original_name')) {
            Schema::table('pengumpulan_tugas', function (Blueprint $table) {
                $table->dropColumn('file_jawaban_original_name');
            });
        }

        if (Schema::hasTable('tugas') && Schema::hasColumn('tugas', 'file_soal_original_name')) {
            Schema::table('tugas', function (Blueprint $table) {
                $table->dropColumn('file_soal_original_name');
            });
        }

        if (Schema::hasTable('materi') && Schema::hasColumn('materi', 'original_filename')) {
            Schema::table('materi', function (Blueprint $table) {
                $table->dropColumn('original_filename');
            });
        }
    }
};
