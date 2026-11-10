<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jawaban_kuis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kuis_id')->constrained('kuis')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('soal_id')->constrained('soal_kuis')->cascadeOnDelete();
            $table->foreignId('pilihan_id')->nullable()->constrained('pilihan_jawaban')->nullOnDelete();
            $table->text('teks_jawaban')->nullable()->comment('Untuk tipe isian - dinilai manual');
            $table->boolean('is_benar')->nullable()->comment('Auto untuk PG, manual untuk isian');
            $table->decimal('poin_diperoleh', 5, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jawaban_kuis');
    }
};
