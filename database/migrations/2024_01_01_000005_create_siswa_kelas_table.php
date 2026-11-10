<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siswa_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            // Satu siswa hanya di satu kelas per tahun ajaran
            $table->unique(['tahun_ajaran_id', 'siswa_id'], 'siswa_kelas_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa_kelas');
    }
};
