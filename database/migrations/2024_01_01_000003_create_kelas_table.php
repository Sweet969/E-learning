<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->foreignId('wali_kelas_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('jenjang', 20)->comment('Contoh: SMP, SMA, SMK');
            $table->string('tingkat', 10)->comment('Contoh: VII, X, 1');
            $table->string('nama', 50)->comment('Contoh: A, B, Unggulan');
            $table->timestamps();
            $table->softDeletes();

            // Satu guru tidak boleh jadi wali kelas lebih dari satu kelas pada tahun ajaran yang sama
            $table->unique(['tahun_ajaran_id', 'wali_kelas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
