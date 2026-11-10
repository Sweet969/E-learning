<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_kuis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kuis_id')->constrained('kuis')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('percobaan_ke')->default(1)->comment('Nomor urut percobaan siswa');
            $table->decimal('nilai', 5, 2)->nullable();
            $table->dateTime('mulai_at');
            $table->dateTime('selesai_at')->nullable();
            $table->timestamps();

            // Setiap percobaan memiliki record tersendiri, unik per percobaan
            $table->unique(['kuis_id', 'siswa_id', 'percobaan_ke'], 'hasil_kuis_percobaan_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_kuis');
    }
};
