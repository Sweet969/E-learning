<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_pertemuan_id')->constrained('jadwal_pertemuan')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['hadir', 'izin', 'sakit', 'alpa'])->default('alpa');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['jadwal_pertemuan_id', 'siswa_id'], 'absensi_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi');
    }
};
