<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materi', function (Blueprint $table) {
            $table->foreignId('jadwal_pertemuan_id')
                ->nullable()
                ->after('pengajaran_id')
                ->constrained('jadwal_pertemuan')
                ->nullOnDelete();
            $table->boolean('is_published')->default(true)->after('urutan');
        });

        Schema::table('video_pembelajaran', function (Blueprint $table) {
            $table->foreignId('jadwal_pertemuan_id')
                ->nullable()
                ->after('pengajaran_id')
                ->constrained('jadwal_pertemuan')
                ->nullOnDelete();
            $table->boolean('is_published')->default(true)->after('urutan');
        });

        Schema::table('tugas', function (Blueprint $table) {
            $table->foreignId('jadwal_pertemuan_id')
                ->nullable()
                ->after('pengajaran_id')
                ->constrained('jadwal_pertemuan')
                ->nullOnDelete();
        });

        Schema::table('kuis', function (Blueprint $table) {
            $table->foreignId('jadwal_pertemuan_id')
                ->nullable()
                ->after('pengajaran_id')
                ->constrained('jadwal_pertemuan')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kuis', function (Blueprint $table) {
            $table->dropForeign(['jadwal_pertemuan_id']);
            $table->dropColumn('jadwal_pertemuan_id');
        });

        Schema::table('tugas', function (Blueprint $table) {
            $table->dropForeign(['jadwal_pertemuan_id']);
            $table->dropColumn('jadwal_pertemuan_id');
        });

        Schema::table('video_pembelajaran', function (Blueprint $table) {
            $table->dropForeign(['jadwal_pertemuan_id']);
            $table->dropColumn(['jadwal_pertemuan_id', 'is_published']);
        });

        Schema::table('materi', function (Blueprint $table) {
            $table->dropForeign(['jadwal_pertemuan_id']);
            $table->dropColumn(['jadwal_pertemuan_id', 'is_published']);
        });
    }
};
