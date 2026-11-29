<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kuis', function (Blueprint $table) {
            $table->enum('jenis', ['kuis', 'ujian_uts', 'ujian_uas'])
                ->default('kuis')
                ->after('jadwal_pertemuan_id');
            $table->boolean('is_published')->default(true)->after('is_nilai_published');
            $table->string('token_akses', 12)->nullable()->after('is_published');
            $table->boolean('acak_soal')->default(false)->after('token_akses');
            $table->boolean('acak_opsi')->default(false)->after('acak_soal');
        });

        Schema::table('hasil_kuis', function (Blueprint $table) {
            $table->json('urutan_soal_json')->nullable()->after('selesai_at');
            $table->json('urutan_opsi_json')->nullable()->after('urutan_soal_json');
        });
    }

    public function down(): void
    {
        Schema::table('hasil_kuis', function (Blueprint $table) {
            $table->dropColumn(['urutan_soal_json', 'urutan_opsi_json']);
        });

        Schema::table('kuis', function (Blueprint $table) {
            $table->dropColumn(['jenis', 'is_published', 'token_akses', 'acak_soal', 'acak_opsi']);
        });
    }
};
