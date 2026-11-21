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
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 100)->unique();
            $table->text('nilai')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });

        // Seed nilai awal toleransi pengeditan absensi guru (default: 12 jam)
        DB::table('pengaturan')->insert([
            'kunci'      => 'batas_edit_absensi_jam',
            'nilai'      => '12',
            'keterangan' => 'Toleransi batas waktu pengisian dan pengubahan absensi guru dalam satuan jam setelah waktu selesai jadwal (jam_selesai).',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
    }
};
